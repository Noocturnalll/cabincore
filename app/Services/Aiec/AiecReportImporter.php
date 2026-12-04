<?php

namespace App\Services\Aiec;

use App\Models\Aircraft;
use App\Models\AircraftCleaning;
use App\Models\DailyJobAssignment;
use App\Models\JobCrew;
use App\Models\WoLog;
use App\Services\Audit\AocResolver;
use App\Services\Crew\CrewWriter;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use RuntimeException;
use XMLReader;
use ZipArchive;

/**
 * Imports the AIEC Report workbook: every sheet with the job table (DATE, A/C REG, STA, SHIFT, ACTION TAKEN,
 * START PERFORM, FINISH PERFORM, MP 1..n) becomes aircraft cleaning records with their real crew and man hours:
 *
 *     man hours = people listed in MP 1..n  x  (finish - start, finish after midnight rolls to the next day)
 *
 * Re-running replaces ONLY the exact dates found in the file for rows created by this import:
 * records entered manually are preserved.
 */
class AiecReportImporter
{
    public const SOURCE = 'aiec_report';

    private const TYPES = [
        'TRANSIT' => 'Transit',
        'GENERAL' => 'GCI',
        'GENERAL INTERIOR' => 'GCI',
        'GENERAL EXTERIOR' => 'GCE',
        'GENERAL CLEANING INTERIOR' => 'GCI',
        'GENERAL CLEANING EXTERIOR' => 'GCE',
        'GC INTERIOR' => 'GCI',
        'GC EXTERIOR' => 'GCE',
        'GCI' => 'GCI',
        'GCE' => 'GCE',
        'DCI' => 'DCI',
        'DCE' => 'DCE',
        'DBI' => 'DBI',
        'LGT' => 'LGT',
    ];

    /** @var array<int, string> */
    private const SKIP_NON_JOB_SHEETS = [
        'MANHOURS',
        'DASHBOARD DCIE',
        'AC DATABASE',
        'ROTATION',
        'CAPABILITY AIEC',
        'DAILY REPORT',
        'WEEKLY',
    ];

    private const MAX_SCAN_COLUMN_INDEX = 51;

    private const STORE_BATCH_SIZE = 1000;

    /**
     * @return array{sheets: array<string, int>, saved: int, skipped: array<string, int>, from: ?string, to: ?string}
     */
    public function import(string $path, bool $dryRun = false, ?string $extensionHint = null): array
    {
        if (! is_file($path)) {
            throw new RuntimeException('File Excel AIEC tidak ditemukan.');
        }

        @ini_set('memory_limit', '1536M');

        $ext = strtolower(trim((string) ($extensionHint ?: pathinfo($path, PATHINFO_EXTENSION))));
        $aocs = app(AocResolver::class);
        $aircraftTypes = Aircraft::query()
            ->get(['registration', 'fleet', 'tipe', 'maskapai'])
            ->keyBy(static fn (Aircraft $a): string => strtoupper(trim((string) $a->registration)));

        $stats = ['sheets' => [], 'saved' => 0, 'skipped' => [], 'from' => null, 'to' => null];
        $clearedDates = [];
        $crew = new CrewWriter;
        if (! $dryRun) {
            $crew->beginAttendanceBatch();
        }

        try {
            if ($ext === 'csv' || $ext === 'txt') {
                $reader = IOFactory::createReader('Csv');
                $reader->setReadDataOnly(true);
                $book = $reader->load($path);
                $ws = $book->getActiveSheet();
                $rows = $this->readSheet($ws, $aocs, $aircraftTypes, $stats);
                $book->disconnectWorksheets();
                unset($book, $reader);

                if ($rows !== []) {
                    $sheetTitle = $ws->getTitle() ?: 'CSV';
                    $stats['sheets'][$sheetTitle] = count($rows);
                    $stats['saved'] += count($rows);
                    if (! $dryRun) {
                        $this->store($rows, $clearedDates, $crew);
                    }
                }

                return $stats;
            }

            if (in_array($ext, ['xlsx', 'xlsm'], true) || ($ext === '' && $this->isZipFile($path))) {
                $handled = $this->importZipWorkbook($path, $dryRun, $aocs, $aircraftTypes, $crew, $stats, $clearedDates);
                if ($handled) {
                    return $stats;
                }
            }

            $this->importPhpSpreadsheetWorkbook($path, $dryRun, $aocs, $aircraftTypes, $crew, $stats, $clearedDates);

            return $stats;
        } finally {
            if (! $dryRun) {
                $crew->flushAttendanceBatch();
            }
        }
    }

    /**
     * @param  \Illuminate\Support\Collection<string, Aircraft>  $aircraftTypes
     * @param  array{sheets: array<string, int>, saved: int, skipped: array<string, int>, from: ?string, to: ?string}  $stats
     * @param  array<string, bool>  $clearedDates
     */
    private function importZipWorkbook(
        string $path,
        bool $dryRun,
        AocResolver $aocs,
        $aircraftTypes,
        CrewWriter $crew,
        array &$stats,
        array &$clearedDates
    ): bool {
        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            return false;
        }

        try {
            $sheets = $this->readWorkbookManifest($zip);
            if ($sheets === []) {
                return true;
            }

            $sharedStrings = $this->readSharedStrings($zip);

            foreach ($sheets as $sheetInfo) {
                $sheetName = $sheetInfo['name'];
                $entryPath = $sheetInfo['target'];

                if ($this->shouldSkipSheet($sheetName) || $zip->locateName($entryPath) === false) {
                    continue;
                }

                $spec = null;
                $headerFound = false;
                $batch = [];
                $sheetSaved = 0;

                $this->streamWorksheetXml(
                    $zip,
                    $entryPath,
                    $sharedStrings,
                    function (array $rowCells, int $rowNum) use (
                        &$spec,
                        &$headerFound,
                        &$batch,
                        &$sheetSaved,
                        $dryRun,
                        $aocs,
                        $aircraftTypes,
                        $crew,
                        &$stats,
                        &$clearedDates
                    ): bool {
                        if (! $headerFound) {
                            if ($rowNum > 25) {
                                return false;
                            }

                            $slugs = $this->buildHeaderSlugsFromCells($rowCells);
                            if ($this->isHeaderSlugRow($slugs)) {
                                $candidate = $this->buildColumnSpec($slugs);
                                if ($candidate !== null) {
                                    $spec = $candidate;
                                    $headerFound = true;

                                    return true;
                                }
                            }

                            return $rowNum < 25;
                        }

                        if ($spec === null) {
                            return false;
                        }

                        $record = $this->parseDataRow($rowCells, $spec, $aocs, $aircraftTypes, $stats);
                        if ($record === null) {
                            return true;
                        }

                        $batch[] = $record;
                        $sheetSaved++;

                        if (count($batch) >= self::STORE_BATCH_SIZE) {
                            if (! $dryRun) {
                                $this->store($batch, $clearedDates, $crew);
                            }
                            $batch = [];
                        }

                        return true;
                    }
                );

                if ($batch !== []) {
                    if (! $dryRun) {
                        $this->store($batch, $clearedDates, $crew);
                    }
                    $batch = [];
                }

                if ($sheetSaved > 0) {
                    $stats['sheets'][$sheetName] = $sheetSaved;
                    $stats['saved'] += $sheetSaved;
                }
            }
        } finally {
            $zip->close();
        }

        return true;
    }

    /**
     * @param  \Illuminate\Support\Collection<string, Aircraft>  $aircraftTypes
     * @param  array{sheets: array<string, int>, saved: int, skipped: array<string, int>, from: ?string, to: ?string}  $stats
     * @param  array<string, bool>  $clearedDates
     */
    private function importPhpSpreadsheetWorkbook(
        string $path,
        bool $dryRun,
        AocResolver $aocs,
        $aircraftTypes,
        CrewWriter $crew,
        array &$stats,
        array &$clearedDates
    ): void {
        $reader = IOFactory::createReaderForFile($path);
        $reader->setReadDataOnly(true);
        $sheetNames = method_exists($reader, 'listWorksheetNames')
            ? $reader->listWorksheetNames($path)
            : [];

        if ($sheetNames === []) {
            $book = $reader->load($path);
            foreach ($book->getAllSheets() as $ws) {
                $rows = $this->readSheet($ws, $aocs, $aircraftTypes, $stats);
                if ($rows === []) {
                    continue;
                }
                $stats['sheets'][$ws->getTitle()] = count($rows);
                $stats['saved'] += count($rows);
                if (! $dryRun) {
                    $this->store($rows, $clearedDates, $crew);
                }
            }
            $book->disconnectWorksheets();

            return;
        }

        $filteredSheets = array_values(array_filter(
            $sheetNames,
            fn (string $name): bool => ! $this->shouldSkipSheet($name)
        ));
        $selectedSheets = $filteredSheets !== [] ? $filteredSheets : $sheetNames;

        foreach ($selectedSheets as $sheetName) {
            $sheetReader = IOFactory::createReaderForFile($path);
            $sheetReader->setReadDataOnly(true);
            if (method_exists($sheetReader, 'setLoadSheetsOnly')) {
                $sheetReader->setLoadSheetsOnly([$sheetName]);
            }

            $book = $sheetReader->load($path);
            $ws = $book->getSheetByName($sheetName) ?? $book->getActiveSheet();
            $rows = $this->readSheet($ws, $aocs, $aircraftTypes, $stats);
            $book->disconnectWorksheets();
            unset($book, $sheetReader);

            if ($rows === []) {
                continue;
            }

            $stats['sheets'][$sheetName] = count($rows);
            $stats['saved'] += count($rows);
            if (! $dryRun) {
                $this->store($rows, $clearedDates, $crew);
            }
        }
    }

    private function shouldSkipSheet(string $sheetName): bool
    {
        $upper = strtoupper(trim($sheetName));
        if ($upper === '' || in_array($upper, self::SKIP_NON_JOB_SHEETS, true)) {
            return true;
        }

        return preg_match('/^(DASHBOARD|PIVOT|SUMMARY)\b/', $upper) === 1;
    }

    private function isZipFile(string $path): bool
    {
        $handle = @fopen($path, 'rb');
        if (! is_resource($handle)) {
            return false;
        }
        $magic = fread($handle, 2);
        fclose($handle);

        return $magic === 'PK';
    }

    /**
     * @param  \Illuminate\Support\Collection<string, Aircraft>  $aircraftTypes
     * @return array<int, array<string, mixed>>
     */
    private function readSheet(Worksheet $ws, AocResolver $aocs, $aircraftTypes, array &$stats): array
    {
        $last = $ws->getHighestDataRow();
        if ($last < 2) {
            return [];
        }

        $maxCol = $ws->getHighestDataColumn();
        if (strlen($maxCol) > 2 || (strcmp($maxCol, 'AZ') > 0 && strlen($maxCol) >= 2)) {
            $maxCol = 'AZ';
        }
        $maxColIndex = Coordinate::columnIndexFromString($maxCol);

        $header = null;
        for ($r = 1; $r <= min(25, $last); $r++) {
            $rawCells = [];
            for ($colIdx = 1; $colIdx <= $maxColIndex; $colIdx++) {
                $coord = Coordinate::stringFromColumnIndex($colIdx).$r;
                if ($ws->cellExists($coord)) {
                    $rawCells[$colIdx - 1] = $this->cellValue($ws->getCell($coord));
                }
            }

            $slugs = $this->buildHeaderSlugsFromCells($rawCells);
            if ($this->isHeaderSlugRow($slugs)) {
                $header = ['row' => $r, 'slugs' => $slugs];
                break;
            }
        }
        if (! $header) {
            return [];
        }

        $spec = $this->buildColumnSpec($header['slugs']);
        if ($spec === null) {
            return [];
        }

        $out = [];
        for ($rowNum = $header['row'] + 1; $rowNum <= $last; $rowNum++) {
            $row = [];
            foreach ($spec['neededCols'] as $colZeroIdx) {
                $coord = Coordinate::stringFromColumnIndex($colZeroIdx + 1).$rowNum;
                $row[$colZeroIdx] = $ws->cellExists($coord)
                    ? $this->cellValue($ws->getCell($coord))
                    : null;
            }

            $record = $this->parseDataRow($row, $spec, $aocs, $aircraftTypes, $stats);
            if ($record !== null) {
                $out[] = $record;
            }
        }

        return $out;
    }

    /**
     * @param  array<int, mixed>  $rawCells
     * @return array<int, string>
     */
    private function buildHeaderSlugsFromCells(array $rawCells): array
    {
        $slugs = [];
        foreach ($rawCells as $colIdx => $rawText) {
            if ($colIdx > self::MAX_SCAN_COLUMN_INDEX) {
                continue;
            }
            $normalized = (string) preg_replace('/\s+/', ' ', trim((string) $rawText));
            $slug = $normalized !== '' ? Str::slug($normalized, '_') : '';
            if ($slug === 'nodoc') {
                $slug = 'no_doc';
            }
            $slugs[$colIdx] = $slug;
        }

        return $slugs;
    }

    /**
     * @param  array<int, string>  $slugs
     */
    private function isHeaderSlugRow(array $slugs): bool
    {
        $nonEmptySlugs = array_values(array_filter($slugs, static fn (string $s): bool => $s !== ''));
        $hasDate = array_intersect($nonEmptySlugs, ['date', 'tanggal', 'plan_date', 'report_date']) !== [];
        $hasReg = array_intersect($nonEmptySlugs, [
            'a_c_reg', 'ac_reg', 'reg_a_c', 'reg_ac', 'aircraft_registration', 'registration', 'reg',
        ]) !== [];

        return $hasDate && $hasReg;
    }

    /**
     * @param  array<int, string>  $headerSlugs
     * @return array{
     *     colDate: int,
     *     colReg: int,
     *     colAction: ?int,
     *     hasExplicitCleaningCol: bool,
     *     colDocType: ?int,
     *     colTaskType: ?int,
     *     colSta: ?int,
     *     colShift: ?int,
     *     colStatus: ?int,
     *     colOperator: ?int,
     *     colAcType: ?int,
     *     colAcStatus: ?int,
     *     colNoDoc: ?int,
     *     colStart: ?int,
     *     colFinish: ?int,
     *     colTotalMp: ?int,
     *     colIndividualMhrs: ?int,
     *     colActualMhrs: ?int,
     *     colMpIds: ?int,
     *     mp: array<int, int>,
     *     neededCols: array<int, int>
     * }|null
     */
    private function buildColumnSpec(array $headerSlugs): ?array
    {
        $ix = [];
        $mp = [];
        foreach ($headerSlugs as $i => $slug) {
            if ($slug === '') {
                continue;
            }
            if (preg_match('/^mp_?(\d+)$/', $slug, $m)) {
                $mp[(int) $m[1]] = $i;
            } else {
                $ix[$slug] ??= $i;
            }
        }
        ksort($mp);

        $colDate = $this->firstCol($ix, ['date', 'tanggal', 'plan_date', 'report_date']);
        $colReg = $this->firstCol($ix, ['a_c_reg', 'ac_reg', 'reg_a_c', 'reg_ac', 'aircraft_registration', 'registration', 'reg']);
        $colAction = $this->firstCol($ix, [
            'cleaning_type', 'cleaning', 'jenis_cleaning', 'tipe_cleaning', 'cleaning_category',
            'action_taken_reason', 'action_taken_type', 'action_taken', 'activity',
            'work_performed', 'description', 'remarks', 'type', 'jenis', 'task',
        ]);
        $hasExplicitCleaningCol = isset($ix['cleaning_type'])
            || isset($ix['cleaning'])
            || isset($ix['jenis_cleaning'])
            || isset($ix['tipe_cleaning'])
            || isset($ix['cleaning_category']);
        $colDocType = $this->firstCol($ix, ['doc_type', 'doctype']);
        $colTaskType = $this->firstCol($ix, ['task_type', 'tipe_task']);
        if ($colDate === null || $colReg === null || ($colAction === null && $colDocType === null && $colTaskType === null)) {
            return null;
        }

        $colSta = $this->firstCol($ix, ['sta', 'station', 'bandara']);
        $colShift = $this->firstCol($ix, ['shift', 'regu']);
        $colStatus = $this->firstCol($ix, ['status']);
        $colOperator = $this->firstCol($ix, ['operator', 'airline', 'aoc']);
        $colAcType = $this->firstCol($ix, ['a_c_type', 'ac_type', 'type_ac', 'aircraft_type']);
        $colAcStatus = $this->firstCol($ix, ['a_c_status', 'ac_status', 'status_ac']);
        $colNoDoc = $this->firstCol($ix, ['no_doc', 'doc_no', 'doc_number', 'ref_no', 'flight_no', 'wo']);
        $colStart = $this->firstCol($ix, ['start_perform', 'start', 'mulai']);
        $colFinish = $this->firstCol($ix, ['finish_perform', 'finish', 'selesai']);
        $colTotalMp = $this->firstCol($ix, ['actual_mp', 'total_mp', 'total', 'man_power', 'mp']);
        $colIndividualMhrs = $this->firstCol($ix, ['individual_mhrs', 'individual_mh', 'ind_mhrs', 'ind_mh', 'mhrs_individual']);
        $colActualMhrs = $this->firstCol($ix, ['actual_mhrs', 'actual_mh', 'total_mhrs', 'total_mh', 'man_hours', 'man_hour', 'mh', 'mhrs']);
        $colMpIds = $this->firstCol($ix, ['mp_ids', 'mp_id', 'id_mp', 'crew']);

        $neededCols = array_values(array_unique(array_filter(array_merge([
            $colDate, $colReg, $colAction, $colDocType, $colTaskType, $colSta, $colShift,
            $colStatus, $colOperator, $colAcType, $colAcStatus, $colNoDoc, $colStart,
            $colFinish, $colTotalMp, $colIndividualMhrs, $colActualMhrs, $colMpIds,
        ], array_values($mp)), static fn ($c): bool => $c !== null)));

        return [
            'colDate' => $colDate,
            'colReg' => $colReg,
            'colAction' => $colAction,
            'hasExplicitCleaningCol' => $hasExplicitCleaningCol,
            'colDocType' => $colDocType,
            'colTaskType' => $colTaskType,
            'colSta' => $colSta,
            'colShift' => $colShift,
            'colStatus' => $colStatus,
            'colOperator' => $colOperator,
            'colAcType' => $colAcType,
            'colAcStatus' => $colAcStatus,
            'colNoDoc' => $colNoDoc,
            'colStart' => $colStart,
            'colFinish' => $colFinish,
            'colTotalMp' => $colTotalMp,
            'colIndividualMhrs' => $colIndividualMhrs,
            'colActualMhrs' => $colActualMhrs,
            'colMpIds' => $colMpIds,
            'mp' => $mp,
            'neededCols' => $neededCols,
        ];
    }

    /**
     * @param  array<int, mixed>  $row
     * @param  array<string, mixed>  $spec
     * @param  \Illuminate\Support\Collection<string, Aircraft>  $aircraftTypes
     * @param  array{sheets: array<string, int>, saved: int, skipped: array<string, int>, from: ?string, to: ?string}  $stats
     * @return array<string, mixed>|null
     */
    private function parseDataRow(array $row, array $spec, AocResolver $aocs, $aircraftTypes, array &$stats): ?array
    {
        $colDate = $spec['colDate'];
        $colReg = $spec['colReg'];
        $colAction = $spec['colAction'];
        $hasExplicitCleaningCol = $spec['hasExplicitCleaningCol'];
        $colDocType = $spec['colDocType'];
        $colTaskType = $spec['colTaskType'];
        $colSta = $spec['colSta'];
        $colShift = $spec['colShift'];
        $colStatus = $spec['colStatus'];
        $colOperator = $spec['colOperator'];
        $colAcType = $spec['colAcType'];
        $colAcStatus = $spec['colAcStatus'];
        $colNoDoc = $spec['colNoDoc'];
        $colStart = $spec['colStart'];
        $colFinish = $spec['colFinish'];
        $colTotalMp = $spec['colTotalMp'];
        $colIndividualMhrs = $spec['colIndividualMhrs'];
        $colActualMhrs = $spec['colActualMhrs'];
        $colMpIds = $spec['colMpIds'];
        $mp = $spec['mp'];

        $date = $this->parseDateValue($row[$colDate] ?? null);
        $reg = strtoupper(trim((string) ($row[$colReg] ?? '')));
        if ($date === null || $reg === '') {
            return null;
        }

        $action = $colAction !== null
            ? strtoupper(trim((string) preg_replace('/\s+/', ' ', (string) ($row[$colAction] ?? ''))))
            : '';
        $rawTaskType = $colTaskType !== null
            ? strtoupper(trim((string) preg_replace('/\s+/', ' ', (string) ($row[$colTaskType] ?? ''))))
            : '';
        $rawDocType = $colDocType !== null
            ? strtoupper(trim((string) preg_replace('/\s+/', ' ', (string) ($row[$colDocType] ?? ''))))
            : '';
        $rawAcStatus = $colAcStatus !== null ? strtoupper(trim((string) ($row[$colAcStatus] ?? ''))) : '';

        $type = $this->resolveCleaningType($action, $rawTaskType, $rawDocType, $rawAcStatus, $hasExplicitCleaningCol);
        if ($type === null) {
            $skipLabel = $action ?: ($rawDocType ?: ($rawTaskType ?: 'kosong'));
            $stats['skipped'][$skipLabel] = ($stats['skipped'][$skipLabel] ?? 0) + 1;

            return null;
        }

        $ids = [];
        $mpSlots = array_fill(1, 15, null);
        foreach ($mp as $mpIndex => $col) {
            $v = $this->normalizeWholeNumericString($row[$col] ?? null);
            if ($v !== '' && ! str_starts_with($v, '=') && ! str_starts_with($v, '#') && $v !== '-') {
                $ids[] = $v;
                if ($mpIndex >= 1 && $mpIndex <= 15 && $mpSlots[$mpIndex] === null) {
                    $mpSlots[$mpIndex] = mb_substr($v, 0, 100);
                }
            }
        }

        if ($ids === [] && $colMpIds !== null) {
            $rawIds = trim((string) ($row[$colMpIds] ?? ''));
            if ($rawIds !== '' && ! in_array(strtoupper($rawIds), ['N/A', 'NA', '-', 'NONE'], true)) {
                $ids = CrewWriter::refs(preg_replace('/\s*[\/|]+\s*/', ', ', $rawIds));
                foreach (array_slice($ids, 0, 15) as $idx => $idVal) {
                    $mpSlots[$idx + 1] = mb_substr($idVal, 0, 100);
                }
            }
        }

        $rawStart = $colStart !== null ? ($row[$colStart] ?? null) : null;
        $rawFinish = $colFinish !== null ? ($row[$colFinish] ?? null) : null;
        [$start, $end] = $this->window($date, $rawStart, $rawFinish);

        $explicitMp = $colTotalMp !== null && is_numeric($row[$colTotalMp] ?? null)
            ? (int) $row[$colTotalMp]
            : null;
        if ($explicitMp !== null && ($explicitMp <= 0 || $explicitMp > 50)) {
            $explicitMp = null;
        }

        $people = count($ids) > 0 ? count($ids) : ($explicitMp ?? 0);

        $explicitMh = $colActualMhrs !== null ? $this->parseHoursValue($row[$colActualMhrs] ?? null) : null;
        if ($explicitMh !== null && ($explicitMh < 0 || $explicitMh > 200)) {
            $explicitMh = null;
        }

        $explicitIndMh = $colIndividualMhrs !== null ? $this->parseHoursValue($row[$colIndividualMhrs] ?? null) : null;
        if ($explicitIndMh !== null && ($explicitIndMh < 0 || $explicitIndMh > 200)) {
            $explicitIndMh = null;
        }

        $manHour = null;
        if ($explicitMh !== null && $explicitMh > 0) {
            $manHour = round($explicitMh, 2);
        } elseif ($people > 0 && $start && $end) {
            $manHour = round($people * (strtotime($end) - strtotime($start)) / 3600, 2);
        } elseif ($explicitMh !== null) {
            $manHour = round($explicitMh, 2);
        }

        $individualMhrs = null;
        if ($explicitIndMh !== null && $explicitIndMh > 0) {
            $individualMhrs = round($explicitIndMh, 2);
        } elseif ($start && $end) {
            $individualMhrs = round((strtotime($end) - strtotime($start)) / 3600, 2);
        } elseif ($manHour !== null && $people > 0) {
            $individualMhrs = round($manHour / $people, 2);
        } elseif ($explicitIndMh !== null) {
            $individualMhrs = round($explicitIndMh, 2);
        }

        $rawStatus = strtoupper(trim((string) ($colStatus !== null ? ($row[$colStatus] ?? 'CLOSED') : 'CLOSED')));
        $status = match ($rawStatus) {
            'CLOSE', 'CLOSED', 'DONE', 'COMPLETED', 'SELESAI' => 'CLOSED',
            'OPEN', 'PENDING', 'HOLD' => 'OPEN',
            default => $rawStatus !== '' ? $rawStatus : 'CLOSED',
        };
        $rawOperator = $colOperator !== null ? trim((string) ($row[$colOperator] ?? '')) : '';
        if ($rawOperator === '' || str_starts_with($rawOperator, '=') || str_starts_with($rawOperator, '#')) {
            $rawOperator = (string) ($aocs->resolve($reg)?->name ?? $aircraftTypes->get($reg)?->maskapai ?? '');
        }

        $rawAcType = $colAcType !== null ? trim((string) ($row[$colAcType] ?? '')) : '';
        if ($rawAcType === '' || str_starts_with($rawAcType, '=') || str_starts_with($rawAcType, '#')) {
            $rawAcType = (string) ($aircraftTypes->get($reg)?->fleet ?? $aircraftTypes->get($reg)?->tipe ?? '');
        }

        $rawShift = $colShift !== null ? trim((string) ($row[$colShift] ?? '')) : '';
        $rawStation = $colSta !== null ? strtoupper(trim((string) ($row[$colSta] ?? ''))) : '';
        $rawNoDoc = $colNoDoc !== null ? $this->normalizeWholeNumericString($row[$colNoDoc] ?? null) : '';
        [$normalizedDocType, $normalizedNoDoc] = $this->normalizeDocFields($rawDocType, $rawNoDoc, $type);

        $record = [
            'aircraft_registration' => $reg,
            'date' => $date,
            'station' => $rawStation !== '' ? $rawStation : null,
            'shift' => ucfirst(strtolower($rawShift)) ?: 'Pagi',
            'type' => $type,
            'status' => $type === 'Transit' ? 'Closed' : ($status === 'OPEN' ? 'Open' : 'Closed'),
            'remarks' => null,
            'operator' => $rawOperator !== '' ? $rawOperator : null,
            'aircraft_type' => $rawAcType !== '' ? $rawAcType : null,
            'start_at' => $start,
            'end_at' => $end,
            'man_power' => $people > 0 ? $people : null,
            'man_hour' => $manHour,
            'individual_mhrs' => $individualMhrs,
            'mp_ids' => $ids !== [] ? implode(', ', $ids) : null,
            'ac_status' => $rawAcStatus !== '' ? $rawAcStatus : null,
            'task_type' => $rawTaskType !== '' ? $rawTaskType : null,
            'doc_type' => $normalizedDocType,
            'ref_no' => $normalizedNoDoc,
            'import_source' => self::SOURCE,
        ];
        for ($slot = 1; $slot <= 15; $slot++) {
            $record['mp_'.$slot] = $mpSlots[$slot];
        }

        $stats['from'] = $stats['from'] === null ? $date : min($stats['from'], $date);
        $stats['to'] = $stats['to'] === null ? $date : max($stats['to'], $date);

        return $record;
    }

    /**
     * @return array<int, array{name: string, target: string}>
     */
    private function readWorkbookManifest(ZipArchive $zip): array
    {
        $wbRaw = $zip->getFromName('xl/workbook.xml');
        $relsRaw = $zip->getFromName('xl/_rels/workbook.xml.rels');
        if (! is_string($wbRaw) || ! is_string($relsRaw)) {
            return [];
        }

        $wb = @simplexml_load_string($wbRaw);
        $rels = @simplexml_load_string($relsRaw);
        if (! $wb || ! $rels) {
            return [];
        }

        $relMap = [];
        foreach ($rels->Relationship as $rel) {
            $id = (string) $rel['Id'];
            $target = (string) $rel['Target'];
            if (str_starts_with($target, '/')) {
                $target = ltrim($target, '/');
            } elseif (! str_starts_with($target, 'xl/')) {
                $target = 'xl/'.ltrim($target, '/');
            }
            $relMap[$id] = $target;
        }

        $sheets = [];
        $relNs = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
        foreach ($wb->sheets->sheet as $sheet) {
            $name = (string) $sheet['name'];
            $attrs = $sheet->attributes($relNs);
            $rId = $attrs ? (string) $attrs['id'] : (string) $sheet['id'];
            if (isset($relMap[$rId])) {
                $sheets[] = ['name' => $name, 'target' => $relMap[$rId]];
            }
        }

        return $sheets;
    }

    /**
     * @return array<int, string>
     */
    private function readSharedStrings(ZipArchive $zip): array
    {
        $entryName = 'xl/sharedStrings.xml';
        if ($zip->locateName($entryName) === false) {
            return [];
        }

        $tmpFile = $this->extractEntryToTempFile($zip, $entryName);
        if ($tmpFile === null) {
            return [];
        }

        $strings = [];
        $reader = new XMLReader;

        try {
            if (! $reader->open($tmpFile)) {
                return [];
            }

            while ($reader->read()) {
                if ($reader->nodeType === XMLReader::ELEMENT && $reader->name === 'si') {
                    $xml = $reader->readOuterXml();
                    if ($xml === '') {
                        $strings[] = '';

                        continue;
                    }
                    $node = @simplexml_load_string($xml);
                    if (! $node) {
                        $strings[] = '';

                        continue;
                    }
                    if (isset($node->t)) {
                        $strings[] = (string) $node->t;
                    } elseif (isset($node->r)) {
                        $text = '';
                        foreach ($node->r as $run) {
                            $text .= (string) $run->t;
                        }
                        $strings[] = $text;
                    } else {
                        $strings[] = '';
                    }
                }
            }
        } finally {
            $reader->close();
            @unlink($tmpFile);
        }

        return $strings;
    }

    /**
     * @param  array<int, string>  $sharedStrings
     * @param  callable(array<int, mixed>, int): bool  $onRow  Returns false to abort reading remaining rows
     */
    private function streamWorksheetXml(
        ZipArchive $zip,
        string $entryName,
        array $sharedStrings,
        callable $onRow
    ): void {
        $tmpFile = $this->extractEntryToTempFile($zip, $entryName);
        if ($tmpFile === null) {
            return;
        }

        $reader = new XMLReader;

        try {
            if (! $reader->open($tmpFile)) {
                return;
            }

            $inRow = false;
            $inCell = false;
            $skipCell = false;
            $rowNum = 0;
            $nextColIdx = 0;
            $rowCells = [];
            $cellColIdx = 0;
            $cellType = '';
            $cellVal = null;
            $colIndexCache = [];

            while ($reader->read()) {
                $type = $reader->nodeType;
                $name = $reader->name;

                if ($type === XMLReader::ELEMENT) {
                    if ($name === 'row') {
                        $inRow = true;
                        $rowAttr = $reader->getAttribute('r');
                        $rowNum = $rowAttr !== null && is_numeric($rowAttr) ? (int) $rowAttr : ($rowNum + 1);
                        $nextColIdx = 0;
                        $rowCells = [];

                        if ($reader->isEmptyElement) {
                            $inRow = false;
                        }
                    } elseif ($inRow && $name === 'c') {
                        $ref = $reader->getAttribute('r');
                        if ($ref !== null && preg_match('/^([A-Z]+)\d+$/i', $ref, $m)) {
                            $letters = strtoupper($m[1]);
                            $cellColIdx = $colIndexCache[$letters] ??= (Coordinate::columnIndexFromString($letters) - 1);
                            $nextColIdx = $cellColIdx + 1;
                        } else {
                            $cellColIdx = $nextColIdx++;
                        }

                        if ($cellColIdx > self::MAX_SCAN_COLUMN_INDEX) {
                            $inCell = false;
                            $skipCell = true;

                            continue;
                        }

                        $cellType = (string) ($reader->getAttribute('t') ?? '');
                        $cellVal = null;
                        $skipCell = false;
                        $inCell = ! $reader->isEmptyElement;
                    } elseif ($inCell && ! $skipCell && $name === 'v') {
                        $raw = $reader->readString();
                        $cellVal = $this->decodeCellValue($raw, $cellType, $sharedStrings);
                    } elseif ($inCell && ! $skipCell && $name === 'is') {
                        $cellVal = $reader->readString();
                    }
                } elseif ($type === XMLReader::END_ELEMENT) {
                    if ($name === 'c' && $inCell) {
                        if ($cellVal !== null && $cellVal !== '') {
                            $rowCells[$cellColIdx] = $cellVal;
                        }
                        $inCell = false;
                        $skipCell = false;
                    } elseif ($name === 'row' && $inRow) {
                        $inRow = false;
                        if ($rowCells !== []) {
                            $keepReading = $onRow($rowCells, $rowNum);
                            $rowCells = [];
                            if ($keepReading === false) {
                                break;
                            }
                        }
                    }
                }
            }
        } finally {
            $reader->close();
            @unlink($tmpFile);
        }
    }

    /**
     * @param  array<int, string>  $sharedStrings
     */
    private function decodeCellValue(string $raw, string $cellType, array $sharedStrings): mixed
    {
        if ($raw === '') {
            return null;
        }

        return match ($cellType) {
            's' => $sharedStrings[(int) $raw] ?? null,
            'b' => $raw === '1' ? 'TRUE' : 'FALSE',
            'e' => null,
            default => $raw,
        };
    }

    private function extractEntryToTempFile(ZipArchive $zip, string $entryName): ?string
    {
        $stream = $zip->getStream($entryName);
        if (! is_resource($stream)) {
            return null;
        }

        $tmpFile = tempnam(sys_get_temp_dir(), 'aiec_xml_');
        if (! is_string($tmpFile)) {
            fclose($stream);

            return null;
        }

        $out = fopen($tmpFile, 'wb');
        if (! is_resource($out)) {
            fclose($stream);
            @unlink($tmpFile);

            return null;
        }

        stream_copy_to_stream($stream, $out);
        fclose($out);
        fclose($stream);

        return $tmpFile;
    }

    /**
     * @param  array<string, int>  $indexMap
     * @param  array<int, string>  $candidates
     */
    private function firstCol(array $indexMap, array $candidates): ?int
    {
        foreach ($candidates as $candidate) {
            if (isset($indexMap[$candidate])) {
                return $indexMap[$candidate];
            }
        }

        return null;
    }

    private function cellValue(Cell $cell): mixed
    {
        if ($cell->isFormula()) {
            $cached = $cell->getOldCalculatedValue();
            if ($cached !== null && (! is_string($cached) || ! str_starts_with($cached, '#'))) {
                return $cached;
            }

            try {
                $calculated = $cell->getCalculatedValue();
                if ($calculated !== null && (! is_string($calculated) || ! str_starts_with($calculated, '#'))) {
                    return $calculated;
                }
            } catch (\Throwable) {
                return null;
            }

            return null;
        }

        return $cell->getValue();
    }

    private function parseHoursValue(mixed $raw): ?float
    {
        if ($raw === null || $raw === '') {
            return null;
        }

        if (is_numeric($raw)) {
            return (float) $raw;
        }

        if (! is_string($raw)) {
            return null;
        }

        $clean = trim($raw);
        if ($clean === '' || str_starts_with($clean, '=') || str_starts_with($clean, '#')) {
            return null;
        }

        if (preg_match('/^(\d{1,3}):(\d{2})(?::(\d{2}))?$/', $clean, $m)) {
            $hours = (int) $m[1];
            $minutes = (int) $m[2];
            $seconds = isset($m[3]) ? (int) $m[3] : 0;

            return round($hours + ($minutes / 60) + ($seconds / 3600), 2);
        }

        $normalized = str_replace(',', '.', $clean);

        return is_numeric($normalized) ? (float) $normalized : null;
    }

    private function resolveCleaningType(
        string $action,
        string $taskType = '',
        string $docType = '',
        string $acStatus = '',
        bool $hasExplicitCleaningCol = false
    ): ?string {
        if ($action !== '' && isset(self::TYPES[$action])) {
            return self::TYPES[$action];
        }

        if ($docType !== '' && isset(self::TYPES[$docType])) {
            return self::TYPES[$docType];
        }

        if ($taskType !== '' && isset(self::TYPES[$taskType])) {
            return self::TYPES[$taskType];
        }

        $haystack = trim($action.' '.$docType.' '.$taskType);
        if ($haystack !== '') {
            $patterns = [
                '/\bDCI\b|DEEP\s+CLEANING\s+INTERIOR/i' => 'DCI',
                '/\bDCE\b|DEEP\s+CLEANING\s+EXTERIOR/i' => 'DCE',
                '/\bGCI\b|GENERAL\s+(?:CLEANING\s+)?INTERIOR|\bGC\s+INTERIOR\b/i' => 'GCI',
                '/\bGCE\b|GENERAL\s+(?:CLEANING\s+)?EXTERIOR|\bGC\s+EXTERIOR\b/i' => 'GCE',
                '/\bDBI\b|DAILY\s+BEAUTIFICATION/i' => 'DBI',
                '/\bLGT\b|LAVATORY\s+GALLEY\s+TREATMENT/i' => 'LGT',
                '/\bTRANSIT\b|\bTURN\s*AROUND\b|\bTURNAROUND\b|\bQUICK\s+CLEAN/i' => 'Transit',
            ];

            foreach ($patterns as $regex => $mapped) {
                if (preg_match($regex, $haystack) === 1) {
                    return $mapped;
                }
            }

            if (preg_match('/CLEANING|CLEAN|VACUUM|VACUM|WIPING|MOPPING|SANITIZ|DISINFECT|\bWASH\b|\bPOLISH\b|DETAILING|BEAUTIFICATION|LAVATORY|GALLEY|PEMBERSIHAN|BERSIH|CUCI|SEDOT|KARPET|KABIN|INTERIOR|EKSTERIOR|\bGENERAL\b/i', $haystack) === 1) {
                return $acStatus === 'TRANSIT' ? 'Transit' : 'GCI';
            }
        }

        if (in_array($docType, ['AIEC', 'CLEANING'], true) || in_array($taskType, ['CLEANING', 'AIEC'], true)) {
            return $acStatus === 'TRANSIT' ? 'Transit' : 'GCI';
        }

        if ($hasExplicitCleaningCol && $action !== '' && ! in_array($action, ['-', 'N/A', 'NA', 'NONE'], true)) {
            return mb_substr(ucwords(strtolower($action)), 0, 60);
        }

        return null;
    }

    private function normalizeWholeNumericString(mixed $raw): string
    {
        if ($raw === null || is_bool($raw)) {
            return '';
        }

        if (is_int($raw)) {
            return (string) $raw;
        }

        if (is_float($raw)) {
            if (floor($raw) === $raw) {
                return sprintf('%.0f', $raw);
            }

            return trim((string) $raw);
        }

        $text = trim((string) $raw);
        if ($text === '') {
            return '';
        }

        if (preg_match('/^\d+\.0+$/', $text) === 1) {
            return (string) preg_replace('/\.0+$/', '', $text);
        }

        if (preg_match('/^\d+(?:\.\d+)?[eE][+\-]?\d+$/', $text) === 1 && is_numeric($text)) {
            $num = (float) $text;
            if (floor($num) === $num) {
                return sprintf('%.0f', $num);
            }
        }

        return $text;
    }

    /**
     * Normalizes messy Excel DOC TYPE & NO. DOC variants such as "W/O", "W/0",
     * "W/O 2325770", "WO/2311490", or swapped WO numbers placed in DOC TYPE.
     *
     * @return array{0: ?string, 1: ?string}
     */
    private function normalizeDocFields(string $rawDocType, string $rawNoDoc, string $type): array
    {
        $doc = $this->normalizeWholeNumericString((string) preg_replace('/\s+/', ' ', trim($rawDocType)));
        $doc = strtoupper($doc);
        $no = $this->normalizeWholeNumericString((string) preg_replace('/\s+/', ' ', trim($rawNoDoc)));

        if (in_array($doc, ['', '-', 'N/A', 'NA', 'NONE'], true)) {
            $doc = '';
        }
        if (in_array(strtoupper($no), ['', '-', 'N/A', 'NA', 'NONE'], true)) {
            $no = '';
        }

        if (preg_match('/^(?:W\/?O|W\/0|WLO)[\s\/\-:#]+([A-Z0-9\-\/]+)$/i', $doc, $m) === 1) {
            $doc = 'WO';
            if ($no === '' || (in_array($type, ['DCI', 'DCE'], true) && in_array(strtoupper($no), ['RON', 'TRANSIT'], true))) {
                $no = strtoupper(trim($m[1]));
            }
        } elseif (in_array($doc, ['W/O', 'W/0', 'WO'], true)) {
            $doc = 'WO';
        }

        if (preg_match('/^(?:W\/?O)[\s\/\-:#]+([A-Z0-9\-]+)$/i', $no, $m) === 1) {
            $no = strtoupper(trim($m[1]));
            if ($doc === '') {
                $doc = 'WO';
            }
        }

        if (in_array($type, ['DCI', 'DCE'], true) && preg_match('/^\d{5,9}$/', $doc) === 1) {
            if ($no === '' || in_array(strtoupper($no), ['RON', 'TRANSIT'], true)) {
                $no = $doc;
                $doc = 'WO';
            }
        }

        return [
            $doc !== '' ? mb_substr($doc, 0, 60) : null,
            $no !== '' ? mb_substr($no, 0, 100) : null,
        ];
    }

    private function parseDateValue(mixed $raw): ?string
    {
        if ($raw instanceof \DateTimeInterface) {
            return Carbon::instance($raw)->toDateString();
        }

        if (is_numeric($raw)) {
            $serial = (float) $raw;
            if ($serial >= 25000 && $serial <= 70000) {
                try {
                    return Carbon::instance(ExcelDate::excelToDateTimeObject($serial))->toDateString();
                } catch (\Throwable) {
                    return null;
                }
            }

            return null;
        }

        if (! is_string($raw) || trim($raw) === '') {
            return null;
        }

        $text = trim($raw);
        $translated = (string) preg_replace(
            [
                '/\bJanuari\b/i', '/\bFebruari\b/i', '/\bPebruari\b/i', '/\bMaret\b/i',
                '/\bMei\b/i', '/\bJuni\b/i', '/\bJuli\b/i', '/\bAgustus\b/i',
                '/\bAgu\b/i', '/\bAgst\b/i', '/\bOkt\b/i', '/\bOktober\b/i',
                '/\bNop\b/i', '/\bNopember\b/i', '/\bDes\b/i', '/\bDesember\b/i',
            ],
            [
                'January', 'February', 'February', 'March',
                'May', 'June', 'July', 'August',
                'Aug', 'Aug', 'Oct', 'October',
                'Nov', 'November', 'Dec', 'December',
            ],
            $text
        );

        if (preg_match('/^\d{1,2}-[A-Za-z]{3}-(\d{2}|\d{4})$/', $translated, $m)) {
            $format = strlen($m[1]) === 2 ? 'j-M-y' : 'j-M-Y';
            try {
                return Carbon::createFromFormat($format, $translated)->toDateString();
            } catch (\Throwable) {
            }
        }

        if (preg_match('/^(\d{1,2})[\/\-\.](\d{1,2})[\/\-\.](\d{4})$/', $translated, $m)) {
            $first = (int) $m[1];
            $second = (int) $m[2];
            $format = $second > 12 ? 'n/j/Y' : 'j/n/Y';
            try {
                return Carbon::createFromFormat($format, "{$first}/{$second}/{$m[3]}")->toDateString();
            } catch (\Throwable) {
            }
        }

        try {
            return Carbon::parse($translated)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * @return array{0: ?string, 1: ?string} datetimes; a finish at or before the start rolls to the next day
     */
    private function window(string $date, mixed $start, mixed $end): array
    {
        $startMin = $this->parseTimeMinutes($start);
        $endMin = $this->parseTimeMinutes($end);
        if ($startMin === null || $endMin === null) {
            return [null, null];
        }

        $s = Carbon::parse($date)->addMinutes($startMin);
        $e = Carbon::parse($date)->addMinutes($endMin);
        if ($e->lte($s)) {
            $e->addDay();
        }
        // No cleaning job takes longer than this; such a row is a data-entry slip and must not inflate man hours
        if ($s->diffInMinutes($e) > config('kpi.max_job_hours', 14) * 60) {
            return [null, null];
        }

        return [$s->toDateTimeString(), $e->toDateTimeString()];
    }

    private function parseTimeMinutes(mixed $raw): ?int
    {
        if (is_numeric($raw)) {
            $num = (float) $raw;
            if ($num >= 1 && floor($num) === $num) {
                return null;
            }

            return (int) round(fmod($num, 1) * 1440);
        }

        if (is_string($raw) && preg_match('/^(\d{1,2})[:;](\d{2})/', trim($raw), $m)) {
            $h = (int) $m[1];
            $min = (int) $m[2];
            if ($h >= 0 && $h <= 23 && $min >= 0 && $min <= 59) {
                return ($h * 60) + $min;
            }
        }

        return null;
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @param  array<string, bool>  $clearedDates
     */
    private function store(array $rows, array &$clearedDates, CrewWriter $crew): void
    {
        $distinctDates = array_values(array_unique(array_filter(array_column($rows, 'date'))));
        if ($distinctDates === []) {
            return;
        }

        $datesToClear = array_values(array_filter(
            $distinctDates,
            static fn (string $dt): bool => ! isset($clearedDates[$dt])
        ));
        foreach ($datesToClear as $dt) {
            $clearedDates[$dt] = true;
        }

        $now = now();

        DB::transaction(function () use ($rows, $datesToClear, $now, $crew): void {
            foreach (array_chunk($datesToClear, 50) as $dateChunk) {
                $old = AircraftCleaning::where('import_source', self::SOURCE)
                    ->whereIn('date', $dateChunk);
                $oldIds = (clone $old)->pluck('id')->all();
                if ($oldIds !== []) {
                    $crew->forget('aircraft_cleaning', $oldIds);
                }
                $old->delete();
            }

            foreach (array_chunk($rows, 200) as $chunk) {
                $woNumbers = [];
                foreach ($chunk as $r) {
                    if (in_array($r['type'], ['DCI', 'DCE'], true) && ! empty($r['ref_no'])) {
                        $wo = trim((string) $r['ref_no']);
                        if ($wo !== '' && strtoupper($wo) !== 'N/A') {
                            $woNumbers[$wo] = true;
                        }
                    }
                }

                $djaMap = $woNumbers !== []
                    ? DailyJobAssignment::whereIn('task_id', array_keys($woNumbers))->get()->keyBy('task_id')
                    : collect();
                $woLogMap = $woNumbers !== []
                    ? WoLog::whereIn('wo_number', array_keys($woNumbers))->get()->keyBy('wo_number')
                    : collect();

                $before = (int) AircraftCleaning::max('id');
                AircraftCleaning::insert(array_map(fn ($r) => $r + ['created_at' => $now, 'updated_at' => $now], $chunk));
                $ids = AircraftCleaning::where('id', '>', $before)->orderBy('id')->pluck('id')->all();

                $pivot = [];
                foreach ($chunk as $i => $r) {
                    if (isset($ids[$i]) && $r['mp_ids']) {
                        array_push($pivot, ...$crew->rows('aircraft_cleaning', $ids[$i], CrewWriter::refs($r['mp_ids']), $r['man_hour'], $r['date'], $r['station'], $r['shift']));
                    }
                    if (in_array($r['type'], ['DCI', 'DCE'], true) && ! empty($r['ref_no']) && strtoupper((string) $r['ref_no']) !== 'N/A') {
                        $this->syncDciDceWoLog($r, $djaMap, $woLogMap);
                    }
                }
                if ($pivot !== []) {
                    foreach (array_chunk($pivot, 500) as $part) {
                        JobCrew::insert($part);
                    }
                }
            }
        });
    }

    /**
     * Routes AIEC DCI & DCE WO documents to DailyJobAssignment (Planned WoLog) if matched,
     * or Unplanned WoLog (local database only, never pushed to Google Sheet DJA R01) if Closed.
     *
     * @param  array<string, mixed>  $r
     * @param  \Illuminate\Support\Collection<string, DailyJobAssignment>  $djaMap
     * @param  \Illuminate\Support\Collection<string, WoLog>  $woLogMap
     */
    private function syncDciDceWoLog(array $r, $djaMap, $woLogMap): void
    {
        $woNumber = trim((string) $r['ref_no']);
        if ($woNumber === '') {
            return;
        }

        $dja = $djaMap->get($woNumber);
        $existing = $woLogMap->get($woNumber);
        $status = $r['status'] ?? 'Closed';

        if ($dja) {
            if ($existing) {
                $existing->update([
                    'dja_id' => $dja->id,
                    'status' => $status,
                    'act_station' => $r['station'] ?? $existing->act_station ?? $dja->station,
                    'close_date' => $status === 'Closed' ? ($existing->close_date ?? $r['date']) : $existing->close_date,
                    'man_power' => $r['man_power'] ?? $existing->man_power,
                    'man_hour' => $r['man_hour'] ?? $existing->man_hour,
                    'wo_category' => $existing->wo_category ?? $r['type'],
                    'is_submitted' => true,
                ]);
            } else {
                $created = WoLog::create([
                    'dja_id' => $dja->id,
                    'wo_number' => $woNumber,
                    'aircraft_registration' => $r['aircraft_registration'] ?: $dja->aircraft_registration,
                    'plan_station' => $dja->station,
                    'act_station' => $r['station'] ?? $dja->station,
                    'operator' => $r['operator'] ?? $dja->operator,
                    'description' => $r['type'].' - '.($dja->description ?: $r['type']),
                    'status' => $status,
                    'date' => $r['date'] ?: $dja->date,
                    'close_date' => $status === 'Closed' ? $r['date'] : null,
                    'wo_category' => $r['type'],
                    'man_power' => $r['man_power'],
                    'man_hour' => $r['man_hour'],
                    'is_submitted' => true,
                ]);
                $woLogMap->put($woNumber, $created);
            }

            return;
        }

        if ($status !== 'Closed') {
            return;
        }

        if ($existing) {
            if (strtolower((string) $existing->status) !== 'closed') {
                $existing->update([
                    'status' => 'Closed',
                    'close_date' => $r['date'],
                    'man_power' => $r['man_power'] ?? $existing->man_power,
                    'man_hour' => $r['man_hour'] ?? $existing->man_hour,
                    'is_submitted' => true,
                ]);
            }

            return;
        }

        $created = WoLog::create([
            'dja_id' => null,
            'wo_number' => $woNumber,
            'aircraft_registration' => $r['aircraft_registration'],
            'plan_station' => $r['station'],
            'act_station' => $r['station'],
            'operator' => $r['operator'],
            'description' => $r['type'],
            'status' => 'Closed',
            'date' => $r['date'],
            'close_date' => $r['date'],
            'wo_category' => $r['type'],
            'man_power' => $r['man_power'],
            'man_hour' => $r['man_hour'],
            'is_submitted' => true,
        ]);
        $woLogMap->put($woNumber, $created);
    }
}

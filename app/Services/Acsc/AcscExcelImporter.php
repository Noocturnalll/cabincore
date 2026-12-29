<?php

namespace App\Services\Acsc;

use App\Models\AcscDefect;
use App\Models\AcscInspection;
use App\Models\Aircraft;
use App\Support\DocNoNormalizer;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class AcscExcelImporter
{
    /**
     * Standard ACSC area score column keys.
     *
     * @var array<int, string>
     */
    public const AREA_KEYS = [
        'COCKPIT',
        'CABIN',
        'LAVATORIES',
        'GALLEYS',
        'DOORS',
        'OTHERS',
        'EXTERIOR',
    ];

    public function __construct(
        protected AcscFleetService $fleetService,
        protected AcscSummaryService $summaryService,
        protected AcscDefectStatusResolver $statusResolver,
        protected AcscInspectionService $inspectionService
    ) {}

    /**
     * Import ACSC inspections and findings from a 2-sheet Excel workbook.
     *
     * @return array{inspections_created: int, inspections_updated: int, defects_imported: int, skipped: int, from: ?string, to: ?string}
     */
    public function import(string $filePath, bool $dryRun = false): array
    {
        if (! is_file($filePath)) {
            throw new InvalidArgumentException("File tidak ditemukan: {$filePath}");
        }

        $spreadsheet = IOFactory::load($filePath);
        $inspSheet = $this->findSheet($spreadsheet->getAllSheets(), 'inspections') ?? $spreadsheet->getSheet(0);
        $findingsSheet = $this->findSheet($spreadsheet->getAllSheets(), 'findings');

        $inspRows = $this->readSheetRows($inspSheet);
        if ($inspRows === []) {
            throw new InvalidArgumentException('Sheet Inspections kosong atau tidak memiliki header yang valid.');
        }

        $findingsByKey = [];
        if ($findingsSheet !== null) {
            $findingRows = $this->readSheetRows($findingsSheet);
            foreach ($findingRows as $row) {
                $date = $this->parseDate($row['tanggal'] ?? $row['date'] ?? null);
                $acReg = strtoupper(trim((string) ($row['ac reg'] ?? $row['ac_reg'] ?? $row['registration'] ?? '')));
                if ($date === null || $acReg === '') {
                    continue;
                }
                $key = "{$date}|{$acReg}";
                $findingsByKey[$key][] = $row;
            }
        }

        $hasFindingsSheet = $findingsSheet !== null;
        $statusLookup = $this->statusResolver->lookup();
        $aircraftMap = Aircraft::query()
            ->get(['registration', 'maskapai', 'tipe', 'type_raw'])
            ->keyBy(fn (Aircraft $ac) => strtoupper(trim((string) $ac->registration)));

        $stats = [
            'inspections_created' => 0,
            'inspections_updated' => 0,
            'defects_imported' => 0,
            'skipped' => 0,
            'from' => null,
            'to' => null,
        ];

        $affectedRegs = [];
        $parsedInspections = [];

        foreach ($inspRows as $row) {
            $date = $this->parseDate($row['tanggal'] ?? $row['date'] ?? null);
            $acReg = strtoupper(trim((string) ($row['ac reg'] ?? $row['ac_reg'] ?? $row['registration'] ?? '')));
            if ($date === null || $acReg === '') {
                $stats['skipped']++;

                continue;
            }

            $acModel = $aircraftMap->get($acReg);
            $operator = trim((string) ($row['operator'] ?? '')) ?: ($acModel?->maskapai ?? '');
            $type = trim((string) ($row['type'] ?? '')) ?: ($acModel?->tipe ?? $acModel?->type_raw ?? '');
            $rawAoc = trim((string) ($row['aoc'] ?? ''));
            $aoc = $this->summaryService->normalizeAoc($rawAoc)
                ?? $this->summaryService->normalizeAoc($operator)
                ?? ($rawAoc !== '' ? strtoupper($rawAoc) : '');

            $staSector = strtoupper(trim((string) ($row['sta/sector'] ?? $row['sta sector'] ?? $row['sta'] ?? '')));
            if ($staSector === '') {
                $staSector = 'CGK';
            }

            $surveyor = trim((string) ($row['surveyor'] ?? ''));
            $remarks = trim((string) ($row['remarks'] ?? ''));
            $scoreTotal = $this->parseScore($row['skor total'] ?? $row['score total'] ?? $row['score'] ?? null) ?? 0.0;
            $grade = strtoupper(trim((string) ($row['grade'] ?? '')));
            if ($grade === '') {
                $grade = $this->gradeFromScore($scoreTotal);
            }

            $areaScores = [];
            foreach (self::AREA_KEYS as $areaKey) {
                $colKey = 'skor '.strtolower($areaKey);
                $altKey = 'score '.strtolower($areaKey);
                $val = $this->parseScore($row[$colKey] ?? $row[$altKey] ?? null);
                $areaScores[$areaKey] = $val;
            }

            $jmlFindingRaw = $row['jml finding'] ?? $row['jumlah finding'] ?? $row['defect'] ?? null;
            $jmlFinding = is_numeric($jmlFindingRaw) ? (int) $jmlFindingRaw : null;

            $createdAt = null;
            $jam = trim((string) ($row['jam'] ?? $row['time'] ?? ''));
            if ($jam !== '' && preg_match('/^(\d{1,2}):(\d{2})/', $jam, $m)) {
                $createdAt = Carbon::parse($date, 'Asia/Jakarta')
                    ->setTime((int) $m[1], (int) $m[2], 0)
                    ->utc();
            }

            $key = "{$date}|{$acReg}";
            $matchedFindings = $findingsByKey[$key] ?? [];

            $parsedInspections[] = [
                'date' => $date,
                'ac_reg' => $acReg,
                'operator' => $operator !== '' ? $operator : null,
                'type' => $type !== '' ? $type : null,
                'aoc' => $aoc !== '' ? $aoc : null,
                'sta_sector' => $staSector,
                'surveyor' => $surveyor !== '' ? $surveyor : null,
                'remarks' => $remarks !== '' ? $remarks : null,
                'score_total' => $scoreTotal,
                'grade' => $grade,
                'area_scores' => $areaScores,
                'created_at' => $createdAt,
                'jml_finding' => $jmlFinding,
                'findings' => $matchedFindings,
            ];

            if ($stats['from'] === null || $date < $stats['from']) {
                $stats['from'] = $date;
            }
            if ($stats['to'] === null || $date > $stats['to']) {
                $stats['to'] = $date;
            }
        }

        if ($dryRun) {
            foreach ($parsedInspections as $entry) {
                $exists = AcscInspection::query()
                    ->whereDate('date', $entry['date'])
                    ->where('ac_reg', $entry['ac_reg'])
                    ->exists();
                if ($exists) {
                    $stats['inspections_updated']++;
                } else {
                    $stats['inspections_created']++;
                }
                if ($hasFindingsSheet && ($entry['findings'] !== [] || $entry['jml_finding'] === 0)) {
                    $stats['defects_imported'] += count($entry['findings']);
                }
            }

            return $stats;
        }

        DB::transaction(function () use ($parsedInspections, $hasFindingsSheet, $statusLookup, &$stats, &$affectedRegs): void {
            $now = now();

            foreach ($parsedInspections as $entry) {
                $existing = AcscInspection::query()
                    ->whereDate('date', $entry['date'])
                    ->where('ac_reg', $entry['ac_reg'])
                    ->first();

                $attributes = [
                    'ac_reg' => $entry['ac_reg'],
                    'operator' => $entry['operator'],
                    'type' => $entry['type'],
                    'aoc' => $entry['aoc'],
                    'sta_sector' => $entry['sta_sector'],
                    'date' => $entry['date'],
                    'surveyor' => $entry['surveyor'],
                    'remarks' => $entry['remarks'],
                    'score_total' => $entry['score_total'],
                    'grade' => $entry['grade'],
                    'area_scores' => $entry['area_scores'],
                ];

                if ($existing !== null) {
                    $existing->fill($attributes);
                    if ($entry['created_at'] !== null) {
                        $existing->created_at = $entry['created_at'];
                    }
                    $existing->save();
                    $inspection = $existing;
                    $stats['inspections_updated']++;
                } else {
                    $inspection = new AcscInspection($attributes);
                    if ($entry['created_at'] !== null) {
                        $inspection->created_at = $entry['created_at'];
                    }
                    $inspection->save();
                    $stats['inspections_created']++;
                }

                // Never delete existing acsc_inspection_items: Excel exports do not include item-level ratings.
                if ($hasFindingsSheet && ($entry['findings'] !== [] || $entry['jml_finding'] === 0)) {
                    $inspection->defects()->delete();
                    $defectsBatch = [];

                    foreach ($entry['findings'] as $fRow) {
                        $noDoc = DocNoNormalizer::normalizeOrEmpty($fRow['no. doc'] ?? $fRow['no doc'] ?? $fRow['no_doc'] ?? '');
                        $rawStatus = trim((string) ($fRow['status'] ?? ''));
                        $status = $this->statusResolver->resolve($noDoc, $rawStatus !== '' ? $rawStatus : null, $statusLookup);
                        $photos = $this->extractDrivePhotos($fRow);

                        $defectsBatch[] = [
                            'inspection_id' => $inspection->id,
                            'area' => strtoupper(trim((string) ($fRow['area'] ?? 'CABIN'))) ?: 'CABIN',
                            'doc_type' => trim((string) ($fRow['doc type'] ?? $fRow['doc_type'] ?? 'CML')) ?: 'CML',
                            'no_doc' => $noDoc,
                            'status' => $status,
                            'description' => trim((string) ($fRow['finding desc'] ?? $fRow['description'] ?? '')),
                            'photos' => json_encode($photos),
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                    }

                    if ($defectsBatch !== []) {
                        AcscDefect::insert($defectsBatch);
                        $stats['defects_imported'] += count($defectsBatch);
                    }
                }

                $affectedRegs[$entry['ac_reg']] = true;
            }

            foreach (array_keys($affectedRegs) as $reg) {
                $this->inspectionService->rebuildAircraftSummary($reg);
            }
        });

        return $stats;
    }

    /**
     * Find a worksheet by case-insensitive title match.
     *
     * @param  array<int, Worksheet>  $sheets
     */
    private function findSheet(array $sheets, string $expectedName): ?Worksheet
    {
        $needle = strtolower(trim($expectedName));
        foreach ($sheets as $sheet) {
            if (strtolower(trim($sheet->getTitle())) === $needle) {
                return $sheet;
            }
        }

        return null;
    }

    /**
     * Read worksheet rows keyed by normalized Row 1 header names.
     *
     * @return array<int, array<string, mixed>>
     */
    private function readSheetRows(Worksheet $sheet): array
    {
        $highestRow = $sheet->getHighestDataRow();
        $highestColIdx = Coordinate::columnIndexFromString($sheet->getHighestDataColumn());
        if ($highestRow < 2 || $highestColIdx < 1) {
            return [];
        }

        $highestCol = Coordinate::stringFromColumnIndex($highestColIdx);
        $rawRows = $sheet->rangeToArray("A1:{$highestCol}{$highestRow}", null, true, false, false);
        if ($rawRows === []) {
            return [];
        }

        $headerRow = array_shift($rawRows);
        $headers = [];
        foreach ($headerRow as $idx => $label) {
            $headers[$idx] = $this->normalizeHeader((string) ($label ?? ''));
        }

        $result = [];
        foreach ($rawRows as $rawRow) {
            $hasValue = false;
            $mapped = [];
            foreach ($headers as $idx => $key) {
                if ($key === '') {
                    continue;
                }
                $val = $rawRow[$idx] ?? null;
                if ($val !== null && trim((string) $val) !== '') {
                    $hasValue = true;
                }
                $mapped[$key] = $val;
            }
            if ($hasValue) {
                $result[] = $mapped;
            }
        }

        return $result;
    }

    private function normalizeHeader(string $header): string
    {
        $cleaned = preg_replace('/\s+/', ' ', trim($header));

        return strtolower((string) $cleaned);
    }

    private function parseDate(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        if (is_numeric($value) && (float) $value > 20000) {
            try {
                return ExcelDate::excelToDateTimeObject((float) $value)->format('Y-m-d');
            } catch (\Throwable) {
                return null;
            }
        }

        $str = trim((string) $value);
        if ($str === '') {
            return null;
        }

        foreach (['Y-m-d', 'd-M-y', 'd-M-Y', 'd/m/Y', 'Y/m/d', 'd-m-Y'] as $fmt) {
            try {
                $dt = Carbon::createFromFormat('!'.$fmt, $str);
                if ($dt !== false) {
                    return $dt->toDateString();
                }
            } catch (\Throwable) {
                // Try next format
            }
        }

        try {
            return Carbon::parse($str)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }

    private function parseScore(mixed $value): ?float
    {
        if ($value === null) {
            return null;
        }
        $str = trim((string) $value);
        if ($str === '' || $str === '-') {
            return null;
        }
        if (is_numeric($value)) {
            return round((float) $value, 2);
        }
        $normalized = str_replace(',', '.', $str);

        return is_numeric($normalized) ? round((float) $normalized, 2) : null;
    }

    private function gradeFromScore(float $score): string
    {
        return match (true) {
            $score >= (float) config('acsc.grades.A', 90) => 'A',
            $score >= (float) config('acsc.grades.B', 80) => 'B',
            $score >= (float) config('acsc.grades.C', 60) => 'C',
            default => 'D',
        };
    }

    /**
     * Extract up to 3 Google Drive photo references from Foto 1..3 or Link Foto (Drive).
     *
     * @param  array<string, mixed>  $row
     * @return array<int, array{id: string, drive_id: string}>
     */
    private function extractDrivePhotos(array $row): array
    {
        $maxPhotos = (int) config('acsc.max_photos_per_defect', 3);
        $candidates = [];

        foreach (['foto 1', 'foto 2', 'foto 3'] as $col) {
            $val = trim((string) ($row[$col] ?? ''));
            if ($val !== '') {
                $candidates[] = $val;
            }
        }

        if ($candidates === []) {
            $combined = trim((string) ($row['link foto (drive)'] ?? $row['link foto'] ?? ''));
            if ($combined !== '') {
                $parts = preg_split('/[\s,;]+/', $combined) ?: [];
                foreach ($parts as $part) {
                    $part = trim($part);
                    if ($part !== '') {
                        $candidates[] = $part;
                    }
                }
            }
        }

        $photos = [];
        $seen = [];
        foreach ($candidates as $url) {
            if (preg_match('#(?:/file/d/|[?&]id=)([A-Za-z0-9_-]{10,})#', $url, $m)) {
                $driveId = $m[1];
                if (! isset($seen[$driveId])) {
                    $seen[$driveId] = true;
                    $photos[] = ['id' => $driveId, 'drive_id' => $driveId];
                }
            }
            if (count($photos) >= $maxPhotos) {
                break;
            }
        }

        return $photos;
    }
}

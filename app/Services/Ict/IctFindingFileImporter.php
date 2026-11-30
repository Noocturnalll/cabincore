<?php

namespace App\Services\Ict;

use App\Models\IctFinding;
use App\Services\Acsc\AcscInspectionService;
use App\Services\Inspection\SelfAuditFindingSummaryService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Membaca file ICT Findings mengikuti bentuk Excel-nya:
 * - PI: hanya sheet yang punya kolom DEFER dan NO_DOC (Sheet1), sheet tarikan mentah "Worksheet" diabaikan.
 * - QAA: semua sheet dengan kolom NO_REC, A/C REG or STA, dan FINDING_DESCRIPTION. File ini memang tidak punya tanggal temuan.
 *
 * Kolom DEFER, NO_DOC, STATUS DOC, CLOSED DATE, dan STA tidak dibaca karena nilainya diambil dari Daily Report.
 * Kolom dicari per posisi karena CLOSED_DATE dan CLOSED DATE adalah dua kolom berbeda.
 */
class IctFindingFileImporter
{
    private const DATE_FORMATS = ['Y-m-d', 'Y-m-d H:i:s', 'Y/m/d', 'd/m/Y', 'd/m/Y H:i', 'd-m-Y', 'd-M-Y', 'd-M-y', 'd M Y', 'd/m/y'];

    public function __construct(
        private IctFindingMatcher $matcher,
        private QaaOverlapService $overlapService,
        private AcscInspectionService $acscService,
    ) {}

    /**
     * @return array{imported: int, skipped: int, sheets: array<int, string>, from_file: int, matched: int, also_found: int}
     *
     * @throws InvalidArgumentException bila file tidak punya sheet yang sesuai
     */
    public function import(string $path, string $category): array
    {
        @ini_set('memory_limit', '1G');

        $reader = IOFactory::createReaderForFile($path);
        $reader->setReadDataOnly(true);
        $book = $reader->load($path);

        $stats = ['imported' => 0, 'skipped' => 0, 'sheets' => [], 'from_file' => 0];
        $ids = [];

        DB::transaction(function () use ($book, $category, &$stats, &$ids): void {
            foreach ($book->getWorksheetIterator() as $sheet) {
                $this->importSheet($sheet, $category, $stats, $ids);
            }
        });

        if ($stats['sheets'] === []) {
            throw new InvalidArgumentException($category === 'PI'
                ? 'No sheet with DEFER and NO_DOC columns found. Make sure this is the ICT PI file with its Sheet1.'
                : 'No sheet with NO_REC, A/C REG or STA, and FINDING_DESCRIPTION columns found. Make sure this is the ICT QAA file.');
        }

        $matchStats = $ids === [] ? ['matched' => 0] : $this->matcher->run(IctFinding::whereIn('id', $ids)->get());
        $overlap = $this->overlapService->run();

        $registrations = IctFinding::whereIn('id', $ids)->pluck('aircraft_registration')->unique()->filter();
        foreach ($registrations as $registration) {
            $this->acscService->recalculateAircraftFromIct($registration);
        }

        return $stats + ['matched' => $matchStats['matched'], 'also_found' => $overlap['also_found']];
    }

    /**
     * @param  array{imported: int, skipped: int, sheets: array<int, string>, from_file: int}  $stats
     * @param  array<int, int>  $ids
     */
    private function importSheet(Worksheet $sheet, string $category, array &$stats, array &$ids): void
    {
        $rows = $sheet->toArray(null, true, false);
        $columns = $this->columnPositions($rows[0] ?? []);

        if (! $this->isTargetSheet($columns, $category)) {
            return;
        }

        $stats['sheets'][] = $sheet->getTitle();

        foreach (array_slice($rows, 1) as $row) {
            $value = fn (string ...$names): mixed => $this->cell($row, $columns, $names);

            if ($this->text($value('FINDING_DESCRIPTION')) === null) {
                continue;
            }

            $finding = $category === 'PI'
                ? $this->savePiRow($value, $sheet->getTitle())
                : $this->saveQaaRow($value, $sheet->getTitle(), $stats);

            if ($finding === null) {
                $stats['skipped']++;

                continue;
            }

            $stats['imported']++;
            $ids[] = $finding->id;
        }
    }

    /**
     * @param  array<int, string>  $columns
     */
    private function isTargetSheet(array $columns, string $category): bool
    {
        $required = $category === 'PI'
            ? ['DEFER', 'NO_DOC', 'FINDING_DESCRIPTION']
            : ['NO_REC', 'A/C REG OR STA', 'FINDING_DESCRIPTION'];

        return array_diff($required, array_keys($columns)) === [];
    }

    private function savePiRow(callable $value, string $sheetTitle): ?IctFinding
    {
        $nomor = $this->text($value('NOMOR'));
        $findingNo = $this->text($value('FINDING_NO'));
        $key = $nomor ?? $findingNo;
        if ($key === null) {
            return null;
        }

        $finding = IctFinding::firstOrNew(['category' => 'PI', 'nomor' => $key]);
        $provider = $this->text($value('PROVIDER'));

        $finding->fill([
            'no_finding' => $findingNo ?? $key,
            'date' => $this->parseDate($value('DATE_FINDING')) ?? $this->parseDate($value('PERFORM_DATE')),
            'no_rec' => $this->text($value('NO_REC')),
            'periode' => $this->text($value('PERIODE')),
            'perform_date' => $this->parseDate($value('PERFORM_DATE')),
            'schedule_type' => $this->text($value('SCHEDULE_TYPE')),
            'provider' => $provider,
            'operator' => $provider ?? $finding->operator,
            'aircraft_registration' => $this->text($value('AC')) ?? '',
            'station' => $this->text($value('STATION')),
            'inspector_name' => $this->text($value('INSPECTOR_NAME')),
            'inspector_id' => $this->text($value('INSPECTOR_ID')),
            'scope' => $this->text($value('SCOPE')),
            'reference' => $this->text($value('REFERENCE')),
            'defect_description' => $this->text($value('FINDING_DESCRIPTION')),
            'type_of_finding' => $this->text($value('TYPE_OF_FINDING')),
            'finding_class' => $this->text($value('FINDING_CLASS')),
            'due_date' => $this->parseDate($value('DUE_DATE')),
            'qc_verf_date' => $this->parseDate($value('QC_VERF_DATE')),
            'extend' => $this->text($value('EXTEND')),
            'source_sheet' => $sheetTitle,
        ]);

        $finding->part_category = app(SelfAuditFindingSummaryService::class)->classifyDescriptionPart(
            $finding->defect_description,
            $finding->scope ?: $finding->area_dept,
            $finding->part_category
        );

        $this->applyStatus($finding, $this->text($value('STATUS')), $this->parseDate($value('CLOSED_DATE')));
        $finding->save();

        return $finding;
    }

    /**
     * @param  array{imported: int, skipped: int, sheets: array<int, string>, from_file: int}  $stats
     */
    private function saveQaaRow(callable $value, string $sheetTitle, array &$stats): ?IctFinding
    {
        $noRec = $this->text($value('NO_REC'));
        if ($noRec === null) {
            return null;
        }

        $finding = IctFinding::firstOrNew(['category' => 'QAA', 'no_rec' => $noRec]);
        $provider = $this->text($value('PROVIDER'));
        $correctiveAction = $this->text($value('CORRECTIVE_ACTION'));

        $finding->fill([
            'no_finding' => $noRec,
            'date' => $this->parseDate($value('DATE_FINDING', 'DATE', 'PERFORM_DATE')) ?? $finding->date,
            'schedule_type' => strtoupper((string) $this->text($value('SCHEDULE_TYPE'))) ?: null,
            'provider' => $provider,
            'operator' => $provider ?? $finding->operator,
            'aircraft_registration' => $this->text($value('A/C REG OR STA')) ?? '',
            'area_dept' => $this->text($value('AREA_DEPT')),
            'month_submitted' => $this->text($value('MONTH SUBMITTED')) ?? $finding->month_submitted,
            'defect_description' => $this->text($value('FINDING_DESCRIPTION')),
            'remarks' => $correctiveAction ?? $finding->remarks,
            'source_sheet' => $sheetTitle,
        ]);

        $finding->part_category = app(SelfAuditFindingSummaryService::class)->classifyDescriptionPart(
            $finding->defect_description,
            $finding->scope ?: $finding->area_dept,
            $finding->part_category
        );

        $sourceStatus = $this->text($value('STATUS'));
        $this->applyStatus($finding, $sourceStatus, null);

        if ($this->applyDocumentFromCorrectiveAction($finding, (string) $correctiveAction, $sourceStatus)) {
            $stats['from_file']++;
        }

        $finding->save();

        return $finding;
    }

    /**
     * Temuan yang sudah punya dokumen tetap Closed walaupun file menulis Open.
     */
    private function applyStatus(IctFinding $finding, ?string $sourceStatus, ?string $closedDate): void
    {
        $isClosed = in_array(strtolower((string) $sourceStatus), ['closed', 'close'], true);

        $finding->source_status = $sourceStatus;
        $finding->status = $isClosed || $finding->hasPeakDocument() ? 'Closed' : 'Open';

        if ($isClosed && $closedDate !== null) {
            $finding->closed_date = $closedDate;
        }
    }

    /**
     * CORRECTIVE_ACTION file QAA bisa menyebut dokumennya langsung, contoh "MDDR NO : NLA084172 ... STATUS : OPEN" atau "CML : C026589 PERFORM ...".
     */
    private function applyDocumentFromCorrectiveAction(IctFinding $finding, string $text, ?string $sourceStatus): bool
    {
        if ($finding->hasPeakDocument()) {
            return false;
        }

        if (preg_match('/MDDR NO\s*:\s*([A-Z0-9-]+)/i', $text, $mddr)) {
            $finding->doc_source = 'NSRDI';
            $finding->no_doc = strtoupper($mddr[1]);
            $finding->doc_status = preg_match('/^\s*STATUS\s*:\s*CLOSED/mi', $text) ? 'Closed' : 'Open';
            $finding->closed_sta = preg_match('/^\s*STATION\s*:\s*([A-Z0-9]+)/mi', $text, $station) ? strtoupper($station[1]) : null;
            $finding->defer = preg_match('/^\s*DEFER\s*:\s*([A-Z0-9 _-]*\S)/mi', $text, $defer) ? trim($defer[1]) : null;
            $finding->closed_date = $finding->closed_date
                ?? (preg_match('/^\s*DEFER_DATE\s*:\s*(\d{4}-\d{2}-\d{2})/mi', $text, $date) ? $date[1] : null);
        } elseif (preg_match('/^\s*CML\s*:\s*([A-Z0-9-]+)/im', $text, $cml)) {
            $finding->doc_source = 'CML';
            $finding->no_doc = strtoupper($cml[1]);
            $finding->doc_status = strcasecmp((string) $sourceStatus, 'closed') === 0 ? 'Closed' : 'Open';
        } else {
            return false;
        }

        $finding->status = 'Closed';
        $finding->matched_at = $finding->matched_at ?? now();

        return true;
    }

    /**
     * @param  array<int, mixed>  $headerRow
     * @return array<string, int>
     */
    private function columnPositions(array $headerRow): array
    {
        $columns = [];
        foreach ($headerRow as $position => $heading) {
            $name = strtoupper(trim((string) preg_replace('/\s+/', ' ', (string) $heading)));
            if ($name !== '' && ! isset($columns[$name])) {
                $columns[$name] = $position;
            }
        }

        return $columns;
    }

    /**
     * @param  array<int, mixed>  $row
     * @param  array<string, int>  $columns
     * @param  array<int, string>  $names
     */
    private function cell(array $row, array $columns, array $names): mixed
    {
        foreach ($names as $name) {
            if (isset($columns[$name]) && ($row[$columns[$name]] ?? null) !== null && $row[$columns[$name]] !== '') {
                return $row[$columns[$name]];
            }
        }

        return null;
    }

    private function text(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }
        if (is_float($value) && floor($value) === $value) {
            $value = (int) $value;
        }
        $text = trim((string) $value);

        return $text === '' ? null : $text;
    }

    private function parseDate(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (is_numeric($value)) {
            return Carbon::instance(Date::excelToDateTimeObject((float) $value))->toDateString();
        }

        $text = trim((string) $value);
        foreach (self::DATE_FORMATS as $format) {
            if (Carbon::hasFormat($text, $format)) {
                return Carbon::createFromFormat($format, $text)->toDateString();
            }
        }

        try {
            return Carbon::parse($text)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }
}

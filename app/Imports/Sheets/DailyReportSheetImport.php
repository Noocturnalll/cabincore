<?php

namespace App\Imports\Sheets;

use App\Models\CmlLog;
use App\Models\DailyJobAssignment;
use App\Models\DjaSyncReview;
use App\Models\DmiLog;
use App\Models\NsrdiLog;
use App\Models\NsrdiOverdue;
use App\Models\SheetSyncLog;
use App\Models\WoLog;
use App\Services\Crew\CrewWriter;
use App\Services\Dja\DjaClassifier;
use App\Services\Dja\DjaDailyReportMatcher;
use App\Services\Dja\DjaPersister;
use App\Services\Dja\UnplannedSheetPusher;
use App\Services\Nsrdi\NsrdiOverdueSync;
use App\Support\CmlKind;
use App\Support\ManHours;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Concerns\OnEachRow;
use Maatwebsite\Excel\Row;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Worksheet\Row as WorksheetRow;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class DailyReportSheetImport implements OnEachRow
{
    private ?DjaDailyReportMatcher $djaMatcher = null;

    private const DATE_COLUMNS = [
        'date', 'refresh_date', 'report_date', 'reported_date', 'due_date', 'plan_date', 'close_date', 'deploy_date', 'input_date', 'tanggal',
    ];

    private const TIME_COLUMNS = [
        'start_perform', 'finish_perform', 'start_time', 'finish_time', 'start', 'finish',
    ];

    private const STRING_ID_COLUMNS = [
        'wo', 'wo_number', 'wo_no', 'no_doc', 'nodoc', 'doc_no', 'doc_number', 'dmi_no', 'dmi_number',
        'nsrdi', 'nsrdi_no', 'nsrdi_number', 'dbi_no', 'task_id', 'mddr', 'defect',
    ];

    private const MAX_CONTINUOUS_GAP_DAYS = 7;

    private const REG_COLUMNS = [
        'ac_reg',
        'reg_ac',
        'reg_a_c',
        'a_c_reg',
        'reg',
        'aircraft_registration',
        'registration',
        'ac_registration',
        'a_c',
        'ac',
    ];

    private array $headers = [];

    /** @var array{read: int, skipped: int, saved: int, unchanged: int, open_held: int, duplicate: int, dates: array<int, string>} */
    private array $stats = ['read' => 0, 'skipped' => 0, 'saved' => 0, 'unchanged' => 0, 'open_held' => 0, 'duplicate' => 0, 'dates' => []];

    /** @var array<int, string> */
    private array $batchDates = [];

    /** @var array<string, true> */
    private array $batchDateSet = [];

    /** @var array<string, string> */
    private array $seenDocsInBatch = [];

    /** @var array<string, array<int, string>> */
    private array $dbDatesCache = [];

    /** @var \Closure(array<string, mixed>): void|null */
    private ?\Closure $onComplete = null;

    /** @var array<string, int>|null */
    private ?array $nsrdiCompactCache = null;

    /** @var array<string, true>|null */
    private ?array $openOverdueKeys = null;

    /** @var array<string, true>|null */
    private ?array $reviewTaskKeys = null;

    private ?CrewWriter $crewWriter = null;

    public function __construct(
        private string $type,
        ?\Closure $onComplete = null,
    ) {
        $this->onComplete = $onComplete;
    }

    /**
     * Supply all unique Y-m-d dates present in the current import workbook so cumulative
     * re-imports (e.g. 1-5 then 1-10) can be distinguished from stray old-date duplicates.
     *
     * @param  array<int, string>  $dates
     */
    public function setImportContextDates(array $dates): void
    {
        $unique = [];
        foreach ($dates as $d) {
            $clean = trim((string) $d);
            if ($clean !== '') {
                $unique[$clean] = true;
            }
        }
        $sorted = array_keys($unique);
        sort($sorted);

        $this->batchDates = $sorted;
        $this->batchDateSet = $unique;
    }

    /**
     * Lightweight pre-scan of a worksheet to collect all unique Y-m-d dates in valid data rows.
     *
     * @return array<int, string>
     */
    public static function scanWorksheetDates(Worksheet $ws): array
    {
        $headers = [];
        $dateCols = [];
        $regCols = [];
        $dates = [];

        foreach ($ws->getRowIterator() as $wsRow) {
            if ($headers === []) {
                $detected = self::detectHeaderMap($wsRow);
                if ($detected !== null) {
                    $headers = $detected;
                    foreach ($headers as $col => $slug) {
                        if (in_array($slug, self::DATE_COLUMNS, true)) {
                            $dateCols[$col] = $slug;
                        }
                        if (in_array($slug, self::REG_COLUMNS, true)) {
                            $regCols[] = $col;
                        }
                    }
                }

                continue;
            }

            if ($dateCols === [] || $regCols === []) {
                continue;
            }

            $hasReg = false;
            foreach ($regCols as $rCol) {
                $regCell = $wsRow->getWorksheet()->getCell($rCol.$wsRow->getRowIndex());
                $regVal = self::cellValueStatic($regCell);
                if (is_string($regVal)) {
                    $regVal = trim($regVal);
                }
                if ($regVal !== null && $regVal !== '' && $regVal !== '---' && (! is_string($regVal) || ! str_starts_with($regVal, '#'))) {
                    $hasReg = true;
                    break;
                }
            }

            if (! $hasReg) {
                continue;
            }

            foreach ($dateCols as $dCol => $slug) {
                $cell = $wsRow->getWorksheet()->getCell($dCol.$wsRow->getRowIndex());
                $raw = self::cellValueStatic($cell);
                if ($raw === null || (is_string($raw) && (trim($raw) === '' || trim($raw) === '---' || str_starts_with(trim($raw), '#')))) {
                    continue;
                }
                $parsed = self::parseDateStatic($raw, $slug);
                if ($parsed !== null) {
                    $dates[$parsed] = true;
                }
            }
        }

        $list = array_keys($dates);
        sort($list);

        return $list;
    }

    /**
     * @return array{read: int, skipped: int, saved: int, unchanged: int, open_held: int, duplicate: int, dates: array<int, string>, has_headers: bool}
     */
    public function getStats(): array
    {
        return $this->stats + ['has_headers' => $this->headers !== []];
    }

    public function onRow(Row $row): void
    {
        if ($this->headers === []) {
            $this->readHeader($row);

            return;
        }

        $data = $this->readRow($row);

        $reg = $this->resolveReg($data);
        if ($reg === null) {
            $this->stats['skipped']++;

            return;
        }

        $this->stats['read']++;
        $this->store($this->resolveTarget($data), $data, $row->getIndex());
    }

    /** @param array<string, mixed> $row */
    private function resolveReg(array $row): ?string
    {
        foreach ([
            'ac_reg',
            'reg_ac',
            'reg_a_c',
            'a_c_reg',
            'reg',
            'aircraft_registration',
            'registration',
            'ac_registration',
            'a_c',
            'ac',
        ] as $key) {
            if (! empty($row[$key])) {
                return (string) $row[$key];
            }
        }

        return null;
    }

    private function readHeader(Row $row): void
    {
        $found = self::detectHeaderMap($row->getDelegate());

        if ($found !== null) {
            $this->headers = $found;
        }
    }

    /**
     * @return array<string, string>|null
     */
    private static function detectHeaderMap(WorksheetRow $row): ?array
    {
        $it = $row->getCellIterator();
        $it->setIterateOnlyExistingCells(true);

        $found = [];
        foreach ($it as $cell) {
            $text = trim((string) $cell->getValue());
            if ($text !== '') {
                $slug = Str::slug($text, '_');
                if ($slug === 'nodoc') {
                    $slug = 'no_doc';
                }
                $found[$cell->getColumn()] = $slug;
            }
        }

        $values = array_values($found);
        $hasDate = array_intersect($values, ['date', 'refresh_date', 'plan_date', 'report_date', 'reported_date', 'deploy_date', 'input_date', 'close_date', 'tanggal']) !== [];
        $hasReg = array_intersect($values, self::REG_COLUMNS) !== [];

        return ($hasDate && $hasReg) ? $found : null;
    }

    private function readRow(Row $row): array
    {
        $data = [];
        $it = $row->getDelegate()->getCellIterator();
        $it->setIterateOnlyExistingCells(true);

        foreach ($it as $cell) {
            $key = $this->headers[$cell->getColumn()] ?? null;
            if ($key === null) {
                continue;
            }
            $data[$key] = $this->normalize($key, $this->cellValue($cell));
        }

        return $data;
    }

    private function cellValue(Cell $cell): mixed
    {
        return self::cellValueStatic($cell);
    }

    private static function cellValueStatic(Cell $cell): mixed
    {
        if ($cell->isFormula()) {
            $cached = $cell->getOldCalculatedValue();
            if ($cached === null || (is_string($cached) && str_starts_with($cached, '#'))) {
                return null;
            }

            return $cached;
        }

        return $cell->getValue();
    }

    private function normalize(string $key, mixed $value): mixed
    {
        if (is_string($value)) {
            $value = trim($value);
            if ($value === '' || $value === '---' || str_starts_with($value, '#')) {
                return null;
            }
        }

        if ($value === null) {
            return null;
        }

        if (in_array($key, self::DATE_COLUMNS, true)) {
            return $this->parseDate($value, $key);
        }

        if (in_array($key, self::TIME_COLUMNS, true)) {
            return $this->parseTime($value);
        }

        if (in_array($key, self::STRING_ID_COLUMNS, true)) {
            return trim((string) $value);
        }

        if (in_array($key, ['man_hours', 'actual_mh', 'individual_mhrs', 'man_hour', 'mh'], true) && is_string($value)) {
            $number = str_replace(',', '.', $value);

            return is_numeric($number) ? (float) $number : null;
        }

        return $value;
    }

    private function parseTime(mixed $value): ?string
    {
        if ($value instanceof \DateTimeInterface) {
            return Carbon::instance($value)->format('H:i');
        }

        if (is_numeric($value)) {
            $num = (float) $value;
            if ($num >= 0 && $num < 1) {
                $mins = (int) round($num * 1440) % 1440;

                return sprintf('%02d:%02d', intdiv($mins, 60), $mins % 60);
            }

            if ($num >= 25000 && $num < 70000 && fmod($num, 1) > 0) {
                $mins = (int) round(fmod($num, 1) * 1440) % 1440;

                return sprintf('%02d:%02d', intdiv($mins, 60), $mins % 60);
            }

            return null;
        }

        $text = trim((string) $value);
        if ($text === '' || $text === '-' || $text === '---') {
            return null;
        }

        if (preg_match('/^(\d{1,2})[:.](\d{2})(?::\d{2})?$/', $text, $m)) {
            $hours = (int) $m[1];
            $minutes = (int) $m[2];
            if ($hours >= 0 && $hours <= 23 && $minutes >= 0 && $minutes <= 59) {
                return sprintf('%02d:%02d', $hours, $minutes);
            }
        }

        return $text;
    }

    private function parseDate(mixed $value, string $key): ?string
    {
        return self::parseDateStatic($value, $key);
    }

    private static function parseDateStatic(mixed $value, string $key): ?string
    {
        try {
            if ($value instanceof \DateTimeInterface) {
                return Carbon::instance($value)->toDateString();
            }

            if (is_numeric($value)) {
                $num = (float) $value;
                if ($num > 25000 && $num < 70000) {
                    return Carbon::instance(Date::excelToDateTimeObject($num))->toDateString();
                }

                return null;
            }

            $text = trim((string) $value);
            if ($text === '' || $text === '-' || $text === '---') {
                return null;
            }

            $text = self::translateIndonesianMonthsStatic($text);

            if (preg_match('/^\d{1,2}-[A-Za-z]{3}-(\d{2}|\d{4})$/', $text, $m)) {
                $format = strlen($m[1]) === 2 ? 'j-M-y' : 'j-M-Y';

                return Carbon::createFromFormat($format, $text)->toDateString();
            }

            if (preg_match('/^(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{4})$/', $text, $m)) {
                $first = (int) $m[1];
                $second = (int) $m[2];
                if ($first > 12) {
                    return Carbon::createFromFormat('j/n/Y', "{$first}/{$second}/{$m[3]}")->toDateString();
                }

                return Carbon::createFromFormat('j/n/Y', "{$first}/{$second}/{$m[3]}")->toDateString();
            }

            return Carbon::parse($text)->toDateString();
        } catch (\Throwable $e) {
            Log::warning("DailyReport import: tanggal tidak terbaca di kolom {$key}: ".json_encode($value));

            return null;
        }
    }

    private static function translateIndonesianMonthsStatic(string $text): string
    {
        $map = [
            '/\bJanuari\b/i' => 'January',
            '/\bFebruari\b/i' => 'February',
            '/\bPebruari\b/i' => 'February',
            '/\bMaret\b/i' => 'March',
            '/\bMei\b/i' => 'May',
            '/\bJuni\b/i' => 'June',
            '/\bJuli\b/i' => 'July',
            '/\bAgustus\b/i' => 'August',
            '/\bAgu\b/i' => 'Aug',
            '/\bAgst\b/i' => 'Aug',
            '/\bOkt\b/i' => 'Oct',
            '/\bOktober\b/i' => 'October',
            '/\bNop\b/i' => 'Nov',
            '/\bNopember\b/i' => 'November',
            '/\bDes\b/i' => 'Dec',
            '/\bDesember\b/i' => 'December',
        ];

        return (string) preg_replace(array_keys($map), array_values($map), $text);
    }

    private function resolveTarget(array $data): string
    {
        if ($this->type === 'UNPLANNED') {
            $inferred = strtolower($data['doc_type'] ?? '');
            if ($inferred === 'wo' || $inferred === 'r01') {
                return 'unplanned_wo';
            }
            if ($inferred === 'dmi') {
                return 'unplanned_dmi';
            }
            if ($inferred === 'nsrdi') {
                return 'unplanned_nsrdi';
            }
            if ($inferred === 'afml') {
                return 'unplanned_afml';
            }

            return 'unplanned_'.$this->detectStreamType($data);
        }

        if ($this->type === 'AUTO') {
            return $this->detectStreamType($data);
        }

        return match ($this->type) {
            'WO' => 'wo',
            'DMI' => 'dmi',
            'NSRDI' => 'nsrdi',
            'CML' => 'cml',
            'DBI' => 'dbi',
            'AFML' => 'afml',
            default => $this->detectStreamType($data),
        };
    }

    private function detectStreamType(array $data): string
    {
        $taskType = strtoupper(trim((string) ($data['task_type'] ?? '')));
        if ($taskType === 'DBI') {
            return 'dbi';
        }
        if ($taskType === 'AFML') {
            return 'afml';
        }

        $explicitType = strtoupper(trim((string) ($data['doc_type'] ?? $data['type'] ?? '')));
        if (in_array($explicitType, ['WO', 'R01', 'WORK ORDER', 'R01/WO'], true)) {
            return 'wo';
        }
        if (in_array($explicitType, ['DMI', 'DMI CBM'], true)) {
            return 'dmi';
        }
        if (in_array($explicitType, ['NSRDI', 'NSRDIL', 'AOC/NSRDI', 'AOC', 'MDDR'], true)) {
            return 'nsrdi';
        }
        if (in_array($explicitType, ['DBI', 'DAILY BEAUTIFICATION'], true)) {
            return 'dbi';
        }
        if (in_array($explicitType, ['AFML', 'AIRCRAFT FLIGHT MAINTENANCE LOG'], true)) {
            return 'afml';
        }
        if (in_array($explicitType, ['CML', 'CABIN LOG'], true)) {
            return 'cml';
        }

        if (! empty($data['dmi_no']) || ! empty($data['dmi_number'])) {
            return 'dmi';
        }
        if (! empty($data['wo']) || ! empty($data['wo_number']) || ! empty($data['wo_no'])) {
            return 'wo';
        }
        if (! empty($data['nsrdi']) || ! empty($data['nsrdi_number']) || ! empty($data['nsrdi_no']) || ! empty($data['mddr'])) {
            return 'nsrdi';
        }
        if (! empty($data['afml']) || ! empty($data['afml_no']) || ! empty($data['afml_number']) || ! empty($data['no_afml'])) {
            return 'afml';
        }

        $noDoc = trim((string) ($data['no_doc'] ?? $data['doc_no'] ?? $data['doc_number'] ?? $data['defect'] ?? ''));
        $desc = trim((string) ($data['finding_description'] ?? $data['defect_description'] ?? $data['action_taken'] ?? $data['action_taken_reason'] ?? $data['description'] ?? ''));

        if (preg_match('/\bDBI\b|BEAUTIFICATION/i', $desc) || str_starts_with(strtoupper($noDoc), 'DBI')) {
            return 'dbi';
        }

        if ($noDoc !== '') {
            if (preg_match('/^N[A-Z0-9]{2,}\d+/i', $noDoc) || str_contains(strtoupper($noDoc), 'NSRDI')) {
                return 'nsrdi';
            }
            if (preg_match('/^DMI/i', $noDoc)) {
                return 'dmi';
            }
            if (preg_match('/^(WO|R01|R\d+)/i', $noDoc)) {
                return 'wo';
            }
            if (str_starts_with(strtoupper($noDoc), 'AFML')) {
                return 'afml';
            }
            if (str_starts_with(strtoupper($noDoc), 'E') && is_numeric(substr($noDoc, 1))) {
                return 'cml';
            }
        }

        return 'cml';
    }

    private function store(string $target, array $data, int $rowIndex): void
    {
        match ($target) {
            'nsrdi' => $this->storeNsrdi($data, 'dja'),
            'unplanned_nsrdi' => $this->storeNsrdi($data, 'unplanned'),
            'wo' => $this->storeWo($data, false),
            'unplanned_wo' => $this->storeWo($data, true),
            'dmi' => $this->storeDmi($data, false),
            'unplanned_dmi' => $this->storeDmi($data, true),
            'cml', 'unplanned_cml' => $this->storeCml($data, false),
            'afml', 'unplanned_afml' => $this->storeCml($data, true),
            'dbi', 'unplanned_dbi' => $this->storeDbi($data),
            default => $this->stats['unhandled'] = ($this->stats['unhandled'] ?? 0) + 1,
        };
    }

    private function storeNsrdi(array $d, string $source): void
    {
        $rawNsrdiNumber = $d['nsrdi'] ?? $d['nsrdi_number'] ?? $d['nsrdi_no'] ?? $d['mddr'] ?? $d['defect'] ?? $d['no_doc'] ?? $d['doc_no'] ?? $d['doc_number'] ?? null;
        if (! $rawNsrdiNumber) {
            return;
        }
        $nsrdiNumber = trim((string) $rawNsrdiNumber);

        $isUnplannedSource = ($source === 'unplanned');
        $planDate = $d['plan_date'] ?? $d['date'] ?? $d['deploy_date'] ?? $d['report_date'] ?? $d['reported_date'] ?? $d['refresh_date'] ?? $d['tanggal'] ?? null;
        $acReg = $this->resolveReg($d);
        $desc = $d['finding_description'] ?? $d['deffect_description'] ?? $d['defect_description'] ?? $d['description'] ?? $d['action_taken_reason'] ?? null;
        $status = $this->status($d['status'] ?? 'Closed') ?? 'Closed';
        $mhInfo = $this->computeCrewAndManHours($d);
        $actSta = $d['act_sta'] ?? $d['act_station'] ?? $d['sta'] ?? $d['station'] ?? null;
        $planSta = $d['plan_sta'] ?? $d['plan_station'] ?? $actSta;
        $workGroup = $d['wg'] ?? $d['work_group'] ?? null;
        $reasonOpen = $d['reason_open'] ?? $d['remarks'] ?? null;
        $codeOpen = $d['code_open'] ?? $d['hold_code'] ?? null;

        $dja = $this->findCalibratedDja($nsrdiNumber, $acReg)
            ?? $this->maybePromoteFromReviewIfClosed('nsrdi', $nsrdiNumber, $status);
        if (! $dja && ! empty($d['mddr']) && trim((string) $d['mddr']) !== $nsrdiNumber) {
            $mddrVal = trim((string) $d['mddr']);
            $dja = $this->findCalibratedDja($mddrVal, $acReg)
                ?? $this->maybePromoteFromReviewIfClosed('nsrdi', $mddrVal, $status);
        }
        if ($dja && ! $isUnplannedSource && trim((string) $dja->task_id) !== '') {
            $nsrdiNumber = trim((string) $dja->task_id);
        }

        $existing = NsrdiLog::where('nsrdi_number', $nsrdiNumber)->first()
            ?? $this->findNsrdiByCompact($nsrdiNumber);

        // Cross-check with NSRDI Overdue when status is Closed (checking calibrated, raw, MDDR, and DEFECT numbers)
        $overdueCandidates = [$nsrdiNumber, (string) $rawNsrdiNumber, $d['mddr'] ?? null, $d['defect'] ?? null];
        if ($status === 'Closed' && $this->hasOpenOverdueCandidate($overdueCandidates)) {
            $closeDate = $d['close_date'] ?? $planDate ?? now()->toDateString();
            NsrdiOverdueSync::closeMatchingCandidates(
                $overdueCandidates,
                $closeDate,
                $d['remarks'] ?? null,
                'daily_report'
            );
            foreach ($overdueCandidates as $cand) {
                $norm = NsrdiOverdueSync::normalize($cand);
                if ($norm !== '') {
                    unset($this->openOverdueKeys[$norm]);
                }
            }
        }

        // If not in DJA and not already in DB, verify cabin classification
        if (! $dja && ! $existing) {
            $classifier = app(DjaClassifier::class);
            $nsrdiCheck = $classifier->classify('nsrdi', null, $d['category'] ?? $d['cat'] ?? null, $desc, $workGroup);
            if ($nsrdiCheck['action'] === DjaClassifier::REJECT) {
                return;
            }
        }

        if ($dja && ! $isUnplannedSource) {
            if ($existing) {
                if ($existing->is_submitted && strtolower((string) $existing->status) === 'closed') {
                    $prevDate = $this->formatDisplayDate($existing->close_date ?? $existing->plan_date ?? $existing->report_date ?? $existing->created_at);
                    $this->handleExistingClosedRecord(
                        'nsrdi',
                        $nsrdiNumber,
                        [
                            $this->formatDateString($existing->plan_date),
                            $this->formatDateString($existing->report_date),
                            $this->formatDateString($existing->close_date),
                            $this->formatDateString($dja->date),
                        ],
                        $planDate,
                        $actSta ?? $existing->act_station ?? $existing->plan_station,
                        $d,
                        $prevDate,
                        $existing->act_station,
                        'nsrdi_logs'
                    );

                    return;
                }

                $updateData = [
                    'status' => $status,
                    'is_submitted' => true,
                ];
                if (! empty($actSta)) {
                    $updateData['act_station'] = $actSta;
                }
                if ($mhInfo['man_hour'] !== null) {
                    $updateData['man_hour'] = $mhInfo['man_hour'];
                }
                if ($mhInfo['man_power'] !== null) {
                    $updateData['man_power'] = $mhInfo['man_power'];
                }
                if ($status === 'Closed' && empty($existing->close_date)) {
                    $updateData['close_date'] = $d['close_date'] ?? $planDate ?? now()->toDateString();
                }
                if (! empty($reasonOpen)) {
                    $updateData['reason_open'] = $reasonOpen;
                    $updateData['hold_remarks'] = $reasonOpen;
                }
                if (! empty($codeOpen)) {
                    $updateData['code_open'] = $codeOpen;
                    $updateData['hold_reason_category'] = $codeOpen;
                }
                if (empty($existing->dja_id)) {
                    $updateData['dja_id'] = $dja->id;
                }
                $existing->update($updateData);
                $logRecord = $existing;
            } else {
                $logRecord = NsrdiLog::create([
                    'dja_id' => $dja->id,
                    'aircraft_registration' => $acReg ?? $dja->aircraft_registration,
                    'nsrdi_number' => $nsrdiNumber,
                    'work_group' => $workGroup,
                    'description' => $desc ?? $dja->description,
                    'category' => $d['category'] ?? $d['cat'] ?? null,
                    'refresh_date' => $d['refresh_date'] ?? null,
                    'report_date' => $d['report_date'] ?? $d['reported_date'] ?? null,
                    'due_date' => $d['due_date'] ?? null,
                    'part_number' => $d['part_number'] ?? null,
                    'part_description' => $d['part_description'] ?? null,
                    'defer' => $d['defer'] ?? $d['status_material'] ?? null,
                    'aoc' => $d['aoc'] ?? $d['operator'] ?? null,
                    'type' => $d['type'] ?? $d['ac_type'] ?? $d['a_c_type'] ?? null,
                    'plan_station' => $dja->station,
                    'plan_date' => $dja->date,
                    'act_station' => $actSta ?? $dja->station,
                    'remarks' => $d['remarks'] ?? null,
                    'status' => $status,
                    'close_date' => $status === 'Closed' ? ($d['close_date'] ?? $planDate ?? now()->toDateString()) : null,
                    'man_power' => $mhInfo['man_power'],
                    'man_hour' => $mhInfo['man_hour'],
                    'reason_open' => $reasonOpen,
                    'code_open' => $codeOpen,
                    'hold_remarks' => $reasonOpen,
                    'hold_reason_category' => $codeOpen,
                    'is_submitted' => true,
                    'import_source' => 'dja',
                ]);
                $this->registerNsrdiCompactCache($logRecord);
            }
            $effectiveNsrdiDate = $planDate ?? $this->formatDateString($dja->date);
            $this->syncCrew('nsrdi_log', $logRecord->id, $mhInfo, $effectiveNsrdiDate, $logRecord->act_station);
            if ($status === 'Closed') {
                $this->markSeenInBatch('nsrdi', $nsrdiNumber, $effectiveNsrdiDate);
            }
            $this->recordSaved($effectiveNsrdiDate);

            return;
        }

        if ($existing) {
            // Carry-over case: previously Open, now Closed -> allow update to Closed
            if (strtolower((string) $existing->status) !== 'closed' && $status === 'Closed') {
                $existing->update([
                    'status' => 'Closed',
                    'close_date' => $d['close_date'] ?? $planDate ?? now()->toDateString(),
                    'remarks' => $d['remarks'] ?? $existing->remarks,
                    'man_power' => $mhInfo['man_power'] ?? $existing->man_power,
                    'man_hour' => $mhInfo['man_hour'] ?? $existing->man_hour,
                    'is_submitted' => true,
                ]);
                $this->resolveOpenHeld('nsrdi', $nsrdiNumber);
                $this->syncCrew('nsrdi_log', $existing->id, $mhInfo, $planDate, $existing->act_station);
                app(UnplannedSheetPusher::class)->push($existing);
                $savedNsrdiDate = $planDate ?? $this->formatDateString($existing->plan_date);
                $this->markSeenInBatch('nsrdi', $nsrdiNumber, $savedNsrdiDate);
                $this->recordSaved($savedNsrdiDate);

                return;
            }

            // Already Closed -> distinguish cumulative overlap vs true duplicate
            $prevDate = $this->formatDisplayDate($existing->close_date ?? $existing->plan_date ?? $existing->report_date ?? $existing->created_at);
            $this->handleExistingClosedRecord(
                'nsrdi',
                $nsrdiNumber,
                [
                    $this->formatDateString($existing->plan_date),
                    $this->formatDateString($existing->report_date),
                    $this->formatDateString($existing->close_date),
                ],
                $planDate,
                $actSta ?? $existing->act_station ?? $existing->plan_station,
                $d,
                $prevDate,
                $existing->act_station,
                'nsrdi_logs'
            );

            return;
        }

        // Unplanned rule: Open items are NEVER added to Unplanned; hold them in anomaly/open log
        if ($status !== 'Closed') {
            $this->recordOpenHeld('nsrdi', $nsrdiNumber, $d);
            $this->stats['skipped']++;

            return;
        }

        if (empty($acReg)) {
            return;
        }

        $logRecord = NsrdiLog::create([
            'dja_id' => null,
            'aircraft_registration' => $acReg,
            'nsrdi_number' => $nsrdiNumber,
            'work_group' => $workGroup,
            'description' => $desc,
            'category' => $d['category'] ?? $d['cat'] ?? null,
            'refresh_date' => $d['refresh_date'] ?? null,
            'report_date' => $d['report_date'] ?? $d['reported_date'] ?? null,
            'due_date' => $d['due_date'] ?? null,
            'part_number' => $d['part_number'] ?? null,
            'part_description' => $d['part_description'] ?? null,
            'defer' => $d['defer'] ?? $d['status_material'] ?? null,
            'aoc' => $d['aoc'] ?? $d['operator'] ?? null,
            'type' => $d['type'] ?? $d['ac_type'] ?? $d['a_c_type'] ?? null,
            'plan_station' => $planSta,
            'plan_date' => $planDate,
            'act_station' => $actSta,
            'remarks' => $d['remarks'] ?? null,
            'status' => 'Closed',
            'close_date' => $d['close_date'] ?? $planDate ?? now()->toDateString(),
            'man_power' => $mhInfo['man_power'],
            'man_hour' => $mhInfo['man_hour'],
            'reason_open' => $reasonOpen,
            'code_open' => $codeOpen,
            'hold_remarks' => $reasonOpen,
            'hold_reason_category' => $codeOpen,
            'is_submitted' => true,
            'import_source' => 'unplanned',
        ]);
        $this->registerNsrdiCompactCache($logRecord);
        $this->resolveOpenHeld('nsrdi', $nsrdiNumber);
        $this->syncCrew('nsrdi_log', $logRecord->id, $mhInfo, $planDate, $logRecord->act_station);
        // Only Unplanned NSRDI is synced to DJA R01 Unplaned NSRD tab
        app(UnplannedSheetPusher::class)->push($logRecord);
        $this->markSeenInBatch('nsrdi', $nsrdiNumber, $planDate);
        $this->recordSaved($planDate);
    }

    private function storeWo(array $row, bool $forceUnplanned = false): void
    {
        $woNumber = $row['wo'] ?? $row['wo_number'] ?? $row['wo_no'] ?? $row['no_doc'] ?? $row['doc_no'] ?? $row['doc_number'] ?? null;
        if (! $woNumber) {
            return;
        }

        $date = $row['date'] ?? $row['plan_date'] ?? $row['report_date'] ?? $row['refresh_date'] ?? $row['close_date'] ?? $row['tanggal'] ?? null;
        $acReg = $this->resolveReg($row);
        $desc = $row['wo_description'] ?? $row['defect_description'] ?? $row['deffect_description'] ?? $row['description'] ?? $row['action_taken'] ?? $row['action_taken_reason'] ?? null;
        $status = $this->status($row['status'] ?? $row['status_wo'] ?? 'Closed') ?? 'Closed';
        $mhInfo = $this->computeCrewAndManHours($row);
        $actSta = $row['act_sta'] ?? $row['act_station'] ?? $row['sta'] ?? $row['station'] ?? $row['plan_sta'] ?? $row['plan_station'] ?? null;
        $planSta = $row['plan_sta'] ?? $row['plan_station'] ?? $actSta;
        $workGroup = $row['wg'] ?? $row['work_group'] ?? null;
        $codeOpen = $row['code_open'] ?? $row['hold_code'] ?? null;
        $reasonOpen = $row['reason_open'] ?? $row['remarks'] ?? $row['action_taken_reason'] ?? null;

        $dja = $this->findCalibratedDja((string) $woNumber, $acReg)
            ?? $this->maybePromoteFromReviewIfClosed('wo', (string) $woNumber, $status);
        if ($dja && ! $forceUnplanned && trim((string) $dja->task_id) !== '') {
            $woNumber = trim((string) $dja->task_id);
        }
        $existing = WoLog::where('wo_number', $woNumber)->first();

        if (! $dja && ! $existing) {
            $classifier = app(DjaClassifier::class);
            $woCheck = $classifier->classify('wo', null, $row['wo_cat'] ?? $row['category'] ?? null, $desc, $workGroup);
            if ($woCheck['action'] === DjaClassifier::REJECT) {
                return;
            }
        }

        if ($dja && ! $forceUnplanned) {
            if ($existing) {
                if ($existing->is_submitted && strtolower((string) $existing->status) === 'closed') {
                    $prevDate = $this->formatDisplayDate($existing->close_date ?? $existing->date ?? $existing->created_at);
                    $this->handleExistingClosedRecord(
                        'wo',
                        $woNumber,
                        [
                            $this->formatDateString($existing->date),
                            $this->formatDateString($existing->close_date),
                            $this->formatDateString($dja->date),
                        ],
                        $date,
                        $actSta ?? $existing->act_station ?? $existing->plan_station,
                        $row,
                        $prevDate,
                        $existing->act_station,
                        'wo_logs'
                    );

                    return;
                }

                $updateData = [
                    'status' => $status,
                    'is_submitted' => true,
                ];
                if (! empty($actSta)) {
                    $updateData['act_station'] = $actSta;
                }
                if ($mhInfo['man_hour'] !== null) {
                    $updateData['man_hour'] = $mhInfo['man_hour'];
                }
                if ($mhInfo['man_power'] !== null) {
                    $updateData['man_power'] = $mhInfo['man_power'];
                }
                if ($status === 'Closed' && empty($existing->close_date)) {
                    $updateData['close_date'] = $row['close_date'] ?? $date ?? now()->toDateString();
                }
                if (! empty($codeOpen)) {
                    $updateData['hold_reason_category'] = $codeOpen;
                }
                if (! empty($reasonOpen)) {
                    $updateData['hold_remarks'] = $reasonOpen;
                }
                if (empty($existing->dja_id)) {
                    $updateData['dja_id'] = $dja->id;
                }
                $existing->update($updateData);
                $logRecord = $existing;
            } else {
                $logRecord = WoLog::create([
                    'dja_id' => $dja->id,
                    'wo_number' => $woNumber,
                    'aircraft_registration' => $acReg ?? $dja->aircraft_registration,
                    'act_station' => $actSta ?? $dja->station,
                    'plan_station' => $dja->station,
                    'description' => $desc ?? $dja->description,
                    'status' => $status,
                    'date' => $date ?? $dja->date,
                    'close_date' => $status === 'Closed' ? ($row['close_date'] ?? $date ?? now()->toDateString()) : null,
                    'operator' => $row['operator'] ?? $row['aoc'] ?? null,
                    'work_group' => $workGroup,
                    'wo_category' => $row['wo_cat'] ?? null,
                    'task_card' => $row['task_card'] ?? $row['taskcard'] ?? null,
                    'task_card_description' => $row['task_card_description'] ?? $row['taskcard_description'] ?? null,
                    'pn_picklist' => $row['pn_picklist_no_picklist'] ?? $row['pn_picklist'] ?? null,
                    'man_power' => $mhInfo['man_power'],
                    'man_hour' => $mhInfo['man_hour'],
                    'type' => $row['type'] ?? $row['ac_type'] ?? $row['a_c_type'] ?? null,
                    'remarks_ppc_to_lm' => $row['remarks_ppc_to_lm'] ?? null,
                    'hold_reason_category' => $codeOpen,
                    'hold_remarks' => $reasonOpen,
                    'is_submitted' => true,
                ]);
            }
            $effectiveWoDate = $date ?? $this->formatDateString($dja->date);
            $this->syncCrew('wo_log', $logRecord->id, $mhInfo, $effectiveWoDate, $logRecord->act_station);
            if ($status === 'Closed') {
                $this->markSeenInBatch('wo', $woNumber, $effectiveWoDate);
            }
            $this->recordSaved($effectiveWoDate);

            return;
        }

        if ($existing) {
            // Carry-over case: previously Open, now Closed -> allow update to Closed
            if (strtolower((string) $existing->status) !== 'closed' && $status === 'Closed') {
                $existing->update([
                    'status' => 'Closed',
                    'close_date' => $row['close_date'] ?? $date ?? now()->toDateString(),
                    'man_power' => $mhInfo['man_power'] ?? $existing->man_power,
                    'man_hour' => $mhInfo['man_hour'] ?? $existing->man_hour,
                    'is_submitted' => true,
                ]);
                $this->resolveOpenHeld('wo', $woNumber);
                $this->syncCrew('wo_log', $existing->id, $mhInfo, $date, $existing->act_station);
                $savedWoDate = $date ?? $this->formatDateString($existing->date);
                $this->markSeenInBatch('wo', $woNumber, $savedWoDate);
                $this->recordSaved($savedWoDate);

                return;
            }

            $prevDate = $this->formatDisplayDate($existing->close_date ?? $existing->date ?? $existing->created_at);
            $this->handleExistingClosedRecord(
                'wo',
                $woNumber,
                [
                    $this->formatDateString($existing->date),
                    $this->formatDateString($existing->close_date),
                ],
                $date,
                $actSta ?? $existing->act_station ?? $existing->plan_station,
                $row,
                $prevDate,
                $existing->act_station,
                'wo_logs'
            );

            return;
        }

        // Unplanned rule: Open items are NEVER added to Unplanned
        if ($status !== 'Closed') {
            $this->recordOpenHeld('wo', $woNumber, $row);
            $this->stats['skipped']++;

            return;
        }

        if (empty($acReg)) {
            return;
        }

        // Unplanned WO is saved ONLY in local database (NEVER pushed to Google Sheet DJA R01)
        $logRecord = WoLog::create([
            'dja_id' => null,
            'wo_number' => $woNumber,
            'aircraft_registration' => $acReg,
            'act_station' => $actSta,
            'plan_station' => $planSta,
            'description' => $desc,
            'status' => 'Closed',
            'date' => $date,
            'close_date' => $row['close_date'] ?? $date ?? now()->toDateString(),
            'operator' => $row['operator'] ?? $row['aoc'] ?? null,
            'work_group' => $workGroup,
            'wo_category' => $row['wo_cat'] ?? null,
            'task_card' => $row['task_card'] ?? $row['taskcard'] ?? null,
            'task_card_description' => $row['task_card_description'] ?? $row['taskcard_description'] ?? null,
            'pn_picklist' => $row['pn_picklist_no_picklist'] ?? $row['pn_picklist'] ?? null,
            'man_power' => $mhInfo['man_power'],
            'man_hour' => $mhInfo['man_hour'],
            'type' => $row['type'] ?? $row['ac_type'] ?? $row['a_c_type'] ?? null,
            'remarks_ppc_to_lm' => $row['remarks_ppc_to_lm'] ?? null,
            'hold_reason_category' => $codeOpen,
            'hold_remarks' => $reasonOpen,
            'is_submitted' => true,
        ]);
        $this->resolveOpenHeld('wo', $woNumber);
        $this->syncCrew('wo_log', $logRecord->id, $mhInfo, $date, $logRecord->act_station);
        $this->markSeenInBatch('wo', $woNumber, $date);
        $this->recordSaved($date);
    }

    private function storeDmi(array $row, bool $forceUnplanned = false): void
    {
        $dmiNumber = $row['dmi_no'] ?? $row['dmi_number'] ?? $row['no_doc'] ?? $row['doc_no'] ?? $row['doc_number'] ?? null;
        if (! $dmiNumber) {
            return;
        }

        $date = $row['date'] ?? $row['plan_date'] ?? $row['input_date'] ?? $row['report_date'] ?? $row['close_date'] ?? $row['tanggal'] ?? null;
        $acReg = $this->resolveReg($row);
        $desc = $row['dmi_description'] ?? $row['wo_description'] ?? $row['defect_description'] ?? $row['deffect_description'] ?? $row['description'] ?? $row['action_taken_reason'] ?? null;
        $status = $this->status($row['status'] ?? $row['status_dmi'] ?? $row['status_wo'] ?? 'Closed') ?? 'Closed';
        $mhInfo = $this->computeCrewAndManHours($row);
        $actSta = $row['sta'] ?? $row['act_sta'] ?? $row['act_station'] ?? $row['station'] ?? $row['plan_sta'] ?? $row['plan_station'] ?? null;
        $planSta = $row['plan_sta'] ?? $row['plan_station'] ?? $actSta;
        $dmiCat = $row['dmi_cat'] ?? $row['category'] ?? null;

        $dja = $this->findCalibratedDja((string) $dmiNumber, $acReg)
            ?? $this->maybePromoteFromReviewIfClosed('dmi', (string) $dmiNumber, $status);
        if ($dja && ! $forceUnplanned && trim((string) $dja->task_id) !== '') {
            $dmiNumber = trim((string) $dja->task_id);
        }
        $existing = DmiLog::where('dmi_number', $dmiNumber)->first();

        if (! $dja && ! $existing) {
            $classifier = app(DjaClassifier::class);
            $dmiCheck = $classifier->classify('dmi', null, $dmiCat, $desc, null);
            if ($dmiCheck['action'] === DjaClassifier::REJECT) {
                return;
            }
        }

        if ($dja && ! $forceUnplanned) {
            if ($existing) {
                if ($existing->is_submitted && strtolower((string) $existing->status) === 'closed') {
                    $prevDate = $this->formatDisplayDate($existing->close_date ?? $existing->date ?? $existing->created_at);
                    $this->handleExistingClosedRecord(
                        'dmi',
                        $dmiNumber,
                        [
                            $this->formatDateString($existing->date),
                            $this->formatDateString($existing->close_date),
                            $this->formatDateString($dja->date),
                        ],
                        $date,
                        $actSta ?? $existing->act_station ?? $existing->plan_station,
                        $row,
                        $prevDate,
                        $existing->act_station,
                        'dmi_logs'
                    );

                    return;
                }

                $updateData = [
                    'status' => $status,
                    'is_submitted' => true,
                ];
                if (! empty($actSta)) {
                    $updateData['act_station'] = $actSta;
                }
                if ($mhInfo['man_hour'] !== null) {
                    $updateData['man_hour'] = $mhInfo['man_hour'];
                }
                if ($mhInfo['man_power'] !== null) {
                    $updateData['man_power'] = $mhInfo['man_power'];
                }
                if ($status === 'Closed' && empty($existing->close_date)) {
                    $updateData['close_date'] = $row['close_date'] ?? $date ?? now()->toDateString();
                }
                if (! empty($row['remark']) || ! empty($row['remarks'])) {
                    $updateData['remarks'] = $row['remark'] ?? $row['remarks'];
                }
                if (empty($existing->dja_id)) {
                    $updateData['dja_id'] = $dja->id;
                }
                $existing->update($updateData);
                $logRecord = $existing;
            } else {
                $logRecord = DmiLog::create([
                    'dja_id' => $dja->id,
                    'dmi_number' => $dmiNumber,
                    'aircraft_registration' => $acReg ?? $dja->aircraft_registration,
                    'plan_station' => $dja->station,
                    'act_station' => $actSta ?? $dja->station,
                    'description' => $desc ?? $dja->description,
                    'status' => $status,
                    'date' => $date ?? $dja->date,
                    'close_date' => $status === 'Closed' ? ($row['close_date'] ?? $date ?? now()->toDateString()) : null,
                    'man_power' => $mhInfo['man_power'],
                    'man_hour' => $mhInfo['man_hour'],
                    'pn_required' => $row['pn_required'] ?? null,
                    'dmi_category' => $dmiCat,
                    'category' => $row['cat'] ?? $dmiCat,
                    'remarks' => $row['remark'] ?? $row['remarks'] ?? $row['action_taken_reason'] ?? null,
                    'is_submitted' => true,
                ]);
            }
            $effectiveDmiDate = $date ?? $this->formatDateString($dja->date);
            $this->syncCrew('dmi_log', $logRecord->id, $mhInfo, $effectiveDmiDate, $logRecord->act_station);
            if ($status === 'Closed') {
                $this->markSeenInBatch('dmi', $dmiNumber, $effectiveDmiDate);
            }
            $this->recordSaved($effectiveDmiDate);

            return;
        }

        if ($existing) {
            if (strtolower((string) $existing->status) !== 'closed' && $status === 'Closed') {
                $existing->update([
                    'status' => 'Closed',
                    'close_date' => $row['close_date'] ?? $date ?? now()->toDateString(),
                    'remarks' => $row['remark'] ?? $row['remarks'] ?? $existing->remarks,
                    'man_power' => $mhInfo['man_power'] ?? $existing->man_power,
                    'man_hour' => $mhInfo['man_hour'] ?? $existing->man_hour,
                    'is_submitted' => true,
                ]);
                $this->resolveOpenHeld('dmi', $dmiNumber);
                $this->syncCrew('dmi_log', $existing->id, $mhInfo, $date, $existing->act_station);
                $savedDmiDate = $date ?? $this->formatDateString($existing->date);
                $this->markSeenInBatch('dmi', $dmiNumber, $savedDmiDate);
                $this->recordSaved($savedDmiDate);

                return;
            }

            $prevDate = $this->formatDisplayDate($existing->close_date ?? $existing->date ?? $existing->created_at);
            $this->handleExistingClosedRecord(
                'dmi',
                $dmiNumber,
                [
                    $this->formatDateString($existing->date),
                    $this->formatDateString($existing->close_date),
                ],
                $date,
                $actSta ?? $existing->act_station ?? $existing->plan_station,
                $row,
                $prevDate,
                $existing->act_station,
                'dmi_logs'
            );

            return;
        }

        // Unplanned rule: Open items are NEVER added to Unplanned
        if ($status !== 'Closed') {
            $this->recordOpenHeld('dmi', $dmiNumber, $row);
            $this->stats['skipped']++;

            return;
        }

        if (empty($acReg)) {
            return;
        }

        // Unplanned DMI is saved ONLY in local database (NEVER pushed to Google Sheet DJA R01)
        $logRecord = DmiLog::create([
            'dja_id' => null,
            'dmi_number' => $dmiNumber,
            'aircraft_registration' => $acReg,
            'plan_station' => $planSta,
            'act_station' => $actSta,
            'description' => $desc,
            'status' => 'Closed',
            'date' => $date,
            'close_date' => $row['close_date'] ?? $date ?? now()->toDateString(),
            'man_power' => $mhInfo['man_power'],
            'man_hour' => $mhInfo['man_hour'],
            'pn_required' => $row['pn_required'] ?? null,
            'dmi_category' => $dmiCat,
            'category' => $row['cat'] ?? $dmiCat,
            'remarks' => $row['remark'] ?? $row['remarks'] ?? $row['action_taken_reason'] ?? null,
            'is_submitted' => true,
        ]);
        $this->resolveOpenHeld('dmi', $dmiNumber);
        $this->syncCrew('dmi_log', $logRecord->id, $mhInfo, $date, $logRecord->act_station);
        $this->markSeenInBatch('dmi', $dmiNumber, $date);
        $this->recordSaved($date);
    }

    private function storeDbi(array $row): void
    {
        $acReg = $this->resolveReg($row);
        if (empty($acReg)) {
            return;
        }

        $noDoc = $row['no_doc'] ?? $row['doc_no'] ?? $row['doc_number'] ?? $row['dbi_no'] ?? $row['dbi_number'] ?? null;
        $date = $row['date'] ?? $row['plan_date'] ?? $row['tanggal'] ?? null;
        $desc = $row['action_taken'] ?? $row['action_taken_reason'] ?? $row['description'] ?? 'PERFORMED BEAUTIFICATION INSPECTION DAILY CHECK HAS BEEN C/O';
        $status = $this->status($row['status'] ?? 'Closed') ?? 'Closed';
        $mhInfo = $this->computeCrewAndManHours($row);
        $station = $row['sta'] ?? $row['station'] ?? $row['act_sta'] ?? $row['act_station'] ?? null;

        $existing = CmlLog::where('kind', 'DBI')
            ->where('aircraft_registration', $acReg)
            ->when($noDoc, fn ($q) => $q->where('no_doc', $noDoc), fn ($q) => $date ? $q->whereDate('date', $date) : $q)
            ->first();

        if ($existing) {
            if ($noDoc) {
                if ($status === 'Closed') {
                    NsrdiOverdueSync::closeMatchingNumber((string) $noDoc, $date, $row['remarks'] ?? $row['remark'] ?? null, 'daily_report');
                }
                $prevDate = $this->formatDisplayDate($existing->date ?? $existing->created_at);
                $this->handleExistingClosedRecord(
                    'dbi',
                    $noDoc,
                    [$this->formatDateString($existing->date)],
                    $date,
                    $station ?? $existing->station,
                    $row,
                    $prevDate,
                    $existing->station,
                    'cml_logs'
                );
            } else {
                $this->stats['unchanged']++;
                $this->stats['skipped']++;
            }

            return;
        }

        if ($status !== 'Closed') {
            if ($noDoc) {
                $this->recordOpenHeld('dbi', $noDoc, $row);
            }
            $this->stats['skipped']++;

            return;
        }

        $logRecord = CmlLog::create([
            'dja_id' => null,
            'date' => $date,
            'operator' => $row['operator'] ?? $row['aoc'] ?? null,
            'aircraft_registration' => $acReg,
            'station' => $station,
            'doc_type' => 'CML',
            'kind' => 'DBI',
            'no_doc' => $noDoc,
            'ac_type' => $row['ac_type'] ?? $row['a_c_type'] ?? null,
            'shift' => $row['shift'] ?? null,
            'task_type' => 'DBI',
            'start_perform' => $row['start_perform'] ?? null,
            'finish_perform' => $row['finish_perform'] ?? null,
            'mp1' => $row['mp_1'] ?? $row['mp1'] ?? null,
            'mp2' => $row['mp_2'] ?? $row['mp2'] ?? null,
            'mp3' => $row['mp_3'] ?? $row['mp3'] ?? null,
            'mp4' => $row['mp_4'] ?? $row['mp4'] ?? null,
            'mp5' => $row['mp_5'] ?? $row['mp5'] ?? null,
            'man_power' => $mhInfo['man_power'],
            'man_hour' => $mhInfo['man_hour'],
            'description' => $desc,
            'status' => 'Closed',
        ]);
        if ($noDoc) {
            $this->resolveOpenHeld('dbi', $noDoc);
            $this->markSeenInBatch('dbi', $noDoc, $date);
        }
        $this->syncCrew('cml_log', $logRecord->id, $mhInfo, $date, $logRecord->station);
        $this->recordSaved($date);
    }

    private function storeCml(array $row, bool $forceAfml = false): void
    {
        $acReg = $this->resolveReg($row);
        if (empty($acReg)) {
            return;
        }

        $rawDocType = strtoupper(trim((string) ($row['doc_type'] ?? '')));
        $isAfml = $forceAfml || in_array($rawDocType, ['AFML', 'AIRCRAFT FLIGHT MAINTENANCE LOG'], true);
        $streamKey = $isAfml ? 'afml' : 'cml';

        $noDoc = $row['afml'] ?? $row['afml_no'] ?? $row['afml_number'] ?? $row['no_afml'] ?? $row['no_doc'] ?? $row['doc_no'] ?? $row['doc_number'] ?? null;
        $date = $row['date'] ?? $row['plan_date'] ?? $row['tanggal'] ?? null;
        $status = $this->status($row['status'] ?? 'Closed') ?? 'Closed';
        $mhInfo = $this->computeCrewAndManHours($row);
        $station = $row['sta'] ?? $row['station'] ?? $row['act_sta'] ?? $row['act_station'] ?? null;

        $existing = CmlLog::whereIn('kind', CmlKind::ALL_KINDS)
            ->where('aircraft_registration', $acReg)
            ->when($noDoc, fn ($q) => $q->where('no_doc', $noDoc), fn ($q) => $date ? $q->whereDate('date', $date) : $q)
            ->first();

        if ($existing) {
            if ($noDoc) {
                if ($status === 'Closed') {
                    NsrdiOverdueSync::closeMatchingNumber((string) $noDoc, $date, $row['remarks'] ?? $row['remark'] ?? null, 'daily_report');
                }
                $prevDate = $this->formatDisplayDate($existing->date ?? $existing->created_at);
                $this->handleExistingClosedRecord(
                    $streamKey,
                    $noDoc,
                    [$this->formatDateString($existing->date)],
                    $date,
                    $station ?? $existing->station,
                    $row,
                    $prevDate,
                    $existing->station,
                    'cml_logs'
                );
            } else {
                $this->stats['unchanged']++;
                $this->stats['skipped']++;
            }

            return;
        }

        if ($status !== 'Closed') {
            if ($noDoc) {
                $this->recordOpenHeld($streamKey, $noDoc, $row);
            }
            $this->stats['skipped']++;

            return;
        }

        $logRecord = CmlLog::create([
            'dja_id' => null,
            'date' => $date,
            'operator' => $row['operator'] ?? $row['aoc'] ?? null,
            'aircraft_registration' => $acReg,
            'ac_status' => $row['ac_stat'] ?? $row['a_c_stat'] ?? $row['ac_status'] ?? $row['a_c_status'] ?? null,
            'station' => $station,
            'doc_type' => $isAfml ? 'AFML' : ($row['doc_type'] ?? 'CML'),
            'kind' => $isAfml ? CmlKind::AFML : CmlKind::CML,
            'no_doc' => $noDoc,
            'ac_type' => $row['ac_type'] ?? $row['a_c_type'] ?? null,
            'shift' => $row['shift'] ?? null,
            'task_type' => $row['task_type'] ?? ($isAfml ? 'AFML' : null),
            'start_perform' => $row['start_perform'] ?? null,
            'finish_perform' => $row['finish_perform'] ?? null,
            'mp1' => $row['mp_1'] ?? $row['mp1'] ?? null,
            'mp2' => $row['mp_2'] ?? $row['mp2'] ?? null,
            'mp3' => $row['mp_3'] ?? $row['mp3'] ?? null,
            'mp4' => $row['mp_4'] ?? $row['mp4'] ?? null,
            'mp5' => $row['mp_5'] ?? $row['mp5'] ?? null,
            'man_power' => $mhInfo['man_power'],
            'man_hour' => $mhInfo['man_hour'],
            'description' => $row['action_taken'] ?? $row['action_taken_reason'] ?? $row['description'] ?? null,
            'status' => 'Closed',
        ]);
        if ($noDoc) {
            $this->resolveOpenHeld($streamKey, $noDoc);
            $this->markSeenInBatch($streamKey, $noDoc, $date);
        }
        $this->syncCrew('cml_log', $logRecord->id, $mhInfo, $date, $logRecord->station);
        $this->recordSaved($date);
    }

    /**
     * Extracts crew references (MP 1..5 or MP column) and computes Man Power count & Man Hours
     * from Start/Finish Perform times or explicit MH column.
     *
     * @param  array<string, mixed>  $row
     * @return array{refs: array<int, string>, man_power: ?int, man_hour: ?float, shift_or_start: ?string}
     */
    private function computeCrewAndManHours(array $row): array
    {
        $rawList = [];
        foreach (['mp_1', 'mp1', 'mp_2', 'mp2', 'mp_3', 'mp3', 'mp_4', 'mp4', 'mp_5', 'mp5', 'mp', 'man_power_name', 'crew'] as $key) {
            if (! empty($row[$key]) && ! is_numeric($row[$key] ?? null)) {
                $rawList[] = (string) $row[$key];
            } elseif (in_array($key, ['mp_1', 'mp1', 'mp_2', 'mp2', 'mp_3', 'mp3', 'mp_4', 'mp4', 'mp_5', 'mp5'], true) && ! empty($row[$key])) {
                $rawList[] = (string) $row[$key];
            }
        }

        if ($rawList === [] && ! empty($row['mp']) && strlen(trim((string) $row['mp'])) >= 4) {
            $rawList[] = (string) $row['mp'];
        }

        $refs = CrewWriter::refs($rawList);
        $explicitMp = $this->int($row['actual_mp'] ?? $row['mp'] ?? $row['man_power'] ?? null);
        if ($explicitMp !== null && $explicitMp > 50) {
            // A large number in MP column is an employee NIK/ID, not a headcount
            if ($refs === []) {
                $refs = CrewWriter::refs((string) $explicitMp);
            }
            $explicitMp = null;
        }

        $mpCount = count($refs) > 0 ? count($refs) : $explicitMp;

        $start = $row['start_perform'] ?? $row['start'] ?? $row['start_time'] ?? null;
        $finish = $row['finish_perform'] ?? $row['finish'] ?? $row['finish_time'] ?? null;
        $durationHours = ManHours::duration($start, $finish);

        $explicitMh = $this->float($row['actual_mh'] ?? $row['mh'] ?? $row['man_hour'] ?? $row['man_hours'] ?? $row['individual_mhrs'] ?? null);
        if ($explicitMh !== null && $explicitMh > 0) {
            $manHour = round($explicitMh, 2);
        } elseif ($durationHours !== null && $durationHours > 0) {
            $manHour = round($durationHours * max(1, $mpCount ?? 1), 2);
        } else {
            $manHour = null;
        }

        $shiftOrStart = $row['shift'] ?? ($start !== null ? (string) $start : null);

        return [
            'refs' => $refs,
            'man_power' => $mpCount,
            'man_hour' => $manHour,
            'shift_or_start' => $shiftOrStart,
        ];
    }

    /**
     * @param  array{refs: array<int, string>, man_power: ?int, man_hour: ?float, shift_or_start: ?string}  $mhInfo
     */
    private function syncCrew(string $jobableType, int $jobableId, array $mhInfo, ?string $date, ?string $station): void
    {
        if (empty($mhInfo['refs'])) {
            return;
        }

        try {
            $this->crewWriter()->replace(
                $jobableType,
                $jobableId,
                $mhInfo['refs'],
                $mhInfo['man_hour'],
                $date ?: now()->toDateString(),
                $station,
                $mhInfo['shift_or_start']
            );
        } catch (\Throwable $e) {
            Log::warning("DailyReport syncCrew failed for {$jobableType}#{$jobableId}: {$e->getMessage()}");
        }
    }

    private function recordSaved(?string $date): void
    {
        $this->stats['saved']++;
        if ($date !== null && $date !== '' && ! in_array($date, $this->stats['dates'], true)) {
            $this->stats['dates'][] = $date;
        }
    }

    private function formatDateString(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        $str = trim((string) $value);
        if (preg_match('/^\d{4}-\d{2}-\d{2}/', $str, $m) === 1) {
            return $m[0];
        }

        try {
            return Carbon::parse($str)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }

    private function formatDisplayDate(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if ($value instanceof \DateTimeInterface) {
            return $value->format('d M Y');
        }

        try {
            return Carbon::parse((string) $value)->format('d M Y');
        } catch (\Throwable) {
            return null;
        }
    }

    private function markSeenInBatch(string $kind, ?string $docNo, ?string $date): void
    {
        $clean = strtoupper(trim((string) $docNo));
        if ($clean === '') {
            return;
        }

        $this->seenDocsInBatch[strtolower($kind).'|'.$clean] = (string) ($date ?? '');
    }

    /**
     * Evaluate an already-Closed document during import:
     *  - Same-batch repeat -> true duplicate anomaly.
     *  - Different date (e.g. Closed day 2, imported again day 15 or day 30) -> true duplicate anomaly.
     *  - Same date inside a non-cumulative import (gap > 7 days or missing intermediate DB dates) -> true duplicate anomaly.
     *  - Same date inside a cumulative range (e.g. 1-5 then 1-10) -> unchanged (silently skipped, not flagged as duplicate).
     *
     * @param  array<int, ?string>  $existingDates
     * @param  array<string, mixed>  $row
     */
    private function handleExistingClosedRecord(
        string $kind,
        ?string $docNo,
        array $existingDates,
        ?string $importDate,
        ?string $station,
        array $row,
        ?string $prevDisplayDate,
        ?string $prevStation,
        string $table
    ): void {
        $cleanDoc = strtoupper(trim((string) $docNo));
        $docKey = $cleanDoc !== '' ? strtolower($kind).'|'.$cleanDoc : null;

        if ($docKey !== null && isset($this->seenDocsInBatch[$docKey])) {
            $this->recordDuplicateAnomaly(
                $kind,
                (string) $docNo,
                $prevDisplayDate,
                $prevStation,
                $row,
                'Dokumen muncul lebih dari satu kali dalam file import yang sama.'
            );
            $this->stats['skipped']++;

            return;
        }

        $normalizedDates = array_values(array_unique(array_filter(array_map(
            static fn (?string $d): string => trim((string) $d),
            $existingDates
        ))));

        $isSameDate = $importDate !== null && $importDate !== '' && in_array($importDate, $normalizedDates, true);
        if (! $isSameDate) {
            $this->recordDuplicateAnomaly($kind, (string) $docNo, $prevDisplayDate, $prevStation, $row);
            $this->stats['skipped']++;

            return;
        }

        if ($this->isStrayOutOfRangeOverlap($importDate, $table, $station)) {
            $this->recordDuplicateAnomaly(
                $kind,
                (string) $docNo,
                $prevDisplayDate,
                $prevStation,
                $row,
                "Data tanggal {$importDate} muncul di import non-kumulatif padahal data sebelumnya sudah masuk."
            );
            $this->stats['skipped']++;

            return;
        }

        if ($docKey !== null) {
            $this->seenDocsInBatch[$docKey] = $importDate;
        }
        $this->stats['unchanged']++;
        $this->stats['skipped']++;
    }

    /**
     * Detect when an existing same-date row is a stray old row inside an unrelated import
     * (e.g. importing day 30 with a stray day 2 row) rather than a cumulative range (e.g. 1-5 then 1-10).
     */
    private function isStrayOutOfRangeOverlap(string $importDate, string $table, ?string $station): bool
    {
        if ($this->batchDates === []) {
            return false;
        }

        $maxBatchDate = $this->batchDates[array_key_last($this->batchDates)];
        if ($importDate >= $maxBatchDate) {
            return false;
        }

        $nextBatchDate = null;
        foreach ($this->batchDates as $candidateDate) {
            if ($candidateDate > $importDate) {
                $nextBatchDate = $candidateDate;
                break;
            }
        }

        if ($nextBatchDate !== null) {
            $gapDays = Carbon::parse($importDate)->diffInDays(Carbon::parse($nextBatchDate));
            if ($gapDays > self::MAX_CONTINUOUS_GAP_DAYS) {
                return true;
            }
        }

        foreach ($this->existingDbDates($table, $station) as $dbDate) {
            if ($dbDate > $importDate && $dbDate < $maxBatchDate && ! isset($this->batchDateSet[$dbDate])) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array<int, string>
     */
    private function existingDbDates(string $table, ?string $station): array
    {
        $sta = strtoupper(trim((string) $station));
        $cacheKey = $table.'|'.$sta;
        if (isset($this->dbDatesCache[$cacheKey])) {
            return $this->dbDatesCache[$cacheKey];
        }

        $dates = [];
        $collect = static function (iterable $values) use (&$dates): void {
            foreach ($values as $val) {
                if ($val === null || $val === '') {
                    continue;
                }
                $d = substr((string) $val, 0, 10);
                if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) === 1) {
                    $dates[$d] = true;
                }
            }
        };

        if ($table === 'cml_logs') {
            $query = DB::table('cml_logs')->whereNotNull('date');
            if ($sta !== '') {
                $query->whereRaw('UPPER(TRIM(station)) = ?', [$sta]);
            }
            $collect($query->distinct()->pluck('date'));
        } elseif ($table === 'nsrdi_logs') {
            $base = DB::table('nsrdi_logs');
            if ($sta !== '') {
                $base->where(function ($q) use ($sta): void {
                    $q->whereRaw('UPPER(TRIM(act_station)) = ?', [$sta])
                        ->orWhereRaw('UPPER(TRIM(plan_station)) = ?', [$sta]);
                });
            }
            $collect((clone $base)->whereNotNull('plan_date')->distinct()->pluck('plan_date'));
            $collect((clone $base)->whereNotNull('report_date')->distinct()->pluck('report_date'));
        } else {
            $query = DB::table($table)->whereNotNull('date');
            if ($sta !== '') {
                $query->where(function ($q) use ($sta): void {
                    $q->whereRaw('UPPER(TRIM(act_station)) = ?', [$sta])
                        ->orWhereRaw('UPPER(TRIM(plan_station)) = ?', [$sta]);
                });
            }
            $collect($query->distinct()->pluck('date'));
        }

        $sorted = array_keys($dates);
        sort($sorted);

        return $this->dbDatesCache[$cacheKey] = $sorted;
    }

    /**
     * Records a duplicate NO DOC anomaly when a document that was already Closed is imported again.
     *
     * @param  array<string, mixed>  $row
     */
    private function recordDuplicateAnomaly(string $kind, string $docNo, ?string $prevDate, ?string $prevStation, array $row, ?string $detail = null): void
    {
        $this->stats['duplicate']++;

        $dateNote = $prevDate ? "pada tanggal {$prevDate}" : 'sebelumnya';
        $staNote = $prevStation ? " di station {$prevStation}" : '';
        $extra = $detail ? " ({$detail})" : '';
        $msg = "Data double terdeteksi: No. Doc {$docNo} sudah dimasukkan & Closed {$dateNote}{$staNote}{$extra}. Import dilewati.";

        SheetSyncLog::note('import', 'duplicate', strtoupper($kind), $docNo, $msg, [
            'import_date' => $row['date'] ?? $row['plan_date'] ?? null,
            'aircraft_registration' => $this->resolveReg($row),
            'station' => $row['sta'] ?? $row['station'] ?? $row['act_sta'] ?? $row['act_station'] ?? null,
            'previous_closed_date' => $prevDate,
            'previous_station' => $prevStation,
        ]);
    }

    /**
     * Records an Open non-DJA document in the Hold / Anomaly log instead of adding it to Unplanned.
     *
     * @param  array<string, mixed>  $row
     */
    private function recordOpenHeld(string $kind, string $docNo, array $row): void
    {
        $this->stats['open_held']++;

        $sta = $row['sta'] ?? $row['station'] ?? $row['act_sta'] ?? $row['act_station'] ?? '-';
        $reg = $this->resolveReg($row) ?? '-';
        $msg = "No. Doc {$docNo} ({$reg} - {$sta}) berstatus OPEN dan tidak ada di DJA. Ditahan (tidak dihitung ke Unplanned sampai status Closed).";

        SheetSyncLog::note('import', 'open_held', strtoupper($kind), $docNo, $msg, [
            'import_date' => $row['date'] ?? $row['plan_date'] ?? null,
            'aircraft_registration' => $this->resolveReg($row),
            'station' => $row['sta'] ?? $row['station'] ?? $row['act_sta'] ?? $row['act_station'] ?? null,
            'description' => $row['description'] ?? $row['defect_description'] ?? $row['action_taken'] ?? $row['action_taken_reason'] ?? null,
            'remarks' => $row['remark'] ?? $row['remarks'] ?? $row['reason_open'] ?? null,
        ]);
    }

    private function resolveOpenHeld(string $kind, string $docNo): void
    {
        SheetSyncLog::where('direction', 'import')
            ->where('event', 'open_held')
            ->where('kind', strtoupper($kind))
            ->where('doc_no', $docNo)
            ->whereNull('resolved_at')
            ->update(['resolved_at' => now()]);
    }

    private function status(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $clean = strtoupper(trim($value));
        if ($clean === '') {
            return null;
        }

        if (in_array($clean, ['CLOSE', 'CLOSED', 'DONE', 'COMPLETED', 'COMPLETE', 'SELESAI', 'CLEARED'], true)) {
            return 'Closed';
        }

        if (in_array($clean, ['OPEN', 'PENDING', 'HOLD', 'IN PROGRESS', 'ON PROGRESS'], true)) {
            return 'Open';
        }

        return ucfirst(strtolower($clean));
    }

    private function findCalibratedDja(string $docNumber, ?string $acReg = null): ?DailyJobAssignment
    {
        return DailyJobAssignment::where('task_id', $docNumber)->first()
            ?? ($this->djaMatcher ??= new DjaDailyReportMatcher)->findDjaForDoc($docNumber, $acReg);
    }

    private function int(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }
        $clean = str_replace(',', '.', trim((string) $value));

        return is_numeric($clean) ? (int) $clean : null;
    }

    private function float(mixed $value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }
        $clean = str_replace(',', '.', trim((string) $value));

        return is_numeric($clean) ? (float) $clean : null;
    }

    /**
     * @return array{read: int, skipped: int, saved: int, unchanged: int, open_held: int, duplicate: int, dates: array<int, string>, has_headers: bool}
     */
    public function finish(): array
    {
        $this->crewWriter?->flushAttendanceBatch();

        $stats = $this->getStats();
        if ($this->onComplete !== null) {
            ($this->onComplete)($stats);
            $this->onComplete = null;
        }

        return $stats;
    }

    private function crewWriter(): CrewWriter
    {
        if ($this->crewWriter === null) {
            $this->crewWriter = app(CrewWriter::class);
            $this->crewWriter->beginAttendanceBatch();
        }

        return $this->crewWriter;
    }

    private function findNsrdiByCompact(?string $nsrdiNumber): ?NsrdiLog
    {
        $compactTarget = DjaDailyReportMatcher::compactDoc($nsrdiNumber);
        if ($compactTarget === null) {
            return null;
        }

        if ($this->nsrdiCompactCache === null) {
            $this->nsrdiCompactCache = [];
            NsrdiLog::query()
                ->select(['id', 'nsrdi_number'])
                ->whereNotNull('nsrdi_number')
                ->where('nsrdi_number', '!=', '')
                ->get()
                ->each(function (NsrdiLog $row): void {
                    $compact = DjaDailyReportMatcher::compactDoc($row->nsrdi_number);
                    if ($compact !== null && ! isset($this->nsrdiCompactCache[$compact])) {
                        $this->nsrdiCompactCache[$compact] = (int) $row->id;
                    }
                });
        }

        $id = $this->nsrdiCompactCache[$compactTarget] ?? null;

        return $id !== null ? NsrdiLog::find($id) : null;
    }

    private function registerNsrdiCompactCache(?NsrdiLog $log): void
    {
        if (! $log || $this->nsrdiCompactCache === null) {
            return;
        }

        $compact = DjaDailyReportMatcher::compactDoc($log->nsrdi_number);
        if ($compact !== null && ! isset($this->nsrdiCompactCache[$compact])) {
            $this->nsrdiCompactCache[$compact] = (int) $log->id;
        }
    }

    /**
     * @param  array<int, string|null>  $candidates
     */
    private function hasOpenOverdueCandidate(array $candidates): bool
    {
        if ($this->openOverdueKeys === null) {
            $this->openOverdueKeys = [];
            NsrdiOverdueSync::scopeOpen(NsrdiOverdue::query())
                ->select(['id', 'nsrdi_number', 'mddr'])
                ->get()
                ->each(function (NsrdiOverdue $row): void {
                    foreach ([$row->nsrdi_number, $row->mddr] as $val) {
                        $norm = NsrdiOverdueSync::normalize($val);
                        if ($norm !== '') {
                            $this->openOverdueKeys[$norm] = true;
                        }
                    }
                });
        }

        if ($this->openOverdueKeys === []) {
            return false;
        }

        foreach ($candidates as $candidate) {
            $norm = NsrdiOverdueSync::normalize($candidate);
            if ($norm !== '' && isset($this->openOverdueKeys[$norm])) {
                return true;
            }
        }

        return false;
    }

    private function maybePromoteFromReviewIfClosed(string $kind, string $docNo, string $status): ?DailyJobAssignment
    {
        if (strcasecmp(trim($status), 'Closed') !== 0) {
            return null;
        }

        $cleanDoc = trim($docNo);
        if ($cleanDoc === '') {
            return null;
        }

        if ($this->reviewTaskKeys === null) {
            $this->reviewTaskKeys = [];
            DjaSyncReview::query()
                ->select(['kind', 'task_id'])
                ->whereNotNull('task_id')
                ->where('task_id', '!=', '')
                ->get()
                ->each(function (DjaSyncReview $row): void {
                    $key = strtolower(trim((string) $row->kind)).'|'.strtoupper(trim((string) $row->task_id));
                    $this->reviewTaskKeys[$key] = true;
                });
        }

        $lookupKey = strtolower(trim($kind)).'|'.strtoupper($cleanDoc);
        if (! isset($this->reviewTaskKeys[$lookupKey])) {
            return null;
        }

        $promoted = app(DjaPersister::class)->promoteFromReviewIfClosed($kind, $cleanDoc, $status);
        if ($promoted !== null) {
            unset($this->reviewTaskKeys[$lookupKey]);
        }

        return $promoted;
    }

    public function __destruct()
    {
        try {
            if (function_exists('app') && app()->bound('log')) {
                if ($this->headers === []) {
                    Log::warning("DailyReport import [{$this->type}]: baris header (DATE + REG) tidak ditemukan.");
                }
                Log::info("DailyReport import [{$this->type}] selesai", $this->stats);
            }
        } catch (\Throwable) {
            // Suppress log errors when container is being torn down in tests or CLI
        }
    }
}

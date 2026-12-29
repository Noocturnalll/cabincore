<?php

namespace App\Services\Nsrdi;

use App\Models\CmlLog;
use App\Models\DmiLog;
use App\Models\NsrdiLog;
use App\Models\NsrdiOverdue;
use App\Models\WoLog;
use App\Services\Acsc\AcscFleetService;
use App\Services\Acsc\AcscRotationStatusService;
use App\Services\Dashboard\DashboardSummarySyncService;
use App\Services\Ict\IctFindingMatcher;
use Carbon\Carbon;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * NSRDI overdue list (weekly workbook) against the data bank.
 *
 * The workbook has a defect list (PROVIDER, A/C, DEFECT, MDDR, STATUS, AREA, REPORTED_DATE, DUE-DATE, ...) and,
 * on another sheet, the part status per document (DOC NO., PART NUMBER, STATUS FINAL, ...).
 *
 * A document is CLOSED by the system when its NSRDI number (the MDDR, or the DEFECT number) is a Closed NSRDI in the
 * data bank: the NSRDI log that the Daily Report archives. It is closed on the date the bank closed it, and keeps the
 * number it matched. Everything else stays open, with its due date (overdue when the date has passed).
 *
 * analyze() only reads and reports; apply() writes.
 */
class NsrdiOverdueSync
{
    /** @var array<string, array{number: string, date: ?string, source: string}>|null normalised number => closed record in the bank */
    private ?array $bank = null;

    public static function normalize(?string $value): string
    {
        return preg_replace('/[^A-Z0-9]/', '', strtoupper((string) $value));
    }

    /**
     * Extract normalized-deduplicated candidate document numbers from a cell value.
     *
     * Handles compound values like "E0463600 / NLA075956" or "NLA087482, E0400817"
     * without splitting short prefixes such as "W/O:2104680".
     *
     * @return array<int, string>
     */
    public static function extractCandidates(?string $value): array
    {
        $trimmed = strtoupper(trim((string) $value));
        if ($trimmed === '') {
            return [];
        }

        $candidates = [];
        $seen = [];
        $add = static function (string $raw) use (&$candidates, &$seen): void {
            $norm = self::normalize($raw);
            if ($norm !== '' && ! isset($seen[$norm])) {
                $seen[$norm] = true;
                $candidates[] = $raw;
            }
        };

        $add($trimmed);

        $parts = preg_split('/\s*(?:[,;\r\n|&]+|\/)\s*/', $trimmed) ?: [];
        $nonEmpty = array_values(array_filter(array_map('trim', $parts), static fn (string $p): bool => $p !== ''));

        if (count($nonEmpty) >= 2) {
            $allValid = true;
            foreach ($nonEmpty as $part) {
                $norm = self::normalize($part);
                if (strlen($norm) < 5 || preg_match('/\d/', $norm) !== 1) {
                    $allValid = false;
                    break;
                }
            }

            if ($allValid) {
                foreach ($nonEmpty as $part) {
                    $add($part);
                }
            }
        }

        return $candidates;
    }

    /**
     * Clear the cached data bank snapshot so subsequent lookups read fresh database rows.
     */
    public function resetBankCache(): void
    {
        $this->bank = null;
    }

    /**
     * Closed Daily Report documents of the data bank, by normalised number.
     *
     * Priority: Daily Report NsrdiLog > live NsrdiLog > CmlLog > WoLog > DmiLog.
     *
     * @return array<string, array{number: string, date: ?string, remarks: ?string, source: string}>
     */
    public function bank(): array
    {
        if ($this->bank !== null) {
            return $this->bank;
        }

        $this->bank = [];
        NsrdiLog::query()->whereNotNull('nsrdi_number')->whereRaw('LOWER(status) = ?', ['closed'])
            ->orderBy('id')->get(['nsrdi_number', 'close_date', 'plan_date', 'report_date', 'remarks', 'is_submitted', 'updated_at'])
            ->each(function ($log): void {
                $dateSource = $log->close_date ?? $log->plan_date ?? $log->report_date ?? $log->updated_at;
                $source = $log->is_submitted ? 'daily_report' : 'bank';
                $date = $dateSource ? Carbon::parse($dateSource)->toDateString() : null;
                foreach (self::extractCandidates($log->nsrdi_number) as $candidate) {
                    $key = self::normalize($candidate);
                    if ($key === '') {
                        continue;
                    }
                    $record = [
                        'number' => $candidate,
                        'date' => $date,
                        'remarks' => $log->remarks,
                        'source' => $source,
                    ];
                    $kept = $this->bank[$key] ?? null;
                    if (! $kept || ($kept['source'] !== 'daily_report' && $record['source'] === 'daily_report')) {
                        $this->bank[$key] = $record;
                    }
                }
            });

        // Fallback: Daily Report CML / AUTO entries may carry a defect number (e.g. E0400817) that also sits in NSRDI Overdue
        CmlLog::query()->whereNotNull('no_doc')
            ->whereRaw("LOWER(COALESCE(status, 'closed')) = ?", ['closed'])
            ->orderBy('id')->get(['no_doc', 'date', 'updated_at'])
            ->each(function ($log): void {
                $dateSource = $log->date ?? $log->updated_at;
                $date = $dateSource ? Carbon::parse($dateSource)->toDateString() : null;
                foreach (self::extractCandidates($log->no_doc) as $candidate) {
                    $key = self::normalize($candidate);
                    if ($key === '' || isset($this->bank[$key])) {
                        continue;
                    }
                    $this->bank[$key] = [
                        'number' => $candidate,
                        'date' => $date,
                        'remarks' => null,
                        'source' => 'daily_report',
                    ];
                }
            });

        // Fallback: Closed WO logs in Daily Report
        $woKeys = [];
        WoLog::query()->whereNotNull('wo_number')
            ->whereRaw('LOWER(status) = ?', ['closed'])
            ->orderBy('id')->get(['wo_number', 'close_date', 'plan_date', 'date', 'is_submitted', 'updated_at'])
            ->each(function ($log) use (&$woKeys): void {
                $dateSource = $log->close_date ?? $log->plan_date ?? $log->date ?? $log->updated_at;
                $source = $log->is_submitted ? 'daily_report' : 'bank';
                $date = $dateSource ? Carbon::parse($dateSource)->toDateString() : null;
                foreach (self::extractCandidates($log->wo_number) as $candidate) {
                    $key = self::normalize($candidate);
                    if ($key === '') {
                        continue;
                    }
                    $record = [
                        'number' => $candidate,
                        'date' => $date,
                        'remarks' => null,
                        'source' => $source,
                    ];
                    if (! isset($this->bank[$key])) {
                        $this->bank[$key] = $record;
                        $woKeys[$key] = true;
                    } elseif (isset($woKeys[$key]) && $this->bank[$key]['source'] !== 'daily_report' && $source === 'daily_report') {
                        $this->bank[$key] = $record;
                    }
                }
            });

        // Fallback: Closed DMI logs in Daily Report (dmi_number and wo_number)
        $dmiKeys = [];
        DmiLog::query()->whereRaw('LOWER(status) = ?', ['closed'])
            ->orderBy('id')->get(['dmi_number', 'wo_number', 'close_date', 'plan_date', 'date', 'remarks', 'is_submitted', 'updated_at'])
            ->each(function ($log) use (&$dmiKeys): void {
                $dateSource = $log->close_date ?? $log->plan_date ?? $log->date ?? $log->updated_at;
                $source = $log->is_submitted ? 'daily_report' : 'bank';
                $date = $dateSource ? Carbon::parse($dateSource)->toDateString() : null;
                foreach ([$log->dmi_number, $log->wo_number] as $rawDoc) {
                    foreach (self::extractCandidates($rawDoc) as $candidate) {
                        $key = self::normalize($candidate);
                        if ($key === '') {
                            continue;
                        }
                        $record = [
                            'number' => $candidate,
                            'date' => $date,
                            'remarks' => $log->remarks,
                            'source' => $source,
                        ];
                        if (! isset($this->bank[$key])) {
                            $this->bank[$key] = $record;
                            $dmiKeys[$key] = true;
                        } elseif (isset($dmiKeys[$key]) && $this->bank[$key]['source'] !== 'daily_report' && $source === 'daily_report') {
                            $this->bank[$key] = $record;
                        }
                    }
                }
            });

        return $this->bank;
    }

    /** Query scope for rows not yet marked Closed (safely including NULL status rows). */
    public static function scopeOpen(Builder $query): Builder
    {
        return $query->where(function (Builder $q): void {
            $q->whereNull('status')
                ->orWhereRaw('LOWER(status) != ?', ['closed']);
        });
    }

    /**
     * Resolve live operational aircraft status from the latest AC Rotation snapshot,
     * falling back to the imported nsrdi_overdues.ac_status value.
     *
     * @param  array<string, mixed>|null  $rotationSnapshot
     * @return array{
     *     status: string,
     *     code: string,
     *     is_grounded: bool,
     *     station: string,
     *     route: string,
     *     remarks: string,
     *     flight_count: int,
     *     rotation_date: ?string,
     *     source: string
     * }
     */
    public static function resolveLiveAcStatus(?string $registration, ?string $fallbackAcStatus = null, ?array $rotationSnapshot = null): array
    {
        $snapshot = $rotationSnapshot ?? app(AcscRotationStatusService::class)->getSnapshot();

        if (($snapshot['has_rotation'] ?? false) && ! empty($snapshot['statuses'])) {
            $regUpper = strtoupper(trim((string) $registration));
            $regNorm = IctFindingMatcher::normalizeRegistration($registration);

            $matchedKey = null;
            if ($regUpper !== '' && isset($snapshot['statuses'][$regUpper])) {
                $matchedKey = $regUpper;
            } elseif ($regNorm !== '' && isset($snapshot['statuses_norm'][$regNorm])) {
                $matchedKey = $snapshot['statuses_norm'][$regNorm];
            }

            if ($matchedKey !== null && isset($snapshot['statuses'][$matchedKey])) {
                $entry = $snapshot['statuses'][$matchedKey];
                $entry['source'] = 'rotation';

                return $entry;
            }
        }

        $fallback = trim((string) $fallbackAcStatus);

        return [
            'status' => $fallback,
            'code' => strtoupper($fallback),
            'is_grounded' => AcscFleetService::isGroundedStatus($fallback),
            'station' => '',
            'route' => '',
            'remarks' => '',
            'flight_count' => 0,
            'rotation_date' => null,
            'source' => $fallback !== '' ? 'imported' : 'none',
        ];
    }

    private static function matchesAcStatusCode(string $candidateStatusOrCode, string $filterCode): bool
    {
        $cand = strtoupper(trim($candidateStatusOrCode));
        $filter = strtoupper(trim($filterCode));

        if ($cand === '' || $filter === '') {
            return false;
        }

        if ($filter === 'MAINT' || $filter === 'MAINTENANCE') {
            return $cand === 'MAINT' || $cand === 'MAINTENANCE' || str_contains($cand, 'MAINT');
        }

        if ($filter === 'STBY' || $filter === 'STANDBY') {
            return $cand === 'STBY' || $cand === 'STANDBY';
        }

        if ($filter === 'OPERATE' || $filter === 'AKTIF') {
            return $cand === 'OPERATE' || $cand === $filter;
        }

        return $cand === $filter;
    }

    /**
     * Apply shared tab & column filters for both the NSRDI Overdue UI table and Excel export.
     *
     * @param  array{operator?: ?string, monthDue?: ?string, acStatus?: ?string, area?: ?string, statusFinal?: ?string, search?: ?string}  $filters
     * @param  array<string, mixed>|null  $rotationSnapshot
     */
    public static function applyTableFilters(Builder $query, string $tab, array $filters, array $standardAocs = [], ?array $rotationSnapshot = null): Builder
    {
        if ($tab === 'open') {
            self::scopeOpen($query);
        } elseif ($tab === 'closed') {
            $query->whereRaw('LOWER(status) = ?', ['closed']);
        }

        $operator = (string) ($filters['operator'] ?? '');
        if ($operator === '__OTHER__') {
            if ($standardAocs !== []) {
                $placeholders = implode(', ', array_fill(0, count($standardAocs), '?'));
                $query->whereRaw("UPPER(TRIM(COALESCE(operator, ''))) NOT IN ({$placeholders})", $standardAocs);
            }
        } elseif ($operator !== '') {
            $query->whereRaw("UPPER(TRIM(COALESCE(operator, ''))) = ?", [strtoupper(trim($operator))]);
        }

        $monthDue = trim((string) ($filters['monthDue'] ?? ''));
        if ($monthDue !== '') {
            $query->whereRaw("UPPER(TRIM(COALESCE(month_due, ''))) = ?", [strtoupper($monthDue)]);
        }

        $acStatus = strtoupper(trim((string) ($filters['acStatus'] ?? '')));
        if ($acStatus !== '') {
            $snapshot = $rotationSnapshot ?? app(AcscRotationStatusService::class)->getSnapshot();
            if (($snapshot['has_rotation'] ?? false) && ! empty($snapshot['statuses'])) {
                $allRotatedNorms = [];
                $matchingNorms = [];

                foreach ($snapshot['statuses'] as $reg => $info) {
                    $norm = IctFindingMatcher::normalizeRegistration((string) $reg);
                    if ($norm === '') {
                        continue;
                    }
                    $allRotatedNorms[$norm] = true;

                    $code = (string) ($info['code'] ?? '');
                    $status = (string) ($info['status'] ?? '');
                    if (self::matchesAcStatusCode($code, $acStatus) || self::matchesAcStatusCode($status, $acStatus)) {
                        $matchingNorms[$norm] = true;
                    }
                }

                $allNormList = array_keys($allRotatedNorms);
                $matchNormList = array_keys($matchingNorms);
                $normSql = "REPLACE(REPLACE(UPPER(TRIM(COALESCE(aircraft_registration, ''))), '-', ''), ' ', '')";

                if ($acStatus === 'NON_ROTATION') {
                    if ($allNormList !== []) {
                        $allPh = implode(', ', array_fill(0, count($allNormList), '?'));
                        $query->whereRaw("{$normSql} NOT IN ({$allPh})", $allNormList);
                    }
                } else {
                    $query->where(function (Builder $q) use ($normSql, $matchNormList, $allNormList, $acStatus): void {
                        if ($matchNormList !== []) {
                            $matchPh = implode(', ', array_fill(0, count($matchNormList), '?'));
                            $q->whereRaw("{$normSql} IN ({$matchPh})", $matchNormList);
                        }

                        $fallbackMethod = $matchNormList !== [] ? 'orWhere' : 'where';
                        $q->{$fallbackMethod}(function (Builder $fallbackQ) use ($normSql, $allNormList, $acStatus): void {
                            if ($allNormList !== []) {
                                $allPh = implode(', ', array_fill(0, count($allNormList), '?'));
                                $fallbackQ->whereRaw("{$normSql} NOT IN ({$allPh})", $allNormList);
                            }

                            if ($acStatus === 'MAINT' || $acStatus === 'MAINTENANCE') {
                                $fallbackQ->whereRaw("UPPER(TRIM(COALESCE(ac_status, ''))) LIKE ?", ['%MAINT%']);
                            } elseif ($acStatus === 'STBY' || $acStatus === 'STANDBY') {
                                $fallbackQ->whereRaw("UPPER(TRIM(COALESCE(ac_status, ''))) IN ('STBY', 'STANDBY')");
                            } else {
                                $fallbackQ->whereRaw("UPPER(TRIM(COALESCE(ac_status, ''))) = ?", [$acStatus]);
                            }
                        });
                    });
                }
            } elseif ($acStatus === 'MAINT') {
                $query->whereRaw("UPPER(TRIM(COALESCE(ac_status, ''))) LIKE ?", ['%MAINT%']);
            } else {
                $query->whereRaw("UPPER(TRIM(COALESCE(ac_status, ''))) = ?", [$acStatus]);
            }
        }

        $area = trim((string) ($filters['area'] ?? ''));
        if ($area !== '') {
            $query->whereRaw("UPPER(TRIM(COALESCE(area, ''))) = ?", [strtoupper($area)]);
        }

        $statusFinal = trim((string) ($filters['statusFinal'] ?? ''));
        if ($statusFinal !== '') {
            $query->whereRaw("UPPER(TRIM(COALESCE(status_final, ''))) = ?", [strtoupper($statusFinal)]);
        }

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $query->where(function (Builder $q) use ($search): void {
                $q->where('aircraft_registration', 'like', '%'.$search.'%')
                    ->orWhere('nsrdi_number', 'like', '%'.$search.'%')
                    ->orWhere('description', 'like', '%'.$search.'%')
                    ->orWhere('operator', 'like', '%'.$search.'%')
                    ->orWhere('mddr', 'like', '%'.$search.'%')
                    ->orWhere('part_number', 'like', '%'.$search.'%')
                    ->orWhere('ac_status', 'like', '%'.$search.'%')
                    ->orWhere('area', 'like', '%'.$search.'%')
                    ->orWhere('status_final', 'like', '%'.$search.'%');
            });
        }

        return $query;
    }

    /** @return array{number: string, date: ?string, remarks: ?string, source: string}|null */
    public function match(?string $mddr, ?string $defect): ?array
    {
        $bank = $this->bank();

        foreach ([$mddr, $defect] as $value) {
            foreach (self::extractCandidates($value) as $candidate) {
                $key = self::normalize($candidate);
                if ($key !== '' && isset($bank[$key])) {
                    return $bank[$key];
                }
            }
        }

        return null;
    }

    // ── reading the workbook ─────────────────────────────────────────────

    /**
     * @return array{rows: array<int, array<string, mixed>>, parts: array<string, array<string, mixed>>}
     */
    public function read(string $path): array
    {
        ini_set('memory_limit', '1G');
        $reader = IOFactory::createReaderForFile($path);
        $reader->setReadDataOnly(true);
        $book = $reader->load($path);

        $rows = [];
        $parts = [];

        foreach ($book->getWorksheetIterator() as $sheet) {
            $data = $this->readSheetRows($sheet);
            $located = $this->locateOverdueHeader($data);
            if ($located === null) {
                continue;
            }
            $ix = $located['indexMap'];
            $data = array_slice($data, $located['rowIndex'] + 1);

            $isPartsSheet = (isset($ix['doc_no']) || isset($ix['doc_number']) || isset($ix['defect']) || isset($ix['nsrdi']))
                && (isset($ix['part_number']) || isset($ix['part_no']) || isset($ix['pn']) || isset($ix['p_n']));

            if (! $isPartsSheet && (isset($ix['defect']) || isset($ix['mddr']) || isset($ix['nsrdi_number']) || isset($ix['nsrdi']) || isset($ix['no_nsrdi']))) {
                foreach ($data as $r) {
                    $get = fn (string ...$names) => $this->clean(collect($names)->map(fn ($n) => isset($ix[$n]) ? ($r[$ix[$n]] ?? null) : null)->first(fn ($v) => $v !== null && trim((string) $v) !== ''));
                    $defect = $get('defect', 'nsrdi_number', 'nsrdi', 'no_nsrdi', 'doc_no', 'doc_number');
                    if (! $defect) {
                        continue;
                    }
                    $reportCol = $ix['reported_date'] ?? $ix['report_date'] ?? null;
                    $dueCol = $ix['due_date'] ?? null;
                    $rows[] = [
                        'operator' => $get('provider', 'operator', 'aoc'),
                        'aircraft_registration' => $get('ac', 'a_c', 'ac_reg', 'a_c_reg', 'aircraft_registration', 'reg'),
                        'ac_status' => $get('status_ac', 'status_a_c', 'ac_status'),
                        'nsrdi_number' => strtoupper($defect),
                        'mddr' => ($m = $get('mddr')) ? strtoupper($m) : null,
                        'status_raw' => $get('status'),
                        'area' => $get('area'),
                        'report_date' => $reportCol !== null ? $this->date($r[$reportCol] ?? null) : null,
                        'due_date' => $dueCol !== null ? $this->date($r[$dueCol] ?? null) : null,
                        'month_due' => $get('month_due'),
                        'description' => $get('defect_description', 'description', 'finding_description'),
                    ];
                }
            } elseif ($isPartsSheet) {
                $docCol = $ix['doc_no'] ?? $ix['doc_number'] ?? $ix['defect'] ?? $ix['nsrdi'];
                $pnCol = $ix['part_number'] ?? $ix['part_no'] ?? $ix['pn'] ?? $ix['p_n'];
                $remarkCol = $ix['remark'] ?? $ix['remarks'] ?? $ix['keterangan'] ?? null;

                foreach ($data as $r) {
                    $doc = $this->clean($r[$docCol] ?? null);
                    if (! $doc) {
                        continue;
                    }
                    $doc = strtoupper($doc);
                    $parts[$doc] ??= ['part_number' => null, 'status_final' => null, 'remarks' => null, 'count' => 0];
                    $parts[$doc]['count']++;

                    $pnVal = $this->clean($r[$pnCol] ?? null);
                    $statusFinalVal = $this->clean($r[$ix['status_final'] ?? -1] ?? null)
                        ?? (isset($ix['status_per_pn']) ? $this->clean($r[$ix['status_per_pn']] ?? null) : null);
                    $remarkVal = $remarkCol !== null ? $this->clean($r[$remarkCol] ?? null) : null;

                    $parts[$doc]['part_number'] ??= $pnVal;
                    $parts[$doc]['status_final'] ??= $statusFinalVal;
                    $parts[$doc]['remarks'] ??= $remarkVal;
                }
            }
        }

        $book->disconnectWorksheets();
        unset($book, $reader);

        return ['rows' => $rows, 'parts' => $parts];
    }

    /**
     * Reads worksheet rows using Excel's cached formula values first to avoid full workbook recalculation.
     *
     * @return array<int, array<int, mixed>>
     */
    private function readSheetRows(Worksheet $sheet): array
    {
        $lastRow = $sheet->getHighestDataRow();
        $maxCol = min(40, Coordinate::columnIndexFromString($sheet->getHighestDataColumn()));
        if ($lastRow < 1 || $maxCol < 1) {
            return [];
        }

        $rows = [];
        for ($r = 1; $r <= $lastRow; $r++) {
            $row = [];
            for ($c = 1; $c <= $maxCol; $c++) {
                $coord = Coordinate::stringFromColumnIndex($c).$r;
                if (! $sheet->cellExists($coord)) {
                    $row[] = null;

                    continue;
                }

                $cell = $sheet->getCell($coord);
                if ($cell->isFormula()) {
                    $cached = $cell->getOldCalculatedValue();
                    $row[] = ($cached !== null && (! is_string($cached) || ! str_starts_with($cached, '#'))) ? $cached : null;
                } else {
                    $row[] = $cell->getValue();
                }
            }
            $rows[] = $row;
        }

        return $rows;
    }

    // ── analysis and apply ───────────────────────────────────────────────

    /**
     * What an import would do, without doing it.
     *
     * @return array<string, mixed>
     */
    public function analyze(string $path): array
    {
        return $this->run($path, false);
    }

    /**
     * Import the workbook: new documents are added, listed ones are refreshed, documents found closed in the data bank
     * are closed (on the bank's date).
     *
     * @return array<string, mixed>
     */
    public function apply(string $path): array
    {
        return $this->run($path, true);
    }

    /**
     * Close every open document that is closed in the data bank (also used on its own, e.g. after the Daily Report moved).
     *
     * @return array<int, array<string, mixed>> the documents it closed
     */
    public function closeFromBank(): array
    {
        $this->resetBankCache();

        $closed = [];
        self::scopeOpen(NsrdiOverdue::query())->orderBy('id')->chunkById(500, function ($rows) use (&$closed): void {
            foreach ($rows as $row) {
                $hit = $this->match($row->mddr, $row->nsrdi_number);
                if (! $hit) {
                    continue;
                }
                $updates = [
                    'status' => 'Closed',
                    'closed_at' => $hit['date'] ? Carbon::parse($hit['date'])->startOfDay() : ($row->closed_at ?: now()),
                    'closed_via' => $hit['source'],
                    'bank_ref' => $hit['number'],
                ];
                if (! empty($hit['remarks'])) {
                    $updates['remarks'] = $hit['remarks'];
                }
                $row->update($updates);
                $closed[] = ['doc' => $row->nsrdi_number, 'mddr' => $row->mddr, 'aircraft' => $row->aircraft_registration, 'bank_ref' => $hit['number'], 'date' => $hit['date'], 'source' => $hit['source']];
            }
        });

        if ($closed !== []) {
            app(DashboardSummarySyncService::class)->invalidateAll();
        }

        return $closed;
    }

    /**
     * Immediately cross-check and close matching NSRDI Overdue records when an NSRDI or CML doc is Closed.
     */
    public static function closeMatchingNumber(
        string $nsrdiNumber,
        string|DateTimeInterface|null $closeDate = null,
        ?string $remarks = null,
        string $closedVia = 'daily_report'
    ): int {
        return self::closeMatchingCandidates([$nsrdiNumber], $closeDate, $remarks, $closedVia);
    }

    /**
     * Match any of the candidate document numbers (e.g. calibrated number, raw number, MDDR, DEFECT) against open NSRDI Overdue rows.
     *
     * @param  array<int, string|null>  $numbers
     */
    public static function closeMatchingCandidates(
        array $numbers,
        string|DateTimeInterface|null $closeDate = null,
        ?string $remarks = null,
        string $closedVia = 'daily_report'
    ): int {
        $candidates = [];
        foreach ($numbers as $num) {
            foreach (self::extractCandidates($num) as $candidate) {
                $key = self::normalize($candidate);
                if ($key !== '' && ! isset($candidates[$key])) {
                    $candidates[$key] = $candidate;
                }
            }
        }

        if ($candidates === []) {
            return 0;
        }

        $keys = array_map('strval', array_keys($candidates));
        $placeholders = implode(', ', array_fill(0, count($keys), '?'));
        $sqlNorm = static fn (string $col): string => "REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(UPPER(TRIM(COALESCE({$col}, ''))), ' ', ''), '-', ''), '/', ''), '_', ''), '.', ''), ':', '')";
        $closedAt = self::resolveCloseDateTime($closeDate);

        $closedCount = 0;
        self::scopeOpen(NsrdiOverdue::query())
            ->where(function (Builder $q) use ($sqlNorm, $placeholders, $keys): void {
                $q->whereRaw($sqlNorm('nsrdi_number')." IN ({$placeholders})", $keys)
                    ->orWhereRaw($sqlNorm('mddr')." IN ({$placeholders})", $keys);
            })
            ->orderBy('id')
            ->chunkById(500, function ($rows) use ($candidates, $closedAt, $remarks, $closedVia, &$closedCount): void {
                foreach ($rows as $row) {
                    $matchedRef = $candidates[self::normalize($row->nsrdi_number)]
                        ?? $candidates[self::normalize($row->mddr)]
                        ?? null;

                    if ($matchedRef === null) {
                        continue;
                    }

                    $updates = [
                        'status' => 'Closed',
                        'closed_at' => $closedAt ?? ($row->closed_at ?: now()),
                        'closed_via' => $closedVia,
                        'bank_ref' => $matchedRef,
                    ];
                    if ($remarks !== null && trim($remarks) !== '') {
                        $updates['remarks'] = trim($remarks);
                    }
                    $row->update($updates);
                    $closedCount++;
                }
            });

        if ($closedCount > 0) {
            app(DashboardSummarySyncService::class)->invalidateAll();
        }

        return $closedCount;
    }

    /**
     * Rows closed by an earlier import carry the import time as closed_at and no reason. Where the data bank closed the
     * same number, record that (and the bank's own date).
     *
     * @return int rows tagged
     */
    public function tagClosedFromBank(): int
    {
        $n = 0;
        NsrdiOverdue::whereRaw('LOWER(status) = ?', ['closed'])->whereNull('closed_via')->orderBy('id')->each(function (NsrdiOverdue $row) use (&$n) {
            $hit = $this->match($row->mddr, $row->nsrdi_number);
            if (! $hit) {
                return;
            }
            $updates = [
                'closed_via' => $hit['source'],
                'bank_ref' => $hit['number'],
                'closed_at' => $hit['date'] ? Carbon::parse($hit['date'])->startOfDay() : $row->closed_at,
            ];
            if (! empty($hit['remarks']) && empty($row->remarks)) {
                $updates['remarks'] = $hit['remarks'];
            }
            $row->update($updates);
            $n++;
        });

        return $n;
    }

    private function run(string $path, bool $write): array
    {
        $read = $this->read($path);
        $today = now()->toDateString();

        $normalizedParts = [];
        foreach ($read['parts'] as $partKey => $partVal) {
            $normPartKey = self::normalize($partKey);
            if ($normPartKey !== '' && ! isset($normalizedParts[$normPartKey])) {
                $normalizedParts[$normPartKey] = $partVal;
            }
        }

        $seen = [];
        $seenNorm = [];
        $report = [
            'rows' => count($read['rows']), 'unique' => 0, 'duplicates' => 0,
            'created' => 0, 'updated' => 0, 'closed_by_bank' => [], 'closed_by_file' => 0, 'still_open' => 0,
            'past_due' => 0, 'due_30' => 0, 'by_operator' => [], 'by_month' => [], 'missing_from_file' => 0,
            'parts_found' => count($read['parts']), 'applied' => $write,
        ];

        $existingRows = NsrdiOverdue::query()->orderBy('id')->get();
        $existingByNormDoc = [];
        $existingByNormMddr = [];
        foreach ($existingRows as $existingRow) {
            $normDoc = self::normalize($existingRow->nsrdi_number);
            if ($normDoc !== '' && ! isset($existingByNormDoc[$normDoc])) {
                $existingByNormDoc[$normDoc] = $existingRow;
            }
            $normMddr = self::normalize($existingRow->mddr);
            if ($normMddr !== '' && ! isset($existingByNormMddr[$normMddr])) {
                $existingByNormMddr[$normMddr] = $existingRow;
            }
        }

        $apply = function () use ($read, $normalizedParts, $write, $today, &$seen, &$seenNorm, &$report, &$existingByNormDoc, &$existingByNormMddr) {
            foreach ($read['rows'] as $row) {
                $doc = $row['nsrdi_number'];
                $docNorm = self::normalize($doc);
                $mddrNorm = self::normalize($row['mddr']);

                if (isset($seen[$doc]) || ($docNorm !== '' && isset($seenNorm[$docNorm]))) {
                    $report['duplicates']++;

                    continue;
                }
                $seen[$doc] = true;
                if ($docNorm !== '') {
                    $seenNorm[$docNorm] = true;
                }
                $report['unique']++;

                $part = $read['parts'][$doc]
                    ?? ($row['mddr'] ? ($read['parts'][$row['mddr']] ?? null) : null)
                    ?? ($docNorm !== '' ? ($normalizedParts[$docNorm] ?? null) : null)
                    ?? ($mddrNorm !== '' ? ($normalizedParts[$mddrNorm] ?? null) : null);

                $record = $docNorm !== '' ? ($existingByNormDoc[$docNorm] ?? null) : null;
                if (! $record && $mddrNorm !== '') {
                    $mddrCandidate = $existingByNormMddr[$mddrNorm] ?? null;
                    if ($mddrCandidate) {
                        $candidateDocNorm = self::normalize($mddrCandidate->nsrdi_number);
                        if ($candidateDocNorm === '' || $docNorm === '' || $candidateDocNorm === $docNorm) {
                            $record = $mddrCandidate;
                        }
                    }
                }
                $hit = $this->match($row['mddr'], $doc);
                $fileClosed = $row['status_raw'] && str_contains(strtoupper($row['status_raw']), 'CLOSE');
                $alreadyClosed = $record && strtolower((string) $record->status) === 'closed';

                $attrs = array_filter([
                    'operator' => $row['operator'], 'aircraft_registration' => $row['aircraft_registration'], 'ac_status' => $row['ac_status'],
                    'mddr' => $row['mddr'], 'area' => $row['area'], 'report_date' => $row['report_date'], 'due_date' => $row['due_date'],
                    'month_due' => $row['month_due'], 'description' => $row['description'],
                    'part_number' => $part['part_number'] ?? null, 'status_final' => $part['status_final'] ?? null, 'remarks' => $part['remarks'] ?? null,
                ], fn ($v) => $v !== null && $v !== '');
                $attrs['last_seen_at'] = $today;

                $closedNow = false;
                if (! $alreadyClosed && $hit) {
                    $attrs += ['status' => 'Closed', 'closed_at' => $hit['date'] ? Carbon::parse($hit['date'])->startOfDay() : now(), 'closed_via' => $hit['source'], 'bank_ref' => $hit['number']];
                    if (! empty($hit['remarks'])) {
                        $attrs['remarks'] = $hit['remarks'];
                    }
                    $report['closed_by_bank'][] = ['doc' => $doc, 'mddr' => $row['mddr'], 'aircraft' => $row['aircraft_registration'], 'bank_ref' => $hit['number'], 'date' => $hit['date'], 'source' => $hit['source']];
                    $closedNow = true;
                } elseif (! $alreadyClosed && $fileClosed) {
                    $attrs += ['status' => 'Closed', 'closed_at' => now(), 'closed_via' => 'file'];
                    $report['closed_by_file']++;
                    $closedNow = true;
                } elseif (! $record) {
                    $attrs['status'] = 'Open';
                }

                if ($record) {
                    $report['updated']++;
                    if ($write) {
                        $record->update($attrs);
                    }
                } else {
                    $report['created']++;
                    if ($write) {
                        $created = NsrdiOverdue::create(['nsrdi_number' => $doc] + $attrs);
                        if ($docNorm !== '') {
                            $existingByNormDoc[$docNorm] = $created;
                        }
                        if ($mddrNorm !== '') {
                            $existingByNormMddr[$mddrNorm] = $created;
                        }
                    }
                }

                if (! $closedNow && ! $alreadyClosed) {
                    $report['still_open']++;
                    $due = $row['due_date'] ?? $record?->due_date?->toDateString();
                    if ($due && $due < $today) {
                        $report['past_due']++;
                    } elseif ($due && $due <= now()->addDays(30)->toDateString()) {
                        $report['due_30']++;
                    }
                    $op = $row['operator'] ?: '—';
                    $report['by_operator'][$op] = ($report['by_operator'][$op] ?? 0) + 1;
                    $mo = $row['month_due'] ?: '—';
                    $report['by_month'][$mo] = ($report['by_month'][$mo] ?? 0) + 1;
                }
            }
        };

        $write ? DB::transaction($apply) : $apply();

        // open documents that this file no longer lists: probably closed by the planner; reported, never changed
        $report['missing_from_file'] = $existingRows->filter(function ($r) use ($seen, $seenNorm) {
            if (strtolower((string) ($r->status ?? 'open')) === 'closed') {
                return false;
            }
            $rawDoc = strtoupper(trim((string) $r->nsrdi_number));
            $normDoc = self::normalize($r->nsrdi_number);

            return ! isset($seen[$rawDoc]) && ($normDoc === '' || ! isset($seenNorm[$normDoc]));
        })->count();
        arsort($report['by_operator']);
        ksort($report['by_month']);

        return $report;
    }

    // ── small helpers ────────────────────────────────────────────────────

    /**
     * Locate the header row within the top 15 rows of a worksheet (tolerates banner/title rows above headers).
     *
     * @param  array<int, array<int, mixed>>  $rows
     * @return array{rowIndex: int, indexMap: array<string, int>}|null
     */
    private function locateOverdueHeader(array $rows): ?array
    {
        $limit = min(15, count($rows));
        for ($r = 0; $r < $limit; $r++) {
            $rawRow = $rows[$r] ?? [];
            $ix = [];
            foreach ($rawRow as $colIdx => $cellVal) {
                $slug = $this->slug((string) $cellVal);
                if ($slug !== '' && ! isset($ix[$slug])) {
                    $ix[$slug] = (int) $colIdx;
                }
            }

            if ($ix === []) {
                continue;
            }

            $hasPartsShape = (isset($ix['doc_no']) || isset($ix['doc_number']) || isset($ix['defect']) || isset($ix['nsrdi']))
                && (isset($ix['part_number']) || isset($ix['part_no']) || isset($ix['pn']) || isset($ix['p_n']));
            $hasDefectShape = isset($ix['defect']) || isset($ix['mddr']) || isset($ix['nsrdi_number']) || isset($ix['nsrdi']) || isset($ix['no_nsrdi']);

            if ($hasPartsShape || $hasDefectShape) {
                return ['rowIndex' => $r, 'indexMap' => $ix];
            }
        }

        return null;
    }

    private static function resolveCloseDateTime(string|DateTimeInterface|null $closeDate): ?Carbon
    {
        if ($closeDate === null || $closeDate === '') {
            return null;
        }

        if ($closeDate instanceof DateTimeInterface) {
            return Carbon::instance($closeDate)->startOfDay();
        }

        $parsed = self::parseFlexibleDate($closeDate);

        return $parsed !== null ? Carbon::parse($parsed)->startOfDay() : null;
    }

    private static function parseFlexibleDate(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if ($value instanceof DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        try {
            if (is_numeric($value)) {
                return Date::excelToDateTimeObject((float) $value)->format('Y-m-d');
            }

            $str = trim((string) $value);
            if ($str === '' || $str === '-') {
                return null;
            }

            if (preg_match('/^(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{4})(?:\s+.*)?$/', $str, $m)) {
                return Carbon::createFromFormat('j/n/Y', ((int) $m[1]).'/'.((int) $m[2]).'/'.$m[3])->format('Y-m-d');
            }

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
                $str
            );

            return Carbon::parse($translated)->format('Y-m-d');
        } catch (\Throwable) {
            return null;
        }
    }

    private function slug(string $value): string
    {
        return trim(preg_replace('/[^a-z0-9]+/', '_', strtolower($value)), '_');
    }

    private function clean(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $s = trim(preg_replace('/\s+/', ' ', (string) $value));

        return $s === '' ? null : $s;
    }

    private function date(mixed $value): ?string
    {
        return self::parseFlexibleDate($value);
    }
}

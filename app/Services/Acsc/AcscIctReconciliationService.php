<?php

namespace App\Services\Acsc;

use App\Models\AcscDefect;
use App\Models\AcscInspection;
use App\Models\IctFinding;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

/**
 * Reconciles ACSC cabin findings against CBM's IctFinding records using exact + Dice bigram similarity,
 * imports Apps Script FINDING_MONITOR Excel files directly into CBM ict_findings,
 * and batch-closes matched ACSC defects when closed in ICT.
 */
class AcscIctReconciliationService
{
    public const SIMILAR_MIN = 0.60;

    public function __construct(
        protected AcscFindingAnalyticsService $findingAnalytics,
        protected AcscInspectionService $inspectionService
    ) {}

    public static function normalizeText(?string $value): string
    {
        return trim((string) preg_replace('/[^A-Z0-9]+/', ' ', strtoupper((string) ($value ?? ''))));
    }

    public static function normalizeAcKey(?string $value): string
    {
        return str_replace(' ', '', self::normalizeText($value));
    }

    public static function diceSimilarity(string $a, string $b): float
    {
        if ($a === '' || $b === '') {
            return 0.0;
        }
        if ($a === $b) {
            return 1.0;
        }
        $lenA = strlen($a);
        $lenB = strlen($b);
        if ($lenA < 2 || $lenB < 2) {
            return 0.0;
        }

        $bigrams = [];
        for ($i = 0; $i < $lenA - 1; $i++) {
            $g = substr($a, $i, 2);
            $bigrams[$g] = ($bigrams[$g] ?? 0) + 1;
        }

        $hits = 0;
        for ($i = 0; $i < $lenB - 1; $i++) {
            $h = substr($b, $i, 2);
            if (($bigrams[$h] ?? 0) > 0) {
                $bigrams[$h]--;
                $hits++;
            }
        }

        return (2 * $hits) / (($lenA - 1) + ($lenB - 1));
    }

    /**
     * Cross-check ACSC defect findings against CBM IctFinding records.
     *
     * @param  array<int, string>|null  $allowedStations
     * @return array<string, mixed>
     */
    public function reconcile(?string $dateFrom = null, ?string $dateTo = null, ?array $allowedStations = null): array
    {
        /** @var array<string, string> $surveyorMap */
        $surveyorMap = array_change_key_case((array) config('acsc.ict_surveyor_map', []), CASE_UPPER);

        $ictRecords = IctFinding::query()
            ->whereNotNull('aircraft_registration')
            ->whereNotNull('defect_description')
            ->get([
                'id', 'no_finding', 'aircraft_registration', 'defect_description',
                'inspector_name', 'status', 'station', 'perform_date', 'date', 'updated_at',
            ]);

        if ($ictRecords->isEmpty()) {
            return ['empty' => true];
        }

        $stored = [];
        $byAc = [];
        $ictMinDate = '';
        $ictMaxDate = '';
        $lastUpdated = '';

        foreach ($ictRecords as $idx => $rec) {
            $date = $rec->perform_date
                ? $rec->perform_date->toDateString()
                : ($rec->date ? substr((string) $rec->date, 0, 10) : '');
            $upd = $rec->updated_at ? $rec->updated_at->toIso8601String() : '';

            if ($date !== '') {
                if ($ictMinDate === '' || $date < $ictMinDate) {
                    $ictMinDate = $date;
                }
                if ($ictMaxDate === '' || $date > $ictMaxDate) {
                    $ictMaxDate = $date;
                }
            }
            if ($upd > $lastUpdated) {
                $lastUpdated = $upd;
            }

            $rawInspector = strtoupper(trim((string) ($rec->inspector_name ?? '')));
            $mappedInspector = $surveyorMap[$rawInspector] ?? trim((string) ($rec->inspector_name ?? ''));
            $isAcscSurveyor = isset($surveyorMap[$rawInspector]);

            $normDesc = self::normalizeText($rec->defect_description);
            $acKey = self::normalizeAcKey($rec->aircraft_registration);

            $stored[$idx] = [
                'id' => $rec->id,
                'finding_no' => (string) ($rec->no_finding ?? ''),
                'reg' => (string) $rec->aircraft_registration,
                'desc' => (string) $rec->defect_description,
                'norm_desc' => $normDesc,
                'inspector' => $mappedInspector,
                'is_acsc_surveyor' => $isAcscSurveyor,
                'status' => strtoupper(trim((string) ($rec->status ?? 'OPEN'))) === 'CLOSED' ? 'CLOSED' : 'OPEN',
                'station' => (string) ($rec->station ?? ''),
                'date' => $date,
            ];

            if ($acKey !== '') {
                $byAc[$acKey][] = $idx;
            }
        }

        $findings = $this->findingAnalytics->getFindings($allowedStations);
        $used = [];
        $matchResults = array_fill(0, count($findings), null);

        // Pass 1: Exact normalized description match per aircraft
        foreach ($findings as $fi => $f) {
            $norm = self::normalizeText((string) $f['description']);
            $acKey = self::normalizeAcKey((string) $f['ac_reg']);
            $candidates = $byAc[$acKey] ?? [];
            $bestIdx = -1;
            $bestDiff = PHP_INT_MAX;

            foreach ($candidates as $ci) {
                if (isset($used[$ci]) || $stored[$ci]['norm_desc'] !== $norm) {
                    continue;
                }
                $diff = abs($this->dayDiff((string) $f['date'], $stored[$ci]['date']));
                if ($bestIdx < 0 || $diff < $bestDiff) {
                    $bestIdx = $ci;
                    $bestDiff = $diff;
                }
            }

            if ($bestIdx >= 0) {
                $used[$bestIdx] = true;
                $matchResults[$fi] = [
                    'status' => 'done',
                    'score' => 100,
                    'ict' => $stored[$bestIdx],
                    'day_diff' => $this->dayDiff((string) $f['date'], $stored[$bestIdx]['date']),
                ];
            }
        }

        // Pass 2: Dice bigram similarity >= 0.60
        foreach ($findings as $fi => $f) {
            if ($matchResults[$fi] !== null) {
                continue;
            }

            $norm = self::normalizeText((string) $f['description']);
            $acKey = self::normalizeAcKey((string) $f['ac_reg']);
            $candidates = $byAc[$acKey] ?? [];
            $bestIdx = -1;
            $bestScore = 0.0;

            foreach ($candidates as $ci) {
                if (isset($used[$ci])) {
                    continue;
                }
                $score = self::diceSimilarity($norm, $stored[$ci]['norm_desc']);
                if ($score > $bestScore) {
                    $bestScore = $score;
                    $bestIdx = $ci;
                }
            }

            if ($bestIdx >= 0 && $bestScore >= self::SIMILAR_MIN) {
                $used[$bestIdx] = true;
                $matchResults[$fi] = [
                    'status' => 'similar',
                    'score' => (int) round($bestScore * 100),
                    'ict' => $stored[$bestIdx],
                    'day_diff' => $this->dayDiff((string) $f['date'], $stored[$bestIdx]['date']),
                ];
            } elseif ($ictMinDate !== '' && ($f['date'] < $ictMinDate || $f['date'] > $ictMaxDate)) {
                $matchResults[$fi] = ['status' => 'out', 'score' => null, 'ict' => null, 'day_diff' => 0];
            } else {
                $matchResults[$fi] = ['status' => 'missing', 'score' => null, 'ict' => null, 'day_diff' => 0];
            }
        }

        $df = trim((string) ($dateFrom ?? ''));
        $dt = trim((string) ($dateTo ?? ''));

        $counts = ['total' => 0, 'done' => 0, 'similar' => 0, 'missing' => 0, 'out' => 0, 'ict_open' => 0, 'ict_closed' => 0];
        $items = [];

        foreach ($findings as $fi => $f) {
            if (($df !== '' && $f['date'] < $df) || ($dt !== '' && $f['date'] > $dt)) {
                continue;
            }
            $res = $matchResults[$fi];
            $counts['total']++;
            $counts[$res['status']]++;
            if ($res['ict'] !== null) {
                if ($res['ict']['status'] === 'CLOSED') {
                    $counts['ict_closed']++;
                } else {
                    $counts['ict_open']++;
                }
            }

            $items[] = [
                'defect_id' => $f['defect_id'],
                'inspection_id' => $f['inspection_id'],
                'acsc_status' => $f['status'],
                'reg' => $f['ac_reg'],
                'date' => $f['date'],
                'desc' => $f['description'],
                'surveyor' => $f['surveyor'],
                'area' => $f['area'],
                'status' => $res['status'],
                'score' => $res['score'],
                'ict' => $res['ict'],
                'day_diff' => $res['day_diff'],
            ];
        }

        $onlyIct = [];
        foreach ($stored as $idx => $rec) {
            if (isset($used[$idx]) || ! $rec['is_acsc_surveyor']) {
                continue;
            }
            if (($df !== '' && $rec['date'] < $df) || ($dt !== '' && $rec['date'] > $dt)) {
                continue;
            }
            $onlyIct[] = $rec;
        }
        usort($onlyIct, static function (array $a, array $b): int {
            return strcmp($b['date'], $a['date']) ?: strcmp($a['reg'], $b['reg']);
        });

        return [
            'empty' => false,
            'ict_info' => [
                'rows' => count($stored),
                'from' => $ictMinDate,
                'to' => $ictMaxDate,
                'last_updated' => $lastUpdated,
            ],
            'counts' => $counts,
            'items' => $items,
            'only_ict' => $onlyIct,
        ];
    }

    /**
     * Import an Apps Script FINDING_MONITOR Excel file into CBM's ict_findings table (8 ACSC surveyors).
     *
     * @return array{added: int, updated: int, unchanged: int, total_rows: int}
     */
    public function importIctMonitorExcel(string $filePath): array
    {
        if (! is_file($filePath)) {
            throw new InvalidArgumentException("File tidak ditemukan: {$filePath}");
        }

        $spreadsheet = IOFactory::load($filePath);
        $sheet = $spreadsheet->getSheet(0);
        $highestRow = $sheet->getHighestDataRow();
        $highestCol = Coordinate::columnIndexFromString($sheet->getHighestDataColumn());
        $highestColLetter = Coordinate::stringFromColumnIndex($highestCol);
        $rows = $sheet->rangeToArray("A1:{$highestColLetter}{$highestRow}", null, true, false, false);

        $headerIdx = -1;
        $cols = [];
        $maxScan = min(count($rows), 30);

        for ($i = 0; $i < $maxScan; $i++) {
            $norm = array_map(static fn ($c): string => strtoupper(trim((string) ($c ?? ''))), $rows[$i]);
            $acCol = array_search('AC', $norm, true);
            $nameCol = array_search('NAME', $norm, true);
            if ($acCol !== false && $nameCol !== false) {
                $headerIdx = $i;
                $cols = [
                    'ac' => $acCol,
                    'name' => $nameCol,
                    'date' => array_search('PERFORM DATE', $norm, true),
                    'desc' => array_search('FINDING DESCRIPTION', $norm, true),
                    'status' => array_search('FINDING STATUS', $norm, true),
                    'station' => array_search('STATION', $norm, true),
                    'finding_no' => array_search('FINDING NO', $norm, true),
                    'scope' => array_search('SCOPE', $norm, true),
                ];
                break;
            }
        }

        if ($headerIdx < 0 || $cols['desc'] === false) {
            throw new InvalidArgumentException('Format file tidak dikenali: kolom AC / NAME / FINDING DESCRIPTION tidak ditemukan.');
        }

        /** @var array<string, string> $surveyorMap */
        $surveyorMap = array_change_key_case((array) config('acsc.ict_surveyor_map', []), CASE_UPPER);

        $added = 0;
        $updated = 0;
        $unchanged = 0;
        $totalRows = 0;

        DB::transaction(function () use ($rows, $headerIdx, $cols, $surveyorMap, &$added, &$updated, &$unchanged, &$totalRows): void {
            for ($j = $headerIdx + 1; $j < count($rows); $j++) {
                $rw = $rows[$j];
                $ac = strtoupper(trim((string) ($rw[$cols['ac']] ?? '')));
                $name = trim((string) ($rw[$cols['name']] ?? ''));
                if ($ac === '' && $name === '') {
                    continue;
                }
                $totalRows++;

                if (! isset($surveyorMap[strtoupper($name)])) {
                    continue;
                }

                $desc = trim((string) ($rw[$cols['desc']] ?? ''));
                if ($ac === '' || $desc === '') {
                    continue;
                }

                $date = $cols['date'] !== false ? $this->parseExcelDate($rw[$cols['date']] ?? null) : null;
                $rawStatus = $cols['status'] !== false ? strtoupper(trim((string) ($rw[$cols['status']] ?? ''))) : 'OPEN';
                $status = str_contains($rawStatus, 'CLOSE') ? 'Closed' : 'Open';
                $station = $cols['station'] !== false ? strtoupper(trim((string) ($rw[$cols['station']] ?? ''))) : null;
                $findingNo = $cols['finding_no'] !== false ? trim((string) ($rw[$cols['finding_no']] ?? '')) : '';
                $scope = $cols['scope'] !== false ? trim((string) ($rw[$cols['scope']] ?? '')) : null;

                $existing = $findingNo !== ''
                    ? IctFinding::query()->where('no_finding', $findingNo)->first()
                    : IctFinding::query()
                        ->where('aircraft_registration', $ac)
                        ->where('defect_description', $desc)
                        ->first();

                $attrs = [
                    'category' => 'PI',
                    'aircraft_registration' => $ac,
                    'inspector_name' => $name,
                    'date' => $date,
                    'perform_date' => $date,
                    'defect_description' => $desc,
                    'status' => $status,
                    'station' => $station !== '' ? $station : null,
                    'no_finding' => $findingNo !== '' ? $findingNo : null,
                    'scope' => $scope !== '' ? $scope : null,
                ];

                if ($existing === null) {
                    IctFinding::create($attrs);
                    $added++;
                } else {
                    $dirty = $existing->status !== $status
                        || (string) $existing->station !== (string) $attrs['station']
                        || (string) $existing->scope !== (string) $attrs['scope']
                        || (string) $existing->inspector_name !== $name;

                    if ($dirty) {
                        $existing->fill([
                            'status' => $status,
                            'station' => $attrs['station'],
                            'scope' => $attrs['scope'],
                            'inspector_name' => $name,
                        ]);
                        if ($date !== null) {
                            $existing->perform_date = $date;
                        }
                        $existing->save();
                        $updated++;
                    } else {
                        $unchanged++;
                    }
                }
            }
        });

        return [
            'added' => $added,
            'updated' => $updated,
            'unchanged' => $unchanged,
            'total_rows' => $totalRows,
        ];
    }

    /**
     * Batch-close ACSC defects whose matched ICT finding is CLOSED, then re-score affected inspections.
     *
     * @param  array<int, string>|null  $allowedStations
     * @return array{closed_count: int, inspections_updated: int}
     */
    public function batchCloseMatchedDefects(?array $allowedStations = null): array
    {
        $rec = $this->reconcile(null, null, $allowedStations);
        if (! empty($rec['empty'])) {
            return ['closed_count' => 0, 'inspections_updated' => 0];
        }

        $closedCount = 0;
        $affectedInspectionIds = [];

        DB::transaction(function () use ($rec, &$closedCount, &$affectedInspectionIds): void {
            foreach ($rec['items'] as $item) {
                $ict = $item['ict'];
                if ($ict === null || $ict['status'] !== 'CLOSED') {
                    continue;
                }
                if ($item['acsc_status'] === AcscDefect::STATUS_CLOSED) {
                    continue;
                }

                $defect = AcscDefect::find($item['defect_id']);
                if ($defect === null) {
                    continue;
                }

                $defect->status = AcscDefect::STATUS_CLOSED;
                $defect->closed_at = $ict['date'] !== '' ? Carbon::parse($ict['date']) : now();
                $defect->save();

                $closedCount++;
                $affectedInspectionIds[$defect->inspection_id] = true;
            }
        });

        $inspectionsUpdated = 0;
        foreach (array_keys($affectedInspectionIds) as $inspId) {
            $insp = AcscInspection::with(['items', 'defects'])->find($inspId);
            if ($insp !== null) {
                $this->inspectionService->refreshDefectStatuses($insp, null, true);
                $inspectionsUpdated++;
            }
        }

        return [
            'closed_count' => $closedCount,
            'inspections_updated' => $inspectionsUpdated,
        ];
    }

    private function dayDiff(string $a, string $b): int
    {
        if ($a === '' || $b === '') {
            return 0;
        }
        $ta = strtotime($a);
        $tb = strtotime($b);
        if ($ta === false || $tb === false) {
            return 0;
        }

        return (int) round(($tb - $ta) / 86400);
    }

    private function parseExcelDate(mixed $value): ?string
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
        try {
            return Carbon::parse($str)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }
}

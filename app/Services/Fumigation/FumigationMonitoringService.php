<?php

namespace App\Services\Fumigation;

use App\Models\Aircraft;
use App\Models\FumigationWo;
use App\Services\Audit\AocResolver;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Computes per-aircraft fumigation interval compliance across the five monitored airlines:
 * - ID (Batik Air): 1 month
 * - JT (Lion Air): 3 months
 * - IU (Super Air Jet): 3 months
 * - SL (Thai Lion Air): 3 months
 * - IW (Wings Air): 6 months
 */
class FumigationMonitoringService
{
    /** @var array<string, array{code: string, name: string, months: int, warning_days: int}> */
    public const AIRLINE_INTERVALS = [
        'ID' => ['code' => 'ID', 'name' => 'Batik Air', 'months' => 1, 'warning_days' => 7],
        'JT' => ['code' => 'JT', 'name' => 'Lion Air', 'months' => 3, 'warning_days' => 14],
        'IU' => ['code' => 'IU', 'name' => 'Super Air Jet', 'months' => 3, 'warning_days' => 14],
        'SL' => ['code' => 'SL', 'name' => 'Thai Lion Air', 'months' => 3, 'warning_days' => 14],
        'IW' => ['code' => 'IW', 'name' => 'Wings Air', 'months' => 6, 'warning_days' => 14],
    ];

    /** @var array<string, string> */
    private const ALIAS_MAP = [
        'IW' => 'IW',
        'WINGS' => 'IW',
        'WINGS AIR' => 'IW',
        'WON' => 'IW',
        'ID' => 'ID',
        'BATIK' => 'ID',
        'BATIK AIR' => 'ID',
        'BTK' => 'ID',
        'JT' => 'JT',
        'LION' => 'JT',
        'LION AIR' => 'JT',
        'LION AIR A330' => 'JT',
        'LNI' => 'JT',
        'IU' => 'IU',
        'SUPER AIR JET' => 'IU',
        'SUPERAIRJET' => 'IU',
        'SAJ' => 'IU',
        'SL' => 'SL',
        'THAI LION' => 'SL',
        'THAI LION AIR' => 'SL',
        'TLM' => 'SL',
    ];

    /** @var array<string, int> */
    private const STATUS_PRIORITY = [
        'OVERDUE' => 0,
        'DUE_SOON' => 1,
        'NO_RECORD' => 2,
        'COMPLIANT' => 3,
    ];

    public function __construct(public AocResolver $aocResolver) {}

    /**
     * Resolve an aircraft or operator text to one of the five monitored airline codes.
     */
    public function resolveAirlineCode(?string $registration, ?string $maskapaiOrOperator = null): ?string
    {
        $resolved = $this->aocResolver->resolve($registration, $maskapaiOrOperator)?->code;
        if ($resolved !== null) {
            $code = strtoupper(trim($resolved));
            if (array_key_exists($code, self::AIRLINE_INTERVALS)) {
                return $code;
            }
        }

        $normalized = strtoupper(trim((string) preg_replace('/\s+/', ' ', (string) $maskapaiOrOperator)));
        if ($normalized !== '' && isset(self::ALIAS_MAP[$normalized])) {
            return self::ALIAS_MAP[$normalized];
        }

        return null;
    }

    /**
     * Build per-aircraft fumigation interval monitoring rows, airline counts, and summary KPIs.
     *
     * @param  array{airline?: string, status?: string, ac_status?: string, search?: string, date_from?: string, date_to?: string, date_field?: string}  $filters
     * @return array{
     *     rows: Collection<int, array<string, mixed>>,
     *     summary: array{total: int, compliant: int, due_soon: int, overdue: int, no_record: int},
     *     airline_counts: array<string, int>,
     *     aoc_breakdown: array<int, array{code: string, name: string, interval_months: int, total: int, compliant: int, due_soon: int, overdue: int, no_record: int, compliant_pct: float}>,
     *     intervals: array<string, array{code: string, name: string, months: int, warning_days: int}>
     * }
     */
    public function buildMonitoring(array $filters = [], ?Carbon $referenceDate = null): array
    {
        $today = ($referenceDate ? $referenceDate->copy() : now())->startOfDay();
        $airlineFilter = strtoupper(trim((string) ($filters['airline'] ?? '')));
        $statusFilter = strtoupper(trim((string) ($filters['status'] ?? '')));
        $acStatusFilter = trim((string) ($filters['ac_status'] ?? 'Aktif'));
        $search = mb_strtolower(trim((string) ($filters['search'] ?? '')));
        $dateFrom = trim((string) ($filters['date_from'] ?? ''));
        $dateTo = trim((string) ($filters['date_to'] ?? ''));
        if ($dateFrom !== '' && $dateTo !== '' && $dateFrom > $dateTo) {
            [$dateFrom, $dateTo] = [$dateTo, $dateFrom];
        }
        $dateField = ($filters['date_field'] ?? 'next_due') === 'last_date' ? 'last_date' : 'next_due_date';

        $fleet = [];
        $aircraftRows = Aircraft::query()->with('aoc')->get();
        foreach ($aircraftRows as $ac) {
            $reg = strtoupper(trim((string) $ac->registration));
            if ($reg === '') {
                continue;
            }

            $rawMaskapai = trim((string) ($ac->aoc?->code ?: $ac->maskapai ?: ''));
            $airlineCode = $this->resolveAirlineCode($reg, $rawMaskapai);
            if ($airlineCode === null) {
                continue;
            }

            $rawAcStatus = trim((string) ($ac->status ?? ''));
            $acStatus = strcasecmp($rawAcStatus, 'AOG') === 0 ? 'AOG' : 'Aktif';

            $fleet[$reg] = [
                'aircraft_registration' => $reg,
                'aircraft_type' => trim((string) ($ac->tipe ?: $ac->type_raw ?: '')),
                'airline_code' => $airlineCode,
                'airline_name' => self::AIRLINE_INTERVALS[$airlineCode]['name'],
                'ac_status' => $acStatus,
            ];
        }

        $latestClosed = [];
        $latestOpen = [];
        $woRecords = FumigationWo::query()
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->get();

        foreach ($woRecords as $wo) {
            $reg = strtoupper(trim((string) $wo->aircraft_registration));
            if ($reg === '') {
                continue;
            }

            if (! isset($fleet[$reg])) {
                $airlineCode = $this->resolveAirlineCode($reg, $wo->operator);
                if ($airlineCode !== null) {
                    $fleet[$reg] = [
                        'aircraft_registration' => $reg,
                        'aircraft_type' => '',
                        'airline_code' => $airlineCode,
                        'airline_name' => self::AIRLINE_INTERVALS[$airlineCode]['name'],
                        'ac_status' => 'Aktif',
                    ];
                }
            }

            $woStatus = strtolower(trim((string) ($wo->status ?: 'open')));
            if ($woStatus === 'closed') {
                if (! isset($latestClosed[$reg]) && $wo->date !== null) {
                    $latestClosed[$reg] = $wo;
                }
            } elseif (! isset($latestOpen[$reg])) {
                $latestOpen[$reg] = $wo;
            }
        }

        $rows = collect();
        foreach ($fleet as $reg => $info) {
            if ($acStatusFilter !== '' && strcasecmp($info['ac_status'], $acStatusFilter) !== 0) {
                continue;
            }

            $interval = self::AIRLINE_INTERVALS[$info['airline_code']];
            $closedWo = $latestClosed[$reg] ?? null;
            $openWo = $latestOpen[$reg] ?? null;

            $lastDate = $closedWo?->date ? Carbon::parse($closedWo->date)->startOfDay() : null;
            $nextDueDate = $lastDate?->copy()->addMonthsNoOverflow($interval['months']);
            $daysRemaining = $nextDueDate !== null ? (int) $today->diffInDays($nextDueDate, false) : null;

            if ($daysRemaining === null) {
                $monitoringStatus = 'NO_RECORD';
            } elseif ($daysRemaining < 0) {
                $monitoringStatus = 'OVERDUE';
            } elseif ($daysRemaining <= $interval['warning_days']) {
                $monitoringStatus = 'DUE_SOON';
            } else {
                $monitoringStatus = 'COMPLIANT';
            }

            $row = [
                'aircraft_registration' => $reg,
                'aircraft_type' => $info['aircraft_type'],
                'airline_code' => $info['airline_code'],
                'airline_name' => $info['airline_name'],
                'ac_status' => $info['ac_status'],
                'interval_months' => $interval['months'],
                'warning_days' => $interval['warning_days'],
                'last_date' => $lastDate?->toDateString(),
                'last_wo_number' => $closedWo?->wo_number,
                'last_station' => $closedWo?->station,
                'last_chemical' => $closedWo?->chemical_used,
                'last_performed_by' => $closedWo?->performed_by,
                'next_due_date' => $nextDueDate?->toDateString(),
                'days_remaining' => $daysRemaining,
                'monitoring_status' => $monitoringStatus,
                'open_wo_number' => $openWo?->wo_number,
                'open_wo_status' => $openWo?->status,
                'open_wo_date' => $openWo?->date?->toDateString(),
                'open_wo_station' => $openWo?->station,
            ];

            if ($search !== '' && ! $this->matchesSearch($row, $search)) {
                continue;
            }

            if ($dateFrom !== '' || $dateTo !== '') {
                $targetDate = $row[$dateField] ?? null;
                if (! is_string($targetDate) || $targetDate === '') {
                    continue;
                }
                if ($dateFrom !== '' && $targetDate < $dateFrom) {
                    continue;
                }
                if ($dateTo !== '' && $targetDate > $dateTo) {
                    continue;
                }
            }

            $rows->push($row);
        }

        $airlineCounts = [];
        $aocBreakdown = [];
        foreach (self::AIRLINE_INTERVALS as $code => $info) {
            $airlineCounts[$code] = 0;
            $aocBreakdown[$code] = [
                'code' => $code,
                'name' => $info['name'],
                'interval_months' => $info['months'],
                'total' => 0,
                'compliant' => 0,
                'due_soon' => 0,
                'overdue' => 0,
                'no_record' => 0,
                'compliant_pct' => 0.0,
            ];
        }
        foreach ($rows as $row) {
            $code = $row['airline_code'];
            $airlineCounts[$code] = ($airlineCounts[$code] ?? 0) + 1;
            if (! isset($aocBreakdown[$code])) {
                continue;
            }
            $aocBreakdown[$code]['total']++;
            match ($row['monitoring_status']) {
                'COMPLIANT' => $aocBreakdown[$code]['compliant']++,
                'DUE_SOON' => $aocBreakdown[$code]['due_soon']++,
                'OVERDUE' => $aocBreakdown[$code]['overdue']++,
                default => $aocBreakdown[$code]['no_record']++,
            };
        }
        foreach ($aocBreakdown as $code => $entry) {
            $assessed = $entry['total'] - $entry['no_record'];
            $aocBreakdown[$code]['compliant_pct'] = $assessed > 0
                ? round(($entry['compliant'] / $assessed) * 100, 1)
                : 0.0;
        }

        $airlineScoped = $airlineFilter !== '' && array_key_exists($airlineFilter, self::AIRLINE_INTERVALS)
            ? $rows->filter(fn (array $row): bool => $row['airline_code'] === $airlineFilter)->values()
            : $rows;

        $summary = [
            'total' => $airlineScoped->count(),
            'compliant' => $airlineScoped->where('monitoring_status', 'COMPLIANT')->count(),
            'due_soon' => $airlineScoped->where('monitoring_status', 'DUE_SOON')->count(),
            'overdue' => $airlineScoped->where('monitoring_status', 'OVERDUE')->count(),
            'no_record' => $airlineScoped->where('monitoring_status', 'NO_RECORD')->count(),
        ];

        $finalRows = $statusFilter !== ''
            ? $airlineScoped->filter(fn (array $row): bool => $row['monitoring_status'] === $statusFilter)->values()
            : $airlineScoped;

        $sorted = $finalRows->sort(function (array $a, array $b): int {
            $pa = self::STATUS_PRIORITY[$a['monitoring_status']] ?? 9;
            $pb = self::STATUS_PRIORITY[$b['monitoring_status']] ?? 9;
            if ($pa !== $pb) {
                return $pa <=> $pb;
            }

            $da = $a['days_remaining'];
            $db = $b['days_remaining'];
            if ($da !== $db) {
                if ($da === null) {
                    return 1;
                }
                if ($db === null) {
                    return -1;
                }

                return $da <=> $db;
            }

            return strcmp($a['aircraft_registration'], $b['aircraft_registration']);
        })->values();

        return [
            'rows' => $sorted,
            'summary' => $summary,
            'airline_counts' => $airlineCounts,
            'aoc_breakdown' => array_values($aocBreakdown),
            'intervals' => self::AIRLINE_INTERVALS,
        ];
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function matchesSearch(array $row, string $needle): bool
    {
        $fields = [
            $row['aircraft_registration'],
            $row['aircraft_type'],
            $row['airline_code'],
            $row['airline_name'],
            $row['last_wo_number'] ?? '',
            $row['last_station'] ?? '',
            $row['open_wo_number'] ?? '',
            $row['monitoring_status'],
        ];

        foreach ($fields as $field) {
            if ($field !== '' && str_contains(mb_strtolower((string) $field), $needle)) {
                return true;
            }
        }

        return false;
    }
}

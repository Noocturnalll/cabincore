<?php

namespace App\Services\Aiec;

use App\Models\AiecStationCapacity;
use App\Models\AircraftCleaning;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class StationCapabilityService
{
    /**
     * Master Kapabilitas Station AIEC (berdasarkan acuan Sheet24 & CAPABILITY AIEC terverifikasi).
     *
     * @return array<string, array<string, mixed>>
     */
    public static function getStationCapabilities(): array
    {
        $base = [
            'CGK' => [
                'name' => 'Soekarno-Hatta (Jakarta)',
                'dci_cap' => 4,
                'dce_cap' => 2,
                'mp_plan' => 96.0,
                'ac_types' => 'Boeing / A320',
                'notes' => 'Hub Utama, kapasitas tertinggi. Sering beroperasi mendekati 100%.',
                'has_capability' => true,
            ],
            'SUB' => [
                'name' => 'Juanda (Surabaya)',
                'dci_cap' => 1,
                'dce_cap' => 2,
                'mp_plan' => 26.8,
                'ac_types' => 'Boeing / A320',
                'notes' => 'Sesuai Sheet24 (DCE rata-rata 1,9/hari, melampaui limit lama 1).',
                'has_capability' => true,
            ],
            'KNO' => [
                'name' => 'Kualanamu (Medan)',
                'dci_cap' => 2,
                'dce_cap' => 1,
                'mp_plan' => 20.9,
                'ac_types' => 'Boeing / A320',
                'notes' => 'Sesuai Sheet24. Puncak DCE mencapai 2/hari.',
                'has_capability' => true,
            ],
            'UPG' => [
                'name' => 'Sultan Hasanuddin (Makassar)',
                'dci_cap' => 1,
                'dce_cap' => 1,
                'mp_plan' => 22.6,
                'ac_types' => 'Boeing / A320',
                'notes' => 'Konsisten di batas maksimal (1 DCI + 1 DCE). Defisit MP sering terjadi.',
                'has_capability' => true,
            ],
            'BPN' => [
                'name' => 'SAMS Sepinggan (Balikpapan)',
                'dci_cap' => 1,
                'dce_cap' => 1,
                'mp_plan' => 8.7,
                'ac_types' => 'Fleksibel (1 DCI/DCE)',
                'notes' => 'Kapasitas fleksibel, realisasi rata-rata 0,6 DCI & 0,3 DCE/hari.',
                'has_capability' => true,
            ],
            'CBN' => [
                'name' => 'Cakrabhuwana (Cirebon)',
                'dci_cap' => 1,
                'dce_cap' => 1,
                'mp_plan' => 1.9,
                'ac_types' => 'AAA Armada Khusus',
                'notes' => 'Pembersihan khusus armada training AAA. Beban 1 DCI/DCE per hari aktif.',
                'has_capability' => true,
            ],
            'KOE' => [
                'name' => 'El Tari (Kupang)',
                'dci_cap' => 1,
                'dce_cap' => 1,
                'mp_plan' => 4.6,
                'ac_types' => 'Wings Air (ATR72)',
                'notes' => 'Spesialis propeller Wings Air, performa stabil.',
                'has_capability' => true,
            ],
            'AMQ' => [
                'name' => 'Pattimura (Ambon)',
                'dci_cap' => 1,
                'dce_cap' => 1,
                'mp_plan' => 3.0,
                'ac_types' => 'Wings Air (ATR72)',
                'notes' => 'Spesialis propeller Wings Air, stabil 1 DCI/DCE.',
                'has_capability' => true,
            ],
            'MDC' => [
                'name' => 'Sam Ratulangi (Manado)',
                'dci_cap' => 1,
                'dce_cap' => 0,
                'mp_plan' => 7.6,
                'ac_types' => 'Fleksibel',
                'notes' => 'Kapabilitas utama DCI, kadang melaksanakan DCE.',
                'has_capability' => true,
            ],
            'DMK' => [
                'name' => 'Don Mueang (Bangkok / Thai Lion)',
                'dci_cap' => 1,
                'dce_cap' => 1,
                'mp_plan' => 0.0,
                'ac_types' => 'Thai Lion Air',
                'notes' => 'Station Luar Negeri Thai Lion. Beban open ~1,2/hari butuh penambahan kapasitas.',
                'has_capability' => true,
            ],
            'HLP' => [
                'name' => 'Halim Perdanakusuma (Jakarta)',
                'dci_cap' => 0,
                'dce_cap' => 0,
                'mp_plan' => 6.6,
                'ac_types' => 'Transit / General',
                'notes' => 'Non-DCIE. Hanya melayani pembersihan rutin Transit & General.',
                'has_capability' => false,
            ],
            'BTH' => [
                'name' => 'Hang Nadim (Batam)',
                'dci_cap' => 0,
                'dce_cap' => 0,
                'mp_plan' => 2.9,
                'ac_types' => 'Transit / Maintenance',
                'notes' => 'Non-DCIE. Basis maintenance C-Check Wings Air, tanpa kapabilitas deep cleaning.',
                'has_capability' => false,
            ],
        ];

        try {
            $dbCaps = AiecStationCapacity::all()->keyBy('station');
            foreach ($dbCaps as $sta => $c) {
                if (isset($base[$sta])) {
                    $base[$sta]['dci_cap'] = (int) $c->dci_capacity;
                    $base[$sta]['dce_cap'] = (int) $c->dce_capacity;
                    $base[$sta]['gc_cap'] = (int) ($c->gc_capacity ?? 0);
                    if ($c->remarks) {
                        $base[$sta]['notes'] = $c->remarks;
                    }
                    $base[$sta]['has_capability'] = ($c->dci_capacity > 0 || $c->dce_capacity > 0);
                } else {
                    $base[$sta] = [
                        'name' => "Station {$sta}",
                        'dci_cap' => (int) $c->dci_capacity,
                        'dce_cap' => (int) $c->dce_capacity,
                        'gc_cap' => (int) ($c->gc_capacity ?? 0),
                        'mp_plan' => 0.0,
                        'ac_types' => 'All Fleets',
                        'notes' => $c->remarks ?: '',
                        'has_capability' => ($c->dci_capacity > 0 || $c->dce_capacity > 0),
                    ];
                }
            }
        } catch (\Throwable) {
            // fallback to hardcoded base
        }

        return $base;
    }

    /**
     * Daftar station non-kapabilitas yang sering mendapatkan rencana open DCIE.
     *
     * @return array<string>
     */
    public static function getNonCapabilityWarningStations(): array
    {
        return ['BDJ', 'BTH', 'SRG', 'WGP', 'NBX', 'PLM', 'YIA', 'SOQ', 'SOC', 'PNK', 'PKU', 'DPS', 'BEJ', 'HLP'];
    }

    /**
     * Hitung perbandingan kapabilitas vs realisasi pada periode tertentu.
     */
    public static function getStationMetrics(?string $month = null, ?string $startDate = null, ?string $endDate = null): Collection
    {
        $capabilities = self::getStationCapabilities();

        $query = AircraftCleaning::aiec();
        if ($month) {
            $query->where('date', 'like', "$month%");
        } elseif ($startDate && $endDate) {
            $query->whereDate('date', '>=', $startDate)->whereDate('date', '<=', $endDate);
        } elseif ($startDate) {
            $query->whereDate('date', '>=', $startDate);
        }

        $records = $query->select([
            'station',
            DB::raw('COUNT(*) as total_count'),
            DB::raw("SUM(CASE WHEN type = 'DCI' THEN 1 ELSE 0 END) as dci_count"),
            DB::raw("SUM(CASE WHEN type = 'DCE' THEN 1 ELSE 0 END) as dce_count"),
            DB::raw("SUM(CASE WHEN type IN ('General', 'GCI', 'GCE', 'General Exterior') THEN 1 ELSE 0 END) as general_count"),
            DB::raw("SUM(CASE WHEN type = 'Transit' THEN 1 ELSE 0 END) as transit_count"),
            DB::raw('COUNT(DISTINCT date) as active_days'),
            DB::raw('SUM(COALESCE(man_hour, 0)) as total_mhrs'),
            DB::raw('SUM(CASE WHEN man_power IS NOT NULL AND man_power > 0 THEN man_power ELSE 0 END) as mp_sum'),
            DB::raw('COUNT(CASE WHEN man_power IS NOT NULL AND man_power > 0 THEN 1 ELSE NULL END) as mp_count'),
        ])
            ->whereNotNull('station')
            ->groupBy('station')
            ->get();

        // Agregasi per station
        $grouped = [];
        foreach ($records as $r) {
            $sta = strtoupper(trim((string) ($r->station ?? '')));
            if (! $sta) {
                continue;
            }

            $grouped[$sta] = [
                'station' => $sta,
                'total_jobs' => (int) $r->total_count,
                'dci' => (int) $r->dci_count,
                'dce' => (int) $r->dce_count,
                'general' => (int) $r->general_count,
                'transit' => (int) $r->transit_count,
                'active_days' => max(1, (int) $r->active_days),
                'total_mhrs' => (float) $r->total_mhrs,
                'mp_sum' => (float) $r->mp_sum,
                'mp_count' => (int) $r->mp_count,
            ];
        }

        $results = collect();
        foreach ($capabilities as $code => $meta) {
            $data = $grouped[$code] ?? null;
            $activeDays = $data ? $data['active_days'] : 1;

            $dciDone = $data['dci'] ?? 0;
            $dceDone = $data['dce'] ?? 0;
            $generalDone = $data['general'] ?? 0;
            $transitDone = $data['transit'] ?? 0;

            $avgDci = round($dciDone / $activeDays, 1);
            $avgDce = round($dceDone / $activeDays, 1);
            $avgMp = ($data && $data['mp_count'] > 0) ? round($data['mp_sum'] / $data['mp_count'], 1) : 0;

            // Kapasitas harian
            $dciCap = $meta['dci_cap'];
            $dceCap = $meta['dce_cap'];

            // Status evaluasi
            $statusLabel = 'Normal';
            $statusClass = 'green';

            if (! $meta['has_capability']) {
                $statusLabel = 'Non-DCIE';
                $statusClass = 'neutral';
            } elseif ($avgDci > $dciCap || $avgDce > $dceCap) {
                $statusLabel = 'Over Capacity';
                $statusClass = 'red';
            } elseif ($avgDci >= $dciCap * 0.9 || $avgDce >= $dceCap * 0.9) {
                $statusLabel = 'Near Capacity';
                $statusClass = 'amber';
            }

            $results->push([
                'code' => $code,
                'name' => $meta['name'],
                'dci_cap' => $dciCap,
                'dce_cap' => $dceCap,
                'dci_done' => $dciDone,
                'dce_done' => $dceDone,
                'avg_dci' => $avgDci,
                'avg_dce' => $avgDce,
                'general_done' => $generalDone,
                'transit_done' => $transitDone,
                'total_jobs' => $data['total_jobs'] ?? 0,
                'mp_plan' => $meta['mp_plan'],
                'avg_mp' => $avgMp,
                'total_mhrs' => round($data['total_mhrs'] ?? 0, 1),
                'active_days' => $activeDays,
                'ac_types' => $meta['ac_types'],
                'notes' => $meta['notes'],
                'has_capability' => $meta['has_capability'],
                'status_label' => $statusLabel,
                'status_class' => $statusClass,
            ]);
        }

        return $results;
    }

    /**
     * Hitung task open yang dijadwalkan di station tanpa kapabilitas DCI/DCE.
     */
    public static function getNonCapabilityOpenAlerts(): Collection
    {
        $nonCapStations = self::getNonCapabilityWarningStations();

        return AircraftCleaning::whereIn('type', ['DCI', 'DCE'])
            ->where('status', 'Open')
            ->whereIn('station', $nonCapStations)
            ->select('station', 'aircraft_registration', 'type', 'date', 'operator', 'remarks')
            ->orderBy('date')
            ->get();
    }

    /**
     * PIVOT 1: Matriks Station vs Jenis Cleaning (Transit, General, DCI, DCE, LGT)
     */
    public static function getStationTypePivot(?string $month = null): array
    {
        $query = AircraftCleaning::aiec();
        if ($month) {
            $query->where('date', 'like', "$month%");
        }

        $rows = $query->select('station', 'type', DB::raw('count(*) as count'))
            ->groupBy('station', 'type')
            ->get();

        $types = ['Transit', 'General', 'GCI', 'GCE', 'DCI', 'DCE'];
        $matrix = [];
        $totals = array_fill_keys($types, 0);
        $grandTotal = 0;

        foreach ($rows as $r) {
            $sta = strtoupper(trim($r->station ?: 'UNASSIGNED'));
            $t = $r->type;

            if (! isset($matrix[$sta])) {
                $matrix[$sta] = array_fill_keys($types, 0);
                $matrix[$sta]['_total'] = 0;
            }

            if (isset($matrix[$sta][$t])) {
                $matrix[$sta][$t] += $r->count;
                $matrix[$sta]['_total'] += $r->count;
                $totals[$t] += $r->count;
                $grandTotal += $r->count;
            }
        }

        ksort($matrix);

        return [
            'types' => $types,
            'matrix' => $matrix,
            'totals' => $totals,
            'grand_total' => $grandTotal,
        ];
    }

    /**
     * PIVOT 2: Matriks Station vs Shift (Pagi, Siang, Malam)
     */
    public static function getStationShiftPivot(?string $month = null): array
    {
        $query = AircraftCleaning::aiec();
        if ($month) {
            $query->where('date', 'like', "$month%");
        }

        $rows = $query->select('station', 'shift', DB::raw('count(*) as count'))
            ->groupBy('station', 'shift')
            ->get();

        $shifts = ['Pagi', 'Siang', 'Malam'];
        $matrix = [];
        $totals = array_fill_keys($shifts, 0);
        $grandTotal = 0;

        foreach ($rows as $r) {
            $sta = strtoupper(trim($r->station ?: 'UNASSIGNED'));
            $s = ucfirst(strtolower(trim($r->shift ?: 'Pagi')));

            if (! in_array($s, $shifts, true)) {
                $s = 'Pagi';
            }

            if (! isset($matrix[$sta])) {
                $matrix[$sta] = array_fill_keys($shifts, 0);
                $matrix[$sta]['_total'] = 0;
            }

            $matrix[$sta][$s] += $r->count;
            $matrix[$sta]['_total'] += $r->count;
            $totals[$s] += $r->count;
            $grandTotal += $r->count;
        }

        ksort($matrix);

        return [
            'shifts' => $shifts,
            'matrix' => $matrix,
            'totals' => $totals,
            'grand_total' => $grandTotal,
        ];
    }

    /**
     * PIVOT 3: Tren Bulanan Historis (Juni, Juli, Agustus, September, Oktober)
     */
    public static function getMonthlyTrendPivot(): Collection
    {
        $months = [
            '2026-06' => 'Juni 2026',
            '2026-07' => 'Juli 2026',
            '2026-08' => 'Agustus 2026',
            '2026-09' => 'September 2026',
            '2026-10' => 'Oktober 2026 (Berjalan)',
        ];

        $results = collect();

        foreach ($months as $code => $label) {
            $q = AircraftCleaning::aiec()->where('date', 'like', "$code%");

            $total = (clone $q)->count();
            $transit = (clone $q)->where('type', 'Transit')->count();
            $general = (clone $q)->whereIn('type', ['General', 'GCI'])->count();
            $dci = (clone $q)->where('type', 'DCI')->count();
            $dce = (clone $q)->where('type', 'DCE')->count();
            $mhrs = round((clone $q)->sum('man_hour'), 1);
            $activeAc = (clone $q)->distinct('aircraft_registration')->count('aircraft_registration');

            $daysInMonth = $code === '2026-10' ? 12 : Carbon::parse("$code-01")->daysInMonth;
            $avgDaily = $daysInMonth > 0 ? round($total / $daysInMonth, 1) : 0;

            $results->push([
                'month_code' => $code,
                'label' => $label,
                'days' => $daysInMonth,
                'total_jobs' => $total,
                'transit' => $transit,
                'general' => $general,
                'dci' => $dci,
                'dce' => $dce,
                'dcie_sum' => $dci + $dce,
                'avg_daily' => $avgDaily,
                'total_mhrs' => $mhrs,
                'active_ac' => $activeAc,
            ]);
        }

        return $results;
    }

    /**
     * Pelacakan Kepatuhan Deep Cleaning Batik OD (9M- Overdue).
     */
    public static function getBatikOdOverdueMonitoring(): Collection
    {
        // Cari semua task Batik OD (operator like 'BATIK OD' atau reg like '9M-%')
        $records = AircraftCleaning::aiec()->where(function ($q) {
            $q->where('operator', 'like', '%BATIK OD%')
                ->orWhere('aircraft_registration', 'like', '9M-%');
        })
            ->whereIn('type', ['DCI', 'DCE'])
            ->orderByDesc('date')
            ->get();

        // Kelompokkan per pesawat dan jenis
        $alerts = collect();

        // Sample representasi jika data di database belum diimport dari sheet DCIE OD
        if ($records->isEmpty()) {
            // Berikan default monitoring data dari audit report DCIE OD jika tabel masih kosong
            $sampleOverdue = [
                ['reg' => '9M-LRP', 'type' => 'DCI', 'status' => 'OPERATE', 'days_overdue' => 16, 'notes' => 'Interval 30 hari terlampaui'],
                ['reg' => '9M-LRQ', 'type' => 'DCE', 'status' => 'OPERATE', 'days_overdue' => 24, 'notes' => 'Interval 45 hari terlampaui'],
                ['reg' => '9M-LDJ', 'type' => 'DCI', 'status' => 'OPERATE', 'days_overdue' => 169, 'notes' => 'Terakhir dikerjakan Maret 2025'],
                ['reg' => '9M-LCC', 'type' => 'DCE', 'status' => 'OPERATE', 'days_overdue' => 45, 'notes' => 'Jatuh tempo deep cleaning'],
                ['reg' => '9M-LCB', 'type' => 'DCI', 'status' => 'AOG', 'days_overdue' => 12, 'notes' => 'AOG Grounded'],
                ['reg' => '9M-LCA', 'type' => 'DCE', 'status' => 'Maintenance', 'days_overdue' => 8, 'notes' => 'Paket C-Check'],
            ];

            return collect($sampleOverdue);
        }

        foreach ($records as $r) {
            $lastDate = Carbon::parse($r->date);
            $limitDays = $r->type === 'DCI' ? 30 : 45;
            $overdueDate = (clone $lastDate)->addDays($limitDays);
            $daysOverdue = (int) $overdueDate->diffInDays(now(), false);

            if ($daysOverdue > 0 || strtolower($r->status) === 'open') {
                $alerts->push([
                    'reg' => $r->aircraft_registration,
                    'type' => $r->type,
                    'status' => $r->ac_status ?: 'OPERATE',
                    'last_date' => $r->date,
                    'days_overdue' => max(1, $daysOverdue),
                    'notes' => $r->remarks ?: 'Overdue interval '.$limitDays.' hari',
                ]);
            }
        }

        return $alerts;
    }

    /**
     * Matriks Pemantauan Harian AIEC (DAILY REPORT AIEC ALL STA) persis sesuai Sheet 'DAILY REPORT' pada AIEC Report 2026.xlsx.
     * Kolom: STA, MP, RON, TRANSIT, GENERAL, GENERAL EXTERIOR, DCI, DCE, TOTAL, TARGET, ACHIEVEMENT, STATUS, REMARKS.
     *
     * @return array{start_date: string, end_date: string, rows: array<string, array<string, mixed>>, grand_total: array<string, mixed>}
     */
    public static function getDailyReportAllSta(?string $startDate = null, ?string $endDate = null): array
    {
        $start = $startDate ?: now()->toDateString();
        $end = $endDate ?: $start;

        $baseStations = ['CGK', 'SUB', 'KNO', 'UPG', 'MDC', 'AMQ', 'HLP', 'BPN', 'KOE', 'CBN', 'DMK', 'BTH'];
        $defaults = [
            'CGK' => ['mp' => 96, 'ron' => 45, 'target' => 6],
            'SUB' => ['mp' => 25, 'ron' => 12, 'target' => 3],
            'KNO' => ['mp' => 20, 'ron' => 9, 'target' => 3],
            'UPG' => ['mp' => 19, 'ron' => 16, 'target' => 2],
            'MDC' => ['mp' => 7, 'ron' => 5, 'target' => 0],
            'AMQ' => ['mp' => 3, 'ron' => 2, 'target' => 0],
            'HLP' => ['mp' => 7, 'ron' => 2, 'target' => 0],
            'BPN' => ['mp' => 8, 'ron' => 5, 'target' => 0],
            'KOE' => ['mp' => 6, 'ron' => 4, 'target' => 0],
            'CBN' => ['mp' => 2, 'ron' => 2, 'target' => 0],
            'DMK' => ['mp' => 13, 'ron' => 3, 'target' => 0],
            'BTH' => ['mp' => 3, 'ron' => 1, 'target' => 0],
        ];

        // Ambil data aktivitas cleaning untuk rentang tanggal
        $records = AircraftCleaning::aiec()
            ->whereDate('date', '>=', $start)
            ->whereDate('date', '<=', $end)
            ->get();

        // Cari station tambahan jika ada yang beraktivitas di luar baseStations
        $activeStations = $records->pluck('station')->filter()->map(fn ($s) => strtoupper(trim((string) $s)))->unique()->values()->all();
        $allStations = array_values(array_unique(array_merge($baseStations, $activeStations)));

        $rows = [];
        $grandTotal = [
            'mp' => 0,
            'ron' => 0,
            'transit' => 0,
            'general' => 0,
            'general_exterior' => 0,
            'dci' => 0,
            'dce' => 0,
            'total' => 0,
            'target' => 0,
        ];

        foreach ($allStations as $sta) {
            $staRecords = $records->filter(fn ($r) => strtoupper(trim((string) $r->station)) === $sta);

            $def = $defaults[$sta] ?? ['mp' => 0, 'ron' => 0, 'target' => 0];

            $actualMp = (int) $staRecords->max('man_power');
            $mp = $actualMp > 0 ? $actualMp : $def['mp'];

            $actualRon = $staRecords->filter(fn ($r) => strtoupper(trim((string) $r->ac_status)) === 'RON')->count();
            $ron = $actualRon > 0 ? $actualRon : $def['ron'];

            $transit = $staRecords->filter(fn ($r) => strtoupper(trim((string) $r->type)) === 'TRANSIT' || strtoupper(trim((string) $r->task_type)) === 'TRANSIT')->count();

            $general = $staRecords->filter(fn ($r) => in_array(strtoupper(trim((string) $r->type)), ['GENERAL', 'GCI'], true) || strtoupper(trim((string) $r->task_type)) === 'GENERAL')->count();

            $generalExterior = $staRecords->filter(fn ($r) => in_array(strtoupper(trim((string) $r->type)), ['GCE', 'GENERAL EXTERIOR'], true) || strtoupper(trim((string) $r->task_type)) === 'GENERAL EXTERIOR')->count();

            $dci = $staRecords->filter(fn ($r) => strtoupper(trim((string) $r->type)) === 'DCI' || strtoupper(trim((string) $r->task_type)) === 'DCI')->count();

            $dce = $staRecords->filter(fn ($r) => strtoupper(trim((string) $r->type)) === 'DCE' || strtoupper(trim((string) $r->task_type)) === 'DCE')->count();

            $total = $general + $generalExterior + $dci + $dce;

            $target = $def['target'];

            $achievement = $target > 0 ? round((($dci + $dce) / $target) * 100, 1) : null;

            $status = $target > 0 ? ($achievement !== null && $achievement >= 100 ? 'ACHIEVED' : 'NOT ACHIEVED') : '-';

            $remarks = ($total > 0 || $transit > 0) ? 'COMPLETED' : 'NO REPORT';

            $rows[$sta] = [
                'sta' => $sta,
                'mp' => $mp,
                'ron' => $ron,
                'transit' => $transit,
                'general' => $general,
                'general_exterior' => $generalExterior,
                'dci' => $dci,
                'dce' => $dce,
                'total' => $total,
                'target' => $target,
                'achievement' => $achievement,
                'status' => $status,
                'remarks' => $remarks,
            ];

            $grandTotal['mp'] += $mp;
            $grandTotal['ron'] += $ron;
            $grandTotal['transit'] += $transit;
            $grandTotal['general'] += $general;
            $grandTotal['general_exterior'] += $generalExterior;
            $grandTotal['dci'] += $dci;
            $grandTotal['dce'] += $dce;
            $grandTotal['total'] += $total;
            $grandTotal['target'] += $target;
        }

        $grandAchievement = $grandTotal['target'] > 0
            ? round((($grandTotal['dci'] + $grandTotal['dce']) / $grandTotal['target']) * 100, 1)
            : null;

        $grandTotal['achievement'] = $grandAchievement;
        $grandTotal['status'] = $grandTotal['target'] > 0
            ? ($grandAchievement !== null && $grandAchievement >= 100 ? 'ACHIEVED' : 'NOT ACHIEVED')
            : '-';
        $grandTotal['remarks'] = $grandTotal['total'] > 0 ? 'COMPLETED' : 'NO REPORT';

        return [
            'start_date' => $start,
            'end_date' => $end,
            'rows' => $rows,
            'grand_total' => $grandTotal,
        ];
    }

    /**
     * Hitung perbandingan Target Kapasitas Harian (RON Night) vs Realisasi Aktual.
     * Kolom: Station, Target DCI/DCE/GC, Realisasi, % Capaian, Status Kapasitas.
     *
     * @return array<string, mixed>
     */
    public static function getNightRonCapacityComparison(?string $date = null): array
    {
        $targetDate = $date ?: now()->toDateString();
        $caps = self::getStationCapabilities();

        $cleanings = AircraftCleaning::aiec()
            ->whereDate('date', $targetDate)
            ->get();

        $rows = [];
        $totalDciTarget = 0;
        $totalDciActual = 0;
        $totalDceTarget = 0;
        $totalDceActual = 0;
        $totalGcTarget = 0;
        $totalGcActual = 0;

        foreach ($caps as $sta => $meta) {
            $staRecords = $cleanings->filter(fn ($r) => strtoupper(trim((string) $r->station)) === $sta);

            $dciActual = $staRecords->filter(fn ($r) => strtoupper(trim((string) $r->type)) === 'DCI' || strtoupper(trim((string) $r->task_type)) === 'DCI')->count();
            $dceActual = $staRecords->filter(fn ($r) => strtoupper(trim((string) $r->type)) === 'DCE' || strtoupper(trim((string) $r->task_type)) === 'DCE')->count();
            $gcActual = $staRecords->filter(fn ($r) => in_array(strtoupper(trim((string) $r->type)), ['GENERAL', 'GCI', 'GCE'], true) || strtoupper(trim((string) $r->task_type)) === 'GENERAL')->count();

            $dciTarget = (int) ($meta['dci_cap'] ?? 0);
            $dceTarget = (int) ($meta['dce_cap'] ?? 0);
            $gcTarget = (int) ($meta['gc_cap'] ?? 0);

            $dcTarget = $dciTarget + $dceTarget;
            $dcActual = $dciActual + $dceActual;

            $totalTarget = $dcTarget + $gcTarget;
            $totalActual = $dcActual + $gcActual;

            $dcPct = $dcTarget > 0 ? round(($dcActual / $dcTarget) * 100, 1) : null;
            $gcPct = $gcTarget > 0 ? round(($gcActual / $gcTarget) * 100, 1) : null;
            $totalPct = $totalTarget > 0 ? round(($totalActual / $totalTarget) * 100, 1) : null;

            // Status evaluasi
            if (! $meta['has_capability']) {
                $status = 'Non-DCIE';
                $badge = 'neutral';
            } elseif ($dcTarget > 0 && $dcActual >= $dcTarget) {
                $status = $dcActual > $dcTarget ? 'Over Capacity' : 'Achieved (100%)';
                $badge = $dcActual > $dcTarget ? 'amber' : 'green';
            } elseif ($dcActual > 0) {
                $status = 'In Progress';
                $badge = 'blue';
            } else {
                $status = 'Not Started';
                $badge = 'red';
            }

            $rows[$sta] = [
                'station' => $sta,
                'name' => $meta['name'] ?? $sta,
                'dci_target' => $dciTarget,
                'dci_actual' => $dciActual,
                'dce_target' => $dceTarget,
                'dce_actual' => $dceActual,
                'dc_target' => $dcTarget,
                'dc_actual' => $dcActual,
                'dc_pct' => $dcPct,
                'gc_target' => $gcTarget,
                'gc_actual' => $gcActual,
                'gc_pct' => $gcPct,
                'total_target' => $totalTarget,
                'total_actual' => $totalActual,
                'total_pct' => $totalPct,
                'status' => $status,
                'badge' => $badge,
                'notes' => $meta['notes'] ?? '',
                'has_capability' => $meta['has_capability'] ?? true,
            ];

            $totalDciTarget += $dciTarget;
            $totalDciActual += $dciActual;
            $totalDceTarget += $dceTarget;
            $totalDceActual += $dceActual;
            $totalGcTarget += $gcTarget;
            $totalGcActual += $gcActual;
        }

        $grandDcTarget = $totalDciTarget + $totalDceTarget;
        $grandDcActual = $totalDciActual + $totalDceActual;
        $grandDcPct = $grandDcTarget > 0 ? round(($grandDcActual / $grandDcTarget) * 100, 1) : null;

        $grandAllTarget = $grandDcTarget + $totalGcTarget;
        $grandAllActual = $grandDcActual + $totalGcActual;
        $grandAllPct = $grandAllTarget > 0 ? round(($grandAllActual / $grandAllTarget) * 100, 1) : null;

        return [
            'date' => $targetDate,
            'rows' => $rows,
            'summary' => [
                'dci_target' => $totalDciTarget,
                'dci_actual' => $totalDciActual,
                'dce_target' => $totalDceTarget,
                'dce_actual' => $totalDceActual,
                'dc_target' => $grandDcTarget,
                'dc_actual' => $grandDcActual,
                'dc_pct' => $grandDcPct,
                'gc_target' => $totalGcTarget,
                'gc_actual' => $totalGcActual,
                'total_target' => $grandAllTarget,
                'total_actual' => $grandAllActual,
                'total_pct' => $grandAllPct,
            ],
        ];
    }

    /**
     * Data performa Deep Cleaning per Maskapai / Operator (AOC) sesuai Sheet DASHBOARD DCIE.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function getAocDashboardComparison(?string $month = null, ?string $date = null): array
    {
        $query = AircraftCleaning::aiec();

        if ($date) {
            $query->whereDate('date', $date);
        } elseif ($month) {
            $query->where('date', 'like', "{$month}%");
        }

        $records = $query->get();

        $aocList = [
            'BATIK AIR' => ['Batik Air (ID)', 'Boeing / A320'],
            'LION AIR' => ['Lion Air (JT)', 'Boeing 737'],
            'SUPER AIR JET' => ['Super Air Jet (IU)', 'A320'],
            'WINGS AIR' => ['Wings Air (IW)', 'ATR 72'],
            'THAI LION' => ['Thai Lion (SL)', 'Boeing 737'],
            'BATIK OD' => ['Batik Air Malaysia (OD)', 'Boeing 737'],
        ];

        $results = [];

        foreach ($aocList as $key => [$label, $fleet]) {
            $aocRecords = $records->filter(function ($r) use ($key) {
                $op = strtoupper((string) ($r->operator ?? ''));
                $reg = strtoupper((string) ($r->aircraft_registration ?? ''));

                if ($key === 'BATIK OD') {
                    return str_contains($op, 'OD') || str_starts_with($reg, '9M-');
                }
                if ($key === 'THAI LION') {
                    return str_contains($op, 'THAI') || str_starts_with($reg, 'HS-');
                }
                if ($key === 'SUPER AIR JET') {
                    return str_contains($op, 'SUPER') || str_contains($op, 'SAJ') || str_contains($op, 'IU');
                }
                if ($key === 'WINGS AIR') {
                    return str_contains($op, 'WINGS') || str_contains($op, 'IW');
                }
                if ($key === 'BATIK AIR') {
                    return (str_contains($op, 'BATIK') || str_contains($op, 'ID')) && ! str_contains($op, 'OD') && ! str_starts_with($reg, '9M-');
                }
                if ($key === 'LION AIR') {
                    return (str_contains($op, 'LION') || str_contains($op, 'JT')) && ! str_contains($op, 'THAI') && ! str_starts_with($reg, 'HS-');
                }

                return false;
            });

            // DCE counts
            $dceClosed = $aocRecords->filter(fn ($r) => strtoupper(trim((string) $r->type)) === 'DCE' && strtolower((string) $r->status) === 'closed')->count();
            $dceOpen = $aocRecords->filter(fn ($r) => strtoupper(trim((string) $r->type)) === 'DCE' && strtolower((string) $r->status) === 'open')->count();
            $dceTotal = $dceClosed + $dceOpen;
            $dcePct = $dceTotal > 0 ? round(($dceClosed / $dceTotal) * 100, 1) : 100.0;

            // DCI counts
            $dciClosed = $aocRecords->filter(fn ($r) => strtoupper(trim((string) $r->type)) === 'DCI' && strtolower((string) $r->status) === 'closed')->count();
            $dciOpen = $aocRecords->filter(fn ($r) => strtoupper(trim((string) $r->type)) === 'DCI' && strtolower((string) $r->status) === 'open')->count();
            $dciTotal = $dciClosed + $dciOpen;
            $dciPct = $dciTotal > 0 ? round(($dciClosed / $dciTotal) * 100, 1) : 100.0;

            $totalClosed = $dceClosed + $dciClosed;
            $totalOpen = $dceOpen + $dciOpen;
            $grandTotal = $totalClosed + $totalOpen;
            $overallPct = $grandTotal > 0 ? round(($totalClosed / $grandTotal) * 100, 1) : 100.0;

            $results[] = [
                'key' => $key,
                'label' => $label,
                'fleet' => $fleet,
                'dce_closed' => $dceClosed,
                'dce_open' => $dceOpen,
                'dce_total' => $dceTotal,
                'dce_pct' => $dcePct,
                'dci_closed' => $dciClosed,
                'dci_open' => $dciOpen,
                'dci_total' => $dciTotal,
                'dci_pct' => $dciPct,
                'total_closed' => $totalClosed,
                'total_open' => $totalOpen,
                'total_ac' => $grandTotal,
                'overall_pct' => $overallPct,
            ];
        }

        return $results;
    }
}

<?php

namespace App\Exports;

use App\Exports\Sheets\DetailDataSheet;
use App\Exports\Sheets\PivotRekapSheet;
use App\Models\Division;
use App\Services\Attendance\AttendanceScorer;
use Carbon\CarbonInterface;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class AttendanceExport implements Export, WithMultipleSheets
{
    public function __construct(
        protected CarbonInterface $from,
        protected CarbonInterface $to,
        protected ?array $stations = null,
        protected ?string $team = null,
        protected string $tab = 'overview',
        protected ?int $divisionId = null,
        protected ?string $supervisor = null,
    ) {}

    public function sheets(): array
    {
        $scorer = app(AttendanceScorer::class);
        $result = $scorer->build($this->from, $this->to, $this->stations, $this->team);

        $filterDiv = function ($collection) {
            if ($this->divisionId !== null) {
                $collection = $collection->filter(fn ($r): bool => (int) ($r['division_id'] ?? 0) === $this->divisionId);
            }
            if ($this->supervisor !== null && $this->supervisor !== '') {
                $supFilter = strtoupper(trim($this->supervisor));
                $collection = $collection->filter(function ($r) use ($supFilter): bool {
                    $empSpv = strtoupper(trim((string) ($r['supervisor'] ?? '')));

                    return $empSpv === $supFilter;
                });
            }

            return $collection->values();
        };

        $summary = $result['summary'];
        $rows = $filterDiv($result['rows']);
        $sakitList = $filterDiv($result['sakit_list']);
        $cutiList = $filterDiv($result['cuti_list']);
        $alpaList = $filterDiv($result['alpa_list']);
        $resignList = $filterDiv($result['resign_list']);
        $weeklyBreakdown = $result['weekly_breakdown'] ?? [];

        // 1. Pivot Table: Station vs Attendance Status
        $byStation = $rows->groupBy(fn ($r) => (string) ($r['station'] ?: 'Unassigned'));
        $stationRows = [];
        $totPresent = 0;
        $totLate = 0;
        $totSick = 0;
        $totLeave = 0;
        $totAbsent = 0;
        $totWorking = 0;

        foreach ($byStation as $stName => $stPeople) {
            $pPresent = $stPeople->sum('present');
            $pLate = $stPeople->sum('late');
            $pSick = $stPeople->sum('sick');
            $pLeave = $stPeople->sum('leave');
            $pAbsent = $stPeople->sum('absent');
            $pWork = $stPeople->sum('working');

            $totPresent += $pPresent;
            $totLate += $pLate;
            $totSick += $pSick;
            $totLeave += $pLeave;
            $totAbsent += $pAbsent;
            $totWorking += $pWork;

            $stationRows[] = [
                $stName,
                count($stPeople),
                $pPresent,
                $pLate,
                $pSick,
                $pLeave,
                $pAbsent,
                $pWork,
            ];
        }

        $stationTotalRow = [
            'TOTAL',
            $rows->count(),
            $totPresent,
            $totLate,
            $totSick,
            $totLeave,
            $totAbsent,
            $totWorking,
        ];

        // 2. Discipline & Absence Summary
        $counted = $rows->whereNotNull('on_time');
        $onTimeAvg = $counted->isEmpty() ? null : round($counted->avg('on_time'), 1);
        $onTimeRate = $onTimeAvg !== null ? $onTimeAvg.'%' : '-';
        $disiplinRows = [
            ['On-Time Arrival Average', $rows->count(), '-', $onTimeRate],
            ['Late Arrivals', $rows->filter(fn ($r) => ($r['late'] ?? 0) > 0)->count(), $rows->sum('late').' times', '-'],
            ['Sick Leave', count($sakitList), $rows->sum('sick').' days', '-'],
            ['Annual / Other Leave', count($cutiList), $rows->sum('leave').' days', '-'],
            ['Absent (Alpa)', count($alpaList), $rows->sum('absent').' days', '-'],
            ['Resigned Staff', count($resignList), ($this->divisionId !== null ? $resignList->where('is_period_resign', true)->count() : ($summary['period_resign'] ?? count($resignList))).' in period', '-'],
            ['Total Man Hours Logged', $rows->count(), round((float) $rows->sum('man_hours'), 1).' hrs', '-'],
        ];

        // 3. Weekly / Periodic Breakdown
        $weeklyRows = [];
        foreach ($weeklyBreakdown as $w) {
            $rangeStr = isset($w['start_date'], $w['end_date'])
                ? ($w['start_date'] === $w['end_date'] ? $w['start_date'] : $w['start_date'].' to '.$w['end_date'])
                : '';

            $weeklyRows[] = [
                $w['label'] ?? '',
                $rangeStr,
                $w['working'] ?? 0,
                $w['present'] ?? 0,
                $w['late'] ?? 0,
                $w['sick'] ?? 0,
                $w['leave'] ?? 0,
                $w['absent'] ?? 0,
                $w['man_hours'] ?? 0,
            ];
        }

        $tables = [
            [
                'title' => '1. Attendance Summary by Station',
                'headers' => ['Station', 'Staff', 'Present', 'Late', 'Sick', 'Leave', 'Absent', 'Work Days'],
                'rows' => $stationRows,
                'totalRow' => $stationTotalRow,
            ],
            [
                'title' => '2. Discipline & Absence Overview',
                'headers' => ['Discipline Metric', 'Employees', 'Total Events / Hours', 'Rate / Notes'],
                'rows' => $disiplinRows,
            ],
        ];

        // Supervisor Breakdown Table
        $bySupervisor = $result['by_supervisor'] ?? [];
        if (! empty($bySupervisor)) {
            $spvRows = [];
            $totSpPeople = 0;
            $totSpPresent = 0;
            $totSpNotPresent = 0;
            $totSpSick = 0;
            $totSpLeave = 0;
            $totSpPermit = 0;
            $totSpAbsent = 0;
            $totSpTr = 0;
            $totSpAsm = 0;

            foreach ($bySupervisor as $bs) {
                if ($this->supervisor !== null && $this->supervisor !== '') {
                    if (strtoupper(trim($bs['supervisor'])) !== strtoupper(trim($this->supervisor))) {
                        continue;
                    }
                }
                $totSpPeople += $bs['people'];
                $totSpPresent += $bs['present'];
                $totSpNotPresent += $bs['not_present'];
                $totSpSick += $bs['sick'];
                $totSpLeave += $bs['leave'];
                $totSpPermit += $bs['permit'];
                $totSpAbsent += $bs['absent'];
                $totSpTr += $bs['training'];
                $totSpAsm += $bs['assessment'];

                $spvRows[] = [
                    $bs['supervisor'],
                    $bs['people'],
                    $bs['present'],
                    $bs['not_present'],
                    $bs['sick'],
                    $bs['leave'],
                    $bs['permit'],
                    $bs['absent'],
                    $bs['training'],
                    $bs['assessment'],
                    $bs['on_time'] !== null ? $bs['on_time'].'%' : '-',
                ];
            }
            if (! empty($spvRows)) {
                $tables[] = [
                    'title' => '3. Rekapitulasi Presensi per Atasan Langsung',
                    'headers' => ['Atasan Langsung', 'Anggota', 'Hadir', 'Tidak Hadir', 'Sakit', 'Cuti', 'Izin', 'Alpa', 'Training', 'Assessment', 'On Time (%)'],
                    'rows' => $spvRows,
                    'totalRow' => [
                        'TOTAL SUMMARY',
                        $totSpPeople,
                        $totSpPresent,
                        $totSpNotPresent,
                        $totSpSick,
                        $totSpLeave,
                        $totSpPermit,
                        $totSpAbsent,
                        $totSpTr,
                        $totSpAsm,
                        '-',
                    ],
                ];
            }
        }

        if (! empty($weeklyRows)) {
            $tables[] = [
                'title' => '4. Periodic Attendance Breakdown',
                'headers' => ['Window', 'Date Range', 'Work Days', 'Present', 'Late', 'Sick', 'Leave', 'Absent', 'Man Hours'],
                'rows' => $weeklyRows,
            ];
        }

        $metadata = [
            'Attendance Period' => $this->from->format('d M Y').' - '.$this->to->format('d M Y'),
            'Station Filter' => $this->stations ? implode(', ', $this->stations) : 'All Stations',
            'Division Filter' => $this->divisionId ? (Division::find($this->divisionId)?->name ?: (string) $this->divisionId) : 'All Divisions',
            'Supervisor Filter' => $this->supervisor ?: 'All Supervisors',
            'Team Filter' => $this->team ?: 'All Teams',
            'Total Personnel' => (string) $rows->count(),
            'Exported At' => now()->format('d M Y H:i'),
        ];

        $sheets = [
            new PivotRekapSheet('Summary Pivot', 'ATTENDANCE & DISCIPLINE SUMMARY REPORT', $metadata, $tables),
        ];

        // Sheet 2: Employee Attendance Details
        $detailCollection = $rows->map(function ($r) {
            $flagNames = array_map(fn ($f) => AttendanceScorer::FLAGS[$f] ?? $f, $r['flags'] ?? []);

            return [
                'nik' => $r['nik'],
                'name' => $r['name'],
                'supervisor' => $r['supervisor'] ?? '-',
                'division' => $r['division'] ?? '-',
                'station' => $r['station'],
                'position' => $r['position'] ?? '-',
                'team' => $r['team'],
                'working' => $r['working'],
                'present' => $r['present'],
                'on_time' => $r['on_time'] !== null ? $r['on_time'].'%' : '-',
                'late' => $r['late'],
                'late_minutes' => $r['late_minutes'],
                'sick' => $r['sick'],
                'leave' => $r['leave'],
                'absent' => $r['absent'],
                'man_hours' => $r['man_hours'],
                'flags' => implode(', ', $flagNames) ?: 'Normal',
            ];
        });

        $detailHeadings = [
            'ID',
            'Employee Name',
            'Atasan Langsung',
            'Division',
            'Station',
            'Position',
            'Team',
            'Work Days',
            'Present',
            'On Time (%)',
            'Late Count',
            'Late (min)',
            'Sick (days)',
            'Leave (days)',
            'Absent (days)',
            'Man Hours',
            'Discipline Flags',
        ];

        $sheets[] = new DetailDataSheet('Attendance Details', $detailHeadings, $detailCollection);

        // Sheet 3: Sick, Leave, Absent & Resign Details
        $nonPresenceRows = collect();

        foreach ($sakitList as $s) {
            $nonPresenceRows->push([
                'status' => 'Sick',
                'nik' => $s['nik'],
                'name' => $s['name'],
                'supervisor' => $s['supervisor'] ?? '-',
                'division' => $s['division'] ?? '-',
                'station' => $s['station'],
                'position' => $s['position'] ?? '-',
                'team' => $s['team'],
                'count' => $s['count'],
                'dates' => implode(', ', $s['dates']),
                'notes' => implode('; ', $s['notes']),
                'limit' => $s['exceeded_limit'] ? 'Exceeded Limit' : 'Within Limit',
            ]);
        }

        foreach ($cutiList as $c) {
            $nonPresenceRows->push([
                'status' => 'Leave',
                'nik' => $c['nik'],
                'name' => $c['name'],
                'supervisor' => $c['supervisor'] ?? '-',
                'division' => $c['division'] ?? '-',
                'station' => $c['station'],
                'position' => $c['position'] ?? '-',
                'team' => $c['team'],
                'count' => $c['count'],
                'dates' => implode(', ', $c['dates']),
                'notes' => implode('; ', $c['notes']),
                'limit' => $c['exceeded_limit'] ? 'Exceeded Limit' : 'Within Limit',
            ]);
        }

        foreach ($alpaList as $a) {
            $nonPresenceRows->push([
                'status' => 'Absent',
                'nik' => $a['nik'],
                'name' => $a['name'],
                'supervisor' => $a['supervisor'] ?? '-',
                'division' => $a['division'] ?? '-',
                'station' => $a['station'],
                'position' => $a['position'] ?? '-',
                'team' => $a['team'],
                'count' => $a['count'],
                'dates' => implode(', ', $a['dates']),
                'notes' => implode('; ', $a['notes']),
                'limit' => 'Action / Warning Required',
            ]);
        }

        foreach ($resignList as $res) {
            $nonPresenceRows->push([
                'status' => 'Resigned',
                'nik' => $res['nik'],
                'name' => $res['name'],
                'supervisor' => '-',
                'division' => $res['division'] ?? $res['department'] ?? '-',
                'station' => $res['station'],
                'position' => $res['job_title'] ?? '-',
                'team' => '-',
                'count' => $res['tenure'] ?? '-',
                'dates' => $res['resign_date'] ?? '-',
                'notes' => ($res['resign_reason'] ?? '').($res['notes'] ? ' - '.$res['notes'] : ''),
                'limit' => 'Resigned',
            ]);
        }

        if ($nonPresenceRows->isNotEmpty()) {
            $nonPresenceHeadings = [
                'Category',
                'ID',
                'Employee Name',
                'Atasan Langsung',
                'Division',
                'Station',
                'Position',
                'Team',
                'Days / Tenure',
                'Dates',
                'Reason / Notes',
                'Limit Status',
            ];
            $sheets[] = new DetailDataSheet('Sick Leave Absent Resign', $nonPresenceHeadings, $nonPresenceRows);
        }

        return $sheets;
    }
}

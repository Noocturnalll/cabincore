<?php

namespace App\Exports;

use App\Exports\Sheets\DetailDataSheet;
use App\Livewire\Modules\Painting\DailyReport;
use App\Models\CbmStation;
use App\Models\NsrdiLog;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

/** One workbook for the Aircraft Painting report: Summary Painting plus All Report, Schedule, Unschedule, and AFML tabs. */
class PaintingDailyReportDayExport implements Export, WithMultipleSheets
{
    public const TABS = [
        'all-painting' => 'All Report',
        'dja-painting' => 'Schedule DJA',
        'unplanned-painting' => 'Unschedule',
        'afml-painting' => 'AFML',
    ];

    public function __construct(
        protected string $date = '',
        protected string $search = '',
        protected string $monthFilter = '',
        protected string $korhubFilter = '',
        protected string $stationFilter = '',
    ) {}

    public function sheets(): array
    {
        $sheets = [$this->summarySheet()];

        foreach (self::TABS as $tab => $prefix) {
            $export = new PaintingDailyReportExport(
                search: $this->search,
                dateFilter: $this->date,
                activeTab: $tab,
                monthFilter: $this->monthFilter,
                korhubFilter: $this->korhubFilter,
                stationFilter: $this->stationFilter,
            );
            foreach ($export->withSheetPrefix($prefix)->sheets() as $sheet) {
                $sheets[] = $sheet;
            }
        }

        return $sheets;
    }

    private function summarySheet(): DetailDataSheet
    {
        $query = NsrdiLog::query()
            ->where('category', 'PAINTING')
            ->where('is_submitted', true);

        if (auth()->check()) {
            CbmStation::applyOperationalStationScope($query, auth()->user(), ['act_station', 'plan_station'], true);
        }

        if ($this->date !== '') {
            $d = $this->date;
            $query->where(function (Builder $q) use ($d): void {
                $q->whereDate('plan_date', $d)
                    ->orWhereDate('report_date', $d)
                    ->orWhereHas('dailyJobAssignment', fn (Builder $dja) => $dja->whereDate('date', $d));
            });
        } elseif ($this->monthFilter !== '' && preg_match('/^\d{4}-\d{2}$/', $this->monthFilter)) {
            $query->whereRaw("COALESCE(plan_date, report_date, '') LIKE ?", [$this->monthFilter.'%']);
        }

        if ($this->korhubFilter !== '') {
            $khStations = CbmStation::stationsForAreaOrKorhub($this->korhubFilter);
            $query->where(function (Builder $q) use ($khStations): void {
                $q->whereIn('act_station', $khStations)->orWhereIn('plan_station', $khStations);
            });
        }

        if ($this->stationFilter !== '') {
            $sta = strtoupper(trim($this->stationFilter));
            $query->where(function (Builder $q) use ($sta): void {
                $q->where('act_station', $sta)->orWhere('plan_station', $sta);
            });
        }

        $items = $query->get(['id', 'dja_id', 'plan_station', 'act_station', 'task_type', 'doc_type', 'status']);

        $byStation = [];
        $totTotal = 0;
        $totSchedule = 0;
        $totUnschedule = 0;
        $totAfml = 0;
        $totClosed = 0;
        $totOpen = 0;

        foreach ($items as $item) {
            $sta = strtoupper(trim((string) ($item->act_station ?: ($item->plan_station ?: 'N/A'))));
            $korhub = DailyReport::resolveOperationalKorhub($sta, true);

            if (! isset($byStation[$sta])) {
                $byStation[$sta] = [
                    'korhub' => $korhub,
                    'station' => $sta,
                    'total' => 0,
                    'schedule' => 0,
                    'unschedule' => 0,
                    'afml' => 0,
                    'closed' => 0,
                    'open' => 0,
                ];
            }

            $byStation[$sta]['total']++;
            $totTotal++;

            $isSchedule = $item->dja_id !== null || strtoupper((string) $item->task_type) === 'SCHEDULE';
            if ($isSchedule) {
                $byStation[$sta]['schedule']++;
                $totSchedule++;
            } else {
                $byStation[$sta]['unschedule']++;
                $totUnschedule++;
            }

            if (strtoupper(trim((string) ($item->doc_type ?? ''))) === 'AFML') {
                $byStation[$sta]['afml']++;
                $totAfml++;
            }

            if (strtoupper((string) ($item->status ?? '')) === 'CLOSED') {
                $byStation[$sta]['closed']++;
                $totClosed++;
            } else {
                $byStation[$sta]['open']++;
                $totOpen++;
            }
        }

        uasort($byStation, fn (array $a, array $b): int => $b['total'] <=> $a['total']);

        $rows = collect(array_values($byStation))->map(function (array $row): array {
            $rate = $row['total'] > 0 ? round(($row['closed'] / $row['total']) * 100, 1).'%' : '0%';

            return [
                $row['korhub'],
                $row['station'],
                $row['total'],
                $row['schedule'],
                $row['unschedule'],
                $row['afml'],
                $row['closed'],
                $row['open'],
                $rate,
            ];
        });

        $overallRate = $totTotal > 0 ? round(($totClosed / $totTotal) * 100, 1).'%' : '0%';
        $footerRow = ['TOTAL OVERALL', '', $totTotal, $totSchedule, $totUnschedule, $totAfml, $totClosed, $totOpen, $overallRate];

        return new DetailDataSheet(
            $rows,
            ['KORHUB', 'STATION', 'TOTAL', 'SCHEDULE', 'UNSCHEDULE', 'AFML', 'CLOSED', 'OPEN', '% CLOSED'],
            'Summary Painting',
            $footerRow
        );
    }
}


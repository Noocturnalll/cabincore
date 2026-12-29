<?php

namespace App\Livewire\Modules\Painting;

use App\Exports\PaintingDailyReportDayExport;
use App\Exports\PaintingDailyReportExport;
use App\Exports\SpecialistProjectExport;
use App\Helpers\RoleHelper;
use App\Livewire\Traits\WithLogTable;
use App\Models\CbmStation;
use App\Models\NsrdiLog;
use App\Services\Dja\DjaPersister;
use App\Services\Reports\ProductionExecutiveService;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Maatwebsite\Excel\Facades\Excel;

class DailyReport extends Component
{
    use WithLogTable, WithPagination;

    #[Url(as: 'tab')]
    public string $activeTab = 'all-painting';

    #[Url(as: 'q')]
    public string $search = '';

    #[Url(as: 'date')]
    public string $dateFilter = '';

    #[Url(as: 'month')]
    public string $monthFilter = '';

    #[Url(as: 'korhub')]
    public string $korhubFilter = '';

    #[Url(as: 'sta')]
    public string $stationFilter = '';

    #[Url(as: 'shift')]
    public string $shiftFilter = '';

    #[Url(as: 'task')]
    public string $taskTypeFilter = '';

    #[Url(as: 'doc')]
    public string $docTypeFilter = '';

    #[Url(as: 'status')]
    public string $statusFilter = '';

    public function mount(): void
    {
        $allowedTabs = ['all-painting', 'dja-painting', 'unplanned-painting', 'afml-painting', 'summary'];
        if (! in_array($this->activeTab, $allowedTabs, true)) {
            $this->activeTab = 'all-painting';
        }
    }

    public function setTab(string $tab): void
    {
        $allowedTabs = ['all-painting', 'dja-painting', 'unplanned-painting', 'afml-painting', 'summary'];
        $this->activeTab = in_array($tab, $allowedTabs, true) ? $tab : 'all-painting';
        if ($this->activeTab === 'afml-painting') {
            $this->docTypeFilter = '';
        }
        $this->resetPage();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedDateFilter(): void
    {
        if ($this->dateFilter !== '') {
            $this->monthFilter = '';
        }
        $this->resetPage();
    }

    public function updatedMonthFilter(): void
    {
        if ($this->monthFilter !== '') {
            $this->dateFilter = '';
        }
        $this->resetPage();
    }

    public function updatedKorhubFilter(): void
    {
        $this->resetPage();
    }

    public function updatedStationFilter(): void
    {
        $this->resetPage();
    }

    public function updatedShiftFilter(): void
    {
        $this->resetPage();
    }

    public function updatedTaskTypeFilter(): void
    {
        $this->resetPage();
    }

    public function updatedDocTypeFilter(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function clearSearch(): void
    {
        $this->search = '';
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->dateFilter = '';
        $this->monthFilter = '';
        $this->korhubFilter = '';
        $this->stationFilter = '';
        $this->shiftFilter = '';
        $this->taskTypeFilter = '';
        $this->docTypeFilter = '';
        $this->statusFilter = '';
        $this->resetPage();
    }

    public function openWaModal(): void
    {
        $date = $this->dateFilter ?: now()->toDateString();
        $this->dispatch(
            'open-wa-report-modal',
            module: 'painting',
            startDate: $date,
            endDate: $date,
            station: $this->stationFilter ?: null
        );
    }

    public function exportExcel()
    {
        if ($this->activeTab !== 'summary') {
            $suffix = $this->dateFilter ?: ($this->monthFilter ?: DjaPersister::activeDate());
            $filename = $this->activeTab === 'afml-painting'
                ? "Report Aircraft Painting AFML {$suffix}.xlsx"
                : "Report Aircraft Painting {$suffix}.xlsx";

            return Excel::download(
                new PaintingDailyReportExport(
                    search: $this->search,
                    dateFilter: $this->dateFilter,
                    activeTab: $this->activeTab,
                    monthFilter: $this->monthFilter,
                    korhubFilter: $this->korhubFilter,
                    stationFilter: $this->stationFilter,
                    shiftFilter: $this->shiftFilter,
                    taskTypeFilter: $this->taskTypeFilter,
                    docTypeFilter: $this->docTypeFilter,
                    statusFilter: $this->statusFilter,
                ),
                $filename,
                \Maatwebsite\Excel\Excel::XLSX,
                SpecialistProjectExport::XLSX_HEADERS
            );
        }

        return Excel::download(
            new PaintingDailyReportDayExport($this->dateFilter ?: '', $this->search, $this->monthFilter, $this->korhubFilter, $this->stationFilter),
            'Daily Report Aircraft Painting '.($this->dateFilter ?: ($this->monthFilter ?: DjaPersister::activeDate())).'.xlsx',
            \Maatwebsite\Excel\Excel::XLSX,
            SpecialistProjectExport::XLSX_HEADERS
        );
    }

    private function buildBaseQuery(string $activeDate, string $tabMode): Builder
    {
        $query = NsrdiLog::query()
            ->where('category', 'PAINTING')
            ->where('is_submitted', true);

        CbmStation::applyOperationalStationScope($query, auth()->user(), ['act_station', 'plan_station'], true);

        if ($tabMode === 'dja-painting') {
            $query->where(function (Builder $q) use ($activeDate): void {
                $q->where('task_type', 'SCHEDULE')
                    ->orWhere(function (Builder $x) use ($activeDate): void {
                        $x->whereNotNull('dja_id')->whereHas('dailyJobAssignment', function (Builder $d) use ($activeDate): void {
                            $d->whereDate('date', '<=', $activeDate);
                        });
                    })
                    ->orWhere(function (Builder $x) use ($activeDate): void {
                        $x->whereNull('dja_id')->where('import_source', 'dja')->whereDate('plan_date', '<=', $activeDate);
                    });
            });
        } elseif ($tabMode === 'unplanned-painting') {
            $query->whereNull('dja_id')
                ->where(function (Builder $q): void {
                    $q->where('task_type', 'UNSCHEDULE')
                        ->orWhereNull('task_type');
                })
                ->where(function (Builder $q): void {
                    $q->whereNull('import_source')
                        ->orWhereIn('import_source', ['unplanned', 'reporting', 'painting_report', 'dja_unplanned', 'gss_unplanned', 'web_unplanned']);
                });
        } elseif ($tabMode === 'afml-painting') {
            $query->whereRaw("UPPER(TRIM(COALESCE(doc_type, ''))) = 'AFML'");
        }

        if ($this->search !== '') {
            $term = '%'.trim($this->search).'%';
            $query->where(function (Builder $q) use ($term): void {
                $q->where('aircraft_registration', 'like', $term)
                    ->orWhere('nsrdi_number', 'like', $term)
                    ->orWhere('plan_station', 'like', $term)
                    ->orWhere('act_station', 'like', $term)
                    ->orWhere('description', 'like', $term)
                    ->orWhere('action_taken', 'like', $term)
                    ->orWhere('aoc', 'like', $term)
                    ->orWhere('operator_name', 'like', $term)
                    ->orWhere('doc_type', 'like', $term)
                    ->orWhere('mp_1', 'like', $term)
                    ->orWhere('mp_2', 'like', $term)
                    ->orWhere('mp_3', 'like', $term);
            });
        }

        if ($this->dateFilter !== '') {
            $d = $this->dateFilter;
            $query->where(function (Builder $q) use ($d): void {
                $q->whereDate('plan_date', $d)
                    ->orWhereDate('report_date', $d)
                    ->orWhereHas('dailyJobAssignment', fn (Builder $dja) => $dja->whereDate('date', $d));
            });
        } elseif ($this->monthFilter !== '' && preg_match('/^\d{4}-\d{2}$/', $this->monthFilter)) {
            $likeMonth = $this->monthFilter.'%';
            $query->whereRaw("COALESCE(plan_date, report_date, '') LIKE ?", [$likeMonth]);
        }

        if ($this->korhubFilter !== '') {
            $khStations = CbmStation::stationsForAreaOrKorhub($this->korhubFilter);
            $query->where(function (Builder $q) use ($khStations): void {
                $q->whereIn('act_station', $khStations)
                    ->orWhereIn('plan_station', $khStations);
            });
        }

        if ($this->stationFilter !== '') {
            $sta = strtoupper(trim($this->stationFilter));
            $query->where(function (Builder $q) use ($sta): void {
                $q->where('act_station', $sta)
                    ->orWhere('plan_station', $sta);
            });
        }

        if ($this->shiftFilter !== '') {
            $query->whereRaw('UPPER(TRIM(COALESCE(shift, ""))) = ?', [strtoupper($this->shiftFilter)]);
        }

        if ($this->taskTypeFilter !== '') {
            $query->whereRaw('UPPER(TRIM(COALESCE(task_type, ""))) = ?', [strtoupper($this->taskTypeFilter)]);
        }

        if ($this->docTypeFilter !== '') {
            $query->whereRaw('UPPER(TRIM(COALESCE(doc_type, ""))) = ?', [strtoupper($this->docTypeFilter)]);
        }

        if ($this->statusFilter !== '') {
            $query->where('status', $this->statusFilter);
        }

        return $query;
    }

    /**
     * Resolve operational Korhub (KORHUB 1–7). All Aircraft Painting reports map directly to KORHUB 7.
     */
    public static function resolveOperationalKorhub(?string $station, bool $isPainting = false): string
    {
        if ($isPainting) {
            return RoleHelper::KORHUB_7;
        }

        $sta = strtoupper(trim((string) $station));
        if ($sta === '' || $sta === 'N/A' || $sta === '-') {
            return 'Unassigned';
        }

        $map = CbmStation::korhubStationMap();
        foreach ($map as $kh => $codes) {
            if ($kh === RoleHelper::KORHUB_PAINTING) {
                continue;
            }
            if (in_array($sta, $codes, true)) {
                return $kh;
            }
        }

        foreach (RoleHelper::KORHUB_STATIONS as $kh => $codes) {
            if ($kh === RoleHelper::KORHUB_PAINTING) {
                continue;
            }
            if (in_array($sta, $codes, true)) {
                return $kh;
            }
        }

        return 'Unassigned';
    }

    public function render()
    {
        $activeDate = now()->hour >= 18 ? now()->format('Y-m-d') : now()->subDays(1)->format('Y-m-d');
        $logs = [];
        $summaryData = [];

        $korhubMap = array_filter(
            CbmStation::korhubStationMap(),
            static fn (string $k): bool => $k !== RoleHelper::KORHUB_PAINTING,
            ARRAY_FILTER_USE_KEY
        );

        $availableStations = NsrdiLog::query()
            ->where('category', 'PAINTING')
            ->selectRaw("DISTINCT UPPER(TRIM(COALESCE(NULLIF(act_station, ''), plan_station))) as sta")
            ->pluck('sta')
            ->filter()
            ->sort()
            ->values()
            ->all();

        if ($this->activeTab !== 'summary') {
            $query = $this->buildBaseQuery($activeDate, $this->activeTab);
            $logs = $query
                ->orderByRaw('COALESCE(plan_date, report_date, created_at) DESC')
                ->orderByDesc('external_row_id')
                ->orderByDesc('id')
                ->scrollPaginate($this->perPage);
        } else {
            $items = $this->buildBaseQuery($activeDate, 'all-painting')->get([
                'id',
                'dja_id',
                'plan_station',
                'act_station',
                'aoc',
                'operator_name',
                'task_type',
                'doc_type',
                'description',
                'action_taken',
                'status',
            ]);

            $total = $items->count();
            $closed = $items->where('status', 'Closed')->count();
            $open = $total - $closed;
            $rate = $total > 0 ? round(($closed / $total) * 100, 1) : 0.0;

            $scheduledCount = $items->filter(fn ($i) => $i->dja_id !== null || strtoupper((string) $i->task_type) === 'SCHEDULE')->count();
            $unscheduledCount = $total - $scheduledCount;
            $afmlItems = $items->filter(fn ($i): bool => strtoupper(trim((string) ($i->doc_type ?? ''))) === 'AFML');
            $afmlCount = $afmlItems->count();
            $afmlClosed = $afmlItems->where('status', 'Closed')->count();
            $afmlOpen = $afmlCount - $afmlClosed;

            $docTypes = ['CML', 'NSRDIL', 'AFML', 'WO', 'DMI', 'MDDR', 'JOBCARD'];
            $jobTypes = ['Paint Peel Off', 'Livery & Exterior Marking', 'Placards & Signage', 'Paint Touch Up', 'Interior Painting', 'Repaint / General Paint'];

            $stationMatrix = [];
            $docTypeMatrix = [];
            $byKorhub = [];

            foreach ($korhubMap as $khName => $khStations) {
                $byKorhub[$khName] = [
                    'korhub' => $khName,
                    'stations' => implode(', ', $khStations),
                    'total' => 0,
                    'afml' => 0,
                    'closed' => 0,
                    'open' => 0,
                    'rate' => 0.0,
                ];
            }

            foreach ($items as $item) {
                $sta = strtoupper(trim((string) ($item->act_station ?: ($item->plan_station ?: 'N/A'))));
                $kh = self::resolveOperationalKorhub($sta, true);
                $type = ProductionExecutiveService::categorizePaintingJob((string) ($item->description ?: $item->action_taken ?: ''));
                $docT = strtoupper(trim((string) ($item->doc_type ?: 'NSRDIL')));
                if (! in_array($docT, $docTypes, true)) {
                    $docT = 'NSRDIL';
                }

                if (! isset($byKorhub[$kh])) {
                    $byKorhub[$kh] = [
                        'korhub' => $kh,
                        'stations' => $sta,
                        'total' => 0,
                        'afml' => 0,
                        'closed' => 0,
                        'open' => 0,
                        'rate' => 0.0,
                    ];
                }
                $byKorhub[$kh]['total']++;
                if ($docT === 'AFML') {
                    $byKorhub[$kh]['afml']++;
                }
                if (($item->status ?? '') === 'Closed') {
                    $byKorhub[$kh]['closed']++;
                } else {
                    $byKorhub[$kh]['open']++;
                }

                if (! isset($stationMatrix[$sta])) {
                    $stationMatrix[$sta] = [
                        'station' => $sta,
                        'korhub' => $kh,
                        'types' => array_fill_keys($jobTypes, 0),
                        'total' => 0,
                        'closed' => 0,
                        'open' => 0,
                    ];
                }
                $stationMatrix[$sta]['types'][$type]++;
                $stationMatrix[$sta]['total']++;

                if (! isset($docTypeMatrix[$sta])) {
                    $docTypeMatrix[$sta] = [
                        'station' => $sta,
                        'korhub' => $kh,
                        'docs' => array_fill_keys($docTypes, 0),
                        'total' => 0,
                        'closed' => 0,
                        'open' => 0,
                    ];
                }
                $docTypeMatrix[$sta]['docs'][$docT]++;
                $docTypeMatrix[$sta]['total']++;

                if (($item->status ?? '') === 'Closed') {
                    $stationMatrix[$sta]['closed']++;
                    $docTypeMatrix[$sta]['closed']++;
                } else {
                    $stationMatrix[$sta]['open']++;
                    $docTypeMatrix[$sta]['open']++;
                }
            }

            foreach ($byKorhub as $khKey => &$khRow) {
                $khRow['rate'] = $khRow['total'] > 0 ? round(($khRow['closed'] / $khRow['total']) * 100, 1) : 0.0;
                if ($khKey === 'Unassigned' && $khRow['total'] === 0) {
                    unset($byKorhub[$khKey]);
                }
            }
            unset($khRow);

            uasort($stationMatrix, fn ($a, $b) => $b['total'] <=> $a['total']);
            uasort($docTypeMatrix, fn ($a, $b) => $b['total'] <=> $a['total']);

            $byStation = $items->groupBy(fn ($i) => strtoupper(trim((string) ($i->act_station ?: ($i->plan_station ?: 'N/A')))))
                ->map(function ($group, $sta) {
                    $tot = $group->count();
                    $cls = $group->where('status', 'Closed')->count();
                    $afmlSta = $group->filter(fn ($i): bool => strtoupper(trim((string) ($i->doc_type ?? ''))) === 'AFML')->count();

                    return [
                        'station' => $sta,
                        'korhub' => self::resolveOperationalKorhub((string) $sta, true),
                        'total' => $tot,
                        'afml' => $afmlSta,
                        'closed' => $cls,
                        'open' => $tot - $cls,
                        'rate' => $tot > 0 ? round(($cls / $tot) * 100, 1) : 0.0,
                    ];
                })->sortByDesc('total')->values()->all();

            $byAoc = $items->groupBy(fn ($i) => strtoupper(trim((string) ($i->operator_name ?: ($i->aoc ?: 'N/A')))))
                ->map(function ($group, $aoc) {
                    $tot = $group->count();
                    $cls = $group->where('status', 'Closed')->count();

                    return [
                        'aoc' => $aoc,
                        'total' => $tot,
                        'closed' => $cls,
                        'open' => $tot - $cls,
                        'rate' => $tot > 0 ? round(($cls / $tot) * 100, 1) : 0.0,
                    ];
                })->sortByDesc('total')->values()->all();

            $summaryData = [
                'total' => $total,
                'closed' => $closed,
                'open' => $open,
                'rate' => $rate,
                'planned' => $scheduledCount,
                'unplanned' => $unscheduledCount,
                'afml' => $afmlCount,
                'afmlClosed' => $afmlClosed,
                'afmlOpen' => $afmlOpen,
                'jobTypes' => $jobTypes,
                'docTypes' => $docTypes,
                'byKorhub' => array_values($byKorhub),
                'stationMatrix' => $stationMatrix,
                'docTypeMatrix' => $docTypeMatrix,
                'byStation' => $byStation,
                'byAoc' => $byAoc,
            ];
        }

        $heldCount = NsrdiLog::where('category', 'PAINTING')
            ->whereRaw("LOWER(TRIM(COALESCE(status, 'open'))) != 'closed'")
            ->where('is_submitted', false)
            ->whereRaw('DATE(COALESCE(plan_date, report_date)) < ?', [$activeDate])
            ->where(function ($missing) {
                $missing->where(function ($noCode) {
                    $noCode->whereRaw("TRIM(COALESCE(hold_reason_category, '')) IN ('', '-', '--', '---')")
                        ->whereRaw("TRIM(COALESCE(code_open, '')) IN ('', '-', '--', '---')");
                })->orWhere(function ($noRemark) {
                    $noRemark->whereRaw("TRIM(COALESCE(hold_remarks, '')) IN ('', '-', '--', '---')")
                        ->whereRaw("TRIM(COALESCE(reason_open, '')) IN ('', '-', '--', '---')");
                });
            })
            ->count();

        return view('livewire.modules.painting.daily-report', [
            'logs' => $logs,
            'summaryData' => $summaryData,
            'cutoffDate' => $activeDate,
            'heldCount' => $heldCount,
            'korhubOptions' => array_keys($korhubMap),
            'availableStations' => $availableStations,
        ])->layout('components.layouts.app', ['title' => 'Report of Aircraft Painting']);
    }
}

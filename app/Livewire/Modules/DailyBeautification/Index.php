<?php

namespace App\Livewire\Modules\DailyBeautification;

use App\Exports\DbiExport;
use App\Exports\SpecialistProjectExport;
use App\Livewire\Modules\AircraftCleaning\CleaningLog;
use App\Models\AircraftCleaning;
use App\Models\Airport;
use App\Models\CbmStation;
use App\Models\CmlLog;
use App\Models\WoLog;
use App\Services\Auth\RbacTierService;
use App\Services\Dbi\DbiRonAnalyzer;
use App\Support\CmlKind;
use App\Support\DocTypeNormalizer;
use App\Support\ManHours;
use Carbon\Carbon;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Fluent;
use Livewire\Attributes\Url;
use Maatwebsite\Excel\Facades\Excel;

class Index extends CleaningLog
{
    #[Url(as: 'view')]
    public string $mainTab = 'logs'; // 'logs' | 'ron'

    public string $sourceTab = 'all'; // 'all' | 'cml' | 'wo' | 'manual'

    public string $stationFilter = '';

    protected function type(): string
    {
        return 'DBI';
    }

    protected function title(): string
    {
        return 'DBI';
    }

    protected function subtitle(): string
    {
        return 'Log dan laporan DBI Cabin (ditarik otomatis dari CML, Daily Report WO, dan input manual).';
    }

    protected function accent(): string
    {
        return 'blue';
    }

    protected function section(): string
    {
        return 'Cabin Maintenance';
    }

    public function setMainTab(string $tab): void
    {
        $this->mainTab = in_array($tab, ['logs', 'ron'], true) ? $tab : 'logs';
        $this->resetPage();
    }

    public function setSourceTab(string $tab): void
    {
        $this->sourceTab = in_array($tab, ['all', 'cml', 'wo', 'manual'], true) ? $tab : 'all';
        $this->resetPage();
    }

    public function selectStation(string $station): void
    {
        $this->stationFilter = strtoupper(trim($station));
        $this->resetPage();
    }

    public function setDate(string $date): void
    {
        $this->dateFilter = trim($date);
        $this->resetPage();
    }

    public function setDateToday(): void
    {
        $this->dateFilter = now()->toDateString();
        $this->resetPage();
    }

    public function clearDateFilter(): void
    {
        $this->dateFilter = '';
        $this->resetPage();
    }

    public function updatingStationFilter(): void
    {
        $this->resetPage();
    }

    public function resetDbiFilters(): void
    {
        $this->search = '';
        $this->dateFilter = '';
        $this->statusFilter = '';
        $this->stationFilter = '';
        $this->sourceTab = 'all';
        $this->resetPage();
    }

    public function syncFromSources(): void
    {
        RbacTierService::authorizeWrite(auth()->user());

        $reclassified = Schema::hasTable('cml_logs') ? CmlKind::sync() : 0;
        $records = $this->collectUnifiedRecords();
        $cmlCount = $records->where('source', 'cml')->count();
        $woCount = $records->where('source', 'wo')->count();
        $manualCount = $records->where('source', 'manual')->count();

        $this->resetPage();
        $msg = "Data DBI disinkronkan: {$cmlCount} dari CML, {$woCount} dari Daily Report WO, {$manualCount} input manual";
        if ($reclassified > 0) {
            $msg .= " ({$reclassified} baris CML diklasifikasi ulang)";
        }
        $msg .= '.';

        $this->dispatch('notify', ['icon' => 'success', 'message' => $msg]);
    }

    public function exportExcel()
    {
        $filtered = $this->filterRecords($this->collectUnifiedRecords());

        return Excel::download(
            new DbiExport($filtered),
            'DBI Export '.date('Y-m-d').'.xlsx',
            \Maatwebsite\Excel\Excel::XLSX,
            SpecialistProjectExport::XLSX_HEADERS
        );
    }

    public function render()
    {
        $allRecords = $this->collectUnifiedRecords();
        $afterSearchAndDate = $this->applyDimensionFilters($allRecords, true, false, false);
        $afterSource = $this->applyDimensionFilters($afterSearchAndDate, false, true, false);

        $sourceCounts = [
            'all' => $afterSearchAndDate->count(),
            'cml' => $afterSearchAndDate->where('source', 'cml')->count(),
            'wo' => $afterSearchAndDate->where('source', 'wo')->count(),
            'manual' => $afterSearchAndDate->where('source', 'manual')->count(),
        ];

        $counts = [
            '' => $afterSource->count(),
            'Open' => $afterSource->where('status', 'Open')->count(),
            'Closed' => $afterSource->where('status', 'Closed')->count(),
        ];

        $filtered = $this->applyDimensionFilters($afterSource, false, false, true)->values();

        $page = max(1, (int) $this->getPage());
        $perPage = max(1, (int) ($this->perPage ?: 25));
        $pagedItems = $filtered->forPage($page, $perPage)->values();

        $cleanings = new LengthAwarePaginator(
            $pagedItems,
            $filtered->count(),
            $perPage,
            $page,
            [
                'path' => LengthAwarePaginator::resolveCurrentPath(),
                'pageName' => 'page',
            ]
        );

        $stationList = $allRecords
            ->pluck('station')
            ->filter(static fn (mixed $s): bool => is_string($s) && $s !== '' && $s !== '-')
            ->unique()
            ->sort()
            ->values()
            ->all();

        $masterStations = $this->allowedStations() ?? Airport::orderBy('kode')->pluck('kode')->all();

        $ronData = app(DbiRonAnalyzer::class)->analyze(
            $allRecords,
            $this->stationFilter,
            (string) $this->dateFilter,
            (string) $this->search
        );

        $ronPagedItems = $ronData['ron_rows']->forPage($page, $perPage)->values();
        $ronRows = new LengthAwarePaginator(
            $ronPagedItems,
            $ronData['ron_rows']->count(),
            $perPage,
            $page,
            [
                'path' => LengthAwarePaginator::resolveCurrentPath(),
                'pageName' => 'page',
            ]
        );

        return view('livewire.modules.daily-beautification.index', [
            'cleanings' => $cleanings,
            'counts' => $counts,
            'sourceCounts' => $sourceCounts,
            'dbiStationOptions' => $stationList,
            'stationOptions' => $masterStations,
            'ronSummary' => $ronData['summary'],
            'ronStationCounts' => $ronData['station_counts'],
            'ronDailyRecap' => $ronData['daily_recap'],
            'ronRows' => $ronRows,
            'meta' => [
                'title' => $this->title(),
                'subtitle' => $this->subtitle(),
                'teamLabel' => $this->teamLabel(),
                'accent' => $this->accent(),
                'section' => $this->section(),
            ],
            'shifts' => self::SHIFTS,
        ])->layout('components.layouts.app', ['title' => $this->title()]);
    }

    /**
     * Gather DBI logs across CML (`cml_logs`), Daily Report/WO (`wo_logs`), and manual DBI entries (`aircraft_cleanings`).
     *
     * @return Collection<int, Fluent<string, mixed>>
     */
    private function collectUnifiedRecords(): Collection
    {
        $items = collect();
        $allowed = CbmStation::operationalStationsForUser(auth()->user());
        $seenCmlKeys = [];

        // 1. CML & Daily Report DBI rows in cml_logs
        if (Schema::hasTable('cml_logs')) {
            $cmlQuery = CmlLog::query()
                ->where(function ($q) {
                    $q->where('kind', CmlKind::DBI)
                        ->orWhereRaw("UPPER(TRIM(COALESCE(task_type, ''))) = 'DBI'")
                        ->orWhereRaw("UPPER(COALESCE(description, '')) LIKE '%BEAUTIFICATION%'")
                        ->orWhereRaw("UPPER(COALESCE(description, '')) LIKE '%DBI%'");
                });
            CbmStation::applyOperationalStationScope($cmlQuery, auth()->user(), 'station');

            $cmlRows = $cmlQuery
                ->orderByDesc('date')
                ->orderByDesc('id')
                ->get();

            foreach ($cmlRows as $c) {
                if (CmlKind::detect($c->description, $c->task_type) !== CmlKind::DBI && strtoupper((string) $c->kind) !== CmlKind::DBI) {
                    continue;
                }

                $sta = strtoupper(trim((string) ($c->station ?? '')));
                if ($allowed !== null && $sta !== '' && ! in_array($sta, $allowed, true)) {
                    continue;
                }

                $dateStr = $c->date ? Carbon::parse($c->date)->format('Y-m-d') : '';
                $normReg = strtoupper(trim((string) $c->aircraft_registration));
                $normDoc = strtoupper(trim((string) ($c->no_doc ?? '')));
                if ($dateStr !== '' && $normReg !== '' && $normDoc !== '') {
                    $seenCmlKeys["{$dateStr}|{$normReg}|{$normDoc}"] = true;
                }

                $techs = collect([$c->mp1, $c->mp2, $c->mp3, $c->mp4, $c->mp5])
                    ->map(static fn (mixed $v): string => trim((string) $v))
                    ->filter()
                    ->values()
                    ->all();

                $isClosed = in_array(strtolower(trim((string) $c->status)), ['closed', 'close', 'done', 'completed', 'selesai'], true);
                $docType = DocTypeNormalizer::normalize($c->doc_type ?: 'CML');

                $items->push(new Fluent([
                    'uid' => 'cml-'.$c->id,
                    'id' => (int) $c->id,
                    'source' => 'cml',
                    'source_label' => 'CML / Daily Report',
                    'is_manual' => false,
                    'aircraft_registration' => $normReg ?: '-',
                    'doc_type' => $docType ?: 'CML',
                    'ref_no' => $c->no_doc ?: null,
                    'date' => $dateStr,
                    'date_display' => $dateStr !== '' ? Carbon::parse($dateStr)->format('d M Y') : '-',
                    'station' => $sta !== '' ? $sta : '-',
                    'shift' => trim((string) ($c->shift ?? '')) ?: '-',
                    'operator' => trim((string) ($c->operator ?? '')) ?: '-',
                    'remarks' => trim((string) ($c->description ?? '')) ?: '-',
                    'status' => $isClosed ? 'Closed' : 'Open',
                    'start_display' => ManHours::clockText($c->start_perform) ?? '-',
                    'finish_display' => ManHours::clockText($c->finish_perform) ?? '-',
                    'man_power' => $c->man_power !== null ? (int) $c->man_power : (count($techs) > 0 ? count($techs) : null),
                    'man_hour' => $c->man_hour !== null ? round((float) $c->man_hour, 2) : null,
                    'technicians_display' => $techs !== [] ? implode(', ', $techs) : '-',
                ]));
            }
        }

        // 2. Daily Report / WO rows mentioning DBI / Beautification Inspection
        if (Schema::hasTable('wo_logs')) {
            $woRows = WoLog::query()
                ->where(function ($q) {
                    $q->whereRaw("UPPER(COALESCE(description, '')) LIKE '%BEAUTIFICATION%'")
                        ->orWhereRaw("UPPER(COALESCE(description, '')) LIKE '%DBI%'")
                        ->orWhereRaw("UPPER(COALESCE(task_card_description, '')) LIKE '%BEAUTIFICATION%'")
                        ->orWhereRaw("UPPER(COALESCE(task_card_description, '')) LIKE '%DBI%'");
                })
                ->orderByDesc('date')
                ->orderByDesc('id')
                ->get();

            foreach ($woRows as $w) {
                $descText = trim((string) ($w->description ?: ($w->task_card_description ?? '')));
                $tcText = trim((string) ($w->task_card_description ?? ''));
                if (preg_match('/\bDBI\b|BEAUTIFICATION/i', $descText.' '.$tcText) !== 1) {
                    continue;
                }

                $sta = strtoupper(trim((string) ($w->act_station ?: ($w->plan_station ?? ''))));
                if ($allowed !== null && $sta !== '' && ! in_array($sta, $allowed, true)) {
                    continue;
                }

                $dateStr = $w->date ? Carbon::parse($w->date)->format('Y-m-d') : '';
                $normReg = strtoupper(trim((string) $w->aircraft_registration));
                $normDoc = strtoupper(trim((string) ($w->wo_number ?? '')));
                if ($dateStr !== '' && $normReg !== '' && $normDoc !== '' && isset($seenCmlKeys["{$dateStr}|{$normReg}|{$normDoc}"])) {
                    continue;
                }

                $isClosed = in_array(strtolower(trim((string) $w->status)), ['closed', 'close', 'done', 'completed', 'selesai'], true);

                $items->push(new Fluent([
                    'uid' => 'wo-'.$w->id,
                    'id' => (int) $w->id,
                    'source' => 'wo',
                    'source_label' => 'Daily Report (WO)',
                    'is_manual' => false,
                    'aircraft_registration' => $normReg ?: '-',
                    'doc_type' => 'WO',
                    'ref_no' => $w->wo_number ?: ($w->task_card ?: null),
                    'date' => $dateStr,
                    'date_display' => $dateStr !== '' ? Carbon::parse($dateStr)->format('d M Y') : '-',
                    'station' => $sta !== '' ? $sta : '-',
                    'shift' => '-',
                    'operator' => trim((string) ($w->operator ?? '')) ?: '-',
                    'remarks' => $descText !== '' ? $descText : '-',
                    'status' => $isClosed ? 'Closed' : 'Open',
                    'start_display' => '-',
                    'finish_display' => '-',
                    'man_power' => $w->man_power !== null ? (int) $w->man_power : null,
                    'man_hour' => $w->man_hour !== null ? round((float) $w->man_hour, 2) : null,
                    'technicians_display' => '-',
                ]));
            }
        }

        // 3. Manual / AircraftCleaning DBI entries
        $manualRows = $this->scopedQuery()
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->get();

        foreach ($manualRows as $m) {
            $dateStr = $m->date ? Carbon::parse($m->date)->format('Y-m-d') : '';
            $docType = DocTypeNormalizer::normalize($m->doc_type) ?: 'DBI';
            $isClosed = in_array($m->status, ['Closed', 'Selesai'], true);

            $items->push(new Fluent([
                'uid' => 'manual-'.$m->id,
                'id' => (int) $m->id,
                'source' => 'manual',
                'source_label' => 'Input Manual',
                'is_manual' => true,
                'aircraft_registration' => strtoupper(trim((string) $m->aircraft_registration)) ?: '-',
                'doc_type' => $docType,
                'ref_no' => $m->ref_no ?: null,
                'date' => $dateStr,
                'date_display' => $dateStr !== '' ? Carbon::parse($dateStr)->format('d M Y') : '-',
                'station' => strtoupper(trim((string) ($m->station ?? ''))) ?: '-',
                'shift' => trim((string) ($m->shift ?? '')) ?: '-',
                'operator' => trim((string) ($m->operator ?? '')) ?: '-',
                'remarks' => trim((string) ($m->remarks ?? '')) ?: '-',
                'status' => $isClosed ? 'Closed' : 'Open',
                'start_display' => $m->start_at ? Carbon::parse($m->start_at)->format('H:i') : '-',
                'finish_display' => $m->end_at ? Carbon::parse($m->end_at)->format('H:i') : '-',
                'man_power' => null,
                'man_hour' => null,
                'technicians_display' => trim((string) ($m->operator ?? '')) ?: '-',
            ]));
        }

        return $items->sortByDesc(static fn (Fluent $item): array => [
            (string) ($item->date ?? ''),
            (int) ($item->id ?? 0),
        ])->values();
    }

    /**
     * @param  Collection<int, Fluent<string, mixed>>  $records
     * @return Collection<int, Fluent<string, mixed>>
     */
    private function filterRecords(Collection $records): Collection
    {
        return $this->applyDimensionFilters($records, true, true, true);
    }

    /**
     * @param  Collection<int, Fluent<string, mixed>>  $records
     * @return Collection<int, Fluent<string, mixed>>
     */
    private function applyDimensionFilters(
        Collection $records,
        bool $applyDimFilters,
        bool $applySourceTab,
        bool $applyStatusFilter
    ): Collection {
        $q = strtolower(trim((string) $this->search));
        $staFilter = strtoupper(trim($this->stationFilter));
        $dateFilter = trim((string) $this->dateFilter);

        return $records->filter(function (Fluent $item) use ($applyDimFilters, $applySourceTab, $applyStatusFilter, $q, $staFilter, $dateFilter): bool {
            if ($applyDimFilters) {
                if ($dateFilter !== '' && (string) $item->date !== $dateFilter) {
                    return false;
                }
                if ($staFilter !== '' && strtoupper((string) $item->station) !== $staFilter) {
                    return false;
                }
                if ($q !== '') {
                    $haystack = strtolower(implode(' ', [
                        (string) $item->aircraft_registration,
                        (string) $item->doc_type,
                        (string) $item->ref_no,
                        (string) $item->station,
                        (string) $item->shift,
                        (string) $item->operator,
                        (string) $item->technicians_display,
                        (string) $item->remarks,
                        (string) $item->source_label,
                    ]));
                    if (! str_contains($haystack, $q)) {
                        return false;
                    }
                }
            }

            if ($applySourceTab && $this->sourceTab !== 'all' && (string) $item->source !== $this->sourceTab) {
                return false;
            }

            if ($applyStatusFilter && $this->statusFilter !== '' && (string) $item->status !== $this->statusFilter) {
                return false;
            }

            return true;
        })->values();
    }
}

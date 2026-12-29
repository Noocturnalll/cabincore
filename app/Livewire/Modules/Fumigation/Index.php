<?php

namespace App\Livewire\Modules\Fumigation;

use App\Models\Aircraft;
use App\Models\Airport;
use App\Models\CbmStation;
use App\Models\FumigationWo;
use App\Services\Auth\ModulePermissionService;
use App\Services\Auth\RbacTierService;
use App\Services\Fumigation\FumigationMonitoringService;
use App\Services\Fumigation\FumigationWoSyncService;
use App\Services\Master\MasterSettings;
use App\Support\DocNoNormalizer;
use App\Support\ScrollPaginator;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    #[Url(as: 'tab')]
    public string $activeTab = 'wo'; // 'wo' | 'monitoring' | 'calendar'

    public int $calendarYear = 0;

    public int $calendarMonth = 0;

    public string $selectedCalendarDate = '';

    #[Url]
    public string $search = '';

    #[Url]
    public string $stationFilter = '';

    #[Url]
    public string $sourceFilter = '';

    #[Url(as: 'status')]
    public string $statusFilter = '';

    #[Url(as: 'aoc')]
    public string $aocFilter = '';

    #[Url(as: 'from')]
    public string $dateFrom = '';

    #[Url(as: 'to')]
    public string $dateTo = '';

    #[Url(as: 'airline')]
    public string $airlineFilter = '';

    #[Url(as: 'mstat')]
    public string $monitoringStatusFilter = '';

    #[Url(as: 'mfrom')]
    public string $monitoringDateFrom = '';

    #[Url(as: 'mto')]
    public string $monitoringDateTo = '';

    #[Url(as: 'mdatefield')]
    public string $monitoringDateField = 'next_due';

    public string $monitoringAcStatusFilter = 'Aktif';

    public string $monitoringSearch = '';

    public bool $showModal = false;

    #[Locked]
    public ?int $editingId = null;

    // Form attributes for manual entry / editing
    public string $wo_number = '';

    public string $aircraft_registration = '';

    public string $date = '';

    public string $station = 'CGK';

    public string $chemical_used = 'Permethrin 10%';

    public string $dosage = '';

    public string $performed_by = '';

    public string $description = 'Fumigasi Cockpit & Cabin Area';

    public string $status = 'Closed';

    public string $remarks = '';

    public function mount(FumigationWoSyncService $syncService): void
    {
        $now = now();
        $this->date = $now->toDateString();
        $this->calendarYear = $now->year;
        $this->calendarMonth = $now->month;
        if (! in_array($this->activeTab, ['wo', 'monitoring', 'calendar'], true)) {
            $this->activeTab = 'wo';
        }

        $fp = $this->syncFingerprint();
        if (Cache::get('fumigation:wo_sync_fp') !== $fp) {
            $syncService->syncAllFromWoLogs();
            Cache::put('fumigation:wo_sync_fp', $this->syncFingerprint(), now()->addHours(6));
        }
    }

    private function syncFingerprint(): string
    {
        $woSig = DB::table('wo_logs')
            ->selectRaw('COUNT(*) as c, MAX(id) as m, MAX(updated_at) as u')
            ->first();
        $fumiSig = DB::table('fumigation_wos')
            ->selectRaw('COUNT(*) as c, MAX(updated_at) as u')
            ->first();

        return md5(json_encode([
            DB::connection()->getDatabaseName(),
            $woSig?->c ?? 0,
            $woSig?->m ?? 0,
            $woSig?->u ?? '',
            $fumiSig?->c ?? 0,
            $fumiSig?->u ?? '',
        ]));
    }

    public function setTab(string $tab): void
    {
        $this->activeTab = in_array($tab, ['wo', 'monitoring', 'calendar'], true) ? $tab : 'wo';
        $this->resetPage();
    }

    public function prevCalendarMonth(): void
    {
        $cursor = $this->calendarCursor()->subMonthNoOverflow();
        $this->calendarYear = $cursor->year;
        $this->calendarMonth = $cursor->month;
        $this->selectedCalendarDate = '';
    }

    public function nextCalendarMonth(): void
    {
        $cursor = $this->calendarCursor()->addMonthNoOverflow();
        $this->calendarYear = $cursor->year;
        $this->calendarMonth = $cursor->month;
        $this->selectedCalendarDate = '';
    }

    public function goToCalendarToday(): void
    {
        $today = now();
        $this->calendarYear = $today->year;
        $this->calendarMonth = $today->month;
        $this->selectedCalendarDate = $today->toDateString();
    }

    public function selectCalendarDate(string $date): void
    {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) !== 1) {
            return;
        }

        try {
            $parsed = Carbon::createFromFormat('Y-m-d', $date);
        } catch (\Throwable) {
            return;
        }

        if (! $parsed || $parsed->toDateString() !== $date) {
            return;
        }

        $this->calendarYear = $parsed->year;
        $this->calendarMonth = $parsed->month;
        $this->selectedCalendarDate = $date;
    }

    private function calendarCursor(): Carbon
    {
        $year = $this->calendarYear >= 2000 && $this->calendarYear <= 2100 ? $this->calendarYear : now()->year;
        $month = $this->calendarMonth >= 1 && $this->calendarMonth <= 12 ? $this->calendarMonth : now()->month;

        return Carbon::create($year, $month, 1)->startOfDay();
    }

    public function setAirlineFilter(string $code): void
    {
        $clean = strtoupper(trim($code));
        $this->airlineFilter = ($clean !== '' && array_key_exists($clean, FumigationMonitoringService::AIRLINE_INTERVALS))
            ? $clean
            : '';
        $this->resetPage();
    }

    public function updatingMonitoringSearch(): void
    {
        $this->resetPage();
    }

    public function updatingMonitoringStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatingMonitoringDateFrom(): void
    {
        $this->resetPage();
    }

    public function updatingMonitoringDateTo(): void
    {
        $this->resetPage();
    }

    public function updatingMonitoringDateField(): void
    {
        $this->resetPage();
    }

    public function updatingMonitoringAcStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatingAirlineFilter(): void
    {
        $this->resetPage();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStationFilter(): void
    {
        $this->resetPage();
    }

    public function updatedSourceFilter(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatedAocFilter(): void
    {
        $this->resetPage();
    }

    public function setAocFilter(string $code): void
    {
        $clean = strtoupper(trim($code));
        $this->aocFilter = ($this->aocFilter === $clean) ? '' : $clean;
        $this->resetPage();
    }

    public function updatedDateFrom(): void
    {
        $this->resetPage();
    }

    public function updatedDateTo(): void
    {
        $this->resetPage();
    }

    public function resetWoFilters(): void
    {
        $this->search = '';
        $this->stationFilter = '';
        $this->sourceFilter = '';
        $this->statusFilter = '';
        $this->aocFilter = '';
        $this->dateFrom = '';
        $this->dateTo = '';
        $this->resetPage();
    }

    public function resetMonitoringFilters(): void
    {
        $this->monitoringSearch = '';
        $this->monitoringStatusFilter = '';
        $this->monitoringAcStatusFilter = 'Aktif';
        $this->airlineFilter = '';
        $this->monitoringDateFrom = '';
        $this->monitoringDateTo = '';
        $this->monitoringDateField = 'next_due';
        $this->resetPage();
    }

    private function normalizeDateFilter(string $value): ?string
    {
        $clean = trim($value);
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $clean) !== 1) {
            return null;
        }

        try {
            $parsed = Carbon::createFromFormat('Y-m-d', $clean);
        } catch (\Throwable) {
            return null;
        }

        return ($parsed && $parsed->toDateString() === $clean) ? $clean : null;
    }

    public function syncFromWoLogs(FumigationWoSyncService $syncService): void
    {
        $this->authorizeManage();

        $result = $syncService->syncAllFromWoLogs();
        Cache::put('fumigation:wo_sync_fp', $this->syncFingerprint(), now()->addHours(6));
        $this->resetPage();

        $removedSuffix = ($result['removed'] ?? 0) > 0
            ? ", {$result['removed']} data non-fumigasi dibersihkan"
            : '';

        session()->flash(
            'message',
            "Sinkronisasi selesai: {$result['scanned']} WO diperiksa, {$result['created']} data baru ditambahkan, {$result['updated']} data diperbarui{$removedSuffix}."
        );
    }

    public function openCreateModal(?string $aircraftRegistration = null, ?string $suggestedDate = null): void
    {
        $this->authorizeManage();

        $this->resetValidation();
        $this->editingId = null;
        $this->reset(['wo_number', 'aircraft_registration', 'dosage', 'performed_by', 'remarks']);
        if ($aircraftRegistration !== null && trim($aircraftRegistration) !== '') {
            $this->aircraft_registration = strtoupper(trim($aircraftRegistration));
        }
        $this->chemical_used = 'Permethrin 10%';
        $this->description = 'Fumigasi Cockpit & Cabin Area';
        $this->status = 'Closed';
        $this->date = ($suggestedDate !== null && preg_match('/^\d{4}-\d{2}-\d{2}$/', $suggestedDate) === 1)
            ? $suggestedDate
            : now()->toDateString();
        $allowedStations = CbmStation::operationalStationsForUser(auth()->user());
        $this->station = ($allowedStations !== null && ! empty($allowedStations)) ? $allowedStations[0] : 'CGK';
        $this->showModal = true;
    }

    public function openEditModal(int $id): void
    {
        $this->authorizeManage();

        $record = FumigationWo::findOrFail($id);
        $allowedStations = CbmStation::operationalStationsForUser(auth()->user());
        $recordStation = strtoupper(trim((string) $record->station));
        if ($allowedStations !== null && ! in_array($recordStation, $allowedStations, true)) {
            abort(403, 'Station berada di luar cakupan wilayah Anda.');
        }

        $this->resetValidation();
        $this->editingId = $record->id;
        $this->wo_number = (string) $record->wo_number;
        $this->aircraft_registration = (string) $record->aircraft_registration;
        $this->date = $record->date?->toDateString() ?? now()->toDateString();
        $this->station = $recordStation !== '' ? $recordStation : 'CGK';
        $this->chemical_used = (string) ($record->chemical_used ?? '');
        $this->dosage = (string) ($record->dosage ?? '');
        $this->performed_by = (string) ($record->performed_by ?? '');
        $this->description = (string) ($record->description ?? '');
        $this->status = (string) ($record->status ?: 'Open');
        $this->remarks = (string) ($record->remarks ?? '');
        $this->showModal = true;
    }

    public function closeModal(): void
    {
        $this->showModal = false;
        $this->editingId = null;
        $this->resetValidation();
    }

    public function save(): void
    {
        $this->authorizeManage();
        $this->wo_number = DocNoNormalizer::normalizeOrEmpty($this->wo_number);

        $allowedStations = CbmStation::operationalStationsForUser(auth()->user());

        $this->validate([
            'wo_number' => 'required|string|max:64',
            'aircraft_registration' => 'required|string|max:32',
            'date' => 'required|date',
            'station' => 'required|string|max:10',
            'status' => ['required', 'string', Rule::in(['Open', 'In Progress', 'Closed'])],
            'description' => 'nullable|string|max:1000',
        ]);

        $cleanStation = strtoupper(trim($this->station));
        if ($allowedStations !== null && ! in_array($cleanStation, $allowedStations, true)) {
            $this->addError('station', 'Station berada di luar cakupan wilayah Anda.');

            return;
        }

        $cleanReg = strtoupper(trim($this->aircraft_registration));
        $resolvedAoc = app(FumigationMonitoringService::class)->resolveAirlineCode($cleanReg, null);

        $payload = [
            'wo_number' => FumigationWo::normalizeWoNumber($this->wo_number) ?? strtoupper(trim($this->wo_number)),
            'aircraft_registration' => $cleanReg,
            'date' => $this->date,
            'station' => $cleanStation,
            'chemical_used' => trim($this->chemical_used) ?: null,
            'dosage' => trim($this->dosage) ?: null,
            'performed_by' => trim($this->performed_by) ?: null,
            'description' => trim($this->description) ?: 'Fumigasi Cockpit & Cabin Area',
            'remarks' => trim($this->remarks) ?: null,
            'status' => $this->status,
        ];

        if ($this->editingId !== null) {
            $record = FumigationWo::findOrFail($this->editingId);
            $recordStation = strtoupper(trim((string) $record->station));
            if ($allowedStations !== null && ! in_array($recordStation, $allowedStations, true)) {
                abort(403, 'Station berada di luar cakupan wilayah Anda.');
            }

            if ($resolvedAoc !== null) {
                $payload['operator'] = $resolvedAoc;
            }

            $record->update($payload);
            $this->closeModal();
            session()->flash('message', 'Catatan WO Fumigasi berhasil diperbarui.');

            return;
        }

        if ($resolvedAoc !== null) {
            $payload['operator'] = $resolvedAoc;
        }

        FumigationWo::create($payload + [
            'source' => 'Manual Record',
        ]);

        $this->closeModal();
        session()->flash('message', 'Catatan pengerjaan WO Fumigasi berhasil disimpan.');
    }

    private function authorizeManage(): void
    {
        $user = auth()->user();
        RbacTierService::authorizeWrite($user);
        ModulePermissionService::authorizeManage($user, 'fumigation');
    }

    public function render()
    {
        $user = auth()->user();

        $validDateFrom = $this->normalizeDateFilter($this->dateFrom);
        $validDateTo = $this->normalizeDateFilter($this->dateTo);
        if ($validDateFrom !== null && $validDateTo !== null && $validDateFrom > $validDateTo) {
            [$validDateFrom, $validDateTo] = [$validDateTo, $validDateFrom];
        }

        $monitoringService = app(FumigationMonitoringService::class);
        $intervals = FumigationMonitoringService::AIRLINE_INTERVALS;

        $aircraftAocMap = [];
        foreach (Aircraft::query()->with('aoc')->get(['id', 'registration', 'maskapai', 'aoc_id']) as $ac) {
            $regKey = strtoupper(trim((string) $ac->registration));
            if ($regKey === '') {
                continue;
            }
            $rawMask = trim((string) ($ac->aoc?->code ?: $ac->maskapai ?: ''));
            $code = $monitoringService->resolveAirlineCode($regKey, $rawMask);
            if ($code !== null) {
                $aircraftAocMap[$regKey] = $code;
            }
        }

        $resolveRowAoc = function (object $row) use ($aircraftAocMap, $monitoringService, $intervals): array {
            $reg = strtoupper(trim((string) ($row->aircraft_registration ?? '')));
            $rawOp = strtoupper(trim((string) ($row->operator ?? '')));
            $code = $aircraftAocMap[$reg]
                ?? $monitoringService->resolveAirlineCode($reg, $rawOp)
                ?? ($rawOp !== '' ? $rawOp : 'OTHER');

            $name = $intervals[$code]['name'] ?? ($code === 'OTHER' ? 'Lainnya' : $code);

            return ['code' => $code, 'name' => $name];
        };

        $summaryBase = FumigationWo::query()
            ->when($this->stationFilter !== '', fn ($q) => $q->where('station', $this->stationFilter))
            ->when($validDateFrom !== null, fn ($q) => $q->whereDate('date', '>=', $validDateFrom))
            ->when($validDateTo !== null, fn ($q) => $q->whereDate('date', '<=', $validDateTo));
        CbmStation::applyOperationalStationScope($summaryBase, $user, 'station');

        $scopedWoRows = $summaryBase->get(['id', 'aircraft_registration', 'operator', 'source', 'status']);

        $aocBreakdownMap = [];
        foreach ($intervals as $code => $info) {
            $aocBreakdownMap[$code] = [
                'code' => $code,
                'name' => $info['name'],
                'total' => 0,
                'dja_wo' => 0,
                'unplanned_wo' => 0,
                'manual' => 0,
                'open' => 0,
                'closed' => 0,
                'closed_pct' => 0.0,
            ];
        }

        $activeAocFilter = strtoupper(trim($this->aocFilter));
        $rowAocMap = [];
        $matchingAocIds = [];

        $summary = [
            'total' => 0,
            'dja_wo' => 0,
            'unplanned_wo' => 0,
            'manual' => 0,
            'open' => 0,
            'closed' => 0,
        ];

        foreach ($scopedWoRows as $row) {
            $aocInfo = $resolveRowAoc($row);
            $code = $aocInfo['code'];
            $rowAocMap[(int) $row->id] = $aocInfo;

            if (! isset($aocBreakdownMap[$code])) {
                $aocBreakdownMap[$code] = [
                    'code' => $code,
                    'name' => $aocInfo['name'],
                    'total' => 0,
                    'dja_wo' => 0,
                    'unplanned_wo' => 0,
                    'manual' => 0,
                    'open' => 0,
                    'closed' => 0,
                    'closed_pct' => 0.0,
                ];
            }

            $src = (string) ($row->source ?? '');
            $st = strtolower(trim((string) ($row->status ?: 'open')));

            $aocBreakdownMap[$code]['total']++;
            if ($src === 'DJA WO') {
                $aocBreakdownMap[$code]['dja_wo']++;
            } elseif ($src === 'Unplanned WO') {
                $aocBreakdownMap[$code]['unplanned_wo']++;
            } elseif ($src === 'Manual Record') {
                $aocBreakdownMap[$code]['manual']++;
            }

            if ($st === 'closed') {
                $aocBreakdownMap[$code]['closed']++;
            } else {
                $aocBreakdownMap[$code]['open']++;
            }

            if ($activeAocFilter !== '' && $code !== $activeAocFilter) {
                continue;
            }

            $matchingAocIds[] = (int) $row->id;
            $summary['total']++;
            if ($src === 'DJA WO') {
                $summary['dja_wo']++;
            } elseif ($src === 'Unplanned WO') {
                $summary['unplanned_wo']++;
            } elseif ($src === 'Manual Record') {
                $summary['manual']++;
            }

            if ($st === 'closed') {
                $summary['closed']++;
            } else {
                $summary['open']++;
            }
        }

        foreach ($aocBreakdownMap as $code => $entry) {
            $aocBreakdownMap[$code]['closed_pct'] = $entry['total'] > 0
                ? round(($entry['closed'] / $entry['total']) * 100, 1)
                : 0.0;
        }

        $aocBreakdown = collect($aocBreakdownMap)
            ->sortByDesc('total')
            ->values()
            ->all();

        $query = FumigationWo::query()
            ->when($this->stationFilter !== '', fn ($q) => $q->where('station', $this->stationFilter))
            ->when($this->sourceFilter !== '', fn ($q) => $q->where('source', $this->sourceFilter))
            ->when($this->statusFilter !== '', fn ($q) => $q->whereRaw("LOWER(COALESCE(status, 'open')) = ?", [strtolower($this->statusFilter)]))
            ->when($validDateFrom !== null, fn ($q) => $q->whereDate('date', '>=', $validDateFrom))
            ->when($validDateTo !== null, fn ($q) => $q->whereDate('date', '<=', $validDateTo))
            ->when($activeAocFilter !== '', function ($q) use ($matchingAocIds): void {
                if ($matchingAocIds === []) {
                    $q->whereRaw('1 = 0');
                } else {
                    $q->whereIn('id', $matchingAocIds);
                }
            })
            ->when(trim($this->search) !== '', function ($q): void {
                $term = '%'.trim($this->search).'%';
                $q->where(function ($sq) use ($term): void {
                    $sq->where('wo_number', 'like', $term)
                        ->orWhere('aircraft_registration', 'like', $term)
                        ->orWhere('operator', 'like', $term)
                        ->orWhere('performed_by', 'like', $term)
                        ->orWhere('chemical_used', 'like', $term)
                        ->orWhere('description', 'like', $term)
                        ->orWhere('remarks', 'like', $term)
                        ->orWhere('source', 'like', $term)
                        ->orWhere('status', 'like', $term);
                });
            });
        CbmStation::applyOperationalStationScope($query, $user, 'station');

        $records = $query
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->scrollPaginate(25);

        $stations = Airport::where('status', 'Aktif')->orderBy('kode')->get(['kode', 'kota']);
        $chemicals = app(MasterSettings::class)->labels('fumigation_chemical', ['Permethrin 10%']);
        $canManage = ModulePermissionService::canManage($user, 'fumigation');
        $validMonDateFrom = $this->normalizeDateFilter($this->monitoringDateFrom);
        $validMonDateTo = $this->normalizeDateFilter($this->monitoringDateTo);
        if ($validMonDateFrom !== null && $validMonDateTo !== null && $validMonDateFrom > $validMonDateTo) {
            [$validMonDateFrom, $validMonDateTo] = [$validMonDateTo, $validMonDateFrom];
        }
        $monDateField = in_array($this->monitoringDateField, ['next_due', 'last_date'], true)
            ? $this->monitoringDateField
            : 'next_due';

        $monitoring = $monitoringService->buildMonitoring([
            'airline' => $this->airlineFilter,
            'status' => $this->monitoringStatusFilter,
            'ac_status' => $this->monitoringAcStatusFilter,
            'search' => $this->monitoringSearch,
            'date_from' => $validMonDateFrom ?? '',
            'date_to' => $validMonDateTo ?? '',
            'date_field' => $monDateField,
        ]);

        $monitoringRows = ScrollPaginator::fromCollection($monitoring['rows'], 25);

        $calendarSource = ($validMonDateFrom !== null || $validMonDateTo !== null)
            ? $monitoringService->buildMonitoring([
                'airline' => $this->airlineFilter,
                'ac_status' => $this->monitoringAcStatusFilter,
            ])['rows']
            : $monitoring['rows'];

        $calendarData = $this->buildCalendarData($calendarSource);

        return view('livewire.modules.fumigation.index', [
            'records' => $records,
            'stations' => $stations,
            'chemicals' => $chemicals,
            'summary' => $summary,
            'canManage' => $canManage,
            'monitoringRows' => $monitoringRows,
            'monitoringSummary' => $monitoring['summary'],
            'airlineCounts' => $monitoring['airline_counts'],
            'monitoringAocBreakdown' => $monitoring['aoc_breakdown'] ?? [],
            'airlineIntervals' => $monitoring['intervals'],
            'aocBreakdown' => $aocBreakdown,
            'rowAocMap' => $rowAocMap,
            'calendarWeeks' => $calendarData['weeks'],
            'calendarMonthLabel' => $calendarData['month_label'],
            'activeSelectedDate' => $calendarData['selected_date'],
            'selectedDateItems' => $calendarData['selected_items'],
            'upcomingSuggestions' => $calendarData['upcoming_suggestions'],
            'overdueRows' => $calendarData['overdue_rows'],
            'monthDueDates' => $calendarData['month_due_dates'],
        ])->layout('components.layouts.app', ['title' => 'Fumigasi Cabin & Cockpit']);
    }

    /**
     * Build monthly Schedule Calendar grid and upcoming due-date suggestions from monitoring rows.
     *
     * @param  \Illuminate\Support\Collection<int, array<string, mixed>>  $rows
     * @return array<string, mixed>
     */
    private function buildCalendarData($rows): array
    {
        $today = now()->startOfDay();
        $todayStr = $today->toDateString();
        $cursor = $this->calendarCursor();
        $monthStart = $cursor->copy()->startOfMonth();
        $monthEnd = $cursor->copy()->endOfMonth();
        $monthKey = $monthStart->format('Y-m');

        $dueByDate = [];
        $upcomingSuggestions = [];
        $overdueRows = [];

        foreach ($rows as $row) {
            $dueDate = $row['next_due_date'] ?? null;
            if (! is_string($dueDate) || $dueDate === '') {
                continue;
            }

            $dueByDate[$dueDate][] = $row;

            $days = $row['days_remaining'] ?? null;
            if ($days !== null && $days >= 0 && $days <= 14) {
                $upcomingSuggestions[] = $row;
            } elseif ($days !== null && $days < 0) {
                $overdueRows[] = $row;
            }
        }

        usort($upcomingSuggestions, fn (array $a, array $b): int => ($a['days_remaining'] ?? 999) <=> ($b['days_remaining'] ?? 999));
        usort($overdueRows, fn (array $a, array $b): int => ($a['days_remaining'] ?? 0) <=> ($b['days_remaining'] ?? 0));

        $monthDueDates = [];
        foreach (array_keys($dueByDate) as $d) {
            if (str_starts_with($d, $monthKey.'-')) {
                $monthDueDates[] = $d;
            }
        }
        sort($monthDueDates);

        $selectedDate = $this->selectedCalendarDate;
        if ($selectedDate === '' || ! str_starts_with($selectedDate, $monthKey.'-')) {
            $firstUpcomingInMonth = null;
            foreach ($monthDueDates as $d) {
                if ($d >= $todayStr) {
                    $firstUpcomingInMonth = $d;
                    break;
                }
            }

            $selectedDate = $firstUpcomingInMonth
                ?? ($monthDueDates[0] ?? (str_starts_with($todayStr, $monthKey.'-') ? $todayStr : $monthStart->toDateString()));
        }

        $gridStart = $monthStart->copy()->startOfWeek(Carbon::MONDAY);
        $gridEnd = $monthEnd->copy()->endOfWeek(Carbon::SUNDAY);

        $weeks = [];
        $dayCursor = $gridStart->copy();
        while ($dayCursor->lte($gridEnd)) {
            $week = [];
            for ($i = 0; $i < 7; $i++) {
                $dateStr = $dayCursor->toDateString();
                $items = $dueByDate[$dateStr] ?? [];
                $hasOverdue = false;
                $hasDueSoon = false;
                foreach ($items as $item) {
                    if (($item['monitoring_status'] ?? '') === 'OVERDUE') {
                        $hasOverdue = true;
                    } elseif (($item['monitoring_status'] ?? '') === 'DUE_SOON') {
                        $hasDueSoon = true;
                    }
                }

                $week[] = [
                    'date' => $dateStr,
                    'day' => $dayCursor->day,
                    'in_month' => $dayCursor->month === $monthStart->month,
                    'is_today' => $dateStr === $todayStr,
                    'is_selected' => $dateStr === $selectedDate,
                    'items' => $items,
                    'has_overdue' => $hasOverdue,
                    'has_due_soon' => $hasDueSoon,
                ];
                $dayCursor->addDay();
            }
            $weeks[] = $week;
        }

        return [
            'weeks' => $weeks,
            'month_label' => $monthStart->translatedFormat('F Y'),
            'selected_date' => $selectedDate,
            'selected_items' => $dueByDate[$selectedDate] ?? [],
            'upcoming_suggestions' => $upcomingSuggestions,
            'overdue_rows' => $overdueRows,
            'month_due_dates' => $monthDueDates,
        ];
    }
}

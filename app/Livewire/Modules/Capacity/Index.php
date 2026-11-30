<?php

namespace App\Livewire\Modules\Capacity;

use App\Exports\CapacityExport;
use App\Models\AircraftCleaning;
use App\Models\CapacityReport;
use App\Models\CapacityStation;
use App\Models\CapacityTarget;
use App\Models\DcieDailyRemark;
use App\Models\NsrdiLog;
use App\Models\RosterEntry;
use App\Models\RosterScheduleRequest;
use App\Services\Aiec\StationCapabilityService;
use App\Services\Audit\AocResolver;
use App\Services\Reports\CapacityMeetingRecapService;
use App\Support\TaskStation;
use Carbon\Carbon;
use Livewire\Attributes\Url;
use Livewire\Component;
use Maatwebsite\Excel\Facades\Excel;

class Index extends Component
{
    public $activeDate;

    #[Url(as: 'div')]
    public string $division = 'cbm';

    #[Url(as: 'sta')]
    public string $stationFilter = '';

    public string $paintingWeekStart = '';

    // DCIE Daily Remark Modal
    public bool $showDcieRemarkModal = false;

    public string $dcieRemarkStation = '';

    public string $dcieRemarkText = '';

    public function setDivision(string $division): void
    {
        $this->division = in_array($division, ['cbm', 'aiec', 'painting'], true) ? $division : 'cbm';
    }

    public function mount(): void
    {
        // Same "active date" rule as the dashboard: the day rolls over at 18:00
        $this->activeDate = (now()->hour >= 18 ? now() : now()->subDay())->format('Y-m-d');
        $this->paintingWeekStart = Carbon::parse($this->activeDate)->subDays(5)->format('Y-m-d');
    }

    public function shiftPaintingWeek(int $days): void
    {
        $this->paintingWeekStart = Carbon::parse($this->paintingWeekStart ?: $this->activeDate)->addDays($days)->format('Y-m-d');
    }

    public function openDcieRemarkModal(string $station, string $currentRemarks = ''): void
    {
        $this->dcieRemarkStation = strtoupper(trim($station));
        $this->dcieRemarkText = $currentRemarks === '-' ? '' : $currentRemarks;
        $this->showDcieRemarkModal = true;
    }

    public function saveDcieRemark(): void
    {
        $this->validate([
            'dcieRemarkStation' => ['required', 'string', 'max:10'],
            'dcieRemarkText' => ['nullable', 'string', 'max:255'],
        ]);

        $dateStr = $this->date()->toDateString();
        $text = trim($this->dcieRemarkText);

        if ($text === '') {
            DcieDailyRemark::whereDate('work_date', $dateStr)
                ->where('station', $this->dcieRemarkStation)
                ->delete();
        } else {
            DcieDailyRemark::updateOrCreate(
                ['work_date' => $dateStr, 'station' => $this->dcieRemarkStation],
                ['remarks' => $text, 'updated_by' => auth()->id()]
            );
        }

        $this->showDcieRemarkModal = false;
        $this->dispatch('notify', ['icon' => 'success', 'message' => "Remarks DCIE {$this->dcieRemarkStation} berhasil disimpan."]);
    }

    public function closeDcieRemarkModal(): void
    {
        $this->showDcieRemarkModal = false;
        $this->resetValidation();
    }

    public function shiftDay(int $days): void
    {
        $this->activeDate = $this->date()->addDays($days)->format('Y-m-d');
    }

    public function goToActiveDate(): void
    {
        $this->mount();
    }

    public function resetFilters(): void
    {
        $this->stationFilter = '';
    }

    public function exportExcel()
    {
        $dataset = $this->buildDataset();
        $dayStr = $dataset['day']->format('Y-m-d');

        return Excel::download(
            new CapacityExport($dataset),
            "Station-Capacity-{$dayStr}.xlsx"
        );
    }

    /** Valid Carbon date for the bound input; falls back to the active date on garbage input. */
    private function date(): Carbon
    {
        try {
            return Carbon::createFromFormat('Y-m-d', (string) $this->activeDate)->startOfDay();
        } catch (\Throwable $e) {
            return (now()->hour >= 18 ? now() : now()->subDay())->startOfDay();
        }
    }

    /**
     * Computes per-station Roster & approved Schedule Request availability deductions on a given date
     * (Training, Official Travel/SPD, Assessment, Leave, Sick) without double-counting the same NIK.
     *
     * @return array<string, array{training: int, spd: int, assessment: int, cuti: int, sakit: int, total_away: int}>
     */
    private function computeRosterDeductions(string $day): array
    {
        /** @var array<string, array<string, string>> $seen */
        $seen = [];

        $bucketMap = [
            RosterEntry::CATEGORY_TRAINING => 'training',
            RosterEntry::CATEGORY_SPD => 'spd',
            RosterEntry::CATEGORY_ASSESSMENT => 'assessment',
            RosterEntry::CATEGORY_CUTI => 'cuti',
            RosterEntry::CATEGORY_SAKIT => 'sakit',
        ];

        $entries = RosterEntry::query()
            ->whereDate('work_date', $day)
            ->get(['station', 'employee_id', 'employee_name', 'shift', 'shift_code']);

        foreach ($entries as $entry) {
            $sta = strtoupper(trim((string) $entry->station));
            if ($sta === '') {
                continue;
            }
            $cat = $entry->scheduleCategory();
            if (! isset($bucketMap[$cat])) {
                continue;
            }
            $empKey = strtoupper(trim((string) ($entry->employee_id ?: $entry->employee_name)));
            if ($empKey === '') {
                continue;
            }
            $seen[$sta][$empKey] = $bucketMap[$cat];
        }

        $reqBucketMap = [
            RosterScheduleRequest::MODULE_TRAINING => 'training',
            RosterScheduleRequest::MODULE_SPD => 'spd',
            RosterScheduleRequest::MODULE_ASSESSMENT => 'assessment',
        ];

        $approvedRequests = RosterScheduleRequest::query()
            ->where('status', RosterScheduleRequest::STATUS_APPROVED)
            ->whereDate('start_date', '<=', $day)
            ->whereDate('end_date', '>=', $day)
            ->get(['station', 'employee_nik', 'employee_name', 'module_type']);

        foreach ($approvedRequests as $req) {
            $sta = strtoupper(trim((string) $req->station));
            $bucket = $reqBucketMap[$req->module_type] ?? null;
            if ($sta === '' || $bucket === null) {
                continue;
            }
            $empKey = strtoupper(trim((string) ($req->employee_nik ?: $req->employee_name)));
            if ($empKey === '') {
                continue;
            }
            if (! isset($seen[$sta][$empKey])) {
                $seen[$sta][$empKey] = $bucket;
            }
        }

        $deductions = [];
        foreach ($seen as $sta => $byEmp) {
            $counts = [
                'training' => 0,
                'spd' => 0,
                'assessment' => 0,
                'cuti' => 0,
                'sakit' => 0,
                'total_away' => 0,
            ];
            foreach ($byEmp as $bucket) {
                $counts[$bucket]++;
                $counts['total_away']++;
            }
            $deductions[$sta] = $counts;
        }

        return $deductions;
    }

    /** @return array<string, mixed> */
    private function buildDataset(): array
    {
        $dayCarbon = $this->date();
        $day = $dayCarbon->format('Y-m-d');
        $staFilter = strtoupper(trim($this->stationFilter));

        // Fetch Targets from DB
        $targetRows = CapacityTarget::all();
        $targets = config('capacity.default_targets', ['JT' => 15, 'IU' => 18, 'ID' => 15]);
        foreach ($targetRows as $t) {
            $targets[$t->aoc] = $t->target_nsrdi;
        }

        $rosterDeductions = $this->computeRosterDeductions($day);

        // Fetch Stations from DB (from Report if exists for activeDate, else from Master)
        $hasReport = CapacityReport::whereDate('report_date', $day)->exists();
        $stations = $hasReport
            ? CapacityReport::whereDate('report_date', $day)->orderBy('order_no')->get()
            : CapacityStation::orderBy('order_no')->get();

        $allStationCodes = [];
        $capacityData = [];
        foreach ($stations as $station) {
            $staCode = strtoupper(trim((string) $station->station_code));
            if ($staCode !== '') {
                $allStationCodes[] = $staCode;
            }
            if ($staFilter !== '' && $staCode !== $staFilter) {
                continue;
            }

            $kh = $station->kh_region;
            if (! isset($capacityData[$kh])) {
                $capacityData[$kh] = [];
            }

            $planned = (int) $station->tech_day + (int) $station->tech_night;
            $ded = $rosterDeductions[$staCode] ?? ['training' => 0, 'spd' => 0, 'assessment' => 0, 'cuti' => 0, 'sakit' => 0, 'total_away' => 0];
            $away = (int) $ded['total_away'];
            $net = max(0, $planned - $away);

            $capacityData[$kh][] = [
                'no' => $station->order_no,
                'group' => $station->group_type,
                'sta' => $staCode,
                'code_store' => $station->code_store,
                'time' => $station->working_hours,
                'day' => $station->tech_day,
                'night' => $station->tech_night,
                'planned' => $planned,
                'away' => $away,
                'deduction' => $ded,
                'net' => $net,
                'ron' => [
                    'JT' => $station->ron_jt,
                    'IW' => $station->ron_iw,
                    'ID' => $station->ron_id,
                    'IU' => $station->ron_iu,
                    'SL' => $station->ron_sl,
                    'OD' => $station->ron_od,
                ],
            ];
        }

        $nsrdisAll = NsrdiLog::with('dailyJobAssignment')->where('status', 'Closed')
            ->whereDate('close_date', $day)
            ->get();

        $resolver = app(AocResolver::class);
        $nsrdiData = [];
        $nsrdiTotals = ['JT' => 0, 'IW' => 0, 'ID' => 0, 'IU' => 0, 'TOTAL' => 0];

        foreach ($nsrdisAll as $log) {
            $sta = TaskStation::of($log);
            // The aircraft master decides the airline (PK-L.. is both Lion and Batik); the AOC text of the log is only a fallback
            $aocCode = $resolver->resolve($log->aircraft_registration, $log->aoc)?->code;
            $aocKey = in_array($aocCode, ['JT', 'ID', 'IW', 'IU', 'SL', 'OD'], true) ? $aocCode : 'UNKNOWN';
            if ($sta && $aocKey !== 'UNKNOWN') {
                if (! isset($nsrdiData[$sta])) {
                    $nsrdiData[$sta] = ['JT' => 0, 'IW' => 0, 'ID' => 0, 'IU' => 0, 'TOTAL' => 0];
                }
                if (isset($nsrdiData[$sta][$aocKey])) {
                    $nsrdiData[$sta][$aocKey]++;
                }
                $nsrdiData[$sta]['TOTAL']++;

                if (isset($nsrdiTotals[$aocKey])) {
                    $nsrdiTotals[$aocKey]++;
                }
                $nsrdiTotals['TOTAL']++;
            }
        }

        // Merge NSRDI counts into the station rows and total every column
        $totals = [
            'day' => 0,
            'night' => 0,
            'planned' => 0,
            'away' => 0,
            'net' => 0,
            'ron' => ['JT' => 0, 'IW' => 0, 'ID' => 0, 'IU' => 0, 'SL' => 0, 'OD' => 0],
            'nsrdi' => ['JT' => 0, 'IW' => 0, 'ID' => 0, 'IU' => 0, 'TOTAL' => 0],
        ];
        $listed = [];
        foreach ($stations as $stModel) {
            $listed[strtoupper(trim((string) $stModel->station_code))] = true;
        }

        foreach ($capacityData as $kh => $rows) {
            foreach ($rows as $i => $row) {
                $sta = strtoupper((string) $row['sta']);
                $row['nsrdi'] = $nsrdiData[$sta] ?? ['JT' => 0, 'IW' => 0, 'ID' => 0, 'IU' => 0, 'TOTAL' => 0];
                $capacityData[$kh][$i] = $row;

                $totals['day'] += (int) $row['day'];
                $totals['night'] += (int) $row['night'];
                $totals['planned'] += (int) $row['planned'];
                $totals['away'] += (int) $row['away'];
                $totals['net'] += (int) $row['net'];
                foreach ($row['ron'] as $k => $v) {
                    $totals['ron'][$k] += (int) $v;
                }
                foreach (['JT', 'IW', 'ID', 'IU', 'TOTAL'] as $k) {
                    $totals['nsrdi'][$k] += $row['nsrdi'][$k];
                }
            }
        }

        // Closed NSRDI at stations that are not in the capacity list: counted in the target cards,
        // not in the table, so they are reported separately instead of silently dropped.
        $unlisted = array_diff_key($nsrdiData, $listed);
        if ($staFilter !== '') {
            $unlisted = array_intersect_key($unlisted, [$staFilter => true]);
        }
        $unlistedTotal = array_sum(array_column($unlisted, 'TOTAL'));

        // AIEC Capacity & actual
        $allAiecCapabilities = StationCapabilityService::getStationCapabilities();
        foreach (array_keys($allAiecCapabilities) as $code) {
            $allStationCodes[] = strtoupper($code);
        }
        $aiecCapabilities = $staFilter !== ''
            ? array_filter($allAiecCapabilities, fn ($cap, $code): bool => strtoupper($code) === $staFilter, ARRAY_FILTER_USE_BOTH)
            : $allAiecCapabilities;

        $aiecDoneRaw = AircraftCleaning::whereDate('date', $day)
            ->whereIn('type', ['DCI', 'DCE'])
            ->selectRaw('UPPER(station) as s, type, COUNT(*) as cnt')
            ->groupBy('s', 'type')
            ->get();
        $aiecDone = [];
        foreach ($aiecDoneRaw as $r) {
            $aiecDone[$r->s][$r->type] = (int) $r->cnt;
        }

        // Painting Capacity & actual
        $allPaintingStations = config('capacity.painting_stations', []);
        foreach ($allPaintingStations as $ps) {
            $allStationCodes[] = strtoupper((string) ($ps['code'] ?? ''));
        }
        $paintingStations = $staFilter !== ''
            ? array_values(array_filter($allPaintingStations, fn (array $ps): bool => strtoupper((string) $ps['code']) === $staFilter))
            : $allPaintingStations;

        $paintingLogs = NsrdiLog::where('category', 'PAINTING')
            ->whereDate('close_date', $day)
            ->selectRaw('COALESCE(act_station, plan_station) as s, COUNT(*) as cnt')
            ->groupBy('s')
            ->pluck('cnt', 's')
            ->all();

        $allStationCodes = array_values(array_unique(array_filter(array_merge($allStationCodes, array_keys($rosterDeductions)))));
        sort($allStationCodes);

        $recapService = app(CapacityMeetingRecapService::class);
        $weekStart = $this->paintingWeekStart !== ''
            ? Carbon::parse($this->paintingWeekStart)->startOfDay()
            : $dayCarbon->copy()->subDays(5)->startOfDay();

        return [
            'division' => $this->division,
            'stationFilter' => $this->stationFilter,
            'stationOptions' => $allStationCodes,
            'capacityData' => $capacityData,
            'nsrdiTotals' => $nsrdiTotals,
            'targets' => $targets,
            'hasReport' => $hasReport,
            'totals' => $totals,
            'unlisted' => $unlisted,
            'unlistedTotal' => $unlistedTotal,
            'rosterDeductions' => $rosterDeductions,
            'aiecCapabilities' => $aiecCapabilities,
            'aiecDone' => $aiecDone,
            'paintingStations' => $paintingStations,
            'paintingLogs' => $paintingLogs,
            'paintingMatrix' => $recapService->paintingCapacityMatrix($weekStart, $staFilter !== '' ? $staFilter : null),
            'ppoMeetingRecap' => $recapService->ppoWeeklyMeetingRecap($weekStart, $staFilter !== '' ? $staFilter : null),
            'dcieReport' => $recapService->dcieDailyReport($dayCarbon, $staFilter !== '' ? $staFilter : null),
            'day' => $dayCarbon,
            'stationCount' => collect($capacityData)->flatten(1)->count(),
        ];
    }

    public function render()
    {
        return view('livewire.modules.capacity.index', $this->buildDataset())
            ->layout('components.layouts.app', ['title' => 'Station Capacity & Target']);
    }
}

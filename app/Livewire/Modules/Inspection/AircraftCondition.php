<?php

declare(strict_types=1);

namespace App\Livewire\Modules\Inspection;

use App\Exports\AircraftConditionExport;
use App\Services\Inspection\AircraftConditionScoringService;
use App\Support\ScrollPaginator;
use Carbon\Carbon;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Maatwebsite\Excel\Facades\Excel;

class AircraftCondition extends Component
{
    use WithPagination;

    #[Url(as: 'mode')]
    public string $periodMode = AircraftConditionScoringService::PERIOD_WEEKLY;

    #[Url(as: 'yr')]
    public int $year = 0;

    #[Url(as: 'mo')]
    public int $month = 0;

    #[Url(as: 'wk')]
    public int $weekNo = 0;

    #[Url(as: 'country')]
    public string $countryFilter = '';

    #[Url(as: 'aoc')]
    public string $aocFilter = '';

    #[Url(as: 'type')]
    public string $typeFilter = '';

    #[Url(as: 'grade')]
    public string $gradeFilter = '';

    #[Url(as: 'vip')]
    public bool $vipOnly = false;

    #[Url(as: 'q')]
    public string $search = '';

    public int $perPage = 25;

    public bool $showFormulaInfo = false;

    public bool $showDetailModal = false;

    public ?string $detailReg = null;

    public function mount(AircraftConditionScoringService $scoringService): void
    {
        $slot = $scoringService->currentWeekInMonth();
        if ($this->year < 2020 || $this->year > 2100) {
            $this->year = $slot['year'];
        }
        if ($this->month < 1 || $this->month > 12) {
            $this->month = $slot['month'];
        }
        if ($this->weekNo < 1 || $this->weekNo > 5) {
            $this->weekNo = $slot['week_no'];
        }
        if (! in_array($this->periodMode, [
            AircraftConditionScoringService::PERIOD_WEEKLY,
            AircraftConditionScoringService::PERIOD_MONTHLY,
            AircraftConditionScoringService::PERIOD_QUARTERLY,
            AircraftConditionScoringService::PERIOD_ALL_TIME,
        ], true)) {
            $this->periodMode = AircraftConditionScoringService::PERIOD_WEEKLY;
        }
    }

    public function updatedPeriodMode(): void
    {
        $this->resetPage();
    }

    public function setPeriodMode(string $mode): void
    {
        if (! in_array($mode, [
            AircraftConditionScoringService::PERIOD_WEEKLY,
            AircraftConditionScoringService::PERIOD_MONTHLY,
            AircraftConditionScoringService::PERIOD_QUARTERLY,
            AircraftConditionScoringService::PERIOD_ALL_TIME,
        ], true)) {
            return;
        }

        $this->periodMode = $mode;
        $this->resetPage();
    }

    public function updatedYear(): void
    {
        $this->clampWeekToMonth(app(AircraftConditionScoringService::class));
        $this->resetPage();
    }

    public function updatedMonth(): void
    {
        $this->clampWeekToMonth(app(AircraftConditionScoringService::class));
        $this->resetPage();
    }

    public function updatedCountryFilter(): void
    {
        $this->aocFilter = '';
        $this->typeFilter = '';
        $this->resetPage();
    }

    public function updatedAocFilter(): void
    {
        $this->typeFilter = '';
        $this->resetPage();
    }

    public function updatedTypeFilter(): void
    {
        $this->resetPage();
    }

    public function updatedGradeFilter(): void
    {
        $this->resetPage();
    }

    public function updatedVipOnly(): void
    {
        $this->resetPage();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function selectWeek(int $weekNo): void
    {
        $this->periodMode = AircraftConditionScoringService::PERIOD_WEEKLY;
        $this->weekNo = max(1, min(5, $weekNo));
        $this->clampWeekToMonth(app(AircraftConditionScoringService::class));
        $this->resetPage();
    }

    public function previousWeek(AircraftConditionScoringService $scoringService): void
    {
        $this->periodMode = AircraftConditionScoringService::PERIOD_WEEKLY;
        if ($this->weekNo > 1) {
            $this->weekNo--;
        } else {
            $prevMonth = Carbon::create($this->year, $this->month, 1)->subMonth();
            $this->year = $prevMonth->year;
            $this->month = $prevMonth->month;
            $weeks = $scoringService->weeksInMonth($this->year, $this->month);
            $this->weekNo = count($weeks);
        }
        $this->resetPage();
    }

    public function nextWeek(AircraftConditionScoringService $scoringService): void
    {
        $this->periodMode = AircraftConditionScoringService::PERIOD_WEEKLY;
        $weeks = $scoringService->weeksInMonth($this->year, $this->month);
        if ($this->weekNo < count($weeks)) {
            $this->weekNo++;
        } else {
            $nextMonth = Carbon::create($this->year, $this->month, 1)->addMonth();
            $this->year = $nextMonth->year;
            $this->month = $nextMonth->month;
            $this->weekNo = 1;
        }
        $this->resetPage();
    }

    public function resetFilters(AircraftConditionScoringService $scoringService): void
    {
        $slot = $scoringService->currentWeekInMonth();
        $this->periodMode = AircraftConditionScoringService::PERIOD_WEEKLY;
        $this->year = $slot['year'];
        $this->month = $slot['month'];
        $this->weekNo = $slot['week_no'];
        $this->countryFilter = '';
        $this->aocFilter = '';
        $this->typeFilter = '';
        $this->gradeFilter = '';
        $this->vipOnly = false;
        $this->search = '';
        $this->resetPage();
    }

    public function openDetail(string $registration): void
    {
        $this->detailReg = $registration;
        $this->showDetailModal = true;
    }

    public function closeDetail(): void
    {
        $this->showDetailModal = false;
        $this->detailReg = null;
    }

    public function exportExcel(AircraftConditionScoringService $scoringService)
    {
        $eval = $scoringService->evaluateFleet(
            $this->periodMode,
            $this->year,
            $this->month,
            $this->weekNo,
            $this->aocFilter,
            $this->typeFilter,
            $this->countryFilter
        );

        if ($this->aocFilter !== '' && ! in_array(strtoupper(trim($this->aocFilter)), array_map('strtoupper', $eval['aocs']), true)) {
            $this->aocFilter = '';
        }
        if ($this->typeFilter !== '' && ! in_array(strtoupper(trim($this->typeFilter)), array_map('strtoupper', $eval['types']), true)) {
            $this->typeFilter = '';
        }

        $filtered = $this->applyTableFilters($eval['rows']);
        $weeklyChampions = $scoringService->getMonthlyWeeklyChampions(
            $this->year,
            $this->month,
            $this->aocFilter,
            $this->typeFilter,
            $this->countryFilter
        );

        $filename = 'Aircraft Condition '.$eval['period']['as_of'].'.xlsx';

        return Excel::download(
            new AircraftConditionExport($filtered, $eval['period']['label'], $weeklyChampions),
            $filename
        );
    }

    public function render(AircraftConditionScoringService $scoringService)
    {
        $eval = $scoringService->evaluateFleet(
            $this->periodMode,
            $this->year,
            $this->month,
            $this->weekNo,
            $this->aocFilter,
            $this->typeFilter,
            $this->countryFilter
        );

        if ($this->aocFilter !== '' && ! in_array(strtoupper(trim($this->aocFilter)), array_map('strtoupper', $eval['aocs']), true)) {
            $this->aocFilter = '';
        }
        if ($this->typeFilter !== '' && ! in_array(strtoupper(trim($this->typeFilter)), array_map('strtoupper', $eval['types']), true)) {
            $this->typeFilter = '';
        }

        $weeks = $scoringService->weeksInMonth($this->year, $this->month);
        $weeklyChampions = $scoringService->getMonthlyWeeklyChampions(
            $this->year,
            $this->month,
            $this->aocFilter,
            $this->typeFilter,
            $this->countryFilter
        );

        $filteredRows = $this->applyTableFilters($eval['rows']);
        $fleetPaginated = ScrollPaginator::fromCollection(collect($filteredRows), $this->perPage);

        $detailBreakdown = null;
        if ($this->showDetailModal && $this->detailReg !== null) {
            $detailBreakdown = $scoringService->getAircraftBreakdown(
                $this->detailReg,
                $this->periodMode,
                $this->year,
                $this->month,
                $this->weekNo
            );
        }

        $years = range(now()->year - 2, now()->year + 1);
        $months = [];
        for ($m = 1; $m <= 12; $m++) {
            $months[$m] = Carbon::create($this->year, $m, 1)->translatedFormat('F');
        }

        return view('livewire.modules.inspection.aircraft-condition', [
            'eval' => $eval,
            'weeks' => $weeks,
            'weeklyChampions' => $weeklyChampions,
            'fleetRows' => $fleetPaginated,
            'filteredTotal' => count($filteredRows),
            'detailBreakdown' => $detailBreakdown,
            'years' => $years,
            'months' => $months,
        ])->layout('components.layouts.app', ['title' => 'AC Condition']);
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @return array<int, array<string, mixed>>
     */
    private function applyTableFilters(array $rows): array
    {
        $gradeTarget = strtoupper(trim($this->gradeFilter));
        $searchTarget = strtoupper(trim($this->search));

        if ($gradeTarget === '' && ! $this->vipOnly && $searchTarget === '') {
            return $rows;
        }

        return array_values(array_filter($rows, function (array $row) use ($gradeTarget, $searchTarget): bool {
            if ($this->vipOnly && ! $row['vip_ready']) {
                return false;
            }
            if ($gradeTarget !== '' && strtoupper((string) $row['grade']) !== $gradeTarget) {
                return false;
            }
            if ($searchTarget !== '') {
                $haystack = strtoupper(
                    $row['reg'].' '.$row['aoc'].' '.$row['type'].' '.($row['country_name'] ?? '').' '.($row['country_prefix'] ?? '')
                );
                if (! str_contains($haystack, $searchTarget)) {
                    return false;
                }
            }

            return true;
        }));
    }

    private function clampWeekToMonth(AircraftConditionScoringService $scoringService): void
    {
        $weeks = $scoringService->weeksInMonth($this->year, $this->month);
        $maxWeek = count($weeks);
        if ($this->weekNo < 1) {
            $this->weekNo = 1;
        } elseif ($this->weekNo > $maxWeek) {
            $this->weekNo = $maxWeek;
        }
    }
}

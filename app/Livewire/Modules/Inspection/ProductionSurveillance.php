<?php

namespace App\Livewire\Modules\Inspection;

use App\Models\IctFinding;
use App\Services\Acsc\AcscInspectionService;
use App\Services\Ict\IctFindingMatcher;
use App\Services\Kpi\NsrdiPivotService;
use App\Support\DocNoNormalizer;
use Carbon\Carbon;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

class ProductionSurveillance extends Component
{
    use WithPagination;

    public string $search = '';

    public string $stationFilter = '';

    public string $statusFilter = '';

    public bool $showCreateModal = false;

    #[Locked]
    public ?int $editingId = null;

    public string $f_no_finding = '';

    public string $f_date = '';

    public string $f_operator = 'JT';

    public string $f_ac_reg = '';

    public string $f_station = 'CGK';

    public string $f_area_dept = 'CABIN';

    public string $f_inspector_name = '';

    public string $f_defect_description = '';

    public string $f_remarks = '';

    public string $f_status = 'Open';

    protected $paginationTheme = 'tailwind';

    public function mount(): void
    {
        $this->f_date = now()->toDateString();
        $this->f_inspector_name = auth()->user()?->name ?? 'Inspector';
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStationFilter(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function openCreateModal(): void
    {
        $this->resetForm();
        $this->f_no_finding = $this->generateNoFinding();
        $this->showCreateModal = true;
    }

    public function editFinding(int $id): void
    {
        $finding = IctFinding::where('category', 'PI')->find($id);
        if (! $finding) {
            return;
        }

        $this->editingId = $finding->id;
        $this->f_no_finding = (string) $finding->no_finding;
        $this->f_date = $finding->date ? Carbon::parse($finding->date)->toDateString() : now()->toDateString();
        $this->f_operator = (string) ($finding->operator ?: 'JT');
        $this->f_ac_reg = (string) $finding->aircraft_registration;
        $this->f_station = (string) ($finding->station ?: 'CGK');
        $this->f_area_dept = (string) ($finding->area_dept ?: 'CABIN');
        $this->f_inspector_name = (string) ($finding->inspector_name ?: (auth()->user()?->name ?? 'Inspector'));
        $this->f_defect_description = (string) $finding->defect_description;
        $this->f_remarks = (string) ($finding->remarks ?? '');
        $this->f_status = (string) ($finding->status ?: 'Open');
        $this->showCreateModal = true;
    }

    public function closeCreateModal(): void
    {
        $this->showCreateModal = false;
        $this->resetForm();
    }

    public function saveFinding(IctFindingMatcher $matcher, AcscInspectionService $acscService): void
    {
        $this->validate([
            'f_date' => 'required|date',
            'f_operator' => 'required|string|max:20',
            'f_ac_reg' => 'required|string|max:20',
            'f_station' => 'required|string|max:20',
            'f_area_dept' => 'required|string|max:100',
            'f_defect_description' => 'required|string|max:2000',
            'f_status' => 'required|in:Open,Closed',
        ]);

        $this->f_no_finding = DocNoNormalizer::normalizeOrEmpty($this->f_no_finding);
        $noFinding = $this->f_no_finding !== '' ? $this->f_no_finding : $this->generateNoFinding();
        $reg = strtoupper(trim($this->f_ac_reg));

        $finding = IctFinding::updateOrCreate(
            ['id' => $this->editingId],
            [
                'category' => 'PI',
                'date' => $this->f_date,
                'no_finding' => $noFinding,
                'operator' => strtoupper(trim($this->f_operator)),
                'aircraft_registration' => $reg,
                'station' => strtoupper(trim($this->f_station)),
                'area_dept' => $this->f_area_dept,
                'inspector_name' => trim($this->f_inspector_name),
                'defect_description' => trim($this->f_defect_description),
                'remarks' => trim($this->f_remarks) ?: null,
                'status' => $this->f_status,
                'closed_date' => $this->f_status === 'Closed' ? now()->toDateString() : null,
            ]
        );

        // Run 85% auto-matcher against CML / NSRDI and recalculate AC Surveillance score
        $matcher->run(collect([$finding]));
        $acscService->recalculateAircraftFromIct($reg);

        $this->closeCreateModal();
        session()->flash('message', "Production Surveillance finding {$finding->no_finding} saved and synchronized.");
    }

    public function matchDocuments(IctFindingMatcher $matcher): void
    {
        $stats = $matcher->run(IctFinding::where('category', 'PI')->get());
        session()->flash('message', "Document sync completed: {$stats['matched']} matched, {$stats['refreshed']} refreshed, {$stats['hinted']} hints.");
    }

    private function generateNoFinding(): string
    {
        $periode = now()->format('Ym');
        $prefix = "ICT-PI-{$periode}-";
        $last = IctFinding::where('no_finding', 'like', "{$prefix}%")->orderByDesc('id')->first();
        if ($last) {
            $num = (int) substr((string) $last->no_finding, strlen($prefix));

            return $prefix.str_pad((string) ($num + 1), 4, '0', STR_PAD_LEFT);
        }

        return $prefix.'0001';
    }

    private function resetForm(): void
    {
        $this->editingId = null;
        $this->f_no_finding = '';
        $this->f_date = now()->toDateString();
        $this->f_operator = 'JT';
        $this->f_ac_reg = '';
        $this->f_station = 'CGK';
        $this->f_area_dept = 'CABIN';
        $this->f_inspector_name = auth()->user()?->name ?? 'Inspector';
        $this->f_defect_description = '';
        $this->f_remarks = '';
        $this->f_status = 'Open';
    }

    public function render()
    {
        $query = IctFinding::query()
            ->where('category', 'PI')
            ->when($this->search !== '', function ($q) {
                $s = trim($this->search);
                $q->where(function ($sub) use ($s) {
                    $sub->where('no_finding', 'like', "%{$s}%")
                        ->orWhere('aircraft_registration', 'like', "%{$s}%")
                        ->orWhere('defect_description', 'like', "%{$s}%")
                        ->orWhere('no_doc', 'like', "%{$s}%")
                        ->orWhere('inspector_name', 'like', "%{$s}%")
                        ->orWhere('area_dept', 'like', "%{$s}%");
                });
            })
            ->when($this->stationFilter !== '', fn ($q) => $q->where('station', $this->stationFilter))
            ->when($this->statusFilter !== '', fn ($q) => $q->where('status', $this->statusFilter))
            ->orderByRaw("CASE WHEN status = 'Open' THEN 0 ELSE 1 END")
            ->orderByDesc('date')
            ->orderByDesc('id');

        $findings = $query->scrollPaginate(25);

        $totalCount = IctFinding::where('category', 'PI')->count();
        $openCount = IctFinding::where('category', 'PI')->where('status', 'Open')->count();
        $matchedCount = IctFinding::where('category', 'PI')->whereNotNull('no_doc')->where('no_doc', '!=', '')->count();

        $stats = [
            'total_findings' => $totalCount,
            'open_findings' => $openCount,
            'closed_findings' => max(0, $totalCount - $openCount),
            'matched_docs' => $matchedCount,
        ];

        $dbStations = IctFinding::where('category', 'PI')
            ->whereNotNull('station')
            ->where('station', '!=', '')
            ->distinct()
            ->pluck('station')
            ->map(fn ($s) => strtoupper(trim((string) $s)))
            ->filter()
            ->all();
        $stationOptions = array_values(array_unique(array_merge(NsrdiPivotService::STATION_ORDER, $dbStations)));

        return view('livewire.modules.inspection.production-surveillance', [
            'findings' => $findings,
            'stats' => $stats,
            'stationOptions' => $stationOptions,
        ])->layout('components.layouts.app', ['title' => 'Production Surveillance']);
    }
}

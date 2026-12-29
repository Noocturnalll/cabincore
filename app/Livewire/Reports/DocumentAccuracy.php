<?php

namespace App\Livewire\Reports;

use App\Models\CbmStation;
use App\Models\CmlLog;
use App\Models\DocumentAccuracy as Accuracy;
use App\Models\NsrdiLog;
use App\Services\Auth\ModulePermissionService;
use App\Services\Kpi\ReportPeriod;
use App\Services\Reports\ReportDateResolver;
use App\Support\CmlKind;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

/**
 * Document accuracy: of the CML / NSRDI documents the stations reported, how many were recorded in eMRO
 * (recorded = reported - missed). Daily, weekly (Thursday - Wednesday) or monthly.
 * Includes interactive manual eMRO checklist with 1-click clipboard copy, verified toggle, and save.
 */
class DocumentAccuracy extends Component
{
    public string $tab = 'kpi'; // 'kpi' | 'checker'

    public string $kind = 'week';

    public string $date = '';

    // Manual eMRO Checker properties
    public string $checkerStation = 'CGK';

    public string $checkerDate = '';

    public string $searchDoc = '';

    /**
     * @var array<string, bool> Map of doc_number => true (verified) / false (pending)
     */
    public array $verifiedDocMap = [];

    public function mount(): void
    {
        ModulePermissionService::authorizeView(auth()->user(), 'report_doc_accuracy');
        $resolver = app(ReportDateResolver::class);
        $week = ReportPeriod::week(now());
        $yesterday = now()->subDay();
        $this->date = $resolver->resolveDefaultDate(['document_accuracy'], $week->from, $week->to, $yesterday);
        $this->checkerDate = $resolver->resolveDefaultDate(['cml', 'nsrdi_all'], $yesterday, $yesterday, $yesterday);

        $user = auth()->user();
        if ($user && $user->station) {
            $this->checkerStation = strtoupper($user->station);
        }

        $this->loadCheckerDocuments();
    }

    public function setTab(string $tab): void
    {
        $this->tab = in_array($tab, ['kpi', 'checker'], true) ? $tab : 'kpi';
        if ($this->tab === 'checker') {
            $this->loadCheckerDocuments();
        }
    }

    public function setKind(string $kind): void
    {
        $this->kind = in_array($kind, ['day', 'week', 'month'], true) ? $kind : 'week';
    }

    public function shift(int $steps): void
    {
        $d = Carbon::parse($this->date);
        $next = match ($this->kind) {
            'day' => $d->addDays($steps),
            'week' => $d->addWeeks($steps),
            default => $d->addMonthsNoOverflow($steps),
        };
        $this->date = $next->toDateString();
    }

    public function updatedCheckerStation(): void
    {
        $this->loadCheckerDocuments();
    }

    public function updatedCheckerDate(): void
    {
        $this->loadCheckerDocuments();
    }

    public function toggleDoc(string $docNumber): void
    {
        $current = $this->verifiedDocMap[$docNumber] ?? false;
        $this->verifiedDocMap[$docNumber] = ! $current;
    }

    public function toggleAll(bool $status): void
    {
        foreach (array_keys($this->verifiedDocMap) as $doc) {
            $this->verifiedDocMap[$doc] = $status;
        }
    }

    public function loadCheckerDocuments(): void
    {
        $station = strtoupper(trim($this->checkerStation));
        $dateStr = $this->checkerDate ?: now()->subDay()->toDateString();

        // 1. Fetch closed CML docs
        $cmlDocs = CmlLog::where('station', $station)
            ->whereIn('kind', CmlKind::CML_CALC_KINDS)
            ->whereDate('date', $dateStr)
            ->where('status', 'Closed')
            ->pluck('no_doc')
            ->filter()
            ->unique()
            ->values();

        // 2. Fetch closed NSRDI docs
        $nsrdiDocs = NsrdiLog::where(function ($q) use ($station) {
            $q->where('plan_station', $station)
                ->orWhere('act_station', $station);
        })
            ->where(function ($q) use ($dateStr) {
                $q->whereDate('report_date', $dateStr)
                    ->orWhereDate('plan_date', $dateStr)
                    ->orWhereDate('close_date', $dateStr)
                    ->orWhereDate('created_at', $dateStr);
            })
            ->where('status', 'Closed')
            ->pluck('nsrdi_number')
            ->filter()
            ->unique()
            ->values();

        // Load existing saved verification if available
        $existing = Accuracy::where('work_date', $dateStr)
            ->where('station', $station)
            ->first();

        $savedVerified = collect($existing?->verified_docs ?? [])->flip();

        $this->verifiedDocMap = [];

        foreach ($cmlDocs->concat($nsrdiDocs)->unique() as $doc) {
            $docKey = (string) $doc;
            $this->verifiedDocMap[$docKey] = $savedVerified->has($docKey);
        }
    }

    public function saveVerification(): void
    {
        $station = strtoupper(trim($this->checkerStation));
        $dateStr = $this->checkerDate ?: now()->subDay()->toDateString();

        $cmlDocs = CmlLog::where('station', $station)
            ->whereIn('kind', CmlKind::CML_CALC_KINDS)
            ->whereDate('date', $dateStr)
            ->where('status', 'Closed')
            ->pluck('no_doc')
            ->filter()
            ->unique()
            ->values();

        $nsrdiDocs = NsrdiLog::where(function ($q) use ($station) {
            $q->where('plan_station', $station)
                ->orWhere('act_station', $station);
        })
            ->where(function ($q) use ($dateStr) {
                $q->whereDate('report_date', $dateStr)
                    ->orWhereDate('plan_date', $dateStr)
                    ->orWhereDate('close_date', $dateStr)
                    ->orWhereDate('created_at', $dateStr);
            })
            ->where('status', 'Closed')
            ->pluck('nsrdi_number')
            ->filter()
            ->unique()
            ->values();

        $verifiedDocs = [];
        $missedDocs = [];

        $cmlReported = $cmlDocs->count();
        $nsrdiReported = $nsrdiDocs->count();

        $cmlMissed = 0;
        $nsrdiMissed = 0;

        foreach ($cmlDocs as $doc) {
            if (! empty($this->verifiedDocMap[$doc])) {
                $verifiedDocs[] = $doc;
            } else {
                $missedDocs[] = $doc;
                $cmlMissed++;
            }
        }

        foreach ($nsrdiDocs as $doc) {
            if (! empty($this->verifiedDocMap[$doc])) {
                $verifiedDocs[] = $doc;
            } else {
                $missedDocs[] = $doc;
                $nsrdiMissed++;
            }
        }

        $totalReported = $cmlReported + $nsrdiReported;
        $totalVerified = count($verifiedDocs);
        $accuracy = $totalReported > 0 ? round(($totalVerified / $totalReported) * 100, 1) : 100.0;

        $remarks = count($missedDocs) > 0
            ? 'Missing in eMRO: '.implode(', ', array_slice($missedDocs, 0, 5)).(count($missedDocs) > 5 ? ' +'.(count($missedDocs) - 5).' more' : '')
            : 'All recorded in eMRO (100%)';

        Accuracy::updateOrCreate(
            ['work_date' => $dateStr, 'station' => $station],
            [
                'cml_reported' => $cmlReported,
                'nsrdi_reported' => $nsrdiReported,
                'cml_missed' => $cmlMissed,
                'nsrdi_missed' => $nsrdiMissed,
                'verified_docs' => $verifiedDocs,
                'missed_docs' => $missedDocs,
                'remarks' => $remarks,
            ]
        );

        session()->flash('success', "Verifikasi eMRO untuk Station {$station} tanggal {$dateStr} berhasil disimpan. Akurasi: {$accuracy}% ({$totalVerified}/{$totalReported} tercatat di eMRO).");
    }

    public function render()
    {
        $period = ReportPeriod::of($this->kind, Carbon::parse($this->date ?: now()));
        $user = auth()->user();
        $allowedStations = CbmStation::operationalStationsForUser($user);

        // KPI Overview data
        $rows = Accuracy::query()
            ->whereDate('work_date', '>=', $period->from->toDateString())->whereDate('work_date', '<=', $period->to->toDateString())
            ->when($allowedStations !== null, fn ($q) => $q->whereIn('station', $allowedStations))
            ->select('station', DB::raw('SUM(cml_reported) cml'), DB::raw('SUM(nsrdi_reported) nsrdi'), DB::raw('SUM(cml_missed) cml_missed'), DB::raw('SUM(nsrdi_missed) nsrdi_missed'))
            ->groupBy('station')->orderBy('station')->get()
            ->map(function ($r) {
                $reported = (int) $r->cml + (int) $r->nsrdi;
                $missed = (int) $r->cml_missed + (int) $r->nsrdi_missed;

                return [
                    'station' => $r->station, 'cml' => (int) $r->cml, 'nsrdi' => (int) $r->nsrdi,
                    'reported' => $reported, 'missed' => $missed, 'recorded' => $reported - $missed,
                    'percent' => $reported ? round(($reported - $missed) / $reported * 100, 1) : null,
                ];
            });

        $total = ['reported' => $rows->sum('reported'), 'missed' => $rows->sum('missed')];
        $total['recorded'] = $total['reported'] - $total['missed'];
        $total['percent'] = $total['reported'] ? round($total['recorded'] / $total['reported'] * 100, 1) : null;

        $notes = Accuracy::query()
            ->whereDate('work_date', '>=', $period->from->toDateString())->whereDate('work_date', '<=', $period->to->toDateString())
            ->when($allowedStations !== null, fn ($q) => $q->whereIn('station', $allowedStations))
            ->where(fn ($q) => $q->where('cml_missed', '>', 0)->orWhere('nsrdi_missed', '>', 0))
            ->orderByDesc('work_date')->limit(30)->get();

        // Checker data
        $checkerStation = strtoupper(trim($this->checkerStation));
        $checkerDate = $this->checkerDate ?: now()->subDay()->toDateString();

        $cmlItems = CmlLog::where('station', $checkerStation)
            ->whereIn('kind', CmlKind::CML_CALC_KINDS)
            ->whereDate('date', $checkerDate)
            ->where('status', 'Closed')
            ->get(['no_doc', 'aircraft_registration', 'description'])
            ->map(fn ($r) => [
                'type' => 'CML',
                'doc_number' => (string) $r->no_doc,
                'ac_reg' => $r->aircraft_registration,
                'description' => $r->description,
            ]);

        $nsrdiItems = NsrdiLog::where(function ($q) use ($checkerStation) {
            $q->where('plan_station', $checkerStation)
                ->orWhere('act_station', $checkerStation);
        })
            ->where(function ($q) use ($checkerDate) {
                $q->whereDate('report_date', $checkerDate)
                    ->orWhereDate('plan_date', $checkerDate)
                    ->orWhereDate('close_date', $checkerDate)
                    ->orWhereDate('created_at', $checkerDate);
            })
            ->where('status', 'Closed')
            ->get(['nsrdi_number', 'aircraft_registration', 'description'])
            ->map(fn ($r) => [
                'type' => 'NSRDI',
                'doc_number' => (string) $r->nsrdi_number,
                'ac_reg' => $r->aircraft_registration,
                'description' => $r->description,
            ]);

        $checkerDocs = $cmlItems->concat($nsrdiItems)
            ->filter(fn ($item) => ! empty($item['doc_number']))
            ->when($this->searchDoc, function ($col) {
                $term = strtoupper(trim($this->searchDoc));

                return $col->filter(fn ($item) => str_contains(strtoupper($item['doc_number']), $term) || str_contains(strtoupper($item['ac_reg'] ?? ''), $term));
            })
            ->values();

        $checkerCmlCount = $cmlItems->count();
        $checkerNsrdiCount = $nsrdiItems->count();
        $checkerTotalReported = $checkerCmlCount + $checkerNsrdiCount;

        $checkerVerifiedCount = collect($this->verifiedDocMap)->filter(fn ($v) => (bool) $v)->count();
        $checkerMissedCount = max(0, $checkerTotalReported - $checkerVerifiedCount);
        $checkerAccuracy = $checkerTotalReported > 0 ? round(($checkerVerifiedCount / $checkerTotalReported) * 100, 1) : 100.0;

        $stations = collect(CbmStation::masterStationCodes())->sort()->values();
        if ($stations->isEmpty()) {
            $stations = collect(array_keys(CbmStation::defaultKorhubStationNames()))->sort()->values();
        }

        return view('livewire.reports.document-accuracy', compact(
            'period',
            'rows',
            'total',
            'notes',
            'checkerDocs',
            'checkerCmlCount',
            'checkerNsrdiCount',
            'checkerTotalReported',
            'checkerVerifiedCount',
            'checkerMissedCount',
            'checkerAccuracy',
            'stations'
        ))->layout('components.layouts.app', ['title' => 'KPI Document Accuracy']);
    }
}

<?php

namespace App\Livewire\Modules\Lgt;

use App\Exports\LgtExport;
use App\Exports\SpecialistProjectExport;
use App\Helpers\RoleHelper;
use App\Models\Aircraft;
use App\Models\CbmStation;
use App\Models\LgtRecord;
use App\Models\RosterEntry;
use App\Models\Rotation;
use App\Services\Audit\AocResolver;
use App\Services\Auth\RbacTierService;
use App\Services\Auth\StationScopeService;
use App\Services\Dashboard\DashboardSummarySyncService;
use App\Services\Ims\ImsNotifier;
use App\Services\Kpi\KpiExcelImporter;
use App\Services\Rotation\RotationLgtSyncService;
use App\Support\ChunkUploadResolver;
use Carbon\Carbon;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Long Ground Time plan and result. Somebody lists the aircraft that will sit on the ground for a long time and the
 * jobs for the CBM and the AIEC (cleaning) team; the teams then close or cancel each job. The monitor
 * (Analitik > LGT Monitoring) summarises what is entered here.
 * lgt.view reads (own station unless registry.view_all).
 * lgt.plan  drafts the line: which aircraft, where, STA / STD (Admin COD, COD). Plan-only users see a short form.
 * lgt.manage fills in the jobs and the status (Finishing, CBM, AIEC); a line without jobs is a draft waiting for them.
 */
class Index extends Component
{
    use WithFileUploads, WithPagination;

    public const STATUSES = ['OPEN', 'CLOSED', 'CANCEL'];

    #[Url(as: 'd')]
    public string $date = '';

    #[Url(as: 'sta')]
    public string $station = '';

    #[Url(as: 's')]
    public string $statusFilter = '';

    #[Url(as: 'q')]
    public string $search = '';

    public bool $isOpen = false;

    public bool $isImportModalOpen = false;

    public $importFile = null;

    public string $chunkToken = '';

    public string $chunkFilename = '';

    /** @var array{read: int, saved: int, skipped: int, from: ?string, to: ?string}|null */
    public ?array $importResult = null;

    #[Locked]
    public ?int $recordId = null;

    public string $form_date = '';

    public string $form_station = '';

    public string $aircraft_registration = '';

    public ?string $sta_time = null;

    public ?string $std_time = null;

    public ?string $cbm_action = null;

    public ?string $cbm_mp = null;

    public string $cbm_status = 'OPEN';

    public ?string $aiec_action = null;

    public ?string $aiec_mp = null;

    public string $aiec_status = 'OPEN';

    public ?string $reason = null;

    /** true = the short draft form (aircraft, station, STA / STD) for somebody who may plan but not fill in */
    public bool $draftMode = false;

    public function mount(): void
    {
        abort_unless(auth()->user()?->can('lgt.view'), 403);
    }

    public function updatingDate(): void
    {
        $this->resetPage();
    }

    public function updatingStation(): void
    {
        $this->resetPage();
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    /** @return array<int, string>|null null = all stations */
    private function allowedStations(): ?array
    {
        $user = auth()->user();
        if (! $user) {
            return null;
        }

        $explicit = StationScopeService::resolveExplicitScope($user);
        if ($explicit['explicit']) {
            return $explicit['stations'];
        }

        if (
            $user->hasAnyRole(array_merge(RoleHelper::GENERAL_SCOPE_ROLES, [RoleHelper::DEPUTY]))
            || $user->can('registry.view_all')
        ) {
            return null;
        }

        $tierScope = RbacTierService::stationScopeFor($user);
        if ($tierScope['has_tier']) {
            return $tierScope['stations'];
        }

        $korhubs = CbmStation::korhubsForUser($user);
        if (! empty($korhubs) || $user->hasAnyRole([RoleHelper::PIC_OUT_STA_A, RoleHelper::PIC_OUT_STA_B])) {
            $stations = CbmStation::stationsForUser($user);
            if (is_array($stations)) {
                return array_values(array_unique(array_filter(array_map(
                    static fn (mixed $s): string => strtoupper(trim((string) $s)),
                    $stations
                ))));
            }
        }

        if ($user->hasRole(RoleHelper::ADMIN_CGK)) {
            return ['CGK'];
        }

        if ($user->hasAnyRole(array_merge(RoleHelper::NATIONAL_ADMIN_ROLES, [RoleHelper::PIC_CBM_DEVELOPMENT], RoleHelper::ALL_PIC, [RoleHelper::PIC_CBM]))) {
            return null;
        }

        $sta = strtoupper(trim((string) ($user->station ?? '')));

        return $sta !== '' ? [$sta] : null;
    }

    private function seesAll(): bool
    {
        return $this->allowedStations() === null;
    }

    private function canFilterStations(): bool
    {
        $allowed = $this->allowedStations();

        return $allowed === null || count($allowed) > 1;
    }

    private function ownStation(): ?string
    {
        $allowed = $this->allowedStations();

        return $allowed !== null && count($allowed) === 1 ? $allowed[0] : null;
    }

    private function scoped()
    {
        $allowed = $this->allowedStations();

        return LgtRecord::query()->when($allowed !== null, fn ($q) => $q->whereIn('station', $allowed));
    }

    public function move(int $days): void
    {
        $this->date = Carbon::parse($this->date ?: now()->toDateString())->addDays($days)->toDateString();
        $this->resetPage();
    }

    public function today(): void
    {
        $this->date = now()->toDateString();
        $this->resetPage();
    }

    public function allDates(): void
    {
        $this->date = '';
        $this->resetPage();
    }

    public function syncFromRotation(): void
    {
        $u = auth()->user();
        abort_unless($u->can('lgt.manage') || $u->can('lgt.plan'), 403);

        $syncService = app(RotationLgtSyncService::class);
        $rotation = $syncService->findBestRotationForDate($this->date)
            ?? Rotation::query()->where('file_path', 'not like', '%.pdf')->latest()->latest('id')->first();

        if (! $rotation) {
            $this->dispatch('notify', ['icon' => 'warning', 'message' => 'Belum ada file Aircraft Rotation Excel yang diunggah.']);

            return;
        }

        $res = $syncService->syncFromRotation($rotation, $u->id, $this->allowedStations());
        app(DashboardSummarySyncService::class)->invalidateAll();
        $this->date = $res['work_date'];

        $this->dispatch('notify', ['icon' => 'success', 'message' => $syncService->formatSyncSummary($res)]);
    }

    public function exportExcel()
    {
        abort_unless(auth()->user()?->can('lgt.view'), 403);
        $allowed = $this->allowedStations();
        $filename = 'LGT Monitoring '.($this->date ?: 'All').'.xlsx';

        return Excel::download(
            new LgtExport($this->date, $this->station, $this->statusFilter, $allowed, $this->search),
            $filename,
            \Maatwebsite\Excel\Excel::XLSX,
            SpecialistProjectExport::XLSX_HEADERS
        );
    }

    public function openImportModal(): void
    {
        $u = auth()->user();
        abort_unless($u && ($u->can('lgt.manage') || $u->can('lgt.plan')), 403);
        $this->importFile = null;
        $this->chunkToken = '';
        $this->chunkFilename = '';
        $this->importResult = null;
        $this->resetErrorBag('importFile');
        $this->isImportModalOpen = true;
    }

    public function closeImportModal(): void
    {
        if (trim($this->chunkToken) !== '') {
            $resolved = ChunkUploadResolver::resolveForUser($this->chunkToken, (int) auth()->id());
            if ($resolved !== null && is_file($resolved['path'])) {
                @unlink($resolved['path']);
            }
        }

        $this->isImportModalOpen = false;
        $this->importFile = null;
        $this->chunkToken = '';
        $this->chunkFilename = '';
        $this->importResult = null;
        $this->resetErrorBag();
    }

    public function updatedImportFile(): void
    {
        $this->importResult = null;
        $this->resetErrorBag('importFile');
    }

    public function updatedChunkToken(): void
    {
        $this->importResult = null;
        $this->resetErrorBag('importFile');
    }

    public function importExcel(KpiExcelImporter $importer): void
    {
        $u = auth()->user();
        abort_unless($u && ($u->can('lgt.manage') || $u->can('lgt.plan')), 403);

        $source = $this->resolveImportSource();
        if ($source === null) {
            return;
        }

        try {
            @ini_set('memory_limit', '1G');
            $maxExec = (int) ini_get('max_execution_time');
            if ($maxExec > 0 && $maxExec < 180) {
                @set_time_limit(180);
            }

            $stats = $importer->importLgt($source['path'], false, null, $this->allowedStations());
            app(DashboardSummarySyncService::class)->invalidateAll();
            $this->importResult = $stats;
            $this->importFile = null;
            $this->chunkToken = '';
            $this->chunkFilename = '';
            $this->resetPage();

            $range = $stats['from'] && $stats['to'] ? " ({$stats['from']} s/d {$stats['to']})" : '';
            $this->dispatch('notify', [
                'icon' => 'success',
                'message' => "Import LGT selesai: {$stats['saved']} disimpan, {$stats['skipped']} dilewati{$range}.",
                'timer' => 5000,
            ]);
        } catch (\Throwable $e) {
            $this->addError('importFile', 'Gagal mengimpor file LGT: '.$e->getMessage());
        } finally {
            if ($source['cleanup'] && is_file($source['path'])) {
                @unlink($source['path']);
            }
        }
    }

    /**
     * @return array{path: string, cleanup: bool}|null
     */
    private function resolveImportSource(): ?array
    {
        if (trim($this->chunkToken) !== '') {
            $resolved = ChunkUploadResolver::resolveForUser($this->chunkToken, (int) auth()->id());
            if ($resolved === null) {
                $this->chunkToken = '';
                $this->chunkFilename = '';
                $this->addError('importFile', 'File unggahan sementara tidak ditemukan di server. Silakan pilih file ulang.');

                return null;
            }

            return ['path' => $resolved['path'], 'cleanup' => true];
        }

        $this->validate(['importFile' => 'required|file|mimes:xlsx,xls,xlsm,csv|max:51200'], [
            'importFile.required' => 'Pilih file LGT Monitoring terlebih dahulu.',
            'importFile.mimes' => 'Format file harus xlsx, xls, xlsm, atau csv.',
            'importFile.max' => 'Ukuran file melebihi batas maksimal 50 MB.',
        ]);

        return ['path' => $this->importFile->getRealPath(), 'cleanup' => false];
    }

    public function create(?int $copyFrom = null): void
    {
        $u = auth()->user();
        abort_unless($u->can('lgt.manage') || $u->can('lgt.plan'), 403);
        $this->resetForm();
        $this->draftMode = ! $u->can('lgt.manage');
        $this->form_date = $this->date ?: now()->toDateString();
        $this->form_station = $this->ownStation() ?? $this->station;

        if ($copyFrom) {   // another job for the same aircraft: keep aircraft, station and times
            $r = $this->scoped()->findOrFail($copyFrom);
            $this->form_date = $r->work_date->toDateString();
            $this->form_station = $r->station;
            $this->aircraft_registration = $r->aircraft_registration;
            $this->sta_time = $r->sta_time;
            $this->std_time = $r->std_time;
        }
        $this->isOpen = true;
    }

    public function edit(int $id): void
    {
        $u = auth()->user();
        abort_unless($u->can('lgt.manage') || $u->can('lgt.plan'), 403);
        $r = $this->scoped()->findOrFail($id);

        $this->resetForm();
        $this->draftMode = ! $u->can('lgt.manage');
        $this->recordId = $r->id;
        $this->form_date = $r->work_date->toDateString();
        $this->form_station = $r->station;
        $this->aircraft_registration = $r->aircraft_registration;
        $this->sta_time = $r->sta_time;
        $this->std_time = $r->std_time;
        $this->cbm_action = $r->cbm_action;
        $this->cbm_mp = $r->cbm_mp;
        $this->cbm_status = $r->cbm_status ?: 'OPEN';
        $this->aiec_action = $r->aiec_action;
        $this->aiec_mp = $r->aiec_mp;
        $this->aiec_status = $r->aiec_status ?: 'OPEN';
        $this->reason = $r->reason;
        $this->isOpen = true;
    }

    public function save(): void
    {
        $u = auth()->user();
        RbacTierService::authorizeWrite($u);
        $draft = ! $u->can('lgt.manage');   // plan-only: the jobs and statuses are not theirs to write
        abort_unless($u->can('lgt.manage') || $u->can('lgt.plan'), 403);
        $this->aircraft_registration = strtoupper(trim($this->aircraft_registration));
        $this->form_station = strtoupper(trim($this->form_station));

        $allowed = CbmStation::writableStationsForUser($u);
        if ($allowed !== null) {
            abort_unless(
                $this->form_station !== '' && in_array($this->form_station, $allowed, true),
                403,
                'Akses pengerjaan Anda tidak mencakup station ini.'
            );
        }
        $this->validate($draft ? [
            'form_date' => ['required', 'date'],
            'form_station' => ['required', 'string', 'max:10', $allowed !== null ? Rule::in($allowed) : 'string'],
            'aircraft_registration' => ['required', 'string', 'max:20'],
            'sta_time' => ['nullable', 'date_format:H:i'],
            'std_time' => ['nullable', 'date_format:H:i'],
        ] : [
            'form_date' => ['required', 'date'],
            'form_station' => ['required', 'string', 'max:10', $allowed !== null ? Rule::in($allowed) : 'string'],
            'aircraft_registration' => ['required', 'string', 'max:20'],
            'sta_time' => ['nullable', 'date_format:H:i'],
            'std_time' => ['nullable', 'date_format:H:i'],
            'cbm_action' => ['nullable', 'string', 'max:250', 'required_without:aiec_action'],
            'aiec_action' => ['nullable', 'string', 'max:250'],
            'cbm_mp' => ['nullable', 'string', 'max:250'],
            'aiec_mp' => ['nullable', 'string', 'max:250'],
            'cbm_status' => ['required', Rule::in(self::STATUSES)],
            'aiec_status' => ['required', Rule::in(self::STATUSES)],
            'reason' => [($this->cbm_status === 'CANCEL' || $this->aiec_status === 'CANCEL') ? 'required' : 'nullable', 'string', 'max:250'],
        ], [
            'cbm_action.required_without' => 'Isi task CBM atau task AIEC.',
            'form_station.in' => 'Anda hanya dapat mengelola LGT di station Anda sendiri.',
            'reason.required' => 'Alasan wajib diisi bila ada task yang dibatalkan.',
        ], ['form_date' => 'tanggal', 'form_station' => 'station', 'aircraft_registration' => 'registrasi pesawat', 'sta_time' => 'jam STA', 'std_time' => 'jam STD']);

        $aoc = app(AocResolver::class)->resolve($this->aircraft_registration)?->name;
        $data = [
            'work_date' => $this->form_date, 'station' => $this->form_station, 'aircraft_registration' => $this->aircraft_registration,
            'aoc' => $aoc, 'sta_time' => $this->sta_time ?: null, 'std_time' => $this->std_time ?: null,
            'cbm_action' => $this->cbm_action ?: null, 'cbm_mp' => $this->cbm_mp ?: null, 'cbm_status' => $this->cbm_action ? $this->cbm_status : null,
            'aiec_action' => $this->aiec_action ?: null, 'aiec_mp' => $this->aiec_mp ?: null, 'aiec_status' => $this->aiec_action ? $this->aiec_status : null,
            'reason' => $this->reason ?: null,
        ];

        if ($draft) {   // only the plan fields; the jobs stay as the fillers left them
            $data = array_intersect_key($data, array_flip(['work_date', 'station', 'aircraft_registration', 'aoc', 'sta_time', 'std_time']));
        }

        if ($this->recordId) {
            $record = $this->scoped()->findOrFail($this->recordId);
            CbmStation::authorizeStationWrite($u, $record->station);
            $record->update($data + (! $draft && ($data['cbm_action'] || $data['aiec_action']) && ! $record->filled_at ? ['filled_by' => $u->id, 'filled_at' => now()] : []));
        } else {
            $isDraft = $draft || (empty($data['cbm_action']) && empty($data['aiec_action']));
            $record = LgtRecord::create($data + ['drafted_by' => $u->id] + (! $isDraft ? ['filled_by' => $u->id, 'filled_at' => now()] : []));
            if ($isDraft) {
                $minutes = self::groundMinutes($record->sta_time, $record->std_time);
                $msg = "{$record->aircraft_registration} di {$record->station} tgl {$record->work_date->format('d M')}".($minutes !== null ? ' · ground time '.intdiv($minutes, 60).'j '.($minutes % 60).'m' : '').'. Isi task action taken / reason.';
                app(ImsNotifier::class)->toRole(RoleHelper::PIC_FINISHING, 'LGT baru perlu diisi', $msg, 'warning');
                app(ImsNotifier::class)->toRole(RoleHelper::PIC_SUPPORTING, 'LGT baru perlu diisi', $msg, 'warning');
            }
        }

        $this->date = $this->form_date;
        $this->close();
        $this->dispatch('notify', ['icon' => 'success', 'message' => 'LGT disimpan.']);
    }

    /** One-click Closed for one team of one job. */
    public function markTeamClosed(int $id, string $team): void
    {
        RbacTierService::authorizeWrite(auth()->user());
        abort_unless(auth()->user()->can('lgt.manage'), 403);
        abort_unless(in_array($team, ['cbm', 'aiec'], true), 422);
        $r = $this->scoped()->findOrFail($id);
        CbmStation::authorizeStationWrite(auth()->user(), $r->station);
        abort_unless($r->{$team.'_action'}, 422);

        $r->update([$team.'_status' => 'CLOSED']);
    }

    public function delete(int $id): void
    {
        RbacTierService::authorizeWrite(auth()->user());
        abort_unless(auth()->user()->can('lgt.manage') || auth()->user()->can('lgt.plan'), 403);
        $r = $this->scoped()->findOrFail($id);
        CbmStation::authorizeStationWrite(auth()->user(), $r->station);
        $r->delete();
        $this->dispatch('notify', ['icon' => 'success', 'message' => 'Baris LGT dihapus.']);
    }

    public function close(): void
    {
        $this->isOpen = false;
        $this->resetForm();
    }

    private function resetForm(): void
    {
        $this->draftMode = false;
        $this->reset(['recordId', 'form_date', 'form_station', 'aircraft_registration', 'sta_time', 'std_time', 'cbm_action', 'cbm_mp', 'aiec_action', 'aiec_mp', 'reason']);
        $this->cbm_status = 'OPEN';
        $this->aiec_status = 'OPEN';
        $this->resetErrorBag();
    }

    /** Ground time in minutes between STA and STD, past midnight when STD is earlier. */
    public static function groundMinutes(?string $sta, ?string $std): ?int
    {
        if (! $sta || ! $std) {
            return null;
        }
        [$sh, $sm] = array_map('intval', explode(':', $sta));
        [$dh, $dm] = array_map('intval', explode(':', $std));
        $d = ($dh * 60 + $dm) - ($sh * 60 + $sm);

        return $d < 0 ? $d + 24 * 60 : $d;
    }

    public function render()
    {
        $search = trim($this->search);
        $allowed = $this->allowedStations();
        $stationFilter = strtoupper(trim($this->station));
        $base = $this->scoped()
            ->when($this->date !== '', fn ($q) => $q->whereDate('work_date', $this->date))
            ->when($stationFilter !== '' && ($allowed === null || in_array($stationFilter, $allowed, true)), fn ($q) => $q->where('station', $stationFilter))
            ->when($search !== '', function ($q) use ($search) {
                $term = '%'.$search.'%';
                $q->where(fn ($w) => $w->where('aircraft_registration', 'like', $term)
                    ->orWhere('station', 'like', $term)
                    ->orWhere('aoc', 'like', $term)
                    ->orWhere('cbm_action', 'like', $term)
                    ->orWhere('cbm_mp', 'like', $term)
                    ->orWhere('aiec_action', 'like', $term)
                    ->orWhere('aiec_mp', 'like', $term)
                    ->orWhere('reason', 'like', $term));
            });

        $rows = (clone $base)
            ->when($this->statusFilter !== '', fn ($q) => $q->where(fn ($w) => $w->where('cbm_status', $this->statusFilter)->orWhere('aiec_status', $this->statusFilter)))
            ->orderByDesc('work_date')
            ->orderBy('station')
            ->orderByRaw('CASE WHEN sta_time IS NULL THEN 1 ELSE 0 END')
            ->orderBy('sta_time')
            ->orderBy('aircraft_registration')
            ->orderBy('id')
            ->scrollPaginate(50);

        $all = (clone $base)->toBase()->get(['station', 'aircraft_registration', 'sta_time', 'cbm_status', 'aiec_status']);
        $pct = fn ($f) => ($t = $all->whereNotNull($f)->count()) ? round($all->where($f, 'CLOSED')->count() / $t * 100, 1) : null;
        $summary = [
            'aircraft' => $all->unique(fn ($r) => $r->station.$r->aircraft_registration.$r->sta_time)->count(),
            'tasks' => $all->count(),
            'cbm' => $pct('cbm_status'), 'aiec' => $pct('aiec_status'),
            'open' => $all->filter(fn ($r) => $r->cbm_status === 'OPEN' || $r->aiec_status === 'OPEN')->count(),
            'cancel' => $all->filter(fn ($r) => $r->cbm_status === 'CANCEL' || $r->aiec_status === 'CANCEL')->count(),
        ];

        $stations = $allowed !== null
            ? collect($allowed)->sort()->values()
            : CbmStation::query()->where('status', 'Aktif')->pluck('station_code')
                ->merge(RosterEntry::query()->distinct()->pluck('station'))
                ->merge(LgtRecord::query()->distinct()->pluck('station'))
                ->map(static fn (mixed $s): string => strtoupper(trim((string) $s)))
                ->filter()
                ->unique()
                ->sort()
                ->values();

        return view('livewire.modules.lgt.index', [
            'rows' => $rows,
            'summary' => $summary,
            'aircraft' => Aircraft::orderBy('registration')->pluck('registration'),
            'stations' => $stations,
            'seesAll' => $this->seesAll(),
            'canFilterStations' => $this->canFilterStations(),
            'ownStation' => $this->ownStation(),
            'canManage' => auth()->user()->can('lgt.manage'),
            'canPlan' => auth()->user()->can('lgt.plan'),
            'statuses' => self::STATUSES,
        ])->layout('components.layouts.app', ['title' => 'Long Ground Time']);
    }
}

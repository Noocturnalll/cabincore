<?php

namespace App\Livewire\Modules\AircraftCleaning;

use App\Models\CbmStation;
use App\Models\LgtRecord;
use App\Services\Auth\RbacTierService;
use App\Services\Dashboard\DashboardSummarySyncService;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * AIEC Long Ground Time (LGT) view inside Aircraft Cleaning Hub, synchronized directly
 * with the single source of truth `lgt_records` table shared with `/modules/lgt`, `/reports/lgt`, and `/modules/jobs`.
 */
class LongGroundTime extends Component
{
    use WithPagination;

    /** @var array<int, string> */
    public const STATUSES = ['OPEN', 'CLOSED', 'CANCEL'];

    public string $search = '';

    public string $dateFilter = '';

    public string $stationFilter = '';

    public string $statusFilter = '';

    public bool $isEditModalOpen = false;

    #[Locked]
    public ?int $editingId = null;

    public string $editAircraft = '';

    public string $editStation = '';

    public string $editDate = '';

    public string $editAiecAction = '';

    public string $editAiecMp = '';

    public string $editAiecStatus = 'OPEN';

    public string $editReason = '';

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingDateFilter(): void
    {
        $this->resetPage();
    }

    public function updatingStationFilter(): void
    {
        $this->resetPage();
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    public function openAiecEdit(int $id): void
    {
        RbacTierService::authorizeWrite();

        $record = $this->findScopedRecord($id);
        $this->editingId = $record->id;
        $this->editAircraft = (string) $record->aircraft_registration;
        $this->editStation = strtoupper(trim((string) $record->station));
        $this->editDate = $record->work_date ? $record->work_date->toDateString() : '';
        $this->editAiecAction = (string) ($record->aiec_action ?? '');
        $this->editAiecMp = (string) ($record->aiec_mp ?? '');
        $this->editAiecStatus = in_array(strtoupper((string) $record->aiec_status), self::STATUSES, true)
            ? strtoupper((string) $record->aiec_status)
            : 'OPEN';
        $this->editReason = (string) ($record->reason ?? '');
        $this->resetValidation();
        $this->isEditModalOpen = true;
    }

    public function saveAiecUpdate(): void
    {
        RbacTierService::authorizeWrite();

        $this->validate([
            'editAiecAction' => ['nullable', 'string', 'max:500'],
            'editAiecMp' => ['nullable', 'string', 'max:120'],
            'editAiecStatus' => ['required', Rule::in(self::STATUSES)],
            'editReason' => ['nullable', 'string', 'max:500'],
        ]);

        if (! $this->editingId) {
            return;
        }

        $record = $this->findScopedRecord($this->editingId);
        $record->update([
            'aiec_action' => trim($this->editAiecAction) !== '' ? trim($this->editAiecAction) : null,
            'aiec_mp' => trim($this->editAiecMp) !== '' ? trim($this->editAiecMp) : null,
            'aiec_status' => strtoupper($this->editAiecStatus),
            'reason' => trim($this->editReason) !== '' ? trim($this->editReason) : $record->reason,
        ]);

        app(DashboardSummarySyncService::class)->invalidateAll();
        $this->isEditModalOpen = false;
        $this->editingId = null;

        $this->dispatch('notify', ['icon' => 'success', 'message' => "Status AIEC LGT untuk {$record->aircraft_registration} berhasil diperbarui."]);
    }

    public function setAiecStatus(int $id, string $status): void
    {
        RbacTierService::authorizeWrite();

        $normalized = strtoupper(trim($status));
        abort_unless(in_array($normalized, self::STATUSES, true), 422);

        $record = $this->findScopedRecord($id);
        $record->update(['aiec_status' => $normalized]);
        app(DashboardSummarySyncService::class)->invalidateAll();

        $this->dispatch('notify', ['icon' => 'success', 'message' => "LGT {$record->aircraft_registration} ditandai {$normalized} untuk AIEC."]);
    }

    public function closeEditModal(): void
    {
        $this->isEditModalOpen = false;
        $this->editingId = null;
        $this->resetValidation();
    }

    private function findScopedRecord(int $id): LgtRecord
    {
        $record = LgtRecord::query()->findOrFail($id);
        $allowed = CbmStation::operationalStationsForUser(auth()->user());
        if (is_array($allowed)) {
            $sta = strtoupper(trim((string) $record->station));
            abort_unless(in_array($sta, $allowed, true), 403, 'Station berada di luar cakupan Anda.');
        }

        return $record;
    }

    public function render()
    {
        $user = auth()->user();
        $allowedStations = CbmStation::operationalStationsForUser($user);
        $canWrite = $user && ! RbacTierService::isViewOnly($user);

        $baseQuery = LgtRecord::query();
        if (is_array($allowedStations)) {
            if ($allowedStations === []) {
                $baseQuery->whereRaw('1 = 0');
            } else {
                $placeholders = implode(', ', array_fill(0, count($allowedStations), '?'));
                $baseQuery->whereRaw("UPPER(TRIM(station)) IN ({$placeholders})", $allowedStations);
            }
        }

        $counts = [
            'total' => (clone $baseQuery)->count(),
            'open' => (clone $baseQuery)->where(fn ($q) => $q->whereNull('aiec_status')->orWhereRaw("UPPER(TRIM(aiec_status)) = 'OPEN'"))->count(),
            'closed' => (clone $baseQuery)->whereRaw("UPPER(TRIM(COALESCE(aiec_status, ''))) = 'CLOSED'")->count(),
            'cancel' => (clone $baseQuery)->whereRaw("UPPER(TRIM(COALESCE(aiec_status, ''))) = 'CANCEL'")->count(),
        ];

        $query = (clone $baseQuery)
            ->when($this->dateFilter !== '', fn ($q) => $q->whereDate('work_date', $this->dateFilter))
            ->when($this->stationFilter !== '', fn ($q) => $q->whereRaw('UPPER(TRIM(station)) = ?', [strtoupper(trim($this->stationFilter))]))
            ->when($this->statusFilter === 'OPEN', fn ($q) => $q->where(fn ($sq) => $sq->whereNull('aiec_status')->orWhereRaw("UPPER(TRIM(aiec_status)) = 'OPEN'")))
            ->when(in_array($this->statusFilter, ['CLOSED', 'CANCEL'], true), fn ($q) => $q->whereRaw('UPPER(TRIM(COALESCE(aiec_status, ""))) = ?', [$this->statusFilter]))
            ->when($this->search !== '', function ($q): void {
                $term = '%'.trim($this->search).'%';
                $q->where(function ($sq) use ($term): void {
                    $sq->where('aircraft_registration', 'like', $term)
                        ->orWhere('station', 'like', $term)
                        ->orWhere('aiec_action', 'like', $term)
                        ->orWhere('cbm_action', 'like', $term)
                        ->orWhere('aiec_mp', 'like', $term)
                        ->orWhere('reason', 'like', $term);
                });
            })
            ->orderByDesc('work_date')
            ->orderByDesc('id');

        $stationOptions = is_array($allowedStations)
            ? array_values(array_filter($allowedStations, fn (string $s): bool => $s !== '__NO_STATION__'))
            : CbmStation::query()->where('status', 'Aktif')->orderBy('station_code')->pluck('station_code')->all();

        return view('livewire.modules.aircraft-cleaning.long-ground-time', [
            'records' => $query->scrollPaginate(25),
            'counts' => $counts,
            'stationOptions' => $stationOptions,
            'canWrite' => $canWrite,
            'statuses' => self::STATUSES,
        ])->layout('components.layouts.app', ['title' => 'LGT Cleaning']);
    }
}

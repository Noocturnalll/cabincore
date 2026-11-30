<?php

namespace App\Livewire\Modules\DjaNsrdiR00;

use App\Models\CbmStation;
use App\Models\DjaNsrdiR00;
use App\Models\SyncSetting;
use App\Services\Auth\RbacTierService;
use App\Services\Dja\DjaNsrdiR00SyncService;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    #[Url(as: 'date')]
    public string $planDate = '';

    #[Url(as: 'aoc')]
    public string $filterAoc = '';

    #[Url(as: 'station')]
    public string $filterStation = '';

    #[Url(as: 'status')]
    public string $filterStatus = '';

    #[Url(as: 'match')]
    public string $filterMatch = '';

    #[Url(as: 'q')]
    public string $search = '';

    public string $sheetUrl = '';

    public bool $isSyncing = false;

    // Modal state for editing remarks / readiness
    public bool $isRemarkModalOpen = false;

    #[Locked]
    public ?int $selectedId = null;

    public string $editStatus = 'NOT OK';

    public string $editRemarks = '';

    public bool $autoWriteBackToGss = true;

    public function mount(): void
    {
        abort_unless(auth()->user()?->canAny(['menu.production', 'menu.cabin.dja', 'menu.nsrdi', 'kpi.view']), 403);

        if (empty($this->planDate)) {
            $latest = DjaNsrdiR00::max('plan_date');
            $this->planDate = $latest ? substr((string) $latest, 0, 10) : now()->toDateString();
        } else {
            $this->planDate = substr((string) $this->planDate, 0, 10);
        }

        if (SyncSetting::canOverrideSheet()) {
            $savedSheet = SyncSetting::spreadsheetIdFor(SyncSetting::DjaR00)
                ?: SyncSetting::spreadsheetIdFor(SyncSetting::Dja);

            $this->sheetUrl = $savedSheet ?: '';
        } else {
            $this->sheetUrl = '';
        }
    }

    public function setDate(string $date): void
    {
        $this->planDate = $date;
        $this->resetPage();
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingFilterAoc(): void
    {
        $this->resetPage();
    }

    public function updatingFilterStation(): void
    {
        $this->resetPage();
    }

    public function updatingFilterStatus(): void
    {
        $this->resetPage();
    }

    public function updatingFilterMatch(): void
    {
        $this->resetPage();
    }

    private function authorizeR00Write(DjaNsrdiR00 $record): void
    {
        $user = auth()->user();
        RbacTierService::authorizeWrite($user);
        abort_unless($user !== null && $user->canAny(['menu.production', 'menu.cabin.dja', 'menu.nsrdi']), 403);

        $allowedStations = CbmStation::operationalStationsForUser($user);
        if ($allowedStations !== null) {
            $sta = strtoupper(trim((string) $record->plan_station));
            abort_unless($sta !== '' && in_array($sta, $allowedStations, true), 403);
        }
    }

    public function syncFromGss(DjaNsrdiR00SyncService $syncService): void
    {
        SyncSetting::authorizeSheetOverride();

        $cleanInput = trim($this->sheetUrl);
        if ($cleanInput === '') {
            $this->dispatch('notify', [
                'icon' => 'warning',
                'message' => 'Masukkan Link atau ID Google Spreadsheet terlebih dahulu.',
            ]);

            return;
        }

        $spreadsheetId = DjaNsrdiR00SyncService::extractSpreadsheetId($cleanInput);
        SyncSetting::saveSpreadsheetId(SyncSetting::DjaR00, $spreadsheetId);

        $this->isSyncing = true;

        $result = $syncService->syncFromGss($spreadsheetId, $this->planDate);

        $this->isSyncing = false;

        if ($result['success']) {
            $this->dispatch('notify', [
                'icon' => 'success',
                'message' => $result['message'],
            ]);
        } else {
            $this->dispatch('notify', [
                'icon' => 'error',
                'message' => $result['message'],
            ]);
        }
    }

    public function markOk(int $id, DjaNsrdiR00SyncService $syncService): void
    {
        $record = DjaNsrdiR00::findOrFail($id);
        $this->authorizeR00Write($record);

        $record->update([
            'readiness_status' => DjaNsrdiR00::STATUS_OK,
            'readiness_remarks' => $record->readiness_remarks ?: 'Part Ready',
            'is_manual_edited' => true,
            'reviewed_by' => auth()->id(),
            'reviewed_at' => now(),
        ]);

        $gssWritten = false;
        if ($this->autoWriteBackToGss) {
            $gssWritten = $syncService->writeBackToGss($record);
        }

        $msg = "Dokumen {$record->nsrdi_number} diset OK (Ready).";
        if ($gssWritten) {
            $msg .= ' Status & remark berhasil ditulis ke Google Spreadsheet.';
        }

        $this->dispatch('notify', [
            'icon' => 'success',
            'message' => $msg,
        ]);
    }

    public function openNotOkModal(int $id): void
    {
        $record = DjaNsrdiR00::findOrFail($id);
        $this->authorizeR00Write($record);
        $this->selectedId = $record->id;
        $this->editStatus = DjaNsrdiR00::STATUS_NOT_OK;
        $this->editRemarks = $record->readiness_remarks ?: '';
        $this->isRemarkModalOpen = true;
    }

    public function openEditModal(int $id): void
    {
        $record = DjaNsrdiR00::findOrFail($id);
        $this->authorizeR00Write($record);
        $this->selectedId = $record->id;
        $this->editStatus = $record->readiness_status ?: DjaNsrdiR00::STATUS_NOT_OK;
        $this->editRemarks = $record->readiness_remarks ?: '';
        $this->isRemarkModalOpen = true;
    }

    public function saveRemarkModal(DjaNsrdiR00SyncService $syncService): void
    {
        if (! $this->selectedId) {
            return;
        }

        $record = DjaNsrdiR00::findOrFail($this->selectedId);
        $this->authorizeR00Write($record);

        $status = in_array($this->editStatus, [DjaNsrdiR00::STATUS_OK, DjaNsrdiR00::STATUS_NOT_OK], true)
            ? $this->editStatus
            : DjaNsrdiR00::STATUS_NOT_OK;

        $record->update([
            'readiness_status' => $status,
            'readiness_remarks' => trim($this->editRemarks),
            'is_manual_edited' => true,
            'reviewed_by' => auth()->id(),
            'reviewed_at' => now(),
        ]);

        $gssWritten = false;
        if ($this->autoWriteBackToGss) {
            $gssWritten = $syncService->writeBackToGss($record);
        }

        $this->isRemarkModalOpen = false;
        $this->selectedId = null;

        $msg = "Keputusan {$record->nsrdi_number} ({$status}) berhasil disimpan.";
        if ($gssWritten) {
            $msg .= ' Status & remark berhasil ditulis ke Google Spreadsheet.';
        }

        $this->dispatch('notify', [
            'icon' => 'success',
            'message' => $msg,
        ]);
    }

    public function closeRemarkModal(): void
    {
        $this->isRemarkModalOpen = false;
        $this->selectedId = null;
        $this->editRemarks = '';
    }

    public function render()
    {
        $user = auth()->user();
        $allowedStations = CbmStation::operationalStationsForUser($user);

        $baseQuery = DjaNsrdiR00::query();
        CbmStation::applyOperationalStationScope($baseQuery, $user, 'plan_station');
        if ($this->planDate) {
            $baseQuery->whereDate('plan_date', substr((string) $this->planDate, 0, 10));
        }

        // Summary counts
        $totalCount = (clone $baseQuery)->count();
        $okCount = (clone $baseQuery)->where('readiness_status', DjaNsrdiR00::STATUS_OK)->count();
        $notOkCount = (clone $baseQuery)->where('readiness_status', DjaNsrdiR00::STATUS_NOT_OK)->count();
        $pendingCount = (clone $baseQuery)->where('readiness_status', DjaNsrdiR00::STATUS_PENDING)->count();
        $matchedCount = (clone $baseQuery)->where('is_matched_daily_report', true)->count();

        // Filtered list query
        $listQuery = clone $baseQuery;

        if ($this->filterAoc) {
            $listQuery->where('aoc', $this->filterAoc);
        }

        if ($this->filterStation) {
            $listQuery->where('plan_station', $this->filterStation);
        }

        if ($this->filterStatus) {
            $listQuery->where('readiness_status', $this->filterStatus);
        }

        if ($this->filterMatch === 'matched') {
            $listQuery->where('is_matched_daily_report', true);
        } elseif ($this->filterMatch === 'unmatched') {
            $listQuery->where('is_matched_daily_report', false);
        }

        if ($this->search) {
            $s = '%'.trim($this->search).'%';
            $listQuery->where(function ($q) use ($s) {
                $q->where('nsrdi_number', 'like', $s)
                    ->orWhere('aircraft_registration', 'like', $s)
                    ->orWhere('part_number', 'like', $s)
                    ->orWhere('part_description', 'like', $s)
                    ->orWhere('description', 'like', $s)
                    ->orWhere('readiness_remarks', 'like', $s);
            });
        }

        $logs = $listQuery->orderBy('plan_station')->orderBy('aoc')->orderBy('id')->paginate(1000);

        $stations = CbmStation::active()
            ->when($allowedStations !== null, fn ($q) => $q->whereIn('station_code', $allowedStations))
            ->orderBy('station_code')
            ->get();

        $lastSync = SyncSetting::where('key', SyncSetting::DjaR00)->first();

        return view('livewire.modules.dja-nsrdi-r00.index', [
            'logs' => $logs,
            'totalCount' => $totalCount,
            'okCount' => $okCount,
            'notOkCount' => $notOkCount,
            'pendingCount' => $pendingCount,
            'matchedCount' => $matchedCount,
            'stations' => $stations,
            'lastSync' => $lastSync,
            'coreAocs' => ['JT' => 'Lion Air', 'ID' => 'Batik Air', 'IU' => 'Super Air Jet', 'IW' => 'Wings Air'],
        ])->layout('components.layouts.app', ['title' => 'DJA NSRDI R00 (Pre-Release Planning)']);
    }
}

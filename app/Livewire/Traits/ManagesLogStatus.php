<?php

namespace App\Livewire\Traits;

use App\Helpers\RoleHelper;
use App\Models\CbmStation;
use App\Models\DailyJobAssignment;
use App\Models\NsrdiLog;
use App\Models\SheetSyncLog;
use App\Services\Auth\RbacTierService;
use App\Services\Dja\DailyReportArchiver;
use App\Services\Dja\DjaPersister;
use App\Services\Dja\LocalLogDeletionService;
use App\Services\Dja\UnplannedSheetPusher;
use App\Services\GoogleSheetsSyncService;
use App\Services\Master\MasterSettings;
use App\Support\Security\ModuleAccessRegistry;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;

/**
 * Closed / Open actions of the WO, DMI and NSRDI logs.
 *
 *  - Closed: one click (with confirmation), clears the reason fields.
 *  - Open:   a modal that requires BOTH a reason code and remarks.
 *
 * Every change is written back to the planner sheet, and the user is told when that write-back failed.
 */
trait ManagesLogStatus
{
    /** Reason codes offered for an Open item (fallback when Master Data is empty). */
    public const REASON_CODES = ['AUTHOR', 'DEFFECT', 'GSE', 'IRR', 'LT', 'MP', 'NS', 'NT', 'OCT', 'TC', 'WT'];

    /** @return array<int, string> */
    public function openReasonCodes(): array
    {
        return app(MasterSettings::class)->codes('hold_reason', self::REASON_CODES);
    }

    public $isModalOpen = false;

    #[Locked]
    public $selectedLogId = null;

    public $status = 'Open';

    public $hold_reason_category = '';

    public $hold_remarks = '';

    /** @return class-string<Model> */
    abstract protected function statusLogModel(): string;

    /** Tab name in the planner sheet, e.g. 'DJA', 'DJA DMI', 'DJA NSRD'. */
    abstract protected function statusSheetTab(): string;

    /** Extra fields to set when the status changes (e.g. NSRDI close date). */
    protected function statusSideEffects(Model $log, string $status): array
    {
        return [];
    }

    protected function authorizeLogMutation(Model $log): void
    {
        $user = auth()->user();
        RbacTierService::authorizeWrite($user);

        if (! $user) {
            return;
        }

        $allowedStations = CbmStation::operationalStationsForUser($user);
        if ($allowedStations !== null) {
            $sta = strtoupper(trim((string) ($log->act_station ?: $log->plan_station ?: '')));
            if ($sta === '' && $log->dja_id) {
                $sta = strtoupper(trim((string) DailyJobAssignment::whereKey($log->dja_id)->value('station')));
            }
            abort_unless($sta !== '' && in_array($sta, $allowedStations, true), 403, 'Anda tidak memiliki akses untuk mengubah log station lain.');
        }

        if ((bool) ($log->is_submitted ?? false) && ! $user->hasAnyRole([RoleHelper::SUPER_ADMIN, RoleHelper::MANAGER, RoleHelper::DEPUTY, RoleHelper::PEMBINA, RoleHelper::PIC_CBM_PRODUCTION, ...RoleHelper::COD_DESK])) {
            abort(403, 'Log ini sudah terkunci pada Daily Report yang telah disubmit.');
        }
    }

    public function openStatusModal($id)
    {
        $log = ($this->statusLogModel())::findOrFail($id);
        $this->authorizeLogMutation($log);

        $this->selectedLogId = $log->id;
        $this->status = 'Open';
        $this->hold_reason_category = (string) ($log->hold_reason_category ?: ($log->code_open ?? ''));
        $this->hold_remarks = (string) ($log->hold_remarks ?: ($log->reason_open ?? ''));
        $this->resetValidation();
        $this->isModalOpen = true;
    }

    public function closeStatusModal()
    {
        $this->isModalOpen = false;
        $this->resetValidation();
    }

    /** Opening an item must say why: reason code and remarks are both mandatory. */
    protected function statusRules(): array
    {
        return [
            'hold_reason_category' => ['required', Rule::in($this->openReasonCodes())],
            'hold_remarks' => ['required', 'string', 'min:3', 'max:1000'],
        ];
    }

    protected function statusMessages(): array
    {
        return [
            'hold_reason_category.required' => 'Code reason wajib dipilih untuk status Open.',
            'hold_reason_category.in' => 'Code reason tidak valid.',
            'hold_remarks.required' => 'Remarks wajib diisi untuk status Open.',
            'hold_remarks.min' => 'Remarks minimal 3 karakter.',
        ];
    }

    /** Save as Open (modal submit). */
    public function updateStatus(GoogleSheetsSyncService $syncService)
    {
        $this->hold_remarks = trim((string) $this->hold_remarks);
        $this->validate($this->statusRules(), $this->statusMessages());

        $log = ($this->statusLogModel())::findOrFail($this->selectedLogId);
        $this->authorizeLogMutation($log);
        $this->applyStatus($log, 'Open', $this->hold_reason_category, $this->hold_remarks, $syncService);

        $this->isModalOpen = false;
    }

    /** Close in one click: clears reason code and remarks. */
    public function markClosed($id, GoogleSheetsSyncService $syncService)
    {
        $log = ($this->statusLogModel())::findOrFail($id);
        $this->authorizeLogMutation($log);
        $this->applyStatus($log, 'Closed', null, null, $syncService);
    }

    /** Delete strictly from local CBM database without changing Google Spreadsheet R01. */
    public function deleteLog(int $id, LocalLogDeletionService $deletionService): void
    {
        $log = ($this->statusLogModel())::findOrFail($id);
        $moduleKey = ModuleAccessRegistry::moduleKeyForComponent(static::class) ?? 'wo';
        $deleted = $deletionService->deleteLog($log, $moduleKey, auth()->user());

        $this->dispatch('notify', [
            'icon' => 'success',
            'message' => "{$deleted['kind']} {$deleted['doc_no']} dihapus dari database lokal (GSS R01 tidak berubah).",
        ]);
    }

    private function applyStatus(Model $log, string $status, ?string $code, ?string $remarks, GoogleSheetsSyncService $syncService): void
    {
        $opDate = $this->operationalDate();
        $extra = $this->statusSideEffects($log, $status);
        $dja = ! empty($log->dja_id) ? DailyJobAssignment::find($log->dja_id) : null;
        $hadReappearedNote = $dja && ! empty($dja->reappeared_note);

        if ($status === 'Open' && $hadReappearedNote) {
            if ($log instanceof NsrdiLog) {
                $extra['plan_date'] = $opDate;
            } else {
                $extra['date'] = $opDate;
            }
        }

        $table = $log->getTable();
        $syncFields = [
            'status' => $status,
            'hold_reason_category' => $code,
            'hold_remarks' => $remarks,
        ];
        if (Schema::hasColumn($table, 'code_open')) {
            $syncFields['code_open'] = $code;
        }
        if (Schema::hasColumn($table, 'reason_open')) {
            $syncFields['reason_open'] = $remarks;
        }

        $log->forceFill($syncFields + $extra)->save();

        if ($dja) {
            if ($status === 'Closed' || $hadReappearedNote) {
                $dja->update([
                    'date' => $opDate,
                    'last_dja_date' => $opDate,
                    'reappeared_note' => null,
                ]);
            } elseif ($dja->reappeared_note !== null) {
                $dja->update(['reappeared_note' => null]);
            }
        }

        app(DailyReportArchiver::class)->run();

        $label = $log->aircraft_registration ?: 'Data';
        $pushed = $this->pushStatusToSheet($log, $status, $code, $remarks, $syncService);

        if ($pushed === null) {
            // unplanned work: written to its Unplanned tab; a failure is only logged and retried (never shown)
            app(UnplannedSheetPusher::class)->push($log);
        } elseif ($pushed === false) {
            SheetSyncLog::note('push', 'failed', null, (string) ($log->wo_number ?? $log->dmi_number ?? $log->nsrdi_number ?? $log->id), 'Status tidak tertulis ke GSS DJA (akses tutup / koneksi).', ['status' => $status, 'code' => $code]);
        }

        $this->dispatch('notify', [
            'icon' => 'success',
            'message' => "{$label} ditandai {$status}.",
        ]);
    }

    /** @return bool|null null when the item has no planner-sheet task, otherwise whether the write-back worked */
    private function pushStatusToSheet(Model $log, string $status, ?string $code, ?string $remarks, GoogleSheetsSyncService $syncService): ?bool
    {
        // Only DJA NSRDI writes Closed/Open status back to Google Sheet R01; WO and DMI update local DB only.
        if (! ($log instanceof NsrdiLog)) {
            return true;
        }

        if (! $log->dja_id) {
            return null;
        }

        $dja = DailyJobAssignment::find($log->dja_id);
        if (! $dja || ! $dja->source_spreadsheet_id) {
            return null;
        }

        return (bool) $syncService->pushSync($dja->source_spreadsheet_id, $this->statusSheetTab(), $dja->task_id, $status, $remarks, $code);
    }

    /** The operational day, used for close dates (rolls over at 18:00 like the rest of the app). */
    protected function operationalDate(): string
    {
        return DjaPersister::activeDate();
    }
}

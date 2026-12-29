<?php

namespace App\Livewire\Modules\Inspection;

use App\Exports\PnInvestigationExport;
use App\Helpers\RoleHelper;
use App\Models\Aircraft;
use App\Models\NsrdiLog;
use App\Models\PnInvestigation;
use App\Services\Auth\RbacTierService;
use App\Support\DocNoNormalizer;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use Spatie\Permission\Models\Role;

class PnInvestigate extends Component
{
    use WithFileUploads, WithPagination;

    public string $search = '';

    public string $statusFilter = '';

    public string $issueFilter = '';

    // Modal Create Request
    public bool $showRequestModal = false;

    public string $r_ticket_no = '';

    public string $r_request_date = '';

    public ?int $r_nsrdi_log_id = null;

    public string $r_nsrdi_number = '';

    public string $r_ac_reg = '';

    public string $r_aoc = 'JT';

    public string $r_ac_type = '';

    public string $r_station = 'CGK';

    public string $r_issue_type = PnInvestigation::ISSUE_MISSING_EMRO_PN;

    public string $r_reported_pn = '';

    public string $r_defect_description = '';

    public string $r_requested_by = '';

    public $r_photo = null;

    // Modal Answer / Resolve Ticket
    public bool $showAnswerModal = false;

    #[Locked]
    public ?int $selectedTicketId = null;

    public string $a_valid_pn = '';

    public string $a_part_name = '';

    public string $a_ipc_ref = '';

    public string $a_cmm_ref = '';

    public string $a_amm_ref = '';

    public string $a_alternate_pn = '';

    public string $a_investigation_remarks = '';

    public string $a_investigated_by = '';

    public string $a_status = PnInvestigation::STATUS_SOLVED;

    public string $a_store_status = 'Waiting Store';

    // Filters & Photo Preview
    public string $storeFilter = '';

    public ?string $previewPhotoUrl = null;

    public ?string $previewPhotoTitle = null;

    #[Url]
    public string $prefill_pn = '';

    #[Url]
    public string $prefill_desc = '';

    protected $paginationTheme = 'tailwind';

    public function mount(): void
    {
        $this->r_request_date = now()->toDateString();
        $this->r_requested_by = auth()->user()?->name ?? 'Inspector / Tech';
        $this->a_investigated_by = auth()->user()?->name ?? 'P/N Investigate Team';

        if (trim($this->prefill_pn) !== '') {
            $this->r_reported_pn = trim($this->prefill_pn);
            $this->r_defect_description = trim($this->prefill_desc) !== ''
                ? trim($this->prefill_desc)
                : 'P/N tidak ditemukan di Master Catalog (AMM/CMM/IPC). Mohon investigasi P/N valid atau alternatif.';
            $this->r_ticket_no = $this->generateTicketNo();
            $this->showRequestModal = true;
        }
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatedIssueFilter(): void
    {
        $this->resetPage();
    }

    public function updatedRNsrdiNumber(string $val): void
    {
        $val = strtoupper(trim($val));
        if ($val === '') {
            $this->r_nsrdi_log_id = null;

            return;
        }

        $nsrdi = NsrdiLog::whereRaw('UPPER(TRIM(nsrdi_number)) = ?', [$val])
            ->orderByDesc('id')
            ->first();

        if ($nsrdi) {
            $this->r_nsrdi_log_id = $nsrdi->id;
            $this->r_ac_reg = strtoupper((string) $nsrdi->aircraft_registration);
            if ($nsrdi->aoc) {
                $this->r_aoc = strtoupper((string) $nsrdi->aoc);
            }
            if ($nsrdi->type) {
                $this->r_ac_type = (string) $nsrdi->type;
            }
            if ($nsrdi->plan_station || $nsrdi->act_station) {
                $this->r_station = (string) ($nsrdi->act_station ?: $nsrdi->plan_station);
            }
            if ($nsrdi->part_number && empty($this->r_reported_pn)) {
                $this->r_reported_pn = (string) $nsrdi->part_number;
            }
            if ($nsrdi->description && empty($this->r_defect_description)) {
                $this->r_defect_description = (string) $nsrdi->description;
            }
        }
    }

    public function updatedRAcReg(string $val): void
    {
        $val = strtoupper(trim($val));
        $ac = Aircraft::where('registration', $val)->first();
        if ($ac) {
            $this->r_ac_type = $ac->tipe ?? $ac->type_raw ?? $this->r_ac_type;
        }
    }

    public function openRequestModal(): void
    {
        $this->resetRequestForm();
        $this->r_ticket_no = $this->generateTicketNo();
        $this->showRequestModal = true;
    }

    public function closeRequestModal(): void
    {
        $this->showRequestModal = false;
        $this->resetRequestForm();
    }

    public function submitRequest(): void
    {
        RbacTierService::authorizeWrite();
        if (Role::count() > 0) {
            abort_unless(auth()->user()?->can('menu.production'), 403);
        }

        $this->validate([
            'r_request_date' => 'required|date',
            'r_ac_reg' => 'required|string|max:20',
            'r_issue_type' => 'required|string|max:120',
            'r_defect_description' => 'required|string|max:2000',
            'r_photo' => 'nullable|file|image|mimes:jpg,jpeg,png,webp|max:10240',
        ]);

        $photoPath = null;
        if ($this->r_photo && is_object($this->r_photo)) {
            $photoPath = app(\App\Services\Cloud\ModuleMediaDriveService::class)->store($this->r_photo, 'pn-investigations', 'pn-investigations', true);
        }

        $ticketNo = trim($this->r_ticket_no) !== '' ? trim($this->r_ticket_no) : $this->generateTicketNo();

        $nsrdiNumber = DocNoNormalizer::normalizeOrEmpty($this->r_nsrdi_number);
        $this->r_nsrdi_number = $nsrdiNumber;
        if ($nsrdiNumber !== '' && ! $this->r_nsrdi_log_id) {
            $matchedNsrdi = NsrdiLog::whereRaw("REPLACE(UPPER(TRIM(nsrdi_number)), ' ', '') = ?", [$nsrdiNumber])->latest('id')->first();
            if ($matchedNsrdi) {
                $this->r_nsrdi_log_id = $matchedNsrdi->id;
            }
        }

        $ticket = PnInvestigation::create([
            'ticket_no' => $ticketNo,
            'request_date' => $this->r_request_date,
            'nsrdi_log_id' => $this->r_nsrdi_log_id,
            'nsrdi_number' => $nsrdiNumber ?: null,
            'aircraft_registration' => strtoupper(trim($this->r_ac_reg)),
            'aoc' => strtoupper(trim($this->r_aoc)),
            'ac_type' => trim($this->r_ac_type) ?: null,
            'station' => strtoupper(trim($this->r_station)),
            'issue_type' => $this->r_issue_type,
            'reported_pn' => trim($this->r_reported_pn) ?: null,
            'defect_description' => trim($this->r_defect_description),
            'photo_path' => $photoPath,
            'requested_by' => trim($this->r_requested_by) ?: (auth()->user()?->name ?? 'Inspector'),
            'requester_id' => auth()->id(),
            'status' => 'Open',
            'store_status' => 'Waiting Store',
        ]);

        $this->closeRequestModal();
        session()->flash('message', "P/N Request Ticket {$ticket->ticket_no} created successfully.");
    }

    public function openAnswerModal(int $id): void
    {
        $ticket = PnInvestigation::find($id);
        if (! $ticket) {
            return;
        }

        $this->selectedTicketId = $ticket->id;
        $this->a_valid_pn = (string) ($ticket->valid_pn ?? '');
        $this->a_part_name = (string) ($ticket->part_name ?? '');
        $this->a_ipc_ref = (string) ($ticket->ipc_ref ?? '');
        $this->a_cmm_ref = (string) ($ticket->cmm_ref ?? '');
        $this->a_amm_ref = (string) ($ticket->amm_ref ?? '');
        $this->a_alternate_pn = (string) ($ticket->alternate_pn ?? '');
        $this->a_investigation_remarks = (string) ($ticket->investigation_remarks ?? '');
        $this->a_investigated_by = (string) ($ticket->investigated_by ?: (auth()->user()?->name ?? 'P/N Investigate Team'));
        $this->a_status = in_array($ticket->status, [PnInvestigation::STATUS_SOLVED, 'Answered', 'Closed'], true) ? PnInvestigation::STATUS_SOLVED : PnInvestigation::STATUS_SOLVED;
        $this->a_store_status = (string) ($ticket->store_status ?: 'Waiting Store');

        $this->showAnswerModal = true;
    }

    public function closeAnswerModal(): void
    {
        $this->showAnswerModal = false;
        $this->selectedTicketId = null;
    }

    public function submitAnswer(): void
    {
        RbacTierService::authorizeWrite();
        if (Role::count() > 0) {
            abort_unless(auth()->user()?->can('menu.production'), 403);
        }

        $ticket = PnInvestigation::find($this->selectedTicketId);
        if (! $ticket) {
            return;
        }

        $this->validate([
            'a_valid_pn' => 'required|string|max:100',
            'a_part_name' => 'required|string|max:150',
            'a_ipc_ref' => 'nullable|string|max:120',
            'a_cmm_ref' => 'nullable|string|max:120',
            'a_amm_ref' => 'nullable|string|max:120',
            'a_status' => 'required|in:Open,In Progress,Solved,Answered,Closed',
            'a_store_status' => 'required|in:Waiting Store,Ready at Store',
        ]);

        $validPn = strtoupper(trim($this->a_valid_pn));
        $partName = trim($this->a_part_name);
        $finalStatus = in_array($this->a_status, ['Solved', 'Answered', 'Closed'], true) ? PnInvestigation::STATUS_SOLVED : $this->a_status;

        $ticket->update([
            'valid_pn' => $validPn,
            'part_name' => $partName,
            'ipc_ref' => trim($this->a_ipc_ref) ?: null,
            'cmm_ref' => trim($this->a_cmm_ref) ?: null,
            'amm_ref' => trim($this->a_amm_ref) ?: null,
            'alternate_pn' => trim($this->a_alternate_pn) ?: null,
            'investigation_remarks' => trim($this->a_investigation_remarks) ?: null,
            'investigated_by' => trim($this->a_investigated_by) ?: (auth()->user()?->name ?? 'P/N Investigate Team'),
            'investigator_id' => auth()->id(),
            'answered_at' => now(),
            'status' => $finalStatus,
            'store_status' => $this->a_store_status,
        ]);

        // Auto-sync Valid P/N and Part Name back to NsrdiLog if linked by ID or NSRDI Number
        if ($ticket->nsrdi_log_id) {
            NsrdiLog::where('id', $ticket->nsrdi_log_id)->update([
                'part_number' => $validPn,
                'part_description' => $partName,
            ]);
        } elseif ($ticket->nsrdi_number) {
            NsrdiLog::whereRaw('UPPER(TRIM(nsrdi_number)) = ?', [strtoupper(trim($ticket->nsrdi_number))])->update([
                'part_number' => $validPn,
                'part_description' => $partName,
            ]);
        }

        $this->closeAnswerModal();
        session()->flash('message', "Ticket {$ticket->ticket_no} answered with P/N {$validPn} ({$partName}) and synced to NSRDI.");
    }

    public function deleteTicket(int $id): void
    {
        $user = auth()->user();
        RbacTierService::authorizeWrite($user);
        $ticket = PnInvestigation::find($id);
        if (! $ticket) {
            return;
        }

        if (Role::count() > 0) {
            $isOwner = $ticket->requester_id !== null && (int) $ticket->requester_id === (int) $user?->id;
            $isAdmin = $user !== null && $user->hasAnyRole([
                RoleHelper::SUPER_ADMIN,
                RoleHelper::MANAGER,
                RoleHelper::DEPUTY,
                RoleHelper::PEMBINA,
                RoleHelper::ADMIN_CGK,
                RoleHelper::PIC_CBM,
                RoleHelper::PIC_CBM_PRODUCTION,
                ...RoleHelper::COD_DESK,
            ]);
            abort_unless($isOwner || $isAdmin, 403, 'Hanya pembuat tiket atau Admin / PIC yang berwenang menghapus tiket investigasi.');
        }

        $ticketNo = $ticket->ticket_no;
        $ticket->delete();

        if ($this->selectedTicketId === $id) {
            $this->closeAnswerModal();
        }

        session()->flash('message', "Ticket {$ticketNo} has been deleted.");
    }

    public function export()
    {
        $fileName = 'PN Investigation '.now()->format('Ymd His').'.xlsx';

        return (new PnInvestigationExport(
            $this->search,
            $this->statusFilter,
            $this->storeFilter,
            ''
        ))->download($fileName);
    }

    public function openPhotoPreview(string $url, string $title): void
    {
        $this->previewPhotoUrl = $url;
        $this->previewPhotoTitle = $title;
    }

    public function closePhotoPreview(): void
    {
        $this->previewPhotoUrl = null;
        $this->previewPhotoTitle = null;
    }

    private function generateTicketNo(): string
    {
        $periode = now()->format('Ym');
        $prefix = "REQ-PN-{$periode}-";
        $last = PnInvestigation::where('ticket_no', 'like', "{$prefix}%")->orderByDesc('id')->first();
        if ($last) {
            $num = (int) substr((string) $last->ticket_no, strlen($prefix));

            return $prefix.str_pad((string) ($num + 1), 4, '0', STR_PAD_LEFT);
        }

        return $prefix.'0001';
    }

    private function resetRequestForm(): void
    {
        $this->r_ticket_no = '';
        $this->r_request_date = now()->toDateString();
        $this->r_nsrdi_log_id = null;
        $this->r_nsrdi_number = '';
        $this->r_ac_reg = '';
        $this->r_aoc = 'JT';
        $this->r_ac_type = '';
        $this->r_station = 'CGK';
        $this->r_issue_type = PnInvestigation::ISSUE_MISSING_EMRO_PN;
        $this->r_reported_pn = '';
        $this->r_defect_description = '';
        $this->r_requested_by = auth()->user()?->name ?? 'Inspector / Tech';
        $this->r_photo = null;
    }

    public function render()
    {
        $query = PnInvestigation::query()
            ->when($this->search !== '', function ($q) {
                $s = trim($this->search);
                $q->where(function ($sub) use ($s) {
                    $sub->where('ticket_no', 'like', "%{$s}%")
                        ->orWhere('nsrdi_number', 'like', "%{$s}%")
                        ->orWhere('aircraft_registration', 'like', "%{$s}%")
                        ->orWhere('reported_pn', 'like', "%{$s}%")
                        ->orWhere('valid_pn', 'like', "%{$s}%")
                        ->orWhere('part_name', 'like', "%{$s}%")
                        ->orWhere('defect_description', 'like', "%{$s}%")
                        ->orWhere('ipc_ref', 'like', "%{$s}%")
                        ->orWhere('cmm_ref', 'like', "%{$s}%")
                        ->orWhere('amm_ref', 'like', "%{$s}%");
                });
            })
            ->when($this->statusFilter !== '', function ($q) {
                if ($this->statusFilter === PnInvestigation::STATUS_SOLVED) {
                    $q->whereIn('status', [PnInvestigation::STATUS_SOLVED, 'Closed', 'Answered']);
                } else {
                    $q->where('status', $this->statusFilter);
                }
            })
            ->when($this->storeFilter !== '', fn ($q) => $q->where('store_status', $this->storeFilter))
            ->when($this->issueFilter !== '', fn ($q) => $q->where('issue_type', $this->issueFilter))
            ->orderByRaw("CASE WHEN status = 'Open' THEN 0 WHEN status = 'In Progress' THEN 1 ELSE 2 END")
            ->orderByDesc('request_date')
            ->orderByDesc('id');

        $investigations = $query->scrollPaginate(25);

        $totalTickets = PnInvestigation::count();
        $openTickets = PnInvestigation::whereIn('status', [PnInvestigation::STATUS_OPEN, PnInvestigation::STATUS_IN_PROGRESS])->count();
        $solvedTickets = PnInvestigation::whereIn('status', [PnInvestigation::STATUS_SOLVED, 'Answered', 'Closed'])->count();
        $mismatchTickets = PnInvestigation::where('issue_type', PnInvestigation::ISSUE_PN_MISMATCH)->count();

        $stats = [
            'total_tickets' => $totalTickets,
            'open_tickets' => $openTickets,
            'solved_tickets' => $solvedTickets,
            'mismatch_tickets' => $mismatchTickets,
        ];

        $selectedTicket = $this->selectedTicketId ? PnInvestigation::find($this->selectedTicketId) : null;

        return view('livewire.modules.inspection.pn-investigate', [
            'investigations' => $investigations,
            'stats' => $stats,
            'selectedTicket' => $selectedTicket,
        ])->layout('components.layouts.app', ['title' => 'P/N Investigation']);
    }
}

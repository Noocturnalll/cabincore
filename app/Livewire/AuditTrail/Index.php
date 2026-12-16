<?php

namespace App\Livewire\AuditTrail;

use App\Models\AuditLog;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    public ?array $chainStatus = null;

    public function mount(): void
    {
        $this->chainStatus = AuditLog::verifyChain();
    }

    public function verifyLedger(): void
    {
        $this->chainStatus = AuditLog::verifyChain();
    }

    public function render()
    {
        $logs = AuditLog::with('user')->orderByDesc('created_at')->orderByDesc('id')->scrollPaginate(25);
        $this->chainStatus ??= AuditLog::verifyChain();

        return view('livewire.audit-trail.index', [
            'logs' => $logs,
            'ledgerStatus' => $this->chainStatus,
        ])->layout('components.layouts.app', ['title' => 'Audit Trail']);
    }
}

<?php

namespace App\Livewire\AuditTrail;

use App\Models\AuditLog;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    public ?array $chainStatus = null;

    public function verifyLedger(): void
    {
        $this->chainStatus = AuditLog::verifyChain();
    }

    public function render()
    {
        $logs = AuditLog::with('user')->orderBy('created_at', 'desc')->scrollPaginate(25);
        $chainStatus = $this->chainStatus ?? AuditLog::verifyChain();

        return view('livewire.audit-trail.index', [
            'logs' => $logs,
            'chainStatus' => $chainStatus,
        ])->layout('components.layouts.app', ['title' => 'Audit Trail']);
    }
}

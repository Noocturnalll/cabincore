<?php

namespace App\Livewire;

use App\Services\Auth\ModulePermissionService;
use App\Services\Dashboard\DashboardSummarySyncService;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Dashboard terpadu (terpisah dari Overview): Operations, KPI Summary, KPI Scorecard, dan Monthly Report dalam 1 halaman gulir.
 * Module data is served through DashboardSummarySyncService snapshots and can be refreshed on demand.
 */
class DashboardHub extends Component
{
    #[Url(as: 't')]
    public string $tab = '';

    public function mount(): void
    {
        $this->tab = $this->resolve($this->tab);
    }

    public function setTab(string $tab): void
    {
        $this->tab = $this->resolve($tab);
    }

    public function syncNow(DashboardSummarySyncService $syncService): void
    {
        $syncService->invalidateAll();
        $this->dispatch('dashboard-synced');
        $this->dispatch('notify', icon: 'success', title: 'Ringkasan modul dashboard berhasil disinkronkan.');
    }

    private function resolve(string $tab): string
    {
        $canKpi = ModulePermissionService::canView(auth()->user(), 'kpi_dashboard');

        if (! $canKpi) {
            return 'ops';
        }

        return in_array($tab, ['ops', 'kpi', 'scorecard', 'monthly'], true) ? $tab : 'ops';
    }

    public function render(DashboardSummarySyncService $syncService)
    {
        if (function_exists('set_time_limit') && PHP_SAPI !== 'cli') {
            @set_time_limit(max(90, (int) ini_get('max_execution_time')));
        }

        $lastSynced = $syncService->lastSyncedAt();

        return view('livewire.dashboard-hub', [
            'canKpi' => ModulePermissionService::canView(auth()->user(), 'kpi_dashboard'),
            'lastSyncedLabel' => $lastSynced ? $lastSynced->format('d M Y H:i') : null,
        ])->layout('components.layouts.app', ['title' => 'Dashboard']);
    }
}

<div>
    <div style="display:flex;align-items:center;justify-content:space-between;gap:.75rem;flex-wrap:wrap;margin-bottom:1rem;">
        @if($canKpi)
            <div class="cbm-tabs" role="tablist" aria-label="Dashboard view" style="padding-left:0;padding-right:0;margin-bottom:0;">
                <a href="{{ route('dashboard', ['t' => 'overview']) }}" wire:navigate role="tab" aria-selected="{{ $tab === 'overview' ? 'true' : 'false' }}" class="cbm-tab {{ $tab === 'overview' ? 'active' : '' }}" style="text-decoration:none;">Overview</a>
                <a href="{{ route('dashboard', ['t' => 'kpi']) }}" wire:navigate role="tab" aria-selected="{{ $tab === 'kpi' ? 'true' : 'false' }}" class="cbm-tab {{ $tab === 'kpi' ? 'active' : '' }}" style="text-decoration:none;">KPI Summary</a>
                <a href="{{ route('dashboard', ['t' => 'ops']) }}" wire:navigate role="tab" aria-selected="{{ $tab === 'ops' ? 'true' : 'false' }}" class="cbm-tab {{ $tab === 'ops' ? 'active' : '' }}" style="text-decoration:none;">Operations</a>
            </div>
        @else
            <div></div>
        @endif

        <div style="display:flex;align-items:center;gap:.45rem;flex-wrap:wrap;">
            @if(Route::has('dashboard.export.pdf'))
                <a href="{{ route('dashboard.export.pdf') }}" target="_blank" class="mod-btn-outline" style="text-decoration:none;padding:.38rem .78rem;font-size:.76rem;">
                    Export PDF
                </a>
            @endif
            @if(Route::has('dashboard.export.pptx'))
                <a href="{{ route('dashboard.export.pptx') }}" class="mod-btn-primary" style="text-decoration:none;padding:.38rem .82rem;font-size:.76rem;">
                    Export PPTX
                </a>
            @endif
            @if(Route::has('master.ppt-themes') && auth()->user()?->canAny(['master.view', 'security.roles.view']))
                <a href="{{ route('master.ppt-themes') }}" wire:navigate class="mod-btn-outline" style="text-decoration:none;padding:.38rem .72rem;font-size:.76rem;" title="Atur Background/Tema PPT Perusahaan">
                    Tema PPT
                </a>
            @endif
        </div>
    </div>

    @if($tab === 'overview')
        <livewire:overview wire:key="hub-overview" />
    @elseif($tab === 'kpi')
        <livewire:reports.kpi-dashboard wire:key="hub-kpi" />
    @else
        <livewire:dashboard wire:key="hub-ops" />
    @endif
</div>

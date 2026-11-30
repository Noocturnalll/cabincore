<div
    x-data="{
        activeSection: '{{ $tab ?: 'ops' }}',
        jumpTo(id) {
            this.activeSection = id;
            const el = document.getElementById('dash-' + id);
            if (el) {
                el.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        },
        updateSpy() {
            const ids = ['ops', 'kpi', 'scorecard', 'monthly'];
            let current = this.activeSection;
            for (const id of ids) {
                const el = document.getElementById('dash-' + id);
                if (el && el.getBoundingClientRect().top <= 160) {
                    current = id;
                }
            }
            this.activeSection = current;
        }
    }"
    x-init="
        const initial = '{{ $tab }}';
        if (initial && initial !== 'ops') {
            $nextTick(() => {
                const el = document.getElementById('dash-' + initial);
                if (el) { el.scrollIntoView({ behavior: 'smooth', block: 'start' }); }
            });
        }
    "
    x-on:scroll.window.passive="updateSpy()"
>
    {{-- Sticky Quick-Jump Bar + Action Buttons --}}
    <div style="position:sticky; top:0; z-index:30; background:var(--cbm-bg, #0f1117); padding:.55rem 0 .75rem; margin-bottom:1rem; border-bottom:1px solid var(--cbm-card-border, rgba(255,255,255,.08)); display:flex; align-items:center; justify-content:space-between; gap:.75rem; flex-wrap:wrap;">
        @if($canKpi)
            <nav role="tablist" aria-label="Navigasi bagian Dashboard" style="display:flex; align-items:center; gap:.35rem; overflow-x:auto; max-width:100%; padding-bottom:.1rem;">
                @php
                    $navItems = [
                        'ops' => 'Operations',
                        'kpi' => 'KPI Summary',
                        'scorecard' => 'KPI Scorecard',
                        'monthly' => 'Monthly Report',
                    ];
                @endphp
                @foreach($navItems as $secId => $secLabel)
                    <button
                        type="button"
                        role="tab"
                        :aria-selected="activeSection === '{{ $secId }}' ? 'true' : 'false'"
                        x-on:click="jumpTo('{{ $secId }}')"
                        class="cbm-tab"
                        :class="activeSection === '{{ $secId }}' ? 'active' : ''"
                        style="white-space:nowrap; cursor:pointer;"
                    >
                        {{ $secLabel }}
                    </button>
                @endforeach
            </nav>
        @else
            <div></div>
        @endif

        <div style="display:flex; align-items:center; gap:.45rem; flex-wrap:wrap;">
            @if(!empty($lastSyncedLabel))
                <span class="mod-subtitle" style="font-size:.74rem; margin-right:.2rem;" title="Terakhir disinkronkan dari ringkasan modul">
                    Sinkron: {{ $lastSyncedLabel }}
                </span>
            @endif
            <button type="button" wire:click="syncNow" wire:loading.attr="disabled" wire:target="syncNow" class="mod-btn-outline" style="padding:.38rem .78rem; font-size:.76rem;">
                <span wire:loading.remove wire:target="syncNow">Sinkronkan</span>
                <span wire:loading wire:target="syncNow">Menyinkronkan...</span>
            </button>
            @if(Route::has('dashboard.export.pdf'))
                <a href="{{ route('dashboard.export.pdf') }}" target="_blank" class="mod-btn-outline" style="text-decoration:none; padding:.38rem .78rem; font-size:.76rem;">
                    Export PDF
                </a>
            @endif
            @if(Route::has('dashboard.export.pptx'))
                <a href="{{ route('dashboard.export.pptx') }}" class="mod-btn-primary" style="text-decoration:none; padding:.38rem .82rem; font-size:.76rem;">
                    Export PPTX
                </a>
            @endif
            @if(Route::has('master.ppt-themes') && auth()->user()?->canAny(['master.view', 'security.roles.view']))
                <a href="{{ route('master.ppt-themes') }}" wire:navigate class="mod-btn-outline" style="text-decoration:none; padding:.38rem .72rem; font-size:.76rem;" title="Atur Background/Tema PPT Perusahaan">
                    Tema PPT
                </a>
            @endif
        </div>
    </div>

    {{-- 1. OPERATIONS --}}
    <section id="dash-ops" style="scroll-margin-top:4.75rem; margin-bottom:2rem;">
        <livewire:dashboard wire:key="hub-ops" />
    </section>

    {{-- 2. KPI SUMMARY --}}
    @if($canKpi)
        <section id="dash-kpi" style="scroll-margin-top:4.75rem; margin-bottom:2rem; padding-top:1.25rem; border-top:2px solid var(--cbm-card-border, rgba(255,255,255,.08));">
            @if($tab === 'kpi')
                <livewire:reports.kpi-dashboard wire:key="hub-kpi" />
            @else
                <livewire:reports.kpi-dashboard lazy wire:key="hub-kpi" />
            @endif
        </section>

        {{-- 3. KPI SCORECARD --}}
        <section id="dash-scorecard" style="scroll-margin-top:4.75rem; margin-bottom:2rem; padding-top:1.25rem; border-top:2px solid var(--cbm-card-border, rgba(255,255,255,.08));">
            @if($tab === 'scorecard')
                <livewire:reports.kpi-scorecard wire:key="hub-scorecard" />
            @else
                <livewire:reports.kpi-scorecard lazy wire:key="hub-scorecard" />
            @endif
        </section>

        {{-- 4. MONTHLY REPORT --}}
        <section id="dash-monthly" style="scroll-margin-top:4.75rem; margin-bottom:2rem; padding-top:1.25rem; border-top:2px solid var(--cbm-card-border, rgba(255,255,255,.08));">
            @if($tab === 'monthly')
                <livewire:reports.monthly-report wire:key="hub-monthly" />
            @else
                <livewire:reports.monthly-report lazy wire:key="hub-monthly" />
            @endif
        </section>
    @endif
</div>

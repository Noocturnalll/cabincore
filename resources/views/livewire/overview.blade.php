<div class="kd" wire:loading.class="kd-busy">
    <x-kd-styles />

    @php
        $num = fn ($v) => $v === null ? '-' : rtrim(rtrim(number_format((float) $v, 1), '0'), '.');
        $toneColor = ['red' => '#ef4444', 'yellow' => '#f59e0b', 'green' => '#34d399', 'blue' => '#60a5fa', 'none' => '#94a3b8'];
        $routeOk = fn (?string $r) => $r && \Illuminate\Support\Facades\Route::has($r);
        $statusColor = fn (?string $s) => $s === 'HITS' ? '#34d399' : ($s === 'MISSES' ? '#ef4444' : '#94a3b8');
    @endphp

    <div style="display:flex; align-items:flex-start; justify-content:space-between; gap:.75rem; flex-wrap:wrap; margin-bottom:.5rem;">
        <x-master.page-header title="Overview"
            :subtitle="implode(', ', $data['roles']).' · '.($data['stations'] ? implode(', ', $data['stations']) : 'All stations').' · '.$data['month']"
            accent="blue" eyebrow="Main" />
        <div style="display:flex; align-items:center; gap:.5rem; flex-wrap:wrap; margin-top:.35rem;">
            @if(!empty($lastSyncedLabel))
                <span class="mod-subtitle" style="font-size:.74rem;">Sinkron: {{ $lastSyncedLabel }}</span>
            @endif
            <button type="button" wire:click="syncNow" wire:loading.attr="disabled" wire:target="syncNow" class="mod-btn-outline" style="padding:.38rem .78rem; font-size:.76rem;">
                <span wire:loading.remove wire:target="syncNow">Sinkronkan</span>
                <span wire:loading wire:target="syncNow">Menyinkronkan...</span>
            </button>
        </div>
    </div>

    @include('livewire.partials.korhub-sta-reporting-card')

    @if($status)
        @include('livewire.partials.division-status')
    @endif

    {{-- Action points --}}
    <section class="mod-card" style="padding:1rem 1.25rem;margin-bottom:1rem;" aria-label="Action points">
        <strong>Action Points</strong>
        <div class="mod-subtitle" style="font-size:.8rem;">Hal yang perlu ditindaklanjuti, diurutkan dari yang paling jauh dari target.</div>
        @if($data['actions'])
            <ol style="margin:.6rem 0 0 1.1rem;padding:0;line-height:1.6;font-size:.9rem;">
                @foreach($data['actions'] as $a)
                    <li style="margin-bottom:.3rem;">
                        <span style="display:inline-block;width:.5rem;height:.5rem;border-radius:999px;background:{{ $toneColor[$a['tone']] ?? '#94a3b8' }};margin-right:.35rem;"></span>
                        {{ $a['text'] }}
                        @if($routeOk($a['route']))<a href="{{ route($a['route']) }}" wire:navigate style="margin-left:.35rem;font-weight:700;">Open</a>@endif
                    </li>
                @endforeach
            </ol>
        @else
            <div style="margin-top:.6rem;font-size:.9rem;">Semua KPI bulan ini sesuai target dan tidak ada yang perlu dikejar.</div>
        @endif
    </section>

    {{-- Workforce & Roster Snapshot --}}
    @if(!empty($workforceWidget))
        <section class="mod-card" style="padding:1rem 1.25rem;margin-bottom:1rem;" aria-label="Workforce and Roster Summary">
            <div style="display:flex;justify-content:space-between;align-items:center;gap:.75rem;flex-wrap:wrap;margin-bottom:.75rem;">
                <div>
                    <strong>Workforce, Roster &amp; Alerts</strong>
                    <div class="mod-subtitle" style="font-size:.8rem;">
                        Date: {{ $workforceWidget['date'] }} · {{ $workforceWidget['station'] ?: 'All Stations' }}
                    </div>
                </div>
                <div style="display:flex;gap:.45rem;flex-wrap:wrap;">
                    @if($routeOk('modules.workforce-dashboard'))
                        <a href="{{ route('modules.workforce-dashboard') }}" wire:navigate class="mod-btn-outline" style="font-size:.78rem;">Open Workforce Dashboard</a>
                    @endif
                    @if($routeOk('modules.roster'))
                        <a href="{{ route('modules.roster') }}" wire:navigate class="mod-btn-outline" style="font-size:.78rem;">Open Roster</a>
                    @endif
                </div>
            </div>

            <div style="display:grid;gap:.75rem;grid-template-columns:repeat(auto-fit,minmax(8rem,1fr));">
                <div>
                    <div class="mod-subtitle" style="font-size:.74rem;">Active Working MP</div>
                    <div style="font-size:1.25rem;font-weight:800;color:#10b981;">{{ number_format($workforceWidget['working']) }}</div>
                </div>
                <div>
                    <div class="mod-subtitle" style="font-size:.74rem;">Training (TR)</div>
                    <div style="font-size:1.25rem;font-weight:800;color:#6366f1;">{{ number_format($workforceWidget['training']) }}</div>
                </div>
                <div>
                    <div class="mod-subtitle" style="font-size:.74rem;">Official Travel (SPD)</div>
                    <div style="font-size:1.25rem;font-weight:800;color:#06b6d4;">{{ number_format($workforceWidget['spd']) }}</div>
                </div>
                <div>
                    <div class="mod-subtitle" style="font-size:.74rem;">Assessment (ASM)</div>
                    <div style="font-size:1.25rem;font-weight:800;color:#f59e0b;">{{ number_format($workforceWidget['assessment']) }}</div>
                </div>
                <div>
                    <div class="mod-subtitle" style="font-size:.74rem;">Leave / Sick</div>
                    <div style="font-size:1.25rem;font-weight:800;">{{ $workforceWidget['cuti'] }} <span class="mod-subtitle" style="font-size:.78rem;">C</span> / {{ $workforceWidget['sakit'] }} <span class="mod-subtitle" style="font-size:.78rem;">S</span></div>
                </div>
                <div>
                    <div class="mod-subtitle" style="font-size:.74rem;">Pending Approvals</div>
                    <div style="font-size:1.25rem;font-weight:800;color:{{ $workforceWidget['pending_requests'] > 0 ? '#f59e0b' : 'inherit' }};">{{ number_format($workforceWidget['pending_requests']) }}</div>
                </div>
                <div>
                    <div class="mod-subtitle" style="font-size:.74rem;">Unrecorded Alerts</div>
                    <div style="font-size:1.25rem;font-weight:800;color:{{ $workforceWidget['unresolved_alerts'] > 0 ? '#ef4444' : '#34d399' }};">{{ number_format($workforceWidget['unresolved_alerts']) }}</div>
                </div>
            </div>
        </section>
    @endif

    {{-- Operational Support & Projects Snapshot --}}
    @if(!empty($supportWidget))
        <section class="mod-card" style="padding:1rem 1.25rem;margin-bottom:1rem;" aria-label="Operational Support and Projects">
            <div style="display:flex;justify-content:space-between;align-items:center;gap:.75rem;flex-wrap:wrap;margin-bottom:.75rem;">
                <div>
                    <strong>Projects &amp; Operational Support</strong>
                    <div class="mod-subtitle" style="font-size:.8rem;">
                        Ringkasan R00 Readiness, Transit Check, Specialist Projects, Tools, dan Dokumen.
                    </div>
                </div>
                <div style="display:flex;gap:.45rem;flex-wrap:wrap;">
                    @if($routeOk('modules.dja-nsrdi-r00'))
                        <a href="{{ route('modules.dja-nsrdi-r00') }}" wire:navigate class="mod-btn-outline" style="font-size:.78rem;">DJA R00</a>
                    @endif
                    @if($routeOk('modules.specialist'))
                        <a href="{{ route('modules.specialist') }}" wire:navigate class="mod-btn-outline" style="font-size:.78rem;">Specialist Projects</a>
                    @endif
                    @if($routeOk('tools.equipment'))
                        <a href="{{ route('tools.equipment') }}" wire:navigate class="mod-btn-outline" style="font-size:.78rem;">Tools</a>
                    @endif
                </div>
            </div>

            <div style="display:grid;gap:.75rem;grid-template-columns:repeat(auto-fit,minmax(8rem,1fr));">
                <div>
                    <div class="mod-subtitle" style="font-size:.74rem;">R00 Part Readiness</div>
                    <div style="font-size:1.25rem;font-weight:800;color:#10b981;">{{ $supportWidget['r00_rate'] }}% <span class="mod-subtitle" style="font-size:.78rem;">({{ number_format($supportWidget['r00_total']) }})</span></div>
                </div>
                <div>
                    <div class="mod-subtitle" style="font-size:.74rem;">Transit Checks</div>
                    <div style="font-size:1.25rem;font-weight:800;color:#38bdf8;">{{ number_format($supportWidget['transit_total']) }}</div>
                </div>
                <div>
                    <div class="mod-subtitle" style="font-size:.74rem;">Active Projects</div>
                    <div style="font-size:1.25rem;font-weight:800;color:#6366f1;">{{ number_format($supportWidget['specialist_active']) }}</div>
                </div>
                <div>
                    <div class="mod-subtitle" style="font-size:.74rem;">Tools Ready</div>
                    <div style="font-size:1.25rem;font-weight:800;color:#f59e0b;">{{ number_format($supportWidget['tools_available']) }}</div>
                </div>
                <div>
                    <div class="mod-subtitle" style="font-size:.74rem;">Controlled Docs</div>
                    <div style="font-size:1.25rem;font-weight:800;color:#06b6d4;">{{ number_format($supportWidget['documents_active']) }}</div>
                </div>
            </div>

            <div style="margin-top:.8rem;padding-top:.7rem;border-top:1px solid var(--cbm-card-border, rgba(148,163,184,.2));display:flex;justify-content:space-between;align-items:center;gap:.75rem;flex-wrap:wrap;font-size:.78rem;">
                <div style="display:flex;align-items:center;gap:.45rem;flex-wrap:wrap;">
                    <strong style="font-size:.76rem;">Specialist Workshop:</strong>
                    <span class="mod-subtitle">In {{ number_format($supportWidget['specialist_incoming'] ?? 0) }}</span>
                    <span class="mod-subtitle">&middot;</span>
                    <span class="mod-subtitle">Repair {{ number_format($supportWidget['specialist_in_repair'] ?? 0) }}</span>
                    <span class="mod-subtitle">&middot;</span>
                    <span style="color:#10b981;font-weight:700;">Ready {{ number_format($supportWidget['specialist_ready'] ?? 0) }}</span>
                    @if(($supportWidget['specialist_aog'] ?? 0) > 0)
                        <span class="mod-subtitle">&middot;</span>
                        <span style="color:#ef4444;font-weight:800;">AOG {{ number_format($supportWidget['specialist_aog']) }}</span>
                    @endif
                    @if(($supportWidget['specialist_us_issues'] ?? 0) > 0)
                        <span class="mod-subtitle">&middot;</span>
                        <span style="color:#f59e0b;font-weight:700;">U/S Issue {{ number_format($supportWidget['specialist_us_issues']) }}</span>
                    @endif
                </div>
                <div style="display:flex;align-items:center;gap:.55rem;flex-wrap:wrap;">
                    <span class="mod-subtitle">Produksi:</span>
                    <span style="font-weight:700;">Harian <span style="color:#6366f1;">{{ number_format($supportWidget['specialist_daily_output'] ?? 0) }}</span></span>
                    <span class="mod-subtitle">&middot;</span>
                    <span style="font-weight:700;">Mingguan <span style="color:#6366f1;">{{ number_format($supportWidget['specialist_weekly_output'] ?? 0) }}</span></span>
                    <span class="mod-subtitle">&middot;</span>
                    <span style="font-weight:700;">Bulanan <span style="color:#6366f1;">{{ number_format($supportWidget['specialist_monthly_output'] ?? 0) }}</span></span>
                </div>
            </div>
        </section>
    @endif

    {{-- KPIs: switch between this month and year to date --}}
    @if($data['kpis'])
        <div style="display:flex;justify-content:space-between;align-items:center;gap:.75rem;flex-wrap:wrap;margin:0 0 .6rem;">
            <h2 style="font-size:1rem;margin:0;">KPI</h2>
            <div class="kd-seg" role="tablist" aria-label="KPI period">
                <button type="button" role="tab" aria-selected="{{ $kpiView === 'month' ? 'true' : 'false' }}" wire:click="setKpiView('month')" class="{{ $kpiView === 'month' ? 'on' : '' }}">This Month</button>
                <button type="button" role="tab" aria-selected="{{ $kpiView === 'ytd' ? 'true' : 'false' }}" wire:click="setKpiView('ytd')" class="{{ $kpiView === 'ytd' ? 'on' : '' }}">Year to Date</button>
            </div>
        </div>
        <div style="display:grid;gap:.75rem;grid-template-columns:repeat(auto-fit,minmax(min(100%,15rem),1fr));margin-bottom:1rem;">
            @foreach($data['kpis'] as $k)
                @php
                    $cell = $kpiView === 'ytd' ? $k['ytd'] : $k['now'];
                    $color = $statusColor($cell['status']);
                    $bar = $cell['achievement'] === null ? 0 : min(100, $cell['achievement']);
                    $suffix = $k['unit'] === 'percent' ? '%' : '';
                @endphp
                <div class="mod-card" style="padding:.85rem 1rem;" wire:key="ov-kpi-{{ $k['key'] }}">
                    <div style="display:flex;justify-content:space-between;align-items:baseline;gap:.5rem;">
                        <strong>{{ $k['name'] }}</strong>
                        @if($cell['status'])<span style="font-size:.72rem;font-weight:800;color:{{ $color }};">{{ $cell['status'] }}</span>@endif
                    </div>
                    <div style="font-size:1.4rem;font-weight:800;margin:.25rem 0;">
                        {{ $num($cell['value']) }}{{ $cell['value'] !== null ? $suffix : '' }}
                        <span class="mod-subtitle" style="font-size:.8rem;font-weight:600;">/ {{ $num($kpiView === 'ytd' ? $k['ytd']['target'] : $k['target']) }}{{ $suffix }}</span>
                    </div>
                    <div style="background:rgba(148,163,184,.18);border-radius:999px;height:.45rem;overflow:hidden;">
                        <div style="width:{{ $bar }}%;height:100%;background:{{ $color }};"></div>
                    </div>
                    @if($k['manual'] && $cell['value'] === null)
                        <div class="mod-subtitle" style="font-size:.72rem;margin-top:.35rem;">Belum diisi</div>
                    @endif
                </div>
            @endforeach
        </div>
    @endif

    {{-- This week's production: tabs for document and AOC --}}
    @if($week)
        <section class="mod-card" style="padding:1rem 1.25rem;margin-bottom:1rem;" aria-label="This week">
            <div style="display:flex;justify-content:space-between;align-items:center;gap:.75rem;flex-wrap:wrap;">
                <div>
                    <strong>This Week</strong>
                    <div class="mod-subtitle" style="font-size:.8rem;">{{ \Carbon\Carbon::parse($week['from'])->format('d M') }} – {{ \Carbon\Carbon::parse($week['to'])->format('d M Y') }}</div>
                </div>
                <div style="display:flex;gap:.5rem;flex-wrap:wrap;">
                    <div class="kd-seg" role="tablist" aria-label="Document">
                        @foreach($docs as $d)
                            <button type="button" role="tab" aria-selected="{{ $docName === $d ? 'true' : 'false' }}" wire:click="setDoc('{{ $d }}')" class="{{ $docName === $d ? 'on' : '' }}">{{ $d }}</button>
                        @endforeach
                    </div>
                    <div class="kd-seg" role="tablist" aria-label="AOC">
                        <button type="button" role="tab" aria-selected="{{ $aocPick === 'ALL' ? 'true' : 'false' }}" wire:click="setAoc('ALL')" class="{{ $aocPick === 'ALL' ? 'on' : '' }}">All</button>
                        @foreach($aocs as $a)
                            <button type="button" role="tab" aria-selected="{{ $aocPick === $a ? 'true' : 'false' }}" wire:click="setAoc('{{ $a }}')" class="{{ $aocPick === $a ? 'on' : '' }}">{{ $a }}</button>
                        @endforeach
                    </div>
                </div>
            </div>

            <div style="display:grid;gap:.75rem;grid-template-columns:repeat(auto-fit,minmax(8rem,1fr));margin:.9rem 0;">
                <div><div class="mod-subtitle" style="font-size:.75rem;">Deploy</div><div style="font-size:1.3rem;font-weight:800;">{{ $picked['deploy'] }}</div></div>
                <div><div class="mod-subtitle" style="font-size:.75rem;">Closed</div><div style="font-size:1.3rem;font-weight:800;">{{ $picked['closed'] }}</div></div>
                <div><div class="mod-subtitle" style="font-size:.75rem;">Capacity</div><div style="font-size:1.3rem;font-weight:800;">{{ $picked['capacity'] }}</div></div>
                <div>
                    <div class="mod-subtitle" style="font-size:.75rem;">Achievement</div>
                    <div style="font-size:1.3rem;font-weight:800;color:{{ $picked['pct'] === null ? 'inherit' : ($picked['pct'] >= 95 ? '#34d399' : ($picked['pct'] >= 80 ? '#f59e0b' : '#ef4444')) }};">{{ $picked['pct'] === null ? '-' : $num($picked['pct']).'%' }}</div>
                </div>
            </div>

            @if($chart)<x-kd-chart :config="$chart" />@endif
            <div style="margin-top:.6rem;"><a href="{{ route('reports.weekly-production', ['doc' => $docName, 'aoc' => $aocPick]) }}" wire:navigate class="mod-btn-outline" style="display:inline-flex;font-size:.8rem;">Open Weekly Production</a></div>
        </section>
    @endif
</div>

<div class="kd mcard-host" wire:loading.class="kd-busy" x-data="{ filterSheetOpen: false }" @keydown.escape.window="filterSheetOpen = false">
    <x-kd-styles />
    <style>
        .kd-flag { display:inline-block; margin:.1rem .2rem .1rem 0; padding:.12rem .5rem; border-radius:999px; font-size:.7rem; font-weight:700; white-space:nowrap; }
        .kd-tabs { display:flex; gap:.4rem; overflow-x:auto; padding-bottom:.25rem; margin-bottom:1rem; -webkit-overflow-scrolling:touch; scrollbar-width:none; }
        .kd-tabs::-webkit-scrollbar { display:none; }
        .kd-tab { flex:0 0 auto; border:1px solid var(--cbm-card-border); background:var(--cbm-card-bg); color:var(--cbm-text-muted); border-radius:999px; padding:.4rem .85rem; font-size:.82rem; font-weight:700; cursor:pointer; transition:all .15s; }
        .kd-tab:hover { color:var(--cbm-text); border-color:var(--cbm-blue); }
        .kd-tab.on { background:var(--cbm-primary); color:var(--cbm-primary-text); border-color:var(--cbm-primary); font-weight:800; }
        .cbm-light .kd-tab.on { background:var(--cbm-primary); color:var(--cbm-primary-text); border-color:var(--cbm-primary); }
        .kd-main-tabs { display:flex; gap:.5rem; overflow-x:auto; padding-bottom:.55rem; margin-bottom:1.1rem; border-bottom:1px solid var(--cbm-divider); -webkit-overflow-scrolling:touch; scrollbar-width:none; }
        .kd-main-tabs::-webkit-scrollbar { display:none; }
        .kd-main-tab { flex:0 0 auto; border:1px solid var(--cbm-card-border); background:var(--cbm-card-bg); color:var(--cbm-text-muted); padding:.48rem .95rem; border-radius:999px; font-size:.84rem; font-weight:700; cursor:pointer; transition:all .15s; display:inline-flex; align-items:center; gap:.45rem; }
        .kd-main-tab:hover { background:var(--cbm-nav-hover); color:var(--cbm-text); border-color:var(--cbm-blue); }
        .kd-main-tab.on { background:var(--cbm-primary); color:var(--cbm-primary-text); border-color:var(--cbm-primary); font-weight:800; box-shadow:0 2px 10px var(--cbm-blue-glow); }
        .cbm-light .kd-main-tab.on { background:var(--cbm-primary); color:var(--cbm-primary-text); border-color:var(--cbm-primary); box-shadow:0 2px 8px rgba(37,41,67,.16); }
        .kd-badge { display:inline-block; font-size:.72rem; padding:.1rem .45rem; border-radius:999px; font-weight:800; background:var(--cbm-bg-subtle); color:var(--cbm-text); }
        .kd-main-tab.on .kd-badge { background:rgba(255,255,255,.2); color:#FFFFFF; }
        .cbm-light .kd-main-tab.on .kd-badge { background:rgba(255,255,255,.2); color:#FFFFFF; }
        .kd-table tbody tr.kd-click { cursor:pointer; }
        .kd-days { display:grid; grid-template-columns:repeat(auto-fill,minmax(5.4rem,1fr)); gap:.4rem; padding:1rem; }
        .kd-day { border-radius:.65rem; padding:.4rem .5rem; font-size:.75rem; background:var(--cbm-input-bg); border:1px solid var(--cbm-input-border); }
        .kd-day b { display:block; font-size:.8rem; }
        .kd-upload { display:flex; flex-wrap:wrap; gap:.6rem; align-items:center; padding:.85rem 1rem; }
        .kd-date-tag { display:inline-block; font-size:.72rem; padding:.12rem .4rem; border-radius:.4rem; background:var(--cbm-input-bg); border:1px solid var(--cbm-input-border); color:var(--cbm-text); margin:.1rem .15rem .1rem 0; }
        .kd-act-btn { display:inline-flex; align-items:center; gap:.35rem; border:1px solid var(--cbm-card-border); background:var(--cbm-input-bg); color:var(--cbm-text); padding:.45rem .85rem; border-radius:999px; font-size:.82rem; font-weight:600; cursor:pointer; transition:all .15s; text-decoration:none; }
        .kd-act-btn:hover { background:var(--cbm-nav-hover); border-color:var(--cbm-blue); color:var(--cbm-text); }
        .kd-act-btn-primary { background:var(--cbm-primary); color:var(--cbm-primary-text); border-color:var(--cbm-primary); font-weight:700; }
        .kd-act-btn-primary:hover { filter:brightness(1.08); background:var(--cbm-primary); color:var(--cbm-primary-text); border-color:var(--cbm-primary); }
        .cbm-light .kd-act-btn-primary { background:var(--cbm-primary); color:var(--cbm-primary-text); border-color:var(--cbm-primary); }
        .cbm-light .kd-act-btn-primary:hover { background:#32385C; color:#FFFFFF; border-color:#32385C; filter:none; }
        .kd-cell-alert { color:var(--cbm-status-danger-text); font-weight:700; }
        .kd-pager { padding:.75rem 1rem; border-top:1px solid var(--cbm-border-subtle); display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:.5rem; }
    </style>

    @php
        $tones = ['green' => 'var(--cbm-status-success-text)', 'yellow' => 'var(--cbm-status-warning-text)', 'red' => 'var(--cbm-status-danger-text)', 'none' => 'var(--cbm-status-neutral-text)', 'blue' => 'var(--cbm-status-info-text)'];
        $bgs = ['green' => 'var(--cbm-status-success-bg)', 'yellow' => 'var(--cbm-status-warning-bg)', 'red' => 'var(--cbm-status-danger-bg)', 'none' => 'var(--cbm-status-neutral-bg)', 'blue' => 'var(--cbm-status-info-bg)'];
        $flagTone = ['rajin' => 'green', 'sering_terlambat' => 'yellow', 'banyak_sakit' => 'red', 'banyak_cuti' => 'yellow', 'alpa' => 'red'];
        $st = fn ($v) => \App\Services\Kpi\AchievementStatus::for($v, 100);
        $chip = fn ($v) => '<span class="kd-chip" style="color:'.$tones[$st($v)].';background:'.$bgs[$st($v)].';">'.($v !== null ? rtrim(rtrim(number_format($v, 1), '0'), '.').'%' : '–').'</span>';
        $arrow = fn ($k) => $sort === $k ? '<span class="arrow">'.($dir === 'asc' ? '▲' : '▼').'</span>' : '';
        $periodLabel = match ($kind) {
            'week' => 'Week '.$from->isoWeek().' ('.$from->format('d M').' - '.$to->format('d M Y').')',
            'year' => $from->format('Y'),
            'quarter' => 'Q'.$from->quarter.' '.$from->format('Y'),
            default => $from->format('F Y'),
        };
        $dayTone = ['hadir' => 'green', 'sakit' => 'red', 'cuti' => 'yellow', 'izin' => 'blue', 'alpa' => 'red', 'libur' => 'none', 'training' => 'blue'];
    @endphp

    <div class="kd-skel" aria-hidden="true"></div>

    <x-master.page-header title="Attendance & Discipline" subtitle="Punctuality, sick leave, annual leave, absence, and resigned personnel tracking." accent="blue" eyebrow="Development & GA" />

    <x-flash />

    @php
        $attFilterCount = collect([
            $seesAll && $station !== '',
            $divisionFilter !== '',
            $supervisorFilter !== '',
            $flag !== '',
        ])->filter()->count();
        $attHasAnyFilter = $attFilterCount > 0 || $search !== '';
    @endphp
    <div class="kd-bar mcard-toolbar-wrap">
        <div class="kd-group mcard-meta-row" style="padding-left:0;padding-right:0;border-bottom:0;">
            <div class="kd-seg" role="tablist" aria-label="Period">
                @foreach(['week' => 'Week', 'month' => 'Month', 'quarter' => 'Quarter', 'year' => 'Year'] as $k => $l)
                    <button type="button" role="tab" aria-selected="{{ $kind === $k ? 'true' : 'false' }}" wire:click="setKind('{{ $k }}')" class="{{ $kind === $k ? 'on' : '' }}">{{ $l }}</button>
                @endforeach
            </div>
            <div class="kd-nav">
                <button type="button" wire:click="move(-1)" aria-label="Previous period">‹</button>
                <span class="kd-label">{{ $periodLabel }}</span>
                <button type="button" wire:click="move(1)" aria-label="Next period">›</button>
            </div>
        </div>
        <div class="kd-group mcard-filters-wrap">
            <div class="mcard-search-row mcard-bar-standalone">
                <input type="search" wire:model.live.debounce.250ms="search" placeholder="Cari nama, ID, divisi..." aria-label="Search employee" style="min-width:10.5rem;">
                <x-mobile.filter-trigger :count="$attFilterCount" />
            </div>

            <x-mobile.filter-sheet title="Filter Presensi & Disiplin" :count="$attFilterCount" reset-action="resetFilters" :has-reset="$attHasAnyFilter">
                @if($seesAll)
                    <div class="mcard-sheet-field">
                        <span class="mcard-sheet-label">Station — STA</span>
                        <select wire:model.live="station" aria-label="Filter station">
                            <option value="">All Stations</option>
                            @foreach($stationOptions as $s)<option value="{{ $s }}">{{ $s }}</option>@endforeach
                        </select>
                    </div>
                @endif

                <div class="mcard-sheet-field">
                    <span class="mcard-sheet-label">Divisi</span>
                    <select wire:model.live="divisionFilter" aria-label="Filter division">
                        <option value="">All Divisions</option>
                        @foreach($divisions as $d)
                            <option value="{{ $d->id }}">{{ $d->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="mcard-sheet-field">
                    <span class="mcard-sheet-label">Atasan Langsung</span>
                    <select wire:model.live="supervisorFilter" aria-label="Filter supervisor">
                        <option value="">All Atasan Langsung</option>
                        @foreach($supervisorOptions as $spv)
                            <option value="{{ $spv }}">{{ $spv }}</option>
                        @endforeach
                    </select>
                </div>
            </x-mobile.filter-sheet>

            @if($attHasAnyFilter)
                <button type="button" wire:click="resetFilters" class="kd-act-btn mcard-desktop-reset" title="Clear active filters">
                    ✕ Reset
                </button>
            @endif

            <div class="mcard-meta-row" style="display:inline-flex;gap:.45rem;align-items:center;border-bottom:0;">
                @if(\App\Livewire\Modules\Attendance\LeaderDailyCheckin::canAccess(auth()->user()))
                    <a href="{{ route('modules.leader-attendance') }}" wire:navigate class="kd-act-btn kd-act-btn-primary" title="Record daily attendance directly from working roster">
                        Daily Attendance — Roster
                    </a>
                @endif
                <button type="button" wire:click="exportExcel" class="kd-act-btn" title="Download full attendance & discipline workbook with Pivot sheets" style="background:#107c41;color:#fff;border-color:#107c41;">
                    Export Excel
                </button>
                <button type="button" wire:click="exportCsv" class="kd-act-btn" title="Download current tab as CSV">
                    Export CSV
                </button>

                @if($canImport)
                    <button type="button" wire:click="openImportModal" class="kd-act-btn" style="background:var(--cbm-blue-strong);color:#FFFFFF;border-color:var(--cbm-blue-strong);font-weight:600;" title="Import file spreadsheet attendance (.xlsx, .xls, .csv)">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display:inline-block;vertical-align:middle;margin-right:4px;"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                        Import Attendance
                    </button>
                @endif

                @if($canManage)
                    <button type="button" wire:click="openRecordModal" class="kd-act-btn" title="Record manual sick, leave, permit, or absent status">
                        <span>+</span> Record Attendance
                    </button>
                    <button type="button" wire:click="openResignModal" class="kd-act-btn" title="Record resigned staff">
                        Record Resignation
                    </button>
                @endif
            </div>
        </div>
    </div>

    {{-- Today's Daily Attendance Compliance Summary --}}
    @if(!empty($dailyCompliance) && $dailyCompliance['scheduled'] > 0)
        <div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:.75rem 1rem; padding:.85rem 1rem; margin-bottom:1rem; border-radius:.9rem; background:var(--cbm-card-bg); border:1px solid var(--cbm-card-border);">
            <div style="display:flex; flex-wrap:wrap; align-items:center; gap:.55rem .9rem;">
                <div>
                    <div style="font-size:.68rem; font-weight:800; text-transform:uppercase; letter-spacing:.04em; color:var(--cbm-text-muted);">Today's Daily Attendance Compliance</div>
                    <div style="font-size:.95rem; font-weight:900; color:var(--cbm-text); margin-top:.1rem;">
                        {{ $dailyCompliance['recorded'] }} / {{ $dailyCompliance['scheduled'] }} Recorded
                        <span style="color:var(--cbm-blue, #365CF5);">({{ number_format($dailyCompliance['completion_pct'], 1) }}%)</span>
                    </div>
                </div>
                <span class="kd-flag" style="background:var(--cbm-status-success-bg); color:var(--cbm-status-success-text);">
                    {{ $dailyCompliance['complete_groups'] }}/{{ $dailyCompliance['total_groups'] }} Complete
                </span>
                <span class="kd-flag" style="background:{{ $dailyCompliance['pending'] > 0 ? 'var(--cbm-status-warning-bg)' : 'var(--cbm-status-success-bg)' }}; color:{{ $dailyCompliance['pending'] > 0 ? 'var(--cbm-status-warning-text)' : 'var(--cbm-status-success-text)' }};">
                    {{ $dailyCompliance['pending'] }} Pending
                </span>
                @if($dailyCompliance['past_cutoff_groups'] > 0)
                    <span class="kd-flag" style="background:var(--cbm-status-danger-bg); color:var(--cbm-status-danger-text);">
                        {{ $dailyCompliance['past_cutoff_groups'] }} Past Cutoff
                    </span>
                @endif
            </div>
            <div style="display:flex; flex-wrap:wrap; align-items:center; gap:.35rem;">
                @foreach(array_slice($dailyCompliance['groups'], 0, 8) as $grp)
                    @php
                        $grpBg = $grp['status_tone'] === 'success' ? 'var(--cbm-status-success-bg)' : ($grp['status_tone'] === 'danger' ? 'var(--cbm-status-danger-bg)' : 'var(--cbm-status-warning-bg)');
                        $grpColor = $grp['status_tone'] === 'success' ? 'var(--cbm-status-success-text)' : ($grp['status_tone'] === 'danger' ? 'var(--cbm-status-danger-text)' : 'var(--cbm-status-warning-text)');
                    @endphp
                    <span class="kd-flag" style="background:{{ $grpBg }}; color:{{ $grpColor }}; margin:0;" title="{{ $grp['station'] }} {{ $grp['unit_label'] }}: {{ $grp['status_label'] }}">
                        {{ $grp['station'] }} &middot; {{ $grp['unit_label'] }} {{ $grp['recorded'] }}/{{ $grp['scheduled'] }}
                    </span>
                @endforeach
                <a href="{{ route('modules.leader-attendance') }}" wire:navigate class="kd-act-btn" style="font-size:.75rem; padding:.3rem .72rem;">Open Daily Attendance</a>
            </div>
        </div>
    @endif

    {{-- Main Subnavigation Tabs --}}
    <nav class="kd-main-tabs" role="tablist" aria-label="Attendance & Discipline tabs">
        <button type="button" role="tab" aria-selected="{{ $tab === 'overview' ? 'true' : 'false' }}" wire:click="setTab('overview')" class="kd-main-tab {{ $tab === 'overview' ? 'on' : '' }}">
            Attendance Overview <span class="kd-badge">{{ $rows->count() }}</span>
        </button>
        <button type="button" role="tab" aria-selected="{{ $tab === 'summary' ? 'true' : 'false' }}" wire:click="setTab('summary')" class="kd-main-tab {{ $tab === 'summary' ? 'on' : '' }}">
            Ringkasan Summary (Atasan &amp; STA) <span class="kd-badge">{{ $bySupervisor->count() }} Spv · {{ $byStation->count() }} STA</span>
        </button>
        <button type="button" role="tab" aria-selected="{{ $tab === 'sakit' ? 'true' : 'false' }}" wire:click="setTab('sakit')" class="kd-main-tab {{ $tab === 'sakit' ? 'on' : '' }}">
            Sick Leave <span class="kd-badge">{{ count($sakitList) }}</span>
        </button>
        <button type="button" role="tab" aria-selected="{{ $tab === 'cuti' ? 'true' : 'false' }}" wire:click="setTab('cuti')" class="kd-main-tab {{ $tab === 'cuti' ? 'on' : '' }}">
            Annual Leave <span class="kd-badge">{{ count($cutiList) }}</span>
        </button>
        <button type="button" role="tab" aria-selected="{{ $tab === 'alpa' ? 'true' : 'false' }}" wire:click="setTab('alpa')" class="kd-main-tab {{ $tab === 'alpa' ? 'on' : '' }}">
            Absent (Alpa) <span class="kd-badge">{{ count($alpaList) }}</span>
        </button>
        <button type="button" role="tab" aria-selected="{{ $tab === 'resign' ? 'true' : 'false' }}" wire:click="setTab('resign')" class="kd-main-tab {{ $tab === 'resign' ? 'on' : '' }}">
            Resigned Staff <span class="kd-badge">{{ count($resignList) }}</span>
        </button>
    </nav>

    {{-- TAB 1: ATTENDANCE OVERVIEW --}}
    @if($tab === 'overview')
        <div class="kd-cards">
            @php $allAssumed = $summary['people'] > 0 && $summary['assumed'] === $summary['people']; @endphp
            <div class="kd-card" style="--tone: {{ $allAssumed ? $tones['none'] : $tones[$st($summary['on_time'])] }}">
                <div class="t">On-Time Arrival</div>
                <div class="v">{{ $summary['on_time'] !== null && ! $allAssumed ? $summary['on_time'].'%' : '–' }}</div>
                <div class="s">{{ $allAssumed ? 'no imported attendance yet' : 'avg across '.$summary['people'].' personnel' }}</div>
            </div>
            <div class="kd-card" style="--tone: {{ $tones['green'] }}">
                <div class="t">Diligent</div>
                <div class="v">{{ $summary['flags']['rajin'] }}</div>
                <div class="s">punctual with zero discipline flags</div>
            </div>
            <div class="kd-card" style="--tone: {{ $tones['yellow'] }}">
                <div class="t">Often Late</div>
                <div class="v">{{ $summary['flags']['sering_terlambat'] }}</div>
                <div class="s">{{ $summary['late'] }} late event(s)</div>
            </div>
            <div class="kd-card" style="--tone: {{ $tones['red'] }}">
                <div class="t">Excessive Sick Leave</div>
                <div class="v">{{ $summary['flags']['banyak_sakit'] }}</div>
                <div class="s">{{ $summary['sick'] }} days ({{ $summary['sick_people'] }} staff)</div>
            </div>
            <div class="kd-card" style="--tone: {{ $tones['yellow'] }}">
                <div class="t">Excessive Leave</div>
                <div class="v">{{ $summary['flags']['banyak_cuti'] }}</div>
                <div class="s">{{ $summary['leave'] }} days ({{ $summary['leave_people'] }} staff)</div>
            </div>
            <div class="kd-card" style="--tone: {{ $tones['red'] }}">
                <div class="t">Absent (Alpa)</div>
                <div class="v">{{ $summary['absent'] }}</div>
                <div class="s">{{ $summary['absent_people'] }} staff recorded absent</div>
            </div>
            <div class="kd-card" style="--tone: {{ $tones['none'] }}">
                <div class="t">Resigned in Period</div>
                <div class="v">{{ $summary['period_resign'] }}</div>
                <div class="s">{{ $summary['total_resigned'] }} total resigned recorded</div>
            </div>
        </div>

        @if($summary['assumed'] > 0)
            <div class="kd-sub" style="margin:-.25rem 0 1rem;color:#f59e0b;">
                {{ $summary['assumed'] }} employee(s) have no imported attendance in this period: presence is assumed from the roster, with only roster sick/leave codes counted. Import an attendance file to track lateness accurately.
            </div>
        @endif

        {{-- Periodic Trend Breakdown --}}
        @if(!empty($weeklyBreakdown))
            <section class="kd-panel" aria-label="Weekly and periodic attendance trends">
                <h2>
                    <span>Attendance Trends ({{ $kind === 'week' ? 'Daily' : ($kind === 'month' ? 'Weekly' : 'Monthly') }})</span>
                    <span class="kd-sub">Attendance, punctuality, and man hours breakdown</span>
                </h2>
                <div class="kd-wrap mcard-desktop-table">
                    <table class="kd-table">
                        <thead>
                            <tr>
                                <th style="cursor:default;">Period</th>
                                <th style="cursor:default;">Working Days</th>
                                <th style="cursor:default;">Attendance Rate</th>
                                <th style="cursor:default;">On Time</th>
                                <th style="cursor:default;">Late</th>
                                <th style="cursor:default;">Sick</th>
                                <th style="cursor:default;">Leave</th>
                                <th style="cursor:default;">Absent</th>
                                <th style="cursor:default;">Man Hours</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($weeklyBreakdown as $wb)
                                <tr wire:key="wb-{{ $wb['key'] }}">
                                    <td><strong>{{ $wb['label'] }}</strong></td>
                                    <td>{{ $wb['working'] }}</td>
                                    <td>{!! $chip($wb['attendance_rate']) !!}</td>
                                    <td>{!! $chip($wb['on_time_rate']) !!}</td>
                                    <td>{{ $wb['late'] }}</td>
                                    <td>{{ $wb['sick'] }}</td>
                                    <td>{{ $wb['leave'] }}</td>
                                    <td style="{{ $wb['absent'] ? 'color:#ef4444;font-weight:700;' : '' }}">{{ $wb['absent'] }}</td>
                                    <td>{{ $wb['man_hours'] ? number_format($wb['man_hours'], 1) : '–' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="mcard-mobile-list mcard-compact" aria-label="Kartu tren kehadiran">
                    @foreach($weeklyBreakdown as $wb)
                        <x-mobile.card wire:key="mcard-wb-{{ $wb['key'] }}" :tone="$wb['absent'] ? 'danger' : 'info'">
                            <x-slot:title>{{ $wb['label'] }}</x-slot:title>
                            <x-slot:subtitle>{{ $wb['working'] }} working days</x-slot:subtitle>
                            <x-slot:badge>{!! $chip($wb['attendance_rate']) !!}</x-slot:badge>
                            <x-slot:summary>
                                <div class="mcard-stat">
                                    <span class="mcard-stat-k">On Time</span>
                                    <span class="mcard-stat-v">{{ $wb['on_time_rate'] !== null ? rtrim(rtrim(number_format($wb['on_time_rate'], 1), '0'), '.').'%' : '–' }}</span>
                                </div>
                                <div class="mcard-stat">
                                    <span class="mcard-stat-k">Sakit / Cuti</span>
                                    <span class="mcard-stat-v">{{ $wb['sick'] }} / {{ $wb['leave'] }}</span>
                                </div>
                                <div class="mcard-stat">
                                    <span class="mcard-stat-k">Alpa</span>
                                    <span class="mcard-stat-v" style="{{ $wb['absent'] ? 'color:#ef4444;' : '' }}">{{ $wb['absent'] }}</span>
                                </div>
                            </x-slot:summary>
                            <div class="mcard-dl">
                                <div class="mcard-kv">
                                    <span class="mcard-k">Late</span>
                                    <span class="mcard-v">{{ $wb['late'] }}</span>
                                </div>
                                <div class="mcard-kv">
                                    <span class="mcard-k">Man Hours</span>
                                    <span class="mcard-v">{{ $wb['man_hours'] ? number_format($wb['man_hours'], 1) : '–' }}</span>
                                </div>
                            </div>
                        </x-mobile.card>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- Rekapitulasi Presensi per Atasan Langsung --}}
        @if($bySupervisor->isNotEmpty())
            <section class="kd-panel" aria-label="Staff attendance by direct supervisor">
                <h2>
                    <span>Ringkasan Kehadiran per Atasan Langsung</span>
                    <span class="kd-sub">Tracking ringkasan kehadiran & ketidakhadiran — Sakit, Cuti, Izin, Alpa, TR, ASM under Atasan Langsung</span>
                </h2>
                <div class="kd-wrap mcard-desktop-table">
                    <table class="kd-table">
                        <thead>
                            <tr>
                                <th style="text-align:left;cursor:default;">ATASAN LANGSUNG</th>
                                <th style="text-align:center;cursor:default;">ANGGOTA</th>
                                <th style="text-align:center;cursor:default;">MASUK / HADIR</th>
                                <th style="text-align:center;cursor:default;">TIDAK HADIR</th>
                                <th style="text-align:center;cursor:default;">SAKIT — S</th>
                                <th style="text-align:center;cursor:default;">CUTI — C</th>
                                <th style="text-align:center;cursor:default;">IZIN — I</th>
                                <th style="text-align:center;cursor:default;">ALPA — A</th>
                                <th style="text-align:center;cursor:default;">TRAINING — TR</th>
                                <th style="text-align:center;cursor:default;">ASSESSMENT — ASM</th>
                                <th style="text-align:center;cursor:default;">ON TIME — %</th>
                                <th style="text-align:center;cursor:default;">FILTER</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($bySupervisor as $bs)
                                <tr wire:key="spv-{{ md5($bs['supervisor']) }}" style="{{ $supervisorFilter === $bs['supervisor'] ? 'background:rgba(59,130,246,.08);' : '' }}">
                                    <td style="text-align:left;">
                                        <strong>{{ $bs['supervisor'] === 'TANPA ATASAN' ? 'TANPA ATASAN' : 'Under ' . $bs['supervisor'] }}</strong>
                                    </td>
                                    <td style="text-align:center;"><span class="kd-badge" style="font-size:.8rem;">{{ $bs['people'] ?? 0 }}</span></td>
                                    <td style="text-align:center;color:#059669;font-weight:700;">{{ $bs['present'] ?? 0 }}</td>
                                    <td style="text-align:center;font-weight:700;color:{{ ($bs['not_present'] ?? ($bs['total_not_present'] ?? 0)) > 0 ? '#ef4444' : '#64748b' }};">
                                        {{ $bs['not_present'] ?? ($bs['total_not_present'] ?? 0) }}
                                    </td>
                                    <td style="text-align:center;color:{{ ($bs['sick'] ?? 0) > 0 ? '#ef4444' : 'inherit' }};font-weight:{{ ($bs['sick'] ?? 0) > 0 ? '700' : 'normal' }};">{{ $bs['sick'] ?? 0 }}</td>
                                    <td style="text-align:center;color:{{ ($bs['leave'] ?? 0) > 0 ? '#d97706' : 'inherit' }};font-weight:{{ ($bs['leave'] ?? 0) > 0 ? '700' : 'normal' }};">{{ $bs['leave'] ?? 0 }}</td>
                                    <td style="text-align:center;color:{{ ($bs['permit'] ?? 0) > 0 ? '#2563eb' : 'inherit' }};">{{ $bs['permit'] ?? 0 }}</td>
                                    <td style="text-align:center;color:{{ ($bs['absent'] ?? 0) > 0 ? '#dc2626' : 'inherit' }};font-weight:{{ ($bs['absent'] ?? 0) > 0 ? '800' : 'normal' }};">{{ $bs['absent'] ?? 0 }}</td>
                                    <td style="text-align:center;color:{{ ($bs['training'] ?? 0) > 0 ? '#2563eb' : 'inherit' }};font-weight:{{ ($bs['training'] ?? 0) > 0 ? '700' : 'normal' }};">{{ $bs['training'] ?? 0 }}</td>
                                    <td style="text-align:center;color:{{ ($bs['assessment'] ?? 0) > 0 ? '#7c3aed' : 'inherit' }};font-weight:{{ ($bs['assessment'] ?? 0) > 0 ? '700' : 'normal' }};">{{ $bs['assessment'] ?? 0 }}</td>
                                    <td style="text-align:center;">{!! $chip($bs['on_time'] ?? null) !!}</td>
                                    <td style="text-align:center;">
                                        @if($supervisorFilter === $bs['supervisor'])
                                            <button type="button" wire:click="$set('supervisorFilter', '')" class="kd-act-btn" style="padding:.2rem .5rem;font-size:.72rem;background:#ef4444;color:#fff;border-color:#ef4444;">
                                                ✕ Reset
                                            </button>
                                        @else
                                            <button type="button" wire:click="$set('supervisorFilter', '{{ $bs['supervisor'] === 'TANPA ATASAN' ? '' : $bs['supervisor'] }}')" class="kd-act-btn" style="padding:.2rem .5rem;font-size:.72rem;">
                                                Filter
                                            </button>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr style="font-weight:800;background:var(--cbm-input-bg);border-top:2px solid var(--cbm-card-border);">
                                <td style="text-align:left;">TOTAL</td>
                                <td style="text-align:center;">{{ $bySupervisor->sum('people') }}</td>
                                <td style="text-align:center;color:#059669;">{{ $bySupervisor->sum('present') }}</td>
                                <td style="text-align:center;color:{{ $bySupervisor->sum('not_present') > 0 ? '#ef4444' : 'inherit' }};">{{ $bySupervisor->sum('not_present') }}</td>
                                <td style="text-align:center;">{{ $bySupervisor->sum('sick') }}</td>
                                <td style="text-align:center;">{{ $bySupervisor->sum('leave') }}</td>
                                <td style="text-align:center;">{{ $bySupervisor->sum('permit') }}</td>
                                <td style="text-align:center;">{{ $bySupervisor->sum('absent') }}</td>
                                <td style="text-align:center;">{{ $bySupervisor->sum('training') }}</td>
                                <td style="text-align:center;">{{ $bySupervisor->sum('assessment') }}</td>
                                <td style="text-align:center;">{!! $chip($bySupervisor->whereNotNull('on_time')->avg('on_time')) !!}</td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                <div class="mcard-mobile-list mcard-compact" aria-label="Kartu ringkasan per atasan langsung">
                    @foreach($bySupervisor as $bs)
                        <x-mobile.card wire:key="mcard-spv-{{ md5($bs['supervisor']) }}" :tone="($bs['absent'] ?? 0) > 0 ? 'danger' : 'info'">
                            <x-slot:eyebrow>
                                <span class="mcard-chip">{{ $bs['people'] ?? 0 }} Anggota</span>
                            </x-slot:eyebrow>
                            <x-slot:title>{{ $bs['supervisor'] === 'TANPA ATASAN' ? 'TANPA ATASAN' : 'Under ' . $bs['supervisor'] }}</x-slot:title>
                            <x-slot:badge>{!! $chip($bs['on_time'] ?? null) !!}</x-slot:badge>
                            <x-slot:summary>
                                <div class="mcard-stat">
                                    <span class="mcard-stat-k">Hadir</span>
                                    <span class="mcard-stat-v" style="color:#059669;">{{ $bs['present'] ?? 0 }}</span>
                                </div>
                                <div class="mcard-stat">
                                    <span class="mcard-stat-k">Tdk Hadir</span>
                                    <span class="mcard-stat-v" style="{{ ($bs['not_present'] ?? ($bs['total_not_present'] ?? 0)) > 0 ? 'color:#ef4444;' : '' }}">{{ $bs['not_present'] ?? ($bs['total_not_present'] ?? 0) }}</span>
                                </div>
                                <div class="mcard-stat">
                                    <span class="mcard-stat-k">TR / ASM</span>
                                    <span class="mcard-stat-v">{{ $bs['training'] ?? 0 }} / {{ $bs['assessment'] ?? 0 }}</span>
                                </div>
                            </x-slot:summary>
                            <div class="mcard-dl">
                                <div class="mcard-kv"><span class="mcard-k">Sakit — S</span><span class="mcard-v">{{ $bs['sick'] ?? 0 }}</span></div>
                                <div class="mcard-kv"><span class="mcard-k">Cuti — C</span><span class="mcard-v">{{ $bs['leave'] ?? 0 }}</span></div>
                                <div class="mcard-kv"><span class="mcard-k">Izin — I</span><span class="mcard-v">{{ $bs['permit'] ?? 0 }}</span></div>
                                <div class="mcard-kv"><span class="mcard-k">Alpa — A</span><span class="mcard-v" style="{{ ($bs['absent'] ?? 0) > 0 ? 'color:#ef4444;' : '' }}">{{ $bs['absent'] ?? 0 }}</span></div>
                            </div>
                            <x-slot:actions>
                                @if($supervisorFilter === $bs['supervisor'])
                                    <button type="button" wire:click="$set('supervisorFilter', '')" class="kd-act-btn" style="background:#ef4444;color:#fff;border-color:#ef4444;">✕ Reset Filter</button>
                                @else
                                    <button type="button" wire:click="$set('supervisorFilter', '{{ $bs['supervisor'] === 'TANPA ATASAN' ? '' : $bs['supervisor'] }}')" class="kd-act-btn">Filter Tim Ini</button>
                                @endif
                            </x-slot:actions>
                        </x-mobile.card>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- Rekapitulasi Presensi per Station (STA) --}}
        @if($byStation->isNotEmpty())
            <section class="kd-panel" aria-label="Staff attendance by station">
                <h2>
                    <span>Ringkasan Kehadiran per Station — STA</span>
                    <span class="kd-sub">Tracking kehadiran & ketidakhadiran tim per station — CGK, DPS, SUB, UPG, KNO, dll.</span>
                </h2>
                <div class="kd-wrap mcard-desktop-table">
                    <table class="kd-table">
                        <thead>
                            <tr>
                                <th style="text-align:left;cursor:default;">STATION — STA</th>
                                <th style="text-align:center;cursor:default;">TOTAL PERSONEL</th>
                                <th style="text-align:center;cursor:default;">MASUK / HADIR</th>
                                <th style="text-align:center;cursor:default;">TIDAK HADIR</th>
                                <th style="text-align:center;cursor:default;">SAKIT — S</th>
                                <th style="text-align:center;cursor:default;">CUTI — C</th>
                                <th style="text-align:center;cursor:default;">IZIN — I</th>
                                <th style="text-align:center;cursor:default;">ALPA — A</th>
                                <th style="text-align:center;cursor:default;">TRAINING — TR</th>
                                <th style="text-align:center;cursor:default;">ASSESSMENT — ASM</th>
                                <th style="text-align:center;cursor:default;">ON TIME — %</th>
                                <th style="text-align:center;cursor:default;">FILTER</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($byStation as $b)
                                <tr wire:key="bs-{{ $b['station'] }}" style="{{ $station === $b['station'] ? 'background:rgba(59,130,246,.08);' : '' }}">
                                    <td style="text-align:left;">
                                        <strong style="color:var(--cbm-accent);font-size:.9rem;">{{ $b['station'] }}</strong>
                                    </td>
                                    <td style="text-align:center;"><span class="kd-badge" style="font-size:.8rem;">{{ $b['people'] ?? 0 }}</span></td>
                                    <td style="text-align:center;color:#059669;font-weight:700;">{{ $b['present'] ?? 0 }}</td>
                                    <td style="text-align:center;font-weight:700;color:{{ ($b['not_present'] ?? ($b['total_not_present'] ?? 0)) > 0 ? '#ef4444' : '#64748b' }};">
                                        {{ $b['not_present'] ?? ($b['total_not_present'] ?? 0) }}
                                    </td>
                                    <td style="text-align:center;color:{{ ($b['sick'] ?? 0) > 0 ? '#ef4444' : 'inherit' }};font-weight:{{ ($b['sick'] ?? 0) > 0 ? '700' : 'normal' }};">{{ $b['sick'] ?? 0 }}</td>
                                    <td style="text-align:center;color:{{ ($b['leave'] ?? 0) > 0 ? '#d97706' : 'inherit' }};font-weight:{{ ($b['leave'] ?? 0) > 0 ? '700' : 'normal' }};">{{ $b['leave'] ?? 0 }}</td>
                                    <td style="text-align:center;color:{{ ($b['permit'] ?? 0) > 0 ? '#2563eb' : 'inherit' }};">{{ $b['permit'] ?? 0 }}</td>
                                    <td style="text-align:center;color:{{ ($b['absent'] ?? 0) > 0 ? '#dc2626' : 'inherit' }};font-weight:{{ ($b['absent'] ?? 0) > 0 ? '800' : 'normal' }};">{{ $b['absent'] ?? 0 }}</td>
                                    <td style="text-align:center;color:{{ ($b['training'] ?? 0) > 0 ? '#2563eb' : 'inherit' }};font-weight:{{ ($b['training'] ?? 0) > 0 ? '700' : 'normal' }};">{{ $b['training'] ?? 0 }}</td>
                                    <td style="text-align:center;color:{{ ($b['assessment'] ?? 0) > 0 ? '#7c3aed' : 'inherit' }};font-weight:{{ ($b['assessment'] ?? 0) > 0 ? '700' : 'normal' }};">{{ $b['assessment'] ?? 0 }}</td>
                                    <td style="text-align:center;">{!! $chip($b['on_time'] ?? null) !!}</td>
                                    <td style="text-align:center;">
                                        @if($station === $b['station'])
                                            <button type="button" wire:click="$set('station', '')" class="kd-act-btn" style="padding:.2rem .5rem;font-size:.72rem;background:#ef4444;color:#fff;border-color:#ef4444;">
                                                ✕ Reset
                                            </button>
                                        @else
                                            <button type="button" wire:click="$set('station', '{{ $b['station'] }}')" class="kd-act-btn" style="padding:.2rem .5rem;font-size:.72rem;">
                                                Filter
                                            </button>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr style="font-weight:800;background:var(--cbm-input-bg);border-top:2px solid var(--cbm-card-border);">
                                <td style="text-align:left;">TOTAL</td>
                                <td style="text-align:center;">{{ $byStation->sum('people') }}</td>
                                <td style="text-align:center;color:#059669;">{{ $byStation->sum('present') }}</td>
                                <td style="text-align:center;color:{{ $byStation->sum('not_present') > 0 ? '#ef4444' : 'inherit' }};">{{ $byStation->sum('not_present') }}</td>
                                <td style="text-align:center;">{{ $byStation->sum('sick') }}</td>
                                <td style="text-align:center;">{{ $byStation->sum('leave') }}</td>
                                <td style="text-align:center;">{{ $byStation->sum('permit') }}</td>
                                <td style="text-align:center;">{{ $byStation->sum('absent') }}</td>
                                <td style="text-align:center;">{{ $byStation->sum('training') }}</td>
                                <td style="text-align:center;">{{ $byStation->sum('assessment') }}</td>
                                <td style="text-align:center;">{!! $chip($byStation->whereNotNull('on_time')->avg('on_time')) !!}</td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                <div class="mcard-mobile-list mcard-compact" aria-label="Kartu ringkasan per station">
                    @foreach($byStation as $b)
                        <x-mobile.card wire:key="mcard-bs-{{ $b['station'] }}" :tone="($b['absent'] ?? 0) > 0 ? 'danger' : 'info'">
                            <x-slot:eyebrow>
                                <span class="mcard-chip">{{ $b['people'] ?? 0 }} Personel</span>
                            </x-slot:eyebrow>
                            <x-slot:title>Station {{ $b['station'] }}</x-slot:title>
                            <x-slot:badge>{!! $chip($b['on_time'] ?? null) !!}</x-slot:badge>
                            <x-slot:summary>
                                <div class="mcard-stat">
                                    <span class="mcard-stat-k">Hadir</span>
                                    <span class="mcard-stat-v" style="color:#059669;">{{ $b['present'] ?? 0 }}</span>
                                </div>
                                <div class="mcard-stat">
                                    <span class="mcard-stat-k">Tdk Hadir</span>
                                    <span class="mcard-stat-v" style="{{ ($b['not_present'] ?? ($b['total_not_present'] ?? 0)) > 0 ? 'color:#ef4444;' : '' }}">{{ $b['not_present'] ?? ($b['total_not_present'] ?? 0) }}</span>
                                </div>
                                <div class="mcard-stat">
                                    <span class="mcard-stat-k">TR / ASM</span>
                                    <span class="mcard-stat-v">{{ $b['training'] ?? 0 }} / {{ $b['assessment'] ?? 0 }}</span>
                                </div>
                            </x-slot:summary>
                            <div class="mcard-dl">
                                <div class="mcard-kv"><span class="mcard-k">Sakit — S</span><span class="mcard-v">{{ $b['sick'] ?? 0 }}</span></div>
                                <div class="mcard-kv"><span class="mcard-k">Cuti — C</span><span class="mcard-v">{{ $b['leave'] ?? 0 }}</span></div>
                                <div class="mcard-kv"><span class="mcard-k">Izin — I</span><span class="mcard-v">{{ $b['permit'] ?? 0 }}</span></div>
                                <div class="mcard-kv"><span class="mcard-k">Alpa — A</span><span class="mcard-v" style="{{ ($b['absent'] ?? 0) > 0 ? 'color:#ef4444;' : '' }}">{{ $b['absent'] ?? 0 }}</span></div>
                            </div>
                            <x-slot:actions>
                                @if($station === $b['station'])
                                    <button type="button" wire:click="$set('station', '')" class="kd-act-btn" style="background:#ef4444;color:#fff;border-color:#ef4444;">✕ Reset Filter</button>
                                @else
                                    <button type="button" wire:click="$set('station', '{{ $b['station'] }}')" class="kd-act-btn">Filter STA {{ $b['station'] }}</button>
                                @endif
                            </x-slot:actions>
                        </x-mobile.card>
                    @endforeach
                </div>
            </section>
        @endif

        <div class="kd-tabs" role="tablist" aria-label="Discipline flag filters">
            <button type="button" wire:click="$set('flag','')" class="kd-tab {{ $flag === '' ? 'on' : '' }}">All ({{ $summary['people'] }})</button>
            @foreach($flags as $key => $label)
                <button type="button" wire:click="$set('flag','{{ $key }}')" class="kd-tab {{ $flag === $key ? 'on' : '' }}">{{ $label }} ({{ $summary['flags'][$key] }})</button>
            @endforeach
        </div>

        <section class="kd-panel" aria-label="Employee attendance list">
            <h2><span>{{ $rows->count() }} Employees</span><span class="kd-sub">click a row to inspect profile</span></h2>
            @if($rows->isEmpty())
                <div class="kd-empty">No roster or attendance records match the current period or filters.<br><span class="kd-sub">Import a roster schedule and attendance spreadsheet first.</span></div>
            @else
                <div class="kd-wrap mcard-desktop-table">
                    <table class="kd-table">
                        <thead>
                            <tr>
                                <th wire:click="sortBy('nik')">ID {!! $arrow('nik') !!}</th>
                                <th wire:click="sortBy('name')">NAME {!! $arrow('name') !!}</th>
                                <th wire:click="sortBy('supervisor')">ATASAN LANGSUNG {!! $arrow('supervisor') !!}</th>
                                <th wire:click="sortBy('division')">DIVISION {!! $arrow('division') !!}</th>
                                <th wire:click="sortBy('station')">STATION {!! $arrow('station') !!}</th>
                                <th wire:click="sortBy('position')">POSITION {!! $arrow('position') !!}</th>
                                <th style="cursor:default;">TEAM</th>
                                <th wire:click="sortBy('working')">WORK DAYS {!! $arrow('working') !!}</th>
                                <th wire:click="sortBy('on_time')">ON TIME {!! $arrow('on_time') !!}</th>
                                <th wire:click="sortBy('late')">LATE {!! $arrow('late') !!}</th>
                                <th wire:click="sortBy('sick')">SICK {!! $arrow('sick') !!}</th>
                                <th wire:click="sortBy('leave')">LEAVE {!! $arrow('leave') !!}</th>
                                <th wire:click="sortBy('absent')">ABSENT {!! $arrow('absent') !!}</th>
                                <th wire:click="sortBy('man_hours')" title="Man hours recorded in Daily Report Job Crew">MAN HOURS {!! $arrow('man_hours') !!}</th>
                                <th style="text-align:left;cursor:default;">FLAGS / NOTES</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($pagedRows as $r)
                                <tr wire:key="at-{{ $r['nik'] }}" wire:click="pick('{{ $r['nik'] }}')" class="kd-click" style="{{ $selected === $r['nik'] ? 'background:rgba(59,130,246,.08);' : '' }}">
                                    <td><code>{{ $r['nik'] }}</code></td>
                                    <td><strong>{{ $r['name'] }}</strong></td>
                                    <td><span style="font-weight:600;font-size:.8rem;color:var(--cbm-text);">{{ $r['supervisor'] ?? '–' }}</span></td>
                                    <td>{{ $r['division'] }}</td>
                                    <td><strong style="color:var(--cbm-accent);">{{ $r['station'] }}</strong></td>
                                    <td class="kd-sub">{{ $r['position'] }}</td>
                                    <td class="kd-sub">{{ $r['team'] }}</td>
                                    <td>{{ $r['working'] }}</td>
                                    <td>{!! $chip($r['on_time']) !!}</td>
                                    <td>{{ $r['late'] }}@if($r['late_minutes']) <span class="kd-sub">({{ $r['late_minutes'] }}m)</span>@endif</td>
                                    <td>{{ $r['sick'] }}</td>
                                    <td>{{ $r['leave'] }}</td>
                                    <td style="{{ $r['absent'] ? 'color:#ef4444;font-weight:700;' : '' }}">{{ $r['absent'] }}</td>
                                    <td>{{ $r['man_hours'] ? number_format($r['man_hours'], 1) : '–' }}</td>
                                    <td style="text-align:left;white-space:normal;min-width:11rem;">
                                        @foreach($r['flags'] as $f)
                                            <span class="kd-flag" style="color:{{ $tones[$flagTone[$f]] }};background:{{ $bgs[$flagTone[$f]] }};">{{ $flags[$f] }}</span>
                                        @endforeach
                                        @if($r['assumed'])<span class="kd-sub">from roster</span>@endif
                                        @if($r['unrecorded'])<span class="kd-sub">{{ $r['unrecorded'] }} unrecorded day(s)</span>@endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Mobile Expandable Card Grid: Employee Attendance List --}}
                <div class="mcard-mobile-list" aria-label="Kartu presensi karyawan">
                    @foreach($pagedRows as $r)
                        @php
                            $rowTone = $r['absent'] > 0
                                ? 'danger'
                                : (in_array('sering_terlambat', $r['flags'], true) || in_array('banyak_sakit', $r['flags'], true) || in_array('banyak_cuti', $r['flags'], true)
                                    ? 'warn'
                                    : 'ok');
                        @endphp
                        <x-mobile.card wire:key="mcard-at-{{ $r['nik'] }}" :tone="$rowTone">
                            <x-slot:eyebrow>
                                <code>{{ $r['nik'] }}</code>
                                <span class="mcard-chip">{{ $r['station'] }}</span>
                                <span>{{ $r['division'] }}</span>
                            </x-slot:eyebrow>
                            <x-slot:title>{{ $r['name'] }}</x-slot:title>
                            <x-slot:subtitle>{{ $r['position'] }} · {{ $r['team'] }}</x-slot:subtitle>
                            <x-slot:badge>{!! $chip($r['on_time']) !!}</x-slot:badge>
                            <x-slot:summary>
                                <div class="mcard-stat">
                                    <span class="mcard-stat-k">Work Days</span>
                                    <span class="mcard-stat-v">{{ $r['working'] }}d</span>
                                </div>
                                <div class="mcard-stat">
                                    <span class="mcard-stat-k">Sakit / Cuti</span>
                                    <span class="mcard-stat-v">{{ $r['sick'] }} / {{ $r['leave'] }}</span>
                                </div>
                                <div class="mcard-stat">
                                    <span class="mcard-stat-k">Alpa</span>
                                    <span class="mcard-stat-v" style="{{ $r['absent'] ? 'color:#ef4444;' : '' }}">{{ $r['absent'] }}</span>
                                </div>
                            </x-slot:summary>
                            <div class="mcard-dl">
                                <div class="mcard-kv">
                                    <span class="mcard-k">Atasan Langsung</span>
                                    <span class="mcard-v">{{ $r['supervisor'] ?? '–' }}</span>
                                </div>
                                <div class="mcard-kv">
                                    <span class="mcard-k">Late</span>
                                    <span class="mcard-v">{{ $r['late'] }}@if($r['late_minutes']) ({{ $r['late_minutes'] }}m)@endif</span>
                                </div>
                                <div class="mcard-kv">
                                    <span class="mcard-k">Man Hours</span>
                                    <span class="mcard-v">{{ $r['man_hours'] ? number_format($r['man_hours'], 1) : '–' }}</span>
                                </div>
                                <div class="mcard-kv mcard-dl-full">
                                    <span class="mcard-k">Flags &amp; Catatan</span>
                                    <span class="mcard-v">
                                        @forelse($r['flags'] as $f)
                                            <span class="kd-flag" style="color:{{ $tones[$flagTone[$f]] }};background:{{ $bgs[$flagTone[$f]] }};">{{ $flags[$f] }}</span>
                                        @empty
                                            <span class="kd-sub">-</span>
                                        @endforelse
                                        @if($r['assumed'])<span class="kd-sub"> · from roster</span>@endif
                                        @if($r['unrecorded'])<span class="kd-sub"> · {{ $r['unrecorded'] }} unrecorded day(s)</span>@endif
                                    </span>
                                </div>
                            </div>
                            <x-slot:actions>
                                <button type="button" wire:click="pick('{{ $r['nik'] }}')" class="kd-act-btn kd-act-btn-primary">Lihat Detail Harian</button>
                            </x-slot:actions>
                        </x-mobile.card>
                    @endforeach
                </div>

                <div style="padding:.65rem 1rem;border-top:1px solid var(--cbm-border-subtle);font-size:.78rem;color:var(--cbm-text-muted);display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:.75rem;">
                    <span>Menampilkan {{ $pagedRows->firstItem() ?? 0 }}–{{ $pagedRows->lastItem() ?? 0 }} dari {{ number_format($pagedRows->total()) }} data</span>
                    @if($pagedRows->hasPages())
                        <div class="mod-pagination" style="padding:0;border:0;">{{ $pagedRows->links() }}</div>
                    @endif
                </div>
            @endif
        </section>

    {{-- TAB: RINGKASAN SUMMARY (ATASAN & STATION) --}}
    @elseif($tab === 'summary')
        <div class="kd-cards">
            <div class="kd-card" style="--tone: {{ $tones['blue'] }}">
                <div class="t">Total Personel</div>
                <div class="v">{{ $rows->count() }}</div>
                <div class="s">{{ $bySupervisor->count() }} atasan · {{ $byStation->count() }} station</div>
            </div>
            <div class="kd-card" style="--tone: {{ $tones['green'] }}">
                <div class="t">Total Hadir / Masuk</div>
                <div class="v">{{ $bySupervisor->sum('present') }}</div>
                <div class="s">kehadiran on-site & working shift</div>
            </div>
            <div class="kd-card" style="--tone: {{ $tones['red'] }}">
                <div class="t">Total Tidak Hadir</div>
                <div class="v">{{ $bySupervisor->sum('not_present') }}</div>
                <div class="s">Sakit, Cuti, Izin, & Alpa</div>
            </div>
            <div class="kd-card" style="--tone: {{ $tones['yellow'] }}">
                <div class="t">Sakit &amp; Cuti</div>
                <div class="v">{{ $bySupervisor->sum('sick') }} / {{ $bySupervisor->sum('leave') }}</div>
                <div class="s">Sakit: {{ $bySupervisor->sum('sick') }}d · Cuti: {{ $bySupervisor->sum('leave') }}d</div>
            </div>
            <div class="kd-card" style="--tone: #8b5cf6">
                <div class="t">Training &amp; Assessment</div>
                <div class="v">{{ $bySupervisor->sum('training') }} / {{ $bySupervisor->sum('assessment') }}</div>
                <div class="s">TR: {{ $bySupervisor->sum('training') }} · ASM: {{ $bySupervisor->sum('assessment') }}</div>
            </div>
            <div class="kd-card" style="--tone: {{ $tones['green'] }}">
                <div class="t">Average On-Time</div>
                <div class="v">{{ round((float) ($bySupervisor->whereNotNull('on_time')->avg('on_time') ?? 0), 1) }}%</div>
                <div class="s">Across all reporting personnel</div>
            </div>
        </div>

        {{-- TABEL 1: RINGKASAN PER ATASAN LANGSUNG --}}
        <section class="kd-panel" aria-label="Ringkasan Kehadiran per Atasan Langsung">
            <h2>
                <span>Ringkasan Summary per Atasan Langsung</span>
                <span class="kd-sub">Rekapitulasi total personel, hadir, tidak hadir — Sakit, Cuti, Izin, Alpa, serta Training &amp; Assessment</span>
            </h2>
            <div class="kd-wrap mcard-desktop-table">
                <table class="kd-table">
                    <thead>
                        <tr>
                            <th style="text-align:left;cursor:default;">ATASAN LANGSUNG</th>
                            <th style="text-align:center;cursor:default;">ANGGOTA</th>
                            <th style="text-align:center;cursor:default;">MASUK / HADIR</th>
                            <th style="text-align:center;cursor:default;">TIDAK HADIR</th>
                            <th style="text-align:center;cursor:default;">SAKIT — S</th>
                            <th style="text-align:center;cursor:default;">CUTI — C</th>
                            <th style="text-align:center;cursor:default;">IZIN — I</th>
                            <th style="text-align:center;cursor:default;">ALPA — A</th>
                            <th style="text-align:center;cursor:default;">TRAINING — TR</th>
                            <th style="text-align:center;cursor:default;">ASSESSMENT — ASM</th>
                            <th style="text-align:center;cursor:default;">ON TIME — %</th>
                            <th style="text-align:center;cursor:default;">AKSI</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($bySupervisor as $bs)
                            <tr wire:key="sum-spv-{{ md5($bs['supervisor']) }}" style="{{ $supervisorFilter === $bs['supervisor'] ? 'background:rgba(59,130,246,.08);' : '' }}">
                                <td style="text-align:left;">
                                    <strong style="font-size:.88rem;">{{ $bs['supervisor'] === 'TANPA ATASAN' ? 'TANPA ATASAN' : 'Under ' . $bs['supervisor'] }}</strong>
                                </td>
                                <td style="text-align:center;"><span class="kd-badge" style="font-size:.82rem;">{{ $bs['people'] ?? 0 }}</span></td>
                                <td style="text-align:center;color:#059669;font-weight:700;">{{ $bs['present'] ?? 0 }}</td>
                                <td style="text-align:center;font-weight:700;color:{{ ($bs['not_present'] ?? ($bs['total_not_present'] ?? 0)) > 0 ? '#ef4444' : '#64748b' }};">
                                    {{ $bs['not_present'] ?? ($bs['total_not_present'] ?? 0) }}
                                </td>
                                <td style="text-align:center;color:{{ ($bs['sick'] ?? 0) > 0 ? '#ef4444' : 'inherit' }};font-weight:{{ ($bs['sick'] ?? 0) > 0 ? '700' : 'normal' }};">{{ $bs['sick'] ?? 0 }}</td>
                                <td style="text-align:center;color:{{ ($bs['leave'] ?? 0) > 0 ? '#d97706' : 'inherit' }};font-weight:{{ ($bs['leave'] ?? 0) > 0 ? '700' : 'normal' }};">{{ $bs['leave'] ?? 0 }}</td>
                                <td style="text-align:center;color:{{ ($bs['permit'] ?? 0) > 0 ? '#2563eb' : 'inherit' }};">{{ $bs['permit'] ?? 0 }}</td>
                                <td style="text-align:center;color:{{ ($bs['absent'] ?? 0) > 0 ? '#dc2626' : 'inherit' }};font-weight:{{ ($bs['absent'] ?? 0) > 0 ? '800' : 'normal' }};">{{ $bs['absent'] ?? 0 }}</td>
                                <td style="text-align:center;color:{{ ($bs['training'] ?? 0) > 0 ? '#2563eb' : 'inherit' }};font-weight:{{ ($bs['training'] ?? 0) > 0 ? '700' : 'normal' }};">{{ $bs['training'] ?? 0 }}</td>
                                <td style="text-align:center;color:{{ ($bs['assessment'] ?? 0) > 0 ? '#7c3aed' : 'inherit' }};font-weight:{{ ($bs['assessment'] ?? 0) > 0 ? '700' : 'normal' }};">{{ $bs['assessment'] ?? 0 }}</td>
                                <td style="text-align:center;">{!! $chip($bs['on_time'] ?? null) !!}</td>
                                <td style="text-align:center;">
                                    @if($supervisorFilter === $bs['supervisor'])
                                        <button type="button" wire:click="$set('supervisorFilter', '')" class="kd-act-btn" style="padding:.2rem .5rem;font-size:.72rem;background:#ef4444;color:#fff;border-color:#ef4444;">
                                            ✕ Reset
                                        </button>
                                    @else
                                        <button type="button" wire:click="$set('supervisorFilter', '{{ $bs['supervisor'] === 'TANPA ATASAN' ? '' : $bs['supervisor'] }}')" class="kd-act-btn" style="padding:.2rem .5rem;font-size:.72rem;">
                                            Filter
                                        </button>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="12" style="text-align:center;padding:1.5rem;color:var(--cbm-text-muted);">Tidak ada data atasan langsung untuk periode ini.</td></tr>
                        @endforelse
                    </tbody>
                    <tfoot>
                        <tr style="font-weight:800;background:var(--cbm-input-bg);border-top:2px solid var(--cbm-card-border);">
                            <td style="text-align:left;">TOTAL</td>
                            <td style="text-align:center;">{{ $bySupervisor->sum('people') }}</td>
                            <td style="text-align:center;color:#059669;">{{ $bySupervisor->sum('present') }}</td>
                            <td style="text-align:center;color:{{ $bySupervisor->sum('not_present') > 0 ? '#ef4444' : 'inherit' }};">{{ $bySupervisor->sum('not_present') }}</td>
                            <td style="text-align:center;">{{ $bySupervisor->sum('sick') }}</td>
                            <td style="text-align:center;">{{ $bySupervisor->sum('leave') }}</td>
                            <td style="text-align:center;">{{ $bySupervisor->sum('permit') }}</td>
                            <td style="text-align:center;">{{ $bySupervisor->sum('absent') }}</td>
                            <td style="text-align:center;">{{ $bySupervisor->sum('training') }}</td>
                            <td style="text-align:center;">{{ $bySupervisor->sum('assessment') }}</td>
                            <td style="text-align:center;">{!! $chip($bySupervisor->whereNotNull('on_time')->avg('on_time')) !!}</td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            <div class="mcard-mobile-list mcard-compact" aria-label="Kartu summary atasan">
                @forelse($bySupervisor as $bs)
                    <x-mobile.card wire:key="mcard-sumspv-{{ md5($bs['supervisor']) }}" :tone="($bs['absent'] ?? 0) > 0 ? 'danger' : 'info'">
                        <x-slot:eyebrow><span class="mcard-chip">{{ $bs['people'] ?? 0 }} Anggota</span></x-slot:eyebrow>
                        <x-slot:title>{{ $bs['supervisor'] === 'TANPA ATASAN' ? 'TANPA ATASAN' : 'Under ' . $bs['supervisor'] }}</x-slot:title>
                        <x-slot:badge>{!! $chip($bs['on_time'] ?? null) !!}</x-slot:badge>
                        <x-slot:summary>
                            <div class="mcard-stat"><span class="mcard-stat-k">Hadir</span><span class="mcard-stat-v" style="color:#059669;">{{ $bs['present'] ?? 0 }}</span></div>
                            <div class="mcard-stat"><span class="mcard-stat-k">Tdk Hadir</span><span class="mcard-stat-v">{{ $bs['not_present'] ?? ($bs['total_not_present'] ?? 0) }}</span></div>
                            <div class="mcard-stat"><span class="mcard-stat-k">TR / ASM</span><span class="mcard-stat-v">{{ $bs['training'] ?? 0 }} / {{ $bs['assessment'] ?? 0 }}</span></div>
                        </x-slot:summary>
                        <div class="mcard-dl">
                            <div class="mcard-kv"><span class="mcard-k">Sakit — S</span><span class="mcard-v">{{ $bs['sick'] ?? 0 }}</span></div>
                            <div class="mcard-kv"><span class="mcard-k">Cuti — C</span><span class="mcard-v">{{ $bs['leave'] ?? 0 }}</span></div>
                            <div class="mcard-kv"><span class="mcard-k">Izin — I</span><span class="mcard-v">{{ $bs['permit'] ?? 0 }}</span></div>
                            <div class="mcard-kv"><span class="mcard-k">Alpa — A</span><span class="mcard-v">{{ $bs['absent'] ?? 0 }}</span></div>
                        </div>
                        <x-slot:actions>
                            @if($supervisorFilter === $bs['supervisor'])
                                <button type="button" wire:click="$set('supervisorFilter', '')" class="kd-act-btn" style="background:#ef4444;color:#fff;border-color:#ef4444;">✕ Reset Filter</button>
                            @else
                                <button type="button" wire:click="$set('supervisorFilter', '{{ $bs['supervisor'] === 'TANPA ATASAN' ? '' : $bs['supervisor'] }}')" class="kd-act-btn">Filter</button>
                            @endif
                        </x-slot:actions>
                    </x-mobile.card>
                @empty
                    <div class="mcard-empty">Tidak ada data atasan langsung untuk periode ini.</div>
                @endforelse
            </div>
        </section>

        {{-- TABEL 2: RINGKASAN PER STATION (STA) --}}
        <section class="kd-panel" aria-label="Ringkasan Kehadiran per Station">
            <h2>
                <span>Ringkasan Summary per Station — STA</span>
                <span class="kd-sub">Rekapitulasi total personel, hadir, tidak hadir — Sakit, Cuti, Izin, Alpa, serta Training &amp; Assessment per station</span>
            </h2>
            <div class="kd-wrap mcard-desktop-table">
                <table class="kd-table">
                    <thead>
                        <tr>
                            <th style="text-align:left;cursor:default;">STATION — STA</th>
                            <th style="text-align:center;cursor:default;">TOTAL PERSONEL</th>
                            <th style="text-align:center;cursor:default;">MASUK / HADIR</th>
                            <th style="text-align:center;cursor:default;">TIDAK HADIR</th>
                            <th style="text-align:center;cursor:default;">SAKIT — S</th>
                            <th style="text-align:center;cursor:default;">CUTI — C</th>
                            <th style="text-align:center;cursor:default;">IZIN — I</th>
                            <th style="text-align:center;cursor:default;">ALPA — A</th>
                            <th style="text-align:center;cursor:default;">TRAINING — TR</th>
                            <th style="text-align:center;cursor:default;">ASSESSMENT — ASM</th>
                            <th style="text-align:center;cursor:default;">ON TIME — %</th>
                            <th style="text-align:center;cursor:default;">AKSI</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($byStation as $b)
                            <tr wire:key="sum-bs-{{ $b['station'] }}" style="{{ $station === $b['station'] ? 'background:rgba(59,130,246,.08);' : '' }}">
                                <td style="text-align:left;">
                                    <strong style="color:var(--cbm-accent);font-size:.95rem;">{{ $b['station'] }}</strong>
                                </td>
                                <td style="text-align:center;"><span class="kd-badge" style="font-size:.82rem;">{{ $b['people'] ?? 0 }}</span></td>
                                <td style="text-align:center;color:#059669;font-weight:700;">{{ $b['present'] ?? 0 }}</td>
                                <td style="text-align:center;font-weight:700;color:{{ ($b['not_present'] ?? ($b['total_not_present'] ?? 0)) > 0 ? '#ef4444' : '#64748b' }};">
                                    {{ $b['not_present'] ?? ($b['total_not_present'] ?? 0) }}
                                </td>
                                <td style="text-align:center;color:{{ ($b['sick'] ?? 0) > 0 ? '#ef4444' : 'inherit' }};font-weight:{{ ($b['sick'] ?? 0) > 0 ? '700' : 'normal' }};">{{ $b['sick'] ?? 0 }}</td>
                                <td style="text-align:center;color:{{ ($b['leave'] ?? 0) > 0 ? '#d97706' : 'inherit' }};font-weight:{{ ($b['leave'] ?? 0) > 0 ? '700' : 'normal' }};">{{ $b['leave'] ?? 0 }}</td>
                                <td style="text-align:center;color:{{ ($b['permit'] ?? 0) > 0 ? '#2563eb' : 'inherit' }};">{{ $b['permit'] ?? 0 }}</td>
                                <td style="text-align:center;color:{{ ($b['absent'] ?? 0) > 0 ? '#dc2626' : 'inherit' }};font-weight:{{ ($b['absent'] ?? 0) > 0 ? '800' : 'normal' }};">{{ $b['absent'] ?? 0 }}</td>
                                <td style="text-align:center;color:{{ ($b['training'] ?? 0) > 0 ? '#2563eb' : 'inherit' }};font-weight:{{ ($b['training'] ?? 0) > 0 ? '700' : 'normal' }};">{{ $b['training'] ?? 0 }}</td>
                                <td style="text-align:center;color:{{ ($b['assessment'] ?? 0) > 0 ? '#7c3aed' : 'inherit' }};font-weight:{{ ($b['assessment'] ?? 0) > 0 ? '700' : 'normal' }};">{{ $b['assessment'] ?? 0 }}</td>
                                <td style="text-align:center;">{!! $chip($b['on_time'] ?? null) !!}</td>
                                <td style="text-align:center;">
                                    @if($station === $b['station'])
                                        <button type="button" wire:click="$set('station', '')" class="kd-act-btn" style="padding:.2rem .5rem;font-size:.72rem;background:var(--cbm-status-danger-bg);color:var(--cbm-status-danger-text);border-color:var(--cbm-status-danger);">
                                            ✕ Reset
                                        </button>
                                    @else
                                        <button type="button" wire:click="$set('station', '{{ $b['station'] }}')" class="kd-act-btn" style="padding:.2rem .5rem;font-size:.72rem;">
                                            Filter
                                        </button>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="12" style="text-align:center;padding:1.5rem;color:var(--cbm-text-muted);">Tidak ada data station untuk periode ini.</td></tr>
                        @endforelse
                    </tbody>
                    <tfoot>
                        <tr style="font-weight:800;background:var(--cbm-input-bg);border-top:2px solid var(--cbm-card-border);">
                            <td style="text-align:left;">TOTAL</td>
                            <td style="text-align:center;">{{ $byStation->sum('people') }}</td>
                            <td style="text-align:center;color:#059669;">{{ $byStation->sum('present') }}</td>
                            <td style="text-align:center;color:{{ $byStation->sum('not_present') > 0 ? '#ef4444' : 'inherit' }};">{{ $byStation->sum('not_present') }}</td>
                            <td style="text-align:center;">{{ $byStation->sum('sick') }}</td>
                            <td style="text-align:center;">{{ $byStation->sum('leave') }}</td>
                            <td style="text-align:center;">{{ $byStation->sum('permit') }}</td>
                            <td style="text-align:center;">{{ $byStation->sum('absent') }}</td>
                            <td style="text-align:center;">{{ $byStation->sum('training') }}</td>
                            <td style="text-align:center;">{{ $byStation->sum('assessment') }}</td>
                            <td style="text-align:center;">{!! $chip($byStation->whereNotNull('on_time')->avg('on_time')) !!}</td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            <div class="mcard-mobile-list mcard-compact" aria-label="Kartu summary station">
                @forelse($byStation as $b)
                    <x-mobile.card wire:key="mcard-sumbs-{{ $b['station'] }}" :tone="($b['absent'] ?? 0) > 0 ? 'danger' : 'info'">
                        <x-slot:eyebrow><span class="mcard-chip">{{ $b['people'] ?? 0 }} Personel</span></x-slot:eyebrow>
                        <x-slot:title>Station {{ $b['station'] }}</x-slot:title>
                        <x-slot:badge>{!! $chip($b['on_time'] ?? null) !!}</x-slot:badge>
                        <x-slot:summary>
                            <div class="mcard-stat"><span class="mcard-stat-k">Hadir</span><span class="mcard-stat-v" style="color:#059669;">{{ $b['present'] ?? 0 }}</span></div>
                            <div class="mcard-stat"><span class="mcard-stat-k">Tdk Hadir</span><span class="mcard-stat-v">{{ $b['not_present'] ?? ($b['total_not_present'] ?? 0) }}</span></div>
                            <div class="mcard-stat"><span class="mcard-stat-k">TR / ASM</span><span class="mcard-stat-v">{{ $b['training'] ?? 0 }} / {{ $b['assessment'] ?? 0 }}</span></div>
                        </x-slot:summary>
                        <div class="mcard-dl">
                            <div class="mcard-kv"><span class="mcard-k">Sakit — S</span><span class="mcard-v">{{ $b['sick'] ?? 0 }}</span></div>
                            <div class="mcard-kv"><span class="mcard-k">Cuti — C</span><span class="mcard-v">{{ $b['leave'] ?? 0 }}</span></div>
                            <div class="mcard-kv"><span class="mcard-k">Izin — I</span><span class="mcard-v">{{ $b['permit'] ?? 0 }}</span></div>
                            <div class="mcard-kv"><span class="mcard-k">Alpa — A</span><span class="mcard-v">{{ $b['absent'] ?? 0 }}</span></div>
                        </div>
                        <x-slot:actions>
                            @if($station === $b['station'])
                                <button type="button" wire:click="$set('station', '')" class="kd-act-btn" style="background:var(--cbm-status-danger-bg);color:var(--cbm-status-danger-text);border-color:var(--cbm-status-danger);">✕ Reset Filter</button>
                            @else
                                <button type="button" wire:click="$set('station', '{{ $b['station'] }}')" class="kd-act-btn">Filter STA {{ $b['station'] }}</button>
                            @endif
                        </x-slot:actions>
                    </x-mobile.card>
                @empty
                    <div class="mcard-empty">Tidak ada data station untuk periode ini.</div>
                @endforelse
            </div>
        </section>

        {{-- TABEL 3: MATRIKS SILANG ATASAN LANGSUNG X STATION --}}
        <section class="kd-panel" aria-label="Matriks Atasan Langsung per Station">
            <h2>
                <span>Detail Matriks: Atasan Langsung &times; Station — STA</span>
                <span class="kd-sub">Pemetaan persebaran tim atasan langsung di masing-masing station penugasan</span>
            </h2>
            <div class="kd-wrap mcard-desktop-table">
                <table class="kd-table">
                    <thead>
                        <tr>
                            <th style="text-align:left;cursor:default;">ATASAN LANGSUNG</th>
                            <th style="text-align:left;cursor:default;">STATION</th>
                            <th style="text-align:center;cursor:default;">ANGGOTA</th>
                            <th style="text-align:center;cursor:default;">HADIR / MASUK</th>
                            <th style="text-align:center;cursor:default;">TIDAK HADIR</th>
                            <th style="text-align:center;cursor:default;">SAKIT</th>
                            <th style="text-align:center;cursor:default;">CUTI</th>
                            <th style="text-align:center;cursor:default;">IZIN</th>
                            <th style="text-align:center;cursor:default;">ALPA</th>
                            <th style="text-align:center;cursor:default;">TRAINING</th>
                            <th style="text-align:center;cursor:default;">ASSESSMENT</th>
                            <th style="text-align:center;cursor:default;">ON TIME — %</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($bySupervisorStation as $bss)
                            <tr wire:key="bss-{{ md5($bss['supervisor'].$bss['station']) }}">
                                <td style="text-align:left;">
                                    <strong>{{ $bss['supervisor'] === 'TANPA ATASAN' ? 'TANPA ATASAN' : 'Under ' . $bss['supervisor'] }}</strong>
                                </td>
                                <td style="text-align:left;"><strong style="color:var(--cbm-accent);">{{ $bss['station'] }}</strong></td>
                                <td style="text-align:center;"><span class="kd-badge">{{ $bss['people'] }}</span></td>
                                <td style="text-align:center;color:#059669;font-weight:700;">{{ $bss['present'] }}</td>
                                <td style="text-align:center;font-weight:700;color:{{ ($bss['not_present'] ?? 0) > 0 ? '#ef4444' : '#64748b' }};">{{ $bss['not_present'] ?? 0 }}</td>
                                <td style="text-align:center;">{{ $bss['sick'] }}</td>
                                <td style="text-align:center;">{{ $bss['leave'] }}</td>
                                <td style="text-align:center;">{{ $bss['permit'] }}</td>
                                <td style="text-align:center;color:{{ $bss['absent'] > 0 ? '#ef4444' : 'inherit' }};">{{ $bss['absent'] }}</td>
                                <td style="text-align:center;">{{ $bss['training'] }}</td>
                                <td style="text-align:center;">{{ $bss['assessment'] }}</td>
                                <td style="text-align:center;">{!! $chip($bss['on_time']) !!}</td>
                            </tr>
                        @empty
                            <tr><td colspan="12" style="text-align:center;padding:1.5rem;color:var(--cbm-text-muted);">Tidak ada data matriks.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mcard-mobile-list mcard-compact" aria-label="Kartu matriks atasan per station">
                @forelse($bySupervisorStation as $bss)
                    <x-mobile.card wire:key="mcard-bss-{{ md5($bss['supervisor'].$bss['station']) }}" :tone="$bss['absent'] > 0 ? 'danger' : 'info'">
                        <x-slot:eyebrow>
                            <span class="mcard-chip">{{ $bss['station'] }}</span>
                            <span>{{ $bss['people'] }} Anggota</span>
                        </x-slot:eyebrow>
                        <x-slot:title>{{ $bss['supervisor'] === 'TANPA ATASAN' ? 'TANPA ATASAN' : 'Under ' . $bss['supervisor'] }}</x-slot:title>
                        <x-slot:badge>{!! $chip($bss['on_time']) !!}</x-slot:badge>
                        <x-slot:summary>
                            <div class="mcard-stat"><span class="mcard-stat-k">Hadir</span><span class="mcard-stat-v" style="color:#059669;">{{ $bss['present'] }}</span></div>
                            <div class="mcard-stat"><span class="mcard-stat-k">Tdk Hadir</span><span class="mcard-stat-v">{{ $bss['not_present'] ?? 0 }}</span></div>
                            <div class="mcard-stat"><span class="mcard-stat-k">TR / ASM</span><span class="mcard-stat-v">{{ $bss['training'] }} / {{ $bss['assessment'] }}</span></div>
                        </x-slot:summary>
                        <div class="mcard-dl">
                            <div class="mcard-kv"><span class="mcard-k">Sakit</span><span class="mcard-v">{{ $bss['sick'] }}</span></div>
                            <div class="mcard-kv"><span class="mcard-k">Cuti</span><span class="mcard-v">{{ $bss['leave'] }}</span></div>
                            <div class="mcard-kv"><span class="mcard-k">Izin</span><span class="mcard-v">{{ $bss['permit'] }}</span></div>
                            <div class="mcard-kv"><span class="mcard-k">Alpa</span><span class="mcard-v">{{ $bss['absent'] }}</span></div>
                        </div>
                    </x-mobile.card>
                @empty
                    <div class="mcard-empty">Tidak ada data matriks.</div>
                @endforelse
            </div>
        </section>

    {{-- TAB 2: SICK LEAVE --}}
    @elseif($tab === 'sakit')
        <div class="kd-cards">
            <div class="kd-card" style="--tone: {{ $tones['red'] }}">
                <div class="t">Total Sick Days</div>
                <div class="v">{{ $summary['sick'] }}</div>
                <div class="s">sick days recorded in period</div>
            </div>
            <div class="kd-card" style="--tone: {{ $tones['yellow'] }}">
                <div class="t">Staff on Sick Leave</div>
                <div class="v">{{ count($sakitList) }}</div>
                <div class="s">personnel with sick leave records</div>
            </div>
            <div class="kd-card" style="--tone: {{ $tones['red'] }}">
                <div class="t">Exceeded Threshold</div>
                <div class="v">{{ $sakitList->where('exceeded_limit', true)->count() }}</div>
                <div class="s">threshold max {{ $limits['sick'] }} days</div>
            </div>
        </div>

        <section class="kd-panel" aria-label="Sick Leave Staff List">
            <h2>
                <span>Sick Leave Staff ({{ count($sakitList) }})</span>
                @if($canManage)
                    <button type="button" wire:click="openRecordModal(null, 'sakit')" class="kd-act-btn">
                        <span>+</span> Record Sick Leave
                    </button>
                @endif
            </h2>
            @if($sakitList->isEmpty())
                <div class="kd-empty">No sick leave records found for this period.</div>
            @else
                <div class="kd-wrap mcard-desktop-table">
                    <table class="kd-table">
                        <thead>
                            <tr>
                                <th style="text-align:left;">ID</th>
                                <th style="text-align:left;">NAME</th>
                                <th style="text-align:left;">ATASAN LANGSUNG</th>
                                <th style="text-align:left;">DIVISION</th>
                                <th style="text-align:left;">STATION</th>
                                <th style="text-align:left;">POSITION</th>
                                <th style="text-align:left;">TEAM</th>
                                <th>TOTAL DAYS</th>
                                <th style="text-align:left;">SICK DATES</th>
                                <th style="text-align:left;">NOTES</th>
                                <th style="text-align:center;">STATUS</th>
                                @if($canManage)<th style="text-align:right;">ACTION</th>@endif
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($pagedSakit as $s)
                                <tr wire:key="sakit-{{ $s['nik'] }}">
                                    <td style="text-align:left;"><code>{{ $s['nik'] }}</code></td>
                                    <td style="text-align:left;"><strong>{{ $s['name'] }}</strong></td>
                                    <td style="text-align:left;"><span style="font-weight:600;font-size:.8rem;color:var(--cbm-text);">{{ $s['supervisor'] ?? '-' }}</span></td>
                                    <td style="text-align:left;">{{ $s['division'] }}</td>
                                    <td style="text-align:left;"><strong style="color:var(--cbm-accent);">{{ $s['station'] }}</strong></td>
                                    <td style="text-align:left;" class="kd-sub">{{ $s['position'] }}</td>
                                    <td style="text-align:left;" class="kd-sub">{{ $s['team'] }}</td>
                                    <td style="font-weight:700;color:{{ $s['exceeded_limit'] ? '#ef4444' : 'inherit' }};">
                                        {{ $s['count'] }} day(s)
                                    </td>
                                    <td style="text-align:left;max-width:20rem;white-space:normal;">
                                        @foreach($s['dates'] as $dt)
                                            <span class="kd-date-tag">{{ \Carbon\Carbon::parse($dt)->format('d M') }}</span>
                                        @endforeach
                                    </td>
                                    <td style="text-align:left;white-space:normal;max-width:16rem;">
                                        @if(!empty($s['notes']))
                                            {{ implode(', ', $s['notes']) }}
                                        @else
                                            <span class="kd-sub">-</span>
                                        @endif
                                    </td>
                                    <td style="text-align:center;">
                                        @if($s['exceeded_limit'])
                                            <span class="kd-flag" style="color:{{ $tones['red'] }};background:{{ $bgs['red'] }};">
                                                Exceeded (&gt;{{ $limits['sick'] }}d)
                                            </span>
                                        @else
                                            <span class="kd-flag" style="color:{{ $tones['green'] }};background:{{ $bgs['green'] }};">
                                                Within Limit (&le;{{ $limits['sick'] }}d)
                                            </span>
                                        @endif
                                    </td>
                                    @if($canManage)
                                        <td style="text-align:right;">
                                            <button type="button" wire:click="openRecordModal('{{ $s['nik'] }}', 'sakit')" class="kd-act-btn" style="padding:.25rem .55rem;font-size:.75rem;">
                                                + Add
                                            </button>
                                        </td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="mcard-mobile-list" aria-label="Kartu daftar karyawan sakit">
                    @foreach($pagedSakit as $s)
                        <x-mobile.card wire:key="mcard-sakit-{{ $s['nik'] }}" :tone="$s['exceeded_limit'] ? 'danger' : 'warn'">
                            <x-slot:eyebrow>
                                <code>{{ $s['nik'] }}</code>
                                <span class="mcard-chip">{{ $s['station'] }}</span>
                                <span>{{ $s['division'] }}</span>
                            </x-slot:eyebrow>
                            <x-slot:title>{{ $s['name'] }}</x-slot:title>
                            <x-slot:subtitle>{{ $s['position'] }}{{ !empty($s['team']) && $s['team'] !== '-' ? ' · '.$s['team'] : '' }}</x-slot:subtitle>
                            <x-slot:badge>
                                @if($s['exceeded_limit'])
                                    <span class="kd-flag" style="color:{{ $tones['red'] }};background:{{ $bgs['red'] }};">Exceeded (&gt;{{ $limits['sick'] }}d)</span>
                                @else
                                    <span class="kd-flag" style="color:{{ $tones['green'] }};background:{{ $bgs['green'] }};">Within Limit</span>
                                @endif
                            </x-slot:badge>
                            <x-slot:summary>
                                <div class="mcard-stat">
                                    <span class="mcard-stat-k">Total Sakit</span>
                                    <span class="mcard-stat-v" style="color:{{ $s['exceeded_limit'] ? '#ef4444' : 'var(--cbm-text)' }};">{{ $s['count'] }} day(s)</span>
                                </div>
                                <div class="mcard-stat">
                                    <span class="mcard-stat-k">Atasan</span>
                                    <span class="mcard-stat-v">{{ $s['supervisor'] ?? '-' }}</span>
                                </div>
                            </x-slot:summary>
                            <div class="mcard-dl">
                                <div class="mcard-kv"><span class="mcard-k">Division</span><span class="mcard-v">{{ $s['division'] }}</span></div>
                                <div class="mcard-kv"><span class="mcard-k">Team</span><span class="mcard-v">{{ $s['team'] ?: '-' }}</span></div>
                                <div class="mcard-kv mcard-dl-full">
                                    <span class="mcard-k">Tanggal Sakit</span>
                                    <span class="mcard-v">
                                        @foreach($s['dates'] as $dt)
                                            <span class="kd-date-tag">{{ \Carbon\Carbon::parse($dt)->format('d M') }}</span>
                                        @endforeach
                                    </span>
                                </div>
                                <div class="mcard-kv mcard-dl-full">
                                    <span class="mcard-k">Catatan</span>
                                    <span class="mcard-v">{{ !empty($s['notes']) ? implode(', ', $s['notes']) : '-' }}</span>
                                </div>
                            </div>
                            @if($canManage)
                                <x-slot:actions>
                                    <button type="button" wire:click="openRecordModal('{{ $s['nik'] }}', 'sakit')" class="kd-act-btn">+ Add Sick Record</button>
                                </x-slot:actions>
                            @endif
                        </x-mobile.card>
                    @endforeach
                </div>

                <div style="padding:.65rem 1rem;border-top:1px solid var(--cbm-border-subtle);font-size:.78rem;color:var(--cbm-text-muted);display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:.75rem;">
                    <span>Menampilkan {{ $pagedSakit->firstItem() ?? 0 }}–{{ $pagedSakit->lastItem() ?? 0 }} dari {{ number_format($pagedSakit->total()) }} data</span>
                    @if($pagedSakit->hasPages())
                        <div class="mod-pagination" style="padding:0;border:0;">{{ $pagedSakit->links() }}</div>
                    @endif
                </div>
            @endif
        </section>

    {{-- TAB 3: ANNUAL LEAVE --}}
    @elseif($tab === 'cuti')
        <div class="kd-cards">
            <div class="kd-card" style="--tone: {{ $tones['yellow'] }}">
                <div class="t">Total Leave Days</div>
                <div class="v">{{ $summary['leave'] }}</div>
                <div class="s">leave days recorded in period</div>
            </div>
            <div class="kd-card" style="--tone: {{ $tones['blue'] }}">
                <div class="t">Staff on Leave</div>
                <div class="v">{{ count($cutiList) }}</div>
                <div class="s">personnel taking leave in period</div>
            </div>
            <div class="kd-card" style="--tone: {{ $tones['yellow'] }}">
                <div class="t">Exceeded Threshold</div>
                <div class="v">{{ $cutiList->where('exceeded_limit', true)->count() }}</div>
                <div class="s">threshold max {{ $limits['leave'] }} days</div>
            </div>
        </div>

        <section class="kd-panel" aria-label="Staff on Leave List">
            <h2>
                <span>Staff on Leave ({{ count($cutiList) }})</span>
                @if($canManage)
                    <button type="button" wire:click="openRecordModal(null, 'cuti')" class="kd-act-btn">
                        <span>+</span> Record Leave
                    </button>
                @endif
            </h2>
            @if($cutiList->isEmpty())
                <div class="kd-empty">No leave records found for this period.</div>
            @else
                <div class="kd-wrap mcard-desktop-table">
                    <table class="kd-table">
                        <thead>
                            <tr>
                                <th style="text-align:left;">ID</th>
                                <th style="text-align:left;">NAME</th>
                                <th style="text-align:left;">ATASAN LANGSUNG</th>
                                <th style="text-align:left;">DIVISION</th>
                                <th style="text-align:left;">STATION</th>
                                <th style="text-align:left;">POSITION</th>
                                <th style="text-align:left;">TEAM</th>
                                <th>TOTAL DAYS</th>
                                <th style="text-align:left;">LEAVE DATES</th>
                                <th style="text-align:left;">NOTES</th>
                                <th style="text-align:center;">STATUS</th>
                                @if($canManage)<th style="text-align:right;">ACTION</th>@endif
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($pagedCuti as $c)
                                <tr wire:key="cuti-{{ $c['nik'] }}">
                                    <td style="text-align:left;"><code>{{ $c['nik'] }}</code></td>
                                    <td style="text-align:left;"><strong>{{ $c['name'] }}</strong></td>
                                    <td style="text-align:left;"><span style="font-weight:600;font-size:.8rem;color:var(--cbm-text);">{{ $c['supervisor'] ?? '-' }}</span></td>
                                    <td style="text-align:left;">{{ $c['division'] }}</td>
                                    <td style="text-align:left;"><strong style="color:var(--cbm-accent);">{{ $c['station'] }}</strong></td>
                                    <td style="text-align:left;" class="kd-sub">{{ $c['position'] }}</td>
                                    <td style="text-align:left;" class="kd-sub">{{ $c['team'] }}</td>
                                    <td style="font-weight:700;color:{{ $c['exceeded_limit'] ? '#f59e0b' : 'inherit' }};">
                                        {{ $c['count'] }} day(s)
                                    </td>
                                    <td style="text-align:left;max-width:20rem;white-space:normal;">
                                        @foreach($c['dates'] as $dt)
                                            <span class="kd-date-tag">{{ \Carbon\Carbon::parse($dt)->format('d M') }}</span>
                                        @endforeach
                                    </td>
                                    <td style="text-align:left;white-space:normal;max-width:16rem;">
                                        @if(!empty($c['notes']))
                                            {{ implode(', ', $c['notes']) }}
                                        @else
                                            <span class="kd-sub">Annual Leave</span>
                                        @endif
                                    </td>
                                    <td style="text-align:center;">
                                        @if($c['exceeded_limit'])
                                            <span class="kd-flag" style="color:{{ $tones['yellow'] }};background:{{ $bgs['yellow'] }};">
                                                Exceeded (&gt;{{ $limits['leave'] }}d)
                                            </span>
                                        @else
                                            <span class="kd-flag" style="color:{{ $tones['green'] }};background:{{ $bgs['green'] }};">
                                                Within Quota
                                            </span>
                                        @endif
                                    </td>
                                    @if($canManage)
                                        <td style="text-align:right;">
                                            <button type="button" wire:click="openRecordModal('{{ $c['nik'] }}', 'cuti')" class="kd-act-btn" style="padding:.25rem .55rem;font-size:.75rem;">
                                                + Add
                                            </button>
                                        </td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="mcard-mobile-list" aria-label="Kartu daftar karyawan cuti">
                    @foreach($pagedCuti as $c)
                        <x-mobile.card wire:key="mcard-cuti-{{ $c['nik'] }}" :tone="$c['exceeded_limit'] ? 'warn' : 'info'">
                            <x-slot:eyebrow>
                                <code>{{ $c['nik'] }}</code>
                                <span class="mcard-chip">{{ $c['station'] }}</span>
                                <span>{{ $c['division'] }}</span>
                            </x-slot:eyebrow>
                            <x-slot:title>{{ $c['name'] }}</x-slot:title>
                            <x-slot:subtitle>{{ $c['position'] }}{{ !empty($c['team']) && $c['team'] !== '-' ? ' · '.$c['team'] : '' }}</x-slot:subtitle>
                            <x-slot:badge>
                                @if($c['exceeded_limit'])
                                    <span class="kd-flag" style="color:{{ $tones['yellow'] }};background:{{ $bgs['yellow'] }};">Exceeded (&gt;{{ $limits['leave'] }}d)</span>
                                @else
                                    <span class="kd-flag" style="color:{{ $tones['green'] }};background:{{ $bgs['green'] }};">Within Quota</span>
                                @endif
                            </x-slot:badge>
                            <x-slot:summary>
                                <div class="mcard-stat">
                                    <span class="mcard-stat-k">Total Cuti</span>
                                    <span class="mcard-stat-v" style="color:{{ $c['exceeded_limit'] ? '#f59e0b' : 'var(--cbm-text)' }};">{{ $c['count'] }} day(s)</span>
                                </div>
                                <div class="mcard-stat">
                                    <span class="mcard-stat-k">Atasan</span>
                                    <span class="mcard-stat-v">{{ $c['supervisor'] ?? '-' }}</span>
                                </div>
                            </x-slot:summary>
                            <div class="mcard-dl">
                                <div class="mcard-kv"><span class="mcard-k">Division</span><span class="mcard-v">{{ $c['division'] }}</span></div>
                                <div class="mcard-kv"><span class="mcard-k">Team</span><span class="mcard-v">{{ $c['team'] ?: '-' }}</span></div>
                                <div class="mcard-kv mcard-dl-full">
                                    <span class="mcard-k">Tanggal Cuti</span>
                                    <span class="mcard-v">
                                        @foreach($c['dates'] as $dt)
                                            <span class="kd-date-tag">{{ \Carbon\Carbon::parse($dt)->format('d M') }}</span>
                                        @endforeach
                                    </span>
                                </div>
                                <div class="mcard-kv mcard-dl-full">
                                    <span class="mcard-k">Catatan</span>
                                    <span class="mcard-v">{{ !empty($c['notes']) ? implode(', ', $c['notes']) : 'Annual Leave' }}</span>
                                </div>
                            </div>
                            @if($canManage)
                                <x-slot:actions>
                                    <button type="button" wire:click="openRecordModal('{{ $c['nik'] }}', 'cuti')" class="kd-act-btn">+ Add Leave</button>
                                </x-slot:actions>
                            @endif
                        </x-mobile.card>
                    @endforeach
                </div>

                <div style="padding:.65rem 1rem;border-top:1px solid var(--cbm-border-subtle);font-size:.78rem;color:var(--cbm-text-muted);display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:.75rem;">
                    <span>Menampilkan {{ $pagedCuti->firstItem() ?? 0 }}–{{ $pagedCuti->lastItem() ?? 0 }} dari {{ number_format($pagedCuti->total()) }} data</span>
                    @if($pagedCuti->hasPages())
                        <div class="mod-pagination" style="padding:0;border:0;">{{ $pagedCuti->links() }}</div>
                    @endif
                </div>
            @endif
        </section>

    {{-- TAB 4: ABSENT (ALPA) --}}
    @elseif($tab === 'alpa')
        <div class="kd-cards">
            <div class="kd-card" style="--tone: {{ $tones['red'] }}">
                <div class="t">Total Absent Days</div>
                <div class="v">{{ $summary['absent'] }}</div>
                <div class="s">unexcused absences recorded</div>
            </div>
            <div class="kd-card" style="--tone: {{ $tones['red'] }}">
                <div class="t">Absent Personnel</div>
                <div class="v">{{ count($alpaList) }}</div>
                <div class="s">staff without attendance note</div>
            </div>
        </div>

        <section class="kd-panel" aria-label="Absent Staff List">
            <h2>
                <span>Absent Staff ({{ count($alpaList) }})</span>
                @if($canManage)
                    <button type="button" wire:click="openRecordModal(null, 'alpa')" class="kd-act-btn">
                        <span>+</span> Record Absent
                    </button>
                @endif
            </h2>
            @if($alpaList->isEmpty())
                <div class="kd-empty">No unexcused absences recorded in this period.</div>
            @else
                <div class="kd-wrap mcard-desktop-table">
                    <table class="kd-table">
                        <thead>
                            <tr>
                                <th style="text-align:left;">ID</th>
                                <th style="text-align:left;">NAME</th>
                                <th style="text-align:left;">ATASAN LANGSUNG</th>
                                <th style="text-align:left;">DIVISION</th>
                                <th style="text-align:left;">STATION</th>
                                <th style="text-align:left;">POSITION</th>
                                <th style="text-align:left;">TEAM</th>
                                <th>TOTAL DAYS</th>
                                <th style="text-align:left;">DATE</th>
                                <th style="text-align:left;">NOTES</th>
                                <th style="text-align:center;">DISCIPLINE STATUS</th>
                                @if($canManage)<th style="text-align:right;">ACTION</th>@endif
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($pagedAlpa as $a)
                                <tr wire:key="alpa-{{ $a['nik'] }}">
                                    <td style="text-align:left;"><code>{{ $a['nik'] }}</code></td>
                                    <td style="text-align:left;"><strong>{{ $a['name'] }}</strong></td>
                                    <td style="text-align:left;"><span style="font-weight:600;font-size:.8rem;color:var(--cbm-text);">{{ $a['supervisor'] ?? '-' }}</span></td>
                                    <td style="text-align:left;">{{ $a['division'] }}</td>
                                    <td style="text-align:left;"><strong style="color:var(--cbm-accent);">{{ $a['station'] }}</strong></td>
                                    <td style="text-align:left;" class="kd-sub">{{ $a['position'] }}</td>
                                    <td style="text-align:left;" class="kd-sub">{{ $a['team'] }}</td>
                                    <td style="font-weight:700;color:#ef4444;">
                                        {{ $a['count'] }} day(s)
                                    </td>
                                    <td style="text-align:left;max-width:20rem;white-space:normal;">
                                        @foreach($a['dates'] as $dt)
                                            <span class="kd-date-tag" style="border-color:#ef4444;color:#ef4444;">{{ \Carbon\Carbon::parse($dt)->format('d M') }}</span>
                                        @endforeach
                                    </td>
                                    <td style="text-align:left;white-space:normal;max-width:16rem;">
                                        @if(!empty($a['notes']))
                                            {{ implode(', ', $a['notes']) }}
                                        @else
                                            <span class="kd-sub">No explanation provided</span>
                                        @endif
                                    </td>
                                    <td style="text-align:center;">
                                        <span class="kd-flag" style="color:{{ $tones['red'] }};background:{{ $bgs['red'] }};">
                                            Action Required / Warning
                                        </span>
                                    </td>
                                    @if($canManage)
                                        <td style="text-align:right;">
                                            <button type="button" wire:click="openRecordModal('{{ $a['nik'] }}', 'sakit')" class="kd-act-btn" style="padding:.25rem .55rem;font-size:.75rem;" title="Clarify status if supporting letter arrived">
                                                Clarify
                                            </button>
                                        </td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="mcard-mobile-list" aria-label="Kartu daftar karyawan alpa">
                    @foreach($pagedAlpa as $a)
                        <x-mobile.card wire:key="mcard-alpa-{{ $a['nik'] }}" tone="danger">
                            <x-slot:eyebrow>
                                <code>{{ $a['nik'] }}</code>
                                <span class="mcard-chip">{{ $a['station'] }}</span>
                                <span>{{ $a['division'] }}</span>
                            </x-slot:eyebrow>
                            <x-slot:title>{{ $a['name'] }}</x-slot:title>
                            <x-slot:subtitle>{{ $a['position'] }}{{ !empty($a['team']) && $a['team'] !== '-' ? ' · '.$a['team'] : '' }}</x-slot:subtitle>
                            <x-slot:badge>
                                <span class="kd-flag" style="color:{{ $tones['red'] }};background:{{ $bgs['red'] }};">Warning</span>
                            </x-slot:badge>
                            <x-slot:summary>
                                <div class="mcard-stat">
                                    <span class="mcard-stat-k">Total Alpa</span>
                                    <span class="mcard-stat-v" style="color:#ef4444;">{{ $a['count'] }} day(s)</span>
                                </div>
                                <div class="mcard-stat">
                                    <span class="mcard-stat-k">Atasan</span>
                                    <span class="mcard-stat-v">{{ $a['supervisor'] ?? '-' }}</span>
                                </div>
                            </x-slot:summary>
                            <div class="mcard-dl">
                                <div class="mcard-kv"><span class="mcard-k">Division</span><span class="mcard-v">{{ $a['division'] }}</span></div>
                                <div class="mcard-kv"><span class="mcard-k">Team</span><span class="mcard-v">{{ $a['team'] ?: '-' }}</span></div>
                                <div class="mcard-kv mcard-dl-full">
                                    <span class="mcard-k">Tanggal Alpa</span>
                                    <span class="mcard-v">
                                        @foreach($a['dates'] as $dt)
                                            <span class="kd-date-tag" style="border-color:#ef4444;color:#ef4444;">{{ \Carbon\Carbon::parse($dt)->format('d M') }}</span>
                                        @endforeach
                                    </span>
                                </div>
                                <div class="mcard-kv mcard-dl-full">
                                    <span class="mcard-k">Catatan</span>
                                    <span class="mcard-v">{{ !empty($a['notes']) ? implode(', ', $a['notes']) : 'No explanation provided' }}</span>
                                </div>
                            </div>
                            @if($canManage)
                                <x-slot:actions>
                                    <button type="button" wire:click="openRecordModal('{{ $a['nik'] }}', 'sakit')" class="kd-act-btn">Clarify Status</button>
                                </x-slot:actions>
                            @endif
                        </x-mobile.card>
                    @endforeach
                </div>

                <div style="padding:.65rem 1rem;border-top:1px solid var(--cbm-border-subtle);font-size:.78rem;color:var(--cbm-text-muted);display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:.75rem;">
                    <span>Menampilkan {{ $pagedAlpa->firstItem() ?? 0 }}–{{ $pagedAlpa->lastItem() ?? 0 }} dari {{ number_format($pagedAlpa->total()) }} data</span>
                    @if($pagedAlpa->hasPages())
                        <div class="mod-pagination" style="padding:0;border:0;">{{ $pagedAlpa->links() }}</div>
                    @endif
                </div>
            @endif
        </section>

    {{-- TAB 5: RESIGNED STAFF --}}
    @elseif($tab === 'resign')
        <div class="kd-cards">
            <div class="kd-card" style="--tone: {{ $tones['red'] }}">
                <div class="t">Resigned in Period</div>
                <div class="v">{{ $summary['period_resign'] }}</div>
                <div class="s">staff separated within selected dates</div>
            </div>
            <div class="kd-card" style="--tone: {{ $tones['none'] }}">
                <div class="t">Total Resigned</div>
                <div class="v">{{ count($resignList) }}</div>
                <div class="s">all recorded resignations</div>
            </div>
        </div>

        <section class="kd-panel" aria-label="Resigned Staff List">
            <h2>
                <span>Resigned Staff ({{ count($resignList) }})</span>
                @if($canManage)
                    <button type="button" wire:click="openResignModal" class="kd-act-btn">
                        Record Resignation
                    </button>
                @endif
            </h2>
            @if($resignList->isEmpty())
                <div class="kd-empty">No resigned staff records found.</div>
            @else
                <div class="kd-wrap mcard-desktop-table">
                    <table class="kd-table">
                        <thead>
                            <tr>
                                <th style="text-align:left;">ID</th>
                                <th style="text-align:left;">NAME</th>
                                <th style="text-align:left;">DIVISION</th>
                                <th style="text-align:left;">STATION</th>
                                <th style="text-align:left;">POSITION</th>
                                <th style="text-align:left;">JOIN DATE</th>
                                <th style="text-align:left;">RESIGN DATE</th>
                                <th style="text-align:left;">TENURE</th>
                                <th style="text-align:left;">REASON</th>
                                <th style="text-align:left;">NOTES</th>
                                @if($canManage)<th style="text-align:right;">ACTION</th>@endif
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($pagedResign as $r)
                                <tr wire:key="resign-{{ $r['id'] }}" style="{{ $r['is_period_resign'] ? 'background:rgba(239,68,68,.06);' : '' }}">
                                    <td style="text-align:left;"><code>{{ $r['nik'] }}</code></td>
                                    <td style="text-align:left;"><strong>{{ $r['name'] }}</strong></td>
                                    <td style="text-align:left;">{{ $r['division'] ?? $r['department'] }}</td>
                                    <td style="text-align:left;"><strong style="color:var(--cbm-accent);">{{ $r['station'] }}</strong></td>
                                    <td style="text-align:left;" class="kd-sub">{{ $r['job_title'] }}</td>
                                    <td style="text-align:left;">{{ $r['join_date'] ?? '–' }}</td>
                                    <td style="text-align:left;">
                                        <strong>{{ $r['resign_date'] ?? '–' }}</strong>
                                        @if($r['is_period_resign'])
                                            <span class="kd-flag" style="color:{{ $tones['red'] }};background:{{ $bgs['red'] }};">In Period</span>
                                        @endif
                                    </td>
                                    <td style="text-align:left;">{{ $r['tenure'] }}</td>
                                    <td style="text-align:left;white-space:normal;max-width:14rem;">{{ $r['resign_reason'] }}</td>
                                    <td style="text-align:left;white-space:normal;max-width:14rem;">
                                        {{ $r['notes'] ?: '–' }}
                                    </td>
                                    @if($canManage)
                                        <td style="text-align:right;white-space:nowrap;">
                                            <button type="button" wire:click="openResignModal({{ $r['id'] }})" class="kd-act-btn" style="padding:.25rem .55rem;font-size:.75rem;">
                                                Edit
                                            </button>
                                            <button type="button" wire:click="revertResign({{ $r['id'] }})" wire:confirm="Restore this employee status back to Active?" class="kd-act-btn" style="padding:.25rem .55rem;font-size:.75rem;color:#34d399;">
                                                Reactivate
                                            </button>
                                        </td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="mcard-mobile-list" aria-label="Kartu daftar karyawan resign">
                    @foreach($pagedResign as $r)
                        <x-mobile.card wire:key="mcard-resign-{{ $r['id'] }}" :tone="$r['is_period_resign'] ? 'danger' : null">
                            <x-slot:eyebrow>
                                <code>{{ $r['nik'] }}</code>
                                <span class="mcard-chip">{{ $r['station'] }}</span>
                                <span>{{ $r['division'] ?? $r['department'] }}</span>
                            </x-slot:eyebrow>
                            <x-slot:title>{{ $r['name'] }}</x-slot:title>
                            <x-slot:subtitle>{{ $r['job_title'] }}</x-slot:subtitle>
                            @if($r['is_period_resign'])
                                <x-slot:badge>
                                    <span class="kd-flag" style="color:{{ $tones['red'] }};background:{{ $bgs['red'] }};">In Period</span>
                                </x-slot:badge>
                            @endif
                            <x-slot:summary>
                                <div class="mcard-stat"><span class="mcard-stat-k">Resign</span><span class="mcard-stat-v">{{ $r['resign_date'] ?? '–' }}</span></div>
                                <div class="mcard-stat"><span class="mcard-stat-k">Tenure</span><span class="mcard-stat-v">{{ $r['tenure'] }}</span></div>
                                <div class="mcard-stat"><span class="mcard-stat-k">Join</span><span class="mcard-stat-v">{{ $r['join_date'] ?? '–' }}</span></div>
                            </x-slot:summary>
                            <div class="mcard-dl">
                                <div class="mcard-kv mcard-dl-full"><span class="mcard-k">Alasan</span><span class="mcard-v">{{ $r['resign_reason'] ?: '–' }}</span></div>
                                <div class="mcard-kv mcard-dl-full"><span class="mcard-k">Catatan</span><span class="mcard-v">{{ $r['notes'] ?: '–' }}</span></div>
                            </div>
                            @if($canManage)
                                <x-slot:actions>
                                    <button type="button" wire:click="openResignModal({{ $r['id'] }})" class="kd-act-btn">Edit</button>
                                    <button type="button" wire:click="revertResign({{ $r['id'] }})" wire:confirm="Restore this employee status back to Active?" class="kd-act-btn" style="color:#34d399;">Reactivate</button>
                                </x-slot:actions>
                            @endif
                        </x-mobile.card>
                    @endforeach
                </div>

                <div style="padding:.65rem 1rem;border-top:1px solid var(--cbm-border-subtle);font-size:.78rem;color:var(--cbm-text-muted);display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:.75rem;">
                    <span>Menampilkan {{ $pagedResign->firstItem() ?? 0 }}–{{ $pagedResign->lastItem() ?? 0 }} dari {{ number_format($pagedResign->total()) }} data</span>
                    @if($pagedResign->hasPages())
                        <div class="mod-pagination" style="padding:0;border:0;">{{ $pagedResign->links() }}</div>
                    @endif
                </div>
            @endif
        </section>
    @endif

    {{-- Detail Profile Drawer / Card --}}
    @if($profile)
        <section class="kd-panel" aria-label="Employee attendance profile">
            <h2>
                <span>{{ $profile['name'] }} <span class="kd-sub">· {{ $profile['nik'] }}{{ $profile['division'] ? ' · '.$profile['division'] : '' }}{{ $profile['job_title'] ? ' · '.$profile['job_title'] : '' }}</span></span>
                <button type="button" wire:click="pick(null)" class="mod-action-btn">Close</button>
            </h2>
            <div class="kd-cards" style="padding:1rem 1rem 0;">
                <div class="kd-card" style="--tone: {{ $tones['blue'] }}"><div class="t">Man hours dikerjakan</div><div class="v">{{ number_format($profile['hours'], 1) }}</div><div class="s">{{ $profile['jobs'] }} task(s) from Daily Report Crew</div></div>
                <div class="kd-card" style="--tone: {{ $tones['none'] }}"><div class="t">Assigned Assets</div><div class="v">{{ $profile['assets']->sum('qty') }}</div><div class="s">{{ $profile['assets']->count() }} item type(s)</div></div>
            </div>

            @if($profile['assets']->isNotEmpty())
                <div style="padding:0 1rem;">
                    @foreach($profile['assets'] as $a)
                        <span class="kd-flag" style="color:{{ $tones[$a->isOverdue() ? 'red' : 'blue'] }};background:{{ $bgs[$a->isOverdue() ? 'red' : 'blue'] }};">{{ $a->asset?->name }} ×{{ $a->qty }}{{ $a->isOverdue() ? ' · overdue' : '' }}</span>
                    @endforeach
                </div>
            @endif

            @if($profile['records']->isNotEmpty())
                <div class="kd-days">
                    @foreach($profile['records'] as $rec)
                        @php $tone = $dayTone[$rec->status_group] ?? 'none'; @endphp
                        <div class="kd-day" style="border-color:{{ $tones[$tone] }}55;">
                            <b>{{ $rec->work_date->format('d M') }}</b>
                            <span style="color:{{ $tones[$tone] }};font-weight:700;">{{ $rec->status_code }}</span>
                            @if($rec->clock_in)<span class="kd-sub"> {{ $rec->clock_in }}{{ $rec->clock_out ? '–'.$rec->clock_out : '' }}</span>@endif
                            @if($rec->late_minutes)<div style="color:#f59e0b;">+{{ $rec->late_minutes }}m</div>@endif
                            @if($rec->notes)<div class="kd-sub" style="font-size:.68rem;">{{ $rec->notes }}</div>@endif
                        </div>
                    @endforeach
                </div>
            @else
                <div class="kd-empty">No attendance records found for this employee in the selected period.</div>
            @endif
        </section>
    @endif

    {{-- MODAL: RECORD ATTENDANCE / LEAVE / SICK / ABSENT --}}
    <x-master.modal :show="$showRecordModal" title="Record Attendance / Leave / Sick / Absent" close="closeRecordModal" submit="saveRecord" max-width="34rem">
        <div style="display:flex;flex-direction:column;gap:.75rem;">
            <div class="cbm-form-group">
                <label class="cbm-form-label" for="rc-nik">Select Employee *</label>
                <div class="cbm-select-wrap">
                    <select id="rc-nik" wire:model="recordNik" class="cbm-form-select">
                        <option value="">-- Select Employee --</option>
                        @foreach($employeesList as $emp)
                            <option value="{{ $emp->nik }}">{{ $emp->name }} ({{ $emp->nik }} - {{ $emp->station }})</option>
                        @endforeach
                    </select>
                </div>
                @error('recordNik') <span class="mod-field-error">{{ $message }}</span> @enderror
            </div>

            <div class="cbm-form-group">
                <label class="cbm-form-label" for="rc-status">Attendance Status *</label>
                <div class="cbm-select-wrap">
                    <select id="rc-status" wire:model="recordStatus" class="cbm-form-select">
                        @foreach(app(\App\Services\Master\MasterSettings::class)->attendanceRecordStatusOptions() as $stKey => $stLabel)
                            <option value="{{ $stKey }}">{{ $stLabel }}</option>
                        @endforeach
                    </select>
                </div>
                @error('recordStatus') <span class="mod-field-error">{{ $message }}</span> @enderror
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:.75rem;">
                <div class="cbm-form-group">
                    <label class="cbm-form-label" for="rc-dfrom">Start Date *</label>
                    <input id="rc-dfrom" type="date" wire:model="recordDateFrom" class="cbm-form-input">
                    @error('recordDateFrom') <span class="mod-field-error">{{ $message }}</span> @enderror
                </div>
                <div class="cbm-form-group">
                    <label class="cbm-form-label" for="rc-dto">End Date *</label>
                    <input id="rc-dto" type="date" wire:model="recordDateTo" class="cbm-form-input">
                    @error('recordDateTo') <span class="mod-field-error">{{ $message }}</span> @enderror
                </div>
            </div>

            <div class="cbm-form-group">
                <label class="cbm-form-label" for="rc-notes">Notes</label>
                <textarea id="rc-notes" wire:model="recordNotes" class="cbm-form-input" rows="2" placeholder="e.g. Medical certificate, Annual leave, family matter..." maxlength="500"></textarea>
                @error('recordNotes') <span class="mod-field-error">{{ $message }}</span> @enderror
            </div>
        </div>
    </x-master.modal>

    {{-- MODAL: RECORD STAFF RESIGNATION --}}
    <x-master.modal :show="$showResignModal" title="Record Staff Resignation" close="closeResignModal" submit="saveResign" max-width="34rem">
        <div style="display:flex;flex-direction:column;gap:.75rem;">
            @if(!$resignEmployeeId)
                <div class="cbm-form-group">
                    <label class="cbm-form-label" for="rs-nik">Select Employee *</label>
                    <div class="cbm-select-wrap">
                        <select id="rs-nik" wire:model="resignNik" class="cbm-form-select">
                            <option value="">-- Select Employee --</option>
                            @foreach($employeesList->where('status', '!=', 'Resign') as $emp)
                                <option value="{{ $emp->nik }}">{{ $emp->name }} ({{ $emp->nik }} - {{ $emp->station }})</option>
                            @endforeach
                        </select>
                    </div>
                    @error('resignNik') <span class="mod-field-error">{{ $message }}</span> @enderror
                </div>
            @endif

            <div class="cbm-form-group">
                <label class="cbm-form-label" for="rs-date">Effective Resign Date *</label>
                <input id="rs-date" type="date" wire:model="resignDate" class="cbm-form-input">
                @error('resignDate') <span class="mod-field-error">{{ $message }}</span> @enderror
            </div>

            <div class="cbm-form-group">
                <label class="cbm-form-label" for="rs-reason">Resignation Reason *</label>
                <input id="rs-reason" type="text" wire:model="resignReason" class="cbm-form-input" list="common-reasons" placeholder="Reason for resignation...">
                <datalist id="common-reasons">
                    @foreach(app(\App\Services\Master\MasterSettings::class)->labels('resign_reason', ['New employment opportunity', 'Relocation', 'Continuing education', 'Personal / family reason', 'Health reason', 'Contract ended', 'Retirement']) as $reasonOpt)
                        <option value="{{ $reasonOpt }}">
                    @endforeach
                </datalist>
                @error('resignReason') <span class="mod-field-error">{{ $message }}</span> @enderror
            </div>

            <div class="cbm-form-group">
                <label class="cbm-form-label" for="rs-notes">Additional Notes</label>
                <textarea id="rs-notes" wire:model="resignNotes" class="cbm-form-input" rows="2" placeholder="Handover status, returned assets, or additional remarks..." maxlength="1000"></textarea>
                @error('resignNotes') <span class="mod-field-error">{{ $message }}</span> @enderror
            </div>
        </div>
    </x-master.modal>

    {{-- Import Attendance Modal --}}
    <x-master.modal :show="$isImportModalOpen" title="Import Presensi / Attendance" subtitle="Upload file spreadsheet attendance (.xlsx, .xls, .csv)" close="closeImportModal" submit="importFile" submit-label="Mulai Import" max-width="36rem">
        <div style="display:flex;flex-direction:column;gap:1rem;">
            <div x-data="{ fileName: '' }" style="border:2px dashed var(--cbm-input-border, #cbd5e1); border-radius:.75rem; padding:1.75rem 1.25rem; text-align:center; background:var(--cbm-input-bg, #f8fafc); position:relative; cursor:pointer;">
                <input type="file" wire:model="file" accept=".xlsx,.xls,.csv" @change="fileName = $event.target.files[0]?.name || ''" style="position:absolute; inset:0; width:100%; height:100%; opacity:0; cursor:pointer;" aria-label="Attendance spreadsheet">
                <div style="pointer-events:none;">
                    <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" style="margin:0 auto .5rem; color:var(--cbm-blue, #5B7FFF);"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                    <div style="font-weight:700; font-size:.9rem; color:var(--cbm-text);" x-text="fileName ? fileName : 'Klik atau seret file spreadsheet ke sini'">Klik atau seret file spreadsheet ke sini</div>
                    <div style="font-size:.78rem; color:var(--cbm-text-muted); margin-top:.35rem;">Format didukung: .xlsx, .xls, .csv (Maks. 20MB)</div>
                </div>
            </div>
            <div style="font-size:.78rem; color:var(--cbm-text-muted); line-height:1.45; background:rgba(58,78,251,0.06); padding:.75rem 1rem; border-radius:.5rem; border-left:3px solid #5B7FFF;">
                <strong>Ketentuan format data:</strong><br>
                Mendukung format list (NIK/ID, Tanggal, Status, Jam Masuk/Pulang) atau format matriks karyawan & tanggal. Keterlambatan dihitung otomatis terhadap shift roster terjadwal.
            </div>
            @error('file') <span class="mod-field-error">{{ $message }}</span> @enderror
        </div>
    </x-master.modal>
</div>

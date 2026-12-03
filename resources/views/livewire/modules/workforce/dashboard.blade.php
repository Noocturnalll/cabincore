<div class="wf-wrap">
    @include('livewire.modules.workforce.partials.styles')

    <x-master.page-header
        title="Workforce Dashboard"
        subtitle="Ringkasan manpower harian, persetujuan jadwal (TR/SPD/ASM), cuti, dan status kehadiran roster."
        accent="blue"
        eyebrow="Development & Workforce"
    />

    <x-flash />

    {{-- Toolbar --}}
    <div class="wf-toolbar">
        <div class="wf-group">
            <button type="button" wire:click="moveDate(-1)" class="wf-btn" title="Previous day">‹</button>
            <input type="date" wire:model.live="activeDate" class="cbm-form-input" style="width:auto;" aria-label="Active date">
            <button type="button" wire:click="moveDate(1)" class="wf-btn" title="Next day">›</button>

            <div class="wf-group" style="margin-left:.35rem;">
                <button type="button" wire:click="setAlertScope('day')" class="wf-btn {{ $alertScope === 'day' ? 'wf-btn-primary' : '' }}">Daily</button>
                <button type="button" wire:click="setAlertScope('week')" class="wf-btn {{ $alertScope === 'week' ? 'wf-btn-primary' : '' }}">Weekly</button>
                <button type="button" wire:click="setAlertScope('month')" class="wf-btn {{ $alertScope === 'month' ? 'wf-btn-primary' : '' }}">Monthly</button>
            </div>

            @if($seesAllStations || count($stationOptions) > 1)
                <select wire:model.live="station" class="cbm-form-select" style="width:auto;" aria-label="Filter Station">
                    <option value="">All Stations</option>
                    @foreach($stationOptions as $sta)
                        <option value="{{ $sta }}">{{ $sta }}</option>
                    @endforeach
                </select>
            @endif

            <select wire:model.live="team" class="cbm-form-select" style="width:auto;" aria-label="Filter Team">
                <option value="">All Teams</option>
                @foreach($teamOptions as $tm)
                    <option value="{{ $tm }}">{{ $tm }}</option>
                @endforeach
            </select>
        </div>

        <div class="wf-group">
            @if($canRequest)
                <button type="button" wire:click="openCreateRequestModal(null)" class="wf-btn wf-btn-primary">
                    + New Schedule Request
                </button>
            @endif
            <a href="{{ route('modules.roster', ['d' => $date]) }}" wire:navigate class="wf-btn">Open Roster &amp; Manpower</a>
        </div>
    </div>

    {{-- Sibling Module Cards --}}
    @include('livewire.modules.workforce.partials.sibling-modules', [
        'currentModule' => 'workforce',
        'crossSummary' => $crossSummary,
        'unresolvedAlertsCount' => $alerts['summary']['unresolved'] ?? 0,
        'leaveCount' => $leaveSummary['cuti_count'] ?? 0,
        'sickCount' => $leaveSummary['sakit_count'] ?? 0,
    ])

    {{-- Tabs --}}
    <div class="wf-tabs" role="tablist" aria-label="Workforce Dashboard sections">
        <button type="button" role="tab" aria-selected="{{ $tab === 'overview' ? 'true' : 'false' }}" wire:click="setTab('overview')" class="wf-tab {{ $tab === 'overview' ? 'on' : '' }}">
            Dashboard Overview
        </button>
        <button type="button" role="tab" aria-selected="{{ $tab === 'requests' ? 'true' : 'false' }}" wire:click="setTab('requests')" class="wf-tab {{ $tab === 'requests' ? 'on' : '' }}">
            Approval Requests <span class="wf-tab-count">{{ $crossSummary['total_pending'] ?? 0 }}</span>
        </button>
        <button type="button" role="tab" aria-selected="{{ $tab === 'alerts' ? 'true' : 'false' }}" wire:click="setTab('alerts')" class="wf-tab {{ $tab === 'alerts' ? 'on' : '' }}">
            Unrecorded Staff &amp; Leave <span class="wf-tab-count">{{ $alerts['summary']['unresolved'] ?? 0 }}</span>
        </button>
    </div>

    @if($tab === 'overview')
        {{-- Manpower KPIs --}}
        <div class="wf-kpis">
            <div class="wf-kpi">
                <div class="wf-kpi-t">Total Roster</div>
                <div class="wf-kpi-v">{{ number_format($daily['kpis']['employees']) }}</div>
                <div class="wf-kpi-s">{{ $date }}</div>
            </div>
            <div class="wf-kpi">
                <div class="wf-kpi-t">Hadir Kerja</div>
                <div class="wf-kpi-v">{{ number_format($daily['kpis']['working']) }}</div>
                <div class="wf-kpi-s">P:{{ $daily['kpis']['pagi'] }} · S:{{ $daily['kpis']['siang'] }} · M:{{ $daily['kpis']['malam'] }}</div>
            </div>
            <div class="wf-kpi">
                <div class="wf-kpi-t">Training</div>
                <div class="wf-kpi-v">{{ number_format($daily['kpis']['training']) }}</div>
                <div class="wf-kpi-s">Jadwal aktif</div>
            </div>
            <div class="wf-kpi">
                <div class="wf-kpi-t">Dinas (SPD)</div>
                <div class="wf-kpi-v">{{ number_format($daily['kpis']['spd']) }}</div>
                <div class="wf-kpi-s">Perjalanan dinas</div>
            </div>
            <div class="wf-kpi">
                <div class="wf-kpi-t">Assessment</div>
                <div class="wf-kpi-v">{{ number_format($daily['kpis']['assessment']) }}</div>
                <div class="wf-kpi-s">Sesi penilaian</div>
            </div>
            <div class="wf-kpi">
                <div class="wf-kpi-t">Daily Report</div>
                <div class="wf-kpi-v">{{ number_format($daily['kpis']['linked_dr']) }}</div>
                <div class="wf-kpi-s">CBM · Painting · AIEC</div>
            </div>
        </div>

        {{-- Expiry Alert Strip --}}
        <div class="mod-card mod-card-accent-blue" style="margin-bottom:.85rem;">
            <div class="mod-toolbar" style="flex-wrap:wrap;gap:.5rem;">
                <div>
                    <strong>Monitoring Masa Berlaku ({{ number_format($expiryQuickSummary['total'] ?? 0) }})</strong>
                </div>
                <div style="display:flex;flex-wrap:wrap;gap:.4rem;align-items:center;">
                    <a href="{{ route('hr.employees', array_filter(['view' => 'quick_expiry', 'station' => $exportStation, 'domain' => 'pas'])) }}" wire:navigate class="wf-btn wf-btn-xs">
                        PAS ({{ number_format($expiryQuickSummary['pas'] ?? 0) }})
                    </a>
                    <a href="{{ route('hr.employees', array_filter(['view' => 'quick_expiry', 'station' => $exportStation, 'domain' => 'contract'])) }}" wire:navigate class="wf-btn wf-btn-xs">
                        Contract ({{ number_format($expiryQuickSummary['contract'] ?? 0) }})
                    </a>
                    <a href="{{ route('hr.employees', array_filter(['view' => 'quick_expiry', 'station' => $exportStation, 'domain' => 'id_card'])) }}" wire:navigate class="wf-btn wf-btn-xs">
                        ID Card ({{ number_format($expiryQuickSummary['id_card'] ?? 0) }})
                    </a>
                    <a href="{{ route('hr.employees', array_filter(['view' => 'quick_expiry', 'station' => $exportStation, 'domain' => 'training'])) }}" wire:navigate class="wf-btn wf-btn-xs">
                        Training ({{ number_format($expiryQuickSummary['training'] ?? 0) }})
                    </a>
                    <a href="{{ route('hr.employees', array_filter(['view' => 'quick_expiry', 'station' => $exportStation, 'domain' => 'assessment'])) }}" wire:navigate class="wf-btn wf-btn-xs">
                        Assessment ({{ number_format($expiryQuickSummary['assessment'] ?? 0) }})
                    </a>
                    <a href="{{ route('hr.employees', array_filter(['view' => 'quick_expiry', 'station' => $exportStation])) }}" wire:navigate class="wf-btn wf-btn-xs wf-btn-primary">
                        Lihat Semua &rarr;
                    </a>
                </div>
            </div>
        </div>

        {{-- Personnel Headcount & Resign Summary + Period Roster vs Daily Report Rollup --}}
        <div class="mod-card mod-card-accent-blue" style="margin-bottom:.85rem;">
            <div class="mod-toolbar" style="flex-wrap:wrap;gap:.5rem;">
                <div>
                    <strong>Ringkasan Kehadiran ({{ $rangeFrom }} – {{ $rangeTo }})</strong>
                </div>
                <div style="display:flex;gap:.35rem;flex-wrap:wrap;">
                    <a href="{{ route('hr.employees', array_filter(['station' => $exportStation, 'status' => 'Aktif'])) }}" wire:navigate class="wf-btn wf-btn-xs">
                        Aktif: {{ number_format($headcountStats['active'] ?? 0) }} (PKWTT {{ number_format($headcountStats['pkwtt'] ?? 0) }} · PKWT {{ number_format($headcountStats['pkwt'] ?? 0) }})
                    </a>
                    <a href="{{ route('hr.employees', array_filter(['station' => $exportStation, 'status' => 'Resign'])) }}" wire:navigate class="wf-btn wf-btn-xs {{ ($headcountStats['resigned'] ?? 0) > 0 ? 'wf-btn-danger' : '' }}">
                        Resign: {{ number_format($headcountStats['resigned'] ?? 0) }}
                    </a>
                </div>
            </div>
            <div class="wf-kpis" style="padding:.75rem 1rem;margin:0;">
                <div class="wf-kpi">
                    <div class="wf-kpi-t">Hadir di Daily Report</div>
                    <div class="wf-kpi-v">
                        {{ number_format($periodRollup['present_dr_days'] ?? 0) }} / {{ number_format($periodRollup['scheduled_working_days'] ?? 0) }}
                    </div>
                    <div class="wf-kpi-s">Kehadiran: {{ number_format($periodRollup['attendance_rate'] ?? 0, 1) }}%</div>
                </div>
                <div class="wf-kpi">
                    <div class="wf-kpi-t">Training · SPD · ASM</div>
                    <div class="wf-kpi-v">
                        {{ number_format(($periodRollup['training_days'] ?? 0) + ($periodRollup['spd_days'] ?? 0) + ($periodRollup['assessment_days'] ?? 0)) }}
                    </div>
                    <div class="wf-kpi-s">TR:{{ $periodRollup['training_days'] ?? 0 }} · SPD:{{ $periodRollup['spd_days'] ?? 0 }} · ASM:{{ $periodRollup['assessment_days'] ?? 0 }}</div>
                </div>
                <div class="wf-kpi">
                    <div class="wf-kpi-t">Sakit &amp; Alpha</div>
                    <div class="wf-kpi-v">
                        {{ number_format(($periodRollup['sick_days'] ?? 0) + ($periodRollup['alpha_days'] ?? 0)) }}
                    </div>
                    <div class="wf-kpi-s">Sakit: {{ $periodRollup['sick_days'] ?? 0 }} · Alpha: {{ $periodRollup['alpha_days'] ?? 0 }} · Telat: {{ $periodRollup['late_days'] ?? 0 }}</div>
                </div>
                <div class="wf-kpi">
                    <div class="wf-kpi-t">Cuti &amp; Belum Tercatat</div>
                    <div class="wf-kpi-v">
                        {{ number_format(($periodRollup['leave_days'] ?? 0) + ($periodRollup['unrecorded_days'] ?? 0)) }}
                    </div>
                    <div class="wf-kpi-s">Cuti: {{ $periodRollup['leave_days'] ?? 0 }} · Belum Tercatat: {{ $periodRollup['unrecorded_days'] ?? 0 }}</div>
                </div>
            </div>
        </div>

        {{-- Top 10 Karyawan: Filter Sakit / Cuti + Saldo Cuti Tahunan 12 Hari & Carry-Over 3 Bulan (R8) --}}
        <div class="mod-card mod-card-accent-blue" style="margin-bottom:.85rem;">
            <div class="mod-toolbar" style="flex-wrap:wrap;gap:.5rem;justify-content:space-between;">
                <div style="display:flex;align-items:center;gap:.6rem;flex-wrap:wrap;">
                    <strong>Top 10 {{ $topCategory === 'cuti' ? 'Cuti Terbanyak' : 'Sakit Terbanyak' }}</strong>
                    <div role="tablist" aria-label="Filter Top 10" style="display:inline-flex;gap:.25rem;padding:.18rem;border-radius:999px;background:var(--cbm-bg-subtle);border:1px solid var(--cbm-card-border);">
                        <button
                            type="button"
                            role="tab"
                            aria-selected="{{ $topCategory === 'sakit' ? 'true' : 'false' }}"
                            wire:click="setTopCategory('sakit')"
                            class="wf-btn wf-btn-xs"
                            style="border-radius:999px;{{ $topCategory === 'sakit' ? 'background:#ef4444;color:#fff;border-color:#ef4444;' : 'background:transparent;border-color:transparent;' }}"
                        >
                            Sakit
                        </button>
                        <button
                            type="button"
                            role="tab"
                            aria-selected="{{ $topCategory === 'cuti' ? 'true' : 'false' }}"
                            wire:click="setTopCategory('cuti')"
                            class="wf-btn wf-btn-xs"
                            style="border-radius:999px;{{ $topCategory === 'cuti' ? 'background:#355BF5;color:#fff;border-color:#355BF5;' : 'background:transparent;border-color:transparent;' }}"
                        >
                            Cuti
                        </button>
                    </div>
                    <span class="wf-badge wf-badge-neutral" style="font-size:.78rem;font-weight:700;">
                        Periode: {{ \Carbon\Carbon::parse($topMonthFrom)->translatedFormat('F Y') }} ({{ $topMonthFrom }} &ndash; {{ $topMonthTo }})
                    </span>
                </div>
                <div style="display:flex;align-items:center;gap:.4rem;flex-wrap:wrap;">
                    <button type="button" wire:click="prevTopMonth" class="wf-btn wf-btn-xs" title="Bulan Sebelumnya">&lsaquo; Prev Month</button>
                    <input type="month" wire:model.live="topMonth" class="cbm-form-control" style="width:auto;padding:.2rem .5rem;font-size:.8rem;height:28px;" aria-label="Pilih Bulan Top 10">
                    <button type="button" wire:click="nextTopMonth" class="wf-btn wf-btn-xs" title="Bulan Berikutnya">Next Month &rsaquo;</button>
                    <a href="{{ route('attendance.index') }}" wire:navigate class="wf-btn wf-btn-xs">Lihat Detail &rarr;</a>
                </div>
            </div>
            <div style="padding:.55rem 1.25rem;border-bottom:1px solid var(--cbm-card-border);font-size:.75rem;color:var(--cbm-text-muted);background:var(--cbm-bg-subtle);">
                Ketentuan Cuti Tahunan (Kemnaker): Jatah <strong>12 hari/tahun</strong>. Sisa cuti akhir tahun otomatis dibawa ke <strong>3 bulan pertama tahun berikutnya (1 Jan &ndash; 31 Mar)</strong> dan <strong>hangus</strong> jika tidak digunakan melewati 31 Maret.
            </div>
            <div class="mod-table-wrap mcard-desktop-table">
                <table class="mod-table">
                    <caption class="visually-hidden">Top 10 karyawan berdasarkan filter Sakit atau Cuti beserta kalkulasi jatah cuti tahunan 12 hari</caption>
                    <thead>
                        <tr>
                            <th scope="col">#</th>
                            <th scope="col">ID</th>
                            <th scope="col">NAME</th>
                            <th scope="col">DIVISION</th>
                            <th scope="col">STATION</th>
                            <th scope="col" style="text-align:right;">SCHEDULED</th>
                            <th scope="col" style="text-align:right;">PRESENT DR</th>
                            @if($topCategory === 'sakit')
                                <th scope="col" style="text-align:right;background:rgba(239,68,68,0.1);color:#ef4444;font-weight:800;">SAKIT (HARI)</th>
                                <th scope="col" style="text-align:right;">CUTI BULAN INI</th>
                            @else
                                <th scope="col" style="text-align:right;background:rgba(53,91,245,0.1);color:#355BF5;font-weight:800;">CUTI BULAN INI</th>
                                <th scope="col" style="text-align:right;">SAKIT</th>
                            @endif
                            <th scope="col" style="text-align:right;">JATAH / THN</th>
                            <th scope="col" style="text-align:right;">CARRY-OVER Q1</th>
                            <th scope="col" style="text-align:right;">HANGUS (&gt;31 MAR)</th>
                            <th scope="col" style="text-align:right;">TERPAKAI THN INI</th>
                            <th scope="col" style="text-align:right;">SISA CUTI</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($topList as $idx => $tp)
                            @php
                                $leaveInfo = $annualLeaveMap[strtoupper(trim((string) $tp['nik']))] ?? null;
                            @endphp
                            <tr wire:key="top-{{ $topCategory }}-{{ $tp['nik'] }}-{{ $idx }}">
                                <td><strong>{{ $idx + 1 }}</strong></td>
                                <td><code>{{ $tp['nik'] }}</code></td>
                                <td><strong>{{ $tp['name'] }}</strong></td>
                                <td class="mod-subtitle">{{ $tp['division'] }}</td>
                                <td><strong>{{ $tp['station'] }}</strong></td>
                                <td style="text-align:right;">{{ $tp['scheduled_days'] }}</td>
                                <td style="text-align:right;color:#34d399;font-weight:700;">{{ $tp['present_dr_days'] }}</td>
                                @if($topCategory === 'sakit')
                                    <td style="text-align:right;background:rgba(239,68,68,0.06);color:#ef4444;font-weight:800;">
                                        {{ $tp['sick_days'] }}
                                    </td>
                                    <td style="text-align:right;">{{ $tp['cuti_days'] ?? $tp['leave_days'] }}</td>
                                @else
                                    <td style="text-align:right;background:rgba(53,91,245,0.06);color:#355BF5;font-weight:800;">
                                        {{ $tp['cuti_days'] ?? $tp['leave_days'] }}
                                    </td>
                                    <td style="text-align:right;">{{ $tp['sick_days'] }}</td>
                                @endif
                                <td style="text-align:right;">{{ $leaveInfo['entitlement'] ?? 12 }}</td>
                                <td style="text-align:right;">
                                    @if(($leaveInfo['carried_over_initial'] ?? 0) > 0)
                                        {{ $leaveInfo['carried_over_remaining'] }}/{{ $leaveInfo['carried_over_initial'] }}
                                    @else
                                        0
                                    @endif
                                </td>
                                <td style="text-align:right;color:{{ ($leaveInfo['carried_over_expired'] ?? 0) > 0 ? '#ef4444' : 'inherit' }};font-weight:{{ ($leaveInfo['carried_over_expired'] ?? 0) > 0 ? '700' : '400' }};">
                                    {{ $leaveInfo['carried_over_expired'] ?? 0 }}
                                </td>
                                <td style="text-align:right;">{{ $leaveInfo['total_used'] ?? 0 }}</td>
                                <td style="text-align:right;">
                                    <span class="wf-badge {{ ($leaveInfo['available_balance'] ?? 0) > 0 ? 'wf-badge-neutral' : 'wf-badge-danger' }}">
                                        {{ $leaveInfo['available_balance'] ?? 12 }} hari
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="14" class="mod-subtitle" style="text-align:center;padding:1.25rem;">
                                    Tidak ada data karyawan kategori {{ $topCategory === 'cuti' ? 'Cuti' : 'Sakit' }} pada periode {{ \Carbon\Carbon::parse($topMonthFrom)->translatedFormat('F Y') }}.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Mobile Expandable Card Grid: Top 10 Sakit / Cuti --}}
            <div class="mcard-mobile-list" aria-label="Kartu Top 10 Sakit dan Cuti">
                @forelse($topList as $idx => $tp)
                    @php
                        $leaveInfo = $annualLeaveMap[strtoupper(trim((string) $tp['nik']))] ?? null;
                        $cutiVal = $tp['cuti_days'] ?? $tp['leave_days'];
                    @endphp
                    <x-mobile.card wire:key="mcard-top-{{ $topCategory }}-{{ $tp['nik'] }}-{{ $idx }}" :tone="$topCategory === 'sakit' ? 'danger' : 'info'">
                        <x-slot:eyebrow>
                            <span class="mcard-chip">#{{ $idx + 1 }}</span>
                            <code>{{ $tp['nik'] }}</code>
                            <span class="mcard-chip">{{ $tp['station'] }}</span>
                        </x-slot:eyebrow>
                        <x-slot:title>{{ $tp['name'] }}</x-slot:title>
                        <x-slot:subtitle>{{ $tp['division'] }}</x-slot:subtitle>
                        <x-slot:badge>
                            <span class="wf-badge {{ ($leaveInfo['available_balance'] ?? 0) > 0 ? 'wf-badge-info' : 'wf-badge-rejected' }}">
                                Sisa {{ $leaveInfo['available_balance'] ?? 12 }}h
                            </span>
                        </x-slot:badge>
                        <x-slot:summary>
                            <div class="mcard-stat">
                                <span class="mcard-stat-k">Sakit</span>
                                <span class="mcard-stat-v" style="{{ $topCategory === 'sakit' ? 'color:#ef4444;' : '' }}">{{ $tp['sick_days'] }} hari</span>
                            </div>
                            <div class="mcard-stat">
                                <span class="mcard-stat-k">Cuti Bln Ini</span>
                                <span class="mcard-stat-v" style="{{ $topCategory === 'cuti' ? 'color:#5B7FFF;' : '' }}">{{ $cutiVal }} hari</span>
                            </div>
                            <div class="mcard-stat">
                                <span class="mcard-stat-k">Hadir DR</span>
                                <span class="mcard-stat-v" style="color:#34d399;">{{ $tp['present_dr_days'] }}/{{ $tp['scheduled_days'] }}</span>
                            </div>
                        </x-slot:summary>
                        <div class="mcard-dl">
                            <div class="mcard-kv">
                                <span class="mcard-k">Jatah / Tahun</span>
                                <span class="mcard-v">{{ $leaveInfo['entitlement'] ?? 12 }} hari</span>
                            </div>
                            <div class="mcard-kv">
                                <span class="mcard-k">Terpakai Thn Ini</span>
                                <span class="mcard-v">{{ $leaveInfo['total_used'] ?? 0 }} hari</span>
                            </div>
                            <div class="mcard-kv">
                                <span class="mcard-k">Carry-Over Q1</span>
                                <span class="mcard-v">{{ ($leaveInfo['carried_over_initial'] ?? 0) > 0 ? $leaveInfo['carried_over_remaining'].'/'.$leaveInfo['carried_over_initial'] : 0 }}</span>
                            </div>
                            <div class="mcard-kv">
                                <span class="mcard-k">Hangus (&gt;31 Mar)</span>
                                <span class="mcard-v" style="color:{{ ($leaveInfo['carried_over_expired'] ?? 0) > 0 ? '#ef4444' : 'inherit' }};">{{ $leaveInfo['carried_over_expired'] ?? 0 }}</span>
                            </div>
                        </div>
                    </x-mobile.card>
                @empty
                    <div class="mcard-empty">Tidak ada data karyawan kategori {{ $topCategory === 'cuti' ? 'Cuti' : 'Sakit' }} pada periode ini.</div>
                @endforelse
            </div>
        </div>

        {{-- Pending Approvals Quick Queue --}}
        <div class="mod-card mod-card-accent-blue">
            <div class="mod-toolbar">
                <strong>Pending Approval Queue ({{ count($pendingQueue) }})</strong>
                <button type="button" wire:click="setTab('requests')" class="wf-btn wf-btn-xs">Manage All Requests &rarr;</button>
            </div>
            <div class="mod-table-wrap mcard-desktop-table">
                <table class="mod-table">
                    <caption class="visually-hidden">Pending schedule approval queue across TR, SPD, and ASM</caption>
                    <thead>
                        <tr>
                            <th scope="col">REQUEST NO</th>
                            <th scope="col">MODULE</th>
                            <th scope="col">ID</th>
                            <th scope="col">NAME</th>
                            <th scope="col">DIVISION</th>
                            <th scope="col">STATION</th>
                            <th scope="col">TEAM</th>
                            <th scope="col">DATES</th>
                            <th scope="col">TITLE</th>
                            <th scope="col" style="text-align:right;">DECISION</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($pendingQueue as $pq)
                            @php
                                $pqNikKey = strtoupper(trim((string) $pq->employee_nik));
                                $pqDivName = $pq->employee?->division?->name ?? ($pendingDivMap[$pqNikKey] ?? '-');
                            @endphp
                            <tr wire:key="pq-{{ $pq->id }}">
                                <td><code>{{ $pq->request_no }}</code></td>
                                <td><span class="wf-badge wf-badge-pending">{{ $pq->moduleLabel() }} &rarr; {{ $pq->target_code }}</span></td>
                                <td style="white-space:nowrap;"><code>{{ $pq->employee_nik }}</code></td>
                                <td><strong>{{ $pq->employee_name }}</strong></td>
                                <td class="mod-subtitle">{{ $pqDivName }}</td>
                                <td><strong>{{ $pq->station }}</strong></td>
                                <td class="mod-subtitle">{{ $pq->team ?: '-' }}</td>
                                <td style="white-space:nowrap;">{{ $pq->start_date->format('d M') }} - {{ $pq->end_date->format('d M Y') }}</td>
                                <td>{{ $pq->title }}</td>
                                <td style="text-align:right;white-space:nowrap;">
                                    @if($canApprove)
                                        <button type="button" wire:click="approveRequestNow({{ $pq->id }})" class="wf-btn wf-btn-xs wf-btn-success">Approve</button>
                                        <button type="button" wire:click="openDecisionModal({{ $pq->id }}, 'reject')" class="wf-btn wf-btn-xs wf-btn-danger">Reject</button>
                                    @else
                                        <span class="wf-badge wf-badge-pending">Awaiting Approver</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="mod-subtitle" style="text-align:center;padding:1rem;">No pending requests waiting for approval.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Mobile Expandable Card Grid: Pending Approval Queue --}}
            <div class="mcard-mobile-list" aria-label="Kartu antrean approval pending">
                @forelse($pendingQueue as $pq)
                    @php
                        $pqNikKey = strtoupper(trim((string) $pq->employee_nik));
                        $pqDivName = $pq->employee?->division?->name ?? ($pendingDivMap[$pqNikKey] ?? '-');
                    @endphp
                    <x-mobile.card wire:key="mcard-pq-{{ $pq->id }}" tone="warn">
                        <x-slot:eyebrow>
                            <code>{{ $pq->request_no }}</code>
                            <span class="mcard-chip">{{ $pq->station }}</span>
                        </x-slot:eyebrow>
                        <x-slot:title>{{ $pq->employee_name }}</x-slot:title>
                        <x-slot:subtitle>{{ $pq->title }} · {{ $pq->employee_nik }}</x-slot:subtitle>
                        <x-slot:badge>
                            <span class="wf-badge wf-badge-pending">{{ $pq->moduleLabel() }} &rarr; {{ $pq->target_code }}</span>
                        </x-slot:badge>
                        <x-slot:summary>
                            <div class="mcard-stat">
                                <span class="mcard-stat-k">Tanggal</span>
                                <span class="mcard-stat-v">{{ $pq->start_date->format('d M') }} – {{ $pq->end_date->format('d M Y') }}</span>
                            </div>
                            <div class="mcard-stat">
                                <span class="mcard-stat-k">Divisi / Tim</span>
                                <span class="mcard-stat-v">{{ $pqDivName }} · {{ $pq->team ?: '-' }}</span>
                            </div>
                        </x-slot:summary>
                        <div class="mcard-dl">
                            <div class="mcard-kv mcard-dl-full">
                                <span class="mcard-k">Judul / Keperluan</span>
                                <span class="mcard-v">{{ $pq->title }}</span>
                            </div>
                        </div>
                        @if($canApprove)
                            <x-slot:actions>
                                <button type="button" wire:click="approveRequestNow({{ $pq->id }})" class="wf-btn wf-btn-xs wf-btn-success">Approve</button>
                                <button type="button" wire:click="openDecisionModal({{ $pq->id }}, 'reject')" class="wf-btn wf-btn-xs wf-btn-danger">Reject</button>
                            </x-slot:actions>
                        @endif
                    </x-mobile.card>
                @empty
                    <div class="mcard-empty">Tidak ada antrean pengajuan menunggu approval.</div>
                @endforelse
            </div>
        </div>

        {{-- Unrecorded Staff Alerts & Leave/Sick Summary (Reconciliation window) --}}
        <div class="mod-subtitle" style="font-weight:700;">
            Reconciliation Window: {{ $rangeFrom }} to {{ $rangeTo }}
        </div>
        @include('livewire.modules.workforce.partials.notifications-leave-panel', [
            'alerts' => $alerts,
            'leaveSummary' => $leaveSummary,
            'canResolve' => $canResolve,
            'exportFrom' => $rangeFrom,
            'exportTo' => $rangeTo,
            'exportStation' => $exportStation,
            'exportTeam' => $exportTeam,
        ])
    @elseif($tab === 'requests')
        @include('livewire.modules.workforce.partials.schedule-requests-panel', [
            'requests' => $requests,
            'showModuleColumn' => true,
            'fixedModuleType' => null,
            'createButtonLabel' => 'New Schedule Request',
            'canRequest' => $canRequest,
            'canApprove' => $canApprove,
        ])
    @else
        <div class="mod-subtitle" style="font-weight:700;">
            Reconciliation Window: {{ $rangeFrom }} to {{ $rangeTo }}
        </div>
        @include('livewire.modules.workforce.partials.notifications-leave-panel', [
            'alerts' => $alerts,
            'leaveSummary' => $leaveSummary,
            'canResolve' => $canResolve,
            'exportFrom' => $rangeFrom,
            'exportTo' => $rangeTo,
            'exportStation' => $exportStation,
            'exportTeam' => $exportTeam,
        ])
    @endif

    @include('livewire.modules.workforce.partials.schedule-request-modals', [
        'fixedModuleType' => null,
        'employeeDirectory' => $employeeDirectory,
        'categoriesByModule' => $categoriesByModule,
        'seesAllStations' => $seesAllStations,
    ])
</div>


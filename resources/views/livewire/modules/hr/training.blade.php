<div>
    @include('livewire.modules.workforce.partials.styles')
    <style>
        .train-tabs { display:flex; flex-wrap:wrap; gap:.4rem; padding-bottom:.35rem; margin-bottom:.75rem; }
        .train-tab { position:relative; flex:0 0 auto; border:1px solid var(--cbm-card-border); background:var(--cbm-input-bg); color:var(--cbm-text-muted); border-radius:999px; padding:.42rem .95rem; font-size:.8rem; font-weight:700; cursor:pointer; transition:all .18s ease; white-space:nowrap; }
        .train-tab:hover { color:var(--cbm-text); border-color:var(--cbm-blue, #33A4FA); }
        .train-tab span { margin-left:.35rem; font-weight:800; background:rgba(218,217,251,.12); padding:2px 7px; border-radius:999px; font-size:.72rem; }
        .cbm-light .train-tab span { background:#DEE0ED; color:#17161B; }
        .train-tab.on { background:var(--cbm-lime, #E3FF3B); color:#17161B; border-color:transparent; font-weight:800; box-shadow:0 2px 10px rgba(210,252,89,.22); }
        .cbm-light .train-tab.on { background:#17161B; color:#FFFFFF; border-color:#17161B; box-shadow:0 4px 12px rgba(23,22,27,.16); }
        .train-tab.on span { background:#17161B; color:#E3FF3B; opacity:1; }
        .cbm-light .train-tab.on span { background:#FFFFFF; color:#17161B; }
        .train-tab[role="tab"][aria-selected="true"]::after { display:none; }

        /* Clean Minimalist Bento KPI Grid (Identical to Gambar 2 / Employee Database) */
        .emp-kpi-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(13rem,1fr)); gap:.8rem; margin-bottom:1.1rem; }
        .emp-kpi-card {
            position:relative;
            display:flex;
            flex-direction:column;
            justify-content:space-between;
            gap:.35rem;
            background:var(--cbm-card-bg);
            border:1px solid var(--cbm-card-border);
            border-radius:1.15rem;
            padding:1.05rem 1.15rem;
            text-align:left;
            cursor:pointer;
            box-shadow:var(--cbm-card-shadow);
            transition:transform .18s ease, border-color .18s ease, box-shadow .18s ease, background .18s ease;
        }
        .emp-kpi-card:hover { transform:translateY(-2px); border-color:var(--cbm-blue); }
        .emp-kpi-card.active {
            background:linear-gradient(135deg, var(--cbm-blue-strong, #3F5FE0) 0%, var(--cbm-blue, #33A4FA) 100%) !important;
            border-color:transparent !important;
            color:#FFFFFF !important;
            box-shadow:0 8px 20px rgba(63,95,224,.28);
        }
        .emp-kpi-card .wf-kpi-t { font-size:.76rem; font-weight:700; color:var(--cbm-text-muted); text-transform:none; letter-spacing:0; }
        .emp-kpi-card .wf-kpi-v { font-size:1.7rem; font-weight:800; color:var(--cbm-text); letter-spacing:-.025em; margin:.2rem 0; display:flex; align-items:baseline; gap:.45rem; }
        .emp-kpi-card .wf-kpi-s { font-size:.72rem; color:var(--cbm-text-muted); display:flex; align-items:center; justify-content:space-between; gap:.5rem; }
        .emp-kpi-card.active .wf-kpi-t,
        .emp-kpi-card.active .wf-kpi-v,
        .emp-kpi-card.active .wf-kpi-s { color:#FFFFFF !important; }
        .emp-kpi-exp {
            font-size:.68rem; font-weight:800; padding:.14rem .5rem; border-radius:999px;
            background:#E3FF3B; color:#17161B; letter-spacing:0;
        }
        .emp-kpi-arrow {
            width:1.45rem; height:1.45rem; border-radius:999px;
            display:inline-flex; align-items:center; justify-content:center;
            border:1px solid var(--cbm-card-border); color:var(--cbm-text-muted);
            font-size:.75rem; flex-shrink:0; transition:all .15s ease;
        }
        .emp-kpi-card:hover .emp-kpi-arrow { border-color:#33A4FA; color:#33A4FA; }
        .emp-kpi-card.active .emp-kpi-arrow { background:#E3FF3B; border-color:#E3FF3B; color:#17161B; }

        .cbm-kbd-hint { position:absolute; right:.6rem; top:50%; transform:translateY(-50%); font-size:.68rem; font-weight:700; color:var(--cbm-text-muted); background:rgba(148,163,184,.14); border:1px solid var(--cbm-input-border); border-radius:4px; padding:1px 6px; pointer-events:none; letter-spacing:.03em; }
        @keyframes cbmGlowPulse {
            0% { box-shadow:0 0 0 0 rgba(91,127,255,.7); border-color:var(--cbm-blue); }
            50% { box-shadow:0 0 0 6px rgba(91,127,255,.3); border-color:var(--cbm-blue); }
            100% { box-shadow:0 0 0 0 rgba(91,127,255,0); }
        }
        .cbm-search-glow { animation:cbmGlowPulse 1.2s ease-out; border-color:var(--cbm-blue) !important; }
        .cbm-lazy-panel { content-visibility:auto; contain-intrinsic-size:420px; }
        .cbm-truncate { max-width:14rem; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
        th[data-sort] { cursor:pointer; user-select:none; }
        th[data-sort]:hover { color:var(--cbm-accent); }
    </style>

    @php
        $statusBadge = [
            'valid' => ['class' => 'cbm-tier-safe', 'label' => 'Valid'],
            'expiring_soon' => ['class' => 'cbm-tier-attention', 'label' => 'Expiring Soon'],
            'expired' => ['class' => 'cbm-tier-expired', 'label' => 'Expired'],
            'scheduled' => ['class' => 'cbm-tier-early_notice', 'label' => 'Scheduled'],
            'unscheduled' => ['class' => 'cbm-tier-missing', 'label' => 'Unscheduled'],
        ];

        $tierMap = [
            'expired' => 'cbm-tier-expired',
            'critical' => 'cbm-tier-critical',
            'attention' => 'cbm-tier-attention',
            'early_notice' => 'cbm-tier-early_notice',
            'safe' => 'cbm-tier-safe',
            'missing' => 'cbm-tier-missing',
            'none' => 'cbm-tier-none',
        ];
    @endphp

    <x-master.page-header
        title="Training Database"
        subtitle="Data sertifikasi, jadwal perpanjangan, dan persetujuan training (TR)."
        accent="blue"
        eyebrow="Development & Training"
    >
        @if($canManage)
            <button type="button" wire:click="syncInitialTrainings" wire:loading.attr="disabled" wire:target="syncInitialTrainings" class="wf-btn">
                <span wire:loading.remove wire:target="syncInitialTrainings">Sync Data Training</span>
                <span wire:loading wire:target="syncInitialTrainings">Menarik Data...</span>
            </button>
        @endif
        @if($canManage || $canApprove || $canRequest)
            <button type="button" wire:click="openCreateSessionModal" class="wf-btn">
                + Buka Kuota Batch
            </button>
        @endif
        @if($canRequest)
            <button type="button" wire:click="openCourseSchedule" class="wf-btn wf-btn-primary">
                + Ajukan Training (Pilih 4–5+ Orang)
            </button>
        @endif
    </x-master.page-header>

    <x-flash />

    {{-- Top Summary Cards (Clean Minimalist Bento Grid - Identical to Gambar 2) --}}
    <div class="emp-kpi-grid">
        <button type="button" wire:click="setUrgencyFilter('')" class="emp-kpi-card {{ $urgencyFilter === '' ? 'active' : '' }}">
            <div class="wf-kpi-t">Semua Data Training</div>
            <div class="wf-kpi-v">{{ number_format($summary['total_trainings']) }}</div>
            <div class="wf-kpi-s">
                <span>{{ number_format($summary['total_employees']) }} personel · {{ count($stations) }} station</span>
                <span class="emp-kpi-arrow">&rarr;</span>
            </div>
        </button>

        <button type="button" wire:click="selectUrgencyCard('critical')" class="emp-kpi-card {{ in_array($urgencyFilter, ['expired', 'critical', 'attention', 'early_notice'], true) ? 'active' : '' }}">
            <div class="wf-kpi-t">Perlu Training Segera</div>
            <div class="wf-kpi-v">
                {{ number_format($summary['due_90'] ?? ($summary['expired'] + $summary['critical'] + $summary['attention'] + $summary['early_notice'])) }}
                @if($summary['expired'] > 0)
                    <span class="emp-kpi-exp">{{ number_format($summary['expired']) }} Exp</span>
                @endif
            </div>
            <div class="wf-kpi-s">
                <span>{{ number_format($summary['expired']) }} expired · {{ number_format($summary['critical']) }} &le;1 bln</span>
                <span class="emp-kpi-arrow">&rarr;</span>
            </div>
        </button>

        <button type="button" wire:click="setTab('catalog')" class="emp-kpi-card {{ $tab === 'catalog' ? 'active' : '' }}">
            <div class="wf-kpi-t">Kuota per Modul</div>
            <div class="wf-kpi-v">{{ number_format($courseCatalogCount) }}</div>
            <div class="wf-kpi-s">
                <span>Cek ketersediaan kuota &amp; jadwal batch</span>
                <span class="emp-kpi-arrow">&rarr;</span>
            </div>
        </button>

        <button type="button" wire:click="setTab('assignments')" class="emp-kpi-card {{ $tab === 'assignments' ? 'active' : '' }}">
            <div class="wf-kpi-t">Jadwal Batch &amp; Approval</div>
            <div class="wf-kpi-v">
                {{ number_format($batchStats['total'] ?? ($trStats['pending'] ?? 0)) }}
                @if(($batchStats['needs_ok'] ?? 0) > 0)
                    <span class="emp-kpi-exp" style="background:#E3FF3B;color:#17161B;">{{ $batchStats['needs_ok'] }} OK?</span>
                @elseif(($batchStats['pending'] ?? 0) > 0)
                    <span class="emp-kpi-exp">{{ $batchStats['pending'] }} Due</span>
                @endif
            </div>
            <div class="wf-kpi-s">
                <span>{{ number_format($batchStats['pending'] ?? 0) }} pending · {{ number_format($batchStats['needs_ok'] ?? 0) }} butuh konfirmasi</span>
                <span class="emp-kpi-arrow">&rarr;</span>
            </div>
        </button>
    </div>

    {{-- Main Navigation Tabs (Simple & Clean: 3 Tab Utama - Gambar 2 Style) --}}
    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.5rem;margin-bottom:.75rem;">
        <div class="train-tabs" role="tablist" aria-label="Training module navigation" style="margin-bottom:0;">
            <button type="button" role="tab" aria-selected="{{ in_array($tab, ['matrix', 'recurrent'], true) ? 'true' : 'false' }}" wire:click="setTab('matrix')" class="train-tab {{ in_array($tab, ['matrix', 'recurrent'], true) ? 'on' : '' }}">
                1. Data &amp; Prediksi Training <span>{{ number_format($summary['total_trainings']) }}</span>
            </button>
            <button type="button" role="tab" aria-selected="{{ $tab === 'catalog' ? 'true' : 'false' }}" wire:click="setTab('catalog')" class="train-tab {{ $tab === 'catalog' ? 'on' : '' }}">
                2. Kuota per Modul <span>{{ number_format($courseCatalogCount) }}</span>
            </button>
            <button type="button" role="tab" aria-selected="{{ $tab === 'assignments' ? 'true' : 'false' }}" wire:click="setTab('assignments')" class="train-tab {{ $tab === 'assignments' ? 'on' : '' }}">
                3. Jadwal Batch &amp; Approval <span>{{ number_format($batchStats['total'] ?? ($trStats['pending'] ?? 0)) }}</span>
                @if(($batchStats['needs_ok'] ?? 0) > 0)
                    <span style="background:#E3FF3B;color:#17161B;font-size:.68rem;font-weight:800;padding:.1rem .45rem;border-radius:999px;margin-left:.25rem;">{{ $batchStats['needs_ok'] }} OK?</span>
                @endif
            </button>
            @if(in_array($tab, ['availability', 'pivot', 'by_name', 'dashboard'], true))
                <button type="button" role="tab" aria-selected="true" class="train-tab on">
                    {{ match($tab) { 'availability' => 'Jadwal Batch', 'pivot' => 'Rekap Qualification Pivot', 'by_name' => 'Per Karyawan', default => 'Dashboard' } }}
                </button>
            @endif
        </div>
        <div style="display:flex;align-items:center;gap:.35rem;">
            <button type="button" wire:click="setTab('pivot')" class="wf-btn wf-btn-xs" style="font-size:.73rem;opacity:.78;" title="Lihat Rekap Qualification Pivot">
                Qualification Pivot
            </button>
        </div>
    </div>

    @if(in_array($tab, ['matrix', 'recurrent'], true))
        <div style="display:flex;align-items:center;gap:.75rem;padding:.5rem .85rem;background:var(--cbm-card-bg);border:1px solid var(--cbm-card-border);border-radius:.85rem;margin-bottom:.85rem;font-size:.78rem;color:var(--cbm-text-muted);">
            <strong style="color:var(--cbm-text);">Alur Training:</strong>
            <span>1. Cek Prediksi Harus Training &amp; Status Kuota</span>
            <span>&rarr;</span>
            <span>2. Centang 4–5+ Peserta sekaligus</span>
            <span>&rarr;</span>
            <span>3. Klik <strong>+ Ajukan Training</strong> di atas</span>
        </div>
    @endif

    {{-- TAB 1: WORKFORCE DASHBOARD --}}
    @if($tab === 'dashboard')
        <div class="wf-wrap" style="margin-top:.5rem;">
            <div class="wf-toolbar">
                <div class="wf-group">
                    <strong style="font-size:.82rem;">Active Date:</strong>
                    <input type="date" wire:model.live="activeDate" class="cbm-form-input" style="width:auto;" aria-label="Active date">
                </div>
                <div class="wf-group">
                    <button type="button" wire:click="setTab('catalog')" class="wf-btn">Open Training Types &amp; Predictions</button>
                    <a href="{{ route('modules.workforce-dashboard') }}" wire:navigate class="wf-btn">Workforce Dashboard</a>
                </div>
            </div>

            @include('livewire.modules.workforce.partials.sibling-modules', [
                'currentModule' => 'training',
                'crossSummary' => $crossSummary,
                'unresolvedAlertsCount' => $alerts['summary']['unresolved'] ?? 0,
                'leaveCount' => $leaveSummary['cuti_count'] ?? 0,
                'sickCount' => $leaveSummary['sakit_count'] ?? 0,
            ])

            <div class="mod-card mod-card-accent-blue">
                <div class="mod-toolbar">
                    <strong>Approved Roster Training Today ({{ $date }} · {{ count($activeTodayTr) }})</strong>
                    <button type="button" wire:click="setTab('assignments')" class="wf-btn wf-btn-xs">Manage TR Requests &rarr;</button>
                </div>
                <div class="mod-table-wrap cbm-table-scroll mcard-desktop-table" tabindex="0" role="region" aria-label="Approved roster training today">
                    <table class="mod-table">
                        <caption class="visually-hidden">Approved roster training schedules on {{ $date }}</caption>
                        <thead>
                            <tr><th scope="col">REQUEST NO</th><th scope="col">ID</th><th scope="col">NAME</th><th scope="col">DIVISION</th><th scope="col">STATION</th><th scope="col">TEAM</th><th scope="col">PERIOD</th><th scope="col">TRAINING COURSE</th><th scope="col">APPROVED BY</th></tr>
                        </thead>
                        <tbody>
                            @forelse($activeTodayTr as $trReq)
                                @php
                                    $trNikKey = strtoupper(trim((string) $trReq->employee_nik));
                                    $trDiv = $trReq->employee?->division?->name ?? ($activeTrDivMap[$trNikKey] ?? '-');
                                @endphp
                                <tr>
                                    <td><code>{{ $trReq->request_no }}</code></td>
                                    <td><code>{{ $trReq->employee_nik ?: '-' }}</code></td>
                                    <td><strong>{{ $trReq->employee_name }}</strong></td>
                                    <td>{{ $trDiv }}</td>
                                    <td><strong>{{ $trReq->station ?: '-' }}</strong></td>
                                    <td>{{ $trReq->team ?: '-' }}</td>
                                    <td>{{ $trReq->start_date->format('d M Y') }} – {{ $trReq->end_date->format('d M Y') }}</td>
                                    <td>
                                        <div style="display:inline-flex;align-items:center;gap:.35rem;flex-wrap:wrap;">
                                            <strong>{{ $trReq->title }}</strong>
                                            <span class="mod-subtitle">· {{ $trReq->category ?: '-' }}</span>
                                        </div>
                                    </td>
                                    <td class="mod-subtitle">{{ $trReq->approver?->name ?? '-' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="9" class="mod-subtitle" style="text-align:center;padding:1rem;">No approved TR schedules on {{ $date }}.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- Mobile Expandable Card Grid: Approved Roster Training Today --}}
                <div class="mcard-mobile-list" aria-label="Kartu jadwal training hari ini">
                    @forelse($activeTodayTr as $trReq)
                        @php
                            $trNikKey = strtoupper(trim((string) $trReq->employee_nik));
                            $trDiv = $trReq->employee?->division?->name ?? ($activeTrDivMap[$trNikKey] ?? '-');
                        @endphp
                        <x-mobile.card wire:key="mcard-trtoday-{{ $trReq->id }}" tone="ok">
                            <x-slot:eyebrow>
                                <code>{{ $trReq->request_no }}</code>
                                <span class="mcard-chip">{{ $trReq->station ?: '-' }}</span>
                            </x-slot:eyebrow>
                            <x-slot:title>{{ $trReq->employee_name }}</x-slot:title>
                            <x-slot:subtitle>{{ $trReq->title }} · {{ $trReq->category ?: '-' }}</x-slot:subtitle>
                            <x-slot:badge>
                                <span class="wf-badge wf-badge-tr">TR Aktif</span>
                            </x-slot:badge>
                            <x-slot:summary>
                                <div class="mcard-stat">
                                    <span class="mcard-stat-k">Periode</span>
                                    <span class="mcard-stat-v">{{ $trReq->start_date->format('d M') }} – {{ $trReq->end_date->format('d M Y') }}</span>
                                </div>
                                <div class="mcard-stat">
                                    <span class="mcard-stat-k">ID / Divisi</span>
                                    <span class="mcard-stat-v">{{ $trReq->employee_nik ?: '-' }} · {{ $trDiv }}</span>
                                </div>
                            </x-slot:summary>
                            <div class="mcard-dl">
                                <div class="mcard-kv">
                                    <span class="mcard-k">Team</span>
                                    <span class="mcard-v">{{ $trReq->team ?: '-' }}</span>
                                </div>
                                <div class="mcard-kv">
                                    <span class="mcard-k">Approved By</span>
                                    <span class="mcard-v">{{ $trReq->approver?->name ?? '-' }}</span>
                                </div>
                            </div>
                        </x-mobile.card>
                    @empty
                        <div class="mcard-empty">Tidak ada jadwal TR aktif pada {{ $date }}.</div>
                    @endforelse
                </div>
            </div>

            @include('livewire.modules.workforce.partials.notifications-leave-panel', [
                'alerts' => $alerts,
                'leaveSummary' => $leaveSummary,
                'canResolve' => $canResolve,
                'exportFrom' => $date,
                'exportTo' => $date,
                'exportStation' => $stationFilter,
            ])
        </div>

    {{-- TAB 3: JADWAL BATCH & APPROVAL (TR) --}}
    @elseif($tab === 'assignments')
        <div class="wf-wrap" style="margin-top:.5rem;">
            {{-- Toolbar: Filter & View Toggle --}}
            <div class="mod-card" style="padding:1rem 1.25rem;">
                <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.75rem;">
                    <div>
                        <div style="display:inline-flex;align-items:center;gap:.55rem;flex-wrap:wrap;">
                            <strong style="font-size:1.08rem;color:var(--cbm-text);">Jadwal Batch &amp; Approval Training</strong>
                            @if(($batchStats['needs_ok'] ?? 0) > 0)
                                <span class="cbm-tier-badge" style="background:#E3FF3B;color:#17161B;font-weight:800;border:1px solid #E3FF3B;">
                                    {{ $batchStats['needs_ok'] }} Batch Perlu Konfirmasi
                                </span>
                            @endif
                        </div>
                        <div class="mod-subtitle" style="margin-top:.2rem;">
                            Pengajuan peserta, approval batch, dan validasi selesai training (masa berlaku sertifikat otomatis diperbarui sesuai aturan AAS &amp; BAT).
                        </div>
                    </div>

                    <div style="display:inline-flex;align-items:center;gap:.5rem;flex-wrap:wrap;">
                        {{-- Toggle View (Cards vs Table) --}}
                        <div style="display:inline-flex;background:var(--cbm-input-bg);border:1px solid var(--cbm-card-border);border-radius:999px;padding:2px;">
                            <button type="button" wire:click="setAssignmentView('cards')" class="wf-btn wf-btn-xs {{ $assignmentView === 'cards' ? 'wf-btn-primary' : '' }}" style="border-radius:999px;font-size:.78rem;font-weight:700;border:none;">
                                Kartu Batch ({{ $batchStats['total'] ?? 0 }})
                            </button>
                            <button type="button" wire:click="setAssignmentView('table')" class="wf-btn wf-btn-xs {{ $assignmentView === 'table' ? 'wf-btn-primary' : '' }}" style="border-radius:999px;font-size:.78rem;font-weight:700;border:none;">
                                Tabel Request Roster
                            </button>
                        </div>

                        @if($canManage || $canApprove || $canRequest)
                            <button type="button" wire:click="openCreateSessionModal" class="mod-btn-primary" style="font-size:.78rem;padding:.45rem .95rem;">
                                + Buka Batch Baru
                            </button>
                        @endif
                    </div>
                </div>

                {{-- Status Filter Pills --}}
                <div style="display:flex;align-items:center;gap:.4rem;flex-wrap:wrap;margin-top:.85rem;padding-top:.75rem;border-top:1px solid var(--cbm-border-subtle);">
                    <span style="font-size:.72rem;color:var(--cbm-text-muted);font-weight:700;margin-right:.3rem;text-transform:uppercase;letter-spacing:.04em;">Filter:</span>
                    <button type="button" wire:click="setBatchStatusFilter('')" class="wf-btn wf-btn-xs {{ $batchStatusFilter === '' ? 'wf-btn-primary' : '' }}" style="border-radius:999px;">
                        Semua ({{ $batchStats['total'] ?? 0 }})
                    </button>
                    <button type="button" wire:click="setBatchStatusFilter('pending')" class="wf-btn wf-btn-xs {{ $batchStatusFilter === 'pending' ? 'wf-btn-primary' : '' }}" style="border-radius:999px;">
                        Menunggu Approval ({{ $batchStats['pending'] ?? 0 }})
                    </button>
                    <button type="button" wire:click="setBatchStatusFilter('approved')" class="wf-btn wf-btn-xs {{ $batchStatusFilter === 'approved' ? 'wf-btn-primary' : '' }}" style="border-radius:999px;">
                        Terjadwal ({{ $batchStats['approved'] ?? 0 }})
                    </button>
                    <button type="button" wire:click="setBatchStatusFilter('needs_ok')" class="wf-btn wf-btn-xs {{ $batchStatusFilter === 'needs_ok' ? 'wf-btn-primary' : '' }}" style="border-radius:999px; {{ ($batchStats['needs_ok'] ?? 0) > 0 ? 'background:#E3FF3B;color:#17161B;font-weight:800;border-color:#E3FF3B;' : '' }}">
                        Perlu Konfirmasi ({{ $batchStats['needs_ok'] ?? 0 }})
                    </button>
                    <button type="button" wire:click="setBatchStatusFilter('completed')" class="wf-btn wf-btn-xs {{ $batchStatusFilter === 'completed' ? 'wf-btn-primary' : '' }}" style="border-radius:999px;">
                        Completed ({{ $batchStats['completed'] ?? 0 }})
                    </button>
                </div>
            </div>

            @if($assignmentView === 'cards')
                {{-- BATCH CARDS GRID --}}
                <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(min(100%, 23rem),1fr));gap:1rem;margin-top:.75rem;">
                    @forelse($batchSessions as $sess)
                        @php
                            $sessToday = today()->toDateString();
                            $isPast = $sess->end_date->toDateString() <= $sessToday;
                            $hasPending = $sess->scheduleRequests->contains('status', \App\Models\RosterScheduleRequest::STATUS_PENDING);
                            $isCompleted = $sess->status === \App\Models\TrainingSession::STATUS_COMPLETED;
                            $attendeesCount = count($sess->scheduleRequests);
                            $sessCourse = $sess->course;
                        @endphp
                        <div class="mod-card" wire:key="batch-card-{{ $sess->id }}" style="display:flex;flex-direction:column;justify-content:space-between;padding:1.15rem;border-radius:1rem; {{ $isPast && ! $isCompleted ? 'border:1.5px solid #3A4EFB;' : ($isCompleted ? 'border:1px solid rgba(16,185,129,0.4);' : 'border:1px solid var(--cbm-card-border);') }}">
                            <div>
                                {{-- Card Header: Code, Category & Status Pill --}}
                                <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:.5rem;">
                                    <div>
                                        <code style="font-weight:700;font-size:.76rem;background:rgba(53,91,245,0.12);color:var(--cbm-blue);padding:.16rem .5rem;border-radius:.4rem;">{{ $sess->session_code }}</code>
                                        <span class="mod-subtitle" style="font-size:.73rem;margin-left:.35rem;">&bull; {{ $sessCourse?->category ?: 'Mandatory Recurrent' }}</span>
                                    </div>
                                    <div>
                                        @if($isCompleted)
                                            <span class="mod-badge-closed">COMPLETED</span>
                                        @elseif($isPast)
                                            <span class="cbm-tier-badge" style="background:#E3FF3B;color:#17161B;font-weight:800;border:1px solid #E3FF3B;">PERLU KONFIRMASI</span>
                                        @elseif(! $hasPending)
                                            <span class="mod-badge-info">APPROVED</span>
                                        @else
                                            <span class="mod-badge-progress">PENDING APPROVAL</span>
                                        @endif
                                    </div>
                                </div>

                                {{-- Course Title --}}
                                <h3 style="margin:.65rem 0 .4rem;font-size:1.05rem;font-weight:800;color:var(--cbm-text);line-height:1.28;">
                                    {{ $sess->title }}
                                </h3>

                                {{-- Schedule Details Grid --}}
                                <div style="display:grid;grid-template-columns:1fr 1fr;gap:.5rem;margin:.65rem 0;background:var(--cbm-bg-subtle);padding:.65rem .8rem;border-radius:.75rem;border:1px solid var(--cbm-card-border);font-size:.78rem;">
                                    <div>
                                        <div style="color:var(--cbm-text-muted);font-size:.66rem;text-transform:uppercase;font-weight:700;">Tanggal Pelaksanaan</div>
                                        <strong style="color:var(--cbm-text);">{{ $sess->start_date->format('d M') }} &ndash; {{ $sess->end_date->format('d M Y') }}</strong>
                                        <div class="mod-subtitle" style="font-size:.7rem;">{{ $sess->dayCount() }} Hari</div>
                                    </div>
                                    <div>
                                        <div style="color:var(--cbm-text-muted);font-size:.66rem;text-transform:uppercase;font-weight:700;">Jam &amp; Station</div>
                                        <strong style="color:var(--cbm-text);">{{ $sess->start_time ?: '08:00' }} &ndash; {{ $sess->end_time ?: '16:00' }}</strong>
                                        <div class="mod-subtitle" style="font-size:.7rem;">Station: <strong>{{ $sess->host_station ?: 'ALL' }}</strong></div>
                                    </div>
                                    <div style="grid-column:1 / -1;border-top:1px dashed var(--cbm-divider);padding-top:.4rem;">
                                        <div style="color:var(--cbm-text-muted);font-size:.66rem;text-transform:uppercase;font-weight:700;">Lokasi / Penyelenggara</div>
                                        <span style="color:var(--cbm-text);font-weight:600;">{{ $sess->location ?: 'Training Base / Station' }} &bull; {{ $sess->provider ?: 'Internal BAT' }}</span>
                                    </div>
                                </div>

                                {{-- Daftar Peserta dalam Card --}}
                                <div style="margin-top:.75rem;">
                                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:.4rem;">
                                        <strong style="font-size:.78rem;color:var(--cbm-text);">Daftar Peserta ({{ $attendeesCount }})</strong>
                                        <span style="font-size:.72rem;color:var(--cbm-text-muted);">Kapasitas: {{ $sess->capacity }}</span>
                                    </div>

                                    <div style="max-height:12rem;overflow-y:auto;border:1px solid var(--cbm-card-border);border-radius:.65rem;background:var(--cbm-card-bg);">
                                        <table style="width:100%;font-size:.75rem;border-collapse:collapse;">
                                            <tbody>
                                                @forelse($sess->scheduleRequests as $req)
                                                    @php
                                                        $rEmp = $req->employee;
                                                        $rCmp = \App\Models\TrainingCourse::normalizeCompanyCode($rEmp?->company ?: $rEmp?->directorate) ?: 'BAT';
                                                        $isAas = ($rCmp === 'AAS');
                                                        $isDgOrRamp = \App\Models\TrainingCourse::isDgOrRampSafety($sess->title);
                                                        $isHfSms = \App\Models\TrainingCourse::isHfOrSmsName($sess->title);
                                                        $isDst = \App\Models\TrainingCourse::isDst($sess->title);
                                                    @endphp
                                                    <tr style="border-bottom:1px solid var(--cbm-divider);">
                                                        <td style="padding:.45rem .65rem;">
                                                            <div style="font-weight:700;color:var(--cbm-text);">{{ $req->employee_name }}</div>
                                                            <div style="color:var(--cbm-text-muted);font-size:.69rem;">
                                                                <code>{{ $req->employee_nik }}</code> &bull; {{ $req->station ?: ($rEmp?->station ?: '-') }}
                                                            </div>
                                                        </td>
                                                        <td style="padding:.45rem .65rem;text-align:right;white-space:nowrap;">
                                                            @if($isAas)
                                                                <span class="wf-badge" style="background:var(--cbm-lavender-surface);color:var(--cbm-lavender-text);font-size:.66rem;">AAS</span>
                                                            @else
                                                                <span class="wf-badge wf-badge-info" style="font-size:.66rem;">BAT</span>
                                                            @endif

                                                            <div style="font-size:.68rem;margin-top:.15rem;color:var(--cbm-text-muted);font-weight:600;">
                                                                @if(! $isAas && $isDgOrRamp)
                                                                    <span style="color:#3A4EFB;">Permanent</span>
                                                                @elseif(! $isAas && $isDst)
                                                                    <span>2 Thn — Exempt if AVSEC</span>
                                                                @elseif(! $isAas)
                                                                    <span>2 Tahun Recurrent</span>
                                                                @elseif($isAas && $isHfSms)
                                                                    <span>3 Tahun — 36 Bln</span>
                                                                @else
                                                                    <span>2 Tahun Recurrent</span>
                                                                @endif
                                                            </div>
                                                        </td>
                                                    </tr>
                                                @empty
                                                    <tr>
                                                        <td colspan="2" style="padding:.8rem;text-align:center;color:var(--cbm-text-muted);font-size:.74rem;">
                                                            Belum ada peserta pada batch ini.
                                                        </td>
                                                    </tr>
                                                @endforelse
                                            </tbody>
                                        </table>
                                    </div>
                                </div>

                                {{-- Prompt Konfirmasi Selesai --}}
                                @if($isPast && ! $isCompleted)
                                    <div style="margin-top:.85rem;padding:.85rem 1rem;border-radius:.85rem;background:var(--cbm-lavender-surface);border:1px solid var(--cbm-lavender-border);">
                                        <div style="margin-bottom:.55rem;">
                                            <strong style="color:var(--cbm-text);font-size:.86rem;display:block;">Tanggal Pelaksanaan Selesai &mdash; Konfirmasi Hasil</strong>
                                            <div style="color:var(--cbm-text-muted);font-size:.74rem;margin-top:.15rem;">
                                                Tanggal selesai ({{ $sess->end_date->format('d M Y') }}) telah lewat. Konfirmasi kelulusan untuk memperbarui masa berlaku sertifikat peserta.
                                            </div>
                                        </div>
                                        <div style="display:flex;gap:.45rem;flex-wrap:wrap;align-items:center;">
                                            <button type="button" wire:click="confirmBatchOk({{ $sess->id }})" class="mod-btn-primary" style="padding:.42rem .9rem;font-size:.78rem;">
                                                Konfirmasi Lulus &amp; Valid
                                            </button>
                                            <button type="button" wire:click="openCompleteSessionModal({{ $sess->id }})" class="wf-btn wf-btn-xs">
                                                Atur Kehadiran &rarr;
                                            </button>
                                        </div>
                                    </div>
                                @endif
                            </div>

                            {{-- Card Footer Actions --}}
                            <div style="margin-top:1rem;padding-top:.75rem;border-top:1px solid var(--cbm-divider);display:flex;justify-content:space-between;align-items:center;gap:.5rem;flex-wrap:wrap;">
                                @if($hasPending)
                                    <div style="display:flex;gap:.35rem;align-items:center;flex-wrap:wrap;">
                                        @if($canApprove)
                                            <button type="button" wire:click="approveSessionBatch({{ $sess->id }})" class="wf-btn wf-btn-xs wf-btn-primary" style="font-weight:700;">
                                                Approve Batch
                                            </button>
                                        @endif
                                        <button type="button" wire:click="openEditSessionModal({{ $sess->id }})" class="wf-btn wf-btn-xs">
                                            Edit Jadwal
                                        </button>
                                        @if($canApprove)
                                            <button type="button" wire:click="rejectSessionBatch({{ $sess->id }})" class="wf-btn wf-btn-xs" style="color:#252943;" onclick="return confirm('Tolak batch training ini?')">
                                                Tolak
                                            </button>
                                        @endif
                                    </div>
                                @elseif(! $isPast && ! $isCompleted)
                                    <div style="display:flex;justify-content:space-between;align-items:center;width:100%;flex-wrap:wrap;gap:.4rem;">
                                        <span style="font-size:.75rem;color:var(--cbm-text-muted);font-weight:600;">
                                            Jadwal: {{ $sess->start_date->diffForHumans() }}
                                        </span>
                                        <div style="display:flex;gap:.35rem;">
                                            <button type="button" wire:click="confirmBatchOk({{ $sess->id }})" class="wf-btn wf-btn-xs wf-btn-success" title="Selesaikan lebih awal">
                                                Selesaikan
                                            </button>
                                            <button type="button" wire:click="openEditSessionModal({{ $sess->id }})" class="wf-btn wf-btn-xs">
                                                Ubah Jadwal
                                            </button>
                                        </div>
                                    </div>
                                @elseif($isCompleted)
                                    <div style="display:flex;justify-content:space-between;align-items:center;width:100%;flex-wrap:wrap;gap:.4rem;">
                                        <span style="font-size:.75rem;color:#3A4EFB;font-weight:700;">
                                            Batch Completed &bull; Sertifikat Valid
                                        </span>
                                        <button type="button" wire:click="openCompleteSessionModal({{ $sess->id }})" class="wf-btn wf-btn-xs">
                                            Lihat Peserta
                                        </button>
                                    </div>
                                @endif
                            </div>
                        </div>
                    @empty
                        <div class="mod-card" style="grid-column:1 / -1;">
                            <div class="mod-empty">
                                <div class="mod-empty-icon">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5"/></svg>
                                </div>
                                <div class="mod-empty-title">Belum Ada Batch Training</div>
                                <div class="mod-empty-sub" style="max-width:28rem;margin:.35rem auto 1rem;">
                                    Buka tab <strong>Data &amp; Prediksi Training</strong>, pilih peserta yang akan diajukan, lalu buat batch baru.
                                </div>
                                <button type="button" wire:click="setTab('matrix')" class="mod-btn-primary">
                                    &larr; Buka Data &amp; Prediksi Training
                                </button>
                            </div>
                        </div>
                    @endforelse
                </div>
            @else
                {{-- TABEL ROSTER REQUEST VIEW --}}
                <div style="margin-top:.75rem;">
                    @include('livewire.modules.workforce.partials.schedule-requests-panel', [
                        'requests' => $trRequests,
                        'showModuleColumn' => false,
                        'fixedModuleType' => 'training',
                        'createButtonLabel' => 'New Training Schedule (TR)',
                        'canRequest' => $canRequest,
                        'canApprove' => $canApprove,
                    ])
                </div>
            @endif
        </div>

    {{-- TAB 3: AVAILABILITY & SLOTS (ALL STATIONS) --}}
    @elseif($tab === 'availability')
        <div class="wf-wrap" style="margin-top:.5rem;">
            <div class="mod-card mod-card-accent-blue">
                <div class="mod-toolbar" style="flex-wrap:wrap;gap:.7rem;">
                    <div>
                        <strong style="font-size:1rem;">Open &amp; Planned Training Batches (All Stations)</strong>
                        <div class="mod-subtitle">Manage training batch availability and confirm attendee completion to automatically renew employee certificate expiry dates.</div>
                    </div>
                    <div class="wf-group">
                        <div class="cbm-select-wrap">
                            <select wire:model.live="stationFilter" class="cbm-form-select" aria-label="Filter station">
                                <option value="">All Stations ({{ count($stations) }})</option>
                                @foreach($stations as $stn)
                                    <option value="{{ $stn }}">{{ $stn }}</option>
                                @endforeach
                            </select>
                        </div>
                        @if($canManage || $canApprove || $canRequest)
                            <button type="button" wire:click="openCreateSessionModal" class="wf-btn wf-btn-primary">
                                + Create Open Batch
                            </button>
                        @endif
                    </div>
                </div>

                <div class="mod-table-wrap cbm-table-scroll mcard-desktop-table" tabindex="0" role="region" aria-label="Available training sessions">
                    <table class="mod-table is-sortable" style="font-size:.82rem;">
                        <caption class="visually-hidden">Open and planned training batches across all stations</caption>
                        <thead>
                            <tr>
                                <th scope="col" data-sort>BATCH CODE</th>
                                <th scope="col" data-sort>TRAINING COURSE</th>
                                <th scope="col" data-sort>SCHEDULE WINDOW</th>
                                <th scope="col" data-sort>HOST STATION / MODE</th>
                                <th scope="col" data-sort style="text-align:right;">SEATS</th>
                                <th scope="col" data-sort>STATUS</th>
                                <th scope="col" style="text-align:right;">ACTIONS</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($availabilitySessions as $sess)
                                @php
                                    $rem = max(0, (int) $sess->capacity - (int) $sess->occupied_count);
                                    $stClass = match ($sess->status) {
                                        'open' => 'cbm-tier-safe',
                                        'planned' => 'cbm-tier-early_notice',
                                        'full' => 'cbm-tier-attention',
                                        'completed' => 'cbm-tier-safe',
                                        'cancelled' => 'cbm-tier-expired',
                                        default => 'cbm-tier-none',
                                    };
                                @endphp
                                <tr wire:key="sess-{{ $sess->id }}">
                                    <td><code>{{ $sess->session_code }}</code></td>
                                    <td>
                                        <div style="display:inline-flex;align-items:center;gap:.35rem;flex-wrap:wrap;">
                                            <span style="font-weight:700;">{{ $sess->title }}</span>
                                            <span class="mod-subtitle">· {{ $sess->course?->name }} · {{ $sess->provider ?: 'Internal BAT' }}</span>
                                        </div>
                                    </td>
                                    <td>
                                        <div style="display:inline-flex;align-items:center;gap:.35rem;white-space:nowrap;">
                                            <strong>{{ $sess->start_date->format('d M') }} – {{ $sess->end_date->format('d M Y') }}</strong>
                                            <span class="mod-subtitle">· {{ $sess->location ?: '-' }}</span>
                                        </div>
                                    </td>
                                    <td>
                                        <span style="font-weight:700;color:var(--cbm-accent);">{{ $sess->host_station }}</span>
                                        <span class="mod-subtitle">· {{ strtoupper($sess->delivery_mode) }}</span>
                                    </td>
                                    <td style="text-align:right;white-space:nowrap;">
                                        <strong>{{ $rem }}</strong> / {{ $sess->capacity }} open
                                        <span class="mod-subtitle">({{ $sess->occupied_count }} booked)</span>
                                    </td>
                                    <td>
                                        <span class="cbm-tier-badge {{ $stClass }}">{{ strtoupper($sess->status) }}</span>
                                    </td>
                                    <td style="text-align:right;white-space:nowrap;">
                                        @if($canManage || $canApprove)
                                            <button type="button" wire:click="openEditSessionModal({{ $sess->id }})" class="wf-btn wf-btn-xs">Edit</button>
                                            @if($sess->status !== 'completed' && $sess->status !== 'cancelled')
                                                <button type="button" wire:click="openCompleteSessionModal({{ $sess->id }})" class="wf-btn wf-btn-xs wf-btn-success" title="Verify attendees &amp; renew expiry dates">Complete Batch</button>
                                            @endif
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="mod-subtitle" style="text-align:center;padding:1.5rem;">No training batches created yet. Open batches from "Training Types" or click "+ Create Open Batch".</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- Mobile Expandable Card Grid: Open & Planned Training Batches --}}
                <div class="mcard-mobile-list" aria-label="Kartu ketersediaan batch training">
                    @forelse($availabilitySessions as $sess)
                        @php
                            $rem = max(0, (int) $sess->capacity - (int) $sess->occupied_count);
                            $stClass = match ($sess->status) {
                                'open' => 'cbm-tier-safe',
                                'planned' => 'cbm-tier-early_notice',
                                'full' => 'cbm-tier-attention',
                                'completed' => 'cbm-tier-safe',
                                'cancelled' => 'cbm-tier-expired',
                                default => 'cbm-tier-none',
                            };
                            $sessTone = match ($sess->status) {
                                'cancelled' => 'danger',
                                'full' => 'warn',
                                'planned' => 'info',
                                default => 'ok',
                            };
                        @endphp
                        <x-mobile.card wire:key="mcard-sess-{{ $sess->id }}" :tone="$sessTone">
                            <x-slot:eyebrow>
                                <code>{{ $sess->session_code }}</code>
                                <span class="mcard-chip">{{ $sess->host_station }}</span>
                                <span>{{ strtoupper($sess->delivery_mode) }}</span>
                            </x-slot:eyebrow>
                            <x-slot:title>{{ $sess->title }}</x-slot:title>
                            <x-slot:subtitle>{{ $sess->course?->name }} · {{ $sess->provider ?: 'Internal BAT' }}</x-slot:subtitle>
                            <x-slot:badge>
                                <span class="cbm-tier-badge {{ $stClass }}">{{ strtoupper($sess->status) }}</span>
                            </x-slot:badge>
                            <x-slot:summary>
                                <div class="mcard-stat">
                                    <span class="mcard-stat-k">Jadwal</span>
                                    <span class="mcard-stat-v">{{ $sess->start_date->format('d M') }} – {{ $sess->end_date->format('d M Y') }}</span>
                                </div>
                                <div class="mcard-stat">
                                    <span class="mcard-stat-k">Kuota Kursi</span>
                                    <span class="mcard-stat-v">{{ $rem }}/{{ $sess->capacity }} open</span>
                                </div>
                            </x-slot:summary>
                            <div class="mcard-dl">
                                <div class="mcard-kv">
                                    <span class="mcard-k">Terisi</span>
                                    <span class="mcard-v">{{ $sess->occupied_count }} peserta</span>
                                </div>
                                <div class="mcard-kv">
                                    <span class="mcard-k">Lokasi</span>
                                    <span class="mcard-v">{{ $sess->location ?: '-' }}</span>
                                </div>
                            </div>
                            @if($canManage || $canApprove)
                                <x-slot:actions>
                                    <button type="button" wire:click="openEditSessionModal({{ $sess->id }})" class="wf-btn wf-btn-xs">Edit</button>
                                    @if($sess->status !== 'completed' && $sess->status !== 'cancelled')
                                        <button type="button" wire:click="openCompleteSessionModal({{ $sess->id }})" class="wf-btn wf-btn-xs wf-btn-success">Complete Batch</button>
                                    @endif
                                </x-slot:actions>
                            @endif
                        </x-mobile.card>
                    @empty
                        <div class="mcard-empty">Belum ada batch training. Klik "+ Create Open Batch" untuk membuka jadwal.</div>
                    @endforelse
                </div>
            </div>

            {{-- 14-Day All-Station Non-Overlap Timeline --}}
            <div class="mod-card cbm-lazy-panel">
                <div class="mod-toolbar" style="flex-wrap:wrap;gap:.7rem;">
                    <div>
                        <strong style="font-size:1rem;">All-Station 14-Day Occupancy &amp; Anti-Overlap Matrix</strong>
                        <div class="mod-subtitle">Track daily personnel on TR / SPD / ASM against safe station quorum limits to prevent operational scheduling conflicts.</div>
                    </div>
                    <div class="wf-group">
                        <strong style="font-size:.8rem;">From:</strong>
                        <input type="date" wire:model.live="timelineStartDate" class="cbm-form-input" style="width:auto;" aria-label="Timeline start date">
                    </div>
                </div>
                <div class="mod-table-wrap cbm-table-scroll" tabindex="0" role="region" aria-label="Station anti-overlap timeline">
                    <table class="mod-table" style="font-size:.76rem;">
                        <caption class="visually-hidden">14-day station training, official travel, and assessment occupancy against daily quorum</caption>
                        <thead>
                            <tr>
                                <th scope="col" style="min-width:6.5rem;">STATION</th>
                                <th scope="col" style="text-align:center;">CAP/DAY</th>
                                @foreach($availabilityTimeline['dates'] as $dt)
                                    <th scope="col" style="text-align:center;min-width:3.2rem;">
                                        <div>{{ $dt['short'] }}</div>
                                        <div class="mod-subtitle" style="font-size:.66rem;">{{ $dt['day'] }}</div>
                                    </th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($availabilityTimeline['rows'] as $row)
                                <tr>
                                    <td>
                                        <strong>{{ $row['station'] }}</strong>
                                        <div class="mod-subtitle">{{ $row['headcount'] }} staff</div>
                                    </td>
                                    <td style="text-align:center;font-weight:700;">{{ $row['cap'] }}</td>
                                    @foreach($availabilityTimeline['dates'] as $dt)
                                        @php
                                            $cell = $row['cells'][$dt['date']] ?? ['count' => 0, 'cap' => $row['cap'], 'state' => 'free', 'codes' => []];
                                            $bg = match ($cell['state']) {
                                                'over' => 'rgba(239,68,68,.24)',
                                                'full' => 'rgba(245,158,11,.22)',
                                                'busy' => 'rgba(56,189,248,.16)',
                                                default => 'transparent',
                                            };
                                            $fg = match ($cell['state']) {
                                                'over' => '#f87171',
                                                'full' => '#fbbf24',
                                                'busy' => '#38bdf8',
                                                default => 'var(--cbm-text-muted)',
                                            };
                                        @endphp
                                        <td style="text-align:center;background:{{ $bg }};color:{{ $fg }};font-weight:700;" title="{{ $row['station'] }} · {{ $dt['date'] }}: {{ $cell['count'] }}/{{ $cell['cap'] }}">
                                            {{ $cell['count'] > 0 ? $cell['count'].'/'.$cell['cap'] : '·' }}
                                        </td>
                                    @endforeach
                                </tr>
                            @empty
                                <tr><td colspan="16" class="mod-subtitle" style="text-align:center;padding:1rem;">No station manpower data found.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    @else
        {{-- MAIN TOOLBAR + TAB VIEW --}}
        @php
            $trFilterCount = collect([
                $categoryFilter !== '',
                $divisionFilter !== '',
                $stationFilter !== '',
                $companyFilter !== '',
                $statusFilter !== '',
                $urgencyFilter !== '',
                $courseFilter !== '',
                $phaseFilter !== '',
            ])->filter()->count();
            $trHasAnyFilter = (bool) ($search || $trFilterCount > 0);
        @endphp
        <div class="mod-card mod-card-accent-blue mcard-host" x-data="{ filterSheetOpen: false }" @keydown.escape.window="filterSheetOpen = false">
            <div class="mod-toolbar mcard-toolbar-wrap" style="flex-wrap:wrap;gap:.75rem;">
                <div class="mod-filters mcard-filters-wrap" style="flex-wrap:wrap;gap:.5rem;flex:1 1 60%;">
                    <div class="mcard-search-row">
                        <div class="mod-field mod-field-search" style="min-width:16rem;flex:1 1 auto;position:relative;">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/></svg>
                            <input id="training-search-input" wire:model.live.debounce.300ms="search" class="mod-search-input" type="search" placeholder="Cari nama, ID, jabatan, atau modul training..." aria-label="Search training">
                            <span class="cbm-kbd-hint" title="Press Ctrl + F to focus search">Ctrl + F</span>
                        </div>
                        <x-mobile.filter-trigger :count="$trFilterCount" />
                    </div>

                    <x-mobile.filter-sheet title="Filter Data Training" :count="$trFilterCount" reset-action="resetFilters" :has-reset="$trHasAnyFilter">
                        <div class="mcard-sheet-field">
                            <span class="mcard-sheet-label">Kategori Kualifikasi</span>
                            <div class="cbm-select-wrap">
                                <span class="visually-hidden">QUALIFICATION CATEGORY:</span>
                                <select wire:model.live="categoryFilter" class="cbm-form-select" aria-label="Filter category">
                                    <option value="">All Categories</option>
                                    @foreach($categories as $cat)
                                        <option value="{{ $cat }}">{{ $cat }} ({{ number_format($categoryCounts[$cat] ?? 0) }})</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="mcard-sheet-field">
                            <span class="mcard-sheet-label">Divisi</span>
                            <div class="cbm-select-wrap">
                                <select wire:model.live="divisionFilter" class="cbm-form-select" aria-label="Filter division">
                                    <option value="">All Divisions</option>
                                    @foreach($divisions as $d)
                                        <option value="{{ $d->id }}">{{ $d->name }} ({{ number_format($divisionCounts[$d->id] ?? 0) }})</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="mcard-sheet-field">
                            <span class="mcard-sheet-label">Station — STA</span>
                            <div class="cbm-select-wrap">
                                <select wire:model.live="stationFilter" class="cbm-form-select" aria-label="Filter station">
                                    <option value="">All Stations</option>
                                    @foreach($stations as $stn)
                                        <option value="{{ $stn }}">{{ $stn }} ({{ number_format($stationCounts[$stn] ?? 0) }})</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="mcard-sheet-field">
                            <span class="mcard-sheet-label">Perusahaan</span>
                            <div class="cbm-select-wrap">
                                <select wire:model.live="companyFilter" class="cbm-form-select" aria-label="Filter company">
                                    <option value="">All Companies</option>
                                    @foreach($companies as $cmp)
                                        <option value="{{ $cmp }}">{{ $cmp }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="mcard-sheet-field">
                            <span class="mcard-sheet-label">Status Rekaman</span>
                            <div class="cbm-select-wrap">
                                <select wire:model.live="statusFilter" class="cbm-form-select" aria-label="Filter status">
                                    <option value="">All Record Status</option>
                                    <option value="valid">Valid</option>
                                    <option value="expiring_soon">Expiring (&le; 3 Mo)</option>
                                    <option value="expired">Expired</option>
                                    <option value="scheduled">Scheduled</option>
                                    <option value="unscheduled">Unscheduled</option>
                                </select>
                            </div>
                        </div>

                        <div class="mcard-sheet-field">
                            <span class="mcard-sheet-label">Tingkat Urgensi</span>
                            <div class="cbm-select-wrap">
                                <select wire:model.live="urgencyFilter" class="cbm-form-select" aria-label="Filter attention tier">
                                    <option value="">All Urgency Tiers</option>
                                    <option value="urgent">All Urgent (&le; 3 Mo &amp; Expired)</option>
                                    <option value="expired">Expired (&lt; 0d)</option>
                                    <option value="critical">Critical (&le; 1 Mo)</option>
                                    <option value="attention">Need Attention (2–1 Mo)</option>
                                    <option value="early_notice">Early Notice (3–2 Mo)</option>
                                </select>
                            </div>
                        </div>

                        <div class="mcard-sheet-field">
                            <span class="mcard-sheet-label">Modul / Kursus</span>
                            <div class="cbm-select-wrap">
                                <select wire:model.live="courseFilter" class="cbm-form-select" aria-label="Filter course">
                                    <option value="">All Courses</option>
                                    @foreach($courses as $crs)
                                        <option value="{{ $crs }}">{{ $crs }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="mcard-sheet-field">
                            <span class="mcard-sheet-label">Fase Training</span>
                            <div class="cbm-select-wrap">
                                <select wire:model.live="phaseFilter" class="cbm-form-select" aria-label="Filter phase">
                                    <option value="">All Phases</option>
                                    <option value="Initial">Initial</option>
                                    <option value="Recurrent">Recurrent</option>
                                </select>
                            </div>
                        </div>
                    </x-mobile.filter-sheet>

                    @if($trHasAnyFilter)
                        <button type="button" wire:click="resetFilters" class="wf-btn mcard-desktop-reset" style="font-size:.78rem;">
                            Reset Filters
                        </button>
                    @endif
                </div>

                <div class="mod-meta mcard-meta-row" style="display:flex;align-items:center;gap:.55rem;flex-wrap:wrap;">
                    @if($canManage)
                        <button type="button" wire:click="openImportModal" class="wf-btn wf-btn-primary">
                            Import Excel
                        </button>
                    @endif
                    <button type="button" wire:click="exportExcel" class="wf-btn wf-btn-success">
                        Export Excel
                    </button>
                </div>
            </div>

            {{-- TAB VIEW A: KUOTA & PREDIKSI PER MODUL TRAINING --}}
            @if($tab === 'catalog')
                <div style="display:flex;justify-content:space-between;align-items:center;gap:.65rem;flex-wrap:wrap;margin:.75rem 1rem 0;">
                    <div class="mod-subtitle">
                        Cek <strong>Prediksi Kapan Harus Training</strong> dan <strong>Status Kuota</strong> tiap modul. Jika kuota tersedia, klik <strong>Ajukan Training</strong> untuk memilih 4–5+ orang sekaligus.
                    </div>
                    @if($canManage || $canApprove)
                        <button type="button" wire:click="openCreateCourseModal" class="wf-btn wf-btn-primary">
                            + Tambah Modul Training
                        </button>
                    @endif
                </div>
                <div class="mod-table-wrap cbm-table-scroll mcard-desktop-table" tabindex="0" role="region" aria-label="Training types catalog" style="margin-top:.65rem;">
                    <table class="mod-table is-sortable" style="font-size:.81rem;">
                        <caption class="visually-hidden">Training types catalog with validity rules, due queues, predicted batch, and open slot availability</caption>
                        <thead>
                            <tr>
                                <th scope="col" data-sort>MODUL TRAINING</th>
                                <th scope="col" data-sort>MASA EXPIRED</th>
                                <th scope="col" data-sort style="text-align:right;">PESERTA &amp; JATUH TEMPO</th>
                                <th scope="col" data-sort>PREDIKSI KAPAN HARUS TRAINING</th>
                                <th scope="col" data-sort>STATUS KUOTA</th>
                                <th scope="col" style="text-align:right;">AKSI PENGAJUAN</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($catalogRows as $c)
                                @php
                                    $uBadge = match ($c['prediction_urgency']) {
                                        'immediate' => ['class' => 'cbm-tier-expired', 'label' => 'Segera Training'],
                                        'upcoming' => ['class' => 'cbm-tier-attention', 'label' => '1–3 Bulan Lagi'],
                                        'queue' => ['class' => 'cbm-tier-early_notice', 'label' => 'Antrean Baru'],
                                        'forecast' => ['class' => 'cbm-tier-early_notice', 'label' => 'Terjadwal'],
                                        default => ['class' => 'cbm-tier-safe', 'label' => 'Aman'],
                                    };
                                    $openSess = $c['next_open_session'] ?? null;
                                    $quotaHasSeats = $openSess ? ((int) $openSess['remaining_seats'] > 0) : true;
                                @endphp
                                <tr wire:key="cat-course-{{ $c['id'] }}">
                                    <td>
                                        <div style="display:inline-flex;align-items:center;gap:.4rem;flex-wrap:wrap;">
                                            @if($c['code'])<code>{{ $c['code'] }}</code>@endif
                                            <button type="button" wire:click="filterByCourseId({{ $c['id'] }}, 'matrix')" style="background:none;border:none;padding:0;font-weight:700;color:var(--cbm-text);cursor:pointer;text-align:left;" title="Lihat daftar personel modul ini">
                                                {{ $c['name'] }}
                                            </button>
                                            <span class="mod-subtitle">· {{ $c['category'] }}</span>
                                        </div>
                                    </td>
                                    <td>
                                        @if($c['is_recurrent'] || $c['validity_months'])
                                            <div style="display:inline-flex;align-items:center;gap:.35rem;white-space:nowrap;">
                                                @if($c['aas_validity_months'] && $c['aas_validity_months'] !== $c['validity_months'])
                                                    <strong>BAT {{ $c['validity_months'] ?: 24 }} Bln · AAS {{ $c['aas_validity_months'] }} Bln</strong>
                                                @else
                                                    <strong>{{ $c['validity_months'] ?: 24 }} Bulan</strong>
                                                @endif
                                                <span class="mod-subtitle">(Durasi {{ $c['typical_duration_days'] }} hari)</span>
                                            </div>
                                        @else
                                            <span class="mod-subtitle">Sekali Seumur Hidup</span>
                                        @endif
                                    </td>
                                    <td style="text-align:right;white-space:nowrap;">
                                        <div style="display:inline-flex;align-items:center;justify-content:flex-end;gap:.25rem;">
                                            <span><strong>{{ number_format($c['total_holders']) }}</strong> org</span>
                                            @if($c['expired_count'] > 0)<span class="cbm-tier-badge cbm-tier-expired">{{ $c['expired_count'] }} Exp</span>@endif
                                            @if($c['critical_count'] > 0)<span class="cbm-tier-badge cbm-tier-critical">{{ $c['critical_count'] }} &le;1Bln</span>@endif
                                            @if($c['attention_count'] > 0)<span class="cbm-tier-badge cbm-tier-attention">{{ $c['attention_count'] }} 2Bln</span>@endif
                                            @if($c['early_notice_count'] > 0)<span class="cbm-tier-badge cbm-tier-early_notice">{{ $c['early_notice_count'] }} 3Bln</span>@endif
                                        </div>
                                    </td>
                                    <td>
                                        <div style="display:flex;flex-direction:column;gap:.15rem;">
                                            <div style="display:inline-flex;align-items:center;gap:.35rem;white-space:nowrap;">
                                                <span class="cbm-tier-badge {{ $uBadge['class'] }}">{{ $uBadge['label'] }}</span>
                                                <strong style="font-size:.82rem;">{{ $c['predicted_window_label'] }}</strong>
                                            </div>
                                            @if(!empty($c['monthly_forecast_label']))
                                                <div style="font-size:.73rem;color:var(--cbm-text-muted);margin-top:.1rem;">
                                                    <strong>Jatuh Tempo:</strong> {{ $c['monthly_forecast_label'] }}
                                                </div>
                                            @else
                                                <span class="mod-subtitle" style="font-size:.73rem;">{{ $c['predicted_reason'] }}</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td>
                                        @if($openSess)
                                            <div style="display:flex;flex-direction:column;gap:.15rem;">
                                                <div style="display:inline-flex;align-items:center;gap:.35rem;white-space:nowrap;">
                                                    <span class="cbm-tier-badge {{ $quotaHasSeats ? 'cbm-tier-safe' : 'cbm-tier-expired' }}">
                                                        {{ $quotaHasSeats ? 'Kuota Tersedia ('.$openSess['remaining_seats'].'/'.$openSess['capacity'].' Kursi)' : 'Kuota Batch Penuh' }}
                                                    </span>
                                                </div>
                                                <span class="mod-subtitle" style="font-size:.73rem;">
                                                    Batch <code>{{ $openSess['session_code'] }}</code> · {{ $openSess['date_label'] }} ({{ $openSess['host_station'] }})
                                                </span>
                                            </div>
                                        @else
                                            <div style="display:flex;flex-direction:column;gap:.15rem;">
                                                <span class="cbm-tier-badge cbm-tier-safe">
                                                    Kuota Tersedia (Maks {{ $c['course']->default_batch_capacity ?? 20 }} Org/Batch)
                                                </span>
                                                <span class="mod-subtitle" style="font-size:.72rem;">Siap diajukan sesuai tanggal pilihan</span>
                                            </div>
                                        @endif
                                    </td>
                                    <td style="text-align:right;white-space:nowrap;">
                                        <div style="display:inline-flex;gap:.3rem;flex-wrap:wrap;justify-content:flex-end;">
                                            @if($canRequest)
                                                <button type="button" wire:click="openCourseSchedule({{ $c['id'] }})" class="wf-btn wf-btn-xs wf-btn-primary">
                                                    Ajukan Training (4–5+ Orang)
                                                </button>
                                            @endif
                                            @if($canRequest && ($c['due_total'] > 0 || $c['unscheduled_count'] > 0))
                                                <button type="button" wire:click="openWavePlanner({{ $c['id'] }})" class="wf-btn wf-btn-xs">
                                                    Bagi Gelombang
                                                </button>
                                            @endif
                                            @if($canManage || $canApprove || $canRequest)
                                                <button type="button" wire:click="openCreateSessionModal({{ $c['id'] }}, '{{ $c['predicted_start'] }}', '{{ $c['predicted_end'] }}')" class="wf-btn wf-btn-xs">
                                                    + Buka Kuota
                                                </button>
                                            @endif
                                            @if($canManage || $canApprove)
                                                <button type="button" wire:click="openCourseConfigModal({{ $c['id'] }})" class="wf-btn wf-btn-xs">
                                                    Atur
                                                </button>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="mod-subtitle" style="text-align:center;padding:1.5rem;">Tidak ada modul training yang sesuai filter.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- Mobile Expandable Card Grid: Catalog / Kuota & Prediksi --}}
                <div class="mcard-mobile-list" aria-label="Kartu modul dan kuota training">
                    @forelse($catalogRows as $c)
                        @php
                            $uBadge = match ($c['prediction_urgency']) {
                                'immediate' => ['class' => 'cbm-tier-expired', 'label' => 'Segera Training', 'tone' => 'danger'],
                                'upcoming' => ['class' => 'cbm-tier-attention', 'label' => '1–3 Bulan Lagi', 'tone' => 'warn'],
                                'queue' => ['class' => 'cbm-tier-early_notice', 'label' => 'Antrean Baru', 'tone' => 'info'],
                                'forecast' => ['class' => 'cbm-tier-early_notice', 'label' => 'Terjadwal', 'tone' => 'info'],
                                default => ['class' => 'cbm-tier-safe', 'label' => 'Aman', 'tone' => 'ok'],
                            };
                            $openSess = $c['next_open_session'] ?? null;
                            $quotaHasSeats = $openSess ? ((int) $openSess['remaining_seats'] > 0) : true;
                        @endphp
                        <x-mobile.card wire:key="mcard-cat-{{ $c['id'] }}" :tone="$uBadge['tone']">
                            <x-slot:eyebrow>
                                @if($c['code'])<code>{{ $c['code'] }}</code>@endif
                                <span class="mcard-chip">{{ $c['category'] }}</span>
                            </x-slot:eyebrow>
                            <x-slot:title>{{ $c['name'] }}</x-slot:title>
                            <x-slot:subtitle>Prediksi: {{ $c['predicted_window_label'] }}</x-slot:subtitle>
                            <x-slot:badge>
                                <span class="cbm-tier-badge {{ $uBadge['class'] }}">{{ $uBadge['label'] }}</span>
                            </x-slot:badge>
                            <x-slot:summary>
                                <div class="mcard-stat">
                                    <span class="mcard-stat-k">Pemegang</span>
                                    <span class="mcard-stat-v">{{ number_format($c['total_holders']) }} org</span>
                                </div>
                                <div class="mcard-stat">
                                    <span class="mcard-stat-k">Masa Berlaku</span>
                                    <span class="mcard-stat-v">{{ ($c['is_recurrent'] || $c['validity_months']) ? ($c['validity_months'] ?: 24).' Bln' : 'Seumur Hidup' }}</span>
                                </div>
                                <div class="mcard-stat">
                                    <span class="mcard-stat-k">Kuota</span>
                                    <span class="mcard-stat-v">{{ $openSess ? ($quotaHasSeats ? $openSess['remaining_seats'].'/'.$openSess['capacity'].' Kursi' : 'Penuh') : 'Tersedia' }}</span>
                                </div>
                            </x-slot:summary>
                            <div class="mcard-dl">
                                <div class="mcard-kv mcard-dl-full">
                                    <span class="mcard-k">Jatuh Tempo / Rincian Peserta</span>
                                    <span class="mcard-v" style="display:flex;flex-wrap:wrap;gap:.3rem;align-items:center;">
                                        <strong>{{ number_format($c['total_holders']) }} org</strong>
                                        @if($c['expired_count'] > 0)<span class="cbm-tier-badge cbm-tier-expired">{{ $c['expired_count'] }} Exp</span>@endif
                                        @if($c['critical_count'] > 0)<span class="cbm-tier-badge cbm-tier-critical">{{ $c['critical_count'] }} &le;1Bln</span>@endif
                                        @if($c['attention_count'] > 0)<span class="cbm-tier-badge cbm-tier-attention">{{ $c['attention_count'] }} 2Bln</span>@endif
                                        @if($c['early_notice_count'] > 0)<span class="cbm-tier-badge cbm-tier-early_notice">{{ $c['early_notice_count'] }} 3Bln</span>@endif
                                    </span>
                                </div>
                                <div class="mcard-kv mcard-dl-full">
                                    <span class="mcard-k">Prediksi &amp; Jadwal</span>
                                    <span class="mcard-v">{{ !empty($c['monthly_forecast_label']) ? $c['monthly_forecast_label'] : $c['predicted_reason'] }}</span>
                                </div>
                                @if($openSess)
                                    <div class="mcard-kv mcard-dl-full">
                                        <span class="mcard-k">Batch Terbuka</span>
                                        <span class="mcard-v"><code>{{ $openSess['session_code'] }}</code> · {{ $openSess['date_label'] }} ({{ $openSess['host_station'] }})</span>
                                    </div>
                                @endif
                            </div>
                            <x-slot:actions>
                                <button type="button" wire:click="filterByCourseId({{ $c['id'] }}, 'matrix')" class="wf-btn wf-btn-xs">Lihat Personel</button>
                                @if($canRequest)
                                    <button type="button" wire:click="openCourseSchedule({{ $c['id'] }})" class="wf-btn wf-btn-xs wf-btn-primary">Ajukan Training</button>
                                @endif
                                @if($canRequest && ($c['due_total'] > 0 || $c['unscheduled_count'] > 0))
                                    <button type="button" wire:click="openWavePlanner({{ $c['id'] }})" class="wf-btn wf-btn-xs">Bagi Gelombang</button>
                                @endif
                                @if($canManage || $canApprove || $canRequest)
                                    <button type="button" wire:click="openCreateSessionModal({{ $c['id'] }}, '{{ $c['predicted_start'] }}', '{{ $c['predicted_end'] }}')" class="wf-btn wf-btn-xs">+ Buka Kuota</button>
                                @endif
                                @if($canManage || $canApprove)
                                    <button type="button" wire:click="openCourseConfigModal({{ $c['id'] }})" class="wf-btn wf-btn-xs">Atur</button>
                                @endif
                            </x-slot:actions>
                        </x-mobile.card>
                    @empty
                        <div class="mcard-empty">Tidak ada modul training yang sesuai filter.</div>
                    @endforelse
                </div>

            {{-- TAB VIEW B: BY EMPLOYEE DIRECTORY (1 Row per NIK/Name across All Stations) --}}
            @elseif($tab === 'by_name')
                <div class="mod-table-wrap cbm-table-scroll mcard-desktop-table" tabindex="0" role="region" aria-label="Employee training directory">
                    <table class="mod-table is-sortable" style="font-size:.82rem;">
                        <caption class="visually-hidden">All-station employee training qualification summary and nearest expiry</caption>
                        <thead>
                            <tr>
                                <th scope="col" data-sort>ID</th>
                                <th scope="col" data-sort>NAME</th>
                                <th scope="col" data-sort>DIVISION</th>
                                <th scope="col" data-sort>STATION</th>
                                <th scope="col" data-sort>COMPANY</th>
                                <th scope="col" data-sort>POSITION</th>
                                <th scope="col" data-sort>COURSE COVERAGE</th>
                                <th scope="col" data-sort>NEAREST EXPIRING COURSE</th>
                                <th scope="col" data-sort>ACTIVE / AVAILABLE TR SLOT</th>
                                <th scope="col" style="text-align:right;">ACTIONS</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($byNameRows as $empRow)
                                @php
                                    $tClass = $tierMap[$empRow['worst_tier']] ?? 'cbm-tier-safe';
                                    $pct = $empRow['total_courses'] > 0 ? round(($empRow['valid_count'] / $empRow['total_courses']) * 100) : 100;
                                @endphp
                                <tr wire:key="byemp-{{ $empRow['nik'] }}">
                                    <td><code>{{ $empRow['nik'] }}</code></td>
                                    <td><div style="font-weight:700;">{{ $empRow['name'] }}</div></td>
                                    <td>{{ $empRow['division_name'] ?: '-' }}</td>
                                    <td><span style="font-weight:700;color:var(--cbm-accent);">{{ $empRow['station'] ?: '-' }}</span></td>
                                    <td class="mod-subtitle">{{ $empRow['company'] ?: '-' }}</td>
                                    <td class="mod-subtitle">{{ $empRow['job_title'] ?: '-' }}</td>
                                    <td>
                                        <div style="display:inline-flex;align-items:center;gap:.3rem;white-space:nowrap;">
                                            <span><strong>{{ $empRow['valid_count'] }}/{{ $empRow['total_courses'] }}</strong> Valid ({{ $pct }}%)</span>
                                            @if(!empty($empRow['has_recurrent']))
                                                <span class="cbm-tier-badge cbm-tier-early_notice">Recurrent</span>
                                            @endif
                                            @if($empRow['expired_count'] > 0)<span class="cbm-tier-badge cbm-tier-expired">{{ $empRow['expired_count'] }} Exp</span>@endif
                                            @if($empRow['critical_count'] > 0)<span class="cbm-tier-badge cbm-tier-critical">{{ $empRow['critical_count'] }} &le;1m</span>@endif
                                            @if($empRow['attention_count'] > 0)<span class="cbm-tier-badge cbm-tier-attention">{{ $empRow['attention_count'] }} 2m</span>@endif
                                            @if($empRow['early_notice_count'] > 0)<span class="cbm-tier-badge cbm-tier-early_notice">{{ $empRow['early_notice_count'] }} 3m</span>@endif
                                        </div>
                                    </td>
                                    <td>
                                        @if($empRow['nearest_course_name'])
                                            <div style="display:inline-flex;align-items:center;gap:.35rem;white-space:nowrap;">
                                                <span style="font-weight:700;">{{ $empRow['nearest_course_name'] }}</span>
                                                <span class="cbm-tier-badge {{ $tClass }}">{{ $empRow['worst_meta']['label'] }}</span>
                                                <span class="mod-subtitle">{{ $empRow['nearest_expiry_label'] }} ({{ $empRow['worst_meta']['days_text'] }})</span>
                                            </div>
                                        @else
                                            <span class="cbm-tier-badge cbm-tier-safe">Safe — No Expiring Date</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($empRow['active_tr'])
                                            <div style="display:inline-flex;align-items:center;gap:.35rem;white-space:nowrap;">
                                                <span class="cbm-tier-badge cbm-tier-early_notice">{{ $empRow['active_tr']['request_no'] }} · {{ $empRow['active_tr']['status_label'] }}</span>
                                                <span class="mod-subtitle">{{ $empRow['active_tr']['date_label'] }}</span>
                                            </div>
                                        @elseif($empRow['recommended_session'])
                                            <div style="display:inline-flex;align-items:center;gap:.35rem;white-space:nowrap;">
                                                <span style="font-weight:700;color:#34d399;">Open: {{ $empRow['recommended_session']['session_code'] }}</span>
                                                <span class="mod-subtitle">{{ $empRow['recommended_session']['date_label'] }} ({{ $empRow['recommended_session']['remaining_seats'] }} seats)</span>
                                            </div>
                                        @else
                                            <span class="mod-subtitle">On-demand slot planner available</span>
                                        @endif
                                    </td>
                                    <td style="text-align:right;white-space:nowrap;">
                                        <div style="display:inline-flex;gap:.3rem;">
                                            <button type="button" wire:click="openDetail('{{ $empRow['nik'] }}')" class="wf-btn wf-btn-xs">Transcript</button>
                                            @if($canRequest)
                                                <button type="button" wire:click="openQuickSchedule('{{ $empRow['nik'] }}', {{ $empRow['nearest_course_id'] ?? 'null' }})" class="wf-btn wf-btn-xs wf-btn-primary">
                                                    Schedule TR
                                                </button>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="10" class="mod-subtitle" style="text-align:center;padding:1.5rem;">No employees match the current filters.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- Mobile Expandable Card Grid: By Employee Directory --}}
                <div class="mcard-mobile-list" aria-label="Kartu direktori training karyawan">
                    @forelse($byNameRows as $empRow)
                        @php
                            $tClass = $tierMap[$empRow['worst_tier']] ?? 'cbm-tier-safe';
                            $pct = $empRow['total_courses'] > 0 ? round(($empRow['valid_count'] / $empRow['total_courses']) * 100) : 100;
                            $rowTone = in_array($empRow['worst_tier'], ['expired', 'critical'], true)
                                ? 'danger'
                                : ($empRow['worst_tier'] === 'attention' ? 'warn' : ($empRow['worst_tier'] === 'early_notice' ? 'info' : 'ok'));
                        @endphp
                        <x-mobile.card wire:key="mcard-byemp-{{ $empRow['nik'] }}" :tone="$rowTone">
                            <x-slot:eyebrow>
                                <code>{{ $empRow['nik'] }}</code>
                                <span class="mcard-chip">{{ $empRow['station'] ?: '-' }}</span>
                                @if($empRow['company'])<span>{{ $empRow['company'] }}</span>@endif
                            </x-slot:eyebrow>
                            <x-slot:title>{{ $empRow['name'] }}</x-slot:title>
                            <x-slot:subtitle>{{ $empRow['division_name'] ?: '-' }} · {{ $empRow['job_title'] ?: '-' }}</x-slot:subtitle>
                            <x-slot:badge>
                                <span class="cbm-tier-badge {{ $tClass }}">{{ $empRow['worst_meta']['label'] }}</span>
                            </x-slot:badge>
                            <x-slot:summary>
                                <div class="mcard-stat">
                                    <span class="mcard-stat-k">Valid</span>
                                    <span class="mcard-stat-v">{{ $empRow['valid_count'] }}/{{ $empRow['total_courses'] }} ({{ $pct }}%)</span>
                                </div>
                                <div class="mcard-stat">
                                    <span class="mcard-stat-k">Terdekat</span>
                                    <span class="mcard-stat-v">{{ $empRow['nearest_expiry_label'] ?: 'Aman' }}</span>
                                </div>
                            </x-slot:summary>
                            <div class="mcard-dl">
                                <div class="mcard-kv mcard-dl-full">
                                    <span class="mcard-k">Modul Terdekat Expired</span>
                                    <span class="mcard-v">
                                        @if($empRow['nearest_course_name'])
                                            {{ $empRow['nearest_course_name'] }} · {{ $empRow['nearest_expiry_label'] }} ({{ $empRow['worst_meta']['days_text'] }})
                                        @else
                                            Semua Aman / Valid
                                        @endif
                                    </span>
                                </div>
                                <div class="mcard-kv mcard-dl-full">
                                    <span class="mcard-k">Slot / TR Aktif</span>
                                    <span class="mcard-v">
                                        @if($empRow['active_tr'])
                                            {{ $empRow['active_tr']['request_no'] }} · {{ $empRow['active_tr']['status_label'] }} ({{ $empRow['active_tr']['date_label'] }})
                                        @elseif($empRow['recommended_session'])
                                            Open: {{ $empRow['recommended_session']['session_code'] }} · {{ $empRow['recommended_session']['date_label'] }} ({{ $empRow['recommended_session']['remaining_seats'] }} kursi)
                                        @else
                                            On-demand slot planner available
                                        @endif
                                    </span>
                                </div>
                            </div>
                            <x-slot:actions>
                                <button type="button" wire:click="openDetail('{{ $empRow['nik'] }}')" class="wf-btn wf-btn-xs">Transcript</button>
                                @if($canRequest)
                                    <button type="button" wire:click="openQuickSchedule('{{ $empRow['nik'] }}', {{ $empRow['nearest_course_id'] ?? 'null' }})" class="wf-btn wf-btn-xs wf-btn-primary">Schedule TR</button>
                                @endif
                            </x-slot:actions>
                        </x-mobile.card>
                    @empty
                        <div class="mcard-empty">Tidak ada karyawan yang sesuai filter saat ini.</div>
                    @endforelse
                </div>

            {{-- TAB VIEW C: SUMMARY & QUALIFICATION PIVOT --}}
            @elseif($tab === 'pivot' && $pivots)
                <div class="cbm-lazy-panel" style="padding:1.15rem;display:flex;flex-direction:column;gap:1.4rem;">
                    <div style="background:var(--cbm-card-bg);border:1px solid var(--cbm-card-border);border-radius:10px;padding:1rem 1.25rem;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:.8rem;">
                        <div>
                            <div style="font-size:1.08rem;font-weight:700;color:var(--cbm-text-heading);">
                                Personnel Qualification Pivot
                            </div>
                            <div style="font-size:.82rem;color:var(--cbm-text-muted);margin-top:2px;">
                                Certification compliance, recurrent status, and training queue analysis across all stations, qualification categories, and divisions.
                            </div>
                        </div>
                        <div style="display:flex;align-items:center;gap:.55rem;">
                            <button type="button" wire:click="exportExcel" class="wf-btn wf-btn-success">Download Excel Pivot</button>
                            <button type="button" wire:click="setTab('matrix')" class="wf-btn">Open Matrix List</button>
                        </div>
                    </div>

                    {{-- Pivot 1: Station --}}
                    <div>
                        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:.6rem;flex-wrap:wrap;gap:.5rem;">
                            <div>
                                <div style="font-size:1rem;font-weight:700;">Pivot 1: Qualification per Station</div>
                                <div class="mod-subtitle">Click a station name or status count to filter certificate records directly.</div>
                            </div>
                            <span class="mod-subtitle" style="font-weight:700;">{{ count($pivots['stations']) }} Stations Registered</span>
                        </div>

                        <div class="mod-table-wrap cbm-table-scroll mcard-desktop-table" tabindex="0" role="region" aria-label="Qualification per station pivot">
                            <table class="mod-table is-sortable" style="font-size:.82rem;">
                                <caption class="visually-hidden">Training qualification compliance pivot per station</caption>
                                <thead>
                                    <tr>
                                        <th scope="col" data-sort style="width:18%;">STATION</th>
                                        <th scope="col" data-sort style="text-align:right;">VALID</th>
                                        <th scope="col" data-sort style="text-align:right;">EXPIRING (&le;3M)</th>
                                        <th scope="col" data-sort style="text-align:right;">EXPIRED</th>
                                        <th scope="col" data-sort style="text-align:right;">SCHEDULED</th>
                                        <th scope="col" data-sort style="text-align:right;">UNSCHEDULED</th>
                                        <th scope="col" data-sort style="text-align:right;font-weight:700;">TOTAL RECORDS</th>
                                        <th scope="col" data-sort style="text-align:right;">COMPLIANCE %</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($pivots['stations'] as $stnName => $stn)
                                        @php
                                            $pRate = $stn['compliance'];
                                            $pColor = $pRate >= 95 ? '#3A4EFB' : ($pRate >= 85 ? '#33A4FA' : '#252943');
                                            $clickStn = in_array($stnName, ['Unassigned', 'Tanpa Station'], true) ? '' : $stnName;
                                        @endphp
                                        <tr>
                                            <td>
                                                <button type="button" wire:click="setStation('{{ $clickStn }}'); setTab('matrix')" style="background:none;border:none;padding:0;font-weight:700;color:var(--cbm-accent);cursor:pointer;">
                                                    {{ $stnName }}
                                                </button>
                                            </td>
                                            <td style="text-align:right;font-weight:600;color:#3A4EFB;">{{ number_format($stn['valid']) }}</td>
                                            <td style="text-align:right;font-weight:600;color:#33A4FA;">
                                                @if($stn['expiring_soon'] > 0)
                                                    <button type="button" wire:click="setStation('{{ $clickStn }}'); setTab('recurrent'); $set('statusFilter','expiring_soon')" style="background:none;border:none;padding:0;color:#33A4FA;cursor:pointer;font-weight:700;text-decoration:underline;">
                                                        {{ number_format($stn['expiring_soon']) }}
                                                    </button>
                                                @else
                                                    0
                                                @endif
                                            </td>
                                            <td style="text-align:right;font-weight:600;color:#252943;">
                                                @if($stn['expired'] > 0)
                                                    <button type="button" wire:click="setStation('{{ $clickStn }}'); setTab('recurrent'); $set('statusFilter','expired')" style="background:none;border:none;padding:0;color:#252943;cursor:pointer;font-weight:700;text-decoration:underline;">
                                                        {{ number_format($stn['expired']) }}
                                                    </button>
                                                @else
                                                    0
                                                @endif
                                            </td>
                                            <td style="text-align:right;font-weight:600;color:#38bdf8;">{{ number_format($stn['scheduled']) }}</td>
                                            <td style="text-align:right;color:#94a3b8;">{{ number_format($stn['unscheduled']) }}</td>
                                            <td style="text-align:right;font-weight:700;">{{ number_format($stn['total']) }}</td>
                                            <td style="text-align:right;font-weight:700;color:{{ $pColor }};">{{ $pRate }}%</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                                <tfoot>
                                    @php $tot = $pivots['stationTotals']; @endphp
                                    <tr style="background:rgba(148,163,184,.08);font-weight:700;">
                                        <td>GRAND TOTAL</td>
                                        <td style="text-align:right;color:#3A4EFB;">{{ number_format($tot['valid']) }}</td>
                                        <td style="text-align:right;color:#33A4FA;">{{ number_format($tot['expiring_soon']) }}</td>
                                        <td style="text-align:right;color:#252943;">{{ number_format($tot['expired']) }}</td>
                                        <td style="text-align:right;color:#38bdf8;">{{ number_format($tot['scheduled']) }}</td>
                                        <td style="text-align:right;color:#94a3b8;">{{ number_format($tot['unscheduled']) }}</td>
                                        <td style="text-align:right;">{{ number_format($tot['total']) }}</td>
                                        <td style="text-align:right;">{{ $tot['compliance'] }}%</td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                        <div class="mcard-mobile-list mcard-compact" aria-label="Kartu pivot kualifikasi per station">
                            @foreach($pivots['stations'] as $stnName => $stn)
                                @php
                                    $pRate = $stn['compliance'];
                                    $pTone = $pRate >= 95 ? 'ok' : ($pRate >= 85 ? 'warn' : 'danger');
                                    $pColor = $pRate >= 95 ? '#3A4EFB' : ($pRate >= 85 ? '#33A4FA' : '#252943');
                                    $clickStn = in_array($stnName, ['Unassigned', 'Tanpa Station'], true) ? '' : $stnName;
                                @endphp
                                <x-mobile.card wire:key="mcard-piv-stn-{{ md5($stnName) }}" :tone="$pTone">
                                    <x-slot:eyebrow>
                                        <span class="mcard-chip">Station</span>
                                        <span>Total {{ number_format($stn['total']) }} sertifikat</span>
                                    </x-slot:eyebrow>
                                    <x-slot:title>{{ $stnName }}</x-slot:title>
                                    <x-slot:badge>
                                        <span style="font-size:.82rem;font-weight:800;color:{{ $pColor }};">{{ $pRate }}%</span>
                                    </x-slot:badge>
                                    <x-slot:summary>
                                        <div class="mcard-stat"><span class="mcard-stat-k">Valid</span><span class="mcard-stat-v" style="color:#3A4EFB;">{{ number_format($stn['valid']) }}</span></div>
                                        <div class="mcard-stat"><span class="mcard-stat-k">Expiring</span><span class="mcard-stat-v" style="color:#33A4FA;">{{ number_format($stn['expiring_soon']) }}</span></div>
                                        <div class="mcard-stat"><span class="mcard-stat-k">Expired</span><span class="mcard-stat-v" style="color:#252943;">{{ number_format($stn['expired']) }}</span></div>
                                    </x-slot:summary>
                                    <div class="mcard-dl">
                                        <div class="mcard-kv"><span class="mcard-k">Scheduled</span><span class="mcard-v" style="color:#38bdf8;">{{ number_format($stn['scheduled']) }}</span></div>
                                        <div class="mcard-kv"><span class="mcard-k">Unscheduled</span><span class="mcard-v">{{ number_format($stn['unscheduled']) }}</span></div>
                                    </div>
                                    <x-slot:actions>
                                        <button type="button" wire:click="setStation('{{ $clickStn }}'); setTab('matrix')" class="wf-btn wf-btn-xs">Lihat Matrix</button>
                                        @if($stn['expiring_soon'] > 0)
                                            <button type="button" wire:click="setStation('{{ $clickStn }}'); setTab('recurrent'); $set('statusFilter','expiring_soon')" class="wf-btn wf-btn-xs" style="color:#33A4FA;">Expiring ({{ number_format($stn['expiring_soon']) }})</button>
                                        @endif
                                        @if($stn['expired'] > 0)
                                            <button type="button" wire:click="setStation('{{ $clickStn }}'); setTab('recurrent'); $set('statusFilter','expired')" class="wf-btn wf-btn-xs" style="color:#252943;">Expired ({{ number_format($stn['expired']) }})</button>
                                        @endif
                                    </x-slot:actions>
                                </x-mobile.card>
                            @endforeach
                        </div>
                    </div>

                    {{-- Pivot 2 & 3 --}}
                    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%, 26rem),1fr));gap:1.15rem;">
                        <div>
                            <div style="margin-bottom:.6rem;">
                                <div style="font-size:1rem;font-weight:700;">Pivot 2: Qualification Group</div>
                                <div class="mod-subtitle">Mandatory Training, Type Rating &amp; Systems, and Additional Training</div>
                            </div>
                            <div class="mod-table-wrap cbm-table-scroll mcard-desktop-table" tabindex="0" role="region" aria-label="Qualification group pivot">
                                <table class="mod-table" style="font-size:.81rem;">
                                    <caption class="visually-hidden">Training qualification compliance pivot per category</caption>
                                    <thead>
                                        <tr>
                                            <th scope="col">CATEGORY</th>
                                            <th scope="col" style="text-align:right;color:#3A4EFB;">VALID</th>
                                            <th scope="col" style="text-align:right;color:#33A4FA;">EXPIRING</th>
                                            <th scope="col" style="text-align:right;color:#252943;">EXPIRED</th>
                                            <th scope="col" style="text-align:right;color:#38bdf8;">SCHED</th>
                                            <th scope="col" style="text-align:right;color:#94a3b8;">UNSCHED</th>
                                            <th scope="col" style="text-align:right;">TOTAL</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($pivots['categories'] as $catName => $cat)
                                            @php $clickCat = in_array($catName, ['Other', 'Lainnya'], true) ? '' : $catName; @endphp
                                            <tr>
                                                <td>
                                                    <button type="button" wire:click="setCategory('{{ $clickCat }}'); setTab('matrix')" style="background:none;border:none;padding:0;font-weight:700;color:var(--cbm-accent);cursor:pointer;">
                                                        {{ $catName }}
                                                    </button>
                                                </td>
                                                <td style="text-align:right;color:#3A4EFB;font-weight:600;">{{ number_format($cat['valid']) }}</td>
                                                <td style="text-align:right;color:#33A4FA;font-weight:600;">{{ number_format($cat['expiring_soon']) }}</td>
                                                <td style="text-align:right;color:#252943;font-weight:600;">{{ number_format($cat['expired']) }}</td>
                                                <td style="text-align:right;color:#38bdf8;font-weight:600;">{{ number_format($cat['scheduled']) }}</td>
                                                <td style="text-align:right;color:#94a3b8;">{{ number_format($cat['unscheduled']) }}</td>
                                                <td style="text-align:right;font-weight:700;">{{ number_format($cat['total']) }} <div class="mod-subtitle">{{ $cat['compliance'] }}%</div></td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                            <div class="mcard-mobile-list mcard-compact" aria-label="Kartu pivot grup kualifikasi">
                                @foreach($pivots['categories'] as $catName => $cat)
                                    @php $clickCat = in_array($catName, ['Other', 'Lainnya'], true) ? '' : $catName; @endphp
                                    <x-mobile.card wire:key="mcard-piv-cat-{{ md5($catName) }}" :tone="$cat['expired'] > 0 ? 'danger' : 'ok'">
                                        <x-slot:eyebrow><span class="mcard-chip">Category</span><span>{{ number_format($cat['total']) }} total</span></x-slot:eyebrow>
                                        <x-slot:title>{{ $catName }}</x-slot:title>
                                        <x-slot:badge><strong style="font-size:.82rem;">{{ $cat['compliance'] }}%</strong></x-slot:badge>
                                        <x-slot:summary>
                                            <div class="mcard-stat"><span class="mcard-stat-k">Valid</span><span class="mcard-stat-v" style="color:#3A4EFB;">{{ number_format($cat['valid']) }}</span></div>
                                            <div class="mcard-stat"><span class="mcard-stat-k">Expiring</span><span class="mcard-stat-v" style="color:#33A4FA;">{{ number_format($cat['expiring_soon']) }}</span></div>
                                            <div class="mcard-stat"><span class="mcard-stat-k">Expired</span><span class="mcard-stat-v" style="color:#252943;">{{ number_format($cat['expired']) }}</span></div>
                                        </x-slot:summary>
                                        <div class="mcard-dl">
                                            <div class="mcard-kv"><span class="mcard-k">Scheduled</span><span class="mcard-v" style="color:#38bdf8;">{{ number_format($cat['scheduled']) }}</span></div>
                                            <div class="mcard-kv"><span class="mcard-k">Unscheduled</span><span class="mcard-v">{{ number_format($cat['unscheduled']) }}</span></div>
                                        </div>
                                        <x-slot:actions>
                                            <button type="button" wire:click="setCategory('{{ $clickCat }}'); setTab('matrix')" class="wf-btn wf-btn-xs">Filter Matrix</button>
                                        </x-slot:actions>
                                    </x-mobile.card>
                                @endforeach
                            </div>
                        </div>

                        <div>
                            <div style="margin-bottom:.6rem;">
                                <div style="font-size:1rem;font-weight:700;">Pivot 3: Qualification per Division</div>
                                <div class="mod-subtitle">Qualification compliance broken down by organizational division</div>
                            </div>
                            <div class="mod-table-wrap cbm-table-scroll mcard-desktop-table" tabindex="0" role="region" aria-label="Qualification per division pivot">
                                <table class="mod-table" style="font-size:.81rem;">
                                    <caption class="visually-hidden">Training qualification compliance pivot per division</caption>
                                    <thead>
                                        <tr>
                                            <th scope="col">DIVISION</th>
                                            <th scope="col" style="text-align:right;color:#3A4EFB;">VALID</th>
                                            <th scope="col" style="text-align:right;color:#33A4FA;">EXPIRING</th>
                                            <th scope="col" style="text-align:right;color:#252943;">EXPIRED</th>
                                            <th scope="col" style="text-align:right;color:#38bdf8;">SCHED</th>
                                            <th scope="col" style="text-align:right;color:#94a3b8;">UNSCHED</th>
                                            <th scope="col" style="text-align:right;">TOTAL</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($pivots['divisions'] as $dName => $div)
                                            <tr>
                                                <td>
                                                    <button type="button" wire:click="setDivision('{{ $dName }}'); setTab('matrix')" style="background:none;border:none;padding:0;font-weight:700;color:var(--cbm-accent);cursor:pointer;">
                                                        {{ $dName }}
                                                    </button>
                                                </td>
                                                <td style="text-align:right;color:#3A4EFB;font-weight:600;">{{ number_format($div['valid']) }}</td>
                                                <td style="text-align:right;color:#33A4FA;font-weight:600;">{{ number_format($div['expiring_soon']) }}</td>
                                                <td style="text-align:right;color:#252943;font-weight:600;">{{ number_format($div['expired']) }}</td>
                                                <td style="text-align:right;color:#38bdf8;font-weight:600;">{{ number_format($div['scheduled']) }}</td>
                                                <td style="text-align:right;color:#94a3b8;">{{ number_format($div['unscheduled']) }}</td>
                                                <td style="text-align:right;font-weight:700;">{{ number_format($div['total']) }} <div class="mod-subtitle">{{ $div['compliance'] }}%</div></td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                            <div class="mcard-mobile-list mcard-compact" aria-label="Kartu pivot kualifikasi per divisi">
                                @foreach($pivots['divisions'] as $dName => $div)
                                    <x-mobile.card wire:key="mcard-piv-div-{{ md5($dName) }}" :tone="$div['expired'] > 0 ? 'danger' : 'ok'">
                                        <x-slot:eyebrow><span class="mcard-chip">Division</span><span>{{ number_format($div['total']) }} total</span></x-slot:eyebrow>
                                        <x-slot:title>{{ $dName }}</x-slot:title>
                                        <x-slot:badge><strong style="font-size:.82rem;">{{ $div['compliance'] }}%</strong></x-slot:badge>
                                        <x-slot:summary>
                                            <div class="mcard-stat"><span class="mcard-stat-k">Valid</span><span class="mcard-stat-v" style="color:#3A4EFB;">{{ number_format($div['valid']) }}</span></div>
                                            <div class="mcard-stat"><span class="mcard-stat-k">Expiring</span><span class="mcard-stat-v" style="color:#33A4FA;">{{ number_format($div['expiring_soon']) }}</span></div>
                                            <div class="mcard-stat"><span class="mcard-stat-k">Expired</span><span class="mcard-stat-v" style="color:#252943;">{{ number_format($div['expired']) }}</span></div>
                                        </x-slot:summary>
                                        <div class="mcard-dl">
                                            <div class="mcard-kv"><span class="mcard-k">Scheduled</span><span class="mcard-v" style="color:#38bdf8;">{{ number_format($div['scheduled']) }}</span></div>
                                            <div class="mcard-kv"><span class="mcard-k">Unscheduled</span><span class="mcard-v">{{ number_format($div['unscheduled']) }}</span></div>
                                        </div>
                                        <x-slot:actions>
                                            <button type="button" wire:click="setDivision('{{ $dName }}'); setTab('matrix')" class="wf-btn wf-btn-xs">Filter Matrix</button>
                                        </x-slot:actions>
                                    </x-mobile.card>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    {{-- Pivot 4: Rekap Tahunan Expire & Prediksi (2024-2030) --}}
                    @if(!empty($pivots['annualForecast']['courses']))
                        <div style="margin-top:.8rem;">
                            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:.6rem;flex-wrap:wrap;gap:.5rem;">
                                <div>
                                    <div style="font-size:1rem;font-weight:700;">Pivot 4: Rekap Tahunan Expire &amp; Proyeksi Prediksi (2024–2030)</div>
                                    <div class="mod-subtitle">
                                        Proyeksi jumlah personel jatuh tempo per tahun berdasarkan database master (rincian: CBM · AIEC BAT · AIEC AAS).
                                    </div>
                                </div>
                                <span class="cbm-badge" style="background:rgba(56,189,248,.12);color:#38bdf8;border:1px solid rgba(56,189,248,.3);font-size:.78rem;font-weight:700;">
                                    Live Forecasting Engine
                                </span>
                            </div>

                            <div class="mod-table-wrap cbm-table-scroll mcard-desktop-table" tabindex="0" role="region" aria-label="Rekap Tahunan Expire pivot">
                                <table class="mod-table is-sortable" style="font-size:.82rem;">
                                    <caption class="visually-hidden">Rekap tahunan expire dan prediksi</caption>
                                    <thead>
                                        <tr>
                                            <th scope="col" style="min-width:14rem;">TRAINING COURSE</th>
                                            @foreach($pivots['annualForecast']['years'] as $yr)
                                                <th scope="col" style="text-align:right;min-width:6.2rem;">
                                                    {{ $yr }}
                                                    <div style="font-size:.68rem;font-weight:500;color:var(--cbm-text-muted);">CBM · BAT · AAS</div>
                                                </th>
                                            @endforeach
                                            <th scope="col" style="text-align:right;font-weight:700;color:var(--cbm-accent);">TOTAL</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($pivots['annualForecast']['courses'] as $cName => $cData)
                                            @php
                                                $rowTotal = 0;
                                            @endphp
                                            <tr>
                                                <td style="font-weight:700;color:#fff;">
                                                    {{ $cName }}
                                                </td>
                                                @foreach($pivots['annualForecast']['years'] as $yr)
                                                    @php
                                                        $cell = $cData['forecast'][$yr] ?? ['CBM' => 0, 'AIEC_BAT' => 0, 'AIEC' => 0, 'TOTAL' => 0];
                                                        $tot = $cell['TOTAL'];
                                                        $rowTotal += $tot;
                                                    @endphp
                                                    <td style="text-align:right;">
                                                        @if($tot > 0)
                                                            <div style="font-weight:700;color:{{ $yr <= (int)date('Y') ? '#252943' : ($yr == (int)date('Y') + 1 ? '#33A4FA' : '#38bdf8') }};">
                                                                {{ number_format($tot) }}
                                                            </div>
                                                            <div style="font-size:.7rem;color:var(--cbm-text-muted);">
                                                                {{ $cell['CBM'] }} · {{ $cell['AIEC_BAT'] }} · {{ $cell['AIEC'] }}
                                                            </div>
                                                        @else
                                                            <span style="color:var(--cbm-text-muted);opacity:.5;">-</span>
                                                        @endif
                                                    </td>
                                                @endforeach
                                                <td style="text-align:right;font-weight:800;color:var(--cbm-accent);">
                                                    {{ number_format($rowTotal) }}
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                    <tfoot>
                                        <tr style="background:rgba(15,23,42,.65);font-weight:700;border-top:2px solid rgba(255,255,255,.1);">
                                            <td>TOTAL PER TAHUN</td>
                                            @php $grandTotal = 0; @endphp
                                            @foreach($pivots['annualForecast']['years'] as $yr)
                                                @php
                                                    $yrTot = ($pivots['annualForecast']['totals'][$yr]['CBM'] ?? 0)
                                                        + ($pivots['annualForecast']['totals'][$yr]['AIEC_BAT'] ?? 0)
                                                        + ($pivots['annualForecast']['totals'][$yr]['AIEC'] ?? 0);
                                                    $grandTotal += $yrTot;
                                                @endphp
                                                <td style="text-align:right;color:#fff;">
                                                    <div>{{ number_format($yrTot) }}</div>
                                                    <div style="font-size:.7rem;color:var(--cbm-text-muted);font-weight:normal;">
                                                        {{ $pivots['annualForecast']['totals'][$yr]['CBM'] ?? 0 }} · {{ $pivots['annualForecast']['totals'][$yr]['AIEC_BAT'] ?? 0 }} · {{ $pivots['annualForecast']['totals'][$yr]['AIEC'] ?? 0 }}
                                                    </div>
                                                </td>
                                            @endforeach
                                            <td style="text-align:right;font-size:.92rem;color:var(--cbm-accent);">
                                                {{ number_format($grandTotal) }}
                                            </td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                            <div class="mcard-mobile-list mcard-compact" aria-label="Kartu proyeksi expire tahunan">
                                @foreach($pivots['annualForecast']['courses'] as $cName => $cData)
                                    @php
                                        $mRowTotal = 0;
                                        $mDueNow = 0;
                                        $curYr = (int) date('Y');
                                        foreach ($pivots['annualForecast']['years'] as $yr) {
                                            $cTot = $cData['forecast'][$yr]['TOTAL'] ?? 0;
                                            $mRowTotal += $cTot;
                                            if ($yr <= $curYr) {
                                                $mDueNow += $cTot;
                                            }
                                        }
                                    @endphp
                                    <x-mobile.card wire:key="mcard-piv-fc-{{ md5($cName) }}" :tone="$mDueNow > 0 ? 'danger' : 'info'">
                                        <x-slot:eyebrow><span class="mcard-chip">Forecast</span><span>CBM · BAT · AAS</span></x-slot:eyebrow>
                                        <x-slot:title>{{ $cName }}</x-slot:title>
                                        <x-slot:badge><strong style="color:var(--cbm-blue);">{{ number_format($mRowTotal) }}</strong></x-slot:badge>
                                        <x-slot:summary>
                                            <div class="mcard-stat"><span class="mcard-stat-k">&le; {{ $curYr }}</span><span class="mcard-stat-v" style="color:{{ $mDueNow > 0 ? '#252943' : 'var(--cbm-text)' }};">{{ number_format($mDueNow) }}</span></div>
                                            <div class="mcard-stat"><span class="mcard-stat-k">{{ $curYr + 1 }}</span><span class="mcard-stat-v" style="color:#33A4FA;">{{ number_format($cData['forecast'][$curYr + 1]['TOTAL'] ?? 0) }}</span></div>
                                            <div class="mcard-stat"><span class="mcard-stat-k">Total</span><span class="mcard-stat-v">{{ number_format($mRowTotal) }}</span></div>
                                        </x-slot:summary>
                                        <div class="mcard-dl">
                                            @foreach($pivots['annualForecast']['years'] as $yr)
                                                @php $cell = $cData['forecast'][$yr] ?? ['CBM' => 0, 'AIEC_BAT' => 0, 'AIEC' => 0, 'TOTAL' => 0]; @endphp
                                                <div class="mcard-kv">
                                                    <span class="mcard-k">Tahun {{ $yr }}</span>
                                                    <span class="mcard-v">
                                                        <strong>{{ number_format($cell['TOTAL']) }}</strong>
                                                        <span style="font-size:.7rem;color:var(--cbm-text-muted);">({{ $cell['CBM'] }}·{{ $cell['AIEC_BAT'] }}·{{ $cell['AIEC'] }})</span>
                                                    </span>
                                                </div>
                                            @endforeach
                                        </div>
                                    </x-mobile.card>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    {{-- Pivot 5: CBM Training Plan 2027 --}}
                    @if(!empty($pivots['plan2027']))
                        <div style="margin-top:.8rem;">
                            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:.6rem;flex-wrap:wrap;gap:.5rem;">
                                <div>
                                    <div style="font-size:1rem;font-weight:700;">Pivot 5: CBM Training Plan 2027 (Rencana Bulanan)</div>
                                    <div class="mod-subtitle">
                                        Rencana kuota batch pelatihan per bulan sepanjang 2027 (Sumber: CBM_Training_Plan_2027.xlsx)
                                    </div>
                                </div>
                                <span class="cbm-badge" style="background:rgba(16,185,129,.12);color:#3A4EFB;border:1px solid rgba(16,185,129,.3);font-size:.78rem;font-weight:700;">
                                    Master Plan 2027
                                </span>
                            </div>

                            <div class="mod-table-wrap cbm-table-scroll mcard-desktop-table" tabindex="0" role="region" aria-label="CBM Training Plan 2027 pivot">
                                <table class="mod-table is-sortable" style="font-size:.8rem;">
                                    <caption class="visually-hidden">CBM Training Plan 2027</caption>
                                    <thead>
                                        <tr>
                                            <th scope="col" style="min-width:14rem;">TRAINING COURSE</th>
                                            @foreach(['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'] as $mon)
                                                <th scope="col" style="text-align:right;min-width:2.8rem;">{{ strtoupper($mon) }}</th>
                                            @endforeach
                                            <th scope="col" style="text-align:right;color:#3A4EFB;font-weight:700;">TOTAL PLAN</th>
                                            <th scope="col" style="text-align:right;color:var(--cbm-accent);font-weight:700;">TARGET</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($pivots['plan2027'] as $plan)
                                            <tr>
                                                <td style="font-weight:600;">{{ $plan['course'] }}</td>
                                                @foreach(['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'] as $mon)
                                                    @php $val = $plan['monthly'][$mon] ?? 0; @endphp
                                                    <td style="text-align:right;">
                                                        @if($val > 0)
                                                            <span style="font-weight:700;color:#38bdf8;">{{ $val }}</span>
                                                        @else
                                                            <span style="color:var(--cbm-text-muted);opacity:.4;">-</span>
                                                        @endif
                                                    </td>
                                                @endforeach
                                                <td style="text-align:right;font-weight:700;color:#3A4EFB;">
                                                    {{ number_format($plan['total_plan']) }}
                                                </td>
                                                <td style="text-align:right;font-weight:700;color:var(--cbm-accent);">
                                                    {{ number_format($plan['target']) }}
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                            <div class="mcard-mobile-list mcard-compact" aria-label="Kartu rencana training 2027">
                                @foreach($pivots['plan2027'] as $plan)
                                    <x-mobile.card wire:key="mcard-piv-p27-{{ md5($plan['course']) }}" tone="ok">
                                        <x-slot:eyebrow><span class="mcard-chip">Plan 2027</span></x-slot:eyebrow>
                                        <x-slot:title>{{ $plan['course'] }}</x-slot:title>
                                        <x-slot:summary>
                                            <div class="mcard-stat"><span class="mcard-stat-k">Total Plan</span><span class="mcard-stat-v" style="color:#3A4EFB;">{{ number_format($plan['total_plan']) }}</span></div>
                                            <div class="mcard-stat"><span class="mcard-stat-k">Target</span><span class="mcard-stat-v" style="color:var(--cbm-blue);">{{ number_format($plan['target']) }}</span></div>
                                        </x-slot:summary>
                                        <div class="mcard-dl">
                                            @foreach(['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'] as $mon)
                                                @php $val = $plan['monthly'][$mon] ?? 0; @endphp
                                                @if($val > 0)
                                                    <div class="mcard-kv"><span class="mcard-k">{{ $mon }} 2027</span><span class="mcard-v" style="color:#38bdf8;">{{ $val }}</span></div>
                                                @endif
                                            @endforeach
                                        </div>
                                    </x-mobile.card>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>

            {{-- TAB VIEW D: MATRIX LIST / RECURRENT WATCHLIST / QUEUE --}}
            @else
                <div style="display:flex;justify-content:space-between;align-items:center;margin:.65rem 1rem .35rem;flex-wrap:wrap;gap:.5rem;">
                    <div style="display:flex;align-items:center;gap:.35rem;background:var(--cbm-bg-subtle, rgba(37,41,67,.06));padding:.22rem;border-radius:.6rem;border:1px solid rgba(222,224,237,.35);">
                        <button type="button" wire:click="setViewMode('per_employee')" class="wf-btn wf-btn-xs" style="{{ $viewMode === 'per_employee' ? 'background:#33A4FA;color:#FFFFFF;border-color:#33A4FA;font-weight:700;' : 'background:transparent;color:var(--cbm-text-muted);border-color:transparent;' }}">
                            1 Baris per Karyawan — Rapi
                        </button>
                        <button type="button" wire:click="setViewMode('all_records')" class="wf-btn wf-btn-xs" style="{{ $viewMode === 'all_records' ? 'background:#33A4FA;color:#FFFFFF;border-color:#33A4FA;font-weight:700;' : 'background:transparent;color:var(--cbm-text-muted);border-color:transparent;' }}">
                            Semua Sertifikat — Detail
                        </button>
                    </div>
                    <div class="mod-subtitle" style="font-size:.76rem;">
                        @if($viewMode === 'per_employee')
                            Menampilkan 1 baris per karyawan dengan <strong>Training Terdekat</strong> diutamakan. Klik <strong>Rincian</strong> untuk melihat semua modul.
                        @else
                            Menampilkan seluruh riwayat sertifikat pelatihan per modul.
                        @endif
                    </div>
                </div>

                @if($canRequest && count($quickSelectedNiks) > 0)
                    <div style="margin:.5rem 1rem;padding:.65rem 1rem;border-radius:.85rem;background:var(--cbm-blue-card, #3F5FE0);color:#FFFFFF;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.5rem;">
                        <div style="font-size:.84rem;font-weight:700;">
                            {{ count($quickSelectedNiks) }} Peserta Dipilih ({{ implode(', ', array_slice($quickSelectedNiks, 0, 6)) }}{{ count($quickSelectedNiks) > 6 ? '...' : '' }})
                        </div>
                        <div style="display:flex;gap:.45rem;align-items:center;">
                            <button type="button" wire:click="openQuickSchedule('', null)" class="wf-btn wf-btn-xs" style="background:#E3FF3B;color:#17161B;border-color:transparent;font-weight:800;">
                                Ajukan Training Sekaligus ({{ count($quickSelectedNiks) }} Orang)
                            </button>
                            <button type="button" wire:click="clearQuickSelectedNiks" class="wf-btn wf-btn-xs" style="background:rgba(255,255,255,.18);color:#FFFFFF;border-color:transparent;">
                                Reset Pilihan
                            </button>
                        </div>
                    </div>
                @endif

                @if($viewMode === 'per_employee')
                    {{-- 1 ROW PER EMPLOYEE TABLE VIEW --}}
                    <div class="mod-table-wrap cbm-table-scroll mcard-desktop-table" tabindex="0" role="region" aria-label="Tabel pelatihan karyawan per baris">
                        <table class="mod-table mod-table-nosticky is-sortable">
                            <caption class="visually-hidden">Daftar training karyawan satu baris per orang dengan rincian accordion</caption>
                            <thead>
                                <tr>
                                    @if($canRequest)
                                        <th scope="col" style="width:2.2rem;text-align:center;">PILIH</th>
                                    @endif
                                    <th scope="col">ID</th>
                                    <th scope="col">NAMA KARYAWAN</th>
                                    <th scope="col">DIVISI</th>
                                    <th scope="col">STATION</th>
                                    <th scope="col">TOTAL TRAINING</th>
                                    <th scope="col">TRAINING TERDEKAT</th>
                                    <th scope="col">STATUS KUOTA</th>
                                    <th scope="col">STATUS</th>
                                    <th scope="col" style="text-align:right;">AKSI</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($employeeRecords as $emp)
                                    @php
                                        $empNikKey = strtoupper(trim((string) $emp['nik']));
                                        $isPicked = in_array($empNikKey, $quickSelectedNiks, true);
                                        $tCls = $tierMap[$emp['worst_tier']] ?? 'cbm-tier-safe';
                                    @endphp
                                    <tr wire:key="emprow-{{ $empNikKey }}" style="{{ $expandedNik === $empNikKey ? 'background:rgba(58,78,251,.04);' : '' }}">
                                        @if($canRequest)
                                            <td style="text-align:center;">
                                                <input type="checkbox" wire:click="toggleQuickNik('{{ $empNikKey }}')" @checked($isPicked) aria-label="Pilih {{ $emp['name'] }}">
                                            </td>
                                        @endif
                                        <td><code>{{ $emp['nik'] }}</code></td>
                                        <td>
                                            <div style="font-weight:700;color:var(--cbm-text);">{{ $emp['name'] }}</div>
                                            <div class="mod-subtitle" style="font-size:.72rem;">{{ $emp['job_title'] }} · {{ $emp['company'] }}</div>
                                        </td>
                                        <td>{{ $emp['division_name'] }}</td>
                                        <td><span style="font-weight:700;color:var(--cbm-accent);">{{ $emp['station'] }}</span></td>
                                        <td>
                                            <div style="display:inline-flex;align-items:center;gap:.3rem;white-space:nowrap;">
                                                <span><strong>{{ $emp['valid_count'] }}/{{ $emp['total_courses'] }}</strong> Valid</span>
                                                @if($emp['expired_count'] > 0)<span class="cbm-tier-badge cbm-tier-expired">{{ $emp['expired_count'] }} Exp</span>@endif
                                                @if($emp['critical_count'] > 0)<span class="cbm-tier-badge cbm-tier-critical">{{ $emp['critical_count'] }} &le;1Bln</span>@endif
                                                @if($emp['attention_count'] > 0)<span class="cbm-tier-badge cbm-tier-attention">{{ $emp['attention_count'] }} 2Bln</span>@endif
                                                @if($emp['early_notice_count'] > 0)<span class="cbm-tier-badge cbm-tier-early_notice">{{ $emp['early_notice_count'] }} 3Bln</span>@endif
                                            </div>
                                        </td>
                                        <td>
                                            @if($emp['nearest_course_name'])
                                                <div style="display:flex;flex-direction:column;gap:.12rem;">
                                                    <div style="font-weight:700;color:var(--cbm-text);">
                                                        {{ $emp['nearest_course_name'] }}
                                                    </div>
                                                    <div style="display:inline-flex;align-items:center;gap:.35rem;white-space:nowrap;">
                                                        @if($emp['nearest_expiry_label'])
                                                            <span style="font-size:.76rem;color:var(--cbm-text-muted);">{{ $emp['nearest_expiry_label'] }}</span>
                                                        @endif
                                                        <span class="cbm-tier-badge {{ $tCls }}" style="font-size:.68rem;padding:.08rem .35rem;">
                                                            {{ $emp['worst_meta']['label'] }} ({{ $emp['worst_meta']['days_text'] }})
                                                        </span>
                                                    </div>
                                                </div>
                                            @else
                                                <span class="cbm-tier-badge cbm-tier-safe">Semua Aman / Valid</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if($emp['recommended_session'])
                                                <div style="display:flex;flex-direction:column;gap:.1rem;">
                                                    <span class="cbm-tier-badge cbm-tier-safe">
                                                        Batch {{ $emp['recommended_session']['session_code'] }} ({{ $emp['recommended_session']['remaining_seats'] }} Kursi)
                                                    </span>
                                                    <span class="mod-subtitle" style="font-size:.71rem;">{{ $emp['recommended_session']['date_label'] }} ({{ $emp['recommended_session']['host_station'] }})</span>
                                                </div>
                                            @elseif($emp['active_tr'])
                                                <div style="display:flex;flex-direction:column;gap:.1rem;">
                                                    <span class="cbm-tier-badge cbm-tier-early_notice">{{ $emp['active_tr']['request_no'] }} · {{ $emp['active_tr']['status_label'] }}</span>
                                                    <span class="mod-subtitle" style="font-size:.71rem;">{{ $emp['active_tr']['date_label'] }}</span>
                                                </div>
                                            @else
                                                <span class="cbm-tier-badge cbm-tier-safe">Kuota Tersedia</span>
                                            @endif
                                        </td>
                                        <td>
                                            <span class="cbm-tier-badge {{ $tCls }}">{{ $emp['worst_meta']['label'] }}</span>
                                        </td>
                                        <td style="text-align:right;white-space:nowrap;">
                                            <div style="display:inline-flex;gap:.28rem;">
                                                <button type="button" wire:click="toggleExpandNik('{{ $empNikKey }}')" class="wf-btn wf-btn-xs" style="{{ $expandedNik === $empNikKey ? 'background:#33A4FA;color:#FFFFFF;border-color:#33A4FA;' : '' }}" title="Lihat semua modul training">
                                                    {{ $expandedNik === $empNikKey ? 'Tutup' : 'Rincian ('.$emp['total_courses'].')' }}
                                                </button>
                                                @if($canRequest)
                                                    <button type="button" wire:click="openQuickSchedule('{{ $empNikKey }}', {{ $emp['nearest_course_id'] ?? 'null' }})" class="wf-btn wf-btn-xs wf-btn-primary" title="Ajukan training untuk karyawan ini">
                                                        Ajukan Training
                                                    </button>
                                                @endif
                                                <button type="button" wire:click="openDetail('{{ $empNikKey }}')" class="wf-btn wf-btn-xs" title="Lihat transkrip">
                                                    Transkrip
                                                </button>
                                            </div>
                                        </td>
                                    </tr>

                                    {{-- Sub-table accordion: Rincian Seluruh Modul Karyawan --}}
                                    @if($expandedNik === $empNikKey)
                                        <tr wire:key="subacc-{{ $empNikKey }}" style="background:rgba(58,78,251,.02);">
                                            <td colspan="{{ $canRequest ? '10' : '9' }}" style="padding:.75rem 1rem 1rem;">
                                                <div style="background:var(--cbm-card-bg, #ffffff);border:1px solid rgba(222,224,237,.45);border-radius:.75rem;padding:.9rem;box-shadow:0 3px 12px rgba(37,41,67,.04);">
                                                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:.65rem;flex-wrap:wrap;gap:.5rem;">
                                                        <div>
                                                            <strong style="font-size:.88rem;color:var(--cbm-text);">Rincian Seluruh Modul Training: {{ $emp['name'] }} ({{ $emp['nik'] }})</strong>
                                                            <div class="mod-subtitle" style="font-size:.74rem;margin-top:2px;">
                                                                Total {{ count($expandedTrainings) }} modul · {{ $emp['valid_count'] }} Valid · {{ $emp['expired_count'] }} Expired · {{ $emp['critical_count'] + $emp['attention_count'] + $emp['early_notice_count'] }} Mendekati Expired
                                                            </div>
                                                        </div>
                                                        <button type="button" wire:click="toggleExpandNik('{{ $empNikKey }}')" class="wf-btn wf-btn-xs" style="font-size:.72rem;">
                                                            Tutup Rincian &times;
                                                        </button>
                                                    </div>

                                                    <div class="mod-table-wrap" style="border:1px solid rgba(222,224,237,.35);border-radius:.5rem;overflow:hidden;">
                                                        <table class="mod-table" style="font-size:.78rem;margin:0;">
                                                            <thead>
                                                                <tr style="background:rgba(58,78,251,.05);">
                                                                    <th scope="col">MODUL TRAINING</th>
                                                                    <th scope="col">KATEGORI</th>
                                                                    <th scope="col">NO. LISENSI / SERTIFIKAT</th>
                                                                    <th scope="col">TANGGAL EXPIRED</th>
                                                                    <th scope="col">STATUS</th>
                                                                    <th scope="col" style="text-align:right;">AKSI</th>
                                                                </tr>
                                                            </thead>
                                                            <tbody>
                                                                @forelse($expandedTrainings as $t)
                                                                    @php
                                                                        $tCfg = $statusBadge[$t->status] ?? $statusBadge['valid'];
                                                                        $tTier = $t->attentionTier();
                                                                        $tDays = $t->daysRemaining();
                                                                        $tMeta = \App\Support\ExpiryStatus::tierMeta($tTier, $tDays);
                                                                        $tCls = $tierMap[$tTier] ?? 'cbm-tier-safe';
                                                                    @endphp
                                                                    <tr wire:key="subt-{{ $t->id }}">
                                                                        <td>
                                                                            <div style="display:inline-flex;align-items:center;gap:.35rem;white-space:nowrap;">
                                                                                <strong>{{ $t->course_name }}</strong>
                                                                                <span class="cbm-tier-badge {{ $t->phaseLabel() === 'Recurrent' ? 'cbm-tier-early_notice' : 'cbm-tier-none' }}" style="font-size:.65rem;padding:.08rem .35rem;">
                                                                                    {{ $t->phaseLabel() }}@if($t->completion_count >= 2) (x{{ $t->completion_count }})@endif
                                                                                </span>
                                                                            </div>
                                                                        </td>
                                                                        <td class="mod-subtitle">{{ $t->category ?: '-' }}</td>
                                                                        <td><code>{{ $t->certificate_no ?: '-' }}</code></td>
                                                                        <td style="white-space:nowrap;">
                                                                            @if($t->expiry_date)
                                                                                <strong>{{ $t->expiry_date->format('d M Y') }}</strong>
                                                                                <span class="mod-subtitle" style="font-size:.72rem;">({{ $tMeta['days_text'] }})</span>
                                                                            @else
                                                                                <span class="mod-subtitle">Seumur Hidup</span>
                                                                            @endif
                                                                        </td>
                                                                        <td>
                                                                            <div style="display:inline-flex;align-items:center;gap:.3rem;white-space:nowrap;">
                                                                                @if($t->expiry_date && $tTier !== 'safe')
                                                                                    <span class="cbm-tier-badge {{ $tCls }}">{{ $tMeta['label'] }}</span>
                                                                                @else
                                                                                    <span class="cbm-tier-badge {{ $tCfg['class'] }}">{{ $tCfg['label'] }}</span>
                                                                                @endif
                                                                                @if($t->schedule_status)
                                                                                    <span class="mod-subtitle" style="font-size:.68rem;">{{ $t->schedule_status }}</span>
                                                                                @endif
                                                                            </div>
                                                                        </td>
                                                                        <td style="text-align:right;white-space:nowrap;">
                                                                            <div style="display:inline-flex;gap:.25rem;">
                                                                                @if($canRequest)
                                                                                    <button type="button" wire:click="openQuickSchedule('{{ $empNikKey }}', {{ $t->training_course_id ?? 'null' }})" class="wf-btn wf-btn-xs wf-btn-primary" title="Ajukan modul ini">
                                                                                        Ajukan Modul Ini
                                                                                    </button>
                                                                                @endif
                                                                                @if($canManage || $canApprove)
                                                                                    <button type="button" wire:click="openEditCertModal({{ $t->id }})" class="wf-btn wf-btn-xs" title="Update sertifikat">
                                                                                        Update
                                                                                    </button>
                                                                                @endif
                                                                            </div>
                                                                        </td>
                                                                    </tr>
                                                                @empty
                                                                    <tr>
                                                                        <td colspan="6" style="text-align:center;padding:1.2rem;" class="mod-subtitle">
                                                                            Tidak ada catatan modul untuk karyawan ini.
                                                                        </td>
                                                                    </tr>
                                                                @endforelse
                                                            </tbody>
                                                        </table>
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                    @endif
                                @empty
                                    <tr>
                                        <td colspan="{{ $canRequest ? '10' : '9' }}" style="text-align:center;padding:2.2rem;color:var(--cbm-text-muted);">
                                            Tidak ada data karyawan yang sesuai filter atau pencarian saat ini.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    {{-- Mobile Expandable Card Grid: Per-Employee Training --}}
                    <div class="mcard-mobile-list" aria-label="Kartu training per karyawan">
                        @forelse($employeeRecords as $emp)
                            @php
                                $empNikKey = strtoupper(trim((string) $emp['nik']));
                                $isPicked = in_array($empNikKey, $quickSelectedNiks, true);
                                $tCls = $tierMap[$emp['worst_tier']] ?? 'cbm-tier-safe';
                                $empTrTone = in_array($emp['worst_tier'], ['expired', 'critical'], true)
                                    ? 'danger'
                                    : ($emp['worst_tier'] === 'attention' ? 'warn' : ($emp['worst_tier'] === 'early_notice' ? 'info' : 'ok'));
                            @endphp
                            <x-mobile.card wire:key="mcard-tremp-{{ $empNikKey }}" :tone="$empTrTone" :default-open="$expandedNik === $empNikKey">
                                @if($canRequest)
                                    <x-slot:leading>
                                        <input type="checkbox" wire:click="toggleQuickNik('{{ $empNikKey }}')" @checked($isPicked) aria-label="Pilih {{ $emp['name'] }}">
                                    </x-slot:leading>
                                @endif
                                <x-slot:eyebrow>
                                    <code>{{ $emp['nik'] }}</code>
                                    <span class="mcard-chip">{{ $emp['station'] }}</span>
                                    @if(!empty($emp['company']))<span>{{ $emp['company'] }}</span>@endif
                                </x-slot:eyebrow>
                                <x-slot:title>{{ $emp['name'] }}</x-slot:title>
                                <x-slot:subtitle>{{ $emp['division_name'] }} · {{ $emp['job_title'] }}</x-slot:subtitle>
                                <x-slot:badge>
                                    <span class="cbm-tier-badge {{ $tCls }}">{{ $emp['worst_meta']['label'] }}</span>
                                </x-slot:badge>
                                <x-slot:summary>
                                    <div class="mcard-stat">
                                        <span class="mcard-stat-k">Valid</span>
                                        <span class="mcard-stat-v">{{ $emp['valid_count'] }}/{{ $emp['total_courses'] }} Modul</span>
                                    </div>
                                    <div class="mcard-stat">
                                        <span class="mcard-stat-k">Terdekat</span>
                                        <span class="mcard-stat-v">{{ $emp['nearest_expiry_label'] ?: 'Aman' }}</span>
                                    </div>
                                </x-slot:summary>

                                <div class="mcard-dl">
                                    <div class="mcard-kv mcard-dl-full">
                                        <span class="mcard-k">Ringkasan Status Modul</span>
                                        <span class="mcard-v" style="display:flex;flex-wrap:wrap;gap:.3rem;align-items:center;">
                                            <strong>{{ $emp['valid_count'] }}/{{ $emp['total_courses'] }} Valid</strong>
                                            @if($emp['expired_count'] > 0)<span class="cbm-tier-badge cbm-tier-expired">{{ $emp['expired_count'] }} Exp</span>@endif
                                            @if($emp['critical_count'] > 0)<span class="cbm-tier-badge cbm-tier-critical">{{ $emp['critical_count'] }} &le;1Bln</span>@endif
                                            @if($emp['attention_count'] > 0)<span class="cbm-tier-badge cbm-tier-attention">{{ $emp['attention_count'] }} 2Bln</span>@endif
                                            @if($emp['early_notice_count'] > 0)<span class="cbm-tier-badge cbm-tier-early_notice">{{ $emp['early_notice_count'] }} 3Bln</span>@endif
                                        </span>
                                    </div>
                                    <div class="mcard-kv mcard-dl-full">
                                        <span class="mcard-k">Training Terdekat</span>
                                        <span class="mcard-v">
                                            @if($emp['nearest_course_name'])
                                                {{ $emp['nearest_course_name'] }}
                                                @if($emp['nearest_expiry_label'])
                                                    · {{ $emp['nearest_expiry_label'] }} ({{ $emp['worst_meta']['days_text'] }})
                                                @endif
                                            @else
                                                Semua Aman / Valid
                                            @endif
                                        </span>
                                    </div>
                                    <div class="mcard-kv mcard-dl-full">
                                        <span class="mcard-k">Status Kuota / Jadwal</span>
                                        <span class="mcard-v">
                                            @if($emp['recommended_session'])
                                                Batch {{ $emp['recommended_session']['session_code'] }} ({{ $emp['recommended_session']['remaining_seats'] }} Kursi) · {{ $emp['recommended_session']['date_label'] }} ({{ $emp['recommended_session']['host_station'] }})
                                            @elseif($emp['active_tr'])
                                                {{ $emp['active_tr']['request_no'] }} · {{ $emp['active_tr']['status_label'] }} ({{ $emp['active_tr']['date_label'] }})
                                            @else
                                                Kuota Tersedia
                                            @endif
                                        </span>
                                    </div>
                                </div>

                                @if($expandedNik === $empNikKey)
                                    <div class="mcard-sublist">
                                        <div style="font-size:.74rem;font-weight:800;color:var(--cbm-text-muted);text-transform:uppercase;letter-spacing:.04em;">
                                            Rincian Modul ({{ count($expandedTrainings) }})
                                        </div>
                                        @forelse($expandedTrainings as $t)
                                            @php
                                                $tCfg = $statusBadge[$t->status] ?? $statusBadge['valid'];
                                                $tTier = $t->attentionTier();
                                                $tDays = $t->daysRemaining();
                                                $tMeta = \App\Support\ExpiryStatus::tierMeta($tTier, $tDays);
                                                $tClsSub = $tierMap[$tTier] ?? 'cbm-tier-safe';
                                            @endphp
                                            <div wire:key="mcard-subt-{{ $t->id }}" class="mcard-subitem">
                                                <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:.5rem;">
                                                    <div style="font-weight:700;font-size:.82rem;color:var(--cbm-text);">
                                                        {{ $t->course_name }}
                                                        <span class="cbm-tier-badge {{ $t->phaseLabel() === 'Recurrent' ? 'cbm-tier-early_notice' : 'cbm-tier-none' }}" style="font-size:.64rem;padding:.05rem .35rem;">
                                                            {{ $t->phaseLabel() }}@if($t->completion_count >= 2) (x{{ $t->completion_count }})@endif
                                                        </span>
                                                    </div>
                                                    @if($t->expiry_date && $tTier !== 'safe')
                                                        <span class="cbm-tier-badge {{ $tClsSub }}">{{ $tMeta['label'] }}</span>
                                                    @else
                                                        <span class="cbm-tier-badge {{ $tCfg['class'] }}">{{ $tCfg['label'] }}</span>
                                                    @endif
                                                </div>
                                                <div style="font-size:.75rem;color:var(--cbm-text-muted);">
                                                    {{ $t->category ?: '-' }} · Sertifikat: <code>{{ $t->certificate_no ?: '-' }}</code>
                                                </div>
                                                <div style="font-size:.76rem;font-weight:600;">
                                                    Expired:
                                                    @if($t->expiry_date)
                                                        {{ $t->expiry_date->format('d M Y') }} <span class="mod-subtitle">({{ $tMeta['days_text'] }})</span>
                                                    @else
                                                        Seumur Hidup
                                                    @endif
                                                </div>
                                                <div style="display:flex;gap:.35rem;flex-wrap:wrap;margin-top:.15rem;">
                                                    @if($canRequest)
                                                        <button type="button" wire:click="openQuickSchedule('{{ $empNikKey }}', {{ $t->training_course_id ?? 'null' }})" class="wf-btn wf-btn-xs wf-btn-primary">Ajukan Modul Ini</button>
                                                    @endif
                                                    @if($canManage || $canApprove)
                                                        <button type="button" wire:click="openEditCertModal({{ $t->id }})" class="wf-btn wf-btn-xs">Update</button>
                                                    @endif
                                                </div>
                                            </div>
                                        @empty
                                            <div class="mod-subtitle">Tidak ada catatan modul untuk karyawan ini.</div>
                                        @endforelse
                                    </div>
                                @endif

                                <x-slot:actions>
                                    <button type="button" wire:click="toggleExpandNik('{{ $empNikKey }}')" class="wf-btn wf-btn-xs">
                                        {{ $expandedNik === $empNikKey ? 'Tutup Rincian' : 'Rincian ('.$emp['total_courses'].')' }}
                                    </button>
                                    @if($canRequest)
                                        <button type="button" wire:click="openQuickSchedule('{{ $empNikKey }}', {{ $emp['nearest_course_id'] ?? 'null' }})" class="wf-btn wf-btn-xs wf-btn-primary">Ajukan Training</button>
                                    @endif
                                    <button type="button" wire:click="openDetail('{{ $empNikKey }}')" class="wf-btn wf-btn-xs">Transkrip</button>
                                </x-slot:actions>
                            </x-mobile.card>
                        @empty
                            <div class="mcard-empty">Tidak ada data karyawan yang sesuai filter atau pencarian saat ini.</div>
                        @endforelse
                    </div>

                    <div style="padding:.65rem 1rem;border-top:1px solid var(--cbm-border-subtle);font-size:.78rem;color:var(--cbm-text-muted);display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:.75rem;">
                        <span>Menampilkan {{ $employeeRecords->firstItem() ?? 0 }}–{{ $employeeRecords->lastItem() ?? 0 }} dari {{ number_format($employeeRecords->total()) }} karyawan</span>
                        @if($employeeRecords->hasPages())
                            <div class="mod-pagination" style="padding:0;border:0;">{{ $employeeRecords->links() }}</div>
                        @endif
                    </div>
                @else
                    {{-- FLAT ALL-RECORDS VIEW MODE --}}
                    <div class="mod-table-wrap cbm-table-scroll mcard-desktop-table" tabindex="0" role="region" aria-label="Training qualification records table">
                        <table class="mod-table mod-table-nosticky is-sortable">
                            <caption class="visually-hidden">Training qualification matrix, recurrent watchlist, and scheduled queue records</caption>
                            <thead>
                                <tr>
                                    @if($canRequest)
                                        <th scope="col" style="width:2.2rem;text-align:center;">PILIH</th>
                                    @endif
                                    <th scope="col">ID</th>
                                    <th scope="col">NAME</th>
                                    <th scope="col">DIVISION</th>
                                    <th scope="col">STATION</th>
                                    <th scope="col">COMPANY</th>
                                    <th scope="col" style="min-width:10rem;">POSITION</th>
                                    <th scope="col" style="min-width:14rem;">TRAINING COURSE</th>
                                    <th scope="col">MASA EXPIRED</th>
                                    <th scope="col">PREDIKSI HARUS TRAINING</th>
                                    <th scope="col">STATUS KUOTA</th>
                                    <th scope="col">STATUS</th>
                                    <th scope="col" style="text-align:right;">ACTIONS</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($records as $r)
                                    @php
                                        $cfg = $statusBadge[$r->status] ?? $statusBadge['valid'];
                                        $tier = $r->attentionTier();
                                        $daysRem = $r->daysRemaining();
                                        $tierMeta = \App\Support\ExpiryStatus::tierMeta($tier, $daysRem);
                                        $tierCls = $tierMap[$tier] ?? 'cbm-tier-safe';
                                        $recNikKey = strtoupper(trim((string) $r->employee_nik));
                                        $recDiv = $r->employee?->division?->name ?? ($recordProfiles[$recNikKey]['division'] ?? '-');
                                        $recPos = $r->job_title ?: ($r->employee?->position?->name ?? ($recordProfiles[$recNikKey]['position'] ?? '-'));
                                        $leadMo = max(1, (int) ($r->course?->renewal_lead_months ?: 3));
                                        $predDate = $r->target_next_date ?? ($r->expiry_date ? $r->expiry_date->copy()->subMonthsNoOverflow($leadMo) : null);
                                        $qInfo = $r->training_course_id ? ($courseQuotaMap[(int) $r->training_course_id] ?? null) : null;
                                        $isPicked = in_array($recNikKey, $quickSelectedNiks, true);
                                    @endphp
                                    <tr wire:key="rec-{{ $r->id }}">
                                        @if($canRequest)
                                            <td style="text-align:center;">
                                                <input type="checkbox" wire:click="toggleQuickNik('{{ $recNikKey }}')" @checked($isPicked) aria-label="Pilih {{ $r->employee_name }}">
                                            </td>
                                        @endif
                                        <td><code>{{ $r->employee_nik }}</code></td>
                                        <td><div style="font-weight:600;">{{ $r->employee_name }}</div></td>
                                        <td>{{ $recDiv }}</td>
                                        <td><span style="font-weight:700;color:var(--cbm-accent);">{{ $r->station ?: '-' }}</span></td>
                                        <td class="mod-subtitle">{{ $r->company ?: ($r->employee?->resolvedCompany() ?: '-') }}</td>
                                        <td class="mod-subtitle" style="font-size:.76rem;">{{ $recPos }}</td>
                                        <td>
                                            <div style="display:inline-flex;align-items:center;gap:.38rem;white-space:nowrap;">
                                                <span style="font-weight:600;">{{ $r->course_name }}</span>
                                                <span class="cbm-tier-badge {{ $r->phaseLabel() === 'Recurrent' ? 'cbm-tier-early_notice' : 'cbm-tier-none' }}" style="font-size:.66rem;padding:.1rem .42rem;">
                                                    {{ $r->phaseLabel() }}@if($r->completion_count >= 2) (x{{ $r->completion_count }})@endif
                                                </span>
                                            </div>
                                        </td>
                                        <td style="white-space:nowrap;">
                                            @if($r->expiry_date)
                                                <span style="font-size:.82rem;font-weight:700;">{{ $r->expiry_date->format('d M Y') }}</span>
                                                <span class="mod-subtitle" style="font-size:.73rem;">({{ $tierMeta['days_text'] }})</span>
                                            @else
                                                <span class="mod-subtitle">-</span>
                                            @endif
                                        </td>
                                        <td style="white-space:nowrap;">
                                            @if($predDate)
                                                <span style="font-size:.82rem;font-weight:700;">{{ $predDate->format('d M Y') }}</span>
                                                @if($predDate->lte(today()))
                                                    <span class="cbm-tier-badge cbm-tier-attention" style="margin-left:.25rem;">Waktunya Training</span>
                                                @endif
                                            @else
                                                <span class="mod-subtitle">Sesuai Kebutuhan</span>
                                            @endif
                                        </td>
                                        <td style="white-space:nowrap;">
                                            @if($qInfo)
                                                <span class="cbm-tier-badge {{ $qInfo['available'] ? 'cbm-tier-safe' : 'cbm-tier-expired' }}">
                                                    {{ $qInfo['available'] ? 'Kuota Tersedia ('.$qInfo['remaining'].'/'.$qInfo['capacity'].')' : 'Kuota Penuh' }}
                                                </span>
                                            @else
                                                <span class="cbm-tier-badge cbm-tier-safe">Kuota Tersedia</span>
                                            @endif
                                        </td>
                                        <td>
                                            <div style="display:inline-flex;align-items:center;gap:.35rem;white-space:nowrap;">
                                                @if($r->expiry_date && $tier !== 'safe')
                                                    <span class="cbm-tier-badge {{ $tierCls }}">{{ $tierMeta['label'] }}</span>
                                                @else
                                                    <span class="cbm-tier-badge {{ $cfg['class'] }}">{{ $cfg['label'] }}</span>
                                                @endif
                                                @if($r->schedule_status)
                                                    <span class="mod-subtitle" style="font-size:.7rem;">{{ $r->schedule_status }}</span>
                                                @endif
                                            </div>
                                        </td>
                                        <td style="text-align:right;white-space:nowrap;">
                                            <div style="display:inline-flex;gap:.28rem;">
                                                @if($canRequest)
                                                    <button type="button" wire:click="openQuickSchedule('{{ $r->employee_nik }}', {{ $r->training_course_id ?? 'null' }})" class="wf-btn wf-btn-xs wf-btn-primary" title="Ajukan Training (Bisa Pilih 4-5+ Orang)">
                                                        Ajukan Training
                                                    </button>
                                                @endif
                                                @if($canManage || $canApprove)
                                                    <button type="button" wire:click="openEditCertModal({{ $r->id }})" class="wf-btn wf-btn-xs" title="Update tanggal sertifikat / expired">
                                                        Update
                                                    </button>
                                                @endif
                                                <button type="button" wire:click="openDetail('{{ $r->employee_nik }}')" class="wf-btn wf-btn-xs" title="Lihat riwayat training">
                                                    View
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="13" style="text-align:center;padding:2.2rem;color:var(--cbm-text-muted);">
                                            No training qualification records match your current search or filter criteria.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    {{-- Mobile Expandable Card Grid: Flat All Training Records --}}
                    <div class="mcard-mobile-list" aria-label="Kartu data kualifikasi training">
                        @forelse($records as $r)
                            @php
                                $cfg = $statusBadge[$r->status] ?? $statusBadge['valid'];
                                $tier = $r->attentionTier();
                                $daysRem = $r->daysRemaining();
                                $tierMeta = \App\Support\ExpiryStatus::tierMeta($tier, $daysRem);
                                $tierCls = $tierMap[$tier] ?? 'cbm-tier-safe';
                                $recNikKey = strtoupper(trim((string) $r->employee_nik));
                                $recDiv = $r->employee?->division?->name ?? ($recordProfiles[$recNikKey]['division'] ?? '-');
                                $recPos = $r->job_title ?: ($r->employee?->position?->name ?? ($recordProfiles[$recNikKey]['position'] ?? '-'));
                                $leadMo = max(1, (int) ($r->course?->renewal_lead_months ?: 3));
                                $predDate = $r->target_next_date ?? ($r->expiry_date ? $r->expiry_date->copy()->subMonthsNoOverflow($leadMo) : null);
                                $qInfo = $r->training_course_id ? ($courseQuotaMap[(int) $r->training_course_id] ?? null) : null;
                                $isPicked = in_array($recNikKey, $quickSelectedNiks, true);
                                $recTone = in_array($tier, ['expired', 'critical'], true)
                                    ? 'danger'
                                    : ($tier === 'attention' ? 'warn' : ($tier === 'early_notice' ? 'info' : 'ok'));
                            @endphp
                            <x-mobile.card wire:key="mcard-trrec-{{ $r->id }}" :tone="$recTone">
                                @if($canRequest)
                                    <x-slot:leading>
                                        <input type="checkbox" wire:click="toggleQuickNik('{{ $recNikKey }}')" @checked($isPicked) aria-label="Pilih {{ $r->employee_name }}">
                                    </x-slot:leading>
                                @endif
                                <x-slot:eyebrow>
                                    <code>{{ $r->employee_nik }}</code>
                                    <span class="mcard-chip">{{ $r->station ?: '-' }}</span>
                                    <span class="cbm-tier-badge {{ $r->phaseLabel() === 'Recurrent' ? 'cbm-tier-early_notice' : 'cbm-tier-none' }}" style="font-size:.64rem;padding:.05rem .38rem;">
                                        {{ $r->phaseLabel() }}@if($r->completion_count >= 2) (x{{ $r->completion_count }})@endif
                                    </span>
                                </x-slot:eyebrow>
                                <x-slot:title>{{ $r->employee_name }}</x-slot:title>
                                <x-slot:subtitle>{{ $r->course_name }}</x-slot:subtitle>
                                <x-slot:badge>
                                    @if($r->expiry_date && $tier !== 'safe')
                                        <span class="cbm-tier-badge {{ $tierCls }}">{{ $tierMeta['label'] }}</span>
                                    @else
                                        <span class="cbm-tier-badge {{ $cfg['class'] }}">{{ $cfg['label'] }}</span>
                                    @endif
                                </x-slot:badge>
                                <x-slot:summary>
                                    <div class="mcard-stat">
                                        <span class="mcard-stat-k">Expired</span>
                                        <span class="mcard-stat-v">{{ $r->expiry_date ? $r->expiry_date->format('d M Y') : '-' }}</span>
                                    </div>
                                    <div class="mcard-stat">
                                        <span class="mcard-stat-k">Prediksi TR</span>
                                        <span class="mcard-stat-v">{{ $predDate ? $predDate->format('d M Y') : 'Sesuai Kebutuhan' }}</span>
                                    </div>
                                    <div class="mcard-stat">
                                        <span class="mcard-stat-k">Kuota</span>
                                        <span class="mcard-stat-v">{{ $qInfo ? ($qInfo['available'] ? $qInfo['remaining'].'/'.$qInfo['capacity'] : 'Penuh') : 'Tersedia' }}</span>
                                    </div>
                                </x-slot:summary>
                                <div class="mcard-dl">
                                    <div class="mcard-kv">
                                        <span class="mcard-k">Divisi</span>
                                        <span class="mcard-v">{{ $recDiv }}</span>
                                    </div>
                                    <div class="mcard-kv">
                                        <span class="mcard-k">Perusahaan</span>
                                        <span class="mcard-v">{{ $r->company ?: ($r->employee?->resolvedCompany() ?: '-') }}</span>
                                    </div>
                                    <div class="mcard-kv mcard-dl-full">
                                        <span class="mcard-k">Jabatan</span>
                                        <span class="mcard-v">{{ $recPos }}</span>
                                    </div>
                                    @if($r->expiry_date)
                                        <div class="mcard-kv">
                                            <span class="mcard-k">Sisa Masa Berlaku</span>
                                            <span class="mcard-v">{{ $tierMeta['days_text'] }}</span>
                                        </div>
                                    @endif
                                    @if($r->schedule_status)
                                        <div class="mcard-kv">
                                            <span class="mcard-k">Status Jadwal</span>
                                            <span class="mcard-v">{{ $r->schedule_status }}</span>
                                        </div>
                                    @endif
                                </div>
                                <x-slot:actions>
                                    @if($canRequest)
                                        <button type="button" wire:click="openQuickSchedule('{{ $r->employee_nik }}', {{ $r->training_course_id ?? 'null' }})" class="wf-btn wf-btn-xs wf-btn-primary">Ajukan Training</button>
                                    @endif
                                    @if($canManage || $canApprove)
                                        <button type="button" wire:click="openEditCertModal({{ $r->id }})" class="wf-btn wf-btn-xs">Update</button>
                                    @endif
                                    <button type="button" wire:click="openDetail('{{ $r->employee_nik }}')" class="wf-btn wf-btn-xs">View</button>
                                </x-slot:actions>
                            </x-mobile.card>
                        @empty
                            <div class="mcard-empty">Tidak ada data kualifikasi training yang sesuai filter.</div>
                        @endforelse
                    </div>

                    <div style="padding:.65rem 1rem;border-top:1px solid var(--cbm-border-subtle);font-size:.78rem;color:var(--cbm-text-muted);display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:.75rem;">
                        <span>Menampilkan {{ $records->firstItem() ?? 0 }}–{{ $records->lastItem() ?? 0 }} dari {{ number_format($records->total()) }} data training</span>
                        @if($records->hasPages())
                            <div class="mod-pagination" style="padding:0;border:0;">{{ $records->links() }}</div>
                        @endif
                    </div>
                @endif
            @endif
        </div>
    @endif

    {{-- Shared Schedule Request & Approval Modals --}}
    @include('livewire.modules.workforce.partials.schedule-request-modals', [
        'fixedModuleType' => 'training',
        'employeeDirectory' => $employeeDirectory,
        'categories' => $categoriesSchedule,
        'seesAllStations' => $seesAllStations,
    ])

    {{-- Modal 1: Quick Schedule TR with Multi-Select (4-5+ Orang), Prediction, Time & Expiry --}}
    @if($isQuickScheduleOpen)
        @php
            $qConflict = $this->quickConflictPreview();
            $selectedCount = count($quickSelectedNiks);
            $qSearchLower = mb_strtolower(trim($quickEmpSearch));
            $filteredCandidates = collect($quickCandidateList)->filter(function ($cand) use ($qSearchLower) {
                if ($qSearchLower === '') {
                    return true;
                }
                return str_contains(mb_strtolower(($cand['name'] ?? '') . ' ' . ($cand['nik'] ?? '') . ' ' . ($cand['station'] ?? '')), $qSearchLower);
            })->values();
        @endphp
        <div class="wf-modal-backdrop" style="overscroll-behavior:contain;" x-data x-on:keydown.escape.window="$wire.closeQuickSchedule()" wire:click.self="closeQuickSchedule">
            <div class="wf-modal" style="max-width:52rem;overscroll-behavior:contain;" role="dialog" aria-modal="true" aria-labelledby="tr-quick-title">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:.75rem;">
                    <div>
                        <h3 id="tr-quick-title" style="margin:0;font-size:1.05rem;font-weight:800;">Ajukan Training (Multi-Peserta 4–5+ Orang)</h3>
                        <div class="mod-subtitle">
                            Pilih modul training, pilih 1 atau 4–5+ peserta sekaligus, tentukan tanggal &amp; jam pelaksanaan serta masa expired baru.
                        </div>
                    </div>
                    <button type="button" wire:click="closeQuickSchedule" class="wf-btn" aria-label="Close quick schedule">&times;</button>
                </div>

                <form wire:submit="submitQuickSchedule" style="display:flex;flex-direction:column;gap:.75rem;">
                    <div>
                        <label class="cbm-form-label" for="tr-quick-course">1. Modul Training</label>
                        <select id="tr-quick-course" wire:model.live="quickCourseId" class="cbm-form-select">
                            <option value="">-- Custom / Modul Training Lainnya --</option>
                            @foreach($allCourseOptions as $cOpt)
                                <option value="{{ $cOpt->id }}">{{ $cOpt->code ? "[{$cOpt->code}] " : '' }}{{ $cOpt->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Multi-employee selector --}}
                    <div style="padding:.65rem .75rem;border-radius:10px;border:1px solid var(--cbm-border);background:var(--cbm-surface-soft);">
                        <div style="display:flex;justify-content:space-between;align-items:center;gap:.5rem;flex-wrap:wrap;margin-bottom:.45rem;">
                            <label class="cbm-form-label" style="margin:0;">
                                2. Pilih Peserta Training ({{ $selectedCount }} Orang Dipilih — Bisa 4–5+ Sekaligus) *
                            </label>
                            <div style="display:flex;gap:.35rem;flex-wrap:wrap;">
                                <button type="button" wire:click="selectTopQuickCandidates(5)" class="wf-btn wf-btn-xs wf-btn-primary">Pilih 5 Terdekat</button>
                                <button type="button" wire:click="selectTopQuickCandidates(4)" class="wf-btn wf-btn-xs">Pilih 4 Terdekat</button>
                                @if($selectedCount > 0)
                                    <button type="button" wire:click="clearQuickSelectedNiks" class="wf-btn wf-btn-xs">Reset Pilihan</button>
                                @endif
                            </div>
                        </div>

                        @if(!empty($quickMonthlyForecast))
                            <div style="display:flex;align-items:center;gap:.4rem;flex-wrap:wrap;padding:.4rem .65rem;border-radius:8px;background:var(--cbm-input-bg);border:1px solid var(--cbm-input-border);font-size:.76rem;margin-bottom:.45rem;">
                                <strong style="color:var(--cbm-text-heading);">Prediksi Jatuh Tempo:</strong>
                                @foreach($quickMonthlyForecast as $mName => $mTotal)
                                    <span class="cbm-tier-badge cbm-tier-attention" style="font-size:.72rem;">
                                        {{ $mName }}: <strong>{{ $mTotal }} orang</strong>
                                    </span>
                                @endforeach
                                <span class="mod-subtitle" style="font-size:.71rem;"> — Karyawan paling cepat expired otomatis di urutan teratas</span>
                            </div>
                        @endif

                        <input type="search" wire:model.live.debounce.200ms="quickEmpSearch" class="cbm-form-input" placeholder="Cari nama, NIK, atau station..." style="margin-bottom:.45rem;font-size:.8rem;padding:.35rem .6rem;">

                        <div style="max-height:11.5rem;overflow-y:auto;border:1px solid var(--cbm-input-border);border-radius:8px;background:var(--cbm-input-bg);padding:.3rem;">
                            @forelse($filteredCandidates as $cand)
                                @php $isChecked = in_array((string) $cand['nik'], $quickSelectedNiks, true); @endphp
                                <label style="display:flex;justify-content:space-between;align-items:center;gap:.5rem;padding:.38rem .55rem;border-radius:6px;cursor:pointer;font-size:.79rem;background:{{ $isChecked ? 'rgba(58,78,251,.12)' : 'transparent' }};border-bottom:1px solid var(--cbm-border);">
                                    <span style="display:flex;align-items:center;gap:.45rem;min-width:0;">
                                        <input type="checkbox" value="{{ $cand['nik'] }}" @checked($isChecked) wire:click="toggleQuickNik('{{ $cand['nik'] }}')">
                                        <span style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                                            <strong>{{ $cand['name'] }}</strong>
                                            <span class="mod-subtitle">· {{ $cand['nik'] }} · {{ $cand['station'] }}</span>
                                        </span>
                                    </span>
                                    <span style="display:flex;align-items:center;gap:.45rem;flex-shrink:0;font-size:.73rem;">
                                        <span class="mod-subtitle">Exp: <strong>{{ $cand['expiry_label'] }}</strong></span>
                                        <span class="cbm-tier-badge {{ (($cand['days_left'] ?? null) !== null && $cand['days_left'] < 0) ? 'cbm-tier-expired' : ((($cand['days_left'] ?? null) !== null && $cand['days_left'] <= 90) ? 'cbm-tier-attention' : 'cbm-tier-safe') }}">
                                            Prediksi: {{ $cand['predicted_label'] ?? 'Segera' }}
                                        </span>
                                    </span>
                                </label>
                            @empty
                                <div class="mod-subtitle" style="padding:.5rem;text-align:center;">Tidak ada kandidat yang cocok dengan pencarian.</div>
                            @endforelse
                        </div>
                        @error('quickSelectedNiks') <span class="mod-field-error">{{ $message }}</span> @enderror
                    </div>

                    @if(!empty($quickOpenSessions))
                        <div>
                            <label class="cbm-form-label">3. Cek Kuota Batch Tersedia (Opsional — Klik untuk Pilih Jadwal Batch)</label>
                            <div style="display:flex;flex-direction:column;gap:.35rem;">
                                @foreach($quickOpenSessions as $qs)
                                    <label style="display:flex;justify-content:space-between;align-items:center;gap:.5rem;padding:.5rem .7rem;border-radius:8px;border:1px solid {{ (int) $quickSessionId === (int) $qs['id'] ? '#33A4FA' : 'var(--cbm-input-border)' }};background:{{ (int) $quickSessionId === (int) $qs['id'] ? 'rgba(58,78,251,.1)' : 'var(--cbm-input-bg)' }};cursor:pointer;font-size:.8rem;">
                                        <span style="display:flex;align-items:center;gap:.45rem;">
                                            <input type="radio" wire:model.live="quickSessionId" value="{{ $qs['id'] }}">
                                            <span>
                                                <strong>{{ $qs['session_code'] }}</strong> · {{ $qs['date_label'] }} ({{ $qs['host_station'] }} · {{ strtoupper($qs['delivery_mode']) }})
                                                <div class="mod-subtitle">Kuota Tersedia: <strong>{{ $qs['remaining_seats'] }}/{{ $qs['capacity'] }} kursi</strong></div>
                                            </span>
                                        </span>
                                        <span class="cbm-tier-badge {{ $qs['conflict_free'] ? 'cbm-tier-safe' : ($qs['has_hard_block'] ? 'cbm-tier-expired' : 'cbm-tier-attention') }}">
                                            {{ $qs['conflict_free'] ? 'Kuota Aman' : ($qs['has_hard_block'] ? 'Bentrok Jadwal' : 'Cek Kuota Station') }}
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @if(!empty($quickSuggestedWindows))
                        <div>
                            <label class="cbm-form-label">Rekomendasi Tanggal Kosong — 90 Hari Ke Depan</label>
                            <div style="display:flex;flex-wrap:wrap;gap:.4rem;">
                                @foreach($quickSuggestedWindows as $win)
                                    <button type="button" wire:click="pickSuggestedWindow('{{ $win['start_date'] }}', '{{ $win['end_date'] }}')" class="wf-btn wf-btn-xs {{ ($quickStartDate === $win['start_date'] && $quickSessionId === null) ? 'wf-btn-primary' : '' }}">
                                        {{ $win['label'] }}
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(135px,1fr));gap:.65rem;">
                        <div>
                            <label class="cbm-form-label" for="tr-quick-start">Tanggal Mulai *</label>
                            <input id="tr-quick-start" type="date" wire:model.live="quickStartDate" class="cbm-form-input" required>
                        </div>
                        <div>
                            <label class="cbm-form-label" for="tr-quick-end">Tanggal Selesai *</label>
                            <input id="tr-quick-end" type="date" wire:model.live="quickEndDate" class="cbm-form-input" required>
                        </div>
                        <div>
                            <label class="cbm-form-label" for="tr-quick-stime">Jam Mulai *</label>
                            <input id="tr-quick-stime" type="time" wire:model="quickStartTime" class="cbm-form-input" required>
                        </div>
                        <div>
                            <label class="cbm-form-label" for="tr-quick-etime">Jam Selesai *</label>
                            <input id="tr-quick-etime" type="time" wire:model="quickEndTime" class="cbm-form-input" required>
                        </div>
                        <div>
                            <label class="cbm-form-label" for="tr-quick-exp">Masa Expired Baru</label>
                            <input id="tr-quick-exp" type="date" wire:model="quickExpiryDate" class="cbm-form-input" title="Otomatis dihitung dari Tanggal Selesai + masa berlaku modul">
                        </div>
                    </div>

                    @error('training_conflict')
                        <div style="padding:.6rem .75rem;border-radius:8px;border:1px solid #33A4FA;background:rgba(58,78,251,.09);font-size:.82rem;">
                            <strong>Conflict Detected:</strong> {{ $message }}
                        </div>
                    @enderror

                    @if(!$qConflict['ok'] || !empty($qConflict['cohort_warnings']))
                        <div style="padding:.6rem .75rem;border-radius:8px;border:1px solid #33A4FA;background:rgba(58,78,251,.08);font-size:.8rem;">
                            <strong>{{ $qConflict['has_hard_block'] ? 'Schedule Collision' : 'Station Operational Quorum Alert' }}</strong>
                            @if(!empty($qConflict['summary_message']))
                                <div style="margin-top:.2rem;">{{ $qConflict['summary_message'] }}</div>
                            @endif
                            @if($qConflict['has_station_block'] && !$qConflict['has_hard_block'] && $canApprove)
                                <div style="margin-top:.45rem;">
                                    <label class="cbm-form-label" for="tr-quick-override" style="font-size:.76rem;">Approver Override Reason</label>
                                    <input id="tr-quick-override" type="text" wire:model="quickOverrideReason" class="cbm-form-input" placeholder="Alasan operasional jika melewati batas kuota station...">
                                </div>
                            @endif
                        </div>
                    @endif

                    <div style="display:grid;grid-template-columns:1.4fr 1fr;gap:.65rem;">
                        <div>
                            <label class="cbm-form-label" for="tr-quick-name">Nama / Judul Training *</label>
                            <input id="tr-quick-name" type="text" wire:model="quickTitle" class="cbm-form-input" required>
                        </div>
                        <div>
                            <label class="cbm-form-label" for="tr-quick-loc">Lokasi / Ruang Kelas</label>
                            <input id="tr-quick-loc" type="text" wire:model="quickLocation" class="cbm-form-input" placeholder="Contoh: Ruang Kelas Batam / Online Zoom">
                        </div>
                    </div>

                    <div>
                        <label class="cbm-form-label" for="tr-quick-notes">Catatan Pengajuan</label>
                        <textarea id="tr-quick-notes" wire:model="quickNotes" rows="2" class="cbm-form-input" placeholder="Catatan tambahan untuk Approver..."></textarea>
                    </div>

                    <div style="display:flex;justify-content:space-between;align-items:center;gap:.5rem;margin-top:.2rem;flex-wrap:wrap;">
                        <span class="mod-subtitle">Pengajuan masuk ke <strong>Pending Approval</strong> untuk <strong>{{ max(1, $selectedCount) }} peserta</strong>.</span>
                        <div style="display:flex;gap:.45rem;">
                            <button type="button" wire:click="closeQuickSchedule" class="wf-btn">Batal</button>
                            <button type="submit" class="wf-btn wf-btn-primary">Ajukan Training ({{ max(1, $selectedCount) }} Orang)</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Modal 2: Training Type Rule Configuration --}}
    @if($isCourseModalOpen)
        <div class="wf-modal-backdrop" style="overscroll-behavior:contain;" x-data x-on:keydown.escape.window="$wire.closeCourseModal()" wire:click.self="closeCourseModal">
            <div class="wf-modal" style="max-width:40rem;overscroll-behavior:contain;" role="dialog" aria-modal="true" aria-labelledby="tr-course-title">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:.75rem;">
                    <div>
                        <h3 id="tr-course-title" style="margin:0;font-size:1.05rem;font-weight:800;">
                            {{ $editingCourseId ? 'Configure Training Course Rules' : 'Add New Training Type' }}
                        </h3>
                        @if($editingCourseId)
                            <div class="mod-subtitle">{{ $courseName }}</div>
                        @else
                            <div class="mod-subtitle">Register a new training type with validity period, station quorum rules, and anti-overlap course codes.</div>
                        @endif
                    </div>
                    <button type="button" wire:click="closeCourseModal" class="wf-btn" aria-label="Close course modal">&times;</button>
                </div>

                <form wire:submit="saveCourseConfig(false)" style="display:flex;flex-direction:column;gap:.7rem;">
                    @if(! $editingCourseId)
                        <div>
                            <label class="cbm-form-label" for="tr-course-name">Course Name *</label>
                            <input id="tr-course-name" type="text" wire:model="courseName" class="cbm-form-input" placeholder="e.g. Fuel Tank Safety Recurrent" required>
                            @error('courseName') <span class="mod-field-error">{{ $message }}</span> @enderror
                        </div>
                    @endif

                    <div style="display:grid;grid-template-columns:1fr 1.5fr;gap:.65rem;">
                        <div>
                            <label class="cbm-form-label" for="tr-course-code">Course Code</label>
                            <input id="tr-course-code" type="text" wire:model="courseCode" class="cbm-form-input" placeholder="e.g. FTS">
                            @error('courseCode') <span class="mod-field-error">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="cbm-form-label" for="tr-course-cat">Category *</label>
                            <input id="tr-course-cat" type="text" wire:model="courseCategory" class="cbm-form-input" required>
                            @error('courseCategory') <span class="mod-field-error">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div style="display:flex;gap:1.25rem;flex-wrap:wrap;padding:.45rem .65rem;border:1px solid var(--cbm-input-border);border-radius:8px;">
                        <label style="display:inline-flex;align-items:center;gap:.4rem;font-size:.82rem;cursor:pointer;">
                            <input type="checkbox" wire:model="courseIsMandatory"> Mandatory Qualification
                        </label>
                        <label style="display:inline-flex;align-items:center;gap:.4rem;font-size:.82rem;cursor:pointer;">
                            <input type="checkbox" wire:model.live="courseIsRecurrent"> Periodic Recurrent Course (Has Expiry Cycle)
                        </label>
                    </div>

                    <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:.65rem;">
                        <div>
                            <label class="cbm-form-label" for="tr-course-val">BAT / Default — Mo</label>
                            <input id="tr-course-val" type="number" wire:model="courseValidityMonths" class="cbm-form-input" min="1" max="120" @disabled(!$courseIsRecurrent)>
                        </div>
                        <div>
                            <label class="cbm-form-label" for="tr-course-aas-val">AAS / AIEC — Mo</label>
                            <input id="tr-course-aas-val" type="number" wire:model="courseAasValidityMonths" class="cbm-form-input" min="1" max="120" placeholder="Same as default" @disabled(!$courseIsRecurrent)>
                        </div>
                        <div>
                            <label class="cbm-form-label" for="tr-course-lead">Notice Lead — Mo</label>
                            <input id="tr-course-lead" type="number" wire:model="courseRenewalLeadMonths" class="cbm-form-input" min="1" max="12" required>
                        </div>
                        <div>
                            <label class="cbm-form-label" for="tr-course-dur">Class Days</label>
                            <input id="tr-course-dur" type="number" wire:model="courseDurationDays" class="cbm-form-input" min="1" max="30" required>
                        </div>
                    </div>

                    <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:.65rem;">
                        <div>
                            <label class="cbm-form-label" for="tr-course-cap">Batch Capacity</label>
                            <input id="tr-course-cap" type="number" wire:model="courseBatchCapacity" class="cbm-form-input" min="2" max="200" required>
                        </div>
                        <div>
                            <label class="cbm-form-label" for="tr-course-max">Max / Station / Day</label>
                            <input id="tr-course-max" type="number" wire:model="courseMaxStation" class="cbm-form-input" min="1" max="20" required>
                        </div>
                        <div>
                            <label class="cbm-form-label" for="tr-course-pct">Min Station Active %</label>
                            <input id="tr-course-pct" type="number" wire:model="courseMinActivePct" class="cbm-form-input" min="50" max="95" required>
                        </div>
                    </div>

                    <div>
                        <label class="cbm-form-label" for="tr-course-incompat">Anti-Overlap Course Codes — Comma-separated</label>
                        <input id="tr-course-incompat" type="text" wire:model="courseIncompatibleCodes" class="cbm-form-input" placeholder="e.g. SMS, DG, RAMP">
                        <div class="mod-subtitle">Comma-separated codes of other courses that must not overlap on dates to prevent cohort collisions.</div>
                    </div>

                    <div style="display:flex;justify-content:flex-end;gap:.5rem;margin-top:.25rem;flex-wrap:wrap;">
                        <button type="button" wire:click="closeCourseModal" class="wf-btn">Cancel</button>
                        <button type="submit" class="wf-btn">{{ $editingCourseId ? 'Save Rule Only' : 'Create Training Type' }}</button>
                        @if($editingCourseId)
                            <button type="button" wire:click="saveCourseConfig(true)" class="wf-btn wf-btn-primary">Save &amp; Recalculate Expiries</button>
                        @endif
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Modal 3: Create / Edit Training Batch Session --}}
    @if($isSessionModalOpen)
        <div class="wf-modal-backdrop" style="overscroll-behavior:contain;" x-data x-on:keydown.escape.window="$wire.closeSessionModal()" wire:click.self="closeSessionModal">
            <div class="wf-modal" style="max-width:38rem;overscroll-behavior:contain;" role="dialog" aria-modal="true" aria-labelledby="tr-session-title">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:.75rem;">
                    <h3 id="tr-session-title" style="margin:0;font-size:1.05rem;font-weight:800;">
                        {{ $editingSessionId ? 'Edit Training Batch' : 'Open New Training Batch / Slot' }}
                    </h3>
                    <button type="button" wire:click="closeSessionModal" class="wf-btn" aria-label="Close session modal">&times;</button>
                </div>

                <form wire:submit="saveTrainingSession" style="display:flex;flex-direction:column;gap:.7rem;">
                    <div>
                        <label class="cbm-form-label" for="tr-sess-course">Training Course *</label>
                        <select id="tr-sess-course" wire:model.live="sessionCourseId" class="cbm-form-select" required>
                            <option value="">-- Select Training Course --</option>
                            @foreach($allCourseOptions as $cOpt)
                                <option value="{{ $cOpt->id }}">{{ $cOpt->code ? "[{$cOpt->code}] " : '' }}{{ $cOpt->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="cbm-form-label" for="tr-sess-title">Batch Title *</label>
                        <input id="tr-sess-title" type="text" wire:model="sessionTitle" class="cbm-form-input" required>
                    </div>
                    <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:.65rem;">
                        <div>
                            <label class="cbm-form-label" for="tr-sess-start">Tanggal Mulai *</label>
                            <input id="tr-sess-start" type="date" wire:model="sessionStartDate" class="cbm-form-input" required>
                        </div>
                        <div>
                            <label class="cbm-form-label" for="tr-sess-end">Tanggal Selesai *</label>
                            <input id="tr-sess-end" type="date" wire:model="sessionEndDate" class="cbm-form-input" required>
                        </div>
                        <div>
                            <label class="cbm-form-label" for="tr-sess-stime">Jam Mulai *</label>
                            <input id="tr-sess-stime" type="time" wire:model="sessionStartTime" class="cbm-form-input" required>
                        </div>
                        <div>
                            <label class="cbm-form-label" for="tr-sess-etime">Jam Selesai *</label>
                            <input id="tr-sess-etime" type="time" wire:model="sessionEndTime" class="cbm-form-input" required>
                        </div>
                    </div>
                    <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:.65rem;">
                        <div>
                            <label class="cbm-form-label" for="tr-sess-sta">Host Station</label>
                            <input id="tr-sess-sta" type="text" wire:model="sessionHostStation" class="cbm-form-input" placeholder="ALL or CGK/SUB/KUL" required>
                        </div>
                        <div>
                            <label class="cbm-form-label" for="tr-sess-mode">Delivery Mode</label>
                            <select id="tr-sess-mode" wire:model="sessionDeliveryMode" class="cbm-form-select">
                                <option value="classroom">Classroom</option>
                                <option value="online">Online</option>
                                <option value="ojt">OJT</option>
                                <option value="external">External</option>
                            </select>
                        </div>
                        <div>
                            <label class="cbm-form-label" for="tr-sess-cap">Seat Capacity *</label>
                            <input id="tr-sess-cap" type="number" wire:model="sessionCapacity" class="cbm-form-input" min="1" max="200" required>
                        </div>
                    </div>
                    <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:.65rem;">
                        <div>
                            <label class="cbm-form-label" for="tr-sess-prov">Provider</label>
                            <input id="tr-sess-prov" type="text" wire:model="sessionProvider" class="cbm-form-input">
                        </div>
                        <div>
                            <label class="cbm-form-label" for="tr-sess-loc">Location</label>
                            <input id="tr-sess-loc" type="text" wire:model="sessionLocation" class="cbm-form-input">
                        </div>
                        <div>
                            <label class="cbm-form-label" for="tr-sess-status">Status</label>
                            <select id="tr-sess-status" wire:model="sessionStatus" class="cbm-form-select">
                                <option value="planned">Planned</option>
                                <option value="open">Open</option>
                                <option value="full">Full</option>
                                <option value="ongoing">Ongoing</option>
                                <option value="completed">Completed</option>
                                <option value="cancelled">Cancelled</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="cbm-form-label" for="tr-sess-notes">Notes</label>
                        <textarea id="tr-sess-notes" wire:model="sessionNotes" rows="2" class="cbm-form-input"></textarea>
                    </div>
                    <div style="display:flex;justify-content:flex-end;gap:.5rem;margin-top:.2rem;">
                        <button type="button" wire:click="closeSessionModal" class="wf-btn">Cancel</button>
                        <button type="submit" class="wf-btn wf-btn-primary">Save Batch</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Modal 4: Auto-Balanced Multi-Station Wave Planner --}}
    @if($isWaveModalOpen)
        <div class="wf-modal-backdrop" style="overscroll-behavior:contain;" x-data x-on:keydown.escape.window="$wire.closeWaveModal()" wire:click.self="closeWaveModal">
            <div class="wf-modal" style="max-width:46rem;overscroll-behavior:contain;" role="dialog" aria-modal="true" aria-labelledby="tr-wave-title">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:.75rem;">
                    <div>
                        <h3 id="tr-wave-title" style="margin:0;font-size:1.05rem;font-weight:800;">Anti-Overlap Wave Planner</h3>
                        <div class="mod-subtitle">Course: <strong>{{ $waveCourseName }}</strong> · Personnel are automatically balanced across waves so each station keeps safe operational quorum.</div>
                    </div>
                    <button type="button" wire:click="closeWaveModal" class="wf-btn" aria-label="Close wave planner">&times;</button>
                </div>

                <div style="display:flex;gap:.5rem;align-items:center;margin-bottom:.75rem;flex-wrap:wrap;">
                    <label for="tr-wave-start" style="font-size:.82rem;font-weight:700;">Preferred Start Date:</label>
                    <input id="tr-wave-start" type="date" wire:model="wavePreferredStart" class="cbm-form-input" style="width:auto;">
                    <button type="button" wire:click="recomputeWaves" class="wf-btn wf-btn-xs">Re-plan Waves</button>
                </div>

                <div style="display:flex;flex-direction:column;gap:.5rem;max-height:20rem;overflow-y:auto;">
                    @forelse($plannedWaves as $wave)
                        <div style="padding:.65rem .8rem;border:1px solid var(--cbm-input-border);border-radius:8px;background:var(--cbm-input-bg);">
                            <div style="display:flex;justify-content:space-between;align-items:center;gap:.5rem;">
                                <strong>Wave {{ $wave['wave'] }} · {{ $wave['date_label'] }}</strong>
                                <span class="cbm-tier-badge cbm-tier-safe">{{ count($wave['niks']) }} personnel · Conflict-Free</span>
                            </div>
                            <div class="mod-subtitle" style="margin-top:.25rem;">
                                Stations:
                                @foreach($wave['stations'] as $sName => $sCnt)
                                    <code>{{ $sName }}: {{ $sCnt }}</code>
                                @endforeach
                            </div>
                        </div>
                    @empty
                        <div class="mod-subtitle" style="padding:1rem;text-align:center;">No conflict-free waves could be assigned in horizon.</div>
                    @endforelse
                </div>

                <div style="display:flex;justify-content:flex-end;gap:.5rem;margin-top:.85rem;">
                    <button type="button" wire:click="closeWaveModal" class="wf-btn">Cancel</button>
                    @if(!empty($plannedWaves))
                        <button type="button" wire:click="commitPlannedWaves" class="wf-btn wf-btn-primary">
                            Create Open Batches &amp; Submit Pending TRs
                        </button>
                    @endif
                </div>
            </div>
        </div>
    @endif

    {{-- Modal 5: Employee Training Transcript Detail --}}
    @if($isDetailOpen)
        <div class="wf-modal-backdrop" style="overscroll-behavior:contain;" wire:click.self="closeDetail" x-data x-on:keydown.escape.window="$wire.closeDetail()">
            <div class="wf-modal" role="dialog" aria-modal="true" aria-labelledby="tr-detail-title" style="max-width:52rem;padding:0;overflow:hidden;display:flex;flex-direction:column;overscroll-behavior:contain;">
                <div style="padding:1.15rem 1.4rem;border-bottom:1px solid var(--cbm-border-subtle);display:flex;justify-content:space-between;align-items:center;">
                    <div>
                        <h3 id="tr-detail-title" style="margin:0;font-size:1.12rem;font-weight:700;">{{ $selectedEmployeeName }}</h3>
                        <div class="mod-subtitle" style="display:flex;gap:.6rem;margin-top:2px;flex-wrap:wrap;">
                            <span>ID: <strong>{{ $selectedEmployeeNik }}</strong></span>
                            <span>·</span>
                            <span>Station: <strong>{{ $selectedEmployeeStation ?: '-' }}</strong></span>
                            <span>·</span>
                            <span>Job Title: <strong>{{ $selectedEmployeeJob ?: '-' }}</strong></span>
                            @if($selectedEmployeeCompany)
                                <span>·</span>
                                <span>Company: <strong>{{ $selectedEmployeeCompany }}</strong></span>
                            @endif
                        </div>
                    </div>
                    <div style="display:flex;gap:.45rem;">
                        @if($canRequest)
                            <button type="button" wire:click="launchQuickScheduleFromDetail('{{ $selectedEmployeeNik }}')" class="wf-btn wf-btn-xs wf-btn-primary">
                                + Schedule TR
                            </button>
                        @endif
                        <button type="button" wire:click="closeDetail" class="wf-btn" aria-label="Close transcript">&times;</button>
                    </div>
                </div>

                <div style="padding:1.15rem 1.4rem;overflow-y:auto;flex:1;overscroll-behavior:contain;">
                    @forelse($employeeTrainingsGrouped as $category => $items)
                        <div style="margin-bottom:1.3rem;">
                            <div style="font-size:.88rem;font-weight:700;color:var(--cbm-accent);border-bottom:1px solid var(--cbm-border-subtle);padding-bottom:.35rem;margin-bottom:.55rem;display:flex;justify-content:space-between;">
                                <span>{{ $category }}</span>
                                <span class="mod-subtitle">{{ count($items) }} courses</span>
                            </div>
                            <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(21rem,1fr));gap:.5rem;">
                                @foreach($items as $item)
                                    @php
                                        $cfg = $statusBadge[$item['status']] ?? $statusBadge['valid'];
                                        $tCls = $tierMap[$item['tier'] ?? 'none'] ?? $cfg['class'];
                                    @endphp
                                    <div style="padding:.6rem .8rem;border:1px solid var(--cbm-border-subtle);border-radius:8px;background:rgba(148,163,184,.04);display:flex;flex-direction:column;justify-content:space-between;gap:.35rem;">
                                        <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:.5rem;">
                                            <div>
                                                <div style="font-weight:600;font-size:.83rem;line-height:1.25;">{{ $item['course_name'] }}</div>
                                                <span class="cbm-tier-badge {{ ($item['phase'] ?? 'Initial') === 'Recurrent' ? 'cbm-tier-early_notice' : 'cbm-tier-none' }}" style="font-size:.66rem;padding:.08rem .4rem;margin-top:.2rem;">
                                                    {{ $item['phase'] ?? 'Initial' }}@if(($item['completion_count'] ?? 1) >= 2) · #{{ $item['completion_count'] }}@endif
                                                </span>
                                            </div>
                                            <span class="cbm-tier-badge {{ $item['expiry_date'] && ($item['tier'] ?? 'safe') !== 'safe' ? $tCls : $cfg['class'] }}">
                                                {{ $item['expiry_date'] && ($item['tier'] ?? 'safe') !== 'safe' ? $item['tier_meta']['label'] : $cfg['label'] }}
                                            </span>
                                        </div>
                                        <div style="font-size:.75rem;color:var(--cbm-text-muted);display:flex;justify-content:space-between;align-items:center;border-top:1px dashed var(--cbm-border-subtle);padding-top:.32rem;gap:.4rem;">
                                            <div>
                                                @if($item['course_date'])
                                                    <span>Date: {{ $item['course_date'] }}</span>
                                                @elseif($item['raw_value'])
                                                    <span>Note: {{ $item['raw_value'] }}</span>
                                                @else
                                                    <span>-</span>
                                                @endif
                                            </div>
                                            <div style="display:flex;align-items:center;gap:.4rem;flex-wrap:wrap;">
                                                @if($item['expiry_date'])
                                                    <span style="font-weight:700;">Exp: {{ $item['expiry_date'] }}</span>
                                                @elseif($item['schedule_status'])
                                                    <span style="color:#38bdf8;font-weight:600;">{{ $item['schedule_status'] }}</span>
                                                @endif
                                                @if(!empty($item['certificate_file']))
                                                    <a href="{{ \App\Services\Cloud\ModuleMediaDriveService::url($item['certificate_file']) }}" target="_blank" rel="noopener noreferrer" class="wf-btn wf-btn-xs" style="color:var(--cbm-accent);text-decoration:none;" title="View uploaded certificate file">Certificate</a>
                                                @endif
                                                @if($canManage || $canApprove)
                                                    <button type="button" wire:click="openEditCertModal({{ $item['id'] }})" class="wf-btn wf-btn-xs">Update Cert</button>
                                                @endif
                                                @if($canRequest)
                                                    <button type="button" wire:click="launchQuickScheduleFromDetail('{{ $selectedEmployeeNik }}', {{ $item['training_course_id'] ?? 'null' }})" class="wf-btn wf-btn-xs">TR</button>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @empty
                        <div style="text-align:center;padding:2rem;" class="mod-subtitle">No training qualification records found for this employee.</div>
                    @endforelse

                    @if(!empty($employeeTrainingHistories))
                        <div style="margin-top:1.1rem;border-top:1px solid var(--cbm-border-subtle);padding-top:.9rem;">
                            <div style="font-size:.86rem;font-weight:700;color:var(--cbm-accent);margin-bottom:.5rem;">Completion &amp; Renewal History</div>
                            <div style="display:flex;flex-direction:column;gap:.35rem;">
                                @foreach($employeeTrainingHistories as $hist)
                                    <div style="display:flex;justify-content:space-between;align-items:center;gap:.6rem;font-size:.78rem;padding:.4rem .65rem;border:1px solid var(--cbm-border-subtle);border-radius:6px;">
                                        <div>
                                            <strong>{{ $hist['course_name'] }}</strong>
                                            <span class="cbm-tier-badge {{ $hist['phase'] === 'Recurrent' ? 'cbm-tier-early_notice' : 'cbm-tier-none' }}" style="font-size:.65rem;padding:.05rem .38rem;margin-left:.3rem;">
                                                #{{ $hist['sequence_no'] }} · {{ $hist['phase'] }}
                                            </span>
                                            @if($hist['company'])<span class="mod-subtitle">· {{ $hist['company'] }}</span>@endif
                                        </div>
                                        <div class="mod-subtitle" style="white-space:nowrap;">
                                            Done: <strong>{{ $hist['completed_at'] ?: '-' }}</strong>
                                            @if($hist['expiry_date']) · Exp: <strong>{{ $hist['expiry_date'] }}</strong>@endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>

                <div style="padding:.85rem 1.4rem;border-top:1px solid var(--cbm-border-subtle);display:flex;justify-content:flex-end;">
                    <button type="button" wire:click="closeDetail" class="wf-btn">Close Transcript</button>
                </div>
            </div>
        </div>
    @endif

    {{-- Modal 6: Import Excel Database Modal --}}
    @if($isImportOpen)
        <div class="wf-modal-backdrop" style="overscroll-behavior:contain;" wire:click.self="closeImportModal" x-data x-on:keydown.escape.window="$wire.closeImportModal()">
            <div class="wf-modal" role="dialog" aria-modal="true" aria-labelledby="tr-import-title" style="max-width:36rem;overscroll-behavior:contain;">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:.75rem;">
                    <h3 id="tr-import-title" style="margin:0;font-size:1.05rem;font-weight:800;">Import Training Excel Database</h3>
                    <button type="button" wire:click="closeImportModal" class="wf-btn" aria-label="Close import modal">&times;</button>
                </div>

                <p class="mod-subtitle" style="line-height:1.5;margin-bottom:1rem;">
                    Upload a training matrix Excel workbook to sync employee courses, company validity rules, and renewal notice dates.
                </p>

                <div style="border:2px dashed var(--cbm-input-border);border-radius:8px;padding:1.4rem;text-align:center;background:var(--cbm-input-bg);margin-bottom:.9rem;">
                    <input type="file" wire:model="importFile" id="trainingFileInput" accept=".xlsx,.xls" style="display:none;">
                    <label for="trainingFileInput" style="cursor:pointer;display:flex;flex-direction:column;align-items:center;gap:.45rem;">
                        <span style="font-weight:700;font-size:.9rem;">
                            {{ $importFile ? $importFile->getClientOriginalName() : 'Click to browse Excel file (.xlsx / .xls)' }}
                        </span>
                        <span class="mod-subtitle">Maximum file size: 50MB</span>
                    </label>
                </div>

                @error('importFile')
                    <div class="mod-field-error" style="margin-bottom:.75rem;">{{ $message }}</div>
                @enderror

                <div wire:loading wire:target="importExcel" style="font-size:.84rem;color:#38bdf8;margin-bottom:.75rem;font-weight:600;">
                    Processing and syncing training records... Please wait.
                </div>

                @if($importResult)
                    <div style="background:rgba(16,185,129,.1);border:1px solid rgba(16,185,129,.3);border-radius:8px;padding:.85rem;font-size:.82rem;margin-bottom:.9rem;">
                        <div style="font-weight:700;color:#3A4EFB;margin-bottom:.35rem;">Import Summary</div>
                        <ul style="margin:0;padding-left:1.2rem;line-height:1.5;">
                            <li>Employees processed: <strong>{{ number_format($importResult['employees_processed']) }}</strong></li>
                            <li>Training records synced: <strong>{{ number_format($importResult['trainings_recorded']) }}</strong></li>
                            <li>Valid: <strong>{{ number_format($importResult['valid_count']) }}</strong></li>
                            <li>Expiring (&le; 3 Months): <strong>{{ number_format($importResult['expiring_soon']) }}</strong></li>
                            <li>Expired: <strong>{{ number_format($importResult['expired']) }}</strong></li>
                            <li>Scheduled: <strong>{{ number_format($importResult['scheduled']) }}</strong></li>
                        </ul>
                    </div>
                @endif

                <div style="display:flex;justify-content:flex-end;gap:.5rem;">
                    <button type="button" wire:click="closeImportModal" class="wf-btn">Cancel</button>
                    <button type="button" wire:click="importExcel" wire:loading.attr="disabled" class="wf-btn wf-btn-primary">Start Import</button>
                </div>
            </div>
        </div>
    @endif

    {{-- Modal 7: Update Training Certificate --}}
    @if($isCertEditOpen)
        <div class="wf-modal-backdrop" style="overscroll-behavior:contain;" wire:click.self="closeEditCertModal" x-data x-on:keydown.escape.window="$wire.closeEditCertModal()">
            <div class="wf-modal" role="dialog" aria-modal="true" aria-labelledby="tr-cert-edit-title" style="max-width:34rem;overscroll-behavior:contain;">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:.75rem;">
                    <div>
                        <h3 id="tr-cert-edit-title" style="margin:0;font-size:1.05rem;font-weight:800;">Update Training Certificate</h3>
                        <div class="mod-subtitle">
                            <strong>{{ $certEmployeeName }}</strong> · ID <code>{{ $certEmployeeNik }}</code> · {{ $certCourseName }}
                        </div>
                    </div>
                    <button type="button" wire:click="closeEditCertModal" class="wf-btn" aria-label="Close certificate edit modal">&times;</button>
                </div>

                <form wire:submit="saveCertUpdate" style="display:flex;flex-direction:column;gap:.7rem;">
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:.65rem;">
                        <div>
                            <label class="cbm-form-label" for="tr-cert-date">Course Date</label>
                            <input id="tr-cert-date" type="date" wire:model.live="certCourseDate" class="cbm-form-input">
                            @error('certCourseDate') <span class="mod-field-error">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <div style="display:flex;justify-content:space-between;align-items:center;">
                                <label class="cbm-form-label" for="tr-cert-rec">Last Recurrent Date</label>
                                @if(! $allowManualCertDates)
                                    <button type="button" wire:click="$set('allowManualCertDates', true)" style="background:none;border:none;color:#33A4FA;cursor:pointer;font-size:.7rem;text-decoration:underline;padding:0;">Edit Manual</button>
                                @else
                                    <button type="button" wire:click="$set('allowManualCertDates', false)" style="background:none;border:none;color:var(--cbm-text-muted);cursor:pointer;font-size:.7rem;text-decoration:underline;padding:0;">Auto Lock</button>
                                @endif
                            </div>
                            <input id="tr-cert-rec" type="date" wire:model.live="certLastRecurrentDate" class="cbm-form-input" @if(! $allowManualCertDates) readonly style="background:var(--cbm-card-bg);opacity:.9;cursor:not-allowed;" title="Auto-synced from Course Date" @endif>
                            @error('certLastRecurrentDate') <span class="mod-field-error">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:.65rem;">
                        <div>
                            <label class="cbm-form-label" for="tr-cert-exp">Expiry Date</label>
                            <input id="tr-cert-exp" type="date" wire:model="certExpiryDate" class="cbm-form-input" @if(! $allowManualCertDates) readonly style="background:var(--cbm-card-bg);opacity:.9;cursor:not-allowed;" title="Auto-calculated from Course Date + validity" @endif>
                            @error('certExpiryDate') <span class="mod-field-error">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="cbm-form-label" for="tr-cert-status">Record Status</label>
                            <select id="tr-cert-status" wire:model="certStatus" class="cbm-form-select">
                                <option value="valid">Valid</option>
                                <option value="expiring_soon">Expiring (&le; 3 Mo)</option>
                                <option value="expired">Expired</option>
                                <option value="scheduled">Scheduled</option>
                                <option value="unscheduled">Unscheduled</option>
                            </select>
                            @error('certStatus') <span class="mod-field-error">{{ $message }}</span> @enderror
                        </div>
                    </div>
                    <div class="mod-subtitle" style="font-size:.72rem;color:var(--cbm-text-muted);margin-top:-.35rem;">
                        Last Recurrent &amp; Expiry Date dihitung otomatis berdasarkan tanggal kursus dan masa berlaku (validity) course.
                    </div>

                    <div>
                        <label class="cbm-form-label" for="tr-cert-notes">Notes</label>
                        <textarea id="tr-cert-notes" wire:model="certNotes" rows="2" class="cbm-form-input" placeholder="Certificate number, trainer, or adjustment notes..."></textarea>
                        @error('certNotes') <span class="mod-field-error">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="cbm-form-label" for="tr-cert-file">Certificate Attachment (PDF, JPG, PNG &le; 10MB)</label>
                        @if($existingCertFile)
                            <div style="display:flex;align-items:center;justify-content:space-between;padding:.45rem .65rem;border-radius:6px;background:rgba(59,130,246,.08);border:1px solid rgba(59,130,246,.25);margin-bottom:.4rem;font-size:.78rem;">
                                <div>
                                    Attached file: <a href="{{ \App\Services\Cloud\ModuleMediaDriveService::url($existingCertFile) }}" target="_blank" rel="noopener noreferrer" style="font-weight:700;color:var(--cbm-accent);text-decoration:underline;">View / Download Certificate</a>
                                </div>
                                <button type="button" wire:click="removeCertificateFile({{ $editingCertId }})" class="wf-btn wf-btn-xs wf-btn-danger" wire:confirm="Remove this attached certificate?">Delete File</button>
                            </div>
                        @endif
                        <input id="tr-cert-file" type="file" wire:model="certFile" class="cbm-form-input" accept=".pdf,.jpg,.jpeg,.png">
                        <div wire:loading wire:target="certFile" class="mod-subtitle" style="color:var(--cbm-accent);">Uploading file preview...</div>
                        @error('certFile') <span class="mod-field-error">{{ $message }}</span> @enderror
                    </div>

                    <div style="display:flex;justify-content:flex-end;gap:.5rem;margin-top:.2rem;">
                        <button type="button" wire:click="closeEditCertModal" class="wf-btn">Cancel</button>
                        <button type="submit" class="wf-btn wf-btn-primary">Save Certificate Update</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Modal 8: Complete Training Batch & Attendance Checklist --}}
    @if($isCompleteSessionModalOpen)
        <div class="wf-modal-backdrop" style="overscroll-behavior:contain;" wire:click.self="closeCompleteSessionModal" x-data x-on:keydown.escape.window="$wire.closeCompleteSessionModal()">
            <div class="wf-modal" role="dialog" aria-modal="true" aria-labelledby="tr-complete-title" style="max-width:40rem;overscroll-behavior:contain;">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:.75rem;">
                    <div>
                        <h3 id="tr-complete-title" style="margin:0;font-size:1.05rem;font-weight:800;">Complete Batch &amp; Attendee Checklist</h3>
                        <div class="mod-subtitle">{{ $completingSessionTitle }}</div>
                    </div>
                    <button type="button" wire:click="closeCompleteSessionModal" class="wf-btn" aria-label="Close complete batch modal">&times;</button>
                </div>

                <form wire:submit="confirmCompleteSession" style="display:flex;flex-direction:column;gap:.75rem;">
                    <div>
                        <label class="cbm-form-label" for="tr-complete-date">Completion / Certificate Date *</label>
                        <input id="tr-complete-date" type="date" wire:model="completingSessionDate" class="cbm-form-input" required>
                        @error('completingSessionDate') <span class="mod-field-error">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <div class="cbm-form-label">Approved Attendees ({{ count($selectedAttendeeNiks) }} / {{ count($completingAttendees) }} selected)</div>
                        <div style="max-height:16rem;overflow-y:auto;border:1px solid var(--cbm-input-border);border-radius:8px;padding:.45rem;display:flex;flex-direction:column;gap:.3rem;">
                            @forelse($completingAttendees as $att)
                                <label wire:key="att-{{ $att['nik'] }}" style="display:flex;justify-content:space-between;align-items:center;gap:.5rem;padding:.4rem .55rem;border-radius:6px;background:rgba(148,163,184,.06);cursor:pointer;font-size:.82rem;">
                                    <span style="display:flex;align-items:center;gap:.5rem;">
                                        <input type="checkbox" value="{{ $att['nik'] }}" wire:model.live="selectedAttendeeNiks">
                                        <span><strong>{{ $att['name'] }}</strong> · <code>{{ $att['nik'] }}</code></span>
                                    </span>
                                    <span class="mod-subtitle">{{ $att['station'] }} · {{ $att['request_no'] }}</span>
                                </label>
                            @empty
                                <div class="mod-subtitle" style="text-align:center;padding:.8rem;">No approved TR attendees enrolled in this batch. Batch status will still be marked Completed.</div>
                            @endforelse
                        </div>
                    </div>

                    <div style="display:flex;justify-content:flex-end;gap:.5rem;">
                        <button type="button" wire:click="closeCompleteSessionModal" class="wf-btn">Cancel</button>
                        <button type="submit" class="wf-btn wf-btn-success">Confirm Attendance &amp; Renew Certificates</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <script>
        (function () {
            if (!window.__cbmTrainingScriptsLoaded) {
                window.__cbmTrainingScriptsLoaded = true;

                // Ctrl+F / Cmd+F focus search shortcut
                document.addEventListener('keydown', function (e) {
                    if ((e.ctrlKey || e.metaKey) && (e.key === 'f' || e.key === 'F')) {
                        const searchInput = document.getElementById('training-search-input');
                        if (searchInput) {
                            e.preventDefault();
                            searchInput.focus();
                            searchInput.select();
                            searchInput.classList.add('cbm-search-glow');
                            setTimeout(() => searchInput.classList.remove('cbm-search-glow'), 1200);
                        }
                    } else if (e.key === 'Escape') {
                        const searchInput = document.getElementById('training-search-input');
                        if (searchInput && document.activeElement === searchInput) {
                            searchInput.blur();
                        }
                    }
                });

                // Keyboard horizontal scroll for wide tables + progressive click-to-sort
                document.addEventListener('keydown', function (e) {
                    const wrap = document.activeElement?.closest?.('.cbm-table-scroll');
                    if (!wrap) return;
                    if (e.key === 'ArrowRight') wrap.scrollBy({ left: 80, behavior: 'smooth' });
                    if (e.key === 'ArrowLeft') wrap.scrollBy({ left: -80, behavior: 'smooth' });
                });

                document.addEventListener('click', function (e) {
                    const th = e.target?.closest?.('table.is-sortable thead th[data-sort]');
                    if (!th) return;
                    const table = th.closest('table');
                    const tbody = table?.querySelector('tbody');
                    if (!tbody) return;
                    const colIdx = Array.from(th.parentNode.children).indexOf(th);
                    const asc = th.dataset.dir !== 'asc';
                    th.dataset.dir = asc ? 'asc' : 'desc';

                    const rows = Array.from(tbody.querySelectorAll('tr'));
                    rows.sort((a, b) => {
                        const aText = (a.children[colIdx]?.innerText || '').trim();
                        const bText = (b.children[colIdx]?.innerText || '').trim();
                        const aNum = parseFloat(aText.replace(/[^0-9.-]/g, ''));
                        const bNum = parseFloat(bText.replace(/[^0-9.-]/g, ''));
                        if (!Number.isNaN(aNum) && !Number.isNaN(bNum) && /^[0-9.,%\s-]+$/.test(aText) && /^[0-9.,%\s-]+$/.test(bText)) {
                            return asc ? aNum - bNum : bNum - aNum;
                        }
                        return asc ? aText.localeCompare(bText) : bText.localeCompare(aText);
                    });
                    rows.forEach((tr) => tbody.appendChild(tr));
                });
            }
        })();
    </script>
</div>

<div class="tr-root">
    <style>
        .tr-container { max-width: 54rem; margin: 0 auto; padding-bottom: 3rem; }
        .kd-sub { color: var(--cbm-text-muted); font-size: .78rem; line-height: 1.35; }
        .kd-empty { padding: 1.5rem 1rem; text-align: center; color: var(--cbm-text-muted); font-size: .85rem; }
        .tr-card { background: var(--cbm-card-bg); border: 1px solid var(--cbm-card-border); border-radius: 1.1rem; padding: 1.5rem; box-shadow: var(--cbm-card-shadow); margin-bottom: 1.25rem; }
        .cbm-light .tr-card { background: #ffffff !important; border-color: #e2e8f0 !important; box-shadow: 0 2px 0.75rem rgba(0,0,0,.05) !important; }
        .tr-header { display: flex; justify-content: space-between; align-items: flex-start; gap: 1.25rem; flex-wrap: wrap; margin-bottom: 1.5rem; }
        .tr-title { font-size: 1.35rem; font-weight: 800; color: var(--cbm-text); line-height: 1.2; }
        .cbm-light .tr-title { color: #0f172a !important; }
        .tr-sub { font-size: .85rem; color: var(--cbm-text-muted); margin-top: .25rem; }
        .tr-sec-title { font-size: .8rem; font-weight: 800; text-transform: uppercase; letter-spacing: .08em; color: var(--cbm-blue); margin-bottom: .85rem; display: flex; align-items: center; gap: .45rem; }

        .as-code-badge { font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; font-size: .8rem; font-weight: 700; background: rgba(77,159,255,.12); color: var(--cbm-blue); border: 1px solid rgba(77,159,255,.25); padding: .22rem .55rem; border-radius: .45rem; display: inline-block; }
        .cbm-light .as-code-badge { background: rgba(29,78,216,.08); color: #1d4ed8; border-color: rgba(29,78,216,.22); }
        .as-chip { display: inline-block; text-align: center; padding: .16rem .5rem; border-radius: 999px; font-size: .72rem; font-weight: 700; white-space: nowrap; }
        .as-status-badge { display: inline-flex; align-items: center; gap: .32rem; padding: .2rem .55rem; border-radius: 999px; font-size: .72rem; font-weight: 700; text-transform: uppercase; letter-spacing: .03em; border: 1px solid transparent; white-space: nowrap; }
        .as-dot { width: 5px; height: 5px; border-radius: 50%; background: currentColor; flex-shrink: 0; }
        .as-badge-good    { background: rgba(74,222,128,.15); color: #4ade80; border-color: rgba(74,222,128,.3); }
        .as-badge-repair  { background: rgba(251,191,36,.15); color: #fbbf24; border-color: rgba(251,191,36,.3); }
        .as-badge-bad     { background: rgba(248,113,113,.15); color: #f87171; border-color: rgba(248,113,113,.3); }
        .as-badge-lost    { background: rgba(148,163,184,.15); color: #94a3b8; border-color: rgba(148,163,184,.3); }
        .as-chip-new      { background: rgba(77,159,255,.15); color: #4d9fff; border: 1px solid rgba(77,159,255,.3); }
        .as-chip-second   { background: rgba(192,132,252,.15); color: #c084fc; border: 1px solid rgba(192,132,252,.3); }
        .as-chip-personal { background: rgba(167,139,250,.15); color: #a78bfa; border: 1px solid rgba(167,139,250,.3); }
        .as-chip-public   { background: rgba(251,191,36,.15); color: #fbbf24; border: 1px solid rgba(251,191,36,.3); }
        .as-chip-good     { background: rgba(74,222,128,.15); color: #4ade80; border: 1px solid rgba(74,222,128,.3); }
        .as-badge-done    { background: rgba(74,222,128,.15); color: #4ade80; border: 1px solid rgba(74,222,128,.3); }
        .cbm-light .as-badge-good    { background: rgba(22,163,74,.10); color: #15803d; border-color: rgba(22,163,74,.25); }
        .cbm-light .as-badge-repair  { background: rgba(217,119,6,.10); color: #b45309; border-color: rgba(217,119,6,.25); }
        .cbm-light .as-badge-bad     { background: rgba(220,38,38,.10); color: #b91c1c; border-color: rgba(220,38,38,.25); }
        .cbm-light .as-badge-lost    { background: rgba(100,116,139,.12); color: #475569; border-color: rgba(100,116,139,.25); }
        .cbm-light .as-chip-new      { background: rgba(29,78,216,.10); color: #1d4ed8; border-color: rgba(29,78,216,.25); }
        .cbm-light .as-chip-second   { background: rgba(124,58,237,.10); color: #6d28d9; border-color: rgba(124,58,237,.25); }
        .cbm-light .as-chip-personal { background: rgba(124,58,237,.10); color: #6d28d9; border-color: rgba(124,58,237,.25); }
        .cbm-light .as-chip-public   { background: rgba(217,119,6,.10); color: #b45309; border-color: rgba(217,119,6,.25); }
        .cbm-light .as-chip-good     { background: rgba(22,163,74,.10); color: #15803d; border-color: rgba(22,163,74,.25); }
        .cbm-light .as-badge-done    { background: rgba(22,163,74,.10); color: #15803d; border-color: rgba(22,163,74,.25); }

        .tr-holder-box { background: rgba(59,130,246,0.06); border: 1.5px solid rgba(59,130,246,0.22); border-radius: .9rem; padding: 1.15rem 1.35rem; margin-bottom: 1.25rem; }
        .cbm-light .tr-holder-box { background: #f0f7ff !important; border-color: #bfdbfe !important; }
        
        .tr-grid-2 { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 1rem; }
        .tr-grid-3 { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 1rem; }
        @media (max-width: 640px) { .tr-grid-2, .tr-grid-3 { grid-template-columns: 1fr; } }

        .tr-prop { margin-bottom: .6rem; }
        .tr-prop-lbl { font-size: .75rem; color: var(--cbm-text-muted); font-weight: 600; text-transform: uppercase; letter-spacing: .04em; }
        .tr-prop-val { font-size: .95rem; color: var(--cbm-text); font-weight: 700; margin-top: .15rem; }
        .cbm-light .tr-prop-val { color: #0f172a !important; }

        .tr-table { width: 100%; border-collapse: collapse; font-size: .85rem; }
        .tr-table th { background: var(--cbm-nav-hover); color: var(--cbm-text-muted); text-align: left; padding: .6rem .75rem; font-size: .72rem; text-transform: uppercase; letter-spacing: .05em; }
        .cbm-light .tr-table th { background: #f8fafc !important; color: #475569 !important; }
        .tr-table td { padding: .65rem .75rem; border-bottom: 1px solid var(--cbm-divider); color: var(--cbm-text); }
        .cbm-light .tr-table td { border-bottom-color: #f1f5f9 !important; color: #1e293b !important; }

        .tr-timeline-item { position: relative; padding-left: 1.75rem; padding-bottom: 1.25rem; border-left: 2px solid var(--cbm-divider); }
        .tr-timeline-item:last-child { border-left-color: transparent; padding-bottom: 0; }
        .tr-timeline-dot { position: absolute; left: -0.45rem; top: .1rem; width: .8rem; height: .8rem; border-radius: 50%; background: var(--cbm-blue); border: 2px solid var(--cbm-card-bg); }

        @media print {
            .cbm-sidebar, .cbm-topbar, .tr-no-print, footer { display: none !important; }
            .tr-container { max-width: 100% !important; padding: 0 !important; }
            .tr-card { border: 1px solid #000 !important; box-shadow: none !important; border-radius: 0 !important; print-color-adjust: exact; -webkit-print-color-adjust: exact; }
            body { background: #fff !important; color: #000 !important; }
        }
    </style>

    <div class="tr-container">
        {{-- Top Back & Action Bar --}}
        <div class="tr-no-print" style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1rem;flex-wrap:wrap;gap:.5rem;">
            <a href="{{ route('assets.index') }}" wire:navigate class="mod-action-btn">
                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right:.25rem;"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
                Kembali ke Asset Data
            </a>
            <div style="display:flex;gap:.5rem;">
                @if($asset)
                    @can('asset.manage')
                        <button type="button" wire:click="openMaintenanceModal" class="mod-btn-primary" style="padding:.4rem .85rem;font-size:.85rem;">
                            + Catat Servis
                        </button>
                    @endcan
                    <button type="button" onclick="window.print()" class="mod-action-btn">
                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right:.25rem;"><polyline points="6 9 6 2 18 2 18 9"></polyline><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path><rect x="6" y="14" width="12" height="8"></rect></svg>
                        Cetak
                    </button>
                @endif
            </div>
        </div>

        <x-flash />

        {{-- QR Verification Banner --}}
        @php
            $verBadgeClass = match ($verificationStatus) {
                'verified' => 'as-badge-good',
                'registered_legacy' => 'as-badge-repair',
                default => 'as-badge-bad',
            };
            $verLabel = match ($verificationStatus) {
                'verified' => 'VALID · ASET RESMI TERDAFTAR',
                'registered_legacy' => 'TERDAFTAR DI DATABASE',
                'tampered' => 'TANDA TANGAN QR TIDAK COCOK',
                default => 'TIDAK VALID · ASET TIDAK TERDAFTAR',
            };
            $verDesc = match ($verificationStatus) {
                'verified' => 'Kode aset ' . $asset?->code . ' dan tanda tangan digital QR terverifikasi asli milik sistem CBM.',
                'registered_legacy' => 'Kode aset ' . $asset?->code . ' ditemukan di database, namun stiker lama ini belum memiliki tanda tangan digital QR. Disarankan cetak ulang stiker QR baru.',
                'tampered' => 'Kode aset ' . $asset?->code . ' terdaftar, namun tanda tangan verifikasi QR tidak cocok. Periksa keaslian stiker fisik ini.',
                default => 'Kode ' . $code . ' tidak ditemukan dalam database inventaris aset CBM. Kemungkinan stiker palsu, salah cetak, atau aset sudah dihapus.',
            };
        @endphp
        <div class="tr-card" style="padding:1rem 1.25rem;">
            <div style="display:flex;align-items:center;justify-content:space-between;gap:.75rem;flex-wrap:wrap;">
                <div style="display:flex;flex-direction:column;gap:.35rem;min-width:0;">
                    <div>
                        <span class="as-status-badge {{ $verBadgeClass }}" style="font-size:.76rem;padding:.24rem .65rem;">
                            <span class="as-dot"></span>
                            {{ $verLabel }}
                        </span>
                    </div>
                    <div style="font-size:.84rem;color:var(--cbm-text-muted);line-height:1.45;">
                        {{ $verDesc }}
                    </div>
                </div>
                @if($verificationStatus === 'not_found')
                    <a href="{{ route('assets.index') }}" wire:navigate class="mod-btn-primary" style="text-decoration:none;">Kembali ke Asset Data</a>
                @endif
            </div>
        </div>

        @if($asset)
        {{-- Main Passport Header Card --}}
        <div class="tr-card">
            <div class="tr-header">
                <div style="display:flex;align-items:center;gap:.9rem;min-width:0;">
                    <div style="width:3.25rem;height:3.25rem;padding:.35rem;border-radius:.8rem;background:#ffffff;border:1px solid var(--cbm-card-border);display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                        <img src="{{ asset('images/lion-logo.png') }}" alt="Logo Batam Aero Technic" style="width:100%;height:100%;object-fit:contain;display:block;">
                    </div>
                    <div style="min-width:0;">
                        <div style="display:inline-flex;align-items:center;gap:.4rem;padding:.2rem .55rem;border-radius:.35rem;background:#ef4444;color:#fff;font-size:.7rem;font-weight:800;letter-spacing:.05em;margin-bottom:.4rem;">
                            BATAM AERO TECHNIC &middot; CABIN MAINTENANCE
                        </div>
                        <h1 class="tr-title">{{ $asset->name }}</h1>
                        <div class="tr-sub">
                            {{ $asset->type ?: 'Aset Operasional CBM' }}
                            @if($asset->brand) &middot; {{ $asset->brand }} @endif
                            @if($asset->color) &middot; {{ $asset->color }} @endif
                        </div>
                    </div>
                </div>

                {{-- QR Code Display --}}
                <div style="text-align:center;background:#ffffff;padding:.5rem;border-radius:.65rem;border:1px solid #cbd5e1;display:inline-flex;flex-direction:column;align-items:center;">
                    <img src="{{ $qrDataUri }}" alt="QR Aset {{ $asset->code }}" style="display:block;width:190px;height:190px;aspect-ratio:1/1;object-fit:contain;image-rendering:pixelated;background:#ffffff;">
                    <div style="display:inline-flex;align-items:center;gap:.3rem;font-size:.65rem;font-weight:800;color:#0f172a;font-family:monospace;margin-top:.3rem;padding-top:.25rem;border-top:1px dashed #cbd5e1;width:100%;justify-content:center;">
                        <img src="{{ asset('images/lion-logo.png') }}" alt="Logo BAT" style="width:13px;height:13px;object-fit:contain;display:block;">
                        <span>{{ $asset->barcode ?: $asset->code }}</span>
                    </div>
                </div>
            </div>

            {{-- Badges Strip --}}
            <div style="display:flex;gap:.5rem;align-items:center;flex-wrap:wrap;padding-top:1rem;border-top:1px dashed var(--cbm-divider);">
                @php
                    $cond = strtoupper($asset->condition ?? 'GOOD');
                    $isGood = in_array($cond, ['GOOD', 'BAIK']);
                    $isRepair = in_array($cond, ['UNDER REPAIR', 'PERBAIKAN']);
                    $isBad = in_array($cond, ['BAD', 'RUSAK']);
                    $badgeClass = $isGood ? 'as-badge-good' : ($isRepair ? 'as-badge-repair' : ($isBad ? 'as-badge-bad' : 'as-badge-lost'));
                    $isNew = strtoupper($asset->item_state ?? 'NEW') === 'NEW';
                @endphp
                <span class="as-status-badge {{ $badgeClass }}" style="font-size:.8rem;padding:.25rem .65rem;">
                    <span class="as-dot"></span>
                    KONDISI: {{ $asset->condition }}
                </span>
                <span class="as-chip {{ $isNew ? 'as-chip-new' : 'as-chip-second' }}" style="font-size:.8rem;padding:.25rem .65rem;">
                    STATUS: {{ $asset->item_state ?: 'NEW' }}
                </span>
                <span class="as-chip {{ $asset->user_type === 'PERSONAL' ? 'as-chip-personal' : 'as-chip-public' }}" style="font-size:.8rem;padding:.25rem .65rem;">
                    TIPE: {{ $asset->user_type }}
                </span>
                <span class="as-code-badge" style="font-size:.85rem;">
                    KODE: {{ $asset->code }}
                </span>
            </div>
        </div>

        {{-- Current Holder & Location Card --}}
        <div class="tr-card">
            <div class="tr-sec-title">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                Pemegang &amp; Lokasi Saat Ini
            </div>

            <div class="tr-holder-box">
                <div class="tr-grid-3">
                    <div class="tr-prop">
                        <div class="tr-prop-lbl">Nama Pemegang</div>
                        <div class="tr-prop-val" style="font-size:1.05rem;color:var(--cbm-blue);">
                            {{ $asset->pic_name ?: ($asset->activeAssignment?->holder_name ?: '-') }}
                        </div>
                    </div>
                    <div class="tr-prop">
                        <div class="tr-prop-lbl">NIK / ID</div>
                        <div class="tr-prop-val">
                            {{ $asset->pic_id_number ?: ($asset->activeAssignment?->employee?->nik ?: '-') }}
                        </div>
                    </div>
                    <div class="tr-prop">
                        <div class="tr-prop-lbl">Tipe Pemakai</div>
                        <div class="tr-prop-val">
                            {{ $asset->user_type === 'PERSONAL' ? 'Personal' : 'Public' }}
                        </div>
                    </div>
                </div>

                <div class="tr-grid-3" style="margin-top:.75rem;padding-top:.75rem;border-top:1px dashed rgba(59,130,246,0.2);">
                    <div class="tr-prop">
                        <div class="tr-prop-lbl">Lokasi Ruangan</div>
                        <div class="tr-prop-val">{{ $asset->room_name ?: '-' }}</div>
                    </div>
                    <div class="tr-prop">
                        <div class="tr-prop-lbl">Kode Ruangan</div>
                        <div class="tr-prop-val">{{ $asset->room_code ?: '-' }}</div>
                    </div>
                    <div class="tr-prop">
                        <div class="tr-prop-lbl">Station / Divisi</div>
                        <div class="tr-prop-val">{{ $asset->station ?: 'CGK' }} {{ $asset->division ? '· '.$asset->division->name : '' }}</div>
                    </div>
                </div>

                @if($asset->activeAssignment)
                    <div style="margin-top:.75rem;font-size:.8rem;color:var(--cbm-text-muted);">
                        Serah terima: <strong>{{ $asset->activeAssignment->assigned_at?->format('d M Y') ?? '-' }}</strong>
                        @if($asset->activeAssignment->due_back)
                            &middot; Batas Pemakaian: <strong>{{ $asset->activeAssignment->due_back->format('d M Y') }}</strong>
                        @endif
                    </div>
                @endif
            </div>

            <div class="tr-grid-3">
                <div class="tr-prop">
                    <div class="tr-prop-lbl">Tahun Perolehan</div>
                    <div class="tr-prop-val">{{ $asset->year ?: ($asset->acquired_at?->format('Y') ?? '-') }}</div>
                </div>
                <div class="tr-prop">
                    <div class="tr-prop-lbl">Kategori Inventaris</div>
                    <div class="tr-prop-val">{{ $asset->category ?: 'IT' }}</div>
                </div>
                <div class="tr-prop">
                    <div class="tr-prop-lbl">Jumlah Unit</div>
                    <div class="tr-prop-val">{{ $asset->qty_total }} {{ $asset->unit }}</div>
                </div>
            </div>
        </div>

        {{-- Maintenance & Repair History Card --}}
        <div class="tr-card">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1rem;flex-wrap:wrap;gap:.5rem;">
                <div class="tr-sec-title" style="margin-bottom:0;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"></path></svg>
                    Riwayat Servis &amp; Perbaikan
                </div>
                @can('asset.manage')
                    <button type="button" wire:click="openMaintenanceModal" class="mod-action-btn tr-no-print" style="color:var(--cbm-blue);">
                        + Catat Servis
                    </button>
                @endcan
            </div>

            @if($asset->maintenanceLogs->isEmpty())
                <div class="kd-empty" style="padding:1.5rem 1rem;">
                    Belum ada catatan servis atau kerusakan.<br>
                    <span class="kd-sub">Kondisi unit saat ini: {{ $asset->condition }}.</span>
                </div>
            @else
                <div style="margin-top:.75rem;">
                    @foreach($asset->maintenanceLogs as $m)
                        <div class="tr-timeline-item">
                            <div class="tr-timeline-dot" style="background: {{ $m->isCompleted() ? '#10b981' : '#f59e0b' }};"></div>
                            <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:.5rem;">
                                <div>
                                    <div style="display:flex;align-items:center;gap:.5rem;">
                                        <strong style="color:var(--cbm-text);font-size:.95rem;">{{ $m->ticket_no }}</strong>
                                        <span class="as-chip {{ $m->isCompleted() ? 'as-badge-done' : 'as-badge-repair' }}" style="font-size:.7rem;">
                                            {{ $m->status }}
                                        </span>
                                        <span class="kd-sub" style="font-size:.75rem;">{{ $m->maintenance_type }}</span>
                                    </div>
                                    <div style="color:var(--cbm-text);margin-top:.35rem;font-size:.9rem;">
                                        <strong>Kendala:</strong> {{ $m->issue_description }}
                                    </div>
                                    @if($m->action_taken)
                                        <div style="color:var(--cbm-text-muted);font-size:.85rem;margin-top:.25rem;">
                                            <strong>Tindakan:</strong> {{ $m->action_taken }}
                                        </div>
                                    @endif
                                    <div style="font-size:.75rem;color:var(--cbm-text-muted);margin-top:.35rem;">
                                        Teknisi/Vendor: <strong>{{ $m->technician_vendor ?: '-' }}</strong>
                                        &middot; Pelapor: {{ $m->reporter_name }}
                                    </div>
                                </div>
                                <div style="text-align:right;font-size:.75rem;color:var(--cbm-text-muted);">
                                    <div>Mulai: {{ $m->started_at?->format('d M Y') ?? '-' }}</div>
                                    @if($m->completed_at)
                                        <div style="color:#10b981;font-weight:700;">Selesai: {{ $m->completed_at->format('d M Y') }}</div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Assignment & BAST History Card --}}
        <div class="tr-card">
            <div class="tr-sec-title">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                Riwayat Serah Terima &amp; BAST
            </div>

            @if($asset->assignments->isEmpty())
                <div class="kd-empty" style="padding:1.5rem 1rem;">
                    Belum ada riwayat serah terima.
                </div>
            @else
                <div style="overflow-x:auto;">
                    <table class="tr-table">
                        <thead>
                            <tr>
                                <th>Penerima</th>
                                <th>Tipe</th>
                                <th>Tgl Serah Terima</th>
                                <th>Batas Pemakaian</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($asset->assignments as $asg)
                                <tr>
                                    <td>
                                        <strong>{{ $asg->holder_name }}</strong>
                                        @if($asg->employee)
                                            <div class="kd-sub">ID: {{ $asg->employee->nik }}</div>
                                        @endif
                                    </td>
                                    <td>{{ $asg->holder_type === 'employee' ? 'Karyawan' : 'Station' }}</td>
                                    <td>{{ $asg->assigned_at ? $asg->assigned_at->format('d/m/Y') : '-' }}</td>
                                    <td>{{ $asg->due_back ? $asg->due_back->format('d/m/Y') : '-' }}</td>
                                    <td>
                                        @if($asg->returned_at)
                                            <span class="as-chip as-chip-good">Kembali {{ $asg->returned_at->format('d M Y') }}</span>
                                        @else
                                            <span class="as-chip as-badge-repair">Sedang Digunakan</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
        @endif
    </div>

    {{-- MODAL INPUT MAINTENANCE / REPAIR --}}
    @if($isMaintenanceModalOpen && $asset)
        <div
            class="cbm-modal-overlay"
            style="display:flex;"
            x-data
            x-on:keydown.escape.window="$wire.closeMaintenanceModal()"
            wire:click.self="closeMaintenanceModal"
            role="dialog"
            aria-modal="true"
            aria-label="Catat Servis dan Perbaikan"
        >
            <div class="cbm-modal-panel" style="max-width:38rem;" @click.stop>
                <div class="cbm-modal-header">
                    <div style="min-width:0;">
                        <div class="cbm-modal-title">Catat Servis / Perbaikan</div>
                        <div class="cbm-modal-subtitle">{{ $asset->code }} &middot; {{ $asset->name }}</div>
                    </div>
                    <button type="button" wire:click="closeMaintenanceModal" class="cbm-modal-close" aria-label="Tutup">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <form wire:submit="saveMaintenance">
                    <div class="cbm-modal-body">
                        <div class="tr-grid-2">
                            <div class="cbm-form-group">
                                <label class="cbm-form-label" for="tr-m-type">Jenis Servis *</label>
                                <div class="cbm-select-wrap">
                                    <select id="tr-m-type" wire:model="maintenanceType" class="cbm-form-select">
                                        @foreach(app(\App\Services\Master\MasterSettings::class)->options('asset_maintenance_type') as $mtCode => $mtLabel)
                                            <option value="{{ $mtCode }}">{{ $mtLabel }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="cbm-form-group">
                                <label class="cbm-form-label" for="tr-m-status">Status *</label>
                                <div class="cbm-select-wrap">
                                    <select id="tr-m-status" wire:model="status" class="cbm-form-select">
                                        <option value="IN_PROGRESS">Dikerjakan</option>
                                        <option value="COMPLETED">Selesai</option>
                                        <option value="CANCELLED">Batal</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="cbm-form-group">
                            <label class="cbm-form-label" for="tr-m-issue">Kendala / Kerusakan *</label>
                            <textarea id="tr-m-issue" wire:model="issueDescription" class="cbm-form-textarea" rows="2" placeholder="Jelaskan kerusakan atau kendala barang..." required></textarea>
                            @error('issueDescription')<span class="mod-field-error">{{ $message }}</span>@enderror
                        </div>

                        <div class="cbm-form-group">
                            <label class="cbm-form-label" for="tr-m-action">Tindakan Perbaikan</label>
                            <textarea id="tr-m-action" wire:model="actionTaken" class="cbm-form-textarea" rows="2" placeholder="Tindakan servis, ganti part, dll."></textarea>
                        </div>

                        <div class="tr-grid-2">
                            <div class="cbm-form-group">
                                <label class="cbm-form-label" for="tr-m-vendor">Teknisi / Vendor</label>
                                <input id="tr-m-vendor" type="text" wire:model="technicianVendor" class="cbm-form-input" placeholder="Teknisi CBM atau vendor">
                            </div>
                            <div class="cbm-form-group">
                                <label class="cbm-form-label" for="tr-m-reporter">Pelapor</label>
                                <input id="tr-m-reporter" type="text" wire:model="reporterName" class="cbm-form-input" placeholder="Nama pelapor">
                            </div>
                        </div>

                        <div class="tr-grid-2" style="margin-bottom:0;">
                            <div class="cbm-form-group" style="margin-bottom:0;">
                                <label class="cbm-form-label" for="tr-m-cond">Kondisi Akhir *</label>
                                <div class="cbm-select-wrap">
                                    <select id="tr-m-cond" wire:model="conditionAfter" class="cbm-form-select">
                                        @foreach(app(\App\Services\Master\MasterSettings::class)->options('asset_condition') as $condCode => $condLabel)
                                            <option value="{{ $condCode }}">{{ $condLabel }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                @error('conditionAfter')<span class="mod-field-error">{{ $message }}</span>@enderror
                            </div>
                            <div class="cbm-form-group" style="margin-bottom:0;">
                                <label class="cbm-form-label" for="tr-m-start">Tgl Mulai</label>
                                <input id="tr-m-start" type="date" wire:model="startedAt" class="cbm-form-input">
                            </div>
                        </div>
                    </div>

                    <div class="cbm-modal-footer">
                        <button type="button" wire:click="closeMaintenanceModal" class="mod-btn-outline">Batal</button>
                        <button type="submit" class="mod-btn-primary">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>


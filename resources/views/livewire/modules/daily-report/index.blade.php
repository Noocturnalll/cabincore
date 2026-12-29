<div>
    {{-- Header --}}
    <div class="mod-header">
        <div class="mod-title-block">
            <div class="mod-title-accent mod-title-accent-blue">Database Utama CBM</div>
            <div class="mod-title">Daily Report &mdash; CBM</div>
            <div class="mod-subtitle">Ringkasan dan arsip harian WO, DMI, NSRDI, CML, DBI, dan AFML Cabin Maintenance.</div>
        </div>
        <div class="mod-actions">
            @if(Route::has('modules.reporting'))
                <a href="{{ route('modules.reporting', ['division' => 'cbm']) }}" wire:navigate class="mod-btn-primary" style="text-decoration:none;display:inline-flex;align-items:center;gap:.4rem;">
                    + Input / Import Reporting
                </a>
            @endif
            <button wire:click="exportExcel" class="mod-btn-outline" wire:loading.attr="disabled" wire:target="exportExcel" style="display:inline-flex;align-items:center;justify-content:center;gap:.4rem;">
                <span wire:loading.remove wire:target="exportExcel">
                    <span style="display:inline-flex;align-items:center;gap:.4rem;">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" style="width:1.25rem;height:1.25rem;"><path fill-rule="evenodd" d="M3 17a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1zm3.293-7.707a1 1 0 011.414 0L9 10.586V3a1 1 0 112 0v7.586l1.293-1.293a1 1 0 111.414 1.414l-3 3a1 1 0 01-1.414 0l-3-3a1 1 0 010-1.414z" clip-rule="evenodd"/></svg>
                        Export Excel
                    </span>
                </span>
                <span wire:loading wire:target="exportExcel">
                    <span style="display:inline-flex;align-items:center;gap:.4rem;">
                        <svg style="width:1.25rem;height:1.25rem;animation:spin 1s linear infinite;" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" opacity="0.25"></circle><path fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z" opacity="0.75"></path></svg>
                        Mengexport...
                    </span>
                </span>
            </button>
            <button type="button" wire:click="openWaModal" class="mod-btn-primary" style="background:#238636;border-color:#2ea043;display:inline-flex;align-items:center;gap:.4rem;box-shadow:0 3px 10px rgba(35,134,54,.25);">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" style="width:1.1rem;height:1.1rem;">
                    <path fill-rule="evenodd" d="M1.5 4.5a3 3 0 013-3h1.372c.86 0 1.61.586 1.819 1.42l1.105 4.423a1.875 1.875 0 01-.694 1.955l-1.293.97c-.135.101-.164.249-.126.352a11.285 11.285 0 006.697 6.697c.103.038.251.009.352-.126l.97-1.293a1.875 1.875 0 011.955-.694l4.423 1.105c.834.209 1.42.959 1.42 1.82V19.5a3 3 0 01-3 3h-2.25C8.552 22.5 1.5 15.448 1.5 6.75V4.5z" clip-rule="evenodd" />
                </svg>
                Kirim Laporan WA
            </button>
            <button wire:click="generateCodReport" class="mod-btn-outline" wire:loading.attr="disabled" wire:target="generateCodReport" style="display:inline-flex;align-items:center;justify-content:center;gap:.4rem;">
                <span wire:loading.remove wire:target="generateCodReport">
                    <span style="display:inline-flex;align-items:center;gap:.4rem;">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" style="width:1.2rem;height:1.2rem;"><path fill-rule="evenodd" d="M4 4a2 2 0 012-2h4.586A2 2 0 0112 2.586L15.414 6A2 2 0 0116 7.414V16a2 2 0 01-2 2H6a2 2 0 01-2-2V4zm2 6a1 1 0 011-1h6a1 1 0 110 2H7a1 1 0 01-1-1zm1 3a1 1 0 100 2h6a1 1 0 100-2H7z" clip-rule="evenodd"/></svg>
                        Format COD
                    </span>
                </span>
                <span wire:loading wire:target="generateCodReport">
                    <span style="display:inline-flex;align-items:center;gap:.4rem;">
                        <svg style="width:1.2rem;height:1.2rem;animation:spin 1s linear infinite;" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" opacity="0.25"></circle><path fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z" opacity="0.75"></path></svg>
                        Memuat...
                    </span>
                </span>
            </button>
        </div>
    </div>
    <x-flash />
    @if ($errors->any())
        <div class="cbm-flash cbm-flash-error" role="alert" style="margin-bottom:1rem;">{{ $errors->first() }}</div>
    @endif

    {{-- Main Card --}}
    <div class="mod-card mod-card-accent-blue">
        {{-- Sub-tabs (Single Row - Clean & Fluid) --}}
        <div class="cbm-tabs" style="padding-top: 0.5rem;">
            <button type="button" wire:click="setTab('summary')" class="cbm-tab {{ $activeTab === 'summary' ? 'active' : '' }}">Summary CBM</button>
            <button type="button" wire:click="setTab('wo')" class="cbm-tab {{ in_array($activeTab, ['wo', 'dja-wo', 'unplanned-wo'], true) ? 'active' : '' }}">WO</button>
            <button type="button" wire:click="setTab('dmi')" class="cbm-tab {{ in_array($activeTab, ['dmi', 'dja-dmi', 'unplanned-dmi'], true) ? 'active' : '' }}">DMI</button>
            <button type="button" wire:click="setTab('nsrdi')" class="cbm-tab {{ in_array($activeTab, ['nsrdi', 'dja-nsrdi', 'unplanned-nsrdi'], true) ? 'active' : '' }}">NSRDI</button>
            <button type="button" wire:click="setTab('cml')" class="cbm-tab {{ in_array($activeTab, ['cml', 'dbi'], true) ? 'active' : '' }}">CML &amp; DBI</button>
            <button type="button" wire:click="setTab('afml')" class="cbm-tab {{ $activeTab === 'afml' ? 'active' : '' }}">AFML</button>
            <button type="button" wire:click="setTab('station-feedback')" class="cbm-tab {{ $activeTab === 'station-feedback' ? 'active' : '' }}">Feedback Station</button>
            <button type="button" wire:click="setTab('anomalies')" class="cbm-tab {{ $activeTab === 'anomalies' ? 'active' : '' }}">
                Review Duplikasi &amp; Hold
                @if(($anomalyCount ?? 0) > 0)
                    <span style="margin-left: .4rem; background: rgba(248, 81, 73, 0.2); color: #f87171; border: 1px solid rgba(248, 81, 73, 0.4); border-radius: 999px; padding: .05rem .45rem; font-size: .72rem; font-weight: 700;">{{ $anomalyCount }}</span>
                @endif
            </button>
        </div>

        @if(in_array($activeTab, ['wo', 'dja-wo', 'unplanned-wo', 'dmi', 'dja-dmi', 'unplanned-dmi', 'nsrdi', 'dja-nsrdi', 'unplanned-nsrdi'], true))
            <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:.75rem; padding:.75rem 1.25rem 0;">
                <div style="display:inline-flex; align-items:center; gap:.35rem; background:var(--cbm-nav-hover); padding:.25rem; border-radius:.5rem; border:1px solid var(--cbm-card-border);">
                    <button type="button" wire:click="setSourceFilter('all')" style="padding:.3rem .75rem; font-size:.78rem; font-weight:600; border-radius:.35rem; border:none; cursor:pointer; background:{{ $sourceFilter === 'all' ? 'var(--cbm-primary, #2563eb)' : 'transparent' }}; color:{{ $sourceFilter === 'all' ? '#fff' : 'var(--cbm-text-muted)' }};">
                        All Sources
                    </button>
                    <button type="button" wire:click="setSourceFilter('dja')" style="padding:.3rem .75rem; font-size:.78rem; font-weight:600; border-radius:.35rem; border:none; cursor:pointer; background:{{ $sourceFilter === 'dja' ? 'var(--cbm-primary, #2563eb)' : 'transparent' }}; color:{{ $sourceFilter === 'dja' ? '#fff' : 'var(--cbm-text-muted)' }};">
                        Planned (DJA)
                    </button>
                    <button type="button" wire:click="setSourceFilter('unplanned')" style="padding:.3rem .75rem; font-size:.78rem; font-weight:600; border-radius:.35rem; border:none; cursor:pointer; background:{{ $sourceFilter === 'unplanned' ? 'var(--cbm-primary, #2563eb)' : 'transparent' }}; color:{{ $sourceFilter === 'unplanned' ? '#fff' : 'var(--cbm-text-muted)' }};">
                        Unplanned (Closed)
                    </button>
                </div>
                @if(in_array($activeTab, ['wo', 'dja-wo', 'unplanned-wo', 'dmi', 'dja-dmi', 'unplanned-dmi'], true) && $sourceFilter === 'unplanned')
                    <span style="font-size:.75rem; color:var(--cbm-text-muted);">
                        Unplanned {{ in_array($activeTab, ['wo', 'dja-wo', 'unplanned-wo'], true) ? 'WO' : 'DMI' }} tersimpan khusus di database lokal CBM (tidak dikirim ke Google Sheet DJA R01).
                    </span>
                @elseif(in_array($activeTab, ['nsrdi', 'dja-nsrdi', 'unplanned-nsrdi'], true) && $sourceFilter === 'unplanned')
                    <span style="font-size:.75rem; color:var(--cbm-text-muted);">
                        Unplanned NSRDI tersinkronisasi 2 arah (Fix &amp; Match) dengan tab Unplanned NSRD di Google Sheet DJA R01.
                    </span>
                @endif
            </div>
        @elseif(in_array($activeTab, ['cml', 'dbi'], true))
            <div style="display:flex; align-items:center; gap:.75rem; padding:.75rem 1.25rem 0;">
                <div style="display:inline-flex; align-items:center; gap:.35rem; background:var(--cbm-nav-hover); padding:.25rem; border-radius:.5rem; border:1px solid var(--cbm-card-border);">
                    <button type="button" wire:click="setCmlKindFilter('all')" style="padding:.3rem .75rem; font-size:.78rem; font-weight:600; border-radius:.35rem; border:none; cursor:pointer; background:{{ $cmlKindFilter === 'all' ? 'var(--cbm-primary, #2563eb)' : 'transparent' }}; color:{{ $cmlKindFilter === 'all' ? '#fff' : 'var(--cbm-text-muted)' }};">
                        All CML &amp; DBI
                    </button>
                    <button type="button" wire:click="setCmlKindFilter('CML')" style="padding:.3rem .75rem; font-size:.78rem; font-weight:600; border-radius:.35rem; border:none; cursor:pointer; background:{{ $cmlKindFilter === 'CML' ? 'var(--cbm-primary, #2563eb)' : 'transparent' }}; color:{{ $cmlKindFilter === 'CML' ? '#fff' : 'var(--cbm-text-muted)' }};">
                        CML
                    </button>
                    <button type="button" wire:click="setCmlKindFilter('DBI')" style="padding:.3rem .75rem; font-size:.78rem; font-weight:600; border-radius:.35rem; border:none; cursor:pointer; background:{{ $cmlKindFilter === 'DBI' ? 'var(--cbm-primary, #2563eb)' : 'transparent' }}; color:{{ $cmlKindFilter === 'DBI' ? '#fff' : 'var(--cbm-text-muted)' }};">
                        DBI
                    </button>
                </div>
            </div>
        @elseif($activeTab === 'afml')
            <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:.75rem; padding:.75rem 1.25rem 0;">
                <span style="font-size:.75rem; color:var(--cbm-text-muted);">
                    Daftar dokumen <strong>AFML (Aircraft Flight Maintenance Log)</strong> Cabin Maintenance &mdash; terpisah dari tab dan perhitungan CML &amp; DBI.
                </span>
            </div>
        @elseif($activeTab === 'anomalies')
            <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:.75rem; padding:.75rem 1.25rem 0;">
                <div style="display:inline-flex; align-items:center; gap:.35rem; background:var(--cbm-nav-hover); padding:.25rem; border-radius:.5rem; border:1px solid var(--cbm-card-border);">
                    <button type="button" wire:click="setAnomalyFilter('all')" style="padding:.3rem .75rem; font-size:.78rem; font-weight:600; border-radius:.35rem; border:none; cursor:pointer; background:{{ $anomalyFilter === 'all' ? 'var(--cbm-primary, #2563eb)' : 'transparent' }}; color:{{ $anomalyFilter === 'all' ? '#fff' : 'var(--cbm-text-muted)' }};">
                        All Review
                    </button>
                    <button type="button" wire:click="setAnomalyFilter('duplicate')" style="padding:.3rem .75rem; font-size:.78rem; font-weight:600; border-radius:.35rem; border:none; cursor:pointer; background:{{ $anomalyFilter === 'duplicate' ? 'var(--cbm-primary, #2563eb)' : 'transparent' }}; color:{{ $anomalyFilter === 'duplicate' ? '#fff' : 'var(--cbm-text-muted)' }};">
                        No. Doc Double (Sudah Closed)
                    </button>
                    <button type="button" wire:click="setAnomalyFilter('open_held')" style="padding:.3rem .75rem; font-size:.78rem; font-weight:600; border-radius:.35rem; border:none; cursor:pointer; background:{{ $anomalyFilter === 'open_held' ? 'var(--cbm-primary, #2563eb)' : 'transparent' }}; color:{{ $anomalyFilter === 'open_held' ? '#fff' : 'var(--cbm-text-muted)' }};">
                        Status Open Ditahan (Non-DJA)
                    </button>
                </div>
                <span style="font-size:.75rem; color:var(--cbm-text-muted);">
                    Memisahkan dokumen double dan dokumen Open non-DJA agar data utama tetap bersih.
                </span>
            </div>
        @endif

        <div class="mod-hint" style="margin:1rem 1.25rem 0;background:var(--cbm-nav-hover);color:var(--cbm-text-muted);border-color:var(--cbm-card-border);">
            Arsip menampilkan data <strong>sebelum {{ \Carbon\Carbon::parse($cutoffDate)->locale('id')->isoFormat('D MMMM YYYY') }}</strong>; data hari aktif ada di modul masing-masing.
        </div>

        @if(array_sum($held) > 0)
            <div class="mod-hint mod-hint-warn" style="margin:1rem 1.25rem 0;">
                <strong>{{ array_sum($held) }} log belum masuk arsip</strong>
                ({{ collect($held)->filter()->map(fn ($n, $k) => $n.' '.strtoupper($k))->implode(', ') }}):
                sudah lewat cutoff tetapi masih Open tanpa code reason + remarks. Lengkapi di modul WO / DMI / NSRDI, lalu otomatis masuk ke sini.
            </div>
        @endif

        @if($activeTab === 'station-feedback')
            <div style="padding:1.25rem;">
                {{-- Top Control Bar --}}
                <div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:1rem; margin-bottom:1.25rem; background:var(--cbm-nav-hover); border:1px solid var(--cbm-card-border); border-radius:.75rem; padding:.85rem 1.15rem;">
                    <div style="display:flex; align-items:center; gap:.75rem; flex-wrap:wrap;">
                        <div style="display:flex; align-items:center; gap:.4rem;">
                            <span style="font-size:.82rem; font-weight:700; color:var(--cbm-text);">Tanggal Operasional:</span>
                            <input type="date" wire:model.live="feedbackDate" class="cbm-input-control" style="padding:.32rem .6rem; font-size:.82rem;">
                        </div>
                        <div style="display:flex; align-items:center; gap:.35rem;">
                            <button type="button" wire:click="setFeedbackDate('yesterday')" style="background:var(--cbm-bg-subtle); border:1px solid var(--cbm-card-border); color:var(--cbm-text); border-radius:6px; padding:.3rem .65rem; font-size:.78rem; cursor:pointer; font-weight:600;">
                                H-1 (Kemarin)
                            </button>
                            <button type="button" wire:click="setFeedbackDate('today')" style="background:var(--cbm-bg-subtle); border:1px solid var(--cbm-card-border); color:var(--cbm-text); border-radius:6px; padding:.3rem .65rem; font-size:.78rem; cursor:pointer; font-weight:600;">
                                Hari Ini
                            </button>
                        </div>
                    </div>

                    <div style="display:flex; align-items:center; gap:.65rem; flex-wrap:wrap;">
                        {{-- Search Station --}}
                        <input type="text" wire:model.live.debounce.300ms="feedbackSearch" placeholder="Cari station (CGK, DPS...)" class="cbm-input-control" style="padding:.32rem .65rem; font-size:.82rem; width:180px;">

                        {{-- Realtime Refresh Button --}}
                        <button type="button" wire:click="refreshRealtime" wire:loading.attr="disabled" wire:target="refreshRealtime" class="mod-btn-primary" style="padding:.35rem .85rem; font-size:.8rem; display:inline-flex; align-items:center; gap:.4rem;">
                            <span wire:loading.remove wire:target="refreshRealtime">
                                <svg xmlns="http://www.w3.org/2000/svg" style="width:1rem;height:1rem;" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99" /></svg>
                                Tarik Data Real-time
                            </span>
                            <span wire:loading wire:target="refreshRealtime">
                                Menarik Data...
                            </span>
                        </button>
                    </div>
                </div>

                {{-- Status Stats Cards --}}
                <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(220px, 1fr)); gap:1rem; margin-bottom:1.25rem;">
                    <div style="background:var(--cbm-nav-hover); border:1px solid var(--cbm-card-border); border-radius:.75rem; padding:1rem;">
                        <div style="font-size:.78rem; font-weight:700; color:var(--cbm-text-muted); text-transform:uppercase;">Total Station Aktif</div>
                        <div style="font-size:1.75rem; font-weight:800; color:var(--cbm-text); margin-top:.35rem;">{{ $logs['total_stations'] ?? 0 }}</div>
                        <div style="font-size:.75rem; color:var(--cbm-text-muted); margin-top:.2rem;">Master Airport Seluruh Station</div>
                    </div>

                    <div style="background:rgba(35, 134, 54, 0.08); border:1px solid rgba(35, 134, 54, 0.3); border-radius:.75rem; padding:1rem;">
                        <div style="display:flex; justify-content:space-between; align-items:center;">
                            <div style="font-size:.78rem; font-weight:700; color:#3A4EFB; text-transform:uppercase;">Sudah Lapor</div>
                            <span style="background:rgba(16, 185, 129, 0.16); color:#3A4EFB; font-size:.75rem; font-weight:800; padding:.15rem .5rem; border-radius:999px;">{{ $logs['percentage'] ?? 0 }}%</span>
                        </div>
                        <div style="font-size:1.75rem; font-weight:800; color:#3A4EFB; margin-top:.35rem;">{{ $logs['submitted_count'] ?? 0 }}</div>
                        <div style="font-size:.75rem; color:var(--cbm-text-muted); margin-top:.2rem;">Laporan WO / DMI / NSRDI / CML / AFML masuk</div>
                    </div>

                    <div style="background:rgba(248, 81, 73, 0.08); border:1px solid rgba(248, 81, 73, 0.3); border-radius:.75rem; padding:1rem;">
                        <div style="font-size:.78rem; font-weight:700; color:#252943; text-transform:uppercase;">Belum Lapor</div>
                        <div style="font-size:1.75rem; font-weight:800; color:#252943; margin-top:.35rem;">{{ $logs['missing_count'] ?? 0 }}</div>
                        <div style="font-size:.75rem; color:var(--cbm-text-muted); margin-top:.2rem;">Belum ada laporan harian pada tanggal ini</div>
                    </div>
                </div>

                {{-- Filter Pills --}}
                <div style="display:flex; align-items:center; gap:.5rem; margin-bottom:1rem; flex-wrap:wrap;">
                    <span style="font-size:.8rem; font-weight:700; color:var(--cbm-text-muted);">Filter:</span>
                    <button type="button" wire:click="$set('feedbackFilter', 'all')" style="border-radius:999px; padding:.28rem .8rem; font-size:.78rem; font-weight:700; cursor:pointer; border:1px solid var(--cbm-card-border); background:{{ $feedbackFilter === 'all' ? 'var(--cbm-primary)' : 'transparent' }}; color:{{ $feedbackFilter === 'all' ? 'var(--cbm-primary-text)' : 'var(--cbm-text)' }};">
                        All Station ({{ $logs['total_stations'] ?? 0 }})
                    </button>
                    <button type="button" wire:click="$set('feedbackFilter', 'missing')" style="border-radius:999px; padding:.28rem .8rem; font-size:.78rem; font-weight:700; cursor:pointer; border:1px solid rgba(239,68,68,0.4); background:{{ $feedbackFilter === 'missing' ? '#252943' : 'transparent' }}; color:{{ $feedbackFilter === 'missing' ? '#fff' : '#252943' }};">
                        Belum Lapor ({{ $logs['missing_count'] ?? 0 }})
                    </button>
                    <button type="button" wire:click="$set('feedbackFilter', 'submitted')" style="border-radius:999px; padding:.28rem .8rem; font-size:.78rem; font-weight:700; cursor:pointer; border:1px solid rgba(16,185,129,0.4); background:{{ $feedbackFilter === 'submitted' ? '#3A4EFB' : 'transparent' }}; color:{{ $feedbackFilter === 'submitted' ? '#fff' : '#3A4EFB' }};">
                        Sudah Lapor ({{ $logs['submitted_count'] ?? 0 }})
                    </button>
                </div>

                {{-- Table --}}
                <div class="cbm-table-container">
                    <table class="cbm-table" style="width:100%;">
                        <thead>
                            <tr>
                                <th style="width:50px;">NO</th>
                                <th>KODE STATION</th>
                                <th>AIRPORT NAME</th>
                                <th style="text-align:center;">STATUS FEEDBACK</th>
                                <th style="text-align:center;">WO</th>
                                <th style="text-align:center;">DMI</th>
                                <th style="text-align:center;">NSRDI</th>
                                <th style="text-align:center;">CML</th>
                                <th style="text-align:center;">AFML</th>
                                <th style="text-align:center; background:var(--cbm-bg-subtle);">TOTAL REKOR</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($logs['rows'] ?? [] as $idx => $r)
                                <tr>
                                    <td>{{ $idx + 1 }}</td>
                                    <td style="font-weight:800; font-size:.95rem; letter-spacing:0.04em;">
                                        <span style="background:var(--cbm-bg-subtle); padding:.2rem .45rem; border-radius:4px; border:1px solid var(--cbm-card-border);">
                                            {{ $r['code'] }}
                                        </span>
                                    </td>
                                    <td>{{ $r['name'] }}</td>
                                    <td style="text-align:center;">
                                        @if($r['is_submitted'])
                                            <span class="mod-badge-closed">
                                                <svg xmlns="http://www.w3.org/2000/svg" style="width:.85rem;height:.85rem;" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd" /></svg>
                                                Terecord
                                            </span>
                                        @else
                                            <span class="mod-badge-open">
                                                <svg xmlns="http://www.w3.org/2000/svg" style="width:.85rem;height:.85rem;" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd" /></svg>
                                                Belum Terecord
                                            </span>
                                        @endif
                                    </td>
                                    <td style="text-align:center;">{{ $r['wo'] ?: '-' }}</td>
                                    <td style="text-align:center;">{{ $r['dmi'] ?: '-' }}</td>
                                    <td style="text-align:center;">{{ $r['nsrdi'] ?: '-' }}</td>
                                    <td style="text-align:center;">{{ $r['cml'] ?: '-' }}</td>
                                    <td style="text-align:center;">{{ ($r['afml'] ?? 0) ?: '-' }}</td>
                                    <td style="text-align:center; font-weight:800; background:var(--cbm-bg-subtle); font-size:.92rem;">
                                        {{ $r['total'] ?: '-' }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="10" style="text-align:center; padding:2rem; color:var(--cbm-text-muted);">
                                        Tidak ada station yang cocok dengan filter atau pencarian.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @else

        @if($activeTab === 'summary')
            <x-log-toolbar mode="date" :active="(bool) $dateFilter" />
            @php
                $cbmTotals = ['WO' => 0, 'DMI' => 0, 'NSRDI' => 0, 'CML' => 0, 'DBI' => 0, 'AFML' => 0, 'TOTAL' => 0];
                foreach (is_iterable($logs) ? $logs : [] as $rowSum) {
                    if (is_array($rowSum)) {
                        $cbmTotals['WO'] += (int) ($rowSum['WO'] ?? 0);
                        $cbmTotals['DMI'] += (int) ($rowSum['DMI'] ?? 0);
                        $cbmTotals['NSRDI'] += (int) ($rowSum['NSRDI'] ?? 0);
                        $cbmTotals['CML'] += (int) ($rowSum['CML'] ?? 0);
                        $cbmTotals['DBI'] += (int) ($rowSum['DBI'] ?? 0);
                        $cbmTotals['AFML'] += (int) ($rowSum['AFML'] ?? 0);
                        $cbmTotals['TOTAL'] += (int) ($rowSum['TOTAL'] ?? 0);
                    }
                }
            @endphp
            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(145px, 1fr)); gap:.75rem; padding:0 1.25rem .85rem;">
                <div style="background:var(--cbm-nav-hover); border:1px solid var(--cbm-card-border); border-radius:.65rem; padding:.75rem .95rem;">
                    <div style="font-size:.7rem; font-weight:700; color:var(--cbm-text-muted); text-transform:uppercase;">Total WO</div>
                    <div style="font-size:1.35rem; font-weight:800; color:var(--cbm-text); margin-top:.15rem;">{{ number_format($cbmTotals['WO']) }}</div>
                </div>
                <div style="background:var(--cbm-nav-hover); border:1px solid var(--cbm-card-border); border-radius:.65rem; padding:.75rem .95rem;">
                    <div style="font-size:.7rem; font-weight:700; color:var(--cbm-text-muted); text-transform:uppercase;">Total DMI</div>
                    <div style="font-size:1.35rem; font-weight:800; color:var(--cbm-text); margin-top:.15rem;">{{ number_format($cbmTotals['DMI']) }}</div>
                </div>
                <div style="background:var(--cbm-nav-hover); border:1px solid var(--cbm-card-border); border-radius:.65rem; padding:.75rem .95rem;">
                    <div style="font-size:.7rem; font-weight:700; color:var(--cbm-text-muted); text-transform:uppercase;">Total NSRDI CBM</div>
                    <div style="font-size:1.35rem; font-weight:800; color:var(--cbm-text); margin-top:.15rem;">{{ number_format($cbmTotals['NSRDI']) }}</div>
                </div>
                <div style="background:var(--cbm-nav-hover); border:1px solid var(--cbm-card-border); border-radius:.65rem; padding:.75rem .95rem;">
                    <div style="font-size:.7rem; font-weight:700; color:var(--cbm-text-muted); text-transform:uppercase;">CML Transit / Defect</div>
                    <div style="font-size:1.35rem; font-weight:800; color:var(--cbm-text); margin-top:.15rem;">{{ number_format($cmlBreakdown['transit_check'] ?? 0) }} / {{ number_format($cmlBreakdown['defect_cml'] ?? 0) }}</div>
                </div>
                <div style="background:var(--cbm-nav-hover); border:1px solid var(--cbm-card-border); border-radius:.65rem; padding:.75rem .95rem;">
                    <div style="font-size:.7rem; font-weight:700; color:var(--cbm-text-muted); text-transform:uppercase;">Total DBI</div>
                    <div style="font-size:1.35rem; font-weight:800; color:var(--cbm-text); margin-top:.15rem;">{{ number_format($cmlBreakdown['dbi'] ?? 0) }}</div>
                </div>
                <div style="background:var(--cbm-nav-hover); border:1px solid var(--cbm-card-border); border-radius:.65rem; padding:.75rem .95rem; border-left:3px solid #33A4FA;">
                    <div style="font-size:.7rem; font-weight:700; color:#fbbf24; text-transform:uppercase;">Total AFML</div>
                    <div style="font-size:1.35rem; font-weight:800; color:#fbbf24; margin-top:.15rem;">{{ number_format($cbmTotals['AFML']) }}</div>
                </div>
                <div style="background:var(--cbm-nav-hover); border:1px solid var(--cbm-card-border); border-radius:.65rem; padding:.75rem .95rem; border-left:3px solid #3A4EFB;">
                    <div style="font-size:.7rem; font-weight:700; color:#60a5fa; text-transform:uppercase;">Total Dokumen CBM</div>
                    <div style="font-size:1.35rem; font-weight:800; color:#60a5fa; margin-top:.15rem;">{{ number_format($cbmTotals['TOTAL']) }}</div>
                </div>
            </div>
        @else
            <x-log-toolbar :logs="$logs" mode="date" :active="(bool) ($search || $dateFilter)" placeholder="Cari data..." />
        @endif

        @if(($canDelete ?? false) && in_array($activeTab, ['wo', 'dja-wo', 'unplanned-wo', 'dmi', 'dja-dmi', 'unplanned-dmi', 'nsrdi', 'dja-nsrdi', 'unplanned-nsrdi', 'cml', 'dbi', 'afml'], true) && count($selectedLogs ?? []) > 0)
            <div style="display:flex;align-items:center;justify-content:space-between;gap:1rem;background:rgba(248,113,113,0.1);border:1px solid rgba(248,113,113,0.35);border-radius:.65rem;padding:.75rem 1rem;margin:.85rem 1.25rem 0;flex-wrap:wrap;">
                <div style="display:flex;align-items:center;gap:.6rem;flex-wrap:wrap;">
                    <span style="font-weight:700;color:var(--cbm-text);font-size:.84rem;">
                        <span style="background:#252943;color:#fff;border-radius:999px;padding:.15rem .55rem;font-size:.76rem;font-weight:800;">{{ count($selectedLogs) }}</span>
                        data terpilih
                    </span>
                    <span style="font-size:.75rem;color:var(--cbm-text-muted);">Hapus hanya di database lokal CBM (GSS R01 tidak berubah).</span>
                </div>
                <div style="display:flex;align-items:center;gap:.45rem;">
                    <button type="button" wire:click="$set('selectedLogs', [])" class="mod-btn-outline" style="padding:.35rem .75rem;font-size:.78rem;">Batal</button>
                    <button type="button" wire:click="deleteSelectedLogs"
                            wire:confirm="Hapus {{ count($selectedLogs) }} data terpilih dari database lokal CBM saja? Data di Google Spreadsheet R01 TIDAK akan terhapus."
                            class="mod-btn-primary" style="background:#252943;border-color:#252943;padding:.35rem .85rem;font-size:.78rem;">
                        Hapus Terpilih ({{ count($selectedLogs) }})
                    </button>
                </div>
            </div>
        @endif

        {{-- Dynamic Tables Content --}}
        <div class="mod-table-wrap">
            <table class="mod-table" style="white-space: nowrap;">
                
                {{-- 1. WO Format (DJA Order) --}}
                @if(in_array($activeTab, ['wo', 'dja-wo', 'unplanned-wo'], true))
                    <thead>
                        <tr>
                            @if($canDelete ?? false)<th style="width:2.5rem;text-align:center;">PILIH</th>@endif
                            <th>REFRESH DATE</th>
                            <th>WG</th>
                            <th>AC REG</th>
                            <th>WO</th>
                            <th>WO CAT</th>
                            <th>WO DESCRIPTION</th>
                            <th>TASK CARD</th>
                            <th>TASK CARD DESCRIPTION</th>
                            <th>RII / ETOPS / ERU / IERA</th>
                            <th>MAN HOURS</th>
                            <th>SITE</th>
                            <th>DUE DATE WO</th>
                            <th>CLASS WO</th>
                            <th>MATERIALS</th>
                            <th>TOOLS</th>
                            <th>PN PICKLIST</th>
                            <th>OPERATOR</th>
                            <th>TYPE</th>
                            <th>PLAN STA</th>
                            <th>PLAN DATE</th>
                            <th>REMARKS PPC WG TO LM</th>
                            <th>PLANNER</th>
                            <th>PPC ONDUTY</th>
                            <th>STATUS WO</th>
                            <th>CLOSE DATE</th>
                            <th>ACT STA</th>
                            <th>REASON OPEN</th>
                            <th>CODE OPEN</th>
                            <th>HIGHLIGHT</th>
                            @if($canDelete ?? false)<th style="text-align:right;">ACTION</th>@endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($logs as $log)
                            <tr wire:key="dr-wo-{{ $log->id }}">
                                @if($canDelete ?? false)
                                    <td style="text-align:center;">
                                        <input type="checkbox" wire:model.live="selectedLogs" value="{{ $log->id }}" style="width:1rem;height:1rem;accent-color:#252943;cursor:pointer;">
                                    </td>
                                @endif
                                <td>{{ $log->refresh_date ? \Carbon\Carbon::parse($log->refresh_date)->format('d M Y') : ($log->dailyJobAssignment ? \Carbon\Carbon::parse($log->dailyJobAssignment->date)->format('d M Y') : ($log->date ? \Carbon\Carbon::parse($log->date)->format('d M Y') : '')) }}</td>
                                <td>{{ $log->work_group ?? '' }}</td>
                                <td>
                                    <div class="mod-aircraft-name">{{ $log->aircraft_registration ?? '' }}</div>
                                    <div class="mod-aircraft-sub">
                                        @if($log->dja_id)
                                            <span class="mod-type-planned">Planned</span>
                                        @else
                                            <span class="mod-type-unplanned">Unplanned</span>
                                        @endif
                                    </div>
                                </td>
                                <td>{{ $log->wo_number ?? '' }}</td>
                                <td>{{ $log->wo_category ?? '' }}</td>
                                <td><x-text-popup :text="$log->description ?? ''" title="WO Description" /></td>
                                <td>{{ $log->task_card ?? '' }}</td>
                                <td><x-text-popup :text="$log->task_card_description ?? ''" title="Task Card Description" /></td>
                                <td>{{ $log->rii ?: ($log->etops ?: ($log->eru ?: ($log->iera ?: ''))) }}</td>
                                <td>{{ $log->man_hour ?? '' }}</td>
                                <td>{{ $log->site ?? '' }}</td>
                                <td>{{ $log->due_date_wo?->format('d M Y') }}</td>
                                <td>{{ $log->class_wo ?? '' }}</td>
                                <td><x-text-popup :text="$log->materials ?? ''" title="Materials" /></td>
                                <td><x-text-popup :text="$log->tools ?? ''" title="Tools" /></td>
                                <td>{{ $log->pn_picklist ?? '' }}</td>
                                <td>{{ $log->operator ?? '' }}</td>
                                <td>{{ $log->type ?? '' }}</td>
                                <td>{{ $log->plan_station ?? '' }}</td>
                                <td>{{ $log->plan_date?->format('d M Y') }}</td>
                                <td><x-text-popup :text="$log->remarks_ppc_to_lm ?? ''" title="Remarks PPC WG to LM" /></td>
                                <td>{{ $log->planner ?? '' }}</td>
                                <td>{{ $log->ppc_onduty ?? '' }}</td>
                                <td>
                                    @if(empty($log->dja_id) || ($log->status ?? '') === 'Closed')
                                        <span class="mod-badge-closed"><span class="mod-badge-dot" style="background:#34d399;"></span>Closed</span>
                                    @else
                                        <span class="mod-badge-open"><span class="mod-badge-dot" style="background:#f87171;"></span>Open</span>
                                    @endif
                                </td>
                                <td>{{ $log->close_date?->format('d M Y') }}</td>
                                <td>{{ $log->act_station ?? '' }}</td>
                                <td>@if(empty($log->dja_id)) — @else <x-text-popup :text="$log->hold_remarks ?: ($log->reason_open ?? '')" title="Reason Open" /> @endif</td>
                                <td>{{ empty($log->dja_id) ? '—' : ($log->hold_reason_category ?: ($log->code_open ?? '—')) }}</td>
                                <td>{{ $log->highlight ?? '' }}</td>
                                @if($canDelete ?? false)
                                    <td style="text-align:right;">
                                        <button type="button" wire:click="deleteLog('wo', {{ $log->id }})"
                                                wire:confirm="Hapus WO {{ $log->wo_number ?: '#'.$log->id }}{{ $log->aircraft_registration ? ' ('.$log->aircraft_registration.')' : '' }} dari database lokal CBM saja? Data di Google Spreadsheet R01 TIDAK akan terhapus."
                                                class="mod-action-btn" style="color:#f87171;border-color:rgba(248,113,113,.4);"
                                                title="Hapus dari database lokal saja (tidak mengubah Google Sheet R01)">
                                            Hapus
                                        </button>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ ($canDelete ?? false) ? 31 : 29 }}">
                                    <div class="mod-empty">
                                        <div class="mod-empty-icon">
                                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 002.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 00-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 00.75-.75 2.25 2.25 0 00-.1-.664m-5.8 0A2.251 2.251 0 0113.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25zM6.75 12h.008v.008H6.75V12zm0 3h.008v.008H6.75V15zm0 3h.008v.008H6.75V18z"/></svg>
                                        </div>
                                        <div class="mod-empty-title">Belum ada data WO</div>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                
                {{-- 2. DMI Format (DJA & Unplanned) --}}
                @elseif(in_array($activeTab, ['dmi', 'dja-dmi', 'unplanned-dmi'], true))
                    <thead>
                        <tr>
                            @if($canDelete ?? false)<th style="width:2.5rem;text-align:center;">PILIH</th>@endif
                            <th>DATE</th>
                            <th>REG</th>
                            <th>DMI DESCRIPTION</th>
                            <th>PN REQUIRED</th>
                            <th>DMI NO</th>
                            <th>DMI CAT</th>
                            <th>PLAN STA</th>
                            <th>CAT</th>
                            <th>STATUS</th>
                            <th>REMARK</th>
                            <th>WG</th>
                            <th>ATA</th>
                            <th>DEFER TYPE</th>
                            <th>STATUS WO</th>
                            <th>WO</th>
                            <th>DUE DATE DMI</th>
                            <th>PICKLIST NUMBER</th>
                            <th>AOC</th>
                            <th>TYPE</th>
                            <th>PLAN DATE</th>
                            <th>CLOSE DATE</th>
                            <th>HIGHLIGHT</th>
                            @if($canDelete ?? false)<th style="text-align:right;">ACTION</th>@endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($logs as $log)
                            <tr wire:key="dr-dmi-{{ $log->id }}">
                                @if($canDelete ?? false)
                                    <td style="text-align:center;">
                                        <input type="checkbox" wire:model.live="selectedLogs" value="{{ $log->id }}" style="width:1rem;height:1rem;accent-color:#252943;cursor:pointer;">
                                    </td>
                                @endif
                                <td>{{ $log->dailyJobAssignment ? \Carbon\Carbon::parse($log->dailyJobAssignment->date)->format('d M Y') : ($log->date ? \Carbon\Carbon::parse($log->date)->format('d M Y') : '') }}</td>
                                <td>
                                    <div class="mod-aircraft-name">{{ $log->aircraft_registration ?? '' }}</div>
                                    <div class="mod-aircraft-sub">
                                        @if($log->dja_id)
                                            <span class="mod-type-planned">Planned</span>
                                        @else
                                            <span class="mod-type-unplanned">Unplanned</span>
                                        @endif
                                    </div>
                                </td>
                                <td><x-text-popup :text="$log->description ?? ''" title="Action Taken / Reason" /></td>
                                <td>{{ $log->pn_required ?? '' }}</td>
                                <td>{{ $log->dmi_number ?? '' }}</td>
                                <td>{{ $log->dmi_category ?? '' }}</td>
                                <td>{{ $log->plan_station ?? '' }}</td>
                                <td>{{ $log->category ?? '' }}</td>
                                <td>
                                    @if(empty($log->dja_id) || ($log->status ?? '') === 'Closed')
                                        <span class="mod-badge-closed"><span class="mod-badge-dot" style="background:#34d399;"></span>Closed</span>
                                    @else
                                        <span class="mod-badge-open"><span class="mod-badge-dot" style="background:#f87171;"></span>Open</span>
                                    @endif
                                </td>
                                <td>@if(empty($log->dja_id)) — @else <x-text-popup :text="$log->hold_remarks ?? $log->remarks ?? ''" /> @endif</td>
                                <td>{{ $log->work_group ?? '' }}</td>
                                <td>{{ $log->ata ?? '' }}</td>
                                <td>{{ $log->defer_type ?? '' }}</td>
                                <td>{{ $log->status_wo ?? '' }}</td>
                                <td>{{ $log->wo_number ?? '' }}</td>
                                <td>{{ $log->due_date_dmi?->format('d M Y') }}</td>
                                <td>{{ $log->picklist_number ?? '' }}</td>
                                <td>{{ $log->aoc ?? '' }}</td>
                                <td>{{ $log->type ?? '' }}</td>
                                <td>{{ $log->plan_date?->format('d M Y') }}</td>
                                <td>{{ $log->close_date?->format('d M Y') }}</td>
                                <td>{{ $log->highlight ?? '' }}</td>
                                @if($canDelete ?? false)
                                    <td style="text-align:right;">
                                        <button type="button" wire:click="deleteLog('dmi', {{ $log->id }})"
                                                wire:confirm="Hapus DMI {{ $log->dmi_number ?: '#'.$log->id }}{{ $log->aircraft_registration ? ' ('.$log->aircraft_registration.')' : '' }} dari database lokal CBM saja? Data di Google Spreadsheet R01 TIDAK akan terhapus."
                                                class="mod-action-btn" style="color:#f87171;border-color:rgba(248,113,113,.4);"
                                                title="Hapus dari database lokal saja (tidak mengubah Google Sheet R01)">
                                            Hapus
                                        </button>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ ($canDelete ?? false) ? 24 : 22 }}">
                                    <div class="mod-empty">
                                        <div class="mod-empty-icon">
                                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M11.42 15.17L17.25 21A2.652 2.652 0 0021 17.25l-5.877-5.877M11.42 15.17l2.496-3.03c.317-.384.74-.626 1.208-.766M11.42 15.17l-4.655 5.653a2.548 2.548 0 11-3.586-3.586l6.837-5.63m5.108-.233c.55-.164 1.163-.188 1.743-.14a4.5 4.5 0 004.486-6.336l-3.276 3.277a3.004 3.004 0 01-2.25-2.25l3.276-3.276a4.5 4.5 0 00-6.336 4.486c.091 1.076-.071 2.264-.904 2.95l-.102.085m-1.745 1.437L5.909 7.5H4.5L2.25 3.75l1.5-1.5L7.5 4.5v1.409l4.26 4.26m-1.745 1.437l1.745-1.437m6.615 8.206L15.75 15.75M4.867 19.125h.008v.008h-.008v-.008z"/></svg>
                                        </div>
                                        <div class="mod-empty-title">Belum ada data DMI</div>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>

                {{-- 3. NSRDI Format (DJA & Unplanned) --}}
                @elseif(in_array($activeTab, ['nsrdi', 'dja-nsrdi', 'unplanned-nsrdi'], true))
                    <thead>
                        <tr>
                            @if($canDelete ?? false)<th style="width:2.5rem;text-align:center;">PILIH</th>@endif
                            <th>DATE</th>
                            <th>WG</th>
                            <th>AC REG</th>
                            <th>NSRDI</th>
                            <th>FINDING DESCRIPTION</th>
                            <th>CATEGORY</th>
                            <th>REPORT DATE</th>
                            <th>DUE DATE</th>
                            <th>PART NUMBER</th>
                            <th>PART DESCRIPTION</th>
                            <th>DEFER</th>
                            <th>AOC</th>
                            <th>TYPE</th>
                            <th>PLAN STA</th>
                            <th>PLAN DATE</th>
                            <th>REMARKS</th>
                            <th>STATUS</th>
                            <th>CLOSE DATE</th>
                            <th>ACT STA</th>
                            <th>CODE REASON</th>
                            <th>REASON OPEN</th>
                            @if($canDelete ?? false)<th style="text-align:right;">ACTION</th>@endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($logs as $log)
                            <tr wire:key="dr-nsrdi-{{ $log->id }}">
                                @if($canDelete ?? false)
                                    <td style="text-align:center;">
                                        <input type="checkbox" wire:model.live="selectedLogs" value="{{ $log->id }}" style="width:1rem;height:1rem;accent-color:#252943;cursor:pointer;">
                                    </td>
                                @endif
                                <td>{{ $log->dailyJobAssignment ? \Carbon\Carbon::parse($log->dailyJobAssignment->date)->format('d M Y') : ($log->plan_date ? \Carbon\Carbon::parse($log->plan_date)->format('d M Y') : '') }}</td>
                                <td>{{ $log->work_group ?? '' }}</td>
                                <td>
                                    <div class="mod-aircraft-name">{{ $log->aircraft_registration ?? '' }}</div>
                                    <div class="mod-aircraft-sub">
                                        @if($log->dja_id || $log->import_source === 'dja')
                                            <span class="mod-type-planned">Planned</span>
                                        @else
                                            <span class="mod-type-unplanned">Unplanned</span>
                                        @endif
                                    </div>
                                </td>
                                <td>{{ $log->nsrdi_number ?? '' }}</td>
                                <td><x-text-popup :text="$log->description ?? ''" title="Action Taken / Reason" /></td>
                                <td>{{ $log->category ?? '' }}</td>
                                <td>{{ $log->report_date ? \Carbon\Carbon::parse($log->report_date)->format('d M Y') : '' }}</td>
                                <td>{{ $log->due_date ? \Carbon\Carbon::parse($log->due_date)->format('d M Y') : '' }}</td>
                                <td>{{ $log->part_number ?? '' }}</td>
                                <td><x-text-popup :text="$log->part_description ?? ''" /></td>
                                <td>{{ $log->defer ?? '' }}</td>
                                <td>{{ $log->aoc ?? '' }}</td>
                                <td>{{ $log->type ?? '' }}</td>
                                <td>{{ $log->plan_station ?? '' }}</td>
                                <td>{{ $log->plan_date ? \Carbon\Carbon::parse($log->plan_date)->format('d M Y') : '' }}</td>
                                <td><x-text-popup :text="$log->remarks ?? ''" /></td>
                                <td>
                                    @if(empty($log->dja_id) || ($log->status ?? '') === 'Closed')
                                        <span class="mod-badge-closed"><span class="mod-badge-dot" style="background:#34d399;"></span>Closed</span>
                                    @else
                                        <span class="mod-badge-open"><span class="mod-badge-dot" style="background:#f87171;"></span>Open</span>
                                    @endif
                                </td>
                                <td>{{ $log->close_date ? \Carbon\Carbon::parse($log->close_date)->format('d M Y') : '' }}</td>
                                <td>{{ $log->act_station ?? '' }}</td>
                                <td>{{ empty($log->dja_id) ? '—' : ($log->hold_reason_category ?? '—') }}</td>
                                <td>@if(empty($log->dja_id)) — @else <x-text-popup :text="$log->hold_remarks ?: ($log->reason_open ?? '')" title="Reason Open" /> @endif</td>
                                @if($canDelete ?? false)
                                    <td style="text-align:right;">
                                        <button type="button" wire:click="deleteLog('nsrdi', {{ $log->id }})"
                                                wire:confirm="Hapus NSRDI {{ $log->nsrdi_number ?: '#'.$log->id }}{{ $log->aircraft_registration ? ' ('.$log->aircraft_registration.')' : '' }} dari database lokal CBM saja? Data di Google Spreadsheet R01 TIDAK akan terhapus."
                                                class="mod-action-btn" style="color:#f87171;border-color:rgba(248,113,113,.4);"
                                                title="Hapus dari database lokal saja (tidak mengubah Google Sheet R01)">
                                            Hapus
                                        </button>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ ($canDelete ?? false) ? 23 : 21 }}">
                                    <div class="mod-empty">
                                        <div class="mod-empty-icon">
                                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 002.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 00-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 00.75-.75 2.25 2.25 0 00-.1-.664m-5.8 0A2.251 2.251 0 0113.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25zM6.75 12h.008v.008H6.75V12zm0 3h.008v.008H6.75V15zm0 3h.008v.008H6.75V18z"/></svg>
                                        </div>
                                        <div class="mod-empty-title">Belum ada data NSRDI</div>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>

                {{-- 4. CML / DBI / AFML Format --}}
                @elseif(in_array($activeTab, ['cml', 'dbi', 'afml'], true))
                    <thead>
                        <tr>
                            @if($canDelete ?? false)<th style="width:2.5rem;text-align:center;">PILIH</th>@endif
                            <th>DATE</th>
                            <th>OPERATOR</th>
                            <th>A/C TYPE</th>
                            <th>A/C REG</th>
                            <th>A/C STATUS</th>
                            <th>STA</th>
                            <th>SHIFT</th>
                            <th>TASK TYPE</th>
                            <th>DOC TYPE</th>
                            <th>STATUS</th>
                            <th>NO.DOC</th>
                            <th>ACTION TAKEN / REASON</th>
                            <th>START PERFORM</th>
                            <th>FINISH PERFORM</th>
                            <th>MP 1</th>
                            <th>MP 2</th>
                            <th>MP 3</th>
                            <th>MP 4</th>
                            <th>MP 5</th>
                            <th>TOTAL MP</th>
                            <th>INDIVIDUAL MHRS</th>
                            <th>ACTUAL MHRS</th>
                            @if($canDelete ?? false)<th style="text-align:right;">ACTION</th>@endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($logs as $log)
                            <tr wire:key="dr-cml-{{ $log->id }}">
                                @if($canDelete ?? false)
                                    <td style="text-align:center;">
                                        <input type="checkbox" wire:model.live="selectedLogs" value="{{ $log->id }}" style="width:1rem;height:1rem;accent-color:#252943;cursor:pointer;">
                                    </td>
                                @endif
                                <td>{{ $log->date ? \Carbon\Carbon::parse($log->date)->format('d M Y') : '' }}</td>
                                <td>{{ $log->operator ?? '' }}</td>
                                <td>{{ $log->ac_type ?? '' }}</td>
                                <td><div class="mod-aircraft-name">{{ $log->aircraft_registration ?? '' }}</div></td>
                                <td>{{ $log->ac_status ?? '' }}</td>
                                <td><strong>{{ $log->station ?? '' }}</strong></td>
                                <td>{{ $log->shift ?? '' }}</td>
                                <td>{{ $log->task_type ?? '' }}</td>
                                <td>{{ $log->doc_type ?? '' }}</td>
                                <td>
                                    @if(strtolower((string) $log->status) === 'closed')
                                        <span class="mod-badge-closed"><span class="mod-badge-dot" style="background:#34d399;"></span>Closed</span>
                                    @else
                                        <span class="mod-badge-open"><span class="mod-badge-dot" style="background:#f87171;"></span>Open</span>
                                    @endif
                                </td>
                                <td>{{ $log->no_doc ?? '' }}</td>
                                <td><x-text-popup :text="$log->description ?? ''" title="Action Taken / Reason" /></td>
                                <td>{{ \App\Support\ManHours::clockText($log->start_perform) ?? '' }}</td>
                                <td>{{ \App\Support\ManHours::clockText($log->finish_perform) ?? '' }}</td>
                                <td>{{ $log->mp1 ?? '' }}</td>
                                <td>{{ $log->mp2 ?? '' }}</td>
                                <td>{{ $log->mp3 ?? '' }}</td>
                                <td>{{ $log->mp4 ?? '' }}</td>
                                <td>{{ $log->mp5 ?? '' }}</td>
                                <td>{{ $log->man_power ?? '' }}</td>
                                <td>{{ $log->individual_mhrs !== null ? number_format((float) $log->individual_mhrs, 2) : '' }}</td>
                                <td>{{ $log->man_hour !== null ? number_format((float) $log->man_hour, 2) : '' }}</td>
                                @if($canDelete ?? false)
                                    <td style="text-align:right;">
                                        <button type="button" wire:click="deleteLog('{{ $activeTab === 'afml' ? 'afml' : 'cml' }}', {{ $log->id }})"
                                                wire:confirm="Hapus {{ strtoupper((string) ($log->kind ?: ($activeTab === 'afml' ? 'AFML' : 'CML'))) }} {{ $log->no_doc ?: '#'.$log->id }}{{ $log->aircraft_registration ? ' ('.$log->aircraft_registration.')' : '' }} dari database lokal CBM saja? Data di Google Spreadsheet R01 TIDAK akan terhapus."
                                                class="mod-action-btn" style="color:#f87171;border-color:rgba(248,113,113,.4);"
                                                title="Hapus dari database lokal saja (tidak mengubah Google Sheet R01)">
                                            Hapus
                                        </button>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ ($canDelete ?? false) ? 24 : 22 }}">
                                    <div class="mod-empty">
                                        <div class="mod-empty-icon">
                                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z"/></svg>
                                        </div>
                                        <div class="mod-empty-title">{{ $activeTab === 'afml' ? 'Belum ada data AFML' : 'Belum ada data CML' }}</div>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>

                {{-- 5. Summary Pivot --}}
                @elseif($activeTab === 'summary')
                    <thead>
                        <tr>
                            <th>NO</th>
                            <th>STATION</th>
                            <th style="text-align: center;">TOTAL WO</th>
                            <th style="text-align: center;">TOTAL DMI</th>
                            <th style="text-align: center;">TOTAL NSRDI</th>
                            <th style="text-align: center;">TOTAL CML</th>
                            <th style="text-align: center;">TOTAL DBI</th>
                            <th style="text-align: center;">TOTAL AFML</th>
                            <th style="text-align: center; background: rgba(255, 255, 255, 0.05);">GRAND TOTAL</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php
                            $sumWO = 0; $sumDMI = 0; $sumNSRDI = 0; $sumCML = 0; $sumDBI = 0; $sumAFML = 0; $sumTotal = 0;
                            $idx = 1;
                        @endphp
                        @forelse($logs as $sta => $data)
                            @php
                                $sumWO += $data['WO'];
                                $sumDMI += $data['DMI'];
                                $sumNSRDI += $data['NSRDI'];
                                $sumCML += $data['CML'];
                                $sumDBI += ($data['DBI'] ?? 0);
                                $sumAFML += ($data['AFML'] ?? 0);
                                $sumTotal += $data['TOTAL'];
                            @endphp
                            <tr>
                                <td>{{ $idx++ }}</td>
                                <td style="font-weight: bold;">{{ $sta === 'LAINNYA' ? 'Lainnya (di luar master)' : $sta }}</td>
                                <td style="text-align: center;">{{ $data['WO'] ?: '-' }}</td>
                                <td style="text-align: center;">{{ $data['DMI'] ?: '-' }}</td>
                                <td style="text-align: center;">{{ $data['NSRDI'] ?: '-' }}</td>
                                <td style="text-align: center;">{{ $data['CML'] ?: '-' }}</td>
                                <td style="text-align: center;">{{ ($data['DBI'] ?? 0) ?: '-' }}</td>
                                <td style="text-align: center;">{{ ($data['AFML'] ?? 0) ?: '-' }}</td>
                                <td style="text-align: center; font-weight: bold; background: rgba(255, 255, 255, 0.02);">{{ $data['TOTAL'] ?: '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9">
                                    <div class="mod-empty">
                                        <div class="mod-empty-icon">
                                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z"/></svg>
                                        </div>
                                        <div class="mod-empty-title">Belum ada data Summary</div>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if(count($logs) > 0)
                        <tfoot>
                            <tr style="background: rgba(255, 255, 255, 0.05); font-weight: bold;">
                                <td colspan="2" style="text-align: right;">TOTAL OVERALL:</td>
                                <td style="text-align: center;">{{ $sumWO }}</td>
                                <td style="text-align: center;">{{ $sumDMI }}</td>
                                <td style="text-align: center;">{{ $sumNSRDI }}</td>
                                <td style="text-align: center;">{{ $sumCML }}</td>
                                <td style="text-align: center;">{{ $sumDBI }}</td>
                                <td style="text-align: center;">{{ $sumAFML }}</td>
                                <td style="text-align: center; font-size: 1.1em;">{{ $sumTotal }}</td>
                            </tr>
                        </tfoot>
                    @endif

                {{-- 6. Review Duplikasi & Hold --}}
                @elseif($activeTab === 'anomalies')
                    <thead>
                        <tr>
                            <th>DETECTION TIME</th>
                            <th>JENIS DOKUMEN</th>
                            <th>NO. DOC</th>
                            <th>REVIEW CATEGORY</th>
                            <th>A/C REG</th>
                            <th>STATION</th>
                            <th>DESCRIPTION</th>
                            <th style="text-align:center;">ACTION</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($logs as $item)
                            @php
                                $payload = is_array($item->payload) ? $item->payload : [];
                            @endphp
                            <tr>
                                <td>{{ $item->updated_at ? $item->updated_at->format('d M Y H:i') : '' }}</td>
                                <td><strong>{{ strtoupper((string) $item->kind) }}</strong></td>
                                <td style="font-weight:700;">{{ $item->doc_no ?? '-' }}</td>
                                <td>
                                    @if($item->event === 'duplicate')
                                        <span class="mod-badge-open" style="background:rgba(245,158,11,0.16); color:#fbbf24; border-color:rgba(245,158,11,0.35);">
                                            Data Double (Sudah Closed)
                                        </span>
                                    @else
                                        <span class="mod-badge-open">
                                            Open Non-DJA (Ditahan)
                                        </span>
                                    @endif
                                </td>
                                <td>{{ $payload['aircraft_registration'] ?? '-' }}</td>
                                <td>{{ $payload['station'] ?? '-' }}</td>
                                <td><x-text-popup :text="$item->message ?? ''" title="Detail Catatan" /></td>
                                <td style="text-align:center;">
                                    <button type="button" wire:click="dismissAnomaly({{ $item->id }})" class="mod-btn-outline" style="padding:.25rem .6rem; font-size:.75rem;">
                                        Tandai Selesai
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8">
                                    <div class="mod-empty">
                                        <div class="mod-empty-title">Tidak ada dokumen tertahan atau duplikasi</div>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                @endif
            </table>
        </div>

        @if($activeTab !== 'summary' && method_exists($logs, 'hasPages') && $logs->hasPages())
            <div class="mod-pagination">{{ $logs->links('pagination::tailwind') }}</div>
        @endif
        @endif

    </div>

    {{-- ═══════ Format COD Modal ═══════ --}}
    @if($showCodModal)
    <div class="cbm-modal-overlay"
         x-data="{
             copied: false,
             copyText() {
                 const el = document.getElementById('codReportTextarea');
                 if (!el) return;
                 navigator.clipboard.writeText(el.value).then(() => {
                     this.copied = true;
                     setTimeout(() => this.copied = false, 2500);
                 });
             }
         }"
         x-on:keydown.escape.window="$wire.set('showCodModal', false)"
         wire:click.self="$set('showCodModal', false)"
         style="display:flex; align-items:center; justify-content:center; padding:1.25rem; z-index:9999; background:rgba(0,0,0,0.75); backdrop-filter:blur(8px); -webkit-backdrop-filter:blur(8px);"
    >
        <div class="cbm-modal-panel" @click.stop style="max-width:72rem; width:100%; max-height:calc(100vh - 2.5rem); display:flex; flex-direction:column; overflow:hidden; background:var(--cbm-card-bg); border:1px solid var(--cbm-card-border); border-radius:1rem; box-shadow:var(--cbm-card-shadow);">
            
            {{-- Header --}}
            <div class="cbm-modal-header" style="flex-shrink:0; padding:1.2rem 1.5rem; border-bottom:1px solid var(--cbm-divider); background:var(--cbm-card-bg);">
                <div style="display:flex; align-items:center; gap:.75rem;">
                    <div style="width:2.5rem; height:2.5rem; border-radius:.65rem; background:rgba(56,189,248,0.12); border:1px solid rgba(56,189,248,0.25); display:flex; align-items:center; justify-content:center; color:#38bdf8; flex-shrink:0;">
                        <svg xmlns="http://www.w3.org/2000/svg" style="width:1.4rem;height:1.4rem;" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z"/>
                        </svg>
                    </div>
                    <div>
                        <div style="font-size:1.1rem; font-weight:800; color:var(--cbm-text); letter-spacing:-0.01em;">Laporan Sementara Cabin On-Duty (COD)</div>
                        <div style="font-size:.78rem; color:var(--cbm-text-muted); margin-top:.15rem;">Format pesan produksi harian dari DJA. Preview teks laporan dan deploy langsung ke WhatsApp & Telegram.</div>
                    </div>
                </div>
                <button class="cbm-modal-close" wire:click="$set('showCodModal', false)" style="background:var(--cbm-input-bg); border:1px solid var(--cbm-input-border); border-radius:.5rem; color:var(--cbm-text-muted); cursor:pointer;">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            {{-- Body 2 Columns --}}
            <div class="cbm-modal-body" style="padding:1.25rem 1.5rem; overflow-y:auto; flex:1; display:grid; grid-template-columns: 1.15fr 1fr; gap:1.25rem; align-items:start;">
                
                {{-- LEFT COLUMN: Preview & Date Control --}}
                <div style="display:flex; flex-direction:column; gap:.75rem;">
                    
                    {{-- Date & Quick Preset Bar --}}
                    <div style="background:var(--cbm-input-bg); border:1px solid var(--cbm-input-border); border-radius:.65rem; padding:.65rem .85rem; display:flex; align-items:center; justify-content:space-between; gap:.6rem; flex-wrap:wrap;">
                        <div style="display:flex; align-items:center; gap:.5rem;">
                            <span style="font-size:.82rem; font-weight:700; color:var(--cbm-text);">Tanggal Laporan:</span>
                            <input type="date" wire:model.live="codReportDate" wire:change="generateCodReport" class="cbm-input-control" style="padding:.3rem .55rem; font-size:.82rem;">
                        </div>
                        <div style="display:flex; align-items:center; gap:.35rem;">
                            <button type="button" wire:click="setCodReportDate('yesterday')" style="background:var(--cbm-nav-hover); border:1px solid var(--cbm-input-border); color:var(--cbm-text); border-radius:5px; padding:.25rem .55rem; font-size:.75rem; cursor:pointer; font-weight:600;" title="Ganti ke tanggal kemarin">
                                H-1 (Kemarin)
                            </button>
                            <button type="button" wire:click="setCodReportDate('today')" style="background:var(--cbm-nav-hover); border:1px solid var(--cbm-input-border); color:var(--cbm-text); border-radius:5px; padding:.25rem .55rem; font-size:.75rem; cursor:pointer; font-weight:600;" title="Ganti ke tanggal hari ini">
                                Hari Ini
                            </button>
                        </div>
                    </div>

                    {{-- Textarea Preview --}}
                    <div style="position:relative; display:flex; flex-direction:column;">
                        <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:.35rem;">
                            <span style="font-size:.78rem; font-weight:700; color:var(--cbm-text-muted); text-transform:uppercase; letter-spacing:0.04em;">Preview Teks Laporan</span>
                            <button type="button" @click="copyText()" style="background:var(--cbm-input-bg); border:1px solid var(--cbm-input-border); color:var(--cbm-blue); border-radius:5px; padding:.25rem .65rem; font-size:.76rem; font-weight:600; cursor:pointer; display:inline-flex; align-items:center; gap:.35rem;">
                                <svg xmlns="http://www.w3.org/2000/svg" style="width:.95rem;height:.95rem;" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 17.25v3.375c0 .621-.504 1.125-1.125 1.125H4.125A1.125 1.125 0 013 20.625V7.875c0-.621.504-1.125 1.125-1.125H6.75a9.06 9.06 0 011.5.124m7.5 10.376h3.375c.621 0 1.125-.504 1.125-1.125V11.25c0-4.46-3.243-8.161-7.5-8.876a9.06 9.06 0 00-1.5-.124H9.375c-.621 0-1.125.504-1.125 1.125v3.5m7.5 10.375H9.375a1.125 1.125 0 01-1.125-1.125v-9.25m12 6.625v-1.875a3.375 3.375 0 00-3.375-3.375h-1.5a1.125 1.125 0 01-1.125-1.125v-1.5a3.375 3.375 0 00-3.375-3.375H9.75" />
                                </svg>
                                <span x-text="copied ? 'Tersalin ke Clipboard!' : 'Salin Teks (Copy)'"></span>
                            </button>
                        </div>
                        <textarea id="codReportTextarea" readonly
                                  style="width:100%; height:370px; font-family:'Cascadia Code','Fira Code','Courier New',monospace; font-size:.8rem; line-height:1.45; background:var(--cbm-input-bg); color:var(--cbm-text); border:1px solid var(--cbm-input-border); border-radius:8px; padding:.75rem; resize:none; white-space:pre; outline:none;"
                        >{{ $codReportText }}</textarea>
                    </div>

                </div>

                {{-- RIGHT COLUMN: Dispatch Controls --}}
                <div style="display:flex; flex-direction:column; gap:.85rem;">

                    {{-- 1. WhatsApp Card --}}
                    <div style="background:var(--cbm-input-bg); border:1px solid rgba(37,211,102,0.25); border-radius:.75rem; padding:.9rem; box-shadow:var(--cbm-card-shadow);">
                        <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:.65rem;">
                            <div style="display:flex; align-items:center; gap:.45rem; font-weight:800; color:#25D366; font-size:.9rem;">
                                <svg xmlns="http://www.w3.org/2000/svg" style="width:1.25rem;height:1.25rem;" fill="currentColor" viewBox="0 0 24 24"><path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981zm11.387-5.464c-.074-.124-.272-.198-.57-.347-.297-.149-1.758-.868-2.031-.967-.272-.099-.47-.149-.669.149-.198.297-.768.967-.941 1.165-.173.198-.347.223-.644.074-.297-.149-1.255-.462-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.297-.347.446-.521.151-.172.2-.296.3-.495.099-.198.05-.372-.025-.521-.075-.148-.669-1.611-.916-2.206-.242-.579-.487-.501-.669-.51l-.57-.01c-.198 0-.52.074-.792.372s-1.04 1.016-1.04 2.479 1.065 2.876 1.213 3.074c.149.198 2.095 3.2 5.076 4.487.709.306 1.263.489 1.694.626.712.226 1.36.194 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.695.248-1.29.173-1.414z"/></svg>
                                <span>Kirim ke WhatsApp</span>
                            </div>
                            <div style="display:flex; align-items:center; gap:.35rem;">
                                <button type="button" wire:click="toggleSelectAllWaGroups" style="background:var(--cbm-nav-hover); border:1px solid var(--cbm-input-border); color:var(--cbm-text); border-radius:5px; padding:.2rem .45rem; font-size:.72rem; cursor:pointer;">
                                    {{ count($selectedWaGroups) === count($waGroups) && count($waGroups) > 0 ? 'Deselect All' : 'Select All' }}
                                </button>
                                <button type="button" wire:click="loadWhatsAppGroups" wire:loading.attr="disabled" style="background:var(--cbm-nav-hover); border:1px solid var(--cbm-input-border); color:var(--cbm-blue); border-radius:5px; padding:.2rem .45rem; font-size:.72rem; cursor:pointer;" title="Tarik daftar grup dari akun bot WhatsApp">
                                    <span wire:loading.remove wire:target="loadWhatsAppGroups">Sync Grup</span>
                                    <span wire:loading wire:target="loadWhatsAppGroups">Memuat...</span>
                                </button>
                            </div>
                        </div>

                        {{-- Groups Checklist --}}
                        <div style="max-height:130px; overflow-y:auto; border:1px solid var(--cbm-input-border); border-radius:6px; padding:.35rem; background:var(--cbm-card-bg); margin-bottom:.55rem;">
                            @forelse($waGroups as $g)
                                <label style="display:flex; align-items:center; gap:.5rem; padding:.35rem .5rem; border-radius:4px; cursor:pointer; font-size:.82rem; border-bottom:1px solid var(--cbm-divider); user-select:none;">
                                    <input type="checkbox" value="{{ $g['id'] }}" wire:model.live="selectedWaGroups" style="accent-color:#25D366; cursor:pointer; width:.95rem; height:.95rem;">
                                    <span style="font-weight:600; color:var(--cbm-text); white-space:nowrap; overflow:hidden; text-overflow:ellipsis;" title="{{ $g['name'] }}">{{ $g['name'] }}</span>
                                    @if(($g['id'] ?? '') !== \App\Livewire\Modules\DailyReport\Index::DEFAULT_WA_GROUP_TOKEN)
                                        <span style="font-size:.7rem; color:var(--cbm-text-muted); font-family:monospace; margin-left:auto; opacity:.8;">{{ Str::limit($g['id'], 18) }}</span>
                                    @endif
                                </label>
                            @empty
                                <div style="text-align:center; padding:.8rem; color:var(--cbm-text-muted); font-size:.78rem;">
                                    Belum ada grup termuat. Klik <strong>Sync Grup</strong> atau ketik nomor di bawah.
                                </div>
                            @endforelse
                        </div>

                        {{-- Add Manual Target --}}
                        <div style="display:flex; gap:.4rem; margin-bottom:.65rem;">
                            <input type="text" wire:model="manualWaTarget" placeholder="Nomor (0812...) atau Group ID (@g.us)" style="flex:1; background:var(--cbm-card-bg); color:var(--cbm-text); border:1px solid var(--cbm-input-border); border-radius:6px; padding:.28rem .55rem; font-size:.8rem; outline:none;" wire:keydown.enter.prevent="addManualWaTarget">
                            <button type="button" wire:click="addManualWaTarget" style="background:var(--cbm-nav-hover); border:1px solid var(--cbm-input-border); color:var(--cbm-text); border-radius:6px; padding:.28rem .65rem; font-size:.75rem; cursor:pointer; font-weight:600;">
                                + Tambah
                            </button>
                        </div>

                        {{-- Send Button --}}
                        <button type="button" wire:click="sendCodReportToSelectedGroups" wire:loading.attr="disabled" wire:target="sendCodReportToSelectedGroups" style="width:100%; justify-content:center; background:#238636; border:1px solid rgba(255,255,255,0.1); color:#ffffff; font-weight:700; border-radius:6px; display:inline-flex; align-items:center; gap:.45rem; padding:.5rem .85rem; font-size:.85rem; cursor:pointer; box-shadow:0 2px 6px rgba(0,0,0,0.3);">
                            <span wire:loading.remove wire:target="sendCodReportToSelectedGroups" style="display:inline-flex; align-items:center; gap:.45rem;">
                                <svg xmlns="http://www.w3.org/2000/svg" style="width:1.15rem;height:1.15rem;" fill="currentColor" viewBox="0 0 24 24"><path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981zm11.387-5.464c-.074-.124-.272-.198-.57-.347-.297-.149-1.758-.868-2.031-.967-.272-.099-.47-.149-.669.149-.198.297-.768.967-.941 1.165-.173.198-.347.223-.644.074-.297-.149-1.255-.462-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.297-.347.446-.521.151-.172.2-.296.3-.495.099-.198.05-.372-.025-.521-.075-.148-.669-1.611-.916-2.206-.242-.579-.487-.501-.669-.51l-.57-.01c-.198 0-.52.074-.792.372s-1.04 1.016-1.04 2.479 1.065 2.876 1.213 3.074c.149.198 2.095 3.2 5.076 4.487.709.306 1.263.489 1.694.626.712.226 1.36.194 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.695.248-1.29.173-1.414z"/></svg>
                                <span>Kirim ke {{ count($selectedWaGroups) }} WhatsApp</span>
                            </span>
                            <span wire:loading wire:target="sendCodReportToSelectedGroups">
                                Mengirim ke WhatsApp...
                            </span>
                        </button>
                    </div>

                    {{-- 2. Telegram Card --}}
                    <div style="background:var(--cbm-input-bg); border:1px solid rgba(34,158,217,0.25); border-radius:.75rem; padding:.9rem; box-shadow:var(--cbm-card-shadow);">
                        <div style="display:flex; align-items:center; gap:.45rem; font-weight:800; color:#229ED9; font-size:.9rem; margin-bottom:.55rem;">
                            <svg xmlns="http://www.w3.org/2000/svg" style="width:1.25rem;height:1.25rem;" fill="currentColor" viewBox="0 0 24 24"><path d="M12 0c-6.627 0-12 5.373-12 12s5.373 12 12 12 12-5.373 12-12-5.373-12-12-12zm5.894 8.221l-1.97 9.28c-.145.658-.537.818-1.084.508l-3-2.21-1.446 1.394c-.14.18-.357.295-.6.295-.002 0-.003 0-.005 0l.213-3.054 5.56-5.022c.24-.213-.054-.334-.373-.121l-6.869 4.326-2.96-.924c-.643-.204-.657-.643.136-.953l11.57-4.461c.537-.197 1.006.128.828.942z"/></svg>
                            <span>Kirim ke Telegram</span>
                        </div>

                        <div style="margin-bottom:.55rem;">
                            <label style="font-size:.76rem; color:var(--cbm-text-muted); display:block; margin-bottom:.25rem;">Override Chat ID (kosongkan untuk channel default):</label>
                            <input type="text" wire:model="telegramChatId" placeholder="Kosongkan untuk channel default" style="width:100%; background:var(--cbm-card-bg); color:var(--cbm-text); border:1px solid var(--cbm-input-border); border-radius:6px; padding:.28rem .55rem; font-size:.8rem; outline:none;">
                        </div>

                        <button type="button" wire:click="sendCodReportViaTelegram" wire:loading.attr="disabled" wire:target="sendCodReportViaTelegram" style="width:100%; justify-content:center; background:#1f6feb; border:1px solid rgba(255,255,255,0.1); color:#fff; font-weight:700; border-radius:6px; display:inline-flex; align-items:center; gap:.45rem; padding:.5rem .85rem; font-size:.85rem; cursor:pointer; box-shadow:0 2px 6px rgba(0,0,0,0.3); margin-bottom:.55rem;">
                            <span wire:loading.remove wire:target="sendCodReportViaTelegram" style="display:inline-flex; align-items:center; gap:.45rem;">
                                <svg xmlns="http://www.w3.org/2000/svg" style="width:1.15rem;height:1.15rem;" fill="currentColor" viewBox="0 0 24 24"><path d="M12 0c-6.627 0-12 5.373-12 12s5.373 12 12 12 12-5.373 12-12-5.373-12-12-12zm5.894 8.221l-1.97 9.28c-.145.658-.537.818-1.084.508l-3-2.21-1.446 1.394c-.14.18-.357.295-.6.295-.002 0-.003 0-.005 0l.213-3.054 5.56-5.022c.24-.213-.054-.334-.373-.121l-6.869 4.326-2.96-.924c-.643-.204-.657-.643.136-.953l11.57-4.461c.537-.197 1.006.128.828.942z"/></svg>
                                <span>Kirim ke Telegram</span>
                            </span>
                            <span wire:loading wire:target="sendCodReportViaTelegram">
                                Mengirim ke Telegram...
                            </span>
                        </button>

                        <div style="background:var(--cbm-card-bg); border:1px solid var(--cbm-input-border); border-radius:6px; padding:.45rem .6rem; font-size:.72rem; color:var(--cbm-text-muted); line-height:1.4;">
                            <strong>Mode Bot Telegram:</strong> Anggota tim juga bisa langsung ketik <code>/cod</code> atau <code>/status</code> di Telegram untuk meminta laporan ini secara otomatis kapan saja.
                        </div>
                    </div>

                </div>

            </div>

            {{-- Footer --}}
            <div class="cbm-modal-footer" style="flex-shrink:0; padding:.8rem 1.5rem; border-top:1px solid var(--cbm-divider); background:var(--cbm-card-bg); display:flex; justify-content:flex-end;">
                <button type="button" wire:click="$set('showCodModal', false)" class="mod-btn-outline" style="border-radius:6px; padding:.45rem 1.3rem; font-size:.85rem; font-weight:600; cursor:pointer;">
                    Tutup
                </button>
            </div>
        </div>
    </div>
    @endif

</div>

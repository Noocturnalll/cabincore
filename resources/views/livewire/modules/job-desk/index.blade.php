<div class="cbm-page-container">
    <x-flow-guide
        id="job_desk"
        title="Alur Job"
        :steps="['Cek Absensi Harian', 'Pilih Tugas Aktif', 'Upload Bukti dan Tutup Job']"
    />
    {{-- Header --}}
    <div class="mod-header">
        <div class="mod-title-block">
            <div class="mod-title-accent mod-title-accent-blue">Station Jobdesk</div>
            <h1 class="mod-title" style="display:flex;align-items:center;gap:.6rem;flex-wrap:wrap;margin:0;">
                <span>Job Desk</span>
                @if($stationFilter !== '')
                    <span class="badge badge-info" style="font-size:.78rem;padding:.25rem .7rem;">STA {{ $stationFilter }}</span>
                @else
                    <span class="badge" style="font-size:.75rem;padding:.22rem .65rem;background:var(--cbm-bg-subtle);color:var(--cbm-text-muted);border:1px solid var(--cbm-card-border);">All Stations</span>
                @endif
                @if($divisionFilter !== '' && isset($divisions[$divisionFilter]))
                    @php
                        $hdrDivColor = match ($divisionFilter) {
                            'aiec' => '#3A4EFB',
                            'painting' => '#3A4EFB',
                            default => '#3b82f6',
                        };
                    @endphp
                    <span class="badge" style="font-size:.75rem;padding:.22rem .65rem;background:{{ $hdrDivColor }}22;color:{{ $hdrDivColor }};border:1px solid {{ $hdrDivColor }}55;font-weight:800;">
                        {{ $divisions[$divisionFilter] }}
                    </span>
                @endif
            </h1>
            <div class="mod-subtitle">
                Pusat seluruh jobdesk per Plan STA dengan pemisahan divisi <strong>CBM</strong>, <strong>AIEC</strong>, dan <strong>Painting</strong>. Upload foto evidence langsung menutup job; sinkron DJA hanya berlaku untuk DJA NSRDI.
            </div>
        </div>
        <div class="mod-actions" style="display:flex;gap:.5rem;align-items:center;flex-wrap:wrap;">
            @if($canUnplannedNsrdi)
                <button type="button" wire:click="openUnplannedNsrdiModal" class="mod-btn-primary">
                    + Unplanned NSRDI + Evidence
                </button>
            @endif
            @if($sourceFilter === 'lgt' && ($canManageModules['lgt'] ?? false))
                <button type="button" wire:click="openCreateModuleModal('lgt')" class="mod-btn-primary">
                    + Input LGT
                </button>
            @elseif(in_array($sourceFilter, ['findings', 'ict', 'acsc'], true) && ($canManageModules['ict'] ?? false))
                <button type="button" wire:click="openCreateModuleModal('ict')" class="mod-btn-primary">
                    + Input Finding — ICT
                </button>
            @elseif($sourceFilter === 'fumigation' && ($canManageModules['fumigation'] ?? false))
                <button type="button" wire:click="openCreateModuleModal('fumigation')" class="mod-btn-primary">
                    + Input Fumigasi
                </button>
            @elseif($sourceFilter === 'cleaning' && ($canManageModules['cleaning'] ?? false))
                <button type="button" wire:click="openCreateModuleModal('cleaning')" class="mod-btn-primary">
                    + Input AIEC Cleaning
                </button>
            @elseif($sourceFilter === 'ppo' && ($canManageModules['ppo'] ?? false))
                <button type="button" wire:click="openCreateModuleModal('ppo')" class="mod-btn-primary">
                    + Input PPO Painting
                </button>
            @endif
            @if(\App\Services\Auth\ModulePermissionService::canView(auth()->user(), 'dja'))
                <a href="{{ route('modules.dja') }}" wire:navigate class="mod-btn-outline" style="text-decoration:none;">
                    Buka DJA
                </a>
            @endif
            @if(\App\Services\Auth\ModulePermissionService::canView(auth()->user(), 'daily_report'))
                <a href="{{ route('modules.reporting') }}" wire:navigate class="mod-btn-outline" style="text-decoration:none;">
                    Reporting
                </a>
            @endif
        </div>
    </div>

    {{-- Station Switcher Strip --}}
    <div class="mod-card" style="padding:.85rem 1.1rem;margin-bottom:1rem;">
        <div style="display:flex;align-items:center;justify-content:space-between;gap:.75rem;flex-wrap:wrap;">
            <div style="display:flex;align-items:center;gap:.45rem;flex-wrap:wrap;flex:1;">
                <span style="font-size:.73rem;font-weight:700;text-transform:uppercase;letter-spacing:.05em;color:var(--cbm-text-muted);margin-right:.25rem;">
                    Plan STA:
                </span>
                @if($allowedStations === null || count($allowedStations) > 1)
                    <button type="button"
                        wire:click="selectStation('')"
                        class="mod-btn-outline"
                        style="padding:.3rem .7rem;font-size:.76rem;border-radius:9999px;{{ $stationFilter === '' ? 'background:var(--cbm-blue,#3A4EFB);color:#fff;border-color:transparent;' : '' }}">
                        Semua STA ({{ number_format(array_sum($stationCounts)) }})
                    </button>
                @endif
                @foreach($stationCounts as $staCode => $cnt)
                    <button type="button"
                        wire:click="selectStation('{{ $staCode }}')"
                        class="mod-btn-outline"
                        style="padding:.3rem .7rem;font-size:.76rem;border-radius:9999px;{{ $stationFilter === $staCode ? 'background:var(--cbm-blue,#3A4EFB);color:#fff;border-color:transparent;' : '' }}">
                        <strong>{{ $staCode }}</strong>
                        <span style="opacity:.85;">({{ number_format($cnt) }})</span>
                    </button>
                @endforeach
            </div>
            <div style="min-width:190px;">
                <select wire:model.live="stationFilter" class="cbm-select-control" aria-label="Filter Station" style="width:100%;font-size:.8rem;">
                    @if($allowedStations === null || count($allowedStations) > 1)
                        <option value="">Semua Station Diizinkan</option>
                    @endif
                    @foreach($stationOptions as $staOpt)
                        <option value="{{ $staOpt->kode }}">{{ $staOpt->kode }}{{ $staOpt->nama && $staOpt->nama !== $staOpt->kode ? ' — '.$staOpt->nama : '' }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        {{-- Division Switcher (CBM / AIEC / Painting) — locked automatically for single-division roles --}}
        <div style="display:flex;align-items:center;gap:.45rem;flex-wrap:wrap;margin-top:.7rem;padding-top:.7rem;border-top:1px solid var(--cbm-card-border);">
            <span style="font-size:.73rem;font-weight:700;text-transform:uppercase;letter-spacing:.05em;color:var(--cbm-text-muted);margin-right:.25rem;">
                Divisi Leader:
            </span>
            @if(count($allowedDivisions) === 1)
                @php
                    $lockedDiv = $allowedDivisions[0];
                    $lockedDivColor = match ($lockedDiv) {
                        'aiec' => '#3A4EFB',
                        'painting' => '#3A4EFB',
                        default => '#3b82f6',
                    };
                @endphp
                <span class="badge" style="padding:.28rem .78rem;font-size:.75rem;border-radius:9999px;font-weight:800;background:{{ $lockedDivColor }};color:#fff;">
                    Terkunci ke Divisi: {{ $divisions[$lockedDiv] ?? strtoupper($lockedDiv) }} ({{ number_format($divisionCounts[$lockedDiv] ?? 0) }})
                </span>
                <span style="font-size:.72rem;color:var(--cbm-text-muted);">
                    Akses role Anda dibatasi hanya untuk pekerjaan <strong>{{ $divisions[$lockedDiv] ?? strtoupper($lockedDiv) }}</strong>.
                </span>
            @else
                <button type="button"
                    wire:click="setDivision('')"
                    class="mod-btn-outline"
                    style="padding:.28rem .72rem;font-size:.75rem;border-radius:9999px;font-weight:700;{{ $divisionFilter === '' ? 'background:var(--cbm-text);color:var(--cbm-card-bg,#17161B);border-color:transparent;' : '' }}">
                    Semua Divisi ({{ number_format(array_sum($divisionCounts)) }})
                </button>
                @foreach($divisions as $divKey => $divLabel)
                    @if(in_array($divKey, $allowedDivisions, true))
                        @php
                            $divColor = match ($divKey) {
                                'aiec' => '#3A4EFB',
                                'painting' => '#3A4EFB',
                                default => '#3b82f6',
                            };
                            $isDivActive = $divisionFilter === $divKey;
                        @endphp
                        <button type="button"
                            wire:click="setDivision('{{ $divKey }}')"
                            class="mod-btn-outline"
                            style="padding:.28rem .75rem;font-size:.75rem;border-radius:9999px;font-weight:800;{{ $isDivActive ? "background:{$divColor};color:#fff;border-color:transparent;" : "border-color:{$divColor}55;color:{$divColor};" }}">
                            {{ $divLabel }}
                            <span style="opacity:.88;">({{ number_format($divisionCounts[$divKey] ?? 0) }})</span>
                        </button>
                    @endif
                @endforeach
            @endif
        </div>
    </div>

    {{-- Rekap Distribusi Pekerjaan per Plan STA --}}
    @if(!empty($planStaRecap) || ($allowedStations === null && ($unassignedPlanSta['total'] ?? 0) > 0))
        <div class="mod-card" style="padding:.85rem 1.1rem;margin-bottom:1rem;overflow:hidden;">
            <div style="display:flex;align-items:center;justify-content:space-between;gap:.65rem;flex-wrap:wrap;margin-bottom:.65rem;">
                <div>
                    <div style="font-size:.82rem;font-weight:800;color:var(--cbm-text);">Rekap Plan STA</div>
                    <div style="font-size:.72rem;color:var(--cbm-text-muted);">Distribusi pekerjaan WO, DMI, NSRDI, dan modul lain per Plan STA (klik angka untuk langsung filter).</div>
                </div>
                <span style="font-size:.73rem;font-weight:700;color:var(--cbm-text-muted);">{{ number_format(count($planStaRecap)) }} Station Aktif</span>
            </div>

            @if($allowedStations === null && ($unassignedPlanSta['total'] ?? 0) > 0)
                <div style="padding:.55rem .8rem;margin-bottom:.7rem;border-radius:.55rem;background:rgba(245,158,11,.12);border:1px solid rgba(245,158,11,.35);font-size:.76rem;color:var(--cbm-text);">
                    <strong style="color:#33A4FA;">Perhatian Plan STA Kosong / Tidak Valid:</strong>
                    Terdapat <strong>{{ number_format($unassignedPlanSta['total']) }}</strong> job Open tanpa Plan STA valid
                    (WO: <strong>{{ number_format($unassignedPlanSta['wo']) }}</strong>,
                    DMI: <strong>{{ number_format($unassignedPlanSta['dmi']) }}</strong>,
                    NSRDI: <strong>{{ number_format($unassignedPlanSta['nsrdi']) }}</strong>).
                    Harap lengkapi kolom <strong>PLAN STA</strong> di DJA agar station terkait menerima pekerjaan tersebut.
                </div>
            @endif

            @if(!empty($planStaRecap))
                <div class="mod-table-wrap" style="max-height:240px;overflow:auto;">
                    <table class="mod-table mod-table-compact">
                        <thead>
                            <tr>
                                <th>PLAN STA</th>
                                <th style="text-align:center;">WO</th>
                                <th style="text-align:center;">DMI</th>
                                <th style="text-align:center;">NSRDI</th>
                                <th style="text-align:center;">MODUL LAIN</th>
                                <th style="text-align:center;">BELUM DIISI</th>
                                <th style="text-align:right;">TOTAL</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($planStaRecap as $rec)
                                <tr wire:key="plan-sta-recap-{{ $rec['station'] }}" style="{{ $stationFilter === $rec['station'] ? 'background:rgba(59,130,246,.08);' : '' }}">
                                    <td style="white-space:nowrap;">
                                        <button type="button" wire:click="selectStation('{{ $rec['station'] }}')" class="mod-btn-outline"
                                            style="padding:.16rem .52rem;font-size:.73rem;font-weight:800;{{ $stationFilter === $rec['station'] ? 'background:var(--cbm-blue,#3A4EFB);color:#fff;border-color:transparent;' : '' }}">
                                            {{ $rec['station'] }}
                                        </button>
                                    </td>
                                    <td style="text-align:center;white-space:nowrap;">
                                        @if($rec['wo'] > 0)
                                            <button type="button" wire:click="selectStation('{{ $rec['station'] }}'); setSource('wo')" style="background:none;border:0;color:#60a5fa;font-weight:700;cursor:pointer;font-size:.8rem;">{{ number_format($rec['wo']) }}</button>
                                        @else
                                            <span style="color:var(--cbm-text-muted);">-</span>
                                        @endif
                                    </td>
                                    <td style="text-align:center;white-space:nowrap;">
                                        @if($rec['dmi'] > 0)
                                            <button type="button" wire:click="selectStation('{{ $rec['station'] }}'); setSource('dmi')" style="background:none;border:0;color:#a78bfa;font-weight:700;cursor:pointer;font-size:.8rem;">{{ number_format($rec['dmi']) }}</button>
                                        @else
                                            <span style="color:var(--cbm-text-muted);">-</span>
                                        @endif
                                    </td>
                                    <td style="text-align:center;white-space:nowrap;">
                                        @if($rec['nsrdi'] > 0)
                                            <button type="button" wire:click="selectStation('{{ $rec['station'] }}'); setSource('nsrdi')" style="background:none;border:0;color:#34d399;font-weight:700;cursor:pointer;font-size:.8rem;">{{ number_format($rec['nsrdi']) }}</button>
                                        @else
                                            <span style="color:var(--cbm-text-muted);">-</span>
                                        @endif
                                    </td>
                                    <td style="text-align:center;white-space:nowrap;">
                                        {{ $rec['other'] > 0 ? number_format($rec['other']) : '-' }}
                                    </td>
                                    <td style="text-align:center;white-space:nowrap;">
                                        @if($rec['pending_status'] > 0)
                                            <span class="badge" style="background:rgba(245,158,11,.16);color:#33A4FA;border:1px solid rgba(245,158,11,.4);font-size:.7rem;font-weight:800;">{{ number_format($rec['pending_status']) }}</span>
                                        @else
                                            <span style="color:var(--cbm-text-muted);">0</span>
                                        @endif
                                    </td>
                                    <td style="text-align:right;white-space:nowrap;font-weight:800;">{{ number_format($rec['total']) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    @endif

    {{-- Summary KPI Cards --}}
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(185px,1fr));gap:.85rem;margin-bottom:1.15rem;">
        <div class="mod-card" style="padding:.9rem 1.1rem;">
            <div style="font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.05em;color:var(--cbm-text-muted);">
                Total Job {{ $stationFilter !== '' ? 'STA '.$stationFilter : '' }}
            </div>
            <div style="font-size:1.55rem;font-weight:800;color:var(--cbm-text);margin-top:.2rem;">{{ number_format($summary['total']) }}</div>
            <div style="font-size:.74rem;color:var(--cbm-text-muted);margin-top:.15rem;">Gabungan seluruh sumber aktif</div>
        </div>
        <div class="mod-card" style="padding:.9rem 1.1rem;">
            <div style="font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.05em;color:#3b82f6;">
                Dari DJA (Planned)
            </div>
            <div style="font-size:1.55rem;font-weight:800;color:#3b82f6;margin-top:.2rem;">{{ number_format($summary['planned']) }}</div>
            <div style="font-size:.74rem;color:var(--cbm-text-muted);margin-top:.15rem;">Penugasan langsung dari DJA</div>
        </div>
        <div class="mod-card" style="padding:.9rem 1.1rem;">
            <div style="font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.05em;color:#3A4EFB;">
                Sumber Lain / Non-DJA
            </div>
            <div style="font-size:1.55rem;font-weight:800;color:#3A4EFB;margin-top:.2rem;">{{ number_format($summary['non_dja']) }}</div>
            <div style="font-size:.74rem;color:var(--cbm-text-muted);margin-top:.15rem;">Unplanned, LGT, PPO, AIEC, CML, dll</div>
        </div>
        <div class="mod-card" style="padding:.9rem 1.1rem;">
            <div style="font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.05em;color:#33A4FA;">
                Open / Belum Selesai
            </div>
            <div style="font-size:1.55rem;font-weight:800;color:#33A4FA;margin-top:.2rem;">{{ number_format($summary['open']) }}</div>
            <div style="font-size:.74rem;color:var(--cbm-text-muted);margin-top:.15rem;">Closed di filter ini: {{ number_format($summary['closed']) }}</div>
        </div>
    </div>

    {{-- Empty Status Notification Banner --}}
    @if(($summary['pending_status'] ?? 0) > 0 || $onlyEmptyStatus)
        <div class="mod-card" style="padding:.75rem 1.05rem;margin-bottom:1rem;border-left:4px solid #33A4FA;background:rgba(245,158,11,.1);display:flex;align-items:center;justify-content:space-between;gap:.75rem;flex-wrap:wrap;">
            <div style="font-size:.8rem;color:var(--cbm-text);font-weight:600;">
                <strong style="color:#33A4FA;">Perhatian Status Kosong:</strong>
                Terdapat <strong>{{ number_format($summary['pending_status'] ?? 0) }}</strong> pekerjaan WO / DMI / NSRDI yang statusnya masih kosong (belum dipilih <strong>Closed</strong> atau <strong>Open + Reason</strong>).
            </div>
            <button type="button" wire:click="toggleOnlyEmptyStatus" class="mod-btn-outline" style="padding:.3rem .75rem;font-size:.75rem;border-color:#33A4FA;color:#33A4FA;font-weight:700;">
                {{ $onlyEmptyStatus ? 'Tampilkan Semua Job' : 'Filter Belum Diisi ('.number_format($summary['pending_status'] ?? 0).')' }}
            </button>
        </div>
    @endif

    {{-- Main Jobdesk Table Card --}}
    <div class="mod-card mod-card-accent-blue">
        {{-- Top Primary Module Tabs (mencegah modul tercampur) --}}
        @php
            $hasFindingsAuth = in_array('ict', $availableSources, true) || in_array('acsc', $availableSources, true);
            $isFindingsTab = in_array($sourceFilter, ['findings', 'ict', 'acsc'], true);
            $primaryTabs = [
                ['key' => '', 'label' => 'Semua', 'count' => (int) ($summary['total'] ?? 0), 'show' => true],
                ['key' => 'wo', 'label' => 'WO', 'count' => (int) ($sourceCounts['wo'] ?? 0), 'show' => in_array('wo', $availableSources, true)],
                ['key' => 'dmi', 'label' => 'DMI', 'count' => (int) ($sourceCounts['dmi'] ?? 0), 'show' => in_array('dmi', $availableSources, true)],
                ['key' => 'nsrdi', 'label' => 'NSRDI', 'count' => (int) ($sourceCounts['nsrdi'] ?? 0), 'show' => in_array('nsrdi', $availableSources, true)],
                ['key' => 'findings', 'label' => 'Findings', 'count' => (int) $findingsCount, 'show' => $hasFindingsAuth],
                ['key' => 'lgt', 'label' => 'LGT', 'count' => (int) ($sourceCounts['lgt'] ?? 0), 'show' => in_array('lgt', $availableSources, true)],
                ['key' => 'fumigation', 'label' => 'Fumigasi', 'count' => (int) ($sourceCounts['fumigation'] ?? 0), 'show' => in_array('fumigation', $availableSources, true)],
                ['key' => 'cleaning', 'label' => 'AIEC Cleaning', 'count' => (int) ($sourceCounts['cleaning'] ?? 0), 'show' => in_array('cleaning', $availableSources, true)],
                ['key' => 'ppo', 'label' => 'PPO Painting', 'count' => (int) ($sourceCounts['ppo'] ?? 0), 'show' => in_array('ppo', $availableSources, true)],
                ['key' => 'cml', 'label' => 'CML', 'count' => (int) ($sourceCounts['cml'] ?? 0), 'show' => ($sourceCounts['cml'] ?? 0) > 0 || $sourceFilter === 'cml'],
                ['key' => 'dbi', 'label' => 'DBI', 'count' => (int) ($sourceCounts['dbi'] ?? 0), 'show' => ($sourceCounts['dbi'] ?? 0) > 0 || $sourceFilter === 'dbi'],
                ['key' => 'stretcher', 'label' => 'Stretcher', 'count' => (int) ($sourceCounts['stretcher'] ?? 0), 'show' => ($sourceCounts['stretcher'] ?? 0) > 0 || $sourceFilter === 'stretcher'],
                ['key' => 'dja', 'label' => 'DJA Plan', 'count' => (int) ($sourceCounts['dja'] ?? 0), 'show' => ($sourceCounts['dja'] ?? 0) > 0 || $sourceFilter === 'dja'],
                ['key' => 'dja_r00', 'label' => 'DJA R00', 'count' => (int) ($sourceCounts['dja_r00'] ?? 0), 'show' => ($sourceCounts['dja_r00'] ?? 0) > 0 || $sourceFilter === 'dja_r00'],
            ];
        @endphp
        <div class="cbm-tabs" style="overflow-x:auto;flex-wrap:nowrap;scrollbar-width:thin;">
            @foreach($primaryTabs as $pTab)
                @if($pTab['show'])
                    @php
                        $isTabActive = $pTab['key'] === 'findings'
                            ? $isFindingsTab
                            : $sourceFilter === $pTab['key'];
                    @endphp
                    <button type="button"
                        wire:click="setSource('{{ $pTab['key'] }}')"
                        class="cbm-tab {{ $isTabActive ? 'active' : '' }}"
                        style="white-space:nowrap;flex-shrink:0;">
                        {{ $pTab['label'] }}
                        <span style="opacity:.78;font-size:.72rem;margin-left:.22rem;">({{ number_format($pTab['count']) }})</span>
                    </button>
                @endif
            @endforeach
        </div>

        {{-- Filter Bar --}}
        <div style="display:flex;align-items:center;justify-content:space-between;gap:.65rem;flex-wrap:wrap;padding:.8rem 1.25rem;border-bottom:1px solid var(--cbm-card-border);background:var(--cbm-bg-subtle);">
            <div style="display:flex;align-items:center;gap:.55rem;flex-wrap:wrap;flex:1;">
                <div style="display:inline-flex;align-items:center;border:1px solid var(--cbm-card-border);border-radius:.55rem;overflow:hidden;background:var(--cbm-card-bg);flex-shrink:0;">
                    <button type="button" wire:click="setTab('active')"
                        style="border:0;padding:.32rem .62rem;font-size:.73rem;font-weight:700;cursor:pointer;{{ $activeTab === 'active' ? 'background:var(--cbm-blue,#3A4EFB);color:#fff;' : 'background:transparent;color:var(--cbm-text-muted);' }}">
                        Aktif — Open
                    </button>
                    <button type="button" wire:click="setTab('planned')"
                        style="border:0;border-left:1px solid var(--cbm-card-border);padding:.32rem .62rem;font-size:.73rem;font-weight:700;cursor:pointer;{{ $activeTab === 'planned' ? 'background:var(--cbm-blue,#3A4EFB);color:#fff;' : 'background:transparent;color:var(--cbm-text-muted);' }}">
                        Dari DJA
                    </button>
                    <button type="button" wire:click="setTab('other')"
                        style="border:0;border-left:1px solid var(--cbm-card-border);padding:.32rem .62rem;font-size:.73rem;font-weight:700;cursor:pointer;{{ $activeTab === 'other' ? 'background:var(--cbm-blue,#3A4EFB);color:#fff;' : 'background:transparent;color:var(--cbm-text-muted);' }}">
                        Non-DJA
                    </button>
                    <button type="button" wire:click="setTab('all')"
                        style="border:0;border-left:1px solid var(--cbm-card-border);padding:.32rem .62rem;font-size:.73rem;font-weight:700;cursor:pointer;{{ $activeTab === 'all' ? 'background:var(--cbm-blue,#3A4EFB);color:#fff;' : 'background:transparent;color:var(--cbm-text-muted);' }}">
                        Semua Status
                    </button>
                </div>

                <input type="text"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Cari A/C reg, WO/NSRDI/DMI, task card, deskripsi..."
                    class="cbm-input"
                    style="min-width:210px;flex:1;max-width:300px;font-size:.8rem;">

                <select wire:model.live="sourceFilter" class="cbm-select-control" aria-label="Filter Sumber" style="min-width:165px;font-size:.8rem;">
                    <option value="">Semua Sumber Job</option>
                    @if($hasFindingsAuth)
                        <option value="findings">Findings (ICT + ACSC) ({{ number_format($findingsCount) }})</option>
                    @endif
                    @foreach($sources as $srcKey => $srcLabel)
                        @if(($sourceCounts[$srcKey] ?? 0) > 0 || $sourceFilter === $srcKey)
                            <option value="{{ $srcKey }}">{{ $srcLabel }} ({{ number_format($sourceCounts[$srcKey] ?? 0) }})</option>
                        @endif
                    @endforeach
                </select>

                <input type="date"
                    wire:model.live="dateFilter"
                    aria-label="Filter Tanggal"
                    class="cbm-input"
                    style="font-size:.8rem;">

                <button type="button"
                    wire:click="setDateToday"
                    class="mod-btn-outline"
                    style="padding:.32rem .68rem;font-size:.74rem;{{ $dateFilter === now()->toDateString() ? 'background:rgba(13,148,136,.15);color:#0d9488;border-color:rgba(13,148,136,.45);font-weight:700;' : '' }}">
                    Hari Ini ({{ now()->format('d M') }})
                </button>
                <button type="button"
                    wire:click="clearDateFilter"
                    class="mod-btn-outline"
                    style="padding:.32rem .68rem;font-size:.74rem;{{ $dateFilter === '' ? 'background:rgba(59,130,246,.12);color:#3b82f6;border-color:rgba(59,130,246,.35);font-weight:700;' : '' }}">
                    Semua Tanggal
                </button>

                @if($divisionFilter !== '' || $sourceFilter !== '' || $dateFilter !== '' || $search !== '' || $activeTab !== 'active' || $onlyEmptyStatus)
                    <button type="button" wire:click="resetFilters" class="mod-btn-outline" style="padding:.35rem .75rem;font-size:.76rem;">
                        Reset Filter
                    </button>
                @endif
            </div>
            <div style="font-size:.76rem;color:var(--cbm-text-muted);font-weight:600;">
                Menampilkan {{ number_format($jobs->total()) }} job
            </div>
        </div>

        {{-- Findings Sub-Pills (ICT vs AC Surveillance) --}}
        @if($isFindingsTab)
            <div style="display:flex;align-items:center;gap:.45rem;flex-wrap:wrap;padding:.55rem 1.25rem;border-bottom:1px solid var(--cbm-card-border);">
                <span style="font-size:.72rem;font-weight:700;color:var(--cbm-text-muted);text-transform:uppercase;letter-spacing:.04em;">Sub-tab Findings:</span>
                <button type="button" wire:click="setSource('findings')" class="mod-btn-outline"
                    style="padding:.22rem .62rem;font-size:.72rem;border-radius:9999px;{{ $sourceFilter === 'findings' ? 'background:rgba(59,130,246,.14);color:#3b82f6;border-color:rgba(59,130,246,.4);font-weight:700;' : '' }}">
                    Semua Findings ({{ number_format($findingsCount) }})
                </button>
                @if(in_array('ict', $availableSources, true))
                    <button type="button" wire:click="setSource('ict')" class="mod-btn-outline"
                        style="padding:.22rem .62rem;font-size:.72rem;border-radius:9999px;{{ $sourceFilter === 'ict' ? 'background:rgba(59,130,246,.14);color:#3b82f6;border-color:rgba(59,130,246,.4);font-weight:700;' : '' }}">
                        ICT Findings (PI/QAA) ({{ number_format($sourceCounts['ict'] ?? 0) }})
                    </button>
                @endif
                @if(in_array('acsc', $availableSources, true))
                    <button type="button" wire:click="setSource('acsc')" class="mod-btn-outline"
                        style="padding:.22rem .62rem;font-size:.72rem;border-radius:9999px;{{ $sourceFilter === 'acsc' ? 'background:rgba(59,130,246,.14);color:#3b82f6;border-color:rgba(59,130,246,.4);font-weight:700;' : '' }}">
                        AC Surveillance ({{ number_format($sourceCounts['acsc'] ?? 0) }})
                    </button>
                @endif
            </div>
        @elseif($sourceFilter === '' && ! empty(array_filter(array_intersect_key($canManageModules, array_flip(['lgt', 'ict', 'fumigation', 'cleaning', 'ppo'])))))
            <div style="display:flex;align-items:center;gap:.4rem;flex-wrap:wrap;padding:.5rem 1.25rem;border-bottom:1px solid var(--cbm-card-border);">
                <span style="font-size:.72rem;font-weight:700;color:var(--cbm-text-muted);text-transform:uppercase;letter-spacing:.04em;margin-right:.2rem;">Input Cepat Modul:</span>
                @if($canManageModules['lgt'] ?? false)
                    <button type="button" wire:click="openCreateModuleModal('lgt')" class="mod-btn-outline" style="padding:.2rem .58rem;font-size:.72rem;border-radius:9999px;">+ LGT</button>
                @endif
                @if($canManageModules['ict'] ?? false)
                    <button type="button" wire:click="openCreateModuleModal('ict')" class="mod-btn-outline" style="padding:.2rem .58rem;font-size:.72rem;border-radius:9999px;">+ Finding</button>
                @endif
                @if($canManageModules['fumigation'] ?? false)
                    <button type="button" wire:click="openCreateModuleModal('fumigation')" class="mod-btn-outline" style="padding:.2rem .58rem;font-size:.72rem;border-radius:9999px;">+ Fumigasi</button>
                @endif
                @if($canManageModules['cleaning'] ?? false)
                    <button type="button" wire:click="openCreateModuleModal('cleaning')" class="mod-btn-outline" style="padding:.2rem .58rem;font-size:.72rem;border-radius:9999px;">+ Cleaning</button>
                @endif
                @if($canManageModules['ppo'] ?? false)
                    <button type="button" wire:click="openCreateModuleModal('ppo')" class="mod-btn-outline" style="padding:.2rem .58rem;font-size:.72rem;border-radius:9999px;">+ PPO</button>
                @endif
            </div>
        @endif

        {{-- Desktop Table View (>= 768px) --}}
        <div class="mod-table-wrap mcard-desktop-table">
            @if($sourceFilter === 'wo')
                <table class="mod-table mod-table-compact">
                    <thead>
                        <tr>
                            <th>TANGGAL</th>
                            <th>A/C REG</th>
                            <th>NO DOC</th>
                            <th>WO CAT</th>
                            <th style="min-width:165px;">TASK CARD DESCRIPTION</th>
                            <th>PN PICKLIST</th>
                            <th style="min-width:135px;">REMARKS PPC WG TO LM</th>
                            <th>PLAN STA</th>
                            <th style="text-align:right;min-width:175px;">STATUS — CLOSED / OPEN</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($jobs as $job)
                            <tr wire:key="jobdesk-wo-{{ $job['uid'] }}">
                                <td style="white-space:nowrap;">
                                    <div style="font-weight:600;">{{ $job['date_display'] ?: ($job['date'] ?: '-') }}</div>
                                    @if(($job['due_date_display'] ?? '') !== '')
                                        <div style="font-size:.69rem;color:var(--cbm-text-muted);">Due: {{ $job['due_date_display'] }}</div>
                                    @endif
                                </td>
                                <td style="white-space:nowrap;font-weight:800;">{{ $job['aircraft_registration'] ?: '-' }}</td>
                                <td style="white-space:nowrap;font-family:monospace;font-weight:700;">{{ $job['doc_no'] ?: '-' }}</td>
                                <td style="white-space:nowrap;">{{ $job['wo_category'] ?: '-' }}</td>
                                <td>{{ $job['task_card_description'] ?: ($job['title'] ?: '-') }}</td>
                                <td style="white-space:nowrap;font-family:monospace;">{{ $job['pn_picklist'] ?: '-' }}</td>
                                <td>{{ $job['remarks_ppc_to_lm'] ?: '-' }}</td>
                                <td style="white-space:nowrap;">
                                    <span class="badge badge-info" style="font-weight:700;">{{ $job['plan_station'] ?: ($job['station'] ?: '-') }}</span>
                                </td>
                                <td style="text-align:right;white-space:nowrap;">
                                    @include('livewire.modules.job-desk.partials.status-options', ['job' => $job, 'canWrite' => $canWrite])
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" style="text-align:center;padding:2.5rem 1rem;color:var(--cbm-text-muted);">
                                    Belum ada job WO yang cocok dengan filter{{ $stationFilter !== '' ? ' untuk Plan STA '.$stationFilter : '' }}.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            @elseif($sourceFilter === 'dmi')
                <table class="mod-table mod-table-compact">
                    <thead>
                        <tr>
                            <th>TANGGAL</th>
                            <th>REG</th>
                            <th>DMI NO</th>
                            <th>DMI CAT</th>
                            <th>DEFER TYPE</th>
                            <th style="min-width:165px;">DMI DESCRIPTION</th>
                            <th>PN REQUIRED</th>
                            <th>PLAN STA</th>
                            <th style="min-width:135px;">REMARKS</th>
                            <th style="text-align:right;min-width:175px;">STATUS — CLOSED / OPEN</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($jobs as $job)
                            <tr wire:key="jobdesk-dmi-{{ $job['uid'] }}">
                                <td style="white-space:nowrap;">
                                    <div style="font-weight:600;">{{ $job['date_display'] ?: ($job['date'] ?: '-') }}</div>
                                    @if(($job['due_date_display'] ?? '') !== '')
                                        <div style="font-size:.69rem;color:var(--cbm-text-muted);">Due: {{ $job['due_date_display'] }}</div>
                                    @endif
                                </td>
                                <td style="white-space:nowrap;font-weight:800;">{{ $job['aircraft_registration'] ?: '-' }}</td>
                                <td style="white-space:nowrap;font-family:monospace;font-weight:700;">{{ $job['doc_no'] ?: '-' }}</td>
                                <td style="white-space:nowrap;">{{ $job['dmi_category'] ?: '-' }}</td>
                                <td style="white-space:nowrap;">{{ $job['defer_type'] ?: '-' }}</td>
                                <td>{{ $job['dmi_description'] ?: ($job['title'] ?: '-') }}</td>
                                <td style="white-space:nowrap;font-family:monospace;">
                                    <div>{{ $job['pn_required'] ?: '-' }}</div>
                                    @include('livewire.partials.ims-stock-badge', ['partNumber' => $job['pn_required'] ?? '', 'imsStockMap' => $imsStockMap])
                                </td>
                                <td style="white-space:nowrap;">
                                    <span class="badge badge-info" style="font-weight:700;">{{ $job['plan_station'] ?: ($job['station'] ?: '-') }}</span>
                                </td>
                                <td>{{ $job['remarks_text'] ?: '-' }}</td>
                                <td style="text-align:right;white-space:nowrap;">
                                    @include('livewire.modules.job-desk.partials.status-options', ['job' => $job, 'canWrite' => $canWrite])
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" style="text-align:center;padding:2.5rem 1rem;color:var(--cbm-text-muted);">
                                    Belum ada job DMI yang cocok dengan filter{{ $stationFilter !== '' ? ' untuk Plan STA '.$stationFilter : '' }}.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            @elseif($sourceFilter === 'nsrdi')
                <table class="mod-table mod-table-compact">
                    <thead>
                        <tr>
                            <th>TANGGAL</th>
                            <th>AC REG</th>
                            <th>NSRDI</th>
                            <th style="min-width:165px;">FINDINGS DESCRIPTION</th>
                            <th>PART NUMBER</th>
                            <th>PART DESCRIPTION</th>
                            <th>PLAN STA</th>
                            <th style="min-width:135px;">REMARKS</th>
                            <th style="text-align:right;min-width:175px;">STATUS — CLOSED / OPEN</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($jobs as $job)
                            <tr wire:key="jobdesk-nsrdi-{{ $job['uid'] }}">
                                <td style="white-space:nowrap;">
                                    <div style="font-weight:600;">{{ $job['date_display'] ?: ($job['date'] ?: '-') }}</div>
                                    @if(($job['due_date_display'] ?? '') !== '')
                                        <div style="font-size:.69rem;color:var(--cbm-text-muted);">Due: {{ $job['due_date_display'] }}</div>
                                    @endif
                                </td>
                                <td style="white-space:nowrap;font-weight:800;">{{ $job['aircraft_registration'] ?: '-' }}</td>
                                <td style="white-space:nowrap;font-family:monospace;font-weight:700;">{{ $job['doc_no'] ?: '-' }}</td>
                                <td>{{ $job['findings_description'] ?: ($job['title'] ?: '-') }}</td>
                                <td style="white-space:nowrap;font-family:monospace;">
                                    <div>{{ $job['part_number'] ?: '-' }}</div>
                                    @include('livewire.partials.ims-stock-badge', ['partNumber' => $job['part_number'] ?? '', 'imsStockMap' => $imsStockMap])
                                </td>
                                <td>{{ $job['part_description'] ?: '-' }}</td>
                                <td style="white-space:nowrap;">
                                    <span class="badge badge-info" style="font-weight:700;">{{ $job['plan_station'] ?: ($job['station'] ?: '-') }}</span>
                                </td>
                                <td>{{ $job['remarks_text'] ?: '-' }}</td>
                                <td style="text-align:right;white-space:nowrap;">
                                    @include('livewire.modules.job-desk.partials.status-options', ['job' => $job, 'canWrite' => $canWrite])
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" style="text-align:center;padding:2.5rem 1rem;color:var(--cbm-text-muted);">
                                    Belum ada job NSRDI yang cocok dengan filter{{ $stationFilter !== '' ? ' untuk Plan STA '.$stationFilter : '' }}.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            @elseif($sourceFilter === 'lgt')
                <table class="mod-table mod-table-compact">
                    <thead>
                        <tr>
                            <th>A/C REG</th>
                            <th>TANGGAL &amp; STA–STD</th>
                            <th>PLAN STA</th>
                            <th>DIVISI</th>
                            <th style="min-width:170px;">ACTION / TASK</th>
                            <th>MP</th>
                            <th style="min-width:130px;">REASON</th>
                            <th>STATUS</th>
                            <th style="text-align:right;min-width:165px;">AKSI</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($jobs as $job)
                            @php
                                $lgtDivColor = $job['division'] === 'aiec' ? '#3A4EFB' : '#3b82f6';
                            @endphp
                            <tr wire:key="jobdesk-lgt-{{ $job['uid'] }}">
                                <td style="font-weight:700;font-family:monospace;white-space:nowrap;">{{ $job['aircraft_registration'] ?: '-' }}</td>
                                <td style="white-space:nowrap;">
                                    <div style="font-weight:600;">{{ $job['date_display'] ?: ($job['date'] ?: '-') }}</div>
                                    <div style="font-size:.72rem;color:var(--cbm-text-muted);">{{ $job['lgt_window'] !== '' ? $job['lgt_window'] : '-' }}</div>
                                </td>
                                <td style="white-space:nowrap;"><span class="badge badge-info" style="font-weight:700;">{{ $job['station'] ?: '-' }}</span></td>
                                <td style="white-space:nowrap;">
                                    <span class="badge" style="font-size:.66rem;font-weight:800;background:{{ $lgtDivColor }}1f;color:{{ $lgtDivColor }};border:1px solid {{ $lgtDivColor }}55;">
                                        {{ strtoupper($job['lgt_slot'] ?: $job['division_label']) }}
                                    </span>
                                </td>
                                <td>{{ $job['title'] ?: '-' }}</td>
                                <td style="white-space:nowrap;">{{ $job['lgt_mp'] !== '' ? $job['lgt_mp'] : '-' }}</td>
                                <td>{{ $job['lgt_reason'] !== '' ? $job['lgt_reason'] : '-' }}</td>
                                <td style="white-space:nowrap;">
                                    @if($job['is_closed'])
                                        <span class="badge badge-success">{{ $job['status'] }}</span>
                                    @else
                                        <span class="badge badge-warning">{{ $job['status'] ?: 'OPEN' }}</span>
                                    @endif
                                </td>
                                <td style="text-align:right;white-space:nowrap;">
                                    <div style="display:inline-flex;align-items:center;gap:.35rem;">
                                        @if($canManageModules['lgt'] ?? false)
                                            <button type="button" wire:click="openEditModuleModal('lgt', {{ $job['sort_id'] }}, '{{ $job['lgt_slot'] }}')" class="mod-btn-primary" style="padding:.28rem .65rem;font-size:.74rem;">
                                                Update LGT
                                            </button>
                                        @endif
                                        @if(\Illuminate\Support\Facades\Route::has($job['route_name']))
                                            <a href="{{ route($job['route_name'], $job['route_params']) }}" wire:navigate class="mod-btn-outline" style="padding:.28rem .65rem;font-size:.74rem;text-decoration:none;">
                                                Buka Modul
                                            </a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" style="text-align:center;padding:2.5rem 1rem;color:var(--cbm-text-muted);">
                                    Belum ada job LGT yang cocok dengan filter{{ $stationFilter !== '' ? ' untuk Plan STA '.$stationFilter : '' }}.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            @elseif(in_array($sourceFilter, ['findings', 'ict', 'acsc'], true))
                <table class="mod-table mod-table-compact">
                    <thead>
                        <tr>
                            <th>SUMBER</th>
                            <th>A/C REG</th>
                            <th>NO FINDING / DOC</th>
                            <th>AREA / CAT</th>
                            <th style="min-width:190px;">DESKRIPSI TEMUAN</th>
                            <th>PLAN STA</th>
                            <th>TGL / DUE</th>
                            <th>STATUS</th>
                            <th style="text-align:right;min-width:155px;">AKSI</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($jobs as $job)
                            <tr wire:key="jobdesk-finding-{{ $job['uid'] }}">
                                <td style="white-space:nowrap;">
                                    <span class="badge" style="font-size:.66rem;font-weight:800;{{ $job['source_key'] === 'ict' ? 'background:rgba(59,130,246,.14);color:#3b82f6;border:1px solid rgba(59,130,246,.35);' : 'background:rgba(139,92,246,.14);color:#3A4EFB;border:1px solid rgba(139,92,246,.35);' }}">
                                        {{ $job['source_key'] === 'ict' ? 'ICT' : 'ACSC' }}
                                    </span>
                                </td>
                                <td style="font-weight:700;font-family:monospace;white-space:nowrap;">{{ $job['aircraft_registration'] ?: '-' }}</td>
                                <td style="font-weight:700;font-family:monospace;white-space:nowrap;">{{ $job['doc_no'] ?: '-' }}</td>
                                <td style="white-space:nowrap;">
                                    <div>{{ $job['work_group'] ?: '-' }}</div>
                                    @if($job['category'] !== '')
                                        <div style="font-size:.7rem;color:var(--cbm-text-muted);">{{ $job['category'] }}</div>
                                    @endif
                                </td>
                                <td>
                                    <div style="font-weight:600;">{{ $job['title'] ?: '-' }}</div>
                                    @if($job['description'] !== '' && $job['description'] !== $job['title'])
                                        <div style="font-size:.73rem;color:var(--cbm-text-muted);margin-top:.12rem;">{{ \Illuminate\Support\Str::limit($job['description'], 110) }}</div>
                                    @endif
                                </td>
                                <td style="white-space:nowrap;"><span class="badge badge-info" style="font-weight:700;">{{ $job['station'] ?: '-' }}</span></td>
                                <td style="white-space:nowrap;">
                                    <div>{{ $job['date_display'] ?: ($job['date'] ?: '-') }}</div>
                                    @if(($job['due_date_display'] ?? $job['due_date']) !== '')
                                        <div style="font-size:.7rem;color:var(--cbm-text-muted);">Due: {{ $job['due_date_display'] ?: $job['due_date'] }}</div>
                                    @endif
                                </td>
                                <td style="white-space:nowrap;">
                                    @if($job['is_closed'])
                                        <span class="badge badge-success">{{ $job['status'] }}</span>
                                    @else
                                        <span class="badge badge-warning">{{ $job['status'] ?: 'Open' }}</span>
                                    @endif
                                </td>
                                <td style="text-align:right;white-space:nowrap;">
                                    <div style="display:inline-flex;align-items:center;gap:.35rem;">
                                        @if($canManageModules[$job['source_key']] ?? false)
                                            <button type="button" wire:click="openEditModuleModal('{{ $job['source_key'] }}', {{ $job['sort_id'] }})" class="mod-btn-primary" style="padding:.28rem .65rem;font-size:.74rem;">
                                                Update
                                            </button>
                                        @endif
                                        @if(\Illuminate\Support\Facades\Route::has($job['route_name']))
                                            <a href="{{ route($job['route_name'], $job['route_params']) }}" wire:navigate class="mod-btn-outline" style="padding:.28rem .65rem;font-size:.74rem;text-decoration:none;">
                                                Buka Modul
                                            </a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" style="text-align:center;padding:2.5rem 1rem;color:var(--cbm-text-muted);">
                                    Belum ada Findings yang cocok dengan filter{{ $stationFilter !== '' ? ' untuk Plan STA '.$stationFilter : '' }}.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            @elseif($sourceFilter === 'fumigation')
                <table class="mod-table mod-table-compact">
                    <thead>
                        <tr>
                            <th>A/C REG</th>
                            <th>NO WO</th>
                            <th>CHEMICAL &amp; DOSAGE</th>
                            <th style="min-width:170px;">DESKRIPSI &amp; REMARKS</th>
                            <th>PERFORMED BY</th>
                            <th>PLAN STA</th>
                            <th>TANGGAL</th>
                            <th>STATUS</th>
                            <th style="text-align:right;min-width:155px;">AKSI</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($jobs as $job)
                            <tr wire:key="jobdesk-fum-{{ $job['uid'] }}">
                                <td style="font-weight:700;font-family:monospace;white-space:nowrap;">{{ $job['aircraft_registration'] ?: '-' }}</td>
                                <td style="font-weight:700;font-family:monospace;white-space:nowrap;">{{ $job['doc_no'] ?: '-' }}</td>
                                <td style="white-space:nowrap;">
                                    <div>{{ $job['task_card'] ?: '-' }}</div>
                                    @if(($job['dosage'] ?? '') !== '')
                                        <div style="font-size:.72rem;color:var(--cbm-text-muted);">{{ $job['dosage'] }}</div>
                                    @endif
                                </td>
                                <td>
                                    <div style="font-weight:600;">{{ $job['title'] ?: '-' }}</div>
                                    @if($job['description'] !== '' && $job['description'] !== $job['title'])
                                        <div style="font-size:.73rem;color:var(--cbm-text-muted);">{{ \Illuminate\Support\Str::limit($job['description'], 100) }}</div>
                                    @endif
                                </td>
                                <td style="white-space:nowrap;">{{ $job['work_group'] ?: '-' }}</td>
                                <td style="white-space:nowrap;"><span class="badge badge-info" style="font-weight:700;">{{ $job['station'] ?: '-' }}</span></td>
                                <td style="white-space:nowrap;">{{ $job['date_display'] ?: ($job['date'] ?: '-') }}</td>
                                <td style="white-space:nowrap;">
                                    @if($job['is_closed'])
                                        <span class="badge badge-success">{{ $job['status'] }}</span>
                                    @else
                                        <span class="badge badge-warning">{{ $job['status'] ?: 'Open' }}</span>
                                    @endif
                                </td>
                                <td style="text-align:right;white-space:nowrap;">
                                    <div style="display:inline-flex;align-items:center;gap:.35rem;">
                                        @if($canManageModules['fumigation'] ?? false)
                                            <button type="button" wire:click="openEditModuleModal('fumigation', {{ $job['sort_id'] }})" class="mod-btn-primary" style="padding:.28rem .65rem;font-size:.74rem;">
                                                Update
                                            </button>
                                        @endif
                                        @if(\Illuminate\Support\Facades\Route::has($job['route_name']))
                                            <a href="{{ route($job['route_name'], $job['route_params']) }}" wire:navigate class="mod-btn-outline" style="padding:.28rem .65rem;font-size:.74rem;text-decoration:none;">
                                                Buka Modul
                                            </a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" style="text-align:center;padding:2.5rem 1rem;color:var(--cbm-text-muted);">
                                    Belum ada job Fumigasi yang cocok dengan filter{{ $stationFilter !== '' ? ' untuk Plan STA '.$stationFilter : '' }}.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            @elseif($sourceFilter === 'cleaning')
                <table class="mod-table mod-table-compact">
                    <thead>
                        <tr>
                            <th>A/C REG</th>
                            <th>REF / TIPE</th>
                            <th>SHIFT</th>
                            <th style="min-width:170px;">REMARKS</th>
                            <th>PLAN STA</th>
                            <th>TANGGAL</th>
                            <th>STATUS</th>
                            <th style="text-align:right;min-width:155px;">AKSI</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($jobs as $job)
                            <tr wire:key="jobdesk-cln-{{ $job['uid'] }}">
                                <td style="font-weight:700;font-family:monospace;white-space:nowrap;">{{ $job['aircraft_registration'] ?: '-' }}</td>
                                <td style="white-space:nowrap;">
                                    <div style="font-weight:700;font-family:monospace;">{{ $job['doc_no'] ?: '-' }}</div>
                                    <div style="font-size:.72rem;color:var(--cbm-text-muted);">{{ $job['category'] ?: '-' }}</div>
                                </td>
                                <td style="white-space:nowrap;">{{ ($job['shift'] ?? '') !== '' ? $job['shift'] : '-' }}</td>
                                <td>{{ $job['description'] !== '' ? \Illuminate\Support\Str::limit($job['description'], 110) : '-' }}</td>
                                <td style="white-space:nowrap;"><span class="badge badge-info" style="font-weight:700;">{{ $job['station'] ?: '-' }}</span></td>
                                <td style="white-space:nowrap;">{{ $job['date_display'] ?: ($job['date'] ?: '-') }}</td>
                                <td style="white-space:nowrap;">
                                    @if($job['is_closed'])
                                        <span class="badge badge-success">{{ $job['status'] }}</span>
                                    @else
                                        <span class="badge badge-warning">{{ $job['status'] ?: 'Open' }}</span>
                                    @endif
                                </td>
                                <td style="text-align:right;white-space:nowrap;">
                                    <div style="display:inline-flex;align-items:center;gap:.35rem;">
                                        @if($canManageModules['cleaning'] ?? false)
                                            <button type="button" wire:click="openEditModuleModal('cleaning', {{ $job['sort_id'] }})" class="mod-btn-primary" style="padding:.28rem .65rem;font-size:.74rem;">
                                                Update
                                            </button>
                                        @endif
                                        @if(\Illuminate\Support\Facades\Route::has($job['route_name']))
                                            <a href="{{ route($job['route_name'], $job['route_params']) }}" wire:navigate class="mod-btn-outline" style="padding:.28rem .65rem;font-size:.74rem;text-decoration:none;">
                                                Buka Modul
                                            </a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" style="text-align:center;padding:2.5rem 1rem;color:var(--cbm-text-muted);">
                                    Belum ada job AIEC Cleaning yang cocok dengan filter{{ $stationFilter !== '' ? ' untuk Plan STA '.$stationFilter : '' }}.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            @elseif($sourceFilter === 'ppo')
                <table class="mod-table mod-table-compact">
                    <thead>
                        <tr>
                            <th>A/C REG</th>
                            <th>AREA / SEVERITY</th>
                            <th style="min-width:190px;">WORK SCOPE &amp; NOTES</th>
                            <th>PLAN STA</th>
                            <th>PLAN DATE</th>
                            <th>STATUS</th>
                            <th style="text-align:right;min-width:155px;">AKSI</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($jobs as $job)
                            <tr wire:key="jobdesk-ppo-{{ $job['uid'] }}">
                                <td style="font-weight:700;font-family:monospace;white-space:nowrap;">{{ $job['aircraft_registration'] ?: '-' }}</td>
                                <td style="white-space:nowrap;">
                                    <div>{{ $job['task_card'] ?: '-' }}</div>
                                    @if($job['category'] !== '')
                                        <div style="font-size:.72rem;color:var(--cbm-text-muted);">{{ $job['category'] }}</div>
                                    @endif
                                </td>
                                <td>
                                    <div style="font-weight:600;">{{ $job['title'] ?: '-' }}</div>
                                    @if($job['description'] !== '' && $job['description'] !== $job['title'])
                                        <div style="font-size:.73rem;color:var(--cbm-text-muted);">{{ \Illuminate\Support\Str::limit($job['description'], 110) }}</div>
                                    @endif
                                </td>
                                <td style="white-space:nowrap;"><span class="badge badge-info" style="font-weight:700;">{{ $job['station'] ?: '-' }}</span></td>
                                <td style="white-space:nowrap;">{{ $job['date_display'] ?: ($job['date'] ?: '-') }}</td>
                                <td style="white-space:nowrap;">
                                    @if($job['is_closed'])
                                        <span class="badge badge-success">{{ $job['status'] }}</span>
                                    @else
                                        <span class="badge badge-warning">{{ $job['status'] ?: 'PLANNED' }}</span>
                                    @endif
                                </td>
                                <td style="text-align:right;white-space:nowrap;">
                                    <div style="display:inline-flex;align-items:center;gap:.35rem;">
                                        @if($canManageModules['ppo'] ?? false)
                                            <button type="button" wire:click="openEditModuleModal('ppo', {{ $job['sort_id'] }})" class="mod-btn-primary" style="padding:.28rem .65rem;font-size:.74rem;">
                                                Update
                                            </button>
                                        @endif
                                        @if(\Illuminate\Support\Facades\Route::has($job['route_name']))
                                            <a href="{{ route($job['route_name'], $job['route_params']) }}" wire:navigate class="mod-btn-outline" style="padding:.28rem .65rem;font-size:.74rem;text-decoration:none;">
                                                Buka Modul
                                            </a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" style="text-align:center;padding:2.5rem 1rem;color:var(--cbm-text-muted);">
                                    Belum ada job PPO Painting yang cocok dengan filter{{ $stationFilter !== '' ? ' untuk Plan STA '.$stationFilter : '' }}.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            @else
                <table class="mod-table mod-table-compact">
                    <thead>
                        <tr>
                            <th>TANGGAL</th>
                            <th>PLAN STA</th>
                            <th>DIVISI &amp; SUMBER</th>
                            <th>A/C REG</th>
                            <th>NO. DOKUMEN / TASK</th>
                            <th style="min-width:175px;">JOBDESK / DESKRIPSI</th>
                            <th>STATUS &amp; EVIDENCE</th>
                            <th style="text-align:right;">AKSI</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($jobs as $job)
                            @php
                                $jobDivColor = match ($job['division']) {
                                    'aiec' => '#3A4EFB',
                                    'painting' => '#3A4EFB',
                                    default => '#3b82f6',
                                };
                            @endphp
                            <tr wire:key="jobdesk-{{ $job['uid'] }}">
                                <td style="white-space:nowrap;">
                                    <div style="font-weight:600;">{{ $job['date_display'] ?: ($job['date'] ?: '-') }}</div>
                                    @if(($job['due_date_display'] ?? $job['due_date']) !== '')
                                        <div style="font-size:.72rem;color:var(--cbm-text-muted);">Due: {{ $job['due_date_display'] ?: $job['due_date'] }}</div>
                                    @endif
                                </td>
                                <td style="white-space:nowrap;">
                                    <span class="badge badge-info" style="font-weight:700;">{{ $job['station'] ?: '-' }}</span>
                                    @if($job['act_station'] !== '' && $job['act_station'] !== $job['station'])
                                        <div style="font-size:.68rem;color:var(--cbm-text-muted);margin-top:.15rem;">
                                            Act: {{ $job['act_station'] }}
                                        </div>
                                    @elseif(count($job['stations_all']) > 1)
                                        <div style="font-size:.7rem;color:var(--cbm-text-muted);margin-top:.15rem;">
                                            {{ implode(' → ', $job['stations_all']) }}
                                        </div>
                                    @endif
                                </td>
                                <td style="white-space:nowrap;">
                                    <div style="display:flex;align-items:center;gap:.35rem;flex-wrap:wrap;">
                                        <span class="badge" style="font-size:.66rem;font-weight:800;background:{{ $jobDivColor }}1f;color:{{ $jobDivColor }};border:1px solid {{ $jobDivColor }}55;">
                                            {{ $job['division_label'] }}
                                        </span>
                                        <span style="font-weight:700;font-size:.8rem;color:var(--cbm-text);">{{ $job['source_label'] }}</span>
                                    </div>
                                    <div style="margin-top:.18rem;">
                                        @if($job['is_planned'])
                                            <span class="badge" style="font-size:.66rem;background:rgba(59,130,246,.14);color:#3b82f6;border:1px solid rgba(59,130,246,.3);">DJA</span>
                                        @else
                                            <span class="badge" style="font-size:.66rem;background:rgba(139,92,246,.14);color:#3A4EFB;border:1px solid rgba(139,92,246,.3);">Non-DJA</span>
                                        @endif
                                    </div>
                                </td>
                                <td style="white-space:nowrap;">
                                    <div style="font-weight:700;">{{ $job['aircraft_registration'] ?: '-' }}</div>
                                    @if($job['operator'] !== '')
                                        <div style="font-size:.72rem;color:var(--cbm-text-muted);">{{ $job['operator'] }}</div>
                                    @endif
                                </td>
                                <td style="white-space:nowrap;">
                                    <div style="font-weight:700;font-family:monospace;">{{ $job['doc_no'] ?: '-' }}</div>
                                    @if($job['task_card'] !== '')
                                        <div style="font-size:.72rem;color:var(--cbm-text-muted);">{{ $job['task_card'] }}</div>
                                    @endif
                                    @php $unifiedPn = $job['part_number'] ?: ($job['pn_required'] ?? ''); @endphp
                                    @if($unifiedPn !== '')
                                        @include('livewire.partials.ims-stock-badge', ['partNumber' => $unifiedPn, 'imsStockMap' => $imsStockMap])
                                    @endif
                                </td>
                                <td>
                                    <div style="font-weight:600;color:var(--cbm-text);">{{ $job['title'] ?: '-' }}</div>
                                    @if($job['description'] !== '' && $job['description'] !== $job['title'])
                                        <div style="font-size:.75rem;color:var(--cbm-text-muted);margin-top:.15rem;">
                                            {{ \Illuminate\Support\Str::limit($job['description'], 110) }}
                                        </div>
                                    @endif
                                    @if($job['work_group'] !== '' || $job['category'] !== '')
                                        <div style="font-size:.7rem;color:var(--cbm-text-muted);margin-top:.15rem;">
                                            {{ trim(implode(' · ', array_filter([$job['work_group'], $job['category']]))) }}
                                        </div>
                                    @endif
                                </td>
                                <td style="white-space:nowrap;">
                                    @if(! empty($job['supports_status_option']))
                                        @if($job['leader_status'] === 'closed')
                                            <span class="badge badge-success">Closed</span>
                                        @elseif($job['leader_status'] === 'open')
                                            <span class="badge badge-warning">Open &bull; {{ $job['reason_code'] }}</span>
                                            @if($job['reason_text'] !== '')
                                                <div style="font-size:.7rem;color:var(--cbm-text-muted);margin-top:.15rem;white-space:normal;max-width:180px;">
                                                    {{ \Illuminate\Support\Str::limit($job['reason_text'], 60) }}
                                                </div>
                                            @endif
                                        @else
                                            <span class="badge" style="background:rgba(245,158,11,.16);color:#33A4FA;border:1px solid rgba(245,158,11,.45);">Belum Diisi</span>
                                        @endif
                                    @else
                                        <div>
                                            @if($job['is_closed'])
                                                <span class="badge badge-success">{{ $job['status'] }}</span>
                                            @else
                                                <span class="badge badge-warning">{{ $job['status'] ?: 'Open' }}</span>
                                            @endif
                                        </div>
                                    @endif
                                    @if(! empty($job['evidence_url']))
                                        <div style="margin-top:.28rem;">
                                            <a href="{{ $job['evidence_url'] }}" target="_blank" rel="noopener noreferrer"
                                                style="font-size:.72rem;font-weight:700;color:#3A4EFB;text-decoration:none;display:inline-flex;align-items:center;gap:.2rem;">
                                                Lihat Evidence ↗
                                            </a>
                                        </div>
                                    @endif
                                </td>
                                <td style="text-align:right;white-space:nowrap;">
                                    <div style="display:inline-flex;align-items:center;gap:.35rem;flex-wrap:wrap;justify-content:flex-end;">
                                        @if($canWrite && ! empty($job['supports_status_option']))
                                            @include('livewire.modules.job-desk.partials.status-options', ['job' => $job, 'canWrite' => $canWrite, 'compact' => true])
                                        @elseif($canWrite && ! empty($job['can_upload_evidence']))
                                            <button type="button"
                                                wire:click="openEvidenceModal('{{ $job['source_key'] }}', {{ $job['sort_id'] }})"
                                                class="{{ $job['is_closed'] ? 'mod-btn-outline' : 'mod-btn-primary' }}"
                                                style="padding:.28rem .65rem;font-size:.74rem;">
                                                {{ $job['is_closed'] ? 'Update Evidence' : 'Upload Evidence & Close' }}
                                            </button>
                                        @elseif(! empty($job['can_quick_edit']) && ($canManageModules[$job['source_key']] ?? false))
                                            <button type="button"
                                                wire:click="openEditModuleModal('{{ $job['source_key'] }}', {{ $job['sort_id'] }}, '{{ $job['lgt_slot'] ?? '' }}')"
                                                class="mod-btn-primary"
                                                style="padding:.28rem .65rem;font-size:.74rem;">
                                                Update
                                            </button>
                                        @endif
                                        @if(\Illuminate\Support\Facades\Route::has($job['route_name']))
                                            <a href="{{ route($job['route_name'], $job['route_params']) }}" wire:navigate class="mod-btn-outline" style="padding:.28rem .65rem;font-size:.74rem;text-decoration:none;">
                                                Buka Modul
                                            </a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" style="text-align:center;padding:2.5rem 1rem;color:var(--cbm-text-muted);">
                                    Belum ada job yang cocok dengan filter{{ $stationFilter !== '' ? ' untuk Plan STA '.$stationFilter : '' }}.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            @endif
        </div>

        {{-- Mobile Card View (< 768px): ringkas hanya field penting + Closed / Open --}}
        <div class="mcard-mobile-list" aria-label="Daftar kartu pekerjaan station">
            @forelse($jobs as $job)
                @php
                    $jobDivColor = match ($job['division']) {
                        'aiec' => '#3A4EFB',
                        'painting' => '#3A4EFB',
                        default => '#3b82f6',
                    };
                @endphp
                <div wire:key="jobdesk-card-{{ $job['uid'] }}" style="border:1px solid {{ ! empty($job['is_status_empty']) ? 'rgba(245,158,11,.55)' : 'var(--cbm-card-border)' }};border-radius:.75rem;padding:.8rem .85rem;background:var(--cbm-card-bg);display:flex;flex-direction:column;gap:.48rem;">
                    {{-- Header: Reg + Plan STA + Divisi + Status --}}
                    <div style="display:flex;align-items:center;justify-content:space-between;gap:.4rem;flex-wrap:wrap;">
                        <div style="display:flex;align-items:center;gap:.35rem;flex-wrap:wrap;">
                            <span style="font-family:monospace;font-size:.96rem;font-weight:800;color:var(--cbm-text);">
                                {{ $job['aircraft_registration'] ?: '-' }}
                            </span>
                            <span class="badge badge-info" style="font-size:.66rem;font-weight:800;">
                                STA {{ $job['plan_station'] ?: ($job['station'] ?: '-') }}
                            </span>
                            <span class="badge" style="font-size:.64rem;font-weight:800;background:{{ $jobDivColor }}1f;color:{{ $jobDivColor }};border:1px solid {{ $jobDivColor }}55;">
                                {{ $job['division_label'] }}
                            </span>
                        </div>
                        @if(! empty($job['supports_status_option']))
                            @if($job['leader_status'] === 'closed')
                                <span class="badge badge-success" style="font-size:.66rem;">Closed</span>
                            @elseif($job['leader_status'] === 'open')
                                <span class="badge badge-warning" style="font-size:.66rem;">Open &bull; {{ $job['reason_code'] }}</span>
                            @else
                                <span class="badge" style="font-size:.66rem;background:rgba(245,158,11,.16);color:#33A4FA;border:1px solid rgba(245,158,11,.45);">Belum Diisi</span>
                            @endif
                        @elseif($job['is_closed'])
                            <span class="badge badge-success" style="font-size:.66rem;">{{ $job['status'] }}</span>
                        @else
                            <span class="badge badge-warning" style="font-size:.66rem;">{{ $job['status'] ?: 'Open' }}</span>
                        @endif
                    </div>

                    @if($job['source_key'] === 'wo')
                        <div style="font-size:.75rem;color:var(--cbm-text-muted);display:flex;gap:.5rem;flex-wrap:wrap;">
                            <span>No Doc: <strong style="font-family:monospace;color:var(--cbm-text);">{{ $job['doc_no'] ?: '-' }}</strong></span>
                            <span>Tgl: <strong style="color:var(--cbm-text);">{{ $job['date_display'] ?: ($job['date'] ?: '-') }}</strong></span>
                            @if($job['wo_category'] !== '')
                                <span>Cat: <strong style="color:var(--cbm-text);">{{ $job['wo_category'] }}</strong></span>
                            @endif
                        </div>
                        <div style="font-size:.82rem;font-weight:600;color:var(--cbm-text);line-height:1.35;">
                            {{ $job['task_card_description'] ?: ($job['title'] ?: '-') }}
                        </div>
                        @if($job['pn_picklist'] !== '' || $job['remarks_ppc_to_lm'] !== '')
                            <div style="font-size:.73rem;color:var(--cbm-text-muted);display:flex;flex-direction:column;gap:.15rem;">
                                @if($job['pn_picklist'] !== '')
                                    <span>PN Picklist: <strong style="font-family:monospace;color:var(--cbm-text);">{{ $job['pn_picklist'] }}</strong></span>
                                @endif
                                @if($job['remarks_ppc_to_lm'] !== '')
                                    <span>Remarks PPC: {{ \Illuminate\Support\Str::limit($job['remarks_ppc_to_lm'], 90) }}</span>
                                @endif
                            </div>
                        @endif
                    @elseif($job['source_key'] === 'dmi')
                        <div style="font-size:.75rem;color:var(--cbm-text-muted);display:flex;gap:.5rem;flex-wrap:wrap;">
                            <span>DMI No: <strong style="font-family:monospace;color:var(--cbm-text);">{{ $job['doc_no'] ?: '-' }}</strong></span>
                            <span>Tgl: <strong style="color:var(--cbm-text);">{{ $job['date_display'] ?: ($job['date'] ?: '-') }}</strong></span>
                            @if($job['dmi_category'] !== '')
                                <span>Cat: <strong style="color:var(--cbm-text);">{{ $job['dmi_category'] }}</strong></span>
                            @endif
                            @if($job['defer_type'] !== '')
                                <span>Defer: <strong style="color:var(--cbm-text);">{{ $job['defer_type'] }}</strong></span>
                            @endif
                        </div>
                        <div style="font-size:.82rem;font-weight:600;color:var(--cbm-text);line-height:1.35;">
                            {{ $job['dmi_description'] ?: ($job['title'] ?: '-') }}
                        </div>
                        @if($job['pn_required'] !== '' || $job['remarks_text'] !== '')
                            <div style="font-size:.73rem;color:var(--cbm-text-muted);display:flex;flex-direction:column;gap:.15rem;">
                                @if($job['pn_required'] !== '')
                                    <span>PN Required: <strong style="font-family:monospace;color:var(--cbm-text);">{{ $job['pn_required'] }}</strong></span>
                                @endif
                                @if($job['remarks_text'] !== '')
                                    <span>Remarks: {{ \Illuminate\Support\Str::limit($job['remarks_text'], 90) }}</span>
                                @endif
                            </div>
                        @endif
                    @elseif($job['source_key'] === 'nsrdi')
                        <div style="font-size:.75rem;color:var(--cbm-text-muted);display:flex;gap:.5rem;flex-wrap:wrap;">
                            <span>NSRDI: <strong style="font-family:monospace;color:var(--cbm-text);">{{ $job['doc_no'] ?: '-' }}</strong></span>
                            <span>Tgl: <strong style="color:var(--cbm-text);">{{ $job['date_display'] ?: ($job['date'] ?: '-') }}</strong></span>
                            @if($job['part_number'] !== '')
                                <span>Part No: <strong style="font-family:monospace;color:var(--cbm-text);">{{ $job['part_number'] }}</strong></span>
                            @endif
                        </div>
                        <div style="font-size:.82rem;font-weight:600;color:var(--cbm-text);line-height:1.35;">
                            {{ $job['findings_description'] ?: ($job['title'] ?: '-') }}
                        </div>
                        @if($job['part_description'] !== '' || $job['remarks_text'] !== '')
                            <div style="font-size:.73rem;color:var(--cbm-text-muted);display:flex;flex-direction:column;gap:.15rem;">
                                @if($job['part_description'] !== '')
                                    <span>Part Desc: {{ \Illuminate\Support\Str::limit($job['part_description'], 80) }}</span>
                                @endif
                                @if($job['remarks_text'] !== '')
                                    <span>Remarks: {{ \Illuminate\Support\Str::limit($job['remarks_text'], 90) }}</span>
                                @endif
                            </div>
                        @endif
                    @else
                        <div style="font-size:.76rem;color:var(--cbm-text-muted);display:flex;align-items:center;justify-content:space-between;gap:.4rem;flex-wrap:wrap;">
                            <span>
                                <strong style="font-family:monospace;color:var(--cbm-text);">{{ $job['doc_no'] ?: '-' }}</strong>
                                &bull; {{ $job['source_label'] }}
                            </span>
                            <span>{{ $job['date_display'] ?: ($job['date'] ?: '-') }}</span>
                        </div>
                        <div style="font-size:.82rem;font-weight:600;color:var(--cbm-text);line-height:1.35;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;">
                            {{ $job['title'] ?: '-' }}
                        </div>
                    @endif

                    {{-- Action Footer --}}
                    <div style="display:flex;align-items:center;justify-content:space-between;gap:.45rem;padding-top:.45rem;border-top:1px solid var(--cbm-card-border);flex-wrap:wrap;">
                        @if($canWrite && ! empty($job['supports_status_option']))
                            @include('livewire.modules.job-desk.partials.status-options', ['job' => $job, 'canWrite' => $canWrite])
                        @else
                            <div style="display:flex;align-items:center;gap:.4rem;flex-wrap:wrap;">
                                @if(! empty($job['evidence_url']))
                                    <a href="{{ $job['evidence_url'] }}" target="_blank" rel="noopener noreferrer"
                                        style="font-size:.72rem;font-weight:700;color:#3A4EFB;text-decoration:none;">
                                        Evidence ↗
                                    </a>
                                @endif
                            </div>
                            <div style="display:inline-flex;align-items:center;gap:.35rem;">
                                @if(! empty($job['can_quick_edit']) && ($canManageModules[$job['source_key']] ?? false))
                                    <button type="button"
                                        wire:click="openEditModuleModal('{{ $job['source_key'] }}', {{ $job['sort_id'] }}, '{{ $job['lgt_slot'] ?? '' }}')"
                                        class="mod-btn-primary"
                                        style="padding:.3rem .62rem;font-size:.72rem;">
                                        Update
                                    </button>
                                @endif
                                @if(\Illuminate\Support\Facades\Route::has($job['route_name']))
                                    <a href="{{ route($job['route_name'], $job['route_params']) }}" wire:navigate class="mod-btn-outline" style="padding:.3rem .62rem;font-size:.72rem;text-decoration:none;">
                                        Modul
                                    </a>
                                @endif
                            </div>
                        @endif
                    </div>
                </div>
            @empty
                <div style="text-align:center;padding:2rem 1rem;color:var(--cbm-text-muted);font-size:.82rem;">
                    Belum ada job yang cocok dengan filter{{ $stationFilter !== '' ? ' untuk Plan STA '.$stationFilter : '' }}.
                </div>
            @endforelse
        </div>

        @if($jobs->hasPages())
            <div style="padding:.85rem 1.25rem;border-top:1px solid var(--cbm-card-border);">
                {{ $jobs->links() }}
            </div>
        @endif
    </div>

    {{-- Modal 1: Upload Evidence & Close --}}
    @if($isEvidenceModalOpen)
    <div class="cbm-modal-overlay"
        x-data
        x-on:keydown.escape.window="$wire.closeEvidenceModal()"
        wire:click.self="closeEvidenceModal"
        style="display:flex;">
        <div class="cbm-modal-panel" @click.stop style="max-width:520px;">
            <div class="cbm-modal-header">
                <div>
                    <div class="cbm-modal-title">Upload Foto Evidence &amp; Close</div>
                    <div class="cbm-modal-subtitle">
                        {{ $evidenceItemLabel }}{{ $evidenceItemStation !== '' ? ' · STA '.$evidenceItemStation : '' }}
                    </div>
                </div>
                <button type="button" class="cbm-modal-close" wire:click="closeEvidenceModal">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <form wire:submit="submitEvidenceClose">
                <div class="cbm-modal-body" style="display:flex;flex-direction:column;gap:.9rem;">
                    @if($evidenceSyncTarget === 'dja_nsrdi')
                        <div style="padding:.65rem .85rem;border-radius:.6rem;background:rgba(59,130,246,.12);border:1px solid rgba(59,130,246,.32);font-size:.78rem;color:var(--cbm-text);">
                            <strong>DJA NSRDI:</strong> Setelah foto diunggah, status otomatis menjadi <strong>Closed</strong> di CBM dan disinkronkan kembali ke Google Sheet <strong>DJA R01 (DJA NSRD)</strong>.
                        </div>
                    @elseif($evidenceSyncTarget === 'unplanned_nsrdi')
                        <div style="padding:.65rem .85rem;border-radius:.6rem;background:rgba(139,92,246,.12);border:1px solid rgba(139,92,246,.32);font-size:.78rem;color:var(--cbm-text);">
                            <strong>Unplanned NSRDI:</strong> Setelah foto diunggah, status otomatis menjadi <strong>Closed</strong>, menutup NSRDI Overdue yang cocok, dan dikirim ke tab <strong>Unplanned NSRDI</strong> (tanpa mengubah DJA R01).
                        </div>
                    @else
                        <div style="padding:.65rem .85rem;border-radius:.6rem;background:rgba(16,185,129,.12);border:1px solid rgba(16,185,129,.32);font-size:.78rem;color:var(--cbm-text);">
                            <strong>WO / DMI Lokal:</strong> Setelah foto diunggah, status otomatis menjadi <strong>Closed</strong> di database CBM dan masuk arsip Daily Report, <strong>tanpa memengaruhi data/sheet DJA</strong>.
                        </div>
                    @endif

                    @if($existingEvidenceUrl)
                        <div style="display:flex;align-items:center;justify-content:space-between;gap:.5rem;padding:.5rem .75rem;border:1px solid var(--cbm-card-border);border-radius:.55rem;">
                            <span style="font-size:.76rem;color:var(--cbm-text-muted);">Evidence sebelumnya tersedia</span>
                            <a href="{{ $existingEvidenceUrl }}" target="_blank" rel="noopener noreferrer" style="font-size:.76rem;font-weight:700;color:#3b82f6;text-decoration:none;">
                                Buka Foto Lama ↗
                            </a>
                        </div>
                    @endif

                    <div>
                        <label style="display:block;font-size:.78rem;font-weight:700;margin-bottom:.35rem;color:var(--cbm-text);">
                            Foto Evidence (JPG / PNG / WEBP, maks. 10 MB) <span style="color:#252943;">*</span>
                        </label>
                        <input type="file" wire:model="evidencePhoto" accept="image/jpeg,image/png,image/webp" class="cbm-input" style="width:100%;">
                        <div wire:loading wire:target="evidencePhoto" style="margin-top:.35rem;font-size:.76rem;color:var(--cbm-text-muted);">
                            Mengunggah pratinjau foto...
                        </div>
                        @error('evidencePhoto')
                            <span style="color:#252943;font-size:.75rem;font-weight:600;display:block;margin-top:.3rem;">{{ $message }}</span>
                        @enderror
                        @if($evidencePhoto && method_exists($evidencePhoto, 'isPreviewable') && $evidencePhoto->isPreviewable())
                            <div style="margin-top:.6rem;">
                                <img src="{{ $evidencePhoto->temporaryUrl() }}" alt="Preview Evidence" style="max-height:170px;border-radius:.55rem;border:1px solid var(--cbm-card-border);object-fit:contain;">
                            </div>
                        @endif
                    </div>

                    <div>
                        <label style="display:block;font-size:.78rem;font-weight:700;margin-bottom:.35rem;color:var(--cbm-text);">
                            Catatan / Action Taken — Opsional
                        </label>
                        <textarea wire:model="evidenceRemarks" rows="3" class="cbm-input" placeholder="Isi catatan perbaikan atau action taken jika perlu..." style="width:100%;"></textarea>
                        @error('evidenceRemarks')
                            <span style="color:#252943;font-size:.75rem;font-weight:600;display:block;margin-top:.3rem;">{{ $message }}</span>
                        @enderror
                    </div>
                </div>

                <div class="cbm-modal-footer">
                    <button type="button" wire:click="closeEvidenceModal" class="mod-btn-outline">Batal</button>
                    <button type="submit" class="mod-btn-primary" wire:loading.attr="disabled" wire:target="evidencePhoto, submitEvidenceClose">
                        <span wire:loading.remove wire:target="submitEvidenceClose">Simpan Evidence &amp; Close</span>
                        <span wire:loading wire:target="submitEvidenceClose">Menyimpan...</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
    @endif

    {{-- Modal 2: Input & Close Unplanned NSRDI + Evidence --}}
    @if($isUnplannedNsrdiModalOpen)
    <div class="cbm-modal-overlay"
        x-data
        x-on:keydown.escape.window="$wire.closeUnplannedNsrdiModal()"
        wire:click.self="closeUnplannedNsrdiModal"
        style="display:flex;">
        <div class="cbm-modal-panel" @click.stop style="max-width:560px;">
            <div class="cbm-modal-header">
                <div>
                    <div class="cbm-modal-title">Input Unplanned NSRDI + Upload Evidence</div>
                    <div class="cbm-modal-subtitle">Otomatis berstatus Closed &amp; dikirim ke tab Unplanned NSRDI (tanpa mengubah DJA R01).</div>
                </div>
                <button type="button" class="cbm-modal-close" wire:click="closeUnplannedNsrdiModal">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <form wire:submit="saveUnplannedNsrdi">
                <div class="cbm-modal-body" style="display:flex;flex-direction:column;gap:.85rem;">
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:.75rem;">
                        <div>
                            <label style="display:block;font-size:.78rem;font-weight:700;margin-bottom:.3rem;color:var(--cbm-text);">Station <span style="color:#252943;">*</span></label>
                            <select wire:model="unplannedStation" class="cbm-select-control" style="width:100%;">
                                @php
                                    $unplannedStaCodes = $stationOptions->pluck('kode')->all();
                                @endphp
                                @if($unplannedStation !== '' && ! in_array($unplannedStation, $unplannedStaCodes, true))
                                    <option value="{{ $unplannedStation }}">{{ $unplannedStation }}</option>
                                @endif
                                @foreach($stationOptions as $staOpt)
                                    <option value="{{ $staOpt->kode }}">{{ $staOpt->kode }}</option>
                                @endforeach
                            </select>
                            @error('unplannedStation') <span style="color:#252943;font-size:.73rem;font-weight:600;">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label style="display:block;font-size:.78rem;font-weight:700;margin-bottom:.3rem;color:var(--cbm-text);">Kategori <span style="color:#252943;">*</span></label>
                            <select wire:model="unplannedCategory" class="cbm-select-control" style="width:100%;">
                                @if(in_array('cbm', $allowedDivisions, true))
                                    <option value="CBM">CBM</option>
                                @endif
                                @if(in_array('painting', $allowedDivisions, true))
                                    <option value="PAINTING">PAINTING</option>
                                @endif
                            </select>
                            @error('unplannedCategory') <span style="color:#252943;font-size:.73rem;font-weight:600;">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:.75rem;">
                        <div>
                            <label style="display:block;font-size:.78rem;font-weight:700;margin-bottom:.3rem;color:var(--cbm-text);">A/C Reg <span style="color:#252943;">*</span></label>
                            <input type="text" wire:model="unplannedAcReg" placeholder="Contoh: PK-LFF" class="cbm-input" style="width:100%;text-transform:uppercase;">
                            @error('unplannedAcReg') <span style="color:#252943;font-size:.73rem;font-weight:600;">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label style="display:block;font-size:.78rem;font-weight:700;margin-bottom:.3rem;color:var(--cbm-text);">No. NSRDI <span style="color:#252943;">*</span></label>
                            <input type="text" wire:model="unplannedDocNo" data-nodoc-input placeholder="Contoh: E0400999" class="cbm-input" style="width:100%;text-transform:uppercase;">
                            @error('unplannedDocNo') <span style="color:#252943;font-size:.73rem;font-weight:600;">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div>
                        <label style="display:block;font-size:.78rem;font-weight:700;margin-bottom:.3rem;color:var(--cbm-text);">Deskripsi Temuan <span style="color:#252943;">*</span></label>
                        <input type="text" wire:model="unplannedDescription" placeholder="Contoh: Tray table latch row 14 broken" class="cbm-input" style="width:100%;">
                        @error('unplannedDescription') <span style="color:#252943;font-size:.73rem;font-weight:600;">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label style="display:block;font-size:.78rem;font-weight:700;margin-bottom:.3rem;color:var(--cbm-text);">Action Taken / Remarks — Opsional</label>
                        <textarea wire:model="unplannedActionTaken" rows="2" placeholder="Tindakan perbaikan yang sudah dilakukan..." class="cbm-input" style="width:100%;"></textarea>
                    </div>

                    <div>
                        <label style="display:block;font-size:.78rem;font-weight:700;margin-bottom:.3rem;color:var(--cbm-text);">Foto Evidence <span style="color:#252943;">*</span></label>
                        <input type="file" wire:model="unplannedPhoto" accept="image/jpeg,image/png,image/webp" class="cbm-input" style="width:100%;">
                        <div wire:loading wire:target="unplannedPhoto" style="margin-top:.35rem;font-size:.76rem;color:var(--cbm-text-muted);">
                            Mengunggah pratinjau foto...
                        </div>
                        @error('unplannedPhoto') <span style="color:#252943;font-size:.73rem;font-weight:600;display:block;margin-top:.25rem;">{{ $message }}</span> @enderror
                        @if($unplannedPhoto && method_exists($unplannedPhoto, 'isPreviewable') && $unplannedPhoto->isPreviewable())
                            <div style="margin-top:.55rem;">
                                <img src="{{ $unplannedPhoto->temporaryUrl() }}" alt="Preview Evidence" style="max-height:150px;border-radius:.55rem;border:1px solid var(--cbm-card-border);object-fit:contain;">
                            </div>
                        @endif
                    </div>
                </div>

                <div class="cbm-modal-footer">
                    <button type="button" wire:click="closeUnplannedNsrdiModal" class="mod-btn-outline">Batal</button>
                    <button type="submit" class="mod-btn-primary" wire:loading.attr="disabled" wire:target="unplannedPhoto, saveUnplannedNsrdi">
                        <span wire:loading.remove wire:target="saveUnplannedNsrdi">Simpan &amp; Close Unplanned NSRDI</span>
                        <span wire:loading wire:target="saveUnplannedNsrdi">Menyimpan...</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
    @endif

    {{-- Modal 3: Status Open + Wajib Reason (WO, DMI, NSRDI) --}}
    @if($isOpenReasonModalOpen)
    <div class="cbm-modal-overlay"
        x-data
        x-on:keydown.escape.window="$wire.closeStatusOpenModal()"
        wire:click.self="closeStatusOpenModal"
        style="display:flex;">
        <div class="cbm-modal-panel" @click.stop style="max-width:500px;">
            <div class="cbm-modal-header">
                <div>
                    <div class="cbm-modal-title">Status Open &amp; Alasan (Wajib)</div>
                    <div class="cbm-modal-subtitle">
                        {{ $openReasonItemLabel }}{{ $openReasonItemStation !== '' ? ' · Plan STA '.$openReasonItemStation : '' }}
                    </div>
                </div>
                <button type="button" class="cbm-modal-close" wire:click="closeStatusOpenModal">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <form wire:submit="submitOpenReason">
                <div class="cbm-modal-body" style="display:flex;flex-direction:column;gap:.85rem;">
                    <div style="padding:.6rem .85rem;border-radius:.6rem;background:rgba(245,158,11,.12);border:1px solid rgba(245,158,11,.35);font-size:.78rem;color:var(--cbm-text);">
                        Status <strong>Open</strong> wajib memilih <strong>Code Reason</strong> dan mengisi keterangan alasan.
                    </div>

                    <div>
                        <label style="display:block;font-size:.78rem;font-weight:700;margin-bottom:.3rem;color:var(--cbm-text);">
                            Code Reason <span style="color:#252943;">*</span>
                        </label>
                        <select wire:model="holdReasonCategory" class="cbm-select-control" style="width:100%;">
                            <option value="">-- Pilih Code Reason --</option>
                            @foreach($openReasonCodes as $codeOpt)
                                <option value="{{ $codeOpt }}">{{ $codeOpt }}</option>
                            @endforeach
                        </select>
                        @error('holdReasonCategory')
                            <span style="color:#252943;font-size:.74rem;font-weight:600;display:block;margin-top:.25rem;">{{ $message }}</span>
                        @enderror
                    </div>

                    <div>
                        <label style="display:block;font-size:.78rem;font-weight:700;margin-bottom:.3rem;color:var(--cbm-text);">
                            Reason / Keterangan Open <span style="color:#252943;">*</span>
                        </label>
                        <textarea wire:model="holdRemarks" rows="3" placeholder="Jelaskan alasan job masih Open (contoh: No spare part / pending ground time)..." class="cbm-input" style="width:100%;"></textarea>
                        @error('holdRemarks')
                            <span style="color:#252943;font-size:.74rem;font-weight:600;display:block;margin-top:.25rem;">{{ $message }}</span>
                        @enderror
                    </div>
                </div>

                <div class="cbm-modal-footer">
                    <button type="button" wire:click="closeStatusOpenModal" class="mod-btn-outline">Batal</button>
                    <button type="submit" class="mod-btn-primary" wire:loading.attr="disabled" wire:target="submitOpenReason">
                        <span wire:loading.remove wire:target="submitOpenReason">Simpan Status Open</span>
                        <span wire:loading wire:target="submitOpenReason">Menyimpan...</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
    @endif

    {{-- Modal 4: Unified Module Create / Edit (LGT, ICT Findings, ACSC, Fumigation, AIEC Cleaning, PPO, CML/DBI) --}}
    @if($isModuleModalOpen)
    <div class="cbm-modal-overlay"
        x-data
        x-on:keydown.escape.window="$wire.closeModuleModal()"
        wire:click.self="closeModuleModal"
        style="display:flex;">
        <div class="cbm-modal-panel" @click.stop style="max-width:580px;">
            <div class="cbm-modal-header">
                <div>
                    <div class="cbm-modal-title">{{ $moduleFormTitle ?: 'Update Modul' }}</div>
                    <div class="cbm-modal-subtitle">
                        Perubahan disimpan langsung ke tabel modul asli dan otomatis tersinkron.
                    </div>
                </div>
                <button type="button" class="cbm-modal-close" wire:click="closeModuleModal">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <form wire:submit="saveModuleRecord">
                <div class="cbm-modal-body" style="display:flex;flex-direction:column;gap:.85rem;">
                    @php
                        $modSyncLabel = match ($moduleFormSource) {
                            'lgt' => 'Modul LGT (lgt_records)',
                            'ict' => 'Modul ICT Findings (ict_findings)',
                            'acsc' => 'Modul AC Surveillance (acsc_defects)',
                            'fumigation' => 'Modul Fumigasi (fumigation_wos)',
                            'cleaning' => 'Modul AIEC Cleaning (aircraft_cleanings)',
                            'ppo' => 'Modul PPO Painting (ppo_schedules)',
                            default => 'Modul '.strtoupper($moduleFormSource).' (cml_logs)',
                        };
                        $modStaCodes = $stationOptions->pluck('kode')->all();
                    @endphp
                    <div style="padding:.55rem .8rem;border-radius:.55rem;background:rgba(59,130,246,.1);border:1px solid rgba(59,130,246,.3);font-size:.76rem;color:var(--cbm-text);">
                        <strong>Sinkron Langsung:</strong> Data akan langsung masuk / memperbarui <strong>{{ $modSyncLabel }}</strong>.
                    </div>

                    @if($moduleFormSource === 'lgt')
                        <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:.65rem;">
                            <div>
                                <label style="display:block;font-size:.76rem;font-weight:700;margin-bottom:.25rem;">Tanggal *</label>
                                <input type="date" wire:model="modDate" class="cbm-input" style="width:100%;">
                                @error('modDate') <span style="color:#252943;font-size:.72rem;">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label style="display:block;font-size:.76rem;font-weight:700;margin-bottom:.25rem;">Station *</label>
                                <select wire:model="modStation" class="cbm-select-control" style="width:100%;">
                                    @if($modStation !== '' && ! in_array($modStation, $modStaCodes, true))
                                        <option value="{{ $modStation }}">{{ $modStation }}</option>
                                    @endif
                                    @foreach($stationOptions as $staOpt)
                                        <option value="{{ $staOpt->kode }}">{{ $staOpt->kode }}</option>
                                    @endforeach
                                </select>
                                @error('modStation') <span style="color:#252943;font-size:.72rem;">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label style="display:block;font-size:.76rem;font-weight:700;margin-bottom:.25rem;">A/C Reg *</label>
                                <input type="text" wire:model="modAcReg" placeholder="PK-LFF" class="cbm-input" style="width:100%;text-transform:uppercase;">
                                @error('modAcReg') <span style="color:#252943;font-size:.72rem;">{{ $message }}</span> @enderror
                            </div>
                        </div>
                        <div style="display:grid;grid-template-columns:1fr 1fr;gap:.65rem;">
                            <div>
                                <label style="display:block;font-size:.76rem;font-weight:700;margin-bottom:.25rem;">STA — HH:MM</label>
                                <input type="text" wire:model="modLgtStaTime" placeholder="22:00" class="cbm-input" style="width:100%;">
                                @error('modLgtStaTime') <span style="color:#252943;font-size:.72rem;">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label style="display:block;font-size:.76rem;font-weight:700;margin-bottom:.25rem;">STD — HH:MM</label>
                                <input type="text" wire:model="modLgtStdTime" placeholder="05:00" class="cbm-input" style="width:100%;">
                                @error('modLgtStdTime') <span style="color:#252943;font-size:.72rem;">{{ $message }}</span> @enderror
                            </div>
                        </div>
                        @if(in_array('cbm', $allowedDivisions, true))
                        <div style="padding:.65rem;border:1px solid var(--cbm-card-border);border-radius:.6rem;background:var(--cbm-bg-subtle);display:flex;flex-direction:column;gap:.5rem;">
                            <div style="font-size:.74rem;font-weight:800;color:#3b82f6;">CBM Task</div>
                            <input type="text" wire:model="modLgtCbmAction" placeholder="Action / task CBM..." class="cbm-input" style="width:100%;">
                            @error('modLgtCbmAction') <span style="color:#252943;font-size:.72rem;">{{ $message }}</span> @enderror
                            <div style="display:grid;grid-template-columns:1fr 1fr;gap:.6rem;">
                                <input type="text" wire:model="modLgtCbmMp" placeholder="MP CBM (opsional)" class="cbm-input" style="width:100%;">
                                <select wire:model="modLgtCbmStatus" class="cbm-select-control" style="width:100%;">
                                    <option value="OPEN">OPEN</option>
                                    <option value="CLOSED">CLOSED</option>
                                    <option value="CANCEL">CANCEL</option>
                                </select>
                            </div>
                        </div>
                        @endif
                        @if(in_array('aiec', $allowedDivisions, true))
                        <div style="padding:.65rem;border:1px solid var(--cbm-card-border);border-radius:.6rem;background:var(--cbm-bg-subtle);display:flex;flex-direction:column;gap:.5rem;">
                            <div style="font-size:.74rem;font-weight:800;color:#3A4EFB;">AIEC Task</div>
                            <input type="text" wire:model="modLgtAiecAction" placeholder="Action / task AIEC..." class="cbm-input" style="width:100%;">
                            @error('modLgtAiecAction') <span style="color:#252943;font-size:.72rem;">{{ $message }}</span> @enderror
                            <div style="display:grid;grid-template-columns:1fr 1fr;gap:.6rem;">
                                <input type="text" wire:model="modLgtAiecMp" placeholder="MP AIEC (opsional)" class="cbm-input" style="width:100%;">
                                <select wire:model="modLgtAiecStatus" class="cbm-select-control" style="width:100%;">
                                    <option value="OPEN">OPEN</option>
                                    <option value="CLOSED">CLOSED</option>
                                    <option value="CANCEL">CANCEL</option>
                                </select>
                            </div>
                        </div>
                        @endif
                        <div>
                            <label style="display:block;font-size:.76rem;font-weight:700;margin-bottom:.25rem;">Reason — Wajib jika CANCEL</label>
                            <textarea wire:model="modLgtReason" rows="2" class="cbm-input" style="width:100%;" placeholder="Keterangan tambahan atau alasan cancel..."></textarea>
                            @error('modLgtReason') <span style="color:#252943;font-size:.72rem;">{{ $message }}</span> @enderror
                        </div>
                    @elseif($moduleFormSource === 'ict')
                        @if($moduleFormId === null)
                            <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:.65rem;">
                                <div>
                                    <label style="display:block;font-size:.76rem;font-weight:700;margin-bottom:.25rem;">Kategori *</label>
                                    <select wire:model="modCategory" class="cbm-select-control" style="width:100%;">
                                        <option value="PI">PI</option>
                                        <option value="QAA">QAA</option>
                                    </select>
                                </div>
                                <div>
                                    <label style="display:block;font-size:.76rem;font-weight:700;margin-bottom:.25rem;">Station *</label>
                                    <select wire:model="modStation" class="cbm-select-control" style="width:100%;">
                                        @if($modStation !== '' && ! in_array($modStation, $modStaCodes, true))
                                            <option value="{{ $modStation }}">{{ $modStation }}</option>
                                        @endif
                                        @foreach($stationOptions as $staOpt)
                                            <option value="{{ $staOpt->kode }}">{{ $staOpt->kode }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label style="display:block;font-size:.76rem;font-weight:700;margin-bottom:.25rem;">Tanggal *</label>
                                    <input type="date" wire:model="modDate" class="cbm-input" style="width:100%;">
                                </div>
                            </div>
                            <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:.65rem;">
                                <div>
                                    <label style="display:block;font-size:.76rem;font-weight:700;margin-bottom:.25rem;">A/C Reg *</label>
                                    <input type="text" wire:model="modAcReg" placeholder="PK-LFF" class="cbm-input" style="width:100%;text-transform:uppercase;">
                                    @error('modAcReg') <span style="color:#252943;font-size:.72rem;">{{ $message }}</span> @enderror
                                </div>
                                <div>
                                    <label style="display:block;font-size:.76rem;font-weight:700;margin-bottom:.25rem;">No Finding</label>
                                    <input type="text" wire:model="modDocNo" data-nodoc-input placeholder="Otomatis jika kosong" class="cbm-input" style="width:100%;">
                                </div>
                                <div>
                                    <label style="display:block;font-size:.76rem;font-weight:700;margin-bottom:.25rem;">Area / Dept</label>
                                    <input type="text" wire:model="modArea" placeholder="CABIN" class="cbm-input" style="width:100%;">
                                </div>
                            </div>
                        @endif
                        <div>
                            <label style="display:block;font-size:.76rem;font-weight:700;margin-bottom:.25rem;">Status *</label>
                            <select wire:model="modStatus" class="cbm-select-control" style="width:100%;">
                                <option value="Open">Open</option>
                                <option value="Closed">Closed</option>
                            </select>
                            @error('modStatus') <span style="color:#252943;font-size:.72rem;">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label style="display:block;font-size:.76rem;font-weight:700;margin-bottom:.25rem;">Deskripsi Temuan {{ $moduleFormId === null ? '*' : '' }}</label>
                            <textarea wire:model="modDescription" rows="2" class="cbm-input" style="width:100%;" placeholder="Deskripsi temuan ICT..."></textarea>
                            @error('modDescription') <span style="color:#252943;font-size:.72rem;">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label style="display:block;font-size:.76rem;font-weight:700;margin-bottom:.25rem;">Remarks / Action Taken</label>
                            <textarea wire:model="modRemarks" rows="2" class="cbm-input" style="width:100%;" placeholder="Catatan tindak lanjut..."></textarea>
                        </div>
                    @elseif($moduleFormSource === 'acsc')
                        <div>
                            <label style="display:block;font-size:.76rem;font-weight:700;margin-bottom:.25rem;">Status *</label>
                            <select wire:model="modStatus" class="cbm-select-control" style="width:100%;">
                                <option value="Open">Open</option>
                                <option value="Closed">Closed</option>
                            </select>
                            @error('modStatus') <span style="color:#252943;font-size:.72rem;">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label style="display:block;font-size:.76rem;font-weight:700;margin-bottom:.25rem;">Deskripsi Defect</label>
                            <textarea wire:model="modDescription" rows="3" class="cbm-input" style="width:100%;"></textarea>
                        </div>
                    @elseif($moduleFormSource === 'fumigation')
                        <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:.65rem;">
                            <div>
                                <label style="display:block;font-size:.76rem;font-weight:700;margin-bottom:.25rem;">No. WO *</label>
                                <input type="text" wire:model="modDocNo" data-nodoc-input placeholder="WO-FUM-001" class="cbm-input" style="width:100%;text-transform:uppercase;">
                                @error('modDocNo') <span style="color:#252943;font-size:.72rem;">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label style="display:block;font-size:.76rem;font-weight:700;margin-bottom:.25rem;">A/C Reg *</label>
                                <input type="text" wire:model="modAcReg" placeholder="PK-LFF" class="cbm-input" style="width:100%;text-transform:uppercase;">
                                @error('modAcReg') <span style="color:#252943;font-size:.72rem;">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label style="display:block;font-size:.76rem;font-weight:700;margin-bottom:.25rem;">Station *</label>
                                <select wire:model="modStation" class="cbm-select-control" style="width:100%;">
                                    @if($modStation !== '' && ! in_array($modStation, $modStaCodes, true))
                                        <option value="{{ $modStation }}">{{ $modStation }}</option>
                                    @endif
                                    @foreach($stationOptions as $staOpt)
                                        <option value="{{ $staOpt->kode }}">{{ $staOpt->kode }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div style="display:grid;grid-template-columns:1fr 1fr;gap:.65rem;">
                            <div>
                                <label style="display:block;font-size:.76rem;font-weight:700;margin-bottom:.25rem;">Tanggal *</label>
                                <input type="date" wire:model="modDate" class="cbm-input" style="width:100%;">
                            </div>
                            <div>
                                <label style="display:block;font-size:.76rem;font-weight:700;margin-bottom:.25rem;">Status *</label>
                                <select wire:model="modStatus" class="cbm-select-control" style="width:100%;">
                                    <option value="Open">Open</option>
                                    <option value="In Progress">In Progress</option>
                                    <option value="Closed">Closed</option>
                                </select>
                            </div>
                        </div>
                        <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:.65rem;">
                            <input type="text" wire:model="modChemical" placeholder="Chemical (mis. Permethrin 10%)" class="cbm-input" style="width:100%;">
                            <input type="text" wire:model="modDosage" placeholder="Dosage" class="cbm-input" style="width:100%;">
                            <input type="text" wire:model="modPerformedBy" placeholder="Performed By" class="cbm-input" style="width:100%;">
                        </div>
                        <div>
                            <label style="display:block;font-size:.76rem;font-weight:700;margin-bottom:.25rem;">Deskripsi</label>
                            <input type="text" wire:model="modDescription" class="cbm-input" style="width:100%;">
                        </div>
                        <div>
                            <label style="display:block;font-size:.76rem;font-weight:700;margin-bottom:.25rem;">Remarks</label>
                            <textarea wire:model="modRemarks" rows="2" class="cbm-input" style="width:100%;"></textarea>
                        </div>
                    @elseif($moduleFormSource === 'cleaning')
                        <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:.65rem;">
                            <div>
                                <label style="display:block;font-size:.76rem;font-weight:700;margin-bottom:.25rem;">A/C Reg *</label>
                                <input type="text" wire:model="modAcReg" placeholder="PK-LFF" class="cbm-input" style="width:100%;text-transform:uppercase;">
                                @error('modAcReg') <span style="color:#252943;font-size:.72rem;">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label style="display:block;font-size:.76rem;font-weight:700;margin-bottom:.25rem;">Station *</label>
                                <select wire:model="modStation" class="cbm-select-control" style="width:100%;">
                                    @if($modStation !== '' && ! in_array($modStation, $modStaCodes, true))
                                        <option value="{{ $modStation }}">{{ $modStation }}</option>
                                    @endif
                                    @foreach($stationOptions as $staOpt)
                                        <option value="{{ $staOpt->kode }}">{{ $staOpt->kode }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label style="display:block;font-size:.76rem;font-weight:700;margin-bottom:.25rem;">Tanggal *</label>
                                <input type="date" wire:model="modDate" class="cbm-input" style="width:100%;">
                            </div>
                        </div>
                        <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:.65rem;">
                            <select wire:model="modCleaningType" class="cbm-select-control" style="width:100%;">
                                <option value="DCI">DCI</option>
                                <option value="DCE">DCE</option>
                                <option value="General">General</option>
                                <option value="Transit">Transit</option>
                                <option value="LGT">LGT</option>
                            </select>
                            <select wire:model="modShift" class="cbm-select-control" style="width:100%;">
                                <option value="Morning">Morning</option>
                                <option value="Afternoon">Afternoon</option>
                                <option value="Night">Night</option>
                            </select>
                            <select wire:model="modStatus" class="cbm-select-control" style="width:100%;">
                                <option value="Open">Open</option>
                                <option value="Closed">Closed</option>
                            </select>
                        </div>
                        <div>
                            <label style="display:block;font-size:.76rem;font-weight:700;margin-bottom:.25rem;">Ref No — Opsional</label>
                            <input type="text" wire:model="modDocNo" data-nodoc-input class="cbm-input" style="width:100%;">
                        </div>
                        <div>
                            <label style="display:block;font-size:.76rem;font-weight:700;margin-bottom:.25rem;">Remarks</label>
                            <textarea wire:model="modRemarks" rows="2" class="cbm-input" style="width:100%;"></textarea>
                        </div>
                    @elseif($moduleFormSource === 'ppo')
                        <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:.65rem;">
                            <div>
                                <label style="display:block;font-size:.76rem;font-weight:700;margin-bottom:.25rem;">A/C Reg *</label>
                                <input type="text" wire:model="modAcReg" placeholder="PK-LFF" class="cbm-input" style="width:100%;text-transform:uppercase;">
                                @error('modAcReg') <span style="color:#252943;font-size:.72rem;">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label style="display:block;font-size:.76rem;font-weight:700;margin-bottom:.25rem;">Station *</label>
                                <select wire:model="modStation" class="cbm-select-control" style="width:100%;">
                                    @if($modStation !== '' && ! in_array($modStation, $modStaCodes, true))
                                        <option value="{{ $modStation }}">{{ $modStation }}</option>
                                    @endif
                                    @foreach($stationOptions as $staOpt)
                                        <option value="{{ $staOpt->kode }}">{{ $staOpt->kode }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label style="display:block;font-size:.76rem;font-weight:700;margin-bottom:.25rem;">Plan Date *</label>
                                <input type="date" wire:model="modDate" class="cbm-input" style="width:100%;">
                            </div>
                        </div>
                        <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:.65rem;">
                            <input type="text" wire:model="modArea" placeholder="Component Area" class="cbm-input" style="width:100%;">
                            <input type="text" wire:model="modSeverity" placeholder="Severity (MINOR/MODERATE/MAJOR)" class="cbm-input" style="width:100%;">
                            <select wire:model="modStatus" class="cbm-select-control" style="width:100%;">
                                <option value="PLANNED">PLANNED</option>
                                <option value="IN_PROGRESS">IN_PROGRESS</option>
                                <option value="COMPLETED">COMPLETED</option>
                                <option value="CANCELLED">CANCELLED</option>
                            </select>
                        </div>
                        <div>
                            <label style="display:block;font-size:.76rem;font-weight:700;margin-bottom:.25rem;">Work Scope</label>
                            <input type="text" wire:model="modDescription" class="cbm-input" style="width:100%;">
                        </div>
                        <div>
                            <label style="display:block;font-size:.76rem;font-weight:700;margin-bottom:.25rem;">Notes</label>
                            <textarea wire:model="modRemarks" rows="2" class="cbm-input" style="width:100%;"></textarea>
                        </div>
                    @else
                        <div>
                            <label style="display:block;font-size:.76rem;font-weight:700;margin-bottom:.25rem;">Status *</label>
                            <select wire:model="modStatus" class="cbm-select-control" style="width:100%;">
                                <option value="Open">Open</option>
                                <option value="Closed">Closed</option>
                            </select>
                        </div>
                        <div>
                            <label style="display:block;font-size:.76rem;font-weight:700;margin-bottom:.25rem;">Deskripsi</label>
                            <textarea wire:model="modDescription" rows="2" class="cbm-input" style="width:100%;"></textarea>
                        </div>
                        <div>
                            <label style="display:block;font-size:.76rem;font-weight:700;margin-bottom:.25rem;">Remarks / Hold Reason</label>
                            <textarea wire:model="modRemarks" rows="2" class="cbm-input" style="width:100%;"></textarea>
                        </div>
                    @endif
                </div>

                <div class="cbm-modal-footer">
                    <button type="button" wire:click="closeModuleModal" class="mod-btn-outline">Batal</button>
                    <button type="submit" class="mod-btn-primary" wire:loading.attr="disabled" wire:target="saveModuleRecord">
                        <span wire:loading.remove wire:target="saveModuleRecord">Simpan &amp; Sinkron ke Modul</span>
                        <span wire:loading wire:target="saveModuleRecord">Menyimpan...</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
    @endif
</div>

<div class="aiec-dr-root">
    <style>
        .aiec-dr-root { max-width: 100%; overflow-x: clip; }
        .aiec-dr-root .mod-header { flex-wrap: wrap; gap: .75rem; }
        .aiec-dr-root .mod-actions { flex-wrap: wrap; max-width: 100%; }
        .aiec-dr-card { padding: 1.15rem 1.25rem; max-width: 100%; box-sizing: border-box; overflow: hidden; }
        .aiec-dr-sta-head {
            display: flex; align-items: flex-start; justify-content: space-between;
            flex-wrap: wrap; gap: .85rem; margin-bottom: 1.1rem; padding-bottom: 1rem;
            border-bottom: 1px solid var(--cbm-divider, rgba(255,255,255,0.08));
        }
        .aiec-dr-datebar { display: flex; align-items: center; gap: .65rem; flex-wrap: wrap; max-width: 100%; }
        .aiec-dr-datebar-field { display: flex; align-items: center; gap: .4rem; min-width: 0; }
        .aiec-dr-datebar input[type="date"] {
            min-width: 0; max-width: 100%; font-size: .8rem; padding: .35rem .6rem;
            border-radius: .35rem; background: var(--cbm-input-bg);
            border: 1px solid var(--cbm-input-border); color: var(--cbm-text);
        }
        .aiec-dr-table-scroll {
            width: 100%; max-width: 100%; overflow-x: auto;
            -webkit-overflow-scrolling: touch; border-radius: .5rem;
        }
        .aiec-dr-remarks {
            margin-top: 1.15rem; padding: .75rem 1rem; border-radius: .5rem;
            background: rgba(255,255,255,0.03); border: 1px solid var(--cbm-input-border);
            font-size: .8rem; display: flex; gap: .6rem; align-items: flex-start;
            flex-wrap: wrap; max-width: 100%; box-sizing: border-box;
        }
        .aiec-dr-remarks-label { font-weight: 800; color: #fbbf24; white-space: nowrap; }
        @media (max-width: 640px) {
            .aiec-dr-card { padding: .85rem .75rem; border-radius: .75rem; }
            .aiec-dr-root .mod-actions { width: 100%; }
            .aiec-dr-root .mod-actions > * {
                flex: 1 1 auto; justify-content: center;
                font-size: .78rem; padding: .45rem .65rem;
            }
            .aiec-dr-datebar { width: 100%; }
            .aiec-dr-datebar-field {
                flex: 1 1 calc(50% - .35rem); min-width: 130px;
                flex-direction: column; align-items: stretch; gap: .25rem;
            }
            .aiec-dr-datebar input[type="date"] { width: 100%; box-sizing: border-box; }
            .aiec-dr-datebar button { width: 100%; justify-content: center; }
            .aiec-dr-remarks-label { white-space: normal; }
        }
    </style>

    {{-- Header --}}
    <div class="mod-header">
        <div class="mod-title-block">
            <span class="mod-title-accent mod-title-accent-blue">Aircraft Interior &amp; Exterior Cleaning</span>
            <h1 class="mod-title">AIEC Report &amp; Capacity Hub</h1>
            <p class="mod-subtitle">Log harian, kapabilitas station, dan pivot 2026.</p>
        </div>
        <div class="mod-actions" style="display:flex;gap:.5rem;align-items:center;">
            @if(Route::has('modules.reporting'))
                <a href="{{ route('modules.reporting', ['division' => 'aiec']) }}" wire:navigate class="mod-btn-primary" style="text-decoration:none;display:inline-flex;align-items:center;gap:.4rem;">
                    + Input / Import Reporting
                </a>
            @endif
            <button type="button" wire:click="openWaModal" class="mod-btn-primary" style="background:#238636;border-color:#2ea043;display:inline-flex;align-items:center;gap:.4rem;box-shadow:0 3px 10px rgba(35,134,54,.25);">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" style="width:1.1rem;height:1.1rem;">
                    <path fill-rule="evenodd" d="M1.5 4.5a3 3 0 013-3h1.372c.86 0 1.61.586 1.819 1.42l1.105 4.423a1.875 1.875 0 01-.694 1.955l-1.293.97c-.135.101-.164.249-.126.352a11.285 11.285 0 006.697 6.697c.103.038.251.009.352-.126l.97-1.293a1.875 1.875 0 011.955-.694l4.423 1.105c.834.209 1.42.959 1.42 1.82V19.5a3 3 0 01-3 3h-2.25C8.552 22.5 1.5 15.448 1.5 6.75V4.5z" clip-rule="evenodd" />
                </svg>
                Kirim Laporan WA
            </button>
            <button type="button" wire:click="exportExcel" wire:loading.attr="disabled" wire:target="exportExcel" class="mod-btn-primary">
                <span wire:loading.remove wire:target="exportExcel" style="display:flex;align-items:center;gap:.4rem;">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" style="width:1.1rem;height:1.1rem;">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
                    </svg>
                    Export Excel (+Pivot)
                </span>
                <span wire:loading wire:target="exportExcel">
                    Mengekspor...
                </span>
            </button>
        </div>
    </div>

    {{-- Main Tab Navigation --}}
    <div class="ch-tabs" style="margin-bottom:1.25rem;">
        <button type="button" wire:click="setMainTab('daily_sta')" class="ch-tab {{ $mainTab === 'daily_sta' ? 'on' : '' }}">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" style="width:1rem;height:1rem;"><path fill-rule="evenodd" d="M6 2a1 1 0 00-1 1v1H4a2 2 0 00-2 2v10a2 2 0 002 2h12a2 2 0 002-2V6a2 2 0 00-2-2h-1V3a1 1 0 10-2 0v1H7V3a1 1 0 00-1-1zm0 5a1 1 0 000 2h8a1 1 0 100-2H6z" clip-rule="evenodd" /></svg>
            Summary AIEC (All Station)
        </button>
        <button type="button" wire:click="setMainTab('logs')" class="ch-tab {{ $mainTab === 'logs' ? 'on' : '' }}">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" style="width:1rem;height:1rem;"><path fill-rule="evenodd" d="M2 4.75A.75.75 0 012.75 4h14.5a.75.75 0 010 1.5H2.75A.75.75 0 012 4.75zM2 10a.75.75 0 01.75-.75h14.5a.75.75 0 010 1.5H2.75A.75.75 0 012 10zm0 5.25a.75.75 0 01.75-.75h14.5a.75.75 0 010 1.5H2.75a.75.75 0 01-.75-.75z" clip-rule="evenodd" /></svg>
            Daily Report
        </button>
        <button type="button" wire:click="setMainTab('capability')" class="ch-tab {{ $mainTab === 'capability' ? 'on' : '' }}">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" style="width:1rem;height:1rem;"><path d="M10 2a.75.75 0 01.75.75v1.5a.75.75 0 01-1.5 0v-1.5A.75.75 0 0110 2zM10 15a.75.75 0 01.75.75v1.5a.75.75 0 01-1.5 0v-1.5A.75.75 0 0110 15zM10 7a3 3 0 100 6 3 3 0 000-6z" /></svg>
            Kapasitas &amp; Kapabilitas Station (DCIE)
        </button>
        <button type="button" wire:click="setMainTab('pivots')" class="ch-tab {{ $mainTab === 'pivots' ? 'on' : '' }}">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" style="width:1rem;height:1rem;"><path d="M15.5 2A1.5 1.5 0 0014 3.5v13a1.5 1.5 0 001.5 1.5h1a1.5 1.5 0 001.5-1.5v-13A1.5 1.5 0 0016.5 2h-1zM9.5 6A1.5 1.5 0 008 7.5v9A1.5 1.5 0 009.5 18h1a1.5 1.5 0 001.5-1.5v-9A1.5 1.5 0 0010.5 6h-1zM3.5 10A1.5 1.5 0 002 11.5v5A1.5 1.5 0 003.5 18h1A1.5 1.5 0 006 16.5v-5A1.5 1.5 0 004.5 10h-1z" /></svg>
            Pivot &amp; Matrix
        </button>
        <button type="button" wire:click="setMainTab('overdue')" class="ch-tab {{ $mainTab === 'overdue' ? 'on' : '' }}">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" style="width:1rem;height:1rem;"><path fill-rule="evenodd" d="M8.485 2.495c.673-1.167 2.357-1.167 3.03 0l6.28 10.875c.673 1.167-.17 2.625-1.516 2.625H3.72c-1.347 0-2.189-1.458-1.515-2.625L8.485 2.495zM10 5a.75.75 0 01.75.75v3.5a.75.75 0 01-1.5 0v-3.5A.75.75 0 0110 5zm0 9a1 1 0 100-2 1 1 0 000 2z" clip-rule="evenodd" /></svg>
            Monitoring Overdue Batik OD (9M-)
        </button>
    </div>

    {{-- TAB 0: DAILY REPORT AIEC ALL STA --}}
    @if($mainTab === 'daily_sta')
        <div class="mod-card mod-card-accent-green aiec-dr-card" style="margin-bottom:1.5rem;">
            {{-- Toolbar: Title & Date Range Filter --}}
            <div class="aiec-dr-sta-head">
                <div style="min-width:0;flex:1 1 240px;">
                    <h2 style="font-size:1.15rem; font-weight:800; color:var(--cbm-text, #ffffff); margin:0; display:flex; align-items:center; gap:.5rem;">
                        <span style="display:inline-block; width:.5rem; height:1.2rem; background:#10b981; border-radius:2px; flex-shrink:0;"></span>
                        <span>DAILY REPORT AIEC ALL STA</span>
                    </h2>
                    <p style="font-size:.78rem; color:var(--cbm-text-muted, #94a3b8); margin:.25rem 0 0 0;">
                        Matriks pemantauan harian seluruh station: MP, RON, Transit, General, DCI, DCE vs Target &amp; Achievement.
                    </p>
                </div>
                <div class="aiec-dr-datebar">
                    <div class="aiec-dr-datebar-field">
                        <label style="font-size:.75rem; font-weight:700; color:var(--cbm-text-muted);">Start Date:</label>
                        <input type="date" wire:model.live="dailyStaStartDate" />
                    </div>
                    <div class="aiec-dr-datebar-field">
                        <label style="font-size:.75rem; font-weight:700; color:var(--cbm-text-muted);">End Date:</label>
                        <input type="date" wire:model.live="dailyStaEndDate" />
                    </div>
                    <button type="button" wire:click="$refresh" class="mod-btn-outline" style="padding:.38rem .8rem; font-size:.8rem;">
                        Refresh
                    </button>
                </div>
            </div>

            {{-- Table Daily Report AIEC All STA --}}
            <div class="mod-table-wrap aiec-dr-table-scroll">
                <table class="mod-table" style="font-size:.82rem; text-align:center;">
                    <thead>
                        <tr style="background:var(--cbm-card-bg, #222127); color:var(--cbm-text-muted); font-size:.72rem; letter-spacing:.04em; text-transform:uppercase;">
                            <th style="text-align:left; padding:.55rem .75rem; width:5.5rem;">STA</th>
                            <th style="width:4.5rem;">MP</th>
                            <th style="width:4.5rem;">RON</th>
                            <th style="width:5.5rem;">TRANSIT</th>
                            <th style="width:5.5rem;">GENERAL</th>
                            <th style="width:7.5rem;">GENERAL EXTERIOR</th>
                            <th style="width:5rem;">DCI</th>
                            <th style="width:5rem;">DCE</th>
                            <th style="width:5.5rem; font-weight:800; color:var(--cbm-accent, #38bdf8);">TOTAL</th>
                            <th style="width:5.5rem;">TARGET</th>
                            <th style="width:7rem;">ACHIEVEMENT</th>
                            <th style="width:7.5rem;">STATUS</th>
                            <th style="width:8rem; text-align:left;">REMARKS</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($dailyReportAllSta['rows'] as $sta => $r)
                            @php
                                $ach = $r['achievement'];
                                $isAchieved = $r['status'] === 'ACHIEVED';
                                $hasTarget = $r['target'] > 0;
                            @endphp
                            <tr wire:key="daily-sta-{{ $sta }}" style="border-bottom:1px solid var(--cbm-divider, rgba(255,255,255,0.06));">
                                <td style="text-align:left; font-weight:800; padding:.5rem .75rem; color:var(--cbm-text);">{{ $sta }}</td>
                                <td style="color:var(--cbm-text-muted);">{{ $r['mp'] }}</td>
                                <td style="color:var(--cbm-text-muted);">{{ $r['ron'] }}</td>
                                <td>
                                    @if($r['transit'] > 0)
                                        <span class="np-cell np-green" style="background:#065f46 !important; color:#ecfdf5 !important;">{{ $r['transit'] }}</span>
                                    @else
                                        <span style="color:var(--cbm-text-muted); opacity:.4;">-</span>
                                    @endif
                                </td>
                                <td>
                                    @if($r['general'] > 0)
                                        <span class="np-cell np-green" style="background:#047857 !important; color:#ffffff !important;">{{ $r['general'] }}</span>
                                    @else
                                        <span style="color:var(--cbm-text-muted); opacity:.4;">-</span>
                                    @endif
                                </td>
                                <td>
                                    @if($r['general_exterior'] > 0)
                                        <span class="np-cell np-green" style="background:#059669 !important; color:#ffffff !important;">{{ $r['general_exterior'] }}</span>
                                    @else
                                        <span style="color:var(--cbm-text-muted); opacity:.4;">-</span>
                                    @endif
                                </td>
                                <td>
                                    @if($r['dci'] > 0)
                                        <span class="np-cell np-green" style="background:#10b981 !important; color:#ffffff !important;">{{ $r['dci'] }}</span>
                                    @else
                                        <span style="color:var(--cbm-text-muted); opacity:.4;">-</span>
                                    @endif
                                </td>
                                <td>
                                    @if($r['dce'] > 0)
                                        <span class="np-cell np-green" style="background:#10b981 !important; color:#ffffff !important;">{{ $r['dce'] }}</span>
                                    @else
                                        <span style="color:var(--cbm-text-muted); opacity:.4;">-</span>
                                    @endif
                                </td>
                                <td style="font-weight:800; color:var(--cbm-accent, #38bdf8); font-size:.9rem;">
                                    {{ $r['total'] }}
                                </td>
                                <td style="font-weight:700; color:var(--cbm-text-muted);">
                                    {{ $r['target'] > 0 ? $r['target'] : '-' }}
                                </td>
                                <td>
                                    @if($ach !== null)
                                        <span style="font-weight:800; font-size:.8rem; color:{{ $isAchieved ? '#34d399' : '#f87171' }};">
                                            {{ $ach }}%
                                        </span>
                                    @else
                                        <span style="color:var(--cbm-text-muted); opacity:.4;">-</span>
                                    @endif
                                </td>
                                <td>
                                    @if($hasTarget)
                                        <span class="cbm-badge" style="{{ $isAchieved ? 'background:rgba(16,185,129,0.15);color:#34d399;border:1px solid rgba(16,185,129,0.3);' : 'background:rgba(239,68,68,0.15);color:#f87171;border:1px solid rgba(239,68,68,0.3);' }} font-weight:800; font-size:.7rem; padding:.2rem .45rem; border-radius:.25rem;">
                                            {{ $r['status'] }}
                                        </span>
                                    @else
                                        <span style="color:var(--cbm-text-muted); opacity:.4;">-</span>
                                    @endif
                                </td>
                                <td style="text-align:left; font-size:.75rem;">
                                    @if($r['remarks'] === 'COMPLETED')
                                        <span style="color:#34d399; font-weight:700;">&#10003; COMPLETED</span>
                                    @else
                                        <span style="color:var(--cbm-text-muted); opacity:.6;">NO REPORT</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="13" style="text-align:center; padding:2rem; color:var(--cbm-text-muted);">
                                    Belum ada data aktivitas AIEC pada rentang tanggal yang dipilih.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if(!empty($dailyReportAllSta['rows']))
                        @php $gt = $dailyReportAllSta['grand_total']; @endphp
                        <tfoot>
                            <tr style="font-weight:800; background:rgba(56,189,248,0.08); border-top:2px solid var(--cbm-divider); font-size:.85rem;">
                                <td style="text-align:left; padding:.6rem .75rem; color:var(--cbm-text);">GRAND TOTAL</td>
                                <td>{{ $gt['mp'] }}</td>
                                <td>{{ $gt['ron'] }}</td>
                                <td>{{ $gt['transit'] }}</td>
                                <td>{{ $gt['general'] }}</td>
                                <td>{{ $gt['general_exterior'] }}</td>
                                <td>{{ $gt['dci'] }}</td>
                                <td>{{ $gt['dce'] }}</td>
                                <td style="color:var(--cbm-accent, #38bdf8); font-size:.95rem;">{{ $gt['total'] }}</td>
                                <td>{{ $gt['target'] }}</td>
                                <td style="color:{{ ($gt['achievement'] ?? 0) >= 100 ? '#34d399' : '#f87171' }};">
                                    {{ $gt['achievement'] !== null ? $gt['achievement'].'%' : '-' }}
                                </td>
                                <td>
                                    <span class="cbm-badge" style="{{ ($gt['achievement'] ?? 0) >= 100 ? 'background:rgba(16,185,129,0.15);color:#34d399;border:1px solid rgba(16,185,129,0.3);' : 'background:rgba(239,68,68,0.15);color:#f87171;border:1px solid rgba(239,68,68,0.3);' }} font-weight:800; font-size:.7rem; padding:.2rem .45rem; border-radius:.25rem;">
                                        {{ $gt['status'] }}
                                    </span>
                                </td>
                                <td style="text-align:left; font-size:.75rem; color:#34d399;">
                                    {{ $gt['remarks'] }}
                                </td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>

            {{-- Notes Section --}}
            <div class="aiec-dr-remarks">
                <span class="aiec-dr-remarks-label">CATATAN / REMARKS :</span>
                <span style="color:var(--cbm-text-muted);flex:1 1 220px;min-width:0;">
                    Data dihimpun otomatis dari database aktivitas AIEC per station. Perhitungan target &amp; achievement: <code>DCI + DCE dibagi TARGET</code>. General Cleaning mencakup GCI &amp; GCE.
                </span>
            </div>
        </div>
    @endif

    {{-- TAB 1: DAILY REPORT --}}
    @if($mainTab === 'logs')
        <div class="mod-card mod-card-accent-blue aiec-dr-card">
            {{-- Cleaning Type Filter Pills --}}
            <div style="display:flex; gap:.4rem; overflow-x:auto; padding-bottom:.5rem; margin-bottom:.9rem;">
                <button type="button" wire:click="setCleaningType('')" class="ch-tab {{ $cleaningType === '' ? 'on' : '' }}">All Types</button>
                <button type="button" wire:click="setCleaningType('Transit')" class="ch-tab {{ $cleaningType === 'Transit' ? 'on' : '' }}">Transit</button>
                <button type="button" wire:click="setCleaningType('General')" class="ch-tab {{ $cleaningType === 'General' ? 'on' : '' }}">General</button>
                <button type="button" wire:click="setCleaningType('DCI')" class="ch-tab {{ $cleaningType === 'DCI' ? 'on' : '' }}">Deep Interior (DCI)</button>
                <button type="button" wire:click="setCleaningType('DCE')" class="ch-tab {{ $cleaningType === 'DCE' ? 'on' : '' }}">Deep Exterior (DCE)</button>
                <button type="button" wire:click="setCleaningType('GCI')" class="ch-tab {{ $cleaningType === 'GCI' ? 'on' : '' }}">GCI</button>
                <button type="button" wire:click="setCleaningType('GCE')" class="ch-tab {{ $cleaningType === 'GCE' ? 'on' : '' }}">GCE</button>
            </div>

            {{-- Multi-Criteria Filters Toolbar --}}
            <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap:.6rem; margin-bottom:1rem; padding:.75rem; background:var(--cbm-input-bg); border-radius:.5rem; border:1px solid var(--cbm-input-border);">
                <div>
                    <label style="font-size:.7rem; color:var(--cbm-text-muted); display:block; margin-bottom:.2rem;">Pencarian Teks</label>
                    <input type="text" wire:model.live.debounce.300ms="search" placeholder="Reg, Doc, Station..." style="width:100%; font-size:.8rem; padding:.35rem .6rem; border-radius:.35rem; background:var(--cbm-card-bg); border:1px solid var(--cbm-input-border); color:var(--cbm-text);" />
                </div>
                <div>
                    <label style="font-size:.7rem; color:var(--cbm-text-muted); display:block; margin-bottom:.2rem;">Periode Bulan</label>
                    <select wire:model.live="monthFilter" style="width:100%; font-size:.8rem; padding:.35rem .6rem; border-radius:.35rem; background:var(--cbm-card-bg); border:1px solid var(--cbm-input-border); color:var(--cbm-text);">
                        <option value="">All Months</option>
                        @for($mOffset = 0; $mOffset < 18; $mOffset++)
                            @php $mDt = now()->startOfMonth()->subMonths($mOffset); @endphp
                            <option value="{{ $mDt->format('Y-m') }}">{{ $mDt->translatedFormat('F Y') }}{{ $mOffset === 0 ? ' (Berjalan)' : '' }}</option>
                        @endfor
                    </select>
                </div>
                <div>
                    <label style="font-size:.7rem; color:var(--cbm-text-muted); display:block; margin-bottom:.2rem;">Station / Bandara</label>
                    <select wire:model.live="stationFilter" style="width:100%; font-size:.8rem; padding:.35rem .6rem; border-radius:.35rem; background:var(--cbm-card-bg); border:1px solid var(--cbm-input-border); color:var(--cbm-text);">
                        <option value="">All Stations</option>
                        @foreach($availableStations as $sta)
                            <option value="{{ $sta }}">{{ $sta }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label style="font-size:.7rem; color:var(--cbm-text-muted); display:block; margin-bottom:.2rem;">Shift Kerja</label>
                    <select wire:model.live="shiftFilter" style="width:100%; font-size:.8rem; padding:.35rem .6rem; border-radius:.35rem; background:var(--cbm-card-bg); border:1px solid var(--cbm-input-border); color:var(--cbm-text);">
                        <option value="">All Shifts</option>
                        @foreach(app(\App\Services\Master\MasterSettings::class)->shiftLabels() as $shiftOpt)
                            <option value="{{ $shiftOpt }}">{{ $shiftOpt }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label style="font-size:.7rem; color:var(--cbm-text-muted); display:block; margin-bottom:.2rem;">Operator Maskapai</label>
                    <select wire:model.live="operatorFilter" style="width:100%; font-size:.8rem; padding:.35rem .6rem; border-radius:.35rem; background:var(--cbm-card-bg); border:1px solid var(--cbm-input-border); color:var(--cbm-text);">
                        <option value="">All Operators</option>
                        @foreach($availableOperators as $op)
                            <option value="{{ $op }}">{{ $op }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label style="font-size:.7rem; color:var(--cbm-text-muted); display:block; margin-bottom:.2rem;">Status Task</label>
                    <select wire:model.live="statusFilter" style="width:100%; font-size:.8rem; padding:.35rem .6rem; border-radius:.35rem; background:var(--cbm-card-bg); border:1px solid var(--cbm-input-border); color:var(--cbm-text);">
                        <option value="">All Status</option>
                        <option value="Closed">Closed (Selesai)</option>
                        <option value="Open">Open (Aktif)</option>
                    </select>
                </div>
                <div style="display:flex; align-items:flex-end;">
                    <button type="button" wire:click="resetFilters" style="width:100%; font-size:.8rem; padding:.35rem .6rem; border-radius:.35rem; background:transparent; border:1px solid var(--cbm-card-border); color:var(--cbm-text-muted); cursor:pointer;">
                        Reset Filter
                    </button>
                </div>
            </div>

            {{-- Table --}}
            <div class="mod-table-wrap aiec-dr-table-scroll">
                <table class="mod-table" style="font-size:.78rem;">
                    <thead>
                        <tr>
                            <th style="white-space:nowrap;">DATE</th>
                            <th style="white-space:nowrap;">OPERATOR</th>
                            <th style="white-space:nowrap;">A/C TYPE</th>
                            <th style="white-space:nowrap;">A/C REG</th>
                            <th style="white-space:nowrap;">A/C STATUS</th>
                            <th style="white-space:nowrap;">STA</th>
                            <th style="white-space:nowrap;">SHIFT</th>
                            <th style="white-space:nowrap;">TASK TYPE</th>
                            <th style="white-space:nowrap;">DOC TYPE</th>
                            <th style="white-space:nowrap;">STATUS</th>
                            <th style="white-space:nowrap;">NO. DOC</th>
                            <th style="white-space:nowrap;">CLEANING TYPE</th>
                            <th style="white-space:nowrap;">START PERFORM</th>
                            <th style="white-space:nowrap;">FINISH PERFORM</th>
                            @for($mpCol = 1; $mpCol <= 15; $mpCol++)
                                <th style="white-space:nowrap;">MP {{ $mpCol }}</th>
                            @endfor
                            <th style="white-space:nowrap;">TOTAL MP</th>
                            <th style="white-space:nowrap;">INDIVIDUAL MHRS</th>
                            <th style="white-space:nowrap;">ACTUAL MHRS</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($logs as $log)
                            @php
                                $typeBadgeStyle = match($log->type) {
                                    'DCI' => 'background:rgba(168,85,247,.15); color:#a855f7;',
                                    'DCE' => 'background:rgba(236,72,153,.15); color:#ec4899;',
                                    'Transit' => 'background:rgba(59,130,246,.15); color:#3b82f6;',
                                    'General' => 'background:rgba(16,185,129,.15); color:#10b981;',
                                    'GCI' => 'background:rgba(20,184,166,.16); color:#14b8a6;',
                                    'GCE' => 'background:rgba(245,158,11,.16); color:#f59e0b;',
                                    default => 'background:rgba(255,255,255,.08); color:inherit;'
                                };
                                $shiftStyle = match(ucfirst(strtolower($log->shift ?? ''))) {
                                    'Pagi' => 'color:#10b981;',
                                    'Siang' => 'color:#f59e0b;',
                                    'Malam' => 'color:#6366f1;',
                                    default => 'color:inherit;'
                                };
                                $normalizedDocType = \App\Support\DocTypeNormalizer::normalize($log->doc_type);
                                $isWoDoc = $normalizedDocType === 'WO';
                                $fallbackMps = array_values(array_filter(array_map('trim', explode(',', (string) ($log->mp_ids ?? '')))));
                            @endphp
                            <tr wire:key="aiec-log-{{ $log->id }}">
                                <td style="white-space:nowrap; font-weight:600;">
                                    {{ \Carbon\Carbon::parse($log->date)->format('d M Y') }}
                                </td>
                                <td style="white-space:nowrap;">{{ $log->operator ?: '-' }}</td>
                                <td style="white-space:nowrap;">{{ $log->aircraft_type ?: '-' }}</td>
                                <td style="white-space:nowrap;">
                                    <div class="mod-aircraft-name" style="font-weight:700;">{{ $log->aircraft_registration }}</div>
                                </td>
                                <td style="white-space:nowrap; color:var(--cbm-text-muted);">{{ $log->ac_status ?: '-' }}</td>
                                <td style="white-space:nowrap;">
                                    <span style="font-weight:700; padding:.15rem .4rem; background:rgba(59,130,246,.12); color:#3b82f6; border-radius:.25rem; font-size:.75rem;">
                                        {{ $log->station ?: '-' }}
                                    </span>
                                </td>
                                <td style="white-space:nowrap;">
                                    <span style="font-size:.75rem; font-weight:600; {{ $shiftStyle }}">{{ $log->shift ?: '-' }}</span>
                                </td>
                                <td style="white-space:nowrap;">{{ $log->task_type ?: '-' }}</td>
                                <td style="white-space:nowrap;">
                                    @if($isWoDoc)
                                        <span style="display:inline-block;padding:.15rem .45rem;border-radius:.25rem;font-size:.72rem;font-weight:700;background:rgba(56,189,248,.16);color:#38bdf8;border:1px solid rgba(56,189,248,.3);">WO</span>
                                    @else
                                        {{ $normalizedDocType ?: '-' }}
                                    @endif
                                </td>
                                <td style="white-space:nowrap;">
                                    @if(strtolower((string) $log->status) === 'closed')
                                        <span class="mod-badge-closed"><span class="mod-badge-dot"></span>Closed</span>
                                    @else
                                        <span class="mod-badge-open"><span class="mod-badge-dot"></span>Open</span>
                                    @endif
                                </td>
                                <td style="white-space:nowrap; font-family:monospace;{{ $isWoDoc && $log->ref_no ? ' font-weight:700; color:#fbbf24;' : '' }}">{{ $log->ref_no ?: '-' }}</td>
                                <td style="white-space:nowrap;">
                                    <span style="display:inline-block; font-size:.75rem; font-weight:700; padding:.15rem .45rem; border-radius:.25rem; {{ $typeBadgeStyle }}">
                                        {{ $log->type }}
                                    </span>
                                </td>
                                <td style="white-space:nowrap;">
                                    {{ $log->start_at ? \Carbon\Carbon::parse($log->start_at)->format('H:i') : '-' }}
                                </td>
                                <td style="white-space:nowrap;">
                                    {{ $log->end_at ? \Carbon\Carbon::parse($log->end_at)->format('H:i') : '-' }}
                                </td>
                                @for($mpCol = 1; $mpCol <= 15; $mpCol++)
                                    @php
                                        $mpField = 'mp_'.$mpCol;
                                        $mpValue = $log->{$mpField} ?: ($fallbackMps[$mpCol - 1] ?? null);
                                    @endphp
                                    <td style="white-space:nowrap; font-family:monospace;">{{ $mpValue ?: '-' }}</td>
                                @endfor
                                <td style="white-space:nowrap; font-weight:700;">{{ $log->man_power ?? 0 }}</td>
                                <td style="white-space:nowrap;">{{ $log->individual_mhrs !== null ? number_format((float) $log->individual_mhrs, 2) : '-' }}</td>
                                <td style="white-space:nowrap; font-weight:700;">{{ $log->man_hour !== null ? number_format((float) $log->man_hour, 2) : '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="32">
                                    <div class="mod-empty">
                                        <div class="mod-empty-title">Tidak ada data cleaning ditemukan</div>
                                        <div class="mod-empty-sub">Silakan gunakan tombol Input atau Import Reporting untuk memasukkan atau mengimpor data AIEC melalui menu Reporting.</div>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($logs->hasPages())
                <div class="mod-pagination">{{ $logs->links('pagination::tailwind') }}</div>
            @endif
        </div>
    @endif

    {{-- TAB 2: KAPASITAS & KAPABILITAS STATION (DCIE) --}}
    @if($mainTab === 'capability')
        <div style="display:flex; flex-direction:column; gap:1.25rem;">
            {{-- KPI Summary Cards --}}
            <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap:1rem;">
                <div class="cbm-kpi-card cbm-kpi-blue">
                    <div class="cbm-kpi-header">
                        <span class="cbm-kpi-label">Total Kapasitas Harian</span>
                        <div class="cbm-kpi-icon-badge">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" style="width:1.15rem;height:1.15rem;"><path d="M10 2a.75.75 0 01.75.75v1.5a.75.75 0 01-1.5 0v-1.5A.75.75 0 0110 2zM10 15a.75.75 0 01.75.75v1.5a.75.75 0 01-1.5 0v-1.5A.75.75 0 0110 15zM10 7a3 3 0 100 6 3 3 0 000-6z" /></svg>
                        </div>
                    </div>
                    <div class="cbm-kpi-value">12 DCI + 9 DCE</div>
                    <div class="cbm-kpi-sub">Akumulasi kapasitas per hari seluruh station aktif</div>
                </div>
                <div class="cbm-kpi-card cbm-kpi-green">
                    <div class="cbm-kpi-header">
                        <span class="cbm-kpi-label">Station Kapabilitas Aktif</span>
                        <div class="cbm-kpi-icon-badge">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" style="width:1.15rem;height:1.15rem;"><path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 01.143 1.052l-8 10.5a.75.75 0 01-1.127.075l-4.5-4.5a.75.75 0 011.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 011.05-.143z" clip-rule="evenodd" /></svg>
                        </div>
                    </div>
                    <div class="cbm-kpi-value">10 Station</div>
                    <div class="cbm-kpi-sub">CGK, SUB, KNO, UPG, BPN, CBN, KOE, AMQ, MDC, DMK</div>
                </div>
                <div class="cbm-kpi-card cbm-kpi-orange">
                    <div class="cbm-kpi-header">
                        <span class="cbm-kpi-label">Station Beban Maksimal (Penuh)</span>
                        <div class="cbm-kpi-icon-badge">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" style="width:1.15rem;height:1.15rem;"><path fill-rule="evenodd" d="M8.485 2.495c.673-1.167 2.357-1.167 3.03 0l6.28 10.875c.673 1.167-.17 2.625-1.516 2.625H3.72c-1.347 0-2.189-1.458-1.515-2.625L8.485 2.495zM10 5a.75.75 0 01.75.75v3.5a.75.75 0 01-1.5 0v-3.5A.75.75 0 0110 5zm0 9a1 1 0 100-2 1 1 0 000 2z" clip-rule="evenodd" /></svg>
                        </div>
                    </div>
                    <div class="cbm-kpi-value">UPG, CBN, CGK</div>
                    <div class="cbm-kpi-sub">Berjalan tepat di limit 100% kapasitas setiap hari</div>
                </div>
                <div class="cbm-kpi-card cbm-kpi-red">
                    <div class="cbm-kpi-header">
                        <span class="cbm-kpi-label">Station Non-Kapabilitas</span>
                        <div class="cbm-kpi-icon-badge">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" style="width:1.15rem;height:1.15rem;"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.28 7.22a.75.75 0 00-1.06 1.06L8.94 10l-1.72 1.72a.75.75 0 101.06 1.06L10 11.06l1.72 1.72a.75.75 0 101.06-1.06L11.06 10l1.72-1.72a.75.75 0 00-1.06-1.06L10 8.94 8.28 7.22z" clip-rule="evenodd" /></svg>
                        </div>
                    </div>
                    <div class="cbm-kpi-value">78 Open Job</div>
                    <div class="cbm-kpi-sub">Memerlukan rotasi RON segera ke hub utama</div>
                </div>
            </div>

            {{-- Non-Capability Warning Banner --}}
            @if($nonCapAlerts->isNotEmpty())
                <div class="mod-card mod-card-pad" style="background:rgba(239,68,68,.08); border:1px solid rgba(239,68,68,.25);">
                    <div style="display:flex; align-items:center; gap:.6rem; margin-bottom:.5rem;">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" style="width:1.35rem;height:1.35rem;color:#ef4444;"><path fill-rule="evenodd" d="M9.401 3.003c1.155-2 4.043-2 5.197 0l7.355 12.748c1.154 2-.29 4.5-2.599 4.5H4.645c-2.309 0-3.752-2.5-2.598-4.5L9.4 3.003zM12 8.25a.75.75 0 01.75.75v3.75a.75.75 0 01-1.5 0V9a.75.75 0 01.75-.75zm0 8.25a.75.75 0 100-1.5.75.75 0 000 1.5z" clip-rule="evenodd" /></svg>
                        <h3 style="font-size:1rem; font-weight:700; color:#ef4444; margin:0;">Operational Alert: DCIE Scheduled at Non-Capable Station</h3>
                    </div>
                    <p style="font-size:.8rem; color:var(--cbm-text); margin-bottom:.75rem;">
                        Tercatat task open DCIE dijadwalkan RON di bandara non-kapabilitas (misal BDJ, BTH, SRG, WGP, PLM, YIA, dll.). Task ini tidak dapat diselesaikan di lokasi dan harus dipindahkan/dirotasi ke CGK, SUB, UPG, atau KNO.
                    </p>
                    <div style="display:flex; gap:.4rem; flex-wrap:wrap;">
                        @foreach($nonCapAlerts->take(12) as $alert)
                            <span style="font-size:.75rem; padding:.2rem .5rem; background:rgba(239,68,68,.15); color:#ef4444; border-radius:.25rem; font-weight:600;">
                                {{ $alert->station }}: {{ $alert->aircraft_registration }} ({{ $alert->type }})
                            </span>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- 12 Station Capability Matrix Table --}}
            <div class="mod-card">
                <div class="mod-card-header" style="flex-wrap:wrap; gap:.5rem;">
                    <div>
                        <h3 class="mod-card-title">Station Capability Matrix (DCI / DCE)</h3>
                        <p class="mod-card-subtitle">Berdasarkan acuan terverifikasi Sheet24 &amp; realisasi lapangan AIEC</p>
                    </div>
                    <span style="font-size:.75rem; padding:.25rem .6rem; border-radius:999px; background:rgba(59,130,246,.12); color:#3b82f6; font-weight:700;">
                        Acuan Resmi: Sheet24 (Single Source of Truth)
                    </span>
                </div>

                <div class="mod-table-wrap">
                    <table class="mod-table mod-table-pivot">
                        <thead>
                            <tr>
                                <th>STA</th>
                                <th>Airport / Area</th>
                                <th>Limit DCI</th>
                                <th>Realisasi DCI</th>
                                <th>Limit DCE</th>
                                <th>Realisasi DCE</th>
                                <th>General &amp; Transit</th>
                                <th>MP Rencana</th>
                                <th>FLEET TYPE</th>
                                <th>Status Beban</th>
                                <th>OPERATIONAL NOTES</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($capabilityMetrics as $m)
                                <tr>
                                    <td>
                                        <span style="font-weight:800; font-size:.85rem; color:var(--cbm-text);">{{ $m['code'] }}</span>
                                    </td>
                                    <td style="font-size:.8rem; font-weight:600;">{{ $m['name'] }}</td>
                                    <td style="text-align:center; font-weight:700;">{{ $m['dci_cap'] ?: '-' }}</td>
                                    <td style="text-align:center;">
                                        <span style="font-weight:700; color:#3b82f6;">{{ $m['dci_done'] }}</span>
                                        <div style="font-size:.7rem; color:var(--cbm-text-muted);">({{ $m['avg_dci'] }}/hari)</div>
                                    </td>
                                    <td style="text-align:center; font-weight:700;">{{ $m['dce_cap'] ?: '-' }}</td>
                                    <td style="text-align:center;">
                                        <span style="font-weight:700; color:#ec4899;">{{ $m['dce_done'] }}</span>
                                        <div style="font-size:.7rem; color:var(--cbm-text-muted);">({{ $m['avg_dce'] }}/hari)</div>
                                    </td>
                                    <td style="font-size:.75rem; white-space:nowrap;">
                                        <span>Gen: {{ $m['general_done'] }}</span> | <span>Tra: {{ $m['transit_done'] }}</span>
                                    </td>
                                    <td style="text-align:center; font-size:.8rem;">
                                        {{ $m['mp_plan'] > 0 ? $m['mp_plan'].' MP' : '-' }}
                                    </td>
                                    <td style="font-size:.75rem; color:var(--cbm-text-muted);">{{ $m['ac_types'] }}</td>
                                    <td>
                                        @php
                                            $stClass = match($m['status_class']) {
                                                'red' => 'background:rgba(239,68,68,.15); color:#ef4444;',
                                                'amber' => 'background:rgba(245,158,11,.15); color:#f59e0b;',
                                                'green' => 'background:rgba(16,185,129,.15); color:#10b981;',
                                                default => 'background:rgba(255,255,255,.08); color:var(--cbm-text-muted);'
                                            };
                                        @endphp
                                        <span style="display:inline-block; font-size:.75rem; font-weight:700; padding:.15rem .45rem; border-radius:.25rem; {{ $stClass }}">
                                            {{ $m['status_label'] }}
                                        </span>
                                    </td>
                                    <td style="font-size:.75rem; color:var(--cbm-text-muted); max-width:260px;">
                                        {{ $m['notes'] }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

    {{-- TAB 3: PIVOT & REKAPITULASI MATRIKS --}}
    @if($mainTab === 'pivots')
        <div style="display:flex; flex-direction:column; gap:1.25rem;">
            {{-- PIVOT 1: Station vs Jenis Cleaning --}}
            <div class="mod-card">
                <div class="mod-card-header">
                    <div>
                        <h3 class="mod-card-title">Pivot 1: Station vs Cleaning Type</h3>
                        <p class="mod-card-subtitle">Distribusi aktivitas per bandara dan jenis task (Transit, General, DCI, DCE, GCI, GCE)</p>
                    </div>
                </div>

                <div class="mod-table-wrap">
                    <table class="mod-table mod-table-pivot" style="text-align:right;">
                        <thead>
                            <tr>
                                <th style="text-align:left;">Station / Bandara</th>
                                @foreach($stationTypePivot['types'] as $t)
                                    <th style="text-align:right;">{{ $t }}</th>
                                @endforeach
                                <th style="text-align:right; font-weight:800; color:var(--cbm-accent);">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($stationTypePivot['matrix'] as $sta => $counts)
                                <tr>
                                    <td style="text-align:left; font-weight:700;">{{ $sta }}</td>
                                    @foreach($stationTypePivot['types'] as $t)
                                        <td style="color: {{ $counts[$t] > 0 ? 'var(--cbm-text)' : 'var(--cbm-text-muted)' }};">
                                            {{ $counts[$t] ?: '-' }}
                                        </td>
                                    @endforeach
                                    <td style="font-weight:800; color:var(--cbm-accent);">
                                        {{ number_format($counts['_total']) }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" style="text-align:center; padding:2.5rem 1rem; color:var(--cbm-text-muted);">Belum ada data aktivitas untuk pivot.</td>
                                </tr>
                            @endforelse
                        </tbody>
                        <tfoot>
                            <tr style="font-weight:800; border-top:2px solid var(--cbm-card-border); background:var(--cbm-bg-subtle);">
                                <td style="text-align:left;">Total Sistem</td>
                                @foreach($stationTypePivot['types'] as $t)
                                    <td>{{ number_format($stationTypePivot['totals'][$t]) }}</td>
                                @endforeach
                                <td style="color:#10b981; font-size:.95rem;">
                                    {{ number_format($stationTypePivot['grand_total']) }}
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            {{-- PIVOT 2: Station vs Shift --}}
            <div class="mod-card">
                <div class="mod-card-header">
                    <div>
                        <h3 class="mod-card-title">Pivot 2: Station vs Shift</h3>
                        <p class="mod-card-subtitle">Rekapitulasi shift Pagi, Siang (termasuk 179 data pulih), dan Malam</p>
                    </div>
                </div>

                <div class="mod-table-wrap">
                    <table class="mod-table mod-table-pivot" style="text-align:right;">
                        <thead>
                            <tr>
                                <th style="text-align:left;">Station / Bandara</th>
                                @foreach($stationShiftPivot['shifts'] as $s)
                                    <th style="text-align:right;">{{ $s }}</th>
                                @endforeach
                                <th style="text-align:right; font-weight:800; color:var(--cbm-accent);">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($stationShiftPivot['matrix'] as $sta => $counts)
                                <tr>
                                    <td style="text-align:left; font-weight:700;">{{ $sta }}</td>
                                    @foreach($stationShiftPivot['shifts'] as $s)
                                        <td>{{ $counts[$s] ?: '-' }}</td>
                                    @endforeach
                                    <td style="font-weight:800; color:var(--cbm-accent);">
                                        {{ number_format($counts['_total']) }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" style="text-align:center; padding:2.5rem 1rem; color:var(--cbm-text-muted);">Belum ada data shift untuk pivot.</td>
                                </tr>
                            @endforelse
                        </tbody>
                        <tfoot>
                            <tr style="font-weight:800; border-top:2px solid var(--cbm-card-border); background:var(--cbm-bg-subtle);">
                                <td style="text-align:left;">Total Sistem</td>
                                @foreach($stationShiftPivot['shifts'] as $s)
                                    <td>{{ number_format($stationShiftPivot['totals'][$s]) }}</td>
                                @endforeach
                                <td style="color:#10b981; font-size:.95rem;">
                                    {{ number_format($stationShiftPivot['grand_total']) }}
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            {{-- PIVOT 3: Tren Bulanan Historis (Juni s/d Oktober 2026) --}}
            <div class="mod-card">
                <div class="mod-card-header">
                    <div>
                        <h3 class="mod-card-title">Pivot 3: Monthly Trend</h3>
                        <p class="mod-card-subtitle">Perbandingan performa per bulan berdasarkan data sheet JUN 26, JUL 26, AUG 26, SEP, dan DATABASE</p>
                    </div>
                </div>

                <div class="mod-table-wrap">
                    <table class="mod-table mod-table-pivot" style="text-align:right;">
                        <thead>
                            <tr>
                                <th style="text-align:left;">Month Period</th>
                                <th style="text-align:right;">Hari Aktif</th>
                                <th style="text-align:right;">Total Aktivitas</th>
                                <th style="text-align:right;">Rata-rata / Hari</th>
                                <th style="text-align:right;">Transit</th>
                                <th style="text-align:right;">General</th>
                                <th style="text-align:right;">DCI + DCE</th>
                                <th style="text-align:right;">Total Manhours</th>
                                <th style="text-align:right;">Armada Aktif</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($monthlyTrends as $t)
                                <tr>
                                    <td style="text-align:left; font-weight:700;">{{ $t['label'] }}</td>
                                    <td>{{ $t['days'] }} hari</td>
                                    <td style="font-weight:700; color:var(--cbm-accent);">{{ number_format($t['total_jobs']) }}</td>
                                    <td>{{ $t['avg_daily'] }}/hari</td>
                                    <td>{{ number_format($t['transit']) }}</td>
                                    <td>{{ number_format($t['general']) }}</td>
                                    <td style="font-weight:700; color:#ec4899;">{{ number_format($t['dcie_sum']) }}</td>
                                    <td>{{ number_format($t['total_mhrs'], 1) }}h</td>
                                    <td>{{ $t['active_ac'] }} A/C</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

    {{-- TAB 4: MONITORING OVERDUE BATIK OD (9M-) --}}
    @if($mainTab === 'overdue')
        <div style="display:flex; flex-direction:column; gap:1.25rem;">
            <div class="mod-card mod-card-pad" style="border-left:4px solid #ef4444;">
                <div style="display:flex; align-items:center; gap:.6rem; margin-bottom:.5rem;">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" style="width:1.5rem;height:1.5rem;color:#ef4444;"><path fill-rule="evenodd" d="M12 2.25c-5.385 0-9.75 4.365-9.75 9.75s4.365 9.75 9.75 9.75 9.75-4.365 9.75-9.75S17.385 2.25 12 2.25zM12.75 6a.75.75 0 00-1.5 0v6c0 .414.336.75.75.75h4.5a.75.75 0 000-1.5h-3.75V6z" clip-rule="evenodd" /></svg>
                    <h3 style="font-size:1.1rem; font-weight:700; color:#ef4444; margin:0;">Deep Cleaning Compliance: 45 Overdue Batik OD Tasks</h3>
                </div>
                <p style="font-size:.85rem; color:var(--cbm-text); margin:0;">
                    Berdasarkan sheet <code>DCIE OD</code>, terdapat 45 task deep cleaning (interior &amp; exterior) yang telah melampaui batas siklus 30/45 hari. <strong>22 task di antaranya berstatus A/C OPERATE</strong> yang sedang aktif terbang.
                </p>
            </div>

            <div class="mod-card">
                <div class="mod-card-header">
                    <div>
                        <h3 class="mod-card-title">Batik OD Scheduling Priority</h3>
                        <p class="mod-card-subtitle">Prioritaskan A/C dengan status OPERATE dan keterlambatan tertinggi</p>
                    </div>
                </div>

                <div class="mod-table-wrap">
                    <table class="mod-table mod-table-pivot">
                        <thead>
                            <tr>
                                <th>A/C Reg</th>
                                <th>Jenis Deep Cleaning</th>
                                <th>Status A/C</th>
                                <th>Keterlambatan (Hari)</th>
                                <th>Tingkat Urgensi</th>
                                <th>OPERATIONAL NOTES</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($overdueBatikOd as $od)
                                <tr>
                                    <td>
                                        <span style="font-weight:800; font-size:.9rem; color:var(--cbm-text);">{{ $od['reg'] }}</span>
                                    </td>
                                    <td>
                                        <span style="font-weight:700; padding:.15rem .45rem; border-radius:.25rem; font-size:.75rem; {{ $od['type'] === 'DCI' ? 'background:rgba(168,85,247,.15); color:#a855f7;' : 'background:rgba(236,72,153,.15); color:#ec4899;' }}">
                                            {{ $od['type'] }}
                                        </span>
                                    </td>
                                    <td>
                                        @if($od['status'] === 'OPERATE')
                                            <span style="font-weight:700; padding:.15rem .45rem; border-radius:.25rem; font-size:.75rem; background:rgba(239,68,68,.15); color:#ef4444;">
                                                OPERATE (Aktif Terbang)
                                            </span>
                                        @elseif($od['status'] === 'AOG')
                                            <span style="font-weight:700; padding:.15rem .45rem; border-radius:.25rem; font-size:.75rem; background:rgba(245,158,11,.15); color:#f59e0b;">
                                                AOG Grounded
                                            </span>
                                        @else
                                            <span style="font-weight:700; padding:.15rem .45rem; border-radius:.25rem; font-size:.75rem; background:rgba(59,130,246,.15); color:#3b82f6;">
                                                {{ $od['status'] }}
                                            </span>
                                        @endif
                                    </td>
                                    <td style="font-weight:800; color:#ef4444; font-size:.9rem;">
                                        +{{ $od['days_overdue'] }} Hari
                                    </td>
                                    <td>
                                        @if($od['status'] === 'OPERATE' && $od['days_overdue'] > 30)
                                            <span style="font-size:.75rem; font-weight:800; color:#ef4444; text-transform:uppercase;">KRITIS</span>
                                        @elseif($od['status'] === 'OPERATE')
                                            <span style="font-size:.75rem; font-weight:700; color:#f59e0b; text-transform:uppercase;">TINGGI</span>
                                        @else
                                            <span style="font-size:.75rem; font-weight:600; color:var(--cbm-text-muted); text-transform:uppercase;">SEDANG</span>
                                        @endif
                                    </td>
                                    <td style="font-size:.8rem; color:var(--cbm-text-muted);">
                                        {{ $od['notes'] }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif
</div>

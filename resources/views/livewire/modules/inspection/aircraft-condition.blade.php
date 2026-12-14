<div class="cbm-page-container">
    <style>
        .ac-cond-grid-5 {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(195px, 1fr));
            gap: 0.85rem;
            margin-bottom: 1.15rem;
        }
        .ac-cond-card {
            background: var(--cbm-card-bg, #222127);
            border: 1px solid var(--cbm-card-border, #34333C);
            border-radius: 0.85rem;
            padding: 1rem 1.1rem;
        }
        .cbm-light .ac-cond-card {
            background: #ffffff;
            border-color: #e2e8f0;
            box-shadow: 0 2px 6px rgba(15, 23, 42, 0.05);
        }
        .ac-cond-week-strip {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
            gap: 0.75rem;
            margin-bottom: 1.25rem;
        }
        .ac-cond-week-card {
            text-align: left;
            background: var(--cbm-card-bg, #222127);
            border: 1px solid var(--cbm-card-border, #34333C);
            border-radius: 0.85rem;
            padding: 0.85rem 0.95rem;
            transition: all 0.18s ease;
            cursor: pointer;
            width: 100%;
        }
        .ac-cond-week-card:hover:not(:disabled) {
            border-color: rgba(56, 189, 248, 0.55);
            transform: translateY(-1px);
        }
        .ac-cond-week-card.is-selected {
            border-color: #0284c7;
            box-shadow: 0 0 0 2px rgba(2, 132, 199, 0.28);
            background: rgba(2, 132, 199, 0.09);
        }
        .ac-cond-week-card:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
        .cbm-light .ac-cond-week-card {
            background: #ffffff;
            border-color: #e2e8f0;
        }
        .cbm-light .ac-cond-week-card.is-selected {
            background: #f0f9ff;
            border-color: #0284c7;
        }
        .ac-cond-dual {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(360px, 1fr));
            gap: 1rem;
            margin-bottom: 1.25rem;
        }
        .ac-cond-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
            font-size: 0.68rem;
            font-weight: 800;
            padding: 0.16rem 0.48rem;
            border-radius: 999px;
            letter-spacing: 0.03em;
            white-space: nowrap;
        }
        .ac-grade-A { background: rgba(16, 185, 129, 0.18); color: #34d399; border: 1px solid rgba(16, 185, 129, 0.4); }
        .ac-grade-B { background: rgba(56, 189, 248, 0.18); color: #38bdf8; border: 1px solid rgba(56, 189, 248, 0.4); }
        .ac-grade-C { background: rgba(245, 158, 11, 0.18); color: #fbbf24; border: 1px solid rgba(245, 158, 11, 0.4); }
        .ac-grade-D { background: rgba(239, 68, 68, 0.18); color: #f87171; border: 1px solid rgba(239, 68, 68, 0.4); }
        .cbm-light .ac-grade-A { color: #047857; }
        .cbm-light .ac-grade-B { color: #0369a1; }
        .cbm-light .ac-grade-C { color: #b45309; }
        .cbm-light .ac-grade-D { color: #b91c1c; }

        .ac-vip-ready { background: rgba(16, 185, 129, 0.2); color: #10b981; border: 1px solid rgba(16, 185, 129, 0.45); }
        .ac-vip-non { background: rgba(148, 163, 184, 0.14); color: #94a3b8; border: 1px solid rgba(148, 163, 184, 0.3); }
        .ac-vip-aog { background: rgba(239, 68, 68, 0.15); color: #f87171; border: 1px solid rgba(239, 68, 68, 0.35); }
        .cbm-light .ac-vip-ready { color: #047857; }
        .cbm-light .ac-vip-non { color: #475569; }
        .cbm-light .ac-vip-aog { color: #b91c1c; }

        .ac-delta-up { color: #10b981; font-weight: 800; font-size: 0.72rem; }
        .ac-delta-down { color: #ef4444; font-weight: 800; font-size: 0.72rem; }
        .ac-delta-flat { color: var(--cbm-text-muted, #94a3b8); font-weight: 700; font-size: 0.72rem; }

        .ac-table-wrap {
            width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }
        .ac-table {
            width: 100%;
            min-width: 1080px;
            border-collapse: collapse;
            font-size: 0.8rem;
        }
        .ac-table th {
            text-align: left;
            padding: 0.65rem 0.75rem;
            font-size: 0.7rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: var(--cbm-text-muted, #94a3b8);
            border-bottom: 1px solid var(--cbm-card-border, #34333C);
            white-space: nowrap;
        }
        .ac-table td {
            padding: 0.65rem 0.75rem;
            border-bottom: 1px solid var(--cbm-divider, rgba(148, 163, 184, 0.14));
            vertical-align: middle;
            white-space: nowrap;
        }
        .ac-table tr:hover td {
            background: rgba(56, 189, 248, 0.06);
        }
        .ac-select, .ac-input {
            background: var(--cbm-input-bg, #17161B);
            border: 1px solid var(--cbm-card-border, #34333C);
            color: var(--cbm-text, #f1f5f9);
            border-radius: 0.5rem;
            padding: 0.42rem 0.65rem;
            font-size: 0.8rem;
        }
        .cbm-light .ac-select, .cbm-light .ac-input {
            background: #ffffff;
            border-color: #cbd5e1;
            color: #0f172a;
        }
    </style>

    @php
        $summary = $eval['summary'];
        $period = $eval['period'];
        $formula = $eval['formula'];
        $leader = $summary['leader'];
    @endphp

    {{-- Header --}}
    <div class="mod-header" style="margin-bottom: 1rem;">
        <div class="mod-title-block">
            <span class="mod-title-accent mod-title-accent-blue">
                Inspection &bull; Weekly Aircraft Condition &amp; VIP Readiness
            </span>
            <h1 class="mod-title" style="margin-top: 0.25rem;">AC Condition &amp; VIP Readiness</h1>
            <p style="font-size: 0.8rem; color: var(--cbm-text-muted, #94a3b8); margin-top: 0.2rem;">
                Kompetisi kondisi pesawat mingguan lintas AC Surveillance, Self Audit, Inspection Findings, DMI, NSRDI/Overdue, &amp; CML.
                Syarat VIP: <strong>Grade A (&ge; {{ (int) $formula['grades']['A'] }})</strong> pada armada aktif.
            </p>
        </div>
        <div class="mod-actions" style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
            <button type="button" wire:click="$toggle('showFormulaInfo')" class="mod-btn-outline">
                {{ $showFormulaInfo ? 'Tutup Acuan Rumus' : 'Lihat Acuan Rumus' }}
            </button>
            <button type="button" wire:click="exportExcel" class="mod-btn-primary" style="background: #0284c7; border-color: #0369a1;">
                Export Excel
            </button>
        </div>
    </div>

    {{-- Collapsible Formula & Weight Reference --}}
    @if($showFormulaInfo)
        <div class="ac-cond-card" style="margin-bottom: 1.15rem; border-color: rgba(56, 189, 248, 0.4);">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.65rem;">
                <strong style="font-size: 0.9rem;">Acuan Rumus Penilaian (0 &ndash; 100)</strong>
                <span class="ac-cond-badge ac-vip-ready">VIP = GRADE A (&ge; {{ (int) $formula['grades']['A'] }})</span>
            </div>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 0.85rem; font-size: 0.78rem;">
                <div>
                    <div style="font-weight: 700; margin-bottom: 0.35rem;">1. Base Score (Bobot Otomatis Normalisasi)</div>
                    <ul style="margin: 0; padding-left: 1.1rem; line-height: 1.55; color: var(--cbm-text-muted, #cbd5e1);">
                        <li>AC Surveillance terakhir: <strong>{{ (int) $formula['weights']['acsc'] }}%</strong></li>
                        <li>NSRDI (Closed / Total): <strong>{{ (int) $formula['weights']['nsrdi'] }}%</strong></li>
                        <li>Self Audit terakhir: <strong>{{ (int) $formula['weights']['self_audit'] }}%</strong></li>
                        <li>Inspection Findings (PI/QAA + Self Audit): <strong>{{ (int) $formula['weights']['ict'] }}%</strong></li>
                        <li>DMI (Closed / Total): <strong>{{ (int) $formula['weights']['dmi'] }}%</strong></li>
                        <li>CML Defect (Closed / Total): <strong>{{ (int) $formula['weights']['cml'] }}%</strong></li>
                    </ul>
                </div>
                <div>
                    <div style="font-weight: 700; margin-bottom: 0.35rem;">2. Pengurang Nilai (Item Fisik Open &amp; Overdue)</div>
                    <ul style="margin: 0; padding-left: 1.1rem; line-height: 1.55; color: var(--cbm-text-muted, #cbd5e1);">
                        <li>NSRDI Open: <strong>-{{ $formula['penalties']['nsrdi_open'] }}</strong> | NSRDI Overdue: <strong>-{{ $formula['penalties']['nsrdi_overdue'] }}</strong> / item</li>
                        <li>DMI Open: <strong>-{{ $formula['penalties']['dmi_open'] }}</strong> | DMI Overdue: <strong>-{{ $formula['penalties']['dmi_overdue'] }}</strong> / item</li>
                        <li>Inspection Finding Open: <strong>-{{ $formula['penalties']['ict_open'] }}</strong> | Overdue: <strong>-{{ $formula['penalties']['ict_overdue'] }}</strong> / item</li>
                        <li>CML Open: <strong>-{{ $formula['penalties']['cml_open'] }}</strong> / item</li>
                        <li>Anti-dobel hitung via nomor dokumen kanonik (<code>no_doc</code>).</li>
                    </ul>
                </div>
            </div>
        </div>
    @endif

    {{-- Filters --}}
    <div class="ac-cond-card" style="margin-bottom: 1.15rem;">
        <div style="display: flex; flex-wrap: wrap; gap: 0.65rem; align-items: flex-end;">
            <div>
                <label style="display: block; font-size: 0.68rem; font-weight: 700; margin-bottom: 0.25rem; color: var(--cbm-text-muted, #94a3b8);">Mode Periode</label>
                <select wire:model.live="periodMode" class="ac-select">
                    <option value="weekly">Mingguan (Kompetisi)</option>
                    <option value="monthly">Bulanan</option>
                    <option value="quarterly">Kuartal (90 Hari)</option>
                    <option value="all_time">Keseluruhan (All-Time)</option>
                </select>
            </div>

            @if(in_array($periodMode, ['weekly', 'monthly'], true))
                <div>
                    <label style="display: block; font-size: 0.68rem; font-weight: 700; margin-bottom: 0.25rem; color: var(--cbm-text-muted, #94a3b8);">Bulan</label>
                    <select wire:model.live="month" class="ac-select">
                        @foreach($months as $mNum => $mName)
                            <option value="{{ $mNum }}">{{ $mName }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label style="display: block; font-size: 0.68rem; font-weight: 700; margin-bottom: 0.25rem; color: var(--cbm-text-muted, #94a3b8);">Tahun</label>
                    <select wire:model.live="year" class="ac-select">
                        @foreach($years as $yVal)
                            <option value="{{ $yVal }}">{{ $yVal }}</option>
                        @endforeach
                    </select>
                </div>
            @endif

            @if($periodMode === 'weekly')
                <div style="display: flex; align-items: center; gap: 0.35rem;">
                    <button type="button" wire:click="previousWeek" class="mod-btn-outline" style="padding: 0.4rem 0.6rem;">&lsaquo;</button>
                    <select wire:model.live="weekNo" class="ac-select">
                        @foreach($weeks as $wk)
                            <option value="{{ $wk['week_no'] }}">{{ $wk['label'] }}</option>
                        @endforeach
                    </select>
                    <button type="button" wire:click="nextWeek" class="mod-btn-outline" style="padding: 0.4rem 0.6rem;">&rsaquo;</button>
                </div>
            @endif

            <div>
                <label style="display: block; font-size: 0.68rem; font-weight: 700; margin-bottom: 0.25rem; color: var(--cbm-text-muted, #94a3b8);">AOC</label>
                <select wire:model.live="aocFilter" class="ac-select">
                    <option value="">Semua AOC</option>
                    @foreach($eval['aocs'] as $aocOpt)
                        <option value="{{ $aocOpt }}">{{ $aocOpt }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label style="display: block; font-size: 0.68rem; font-weight: 700; margin-bottom: 0.25rem; color: var(--cbm-text-muted, #94a3b8);">Tipe</label>
                <select wire:model.live="typeFilter" class="ac-select">
                    <option value="">Semua Tipe</option>
                    @foreach($eval['types'] as $typeOpt)
                        <option value="{{ $typeOpt }}">{{ $typeOpt }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label style="display: block; font-size: 0.68rem; font-weight: 700; margin-bottom: 0.25rem; color: var(--cbm-text-muted, #94a3b8);">Grade</label>
                <select wire:model.live="gradeFilter" class="ac-select">
                    <option value="">Semua Grade</option>
                    <option value="A">Grade A (&ge;90)</option>
                    <option value="B">Grade B (80-89)</option>
                    <option value="C">Grade C (60-79)</option>
                    <option value="D">Grade D (&lt;60)</option>
                </select>
            </div>

            <div style="flex: 1; min-width: 170px;">
                <label style="display: block; font-size: 0.68rem; font-weight: 700; margin-bottom: 0.25rem; color: var(--cbm-text-muted, #94a3b8);">Cari Registrasi</label>
                <input type="text" wire:model.live.debounce.300ms="search" placeholder="PK-..." class="ac-input" style="width: 100%;" />
            </div>

            <label style="display: inline-flex; align-items: center; gap: 0.4rem; padding: 0.45rem 0.7rem; border-radius: 0.5rem; border: 1px solid rgba(16, 185, 129, 0.35); background: rgba(16, 185, 129, 0.08); cursor: pointer; font-size: 0.78rem; font-weight: 700;">
                <input type="checkbox" wire:model.live="vipOnly" />
                <span>VIP Ready Only (Grade A)</span>
            </label>

            <button type="button" wire:click="resetFilters" class="mod-btn-outline" style="padding: 0.44rem 0.75rem;">
                Reset
            </button>
        </div>
    </div>

    {{-- Weekly Competition Strip (Persaingan Mingguan) --}}
    <div style="margin-bottom: 0.5rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem;">
        <div style="font-size: 0.85rem; font-weight: 800; letter-spacing: 0.02em;">
            Persaingan Mingguan &mdash; {{ $months[$month] ?? '' }} {{ $year }}
        </div>
        <div style="font-size: 0.75rem; color: var(--cbm-text-muted, #94a3b8);">
            Periode Aktif: <strong>{{ $period['label'] }}</strong> (as of {{ $period['as_of'] }})
        </div>
    </div>
    <div class="ac-cond-week-strip">
        @foreach($weeklyChampions as $wk)
            @php
                $isSelected = $periodMode === 'weekly' && $weekNo === $wk['week_no'];
                $podium = $wk['podium'];
            @endphp
            <button
                type="button"
                wire:click="selectWeek({{ $wk['week_no'] }})"
                @disabled($wk['is_future'])
                class="ac-cond-week-card {{ $isSelected ? 'is-selected' : '' }}"
            >
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.45rem;">
                    <span style="font-weight: 800; font-size: 0.78rem;">{{ $wk['label'] }}</span>
                    @if($wk['is_current'])
                        <span class="ac-cond-badge ac-grade-B">Minggu Ini</span>
                    @elseif($wk['is_future'])
                        <span class="ac-cond-badge ac-vip-non">Belum Mulai</span>
                    @else
                        <span style="font-size: 0.7rem; color: #10b981; font-weight: 700;">{{ $wk['vip_ready_count'] }} VIP</span>
                    @endif
                </div>
                @if($wk['is_future'])
                    <div style="font-size: 0.75rem; color: var(--cbm-text-muted, #94a3b8);">Menunggu data periode berjalan</div>
                @elseif(count($podium) === 0)
                    <div style="font-size: 0.75rem; color: var(--cbm-text-muted, #94a3b8);">Belum ada armada aktif</div>
                @else
                    <div style="display: flex; flex-direction: column; gap: 0.25rem; font-size: 0.76rem;">
                        @foreach($podium as $pIdx => $p)
                            <div style="display: flex; justify-content: space-between; align-items: center;">
                                <span>
                                    <strong>#{{ $p['rank'] }}</strong> {{ $p['reg'] }}
                                    <span style="font-size: 0.68rem; color: var(--cbm-text-muted, #94a3b8);">({{ $p['type'] ?: $p['aoc'] }})</span>
                                </span>
                                <span style="font-weight: 800; color: {{ $p['vip_ready'] ? '#10b981' : '#f59e0b' }};">
                                    {{ number_format($p['final_score'], 1) }} &bull; {{ $p['grade'] }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </button>
        @endforeach
    </div>

    {{-- KPI Summary Strip --}}
    <div class="ac-cond-grid-5">
        <div class="ac-cond-card">
            <div style="font-size: 0.72rem; color: var(--cbm-text-muted, #94a3b8); font-weight: 700;">#1 PEMIMPIN PERIODE</div>
            <div style="font-size: 1.25rem; font-weight: 900; margin-top: 0.25rem; color: #10b981;">
                {{ $leader ? $leader['reg'] : '-' }}
            </div>
            <div style="font-size: 0.74rem; color: var(--cbm-text-muted, #94a3b8); margin-top: 0.15rem;">
                @if($leader)
                    Skor {{ number_format($leader['final_score'], 2) }} ({{ $leader['grade'] }}) &bull; {{ $leader['aoc'] }}
                @else
                    Tidak ada data
                @endif
            </div>
        </div>
        <div class="ac-cond-card">
            <div style="font-size: 0.72rem; color: var(--cbm-text-muted, #94a3b8); font-weight: 700;">VIP READY (GRADE A)</div>
            <div style="font-size: 1.35rem; font-weight: 900; margin-top: 0.25rem;">
                {{ $summary['vip_ready_count'] }}
                <span style="font-size: 0.8rem; font-weight: 600; color: var(--cbm-text-muted, #94a3b8);">/ {{ $summary['active_count'] }} aktif</span>
            </div>
            <div style="font-size: 0.74rem; color: var(--cbm-text-muted, #94a3b8); margin-top: 0.15rem;">
                AOG / Maintenance: {{ $summary['grounded_count'] }} pesawat
            </div>
        </div>
        <div class="ac-cond-card">
            <div style="font-size: 0.72rem; color: var(--cbm-text-muted, #94a3b8); font-weight: 700;">RATA-RATA SKOR ARMADA</div>
            <div style="font-size: 1.35rem; font-weight: 900; margin-top: 0.25rem;">
                {{ number_format($summary['avg_score'], 2) }}
            </div>
            <div style="font-size: 0.74rem; color: var(--cbm-text-muted, #94a3b8); margin-top: 0.15rem;">
                Total terdata: {{ $summary['total_fleet'] }} registrasi
            </div>
        </div>
        <div class="ac-cond-card">
            <div style="font-size: 0.72rem; color: var(--cbm-text-muted, #94a3b8); font-weight: 700;">DISTRIBUSI GRADE</div>
            <div style="display: flex; gap: 0.4rem; flex-wrap: wrap; margin-top: 0.4rem;">
                <span class="ac-cond-badge ac-grade-A">A: {{ $summary['grade_counts']['A'] ?? 0 }}</span>
                <span class="ac-cond-badge ac-grade-B">B: {{ $summary['grade_counts']['B'] ?? 0 }}</span>
                <span class="ac-cond-badge ac-grade-C">C: {{ $summary['grade_counts']['C'] ?? 0 }}</span>
                <span class="ac-cond-badge ac-grade-D">D: {{ $summary['grade_counts']['D'] ?? 0 }}</span>
            </div>
        </div>
        <div class="ac-cond-card">
            <div style="font-size: 0.72rem; color: var(--cbm-text-muted, #94a3b8); font-weight: 700;">BEBAN OPEN &amp; OVERDUE</div>
            <div style="font-size: 1.35rem; font-weight: 900; margin-top: 0.25rem; color: {{ $summary['overdue_total'] > 0 ? '#ef4444' : '#10b981' }};">
                {{ $summary['overdue_total'] }} <span style="font-size: 0.8rem; font-weight: 600;">Overdue</span>
            </div>
            <div style="font-size: 0.74rem; color: var(--cbm-text-muted, #94a3b8); margin-top: 0.15rem;">
                Total Open aktif: {{ $summary['open_total'] }} item
            </div>
        </div>
    </div>

    {{-- Top 10 Best & Top 10 Worst --}}
    <div class="ac-cond-dual">
        {{-- Top 10 Best --}}
        <div class="ac-cond-card">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.75rem;">
                <h2 style="font-size: 0.95rem; font-weight: 800; color: #10b981; margin: 0;">Top 10 Best Aircraft (Memimpin)</h2>
                <span style="font-size: 0.72rem; color: var(--cbm-text-muted, #94a3b8);">Klik baris untuk rincian</span>
            </div>
            <div style="display: flex; flex-direction: column; gap: 0.45rem;">
                @forelse($eval['top10'] as $row)
                    <div wire:click="openDetail('{{ $row['reg'] }}')" style="display: flex; justify-content: space-between; align-items: center; padding: 0.55rem 0.7rem; border-radius: 0.6rem; border: 1px solid var(--cbm-card-border, #34333C); cursor: pointer;">
                        <div style="display: flex; align-items: center; gap: 0.6rem; min-width: 0;">
                            <span style="font-weight: 900; min-width: 1.8rem; color: {{ $row['rank'] <= 3 ? '#fbbf24' : 'var(--cbm-text-muted, #94a3b8)' }};">
                                #{{ $row['rank'] }}
                            </span>
                            <div>
                                <div style="font-weight: 800; font-size: 0.84rem;">
                                    {{ $row['reg'] }}
                                    @if($row['rank_delta'] !== null)
                                        @if($row['rank_delta'] > 0)
                                            <span class="ac-delta-up">&uarr;{{ $row['rank_delta'] }}</span>
                                        @elseif($row['rank_delta'] < 0)
                                            <span class="ac-delta-down">&darr;{{ abs($row['rank_delta']) }}</span>
                                        @else
                                            <span class="ac-delta-flat">&mdash;</span>
                                        @endif
                                    @endif
                                </div>
                                <div style="font-size: 0.7rem; color: var(--cbm-text-muted, #94a3b8);">
                                    {{ $row['aoc'] }} &bull; {{ $row['type'] ?: '-' }} &bull; Open: {{ $row['open_total'] }}, Due: {{ $row['overdue_total'] }}
                                </div>
                            </div>
                        </div>
                        <div style="display: flex; align-items: center; gap: 0.4rem;">
                            <span style="font-weight: 900; font-size: 0.9rem;">{{ number_format($row['final_score'], 2) }}</span>
                            <span class="ac-cond-badge ac-grade-{{ $row['grade'] }}">{{ $row['grade'] }}</span>
                            <span class="ac-cond-badge {{ $row['vip_ready'] ? 'ac-vip-ready' : 'ac-vip-non' }}">{{ $row['vip_label'] }}</span>
                        </div>
                    </div>
                @empty
                    <div style="font-size: 0.8rem; color: var(--cbm-text-muted, #94a3b8); padding: 1rem 0;">Belum ada armada aktif pada filter ini.</div>
                @endforelse
            </div>
        </div>

        {{-- Top 10 Worst --}}
        <div class="ac-cond-card">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.75rem;">
                <h2 style="font-size: 0.95rem; font-weight: 800; color: #f87171; margin: 0;">Top 10 Worst Aircraft (Prioritas Perbaikan)</h2>
                <span style="font-size: 0.72rem; color: var(--cbm-text-muted, #94a3b8);">Klik baris untuk rincian</span>
            </div>
            <div style="display: flex; flex-direction: column; gap: 0.45rem;">
                @forelse($eval['worst10'] as $row)
                    <div wire:click="openDetail('{{ $row['reg'] }}')" style="display: flex; justify-content: space-between; align-items: center; padding: 0.55rem 0.7rem; border-radius: 0.6rem; border: 1px solid var(--cbm-card-border, #34333C); cursor: pointer;">
                        <div style="display: flex; align-items: center; gap: 0.6rem; min-width: 0;">
                            <span style="font-weight: 900; min-width: 1.8rem; color: #f87171;">
                                #{{ $row['rank'] }}
                            </span>
                            <div>
                                <div style="font-weight: 800; font-size: 0.84rem;">
                                    {{ $row['reg'] }}
                                    @if($row['score_delta'] !== null)
                                        <span class="{{ $row['score_delta'] >= 0 ? 'ac-delta-up' : 'ac-delta-down' }}">
                                            ({{ $row['score_delta'] >= 0 ? '+' : '' }}{{ number_format($row['score_delta'], 1) }})
                                        </span>
                                    @endif
                                </div>
                                <div style="font-size: 0.7rem; color: var(--cbm-text-muted, #94a3b8);">
                                    {{ $row['aoc'] }} &bull; {{ $row['type'] ?: '-' }} &bull; Open: {{ $row['open_total'] }}, Due: <strong style="color: {{ $row['overdue_total'] > 0 ? '#ef4444' : 'inherit' }};">{{ $row['overdue_total'] }}</strong>
                                </div>
                            </div>
                        </div>
                        <div style="display: flex; align-items: center; gap: 0.4rem;">
                            <span style="font-weight: 900; font-size: 0.9rem;">{{ number_format($row['final_score'], 2) }}</span>
                            <span class="ac-cond-badge ac-grade-{{ $row['grade'] }}">{{ $row['grade'] }}</span>
                            <span class="ac-cond-badge {{ $row['vip_ready'] ? 'ac-vip-ready' : 'ac-vip-non' }}">{{ $row['vip_label'] }}</span>
                        </div>
                    </div>
                @empty
                    <div style="font-size: 0.8rem; color: var(--cbm-text-muted, #94a3b8); padding: 1rem 0;">Belum ada armada aktif pada filter ini.</div>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Full Fleet Table --}}
    <div class="ac-cond-card" style="padding: 0; overflow: hidden;">
        <div style="padding: 0.9rem 1.15rem; border-bottom: 1px solid var(--cbm-card-border, #34333C); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem;">
            <strong style="font-size: 0.9rem;">Peringkat Kondisi Seluruh Pesawat ({{ $filteredTotal }})</strong>
            <span style="font-size: 0.74rem; color: var(--cbm-text-muted, #94a3b8);">Format per modul: Closed / Open / Overdue</span>
        </div>
        <div class="ac-table-wrap">
            <table class="ac-table">
                <thead>
                    <tr>
                        <th>Rank</th>
                        <th>Registrasi</th>
                        <th>AOC</th>
                        <th>Tipe</th>
                        <th>ACSC</th>
                        <th>Self Audit</th>
                        <th>DMI (C/O/D)</th>
                        <th>NSRDI (C/O/D)</th>
                        <th>CML (C/O)</th>
                        <th>Finding (C/O/D)</th>
                        <th>Base</th>
                        <th>Penalti</th>
                        <th>Final Score</th>
                        <th>Grade</th>
                        <th>VIP</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($fleetRows as $row)
                        <tr wire:click="openDetail('{{ $row['reg'] }}')" style="cursor: pointer;">
                            <td>
                                @if($row['rank'] !== null)
                                    <strong>#{{ $row['rank'] }}</strong>
                                    @if($row['rank_delta'] !== null && $row['rank_delta'] !== 0)
                                        <span class="{{ $row['rank_delta'] > 0 ? 'ac-delta-up' : 'ac-delta-down' }}">
                                            {{ $row['rank_delta'] > 0 ? '▲'.$row['rank_delta'] : '▼'.abs($row['rank_delta']) }}
                                        </span>
                                    @endif
                                @else
                                    <span style="color: var(--cbm-text-muted, #94a3b8);">-</span>
                                @endif
                            </td>
                            <td>
                                <strong style="color: #38bdf8;">{{ $row['reg'] }}</strong>
                            </td>
                            <td>{{ $row['aoc'] }}</td>
                            <td>{{ $row['type'] ?: '-' }}</td>
                            <td>{{ $row['acsc_score'] !== null ? number_format($row['acsc_score'], 1) : '-' }}</td>
                            <td>{{ $row['self_audit_score'] !== null ? number_format($row['self_audit_score'], 1) : '-' }}</td>
                            <td>
                                {{ $row['dmi']['closed'] }} / {{ $row['dmi']['open'] }} /
                                <span style="color: {{ $row['dmi']['overdue'] > 0 ? '#ef4444' : 'inherit' }}; font-weight: 700;">{{ $row['dmi']['overdue'] }}</span>
                            </td>
                            <td>
                                {{ $row['nsrdi']['closed'] }} / {{ $row['nsrdi']['open'] }} /
                                <span style="color: {{ $row['nsrdi']['overdue'] > 0 ? '#ef4444' : 'inherit' }}; font-weight: 700;">{{ $row['nsrdi']['overdue'] }}</span>
                            </td>
                            <td>{{ $row['cml']['closed'] }} / {{ $row['cml']['open'] }}</td>
                            <td>
                                {{ $row['ict']['closed'] }} / {{ $row['ict']['open'] }} /
                                <span style="color: {{ $row['ict']['overdue'] > 0 ? '#ef4444' : 'inherit' }}; font-weight: 700;">{{ $row['ict']['overdue'] }}</span>
                            </td>
                            <td>{{ number_format($row['base_score'], 2) }}</td>
                            <td style="color: {{ $row['total_penalty'] > 0 ? '#f87171' : 'inherit' }}; font-weight: 700;">
                                -{{ number_format($row['total_penalty'], 2) }}
                            </td>
                            <td>
                                <strong style="font-size: 0.9rem;">{{ number_format($row['final_score'], 2) }}</strong>
                            </td>
                            <td>
                                <span class="ac-cond-badge ac-grade-{{ $row['grade'] }}">{{ $row['grade'] }}</span>
                            </td>
                            <td>
                                @php
                                    $vipClass = $row['is_grounded'] ? 'ac-vip-aog' : ($row['vip_ready'] ? 'ac-vip-ready' : 'ac-vip-non');
                                @endphp
                                <span class="ac-cond-badge {{ $vipClass }}">{{ $row['vip_label'] }}</span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="15" style="text-align: center; padding: 2rem; color: var(--cbm-text-muted, #94a3b8);">
                                Tidak ada registrasi pesawat yang sesuai filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($fleetRows->hasPages())
            <div style="padding: 0.85rem 1.15rem; border-top: 1px solid var(--cbm-card-border, #34333C);">
                {{ $fleetRows->links() }}
            </div>
        @endif
    </div>

    {{-- Breakdown Detail Modal --}}
    @if($showDetailModal && $detailBreakdown !== null)
        @php
            $dAc = $detailBreakdown['aircraft'];
            $dItems = $detailBreakdown['active_items'];
        @endphp
        <div style="position: fixed; inset: 0; background: rgba(0, 0, 0, 0.7); z-index: 60; display: flex; align-items: center; justify-content: center; padding: 1rem;" wire:click.self="closeDetail">
            <div class="ac-cond-card" style="width: 100%; max-width: 780px; max-height: 88vh; overflow-y: auto; padding: 1.25rem;">
                <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 0.75rem; margin-bottom: 1rem;">
                    <div>
                        <div style="font-size: 0.72rem; font-weight: 700; color: var(--cbm-text-muted, #94a3b8);">
                            RINCIAN KONDISI PESAWAT &bull; {{ $detailBreakdown['period']['label'] }}
                        </div>
                        <h3 style="margin: 0.15rem 0 0; font-size: 1.2rem; font-weight: 900;">
                            {{ $dAc['reg'] }}
                            <span class="ac-cond-badge ac-grade-{{ $dAc['grade'] }}">Grade {{ $dAc['grade'] }}</span>
                            <span class="ac-cond-badge {{ $dAc['is_grounded'] ? 'ac-vip-aog' : ($dAc['vip_ready'] ? 'ac-vip-ready' : 'ac-vip-non') }}">
                                {{ $dAc['vip_label'] }}
                            </span>
                        </h3>
                    </div>
                    <div style="display: flex; gap: 0.5rem;">
                        @if(Route::has('aircraft.history'))
                            <a href="{{ route('aircraft.history', ['view' => 'detail', 'reg' => $dAc['reg']]) }}" wire:navigate class="mod-btn-outline" style="font-size: 0.76rem;">
                                Buka Aircraft History
                            </a>
                        @endif
                        <button type="button" wire:click="closeDetail" class="mod-btn-outline" style="font-size: 0.76rem;">Tutup</button>
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(145px, 1fr)); gap: 0.65rem; margin-bottom: 1rem;">
                    <div style="padding: 0.65rem; border-radius: 0.6rem; border: 1px solid var(--cbm-card-border, #34333C);">
                        <div style="font-size: 0.68rem; color: var(--cbm-text-muted, #94a3b8);">Base Score</div>
                        <div style="font-weight: 800; font-size: 1rem;">{{ number_format($dAc['base_score'], 2) }}</div>
                    </div>
                    <div style="padding: 0.65rem; border-radius: 0.6rem; border: 1px solid var(--cbm-card-border, #34333C);">
                        <div style="font-size: 0.68rem; color: var(--cbm-text-muted, #94a3b8);">Total Penalti</div>
                        <div style="font-weight: 800; font-size: 1rem; color: #f87171;">-{{ number_format($dAc['total_penalty'], 2) }}</div>
                    </div>
                    <div style="padding: 0.65rem; border-radius: 0.6rem; border: 1px solid var(--cbm-card-border, #34333C);">
                        <div style="font-size: 0.68rem; color: var(--cbm-text-muted, #94a3b8);">Final Score</div>
                        <div style="font-weight: 900; font-size: 1.05rem; color: #10b981;">{{ number_format($dAc['final_score'], 2) }}</div>
                    </div>
                    <div style="padding: 0.65rem; border-radius: 0.6rem; border: 1px solid var(--cbm-card-border, #34333C);">
                        <div style="font-size: 0.68rem; color: var(--cbm-text-muted, #94a3b8);">ACSC / Self Audit</div>
                        <div style="font-weight: 800; font-size: 0.9rem;">
                            {{ $dAc['acsc_score'] !== null ? number_format($dAc['acsc_score'], 1) : '-' }} /
                            {{ $dAc['self_audit_score'] !== null ? number_format($dAc['self_audit_score'], 1) : '-' }}
                        </div>
                    </div>
                </div>

                <div style="font-size: 0.82rem; font-weight: 800; margin-bottom: 0.5rem;">
                    Daftar Item Open &amp; Overdue yang Mengurangi Nilai ({{ count($dItems) }})
                </div>
                @if(count($dItems) === 0)
                    <div style="padding: 1rem; border-radius: 0.6rem; border: 1px dashed rgba(16, 185, 129, 0.45); color: #10b981; font-size: 0.8rem;">
                        Bersih! Tidak ada tanggungan Open ataupun Overdue pada periode ini.
                    </div>
                @else
                    <div class="ac-table-wrap">
                        <table class="ac-table" style="min-width: 600px;">
                            <thead>
                                <tr>
                                    <th>Sumber</th>
                                    <th>No. Dokumen</th>
                                    <th>Deskripsi</th>
                                    <th>Due Date</th>
                                    <th>Status</th>
                                    <th>Penalti</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($dItems as $it)
                                    <tr>
                                        <td><strong>{{ $it['source'] }}</strong></td>
                                        <td>{{ $it['doc_no'] }}</td>
                                        <td style="white-space: normal; max-width: 280px;">{{ \Illuminate\Support\Str::limit($it['description'], 110) }}</td>
                                        <td>{{ $it['due_date'] ?: '-' }}</td>
                                        <td>
                                            <span class="ac-cond-badge {{ $it['is_overdue'] ? 'ac-grade-D' : 'ac-grade-C' }}">
                                                {{ $it['is_overdue'] ? 'OVERDUE' : 'OPEN' }}
                                            </span>
                                        </td>
                                        <td style="color: #f87171; font-weight: 800;">-{{ number_format($it['penalty'], 1) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    @endif
</div>

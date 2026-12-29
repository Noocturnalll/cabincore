<div class="kd" wire:loading.class="kd-busy">
    <x-kd-styles />
    <style>
        .np-table { border-collapse:separate; border-spacing:0; width:100%; font-size:.82rem; }
        .np-table th, .np-table td { padding:.45rem .5rem; text-align:center; border-bottom:1px solid var(--cbm-divider); white-space:nowrap; font-variant-numeric:tabular-nums; }
        .np-table thead th { background:var(--cbm-card-bg); color:var(--cbm-text-muted); font-size:.68rem; letter-spacing:.05em; text-transform:uppercase; position:sticky; top:0; z-index:2; }
        .np-table .day { background:rgba(148,163,184,.08); border-left:2px solid var(--cbm-divider); color:var(--cbm-text); font-size:.74rem; }
        .np-table .l { text-align:left; position:sticky; left:0; z-index:1; background:var(--cbm-card-bg); }
        .np-table thead .l { z-index:3; }
        .np-table .sta { font-weight:800; }
        .np-cell { border-radius:.3rem; padding:.14rem .42rem; font-weight:700; display:inline-block; min-width:1.75rem; font-size:.78rem; text-align:center; box-shadow:none; font-variant-numeric:tabular-nums; }
        .np-deploy { color:var(--cbm-text-muted); font-weight:600; font-size:.78rem; font-variant-numeric:tabular-nums; }
        .np-green { background:var(--cbm-status-success-bg, rgba(16,185,129,.10)) !important; color:var(--cbm-status-success-text, #3A4EFB) !important; border:none; }
        .np-yellow { background:var(--cbm-status-warning-bg, rgba(245,158,11,.12)) !important; color:var(--cbm-status-warning-text, #252943) !important; border:none; }
        .np-zero { color:var(--cbm-text-muted); opacity:.3; font-weight:600; }
        .np-total td { font-weight:800; background:var(--cbm-bg-subtle, rgba(148,163,184,.08)); }
        .np-tabs { display:flex; gap:.4rem; overflow-x:auto; padding-bottom:.35rem; margin-bottom:.9rem; scrollbar-width:none; }
        .np-tabs::-webkit-scrollbar { display:none; }
        .np-tab { flex:0 0 auto; border:1px solid var(--cbm-input-border); background:var(--cbm-input-bg); color:var(--cbm-text-muted); border-radius:999px; padding:.45rem .95rem; font-size:.85rem; font-weight:700; cursor:pointer; }
        .np-tab.on { background:var(--cbm-nav-active); color:var(--cbm-nav-active-t); border-color:transparent; }
        .np-legend { display:flex; gap:1.25rem; flex-wrap:wrap; font-size:.75rem; color:var(--cbm-text-muted); margin:.25rem 0 1rem; align-items:center; }
        .np-matrix-table input { background:rgba(255,255,255,0.05); border:1px solid var(--cbm-input-border); border-radius:6px; color:var(--cbm-text); padding:0.35rem 0.5rem; text-align:center; font-weight:700; width:5rem; }
        .np-matrix-table input:focus { border-color:#3b82f6; outline:none; background:rgba(59,130,246,0.1); }
    </style>

    @php
        // Calm display rule: DEPLOY is plain neutral text; CLOSED gets a soft tint (>= 90% success, < 90% warning).
        $cell = function ($deploy, $closed, $pending = false) {
            if ($deploy === 0) { return '<span class="np-zero">-</span>'; }
            $ratio = $deploy > 0 ? ($closed / $deploy) : 0;
            $pct = round($ratio * 100);
            return '<span class="np-deploy" title="Deploy: '.$deploy.' | Closed: '.$closed.' ('.$pct.'%)">'.$deploy.'</span>';
        };
        $cellClosed = function ($deploy, $closed, $pending = false) {
            if ($deploy === 0) { return '<span class="np-zero">-</span>'; }
            $ratio = $deploy > 0 ? ($closed / $deploy) : 0;
            $pct = round($ratio * 100);
            $cls = $ratio >= 0.90 ? 'np-green' : 'np-yellow';
            return '<span class="np-cell '.$cls.'" title="Deploy: '.$deploy.' | Closed: '.$closed.' ('.$pct.'%)">'.$closed.'</span>';
        };
        $totalDeployCell = function ($deploy, $closed) {
            if ($deploy === 0) { return '<span class="np-zero">-</span>'; }
            $ratio = $deploy > 0 ? ($closed / $deploy) : 0;
            $pct = round($ratio * 100);
            return '<span class="np-deploy" style="color:var(--cbm-text);font-weight:700;" title="Total Deploy: '.$deploy.' | Closed: '.$closed.' ('.$pct.'%)">'.$deploy.'</span>';
        };
        $totalCell = function ($deploy, $closed) {
            if ($deploy === 0) { return '<span class="np-zero">-</span>'; }
            $ratio = $deploy > 0 ? ($closed / $deploy) : 0;
            $pct = round($ratio * 100);
            $cls = $ratio >= 0.90 ? 'np-green' : 'np-yellow';
            return '<span class="np-cell '.$cls.'" title="Total Closed: '.$closed.' / '.$deploy.' ('.$pct.'%)">'.$closed.'</span>';
        };
        $fmt = fn ($v) => rtrim(rtrim(number_format($v, 1), '0'), '.');
        $days = $data['days'];
        $pending = $data['pending'];
        $label = $start->translatedFormat('j').' – '.$end->translatedFormat('j F Y');
    @endphp

    <div class="kd-skel" aria-hidden="true"></div>

    <x-master.page-header title="AOC Performance Review" :subtitle="'Deploy dan closed per AOC dan station &middot; ' . $label" accent="blue" eyebrow="Reporting" />

    <div class="kd-bar" style="position:static;">
        <div class="kd-group">
            <div class="kd-nav">
                <button type="button" wire:click="move(-1)" aria-label="Previous week">‹</button>
                <span class="kd-label">{{ $label }}</span>
                <button type="button" wire:click="move(1)" aria-label="Next week">›</button>
                <button type="button" wire:click="thisWeek" style="width:auto;padding:0 .7rem;font-size:.8rem;font-weight:700;">Current</button>
            </div>
        </div>
        <div class="kd-group">
            @if($isGeneral ?? false)
                <select wire:model.live="korhub" aria-label="Filter Korhub">
                    <option value="">All Korhubs</option>
                    @foreach(($korhubOptions ?? []) as $khName => $khStations)
                        <option value="{{ $khName }}">{{ $khName }} · {{ implode(', ', $khStations) }}</option>
                    @endforeach
                </select>
            @elseif(! empty($userKorhubs))
                <span class="mod-badge-lavender" style="font-size:.74rem;">{{ implode(' + ', $userKorhubs) }}</span>
            @endif
            <input type="date" wire:model.live="date" aria-label="Reference date">
        </div>
    </div>

    <div class="np-tabs" role="tablist" aria-label="AOC">
        <button type="button" role="tab" wire:click="setTab('ALL')" class="np-tab {{ $tab === 'ALL' ? 'on' : '' }}">AOC</button>
        @foreach($tabs as $code => $a)
            <button type="button" role="tab" wire:click="setTab('{{ $code }}')" class="np-tab {{ $tab === $code ? 'on' : '' }}">{{ $code }}</button>
        @endforeach
        <button type="button" role="tab" wire:click="setTab('TARGET')" class="np-tab {{ $tab === 'TARGET' ? 'on' : '' }}" style="margin-left:auto;background:var(--cbm-status-info-bg);color:var(--cbm-status-info-text);border-color:var(--cbm-blue);">
            Target Matrix
        </button>
    </div>

    @if($tab !== 'TARGET')
    <div class="np-legend">
        <span><span class="np-cell np-green">n</span> &ge; 90% Closed</span>
        <span><span class="np-cell np-yellow">n</span> &lt; 90% Closed</span>
        <span><span class="np-zero">-</span> No Deploy</span>
    </div>
    @endif

    @if($tab === 'ALL')
        {{-- 1. NSRDI AOC - CBM --}}
        <section class="kd-panel" aria-label="NSRDI Overview" style="margin-bottom:1.5rem;">
            <h2><span>NSRDI AOC Performance | {{ $label }}</span></h2>
            <div class="kd-wrap">
                <table class="np-table">
                    <thead>
                        <tr>
                            <th class="l" rowspan="2">AOC</th>
                            <th rowspan="2">CAPACITY PER DAY</th>
                            <th rowspan="2">DEFER TYPE</th>
                            @foreach($days as $i => $d)
                                <th class="day" colspan="2">{{ \Carbon\Carbon::parse($d)->format('d-M-y') }}</th>
                            @endforeach
                            <th rowspan="2">TOTAL DEPLOY</th>
                            <th rowspan="2">TOTAL CLOSED</th>
                            <th rowspan="2" title="Rata-rata Closed per Hari">AVG CLOSED</th>
                        </tr>
                        <tr>
                            @foreach($days as $d)
                                <th class="day">DEPLOY</th><th>CLOSED</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($data['aocs'] as $code => $a)
                            @php
                                $rowSpan = 2;
                            @endphp
                            @foreach(['CBM', 'PAINTING'] as $cat)
                                @php $t = $a['totals_by_category'][$cat] ?? ['days' => array_fill(0, 7, [0, 0]), 'deploy' => 0, 'closed' => 0]; @endphp
                                <tr wire:key="ov-nsrdi-{{ $code }}-{{ $cat }}">
                                    @if($cat === 'CBM')
                                        <td class="l sta" rowspan="{{ $rowSpan }}">{{ $code }}<div class="kd-sub" style="font-weight:400;">{{ $aocNames[$code] ?? ($a['name'] ?? '') }}</div></td>
                                        <td rowspan="{{ $rowSpan }}" style="font-weight:800;">
                                            {{ (int)$a['capacity'] }} ({{ (int)($a['weekly_capacity'] ?? ($a['capacity'] * 7)) }})
                                        </td>
                                    @endif
                                    <td>{{ $cat }}</td>
                                    @foreach($t['days'] as $i => [$dep, $clo])
                                        <td class="day">{!! $cell($dep, $clo, $pending[$i]) !!}</td>
                                        <td>{!! $cellClosed($dep, $clo, $pending[$i]) !!}</td>
                                    @endforeach
                                    <td>{!! $totalDeployCell($t['deploy'], $t['closed']) !!}</td>
                                    <td>{!! $totalCell($t['deploy'], $t['closed']) !!}</td>
                                    <td style="font-weight:700; color:var(--cbm-text);">{{ number_format($t['closed'] / 7, 1) }}</td>
                                </tr>
                            @endforeach
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr class="np-total">
                            <td class="l">GRAND TOTAL</td>
                            <td>{{ (int)$data['overview']['capacity'] }} ({{ (int)($data['overview']['weekly_capacity'] ?? ($data['overview']['capacity'] * 7)) }})</td>
                            <td></td>
                            @foreach($data['overview']['days'] as $i => [$dep, $clo])
                                <td class="day">{!! $cell($dep, $clo, $pending[$i]) !!}</td>
                                <td>{!! $cellClosed($dep, $clo, $pending[$i]) !!}</td>
                            @endforeach
                            <td>{!! $totalDeployCell($data['overview']['deploy'], $data['overview']['closed']) !!}</td>
                            <td>{!! $totalCell($data['overview']['deploy'], $data['overview']['closed']) !!}</td>
                            <td style="font-weight:800; color:var(--cbm-text); font-size:.9rem;">{{ number_format($data['overview']['closed'] / 7, 1) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </section>

        {{-- 2. WO AOC - CBM --}}
        @if(!empty($data['wo_overview']['aocs']))
        <section class="kd-panel" aria-label="WO Overview" style="margin-bottom:1.5rem;">
            <h2><span>WO AOC Performance | {{ $label }}</span></h2>
            <div class="kd-wrap">
                <table class="np-table">
                    <thead>
                        <tr>
                            <th class="l" rowspan="2">AOC</th>
                            <th rowspan="2">CAPACITY PER DAY</th>
                            <th rowspan="2">DEFER TYPE</th>
                            @foreach($days as $i => $d)
                                <th class="day" colspan="2">{{ \Carbon\Carbon::parse($d)->format('d-M-y') }}</th>
                            @endforeach
                            <th rowspan="2">TOTAL DEPLOY</th>
                            <th rowspan="2">TOTAL CLOSED</th>
                            <th rowspan="2" title="Rata-rata Closed per Hari">AVG CLOSED</th>
                        </tr>
                        <tr>
                            @foreach($days as $d)
                                <th class="day">DEPLOY</th><th>CLOSED</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($data['wo_overview']['aocs'] as $code => $a)
                            @php
                                $hasPainting = ($a['categories']['PAINTING']['deploy'] ?? 0) > 0;
                                $rowSpan = $hasPainting ? 2 : 1;
                                $woCap = (int) ($a['capacity'] ?? 0);
                                $woWeeklyCap = (int) ($a['weekly_capacity'] ?? ($woCap * 7));
                            @endphp
                            @foreach(['CBM', 'PAINTING'] as $cat)
                                @php $t = $a['categories'][$cat] ?? null; @endphp
                                @if($t && ($cat === 'CBM' || $t['deploy'] > 0))
                                    <tr wire:key="ov-wo-{{ $code }}-{{ $cat }}">
                                        @if($cat === 'CBM')
                                            <td class="l sta" rowspan="{{ $rowSpan }}">{{ $code }}<div class="kd-sub" style="font-weight:400;">{{ $aocNames[$code] ?? ($a['name'] ?? '') }}</div></td>
                                            <td rowspan="{{ $rowSpan }}" style="font-weight:800;">
                                                {{ $woCap }} ({{ $woWeeklyCap }})
                                            </td>
                                        @endif
                                        <td>{{ $cat }}</td>
                                        @foreach($t['days'] as $i => [$dep, $clo])
                                            <td class="day">{!! $cell($dep, $clo, $pending[$i]) !!}</td>
                                            <td>{!! $cellClosed($dep, $clo, $pending[$i]) !!}</td>
                                        @endforeach
                                        <td>{!! $totalDeployCell($t['deploy'], $t['closed']) !!}</td>
                                        <td>{!! $totalCell($t['deploy'], $t['closed']) !!}</td>
                                        <td style="font-weight:700; color:var(--cbm-text);">{{ number_format($t['closed'] / 7, 1) }}</td>
                                    </tr>
                                @endif
                            @endforeach
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr class="np-total">
                            <td class="l">GRAND TOTAL</td>
                            <td>{{ (int) ($data['wo_overview']['totals']['capacity'] ?? 0) }} ({{ (int) ($data['wo_overview']['totals']['weekly_capacity'] ?? 0) }})</td>
                            <td></td>
                            @foreach($data['wo_overview']['totals']['days'] as $i => [$dep, $clo])
                                <td class="day">{!! $cell($dep, $clo, $pending[$i]) !!}</td>
                                <td>{!! $cellClosed($dep, $clo, $pending[$i]) !!}</td>
                            @endforeach
                            <td>{!! $totalDeployCell($data['wo_overview']['totals']['deploy'], $data['wo_overview']['totals']['closed']) !!}</td>
                            <td>{!! $totalCell($data['wo_overview']['totals']['deploy'], $data['wo_overview']['totals']['closed']) !!}</td>
                            <td style="font-weight:800; color:var(--cbm-text); font-size:.9rem;">{{ number_format($data['wo_overview']['totals']['closed'] / 7, 1) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </section>
        @endif

        {{-- 3. DMI AOC - CBM --}}
        @if(!empty($data['dmi_overview']['aocs']))
        <section class="kd-panel" aria-label="DMI Overview" style="margin-bottom:1.5rem;">
            <h2><span>DMI AOC Performance | {{ $label }}</span></h2>
            <div class="kd-wrap">
                <table class="np-table">
                    <thead>
                        <tr>
                            <th class="l" rowspan="2">AOC</th>
                            <th rowspan="2">CAPACITY PER DAY</th>
                            <th rowspan="2">DEFER TYPE</th>
                            @foreach($days as $i => $d)
                                <th class="day" colspan="2">{{ \Carbon\Carbon::parse($d)->format('d-M-y') }}</th>
                            @endforeach
                            <th rowspan="2">TOTAL DEPLOY</th>
                            <th rowspan="2">TOTAL CLOSED</th>
                            <th rowspan="2" title="Rata-rata Closed per Hari">AVG CLOSED</th>
                        </tr>
                        <tr>
                            @foreach($days as $d)
                                <th class="day">DEPLOY</th><th>CLOSED</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($data['dmi_overview']['aocs'] as $code => $a)
                            @php
                                $hasPainting = ($a['categories']['PAINTING']['deploy'] ?? 0) > 0;
                                $rowSpan = $hasPainting ? 2 : 1;
                                $dmiCap = (int) ($a['capacity'] ?? 0);
                                $dmiWeeklyCap = (int) ($a['weekly_capacity'] ?? ($dmiCap * 7));
                            @endphp
                            @foreach(['CBM', 'PAINTING'] as $cat)
                                @php $t = $a['categories'][$cat] ?? null; @endphp
                                @if($t && ($cat === 'CBM' || $t['deploy'] > 0))
                                    <tr wire:key="ov-dmi-{{ $code }}-{{ $cat }}">
                                        @if($cat === 'CBM')
                                            <td class="l sta" rowspan="{{ $rowSpan }}">{{ $code }}<div class="kd-sub" style="font-weight:400;">{{ $aocNames[$code] ?? ($a['name'] ?? '') }}</div></td>
                                            <td rowspan="{{ $rowSpan }}" style="font-weight:800;">
                                                {{ $dmiCap }} ({{ $dmiWeeklyCap }})
                                            </td>
                                        @endif
                                        <td>{{ $cat }}</td>
                                        @foreach($t['days'] as $i => [$dep, $clo])
                                            <td class="day">{!! $cell($dep, $clo, $pending[$i]) !!}</td>
                                            <td>{!! $cellClosed($dep, $clo, $pending[$i]) !!}</td>
                                        @endforeach
                                        <td>{!! $totalDeployCell($t['deploy'], $t['closed']) !!}</td>
                                        <td>{!! $totalCell($t['deploy'], $t['closed']) !!}</td>
                                        <td style="font-weight:700; color:var(--cbm-text);">{{ number_format($t['closed'] / 7, 1) }}</td>
                                    </tr>
                                @endif
                            @endforeach
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr class="np-total">
                            <td class="l">GRAND TOTAL</td>
                            <td>{{ (int) ($data['dmi_overview']['totals']['capacity'] ?? 0) }} ({{ (int) ($data['dmi_overview']['totals']['weekly_capacity'] ?? 0) }})</td>
                            <td></td>
                            @foreach($data['dmi_overview']['totals']['days'] as $i => [$dep, $clo])
                                <td class="day">{!! $cell($dep, $clo, $pending[$i]) !!}</td>
                                <td>{!! $cellClosed($dep, $clo, $pending[$i]) !!}</td>
                            @endforeach
                            <td>{!! $totalDeployCell($data['dmi_overview']['totals']['deploy'], $data['dmi_overview']['totals']['closed']) !!}</td>
                            <td>{!! $totalCell($data['dmi_overview']['totals']['deploy'], $data['dmi_overview']['totals']['closed']) !!}</td>
                            <td style="font-weight:800; color:var(--cbm-text); font-size:.9rem;">{{ number_format($data['dmi_overview']['totals']['closed'] / 7, 1) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </section>
        @endif

    @elseif($tab === 'TARGET')
        {{-- Matrix Target Editor (Daily Closed Target) --}}
        <section class="kd-panel" aria-label="Target Matrix">
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1rem;flex-wrap:wrap;gap:0.75rem;">
                <div>
                    <h2><span>Daily Closed Target</span></h2>
                    <div class="kd-sub" style="margin-top:0.25rem;">
                        Matriks target closed harian per station dan AOC.
                    </div>
                </div>

                <div style="display:flex;align-items:center;gap:0.5rem;flex-wrap:wrap;">
                    <button type="button" wire:click="saveMatrixTargets" class="mod-btn-outline" style="background:#3A4EFB;color:#ffffff;border-color:#3A4EFB;font-weight:800;padding:0.45rem 1rem;font-size:0.85rem;">
                        <span wire:loading.remove wire:target="saveMatrixTargets">Save Targets</span>
                        <span wire:loading wire:target="saveMatrixTargets">Saving...</span>
                    </button>
                </div>
            </div>

            <div class="kd-wrap">
                <table class="np-table np-matrix-table">
                    <thead>
                        <tr>
                            <th style="width:3.5rem;">NO</th>
                            <th class="l" style="width:6rem;">STA</th>
                            <th style="width:7rem;">JT</th>
                            <th style="width:7rem;">ID</th>
                            <th style="width:7rem;">IU</th>
                            <th style="width:7rem;">IW</th>
                            <th style="width:7rem;">GRAND TOTAL</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php
                            $sumJt = 0; $sumId = 0; $sumIu = 0; $sumIw = 0;
                        @endphp
                        @foreach($matrixStations as $idx => $sta)
                            @php
                                $jt = (int) ($matrixTargets[$sta]['JT'] ?? 0);
                                $id = (int) ($matrixTargets[$sta]['ID'] ?? 0);
                                $iu = (int) ($matrixTargets[$sta]['IU'] ?? 0);
                                $iw = (int) ($matrixTargets[$sta]['IW'] ?? 0);
                                $rowTotal = $jt + $id + $iu + $iw;
                                $sumJt += $jt; $sumId += $id; $sumIu += $iu; $sumIw += $iw;
                            @endphp
                            <tr wire:key="matrix-row-{{ $sta }}">
                                <td>{{ $idx + 1 }}</td>
                                <td class="l sta" title="{{ $stationNames[$sta] ?? $sta }}">{{ $sta }}</td>
                                <td>
                                    <input type="number" wire:model.defer="matrixTargets.{{ $sta }}.JT" min="0">
                                </td>
                                <td>
                                    <input type="number" wire:model.defer="matrixTargets.{{ $sta }}.ID" min="0">
                                </td>
                                <td>
                                    <input type="number" wire:model.defer="matrixTargets.{{ $sta }}.IU" min="0">
                                </td>
                                <td>
                                    <input type="number" wire:model.defer="matrixTargets.{{ $sta }}.IW" min="0">
                                </td>
                                <td style="font-weight:800;color:var(--cbm-text);">
                                    {{ $rowTotal }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        @php $grandMatrixTotal = $sumJt + $sumId + $sumIu + $sumIw; @endphp
                        <tr class="np-total">
                            <td colspan="2" class="l" style="font-weight:800;">TOTAL</td>
                            <td style="font-weight:800;font-size:0.95rem;">{{ $sumJt }}</td>
                            <td style="font-weight:800;font-size:0.95rem;">{{ $sumId }}</td>
                            <td style="font-weight:800;font-size:0.95rem;">{{ $sumIu }}</td>
                            <td style="font-weight:800;font-size:0.95rem;">{{ $sumIw }}</td>
                            <td style="font-weight:800;font-size:1.05rem;color:var(--cbm-text);">{{ $grandMatrixTotal }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </section>

    @else
        {{-- 3 DJA Streams Breakdown per Station for this Airline (NSRDI, WO, DMI) --}}
        @php
            $a = $data['aocs'][$tab] ?? null;
            $woTab = $data['wo_overview']['aocs'][$tab] ?? null;
            $dmiTab = $data['dmi_overview']['aocs'][$tab] ?? null;
        @endphp

        {{-- 1. NSRDI per Station --}}
        @if($a)
            <section class="kd-panel" aria-label="NSRDI {{ $tab }}" style="margin-bottom:1.5rem;">
                <h2>
                    <span>NSRDI {{ $tab }} · Act per Station (CBM) | Periode {{ $label }}</span>
                    <span class="kd-sub">{{ $aocNames[$tab] ?? '' }}</span>
                </h2>
                <div class="kd-wrap">
                    @if(empty($a['stations']))
                        <div class="kd-empty">Belum ada NSRDI deploy atau target untuk AOC ini pada minggu ini.</div>
                    @else
                        <table class="np-table">
                            <thead>
                                <tr>
                                    <th class="l" rowspan="2">ACTUAL STATION</th>
                                    <th rowspan="2">CAPACITY PER DAY</th>
                                    <th rowspan="2">DEFER TYPE</th>
                                    @foreach($days as $d)
                                        <th class="day" colspan="2">{{ \Carbon\Carbon::parse($d)->format('d-M-y') }}</th>
                                    @endforeach
                                    <th rowspan="2">TOTAL DEPLOY</th>
                                    <th rowspan="2">TOTAL CLOSED</th>
                                    <th rowspan="2" title="Rata-rata Closed per Hari">AVG CLOSED</th>
                                </tr>
                                <tr>
                                    @foreach($days as $d)
                                        <th class="day">DEPLOY</th><th>CLOSED</th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($a['stations'] as $station => $row)
                                    @php $cats = $row['categories']; $n = count($cats); @endphp
                                    @foreach($cats as $cat => $c)
                                        <tr wire:key="np-{{ $tab }}-{{ $station }}-{{ $cat }}">
                                            @if($loop->first)
                                                <td class="l sta" rowspan="{{ $n }}" title="{{ $stationNames[$station] ?? $station }}">{{ $station }}</td>
                                                <td rowspan="{{ $n }}" style="{{ (int) $row['capacity'] === 0 ? 'opacity:.45;font-weight:600;' : 'font-weight:800;' }}">{{ (int)$row['capacity'] }}</td>
                                            @endif
                                            <td>{{ $cat }}</td>
                                            @foreach($c['days'] as $i => [$dep, $clo])
                                                <td class="day">{!! $cell($dep, $clo, $pending[$i]) !!}</td>
                                                <td>{!! $cellClosed($dep, $clo, $pending[$i]) !!}</td>
                                            @endforeach
                                            <td>{!! $totalDeployCell($c['deploy'], $c['closed']) !!}</td>
                                            <td>{!! $totalCell($c['deploy'], $c['closed']) !!}</td>
                                            <td style="font-weight:700; color:var(--cbm-text);">{{ number_format($c['closed'] / 7, 1) }}</td>
                                        </tr>
                                    @endforeach
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr class="np-total">
                                    <td class="l">GRAND TOTAL</td>
                                    <td style="font-weight:800;">{{ (int)$a['capacity'] }}</td>
                                    <td></td>
                                    @foreach($a['totals']['days'] as $i => [$dep, $clo])
                                        <td class="day">{!! $cell($dep, $clo, $pending[$i]) !!}</td>
                                        <td>{!! $cellClosed($dep, $clo, $pending[$i]) !!}</td>
                                    @endforeach
                                    <td>{!! $totalDeployCell($a['totals']['deploy'], $a['totals']['closed']) !!}</td>
                                    <td>{!! $totalCell($a['totals']['deploy'], $a['totals']['closed']) !!}</td>
                                    <td style="font-weight:800; color:var(--cbm-text); font-size:.9rem;">{{ number_format($a['totals']['closed'] / 7, 1) }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    @endif
                </div>
            </section>
        @endif

        {{-- 2. WO per Station --}}
        @if($woTab)
            <section class="kd-panel" aria-label="WO {{ $tab }}" style="margin-bottom:1.5rem;">
                <h2>
                    <span>WO {{ $tab }} · Act per Station (CBM) | Periode {{ $label }}</span>
                    <span class="kd-sub">{{ $aocNames[$tab] ?? '' }}</span>
                </h2>
                <div class="kd-wrap">
                    @if(empty($woTab['stations']))
                        <div class="kd-empty">Belum ada WO deploy untuk AOC ini pada minggu ini.</div>
                    @else
                        <table class="np-table">
                            <thead>
                                <tr>
                                    <th class="l" rowspan="2">ACTUAL STATION</th>
                                    <th rowspan="2">CAPACITY PER DAY</th>
                                    <th rowspan="2">DEFER TYPE</th>
                                    @foreach($days as $d)
                                        <th class="day" colspan="2">{{ \Carbon\Carbon::parse($d)->format('d-M-y') }}</th>
                                    @endforeach
                                    <th rowspan="2">TOTAL DEPLOY</th>
                                    <th rowspan="2">TOTAL CLOSED</th>
                                    <th rowspan="2" title="Rata-rata Closed per Hari">AVG CLOSED</th>
                                </tr>
                                <tr>
                                    @foreach($days as $d)
                                        <th class="day">DEPLOY</th><th>CLOSED</th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($woTab['stations'] as $station => $row)
                                    @php $cats = $row['categories']; $n = count($cats); @endphp
                                    @foreach($cats as $cat => $c)
                                        <tr wire:key="wo-{{ $tab }}-{{ $station }}-{{ $cat }}">
                                            @if($loop->first)
                                                <td class="l sta" rowspan="{{ $n }}" title="{{ $stationNames[$station] ?? $station }}">{{ $station }}</td>
                                                <td rowspan="{{ $n }}" style="{{ (int) ($row['capacity'] ?? 0) === 0 ? 'opacity:.45;font-weight:600;' : 'font-weight:800;' }}">{{ (int) ($row['capacity'] ?? 0) }}</td>
                                            @endif
                                            <td>{{ $cat }}</td>
                                            @foreach($c['days'] as $i => [$dep, $clo])
                                                <td class="day">{!! $cell($dep, $clo, $pending[$i]) !!}</td>
                                                <td>{!! $cellClosed($dep, $clo, $pending[$i]) !!}</td>
                                            @endforeach
                                            <td>{!! $totalDeployCell($c['deploy'], $c['closed']) !!}</td>
                                            <td>{!! $totalCell($c['deploy'], $c['closed']) !!}</td>
                                            <td style="font-weight:700; color:var(--cbm-text);">{{ number_format($c['closed'] / 7, 1) }}</td>
                                        </tr>
                                    @endforeach
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr class="np-total">
                                    <td class="l">GRAND TOTAL</td>
                                    <td style="font-weight:800;">{{ (int) ($woTab['capacity'] ?? 0) }}</td>
                                    <td></td>
                                    @foreach($woTab['totals']['days'] as $i => [$dep, $clo])
                                        <td class="day">{!! $cell($dep, $clo, $pending[$i]) !!}</td>
                                        <td>{!! $cellClosed($dep, $clo, $pending[$i]) !!}</td>
                                    @endforeach
                                    <td>{!! $totalDeployCell($woTab['totals']['deploy'], $woTab['totals']['closed']) !!}</td>
                                    <td>{!! $totalCell($woTab['totals']['deploy'], $woTab['totals']['closed']) !!}</td>
                                    <td style="font-weight:800; color:var(--cbm-text); font-size:.9rem;">{{ number_format($woTab['totals']['closed'] / 7, 1) }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    @endif
                </div>
            </section>
        @endif

        {{-- 3. DMI per Station --}}
        @if($dmiTab)
            <section class="kd-panel" aria-label="DMI {{ $tab }}" style="margin-bottom:1.5rem;">
                <h2>
                    <span>DMI {{ $tab }} · Act per Station (CBM) | Periode {{ $label }}</span>
                    <span class="kd-sub">{{ $aocNames[$tab] ?? '' }}</span>
                </h2>
                <div class="kd-wrap">
                    @if(empty($dmiTab['stations']))
                        <div class="kd-empty">Belum ada DMI deploy untuk AOC ini pada minggu ini.</div>
                    @else
                        <table class="np-table">
                            <thead>
                                <tr>
                                    <th class="l" rowspan="2">ACTUAL STATION</th>
                                    <th rowspan="2">CAPACITY PER DAY</th>
                                    <th rowspan="2">DEFER TYPE</th>
                                    @foreach($days as $d)
                                        <th class="day" colspan="2">{{ \Carbon\Carbon::parse($d)->format('d-M-y') }}</th>
                                    @endforeach
                                    <th rowspan="2">TOTAL DEPLOY</th>
                                    <th rowspan="2">TOTAL CLOSED</th>
                                    <th rowspan="2" title="Rata-rata Closed per Hari">AVG CLOSED</th>
                                </tr>
                                <tr>
                                    @foreach($days as $d)
                                        <th class="day">DEPLOY</th><th>CLOSED</th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($dmiTab['stations'] as $station => $row)
                                    @php $cats = $row['categories']; $n = count($cats); @endphp
                                    @foreach($cats as $cat => $c)
                                        <tr wire:key="dmi-{{ $tab }}-{{ $station }}-{{ $cat }}">
                                            @if($loop->first)
                                                <td class="l sta" rowspan="{{ $n }}" title="{{ $stationNames[$station] ?? $station }}">{{ $station }}</td>
                                                <td rowspan="{{ $n }}" style="{{ (int) ($row['capacity'] ?? 0) === 0 ? 'opacity:.45;font-weight:600;' : 'font-weight:800;' }}">{{ (int) ($row['capacity'] ?? 0) }}</td>
                                            @endif
                                            <td>{{ $cat }}</td>
                                            @foreach($c['days'] as $i => [$dep, $clo])
                                                <td class="day">{!! $cell($dep, $clo, $pending[$i]) !!}</td>
                                                <td>{!! $cellClosed($dep, $clo, $pending[$i]) !!}</td>
                                            @endforeach
                                            <td>{!! $totalDeployCell($c['deploy'], $c['closed']) !!}</td>
                                            <td>{!! $totalCell($c['deploy'], $c['closed']) !!}</td>
                                            <td style="font-weight:700; color:var(--cbm-text);">{{ number_format($c['closed'] / 7, 1) }}</td>
                                        </tr>
                                    @endforeach
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr class="np-total">
                                    <td class="l">GRAND TOTAL</td>
                                    <td style="font-weight:800;">{{ (int) ($dmiTab['capacity'] ?? 0) }}</td>
                                    <td></td>
                                    @foreach($dmiTab['totals']['days'] as $i => [$dep, $clo])
                                        <td class="day">{!! $cell($dep, $clo, $pending[$i]) !!}</td>
                                        <td>{!! $cellClosed($dep, $clo, $pending[$i]) !!}</td>
                                    @endforeach
                                    <td>{!! $totalDeployCell($dmiTab['totals']['deploy'], $dmiTab['totals']['closed']) !!}</td>
                                    <td>{!! $totalCell($dmiTab['totals']['deploy'], $dmiTab['totals']['closed']) !!}</td>
                                    <td style="font-weight:800; color:var(--cbm-text); font-size:.9rem;">{{ number_format($dmiTab['totals']['closed'] / 7, 1) }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    @endif
                </div>
            </section>
        @endif
    @endif
</div>


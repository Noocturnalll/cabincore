<div class="kd" wire:loading.class="kd-busy">
    <x-kd-styles />

    @php
        $tone = fn (?float $p) => $p === null ? 'var(--cbm-text-muted)' : ($p >= 95 ? 'var(--cbm-status-success-text)' : ($p >= 80 ? 'var(--cbm-status-warning-text)' : 'var(--cbm-status-danger-text)'));
        $pctText = fn (?float $p) => $p === null ? '-' : rtrim(rtrim(number_format($p, 1), '0'), '.').'%';
        $shown = $aocPick === 'ALL' ? $week['aocs'] : [$aocPick => $week['aocs'][$aocPick]];
        $dayHead = fn ($d) => \Carbon\Carbon::parse($d)->format('d M');
    @endphp

    <x-master.page-header title="Weekly Production" subtitle="Deploy dan closed per AOC, station, dan hari vs kapasitas. Reason IRR tidak dihitung." accent="blue" eyebrow="Reporting" />

    <div class="kd-bar">
        <div class="kd-group">
            <div class="kd-nav">
                <button type="button" wire:click="move(-1)" aria-label="Previous week">‹</button>
                <span class="kd-label">{{ \Carbon\Carbon::parse($week['from'])->format('d M') }} – {{ \Carbon\Carbon::parse($week['to'])->format('d M Y') }}</span>
                <button type="button" wire:click="move(1)" aria-label="Next week">›</button>
                <button type="button" wire:click="thisWeek" style="width:auto;padding:0 .7rem;font-size:.8rem;font-weight:700;">This week</button>
            </div>
        </div>
        <div class="kd-group">
            <button type="button" wire:click="exportExcel" class="mod-btn-outline" wire:loading.attr="disabled" wire:target="exportExcel">
                <span wire:loading.remove wire:target="exportExcel">Export Excel</span>
                <span wire:loading wire:target="exportExcel">Exporting...</span>
            </button>
        </div>
    </div>

    <div class="cbm-tabs" role="tablist" aria-label="Document" style="margin-bottom:.5rem;">
        @foreach($docs as $d)
            <button type="button" role="tab" aria-selected="{{ $docName === $d ? 'true' : 'false' }}" wire:click="setDoc('{{ $d }}')" class="cbm-tab {{ $docName === $d ? 'active' : '' }}">{{ $d }}</button>
        @endforeach
    </div>
    <div class="cbm-tabs" role="tablist" aria-label="AOC" style="margin-bottom:1rem;">
        <button type="button" role="tab" aria-selected="{{ $aocPick === 'ALL' ? 'true' : 'false' }}" wire:click="setAoc('ALL')" class="cbm-tab {{ $aocPick === 'ALL' ? 'active' : '' }}">All AOC</button>
        @foreach($aocs as $a)
            <button type="button" role="tab" aria-selected="{{ $aocPick === $a ? 'true' : 'false' }}" wire:click="setAoc('{{ $a }}')" class="cbm-tab {{ $aocPick === $a ? 'active' : '' }}">{{ $a }}</button>
        @endforeach
    </div>

    @if(count($stationTabs) > 1 || $stationPick !== '')
        <div class="cbm-tabs" role="tablist" aria-label="Station" style="margin-bottom:1rem;flex-wrap:wrap;row-gap:.35rem;">
            <button type="button" role="tab" aria-selected="{{ $stationPick === '' ? 'true' : 'false' }}" wire:click="setStation('')" class="cbm-tab {{ $stationPick === '' ? 'active' : '' }}">All Station</button>
            @foreach($stationTabs as $sta)
                <button type="button" role="tab" aria-selected="{{ $stationPick === $sta ? 'true' : 'false' }}" wire:click="setStation('{{ $sta }}')" class="cbm-tab {{ $stationPick === $sta ? 'active' : '' }}" wire:key="wp-sta-{{ $sta }}">{{ $sta }}</button>
            @endforeach
        </div>
    @endif

    {{-- Summary per AOC --}}
    <div style="display:grid;gap:.75rem;grid-template-columns:repeat(auto-fit,minmax(11rem,1fr));margin-bottom:1rem;">
        @foreach($week['aocs'] as $a => $s)
            <div class="mod-card" style="padding:.85rem 1rem;{{ $aocPick === $a ? 'outline:2px solid #3b82f6;' : '' }}" wire:key="wp-sum-{{ $a }}">
                <div style="display:flex;justify-content:space-between;align-items:baseline;">
                    <strong>{{ $a }}</strong>
                    <span style="font-weight:800;color:{{ $tone($s['pct']) }};">{{ $pctText($s['pct']) }}</span>
                </div>
                <div class="mod-subtitle" style="font-size:.8rem;margin-top:.35rem;">Closed {{ $s['closed'] }} / Capacity {{ $s['capacity'] }}</div>
                <div class="mod-subtitle" style="font-size:.8rem;">Deploy {{ $s['deploy'] }}</div>
            </div>
        @endforeach
        <div class="mod-card" style="padding:.85rem 1rem;">
            <div style="display:flex;justify-content:space-between;align-items:baseline;">
                <strong>Total</strong>
                <span style="font-weight:800;color:{{ $tone($week['total']['pct']) }};">{{ $pctText($week['total']['pct']) }}</span>
            </div>
            <div class="mod-subtitle" style="font-size:.8rem;margin-top:.35rem;">Closed {{ $week['total']['closed'] }} / Capacity {{ $week['total']['capacity'] }}</div>
            <div class="mod-subtitle" style="font-size:.8rem;">Deploy {{ $week['total']['deploy'] }}</div>
        </div>
    </div>

    @if($notes)
        <div class="mod-card" style="padding:.9rem 1.1rem;margin-bottom:1rem;">
            <strong>Notes</strong>
            <ul style="margin:.4rem 0 0 1.1rem;padding:0;line-height:1.6;font-size:.9rem;">
                @foreach($notes as $n)<li>{{ $n }}</li>@endforeach
            </ul>
        </div>
    @endif

    <div style="display:grid;gap:1rem;grid-template-columns:repeat(auto-fit,minmax(min(100%,22rem),1fr));margin-bottom:1rem;">
        @foreach($charts as $chart)
            <x-kd-chart :config="$chart" />
        @endforeach
    </div>

    {{-- Station x day table per AOC, as in the meeting workbook --}}
    @foreach($shown as $a => $s)
        <div class="mod-card" style="margin-bottom:1rem;" wire:key="wp-table-{{ $docName }}-{{ $a }}">
            <div style="padding:1rem 1.25rem .25rem;">
                <strong>{{ $docName }} {{ $a }}</strong>
                <span class="mod-subtitle"> · per actual station</span>
            </div>
            <div class="mod-table-wrap">
                <table class="mod-table" style="white-space:nowrap;">
                    <thead>
                        <tr>
                            <th rowspan="2">STATION</th>
                            <th rowspan="2" style="text-align:right;">CAPACITY / DAY</th>
                            @foreach($week['days'] as $d)<th colspan="2" style="text-align:center;">{{ $dayHead($d) }}</th>@endforeach
                            <th rowspan="2" style="text-align:right;">TOTAL DEPLOY</th>
                            <th rowspan="2" style="text-align:right;">TOTAL CLOSED</th>
                            <th rowspan="2" style="text-align:right;" title="Rata-rata Closed per Hari">AVG/DAY</th>
                            <th rowspan="2" style="text-align:right;">ACHIEVEMENT</th>
                        </tr>
                        <tr>
                            @foreach($week['days'] as $d)<th style="text-align:right;">D</th><th style="text-align:right;">C</th>@endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($s['stations'] as $sta => $r)
                            <tr wire:key="wp-{{ $a }}-{{ $sta }}">
                                <td>
                                    <strong>{{ $sta }}</strong>
                                    @if($docName === 'NSRDI' && $r['painting'][0] > 0)
                                        <div class="mod-subtitle" style="font-size:.72rem;">CBM {{ $r['cbm'][1] }}/{{ $r['cbm'][0] }} · Painting {{ $r['painting'][1] }}/{{ $r['painting'][0] }}</div>
                                    @endif
                                </td>
                                <td style="text-align:right;">{{ $r['per_day'] }}</td>
                                @foreach($week['days'] as $d)
                                    <td style="text-align:right;{{ $r['days'][$d]['deploy'] ? '' : 'opacity:.35;' }}">{{ $r['days'][$d]['deploy'] ?: '-' }}</td>
                                    <td style="text-align:right;{{ $r['days'][$d]['closed'] ? '' : 'opacity:.35;' }}">{{ $r['days'][$d]['closed'] ?: '-' }}</td>
                                @endforeach
                                <td style="text-align:right;">{{ $r['deploy'] }}</td>
                                <td style="text-align:right;"><strong>{{ $r['closed'] }}</strong></td>
                                <td style="text-align:right;color:var(--cbm-text);font-weight:700;font-variant-numeric:tabular-nums;">{{ number_format($r['closed'] / 7, 1) }}</td>
                                <td style="text-align:right;font-weight:800;color:{{ $tone($r['pct']) }};">{{ $pctText($r['pct']) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="{{ 6 + count($week['days']) * 2 }}"><div class="mod-empty"><div class="mod-empty-title">Tidak ada data untuk minggu ini</div></div></td></tr>
                        @endforelse
                    </tbody>
                    @if($s['stations'])
                        <tfoot>
                            <tr style="font-weight:800;">
                                <td>GRAND TOTAL</td>
                                <td style="text-align:right;">{{ $s['per_day'] }}</td>
                                @foreach($week['days'] as $d)
                                    <td style="text-align:right;">{{ $s['days'][$d]['deploy'] }}</td>
                                    <td style="text-align:right;">{{ $s['days'][$d]['closed'] }}</td>
                                @endforeach
                                <td style="text-align:right;">{{ $s['deploy'] }}</td>
                                <td style="text-align:right;">{{ $s['closed'] }}</td>
                                <td style="text-align:right;color:var(--cbm-text);font-weight:800;font-variant-numeric:tabular-nums;">{{ number_format($s['closed'] / 7, 1) }}</td>
                                <td style="text-align:right;color:{{ $tone($s['pct']) }};">{{ $pctText($s['pct']) }}</td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        </div>
    @endforeach
</div>

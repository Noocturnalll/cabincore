{{-- Division status: DJA and DJA + Unplanned (production, painting) or cleaning jobs, for one period. --}}
@php
    $divisionNames = ['production' => 'Production', 'painting' => 'Painting', 'cleaning' => 'Aircraft Cleaning'];
    $periodNames = ['day' => 'Day', 'week' => 'Week', 'month' => 'Month'];
    $from = \Carbon\Carbon::parse($status['from']);
    $to = \Carbon\Carbon::parse($status['to']);
    $periodLabel = $status['period'] === 'day' ? $from->format('d M Y')
        : ($status['period'] === 'month' ? $from->format('F Y') : $from->format('d M').' – '.$to->format('d M Y'));
    $rateText = fn ($r) => $r === null ? '-' : rtrim(rtrim(number_format($r, 1), '0'), '.').'%';
    $rateColor = fn ($r) => $r === null ? 'inherit' : ($r >= 95 ? '#34d399' : ($r >= 80 ? '#f59e0b' : '#ef4444'));
    $delta = function ($now, $prev) {
        if ($now === null || $prev === null) {
            return '';
        }
        $d = round($now - $prev, 1);
        if ($d == 0) {
            return 'sama dengan periode lalu';
        }

        return ($d > 0 ? '▲ naik ' : '▼ turun ').abs($d).' poin dari periode lalu';
    };
@endphp

<section class="mod-card" style="padding:1rem 1.25rem;margin-bottom:1rem;" aria-label="Status">
    <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:.75rem;flex-wrap:wrap;">
        <div>
            <strong>{{ $divisionNames[$status['division']] }} Status</strong>
            <div class="mod-subtitle" style="font-size:.8rem;">{{ $periodLabel }}</div>
        </div>
        <div style="display:flex;gap:.5rem;flex-wrap:wrap;align-items:center;">
            @if(count($divisions) > 1)
                <div class="kd-seg" role="tablist" aria-label="Division">
                    @foreach($divisions as $d)
                        <button type="button" role="tab" aria-selected="{{ $status['division'] === $d ? 'true' : 'false' }}" wire:click="setStatusDivision('{{ $d }}')" class="{{ $status['division'] === $d ? 'on' : '' }}">{{ $divisionNames[$d] }}</button>
                    @endforeach
                </div>
            @endif
            <div class="kd-seg" role="tablist" aria-label="Period">
                @foreach($periodNames as $p => $label)
                    <button type="button" role="tab" aria-selected="{{ $status['period'] === $p ? 'true' : 'false' }}" wire:click="setStatusPeriod('{{ $p }}')" class="{{ $status['period'] === $p ? 'on' : '' }}">{{ $label }}</button>
                @endforeach
            </div>
            <div class="kd-nav">
                <button type="button" wire:click="moveStatus(-1)" aria-label="Previous period">‹</button>
                <button type="button" wire:click="statusToday" style="width:auto;padding:0 .7rem;font-size:.8rem;font-weight:700;">Today</button>
                <button type="button" wire:click="moveStatus(1)" aria-label="Next period">›</button>
            </div>
        </div>
    </div>

    @if($status['division'] === 'cleaning')
        @php $m = $status['main']; @endphp
        <div style="display:grid;gap:.75rem;grid-template-columns:repeat(auto-fit,minmax(min(100%,9rem),1fr));margin:.9rem 0 .4rem;">
            <div><div class="mod-subtitle" style="font-size:.75rem;">Jobs</div><div style="font-size:1.6rem;font-weight:800;">{{ $m['deploy'] }}</div></div>
            <div><div class="mod-subtitle" style="font-size:.75rem;">Closed</div><div style="font-size:1.6rem;font-weight:800;color:#34d399;">{{ $m['closed'] }}</div></div>
            <div><div class="mod-subtitle" style="font-size:.75rem;">Open</div><div style="font-size:1.6rem;font-weight:800;color:{{ $m['open'] ? '#ef4444' : 'inherit' }};">{{ $m['open'] }}</div></div>
            <div>
                <div class="mod-subtitle" style="font-size:.75rem;">Close Rate</div>
                <div style="font-size:1.6rem;font-weight:800;color:{{ $rateColor($m['rate']) }};">{{ $rateText($m['rate']) }}</div>
                <div class="mod-subtitle" style="font-size:.72rem;">{{ $delta($m['rate'], $status['prev']) }}</div>
            </div>
        </div>
        <div class="mod-subtitle" style="font-size:.8rem;">Semua task cleaning AIEC periode ini (Transit, General, GCI, GCE, DCI, DCE, LGT).</div>
    @else
        @if(count($status['docs']) > 2)
            <div class="kd-seg" role="tablist" aria-label="Document" style="margin-top:.9rem;">
                @foreach($status['docs'] as $d)
                    <button type="button" role="tab" aria-selected="{{ $status['doc'] === $d ? 'true' : 'false' }}" wire:click="setStatusDoc('{{ $d }}')" class="{{ $status['doc'] === $d ? 'on' : '' }}">{{ $d === 'ALL' ? 'All' : $d }}</button>
                @endforeach
            </div>
        @endif

        @foreach([
            ['dja', 'DJA', $status['dja'], $status['prev_dja'], 'Pekerjaan dari planner. Open termasuk '.($status['dja']['irr'] ?? 0).' item dengan reason IRR.'],
            ['combined', 'DJA + Unplanned', $status['combined'], $status['prev_combined'], 'DJA ditambah '.($status['combined']['unplanned'] ?? 0).' pekerjaan di luar DJA. Item dengan reason IRR tidak dihitung.'],
        ] as [$key, $title, $n, $prev, $note])
            <div style="margin-top:1rem;" wire:key="st-{{ $key }}">
                <div style="font-weight:700;font-size:.9rem;">{{ $title }}</div>
                <div style="display:grid;gap:.75rem;grid-template-columns:repeat(auto-fit,minmax(min(100%,9rem),1fr));margin:.4rem 0 .3rem;">
                    <div><div class="mod-subtitle" style="font-size:.75rem;">Deploy</div><div style="font-size:1.6rem;font-weight:800;">{{ $n['deploy'] }}</div></div>
                    <div><div class="mod-subtitle" style="font-size:.75rem;">Closed</div><div style="font-size:1.6rem;font-weight:800;color:#34d399;">{{ $n['closed'] }}</div></div>
                    <div><div class="mod-subtitle" style="font-size:.75rem;">Open</div><div style="font-size:1.6rem;font-weight:800;color:{{ $n['open'] ? '#ef4444' : 'inherit' }};">{{ $n['open'] }}</div></div>
                    <div>
                        <div class="mod-subtitle" style="font-size:.75rem;">Close Rate</div>
                        <div style="font-size:1.6rem;font-weight:800;color:{{ $rateColor($n['rate']) }};">{{ $rateText($n['rate']) }}</div>
                        <div class="mod-subtitle" style="font-size:.72rem;">{{ $delta($n['rate'], $prev) }}</div>
                    </div>
                </div>
                <div class="mod-subtitle" style="font-size:.8rem;">{{ $note }}</div>
            </div>
        @endforeach
    @endif

    <div style="display:grid;gap:1rem;grid-template-columns:repeat(auto-fit,minmax(min(100%,22rem),1fr));margin-top:1rem;">
        @foreach($statusCharts as $chart)
            @if(count($chart['labels']))
                <x-kd-chart :config="$chart" />
            @endif
        @endforeach
    </div>

    {{-- the numbers behind the charts --}}
    @php $prefix = $status['division'] === 'cleaning' ? 'JOBS' : 'DJA'; @endphp
    @if(empty($status['by_aoc']) && empty($status['by_station']))
        <div class="mod-subtitle" style="font-size:.8rem;margin-top:1rem;padding:.6rem .8rem;border:1px dashed var(--cbm-border, rgba(148,163,184,.3));border-radius:.5rem;">
            Belum ada {{ $prefix === 'JOBS' ? 'pekerjaan' : 'DJA' }} pada periode ini, jadi rincian per AOC dan per station belum tersedia.
        </div>
    @else
        <div style="display:grid;gap:1rem;grid-template-columns:repeat(auto-fit,minmax(min(100%,20rem),1fr));margin-top:1rem;">
            @foreach(['AOC' => $status['by_aoc'], 'STATION' => $status['by_station']] as $head => $rows)
                <div class="mod-table-wrap" wire:key="st-table-{{ $head }}">
                    <table class="mod-table">
                        <thead><tr><th>{{ $prefix }} PER {{ $head }}</th><th style="text-align:right;">DEPLOY</th><th style="text-align:right;">CLOSED</th><th style="text-align:right;">OPEN</th><th style="text-align:right;">RATE</th></tr></thead>
                        <tbody>
                            @forelse($rows as $name => $r)
                                <tr>
                                    <td><strong>{{ $name }}</strong></td>
                                    <td style="text-align:right;">{{ $r['deploy'] }}</td>
                                    <td style="text-align:right;">{{ $r['closed'] }}</td>
                                    <td style="text-align:right;{{ $r['open'] ? 'color:#ef4444;' : '' }}">{{ $r['open'] }}</td>
                                    <td style="text-align:right;font-weight:700;color:{{ $rateColor($r['rate']) }};">{{ $rateText($r['rate']) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="mod-subtitle" style="font-size:.8rem;text-align:center;">Tidak ada data</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @endforeach
        </div>
    @endif
</section>

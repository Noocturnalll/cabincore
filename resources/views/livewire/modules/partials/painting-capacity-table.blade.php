{{-- Gambar 1: PAINTING CAPACITY (STA | AOC | QTY | 7 Daily Columns) --}}
<div class="mod-card" style="padding: 1.1rem 1.25rem; margin-bottom: 1.25rem;">
    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:.75rem; margin-bottom:.9rem;">
        <div>
            <h3 style="margin:0; font-size:1.15rem; font-weight:900; letter-spacing:.04em; text-transform:uppercase; color:#f4a261;">
                PAINTING CAPACITY
            </h3>
            <div style="font-size:.76rem; color:var(--cbm-text-muted); margin-top:.15rem;">
                Matriks kapasitas &amp; realisasi harian Painting per Station &times; AOC ({{ $matrix['dates'][0]['label'] ?? '' }} &ndash; {{ $matrix['dates'][6]['label'] ?? '' }})
            </div>
        </div>
        <div style="display:flex; align-items:center; gap:.45rem; flex-wrap:wrap;">
            @if(!empty($showWeekControls))
                <button type="button" wire:click="shiftPaintingWeek(-7)" class="mod-action-btn">&larr; 7 Hari</button>
                <input type="date" wire:model.live="paintingWeekStart" class="cbm-input-control" style="font-size:.78rem; padding:.32rem .55rem;">
                <button type="button" wire:click="shiftPaintingWeek(7)" class="mod-action-btn">7 Hari &rarr;</button>
            @endif
            <a href="{{ route('master.capacity-config', ['div' => 'painting']) }}" wire:navigate class="mod-action-btn">
                Atur Master Capacity Painting
            </a>
        </div>
    </div>

    <div style="overflow-x:auto;">
        <table style="width:100%; border-collapse:collapse; font-size:.86rem; text-align:center; font-variant-numeric:tabular-nums; background:#1c1d22; color:#f3f4f6;">
            <thead>
                <tr>
                    <th style="border:1px solid #9ca3af; padding:.6rem .75rem; font-weight:800; background:#25272e; color:#ffffff; min-width:72px;">STA</th>
                    <th style="border:1px solid #9ca3af; padding:.6rem .75rem; font-weight:800; background:#25272e; color:#ffffff; min-width:68px;">AOC</th>
                    <th style="border:1px solid #9ca3af; padding:.6rem .75rem; font-weight:800; background:#25272e; color:#ffffff; min-width:68px;">QTY</th>
                    @foreach($matrix['dates'] as $d)
                        <th style="border:1px solid #9ca3af; padding:.5rem .65rem; font-weight:800; background:#25272e; color:#ffffff; min-width:86px; line-height:1.25;">
                            {{ $d['label'] }}
                        </th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse($matrix['groups'] as $group)
                    @php $rowCount = count($group['rows']); @endphp
                    @foreach($group['rows'] as $idx => $row)
                        <tr>
                            @if($idx === 0)
                                <td rowspan="{{ $rowCount }}" style="border:1px solid #9ca3af; padding:.5rem .7rem; font-weight:800; vertical-align:middle; background:#1f2128; color:#ffffff;">
                                    {{ $group['station'] }}
                                </td>
                            @endif
                            <td style="border:1px solid #9ca3af; padding:.45rem .65rem; font-weight:700; color:#f3f4f6;">
                                {{ $row['aoc'] }}
                            </td>
                            @if($group['shared_qty'])
                                @if($idx === 0)
                                    <td rowspan="{{ $rowCount }}" style="border:1px solid #9ca3af; padding:.45rem .65rem; font-weight:800; vertical-align:middle; color:#ffffff;">
                                        {{ $group['station_qty'] }}
                                    </td>
                                @endif
                            @else
                                <td style="border:1px solid #9ca3af; padding:.45rem .65rem; font-weight:800; color:#ffffff;">
                                    {{ $row['qty'] }}
                                </td>
                            @endif

                            @foreach($matrix['dates'] as $d)
                                @php $val = $row['counts'][$d['date']] ?? null; @endphp
                                <td style="border:1px solid #9ca3af; padding:.45rem .65rem; font-weight:{{ ($val !== null && $val > 0) ? '800' : '500' }}; color:{{ ($val !== null && $val > 0) ? '#ffffff' : '#9ca3af' }};">
                                    {{ $val === null ? '' : $val }}
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                @empty
                    <tr>
                        <td colspan="10" style="border:1px solid #9ca3af; padding:1.5rem; color:#9ca3af;">
                            Belum ada data Master Painting Capacity. Klik "Atur Master Painting" untuk menambahkan.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

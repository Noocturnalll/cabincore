{{-- Gambar 3: DCIE REPORT <DATE> (AIEC Daily Capacity & Meeting Table) --}}
<div class="mod-card" style="padding: 1.1rem 1.25rem; margin-bottom: 1.25rem;">
    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:.75rem; margin-bottom:.85rem;">
        <div>
            <h3 style="margin:0; font-size:1rem; font-weight:800; color:var(--cbm-text);">
                DCIE Report &mdash; Tampilan Meeting AIEC
            </h3>
            <div style="font-size:.76rem; color:var(--cbm-text-muted); margin-top:.15rem;">
                Ringkasan harian DCI, DCE, Total, Capacity, persentase capaian (ACHV DCIE), dan Remarks per station.
            </div>
        </div>
        <div style="display:flex; gap:.45rem; flex-wrap:wrap; align-items:center;">
            <a href="{{ route('master.capacity-config', ['div' => 'aiec']) }}" wire:navigate class="mod-action-btn">
                Atur Master Capacity AIEC
            </a>
        </div>
    </div>

    <div style="overflow-x:auto;">
        <table style="width:100%; border-collapse:collapse; font-size:.86rem; text-align:center; font-variant-numeric:tabular-nums; border:1px solid #d1d5db;">
            <thead>
                <tr>
                    <th colspan="7" style="background:#7f7f7f; color:#ffffff; font-weight:900; font-size:1rem; letter-spacing:.03em; padding:.6rem .75rem; border:1px solid #d1d5db;">
                        DCIE REPORT {{ $dcie['title_date'] }}
                    </th>
                </tr>
                <tr>
                    <th style="background:#7f7f7f; color:#ffffff; font-weight:800; padding:.5rem .65rem; border:1px solid #d1d5db; min-width:85px;">STA</th>
                    <th style="background:#7f7f7f; color:#ffffff; font-weight:800; padding:.5rem .65rem; border:1px solid #d1d5db; min-width:70px;">DCI</th>
                    <th style="background:#7f7f7f; color:#ffffff; font-weight:800; padding:.5rem .65rem; border:1px solid #d1d5db; min-width:70px;">DCE</th>
                    <th style="background:#ffff00; color:#111827; font-weight:900; padding:.5rem .65rem; border:1px solid #d1d5db; min-width:80px;">TOTAL</th>
                    <th style="background:#7f7f7f; color:#ffffff; font-weight:800; padding:.5rem .65rem; border:1px solid #d1d5db; min-width:95px;">CAPACITY</th>
                    <th style="background:#7f7f7f; color:#ffffff; font-weight:800; padding:.5rem .65rem; border:1px solid #d1d5db; min-width:110px;">ACHV DCIE</th>
                    <th style="background:#7f7f7f; color:#ffffff; font-weight:800; padding:.5rem .75rem; border:1px solid #d1d5db; min-width:260px;">REMARKS</th>
                </tr>
            </thead>
            <tbody>
                @forelse($dcie['rows'] as $row)
                    @php
                        $isAchieved = $row['status'] === 'achieved';
                        $isNotAchieved = $row['status'] === 'not_achieved';
                        $statusBg = $isAchieved ? '#a9d08e' : ($isNotAchieved ? '#e06666' : '#000000');
                        $statusColor = ($isAchieved || $isNotAchieved) ? '#111827' : '#ffffff';
                    @endphp
                    <tr>
                        <td style="background:#000000; color:#ffffff; font-weight:800; padding:.42rem .65rem; border:1px solid #d1d5db;">
                            {{ $row['station'] }}
                        </td>
                        <td style="background:#000000; color:#ffffff; font-weight:600; padding:.42rem .65rem; border:1px solid #d1d5db;">
                            {{ $row['dci'] }}
                        </td>
                        <td style="background:#000000; color:#ffffff; font-weight:600; padding:.42rem .65rem; border:1px solid #d1d5db;">
                            {{ $row['dce'] }}
                        </td>
                        <td style="background:#000000; color:#ffffff; font-weight:700; padding:.42rem .65rem; border:1px solid #d1d5db;">
                            {{ $row['total'] }}
                        </td>
                        <td style="background:#000000; color:#ffffff; font-weight:600; padding:.42rem .65rem; border:1px solid #d1d5db;">
                            {{ $row['capacity'] }}
                        </td>
                        <td style="background:{{ $statusBg }}; color:{{ $statusColor }}; font-weight:700; padding:.42rem .65rem; border:1px solid #d1d5db;">
                            {{ $row['achv_pct'] === null ? '-' : number_format($row['achv_pct'], 2).'%' }}
                        </td>
                        <td style="background:{{ $statusBg }}; color:{{ $statusColor }}; font-weight:700; padding:.42rem .75rem; border:1px solid #d1d5db;">
                            <div style="display:flex; align-items:center; justify-content:space-between; gap:.5rem;">
                                <span style="flex:1; text-align:center;">{{ $row['remarks'] }}</span>
                                @if(!empty($allowRemarkEdit))
                                    <button
                                        type="button"
                                        wire:click="openDcieRemarkModal('{{ $row['station'] }}', '{{ addslashes($row['remarks']) }}')"
                                        title="Edit Remarks {{ $row['station'] }}"
                                        style="background:rgba(0,0,0,.18); color:{{ $statusColor }}; border:1px solid rgba(0,0,0,.22); border-radius:4px; padding:.1rem .4rem; font-size:.7rem; font-weight:700; cursor:pointer; flex-shrink:0;"
                                    >
                                        Edit
                                    </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" style="background:#1c1d22; color:#9ca3af; padding:1.5rem; border:1px solid #d1d5db;">
                            Belum ada data Master Capacity AIEC. Klik "Atur Master Capacity AIEC" untuk menambahkan.
                        </td>
                    </tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr>
                    <td style="background:#2f75b5; color:#ffffff; font-weight:900; padding:.55rem .65rem; border:1px solid #d1d5db; line-height:1.15;">
                        GRAND<br>TOTAL
                    </td>
                    <td style="background:#2f75b5; color:#ffffff; font-weight:900; font-style:italic; padding:.55rem .65rem; border:1px solid #d1d5db; font-size:.95rem;">
                        {{ $dcie['grand_total']['dci'] }}
                    </td>
                    <td style="background:#2f75b5; color:#ffffff; font-weight:900; font-style:italic; padding:.55rem .65rem; border:1px solid #d1d5db; font-size:.95rem;">
                        {{ $dcie['grand_total']['dce'] }}
                    </td>
                    <td style="background:#2f75b5; color:#ffffff; font-weight:900; font-style:italic; padding:.55rem .65rem; border:1px solid #d1d5db; font-size:.95rem;">
                        {{ $dcie['grand_total']['total'] }}
                    </td>
                    <td style="background:#2f75b5; color:#ffffff; font-weight:900; font-style:italic; padding:.55rem .65rem; border:1px solid #d1d5db; font-size:.95rem;">
                        {{ $dcie['grand_total']['capacity'] }}
                    </td>
                    <td style="background:#2f75b5; color:#ffffff; font-weight:900; font-style:italic; padding:.55rem .65rem; border:1px solid #d1d5db; font-size:.95rem;">
                        {{ number_format($dcie['grand_total']['achv_pct'], 2) }}%
                    </td>
                    <td style="background:#2f75b5; color:#ffffff; font-weight:700; padding:.55rem .75rem; border:1px solid #d1d5db;"></td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>

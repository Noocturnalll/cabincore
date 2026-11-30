{{-- Gambar 2: PLAN PPO & ACTUAL PPO (Weekly Meeting Tables) --}}
<div class="mod-card" style="padding: 1.15rem 1.25rem; margin-bottom: 1.25rem;">
    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:.75rem; margin-bottom:1rem;">
        <div>
            <h3 style="margin:0; font-size:1.1rem; font-weight:900; letter-spacing:.04em; text-transform:uppercase; color:#f4a261;">
                PLAN PPO &amp; ACTUAL PPO ({{ $recap['week_label'] }})
            </h3>
            <div style="font-size:.76rem; color:var(--cbm-text-muted); margin-top:.15rem;">
                Rekap jadwal rencana vs realisasi PPO per AOC ({{ $recap['dates'][0]['label'] ?? '' }} &ndash; {{ $recap['dates'][6]['label'] ?? '' }})
            </div>
        </div>
        @if(!empty($showWeekControls))
            <div style="display:flex; align-items:center; gap:.45rem; flex-wrap:wrap;">
                <button type="button" wire:click="shiftMeetingWeek(-7)" class="mod-action-btn">&larr; 7 Hari</button>
                <input type="date" wire:model.live="meetingWeekStart" class="cbm-input-control" style="font-size:.78rem; padding:.32rem .55rem;">
                <button type="button" wire:click="shiftMeetingWeek(7)" class="mod-action-btn">7 Hari &rarr;</button>
            </div>
        @endif
    </div>

    {{-- PLAN PPO --}}
    <div style="margin-bottom: 1.35rem;">
        <div style="font-size:1rem; font-weight:900; letter-spacing:.05em; text-transform:uppercase; color:#f4a261; margin-bottom:.45rem;">
            PLAN PPO
        </div>
        <div style="overflow-x:auto;">
            <table style="width:100%; border-collapse:collapse; font-size:.84rem; text-align:center; background:#1c1d22; color:#f3f4f6;">
                <thead>
                    <tr>
                        <th rowspan="2" style="border:1px solid #9ca3af; padding:.5rem .7rem; font-weight:800; background:#25272e; color:#ffffff; min-width:66px; vertical-align:middle;">DATE</th>
                        <th colspan="7" style="border:1px solid #9ca3af; padding:.5rem .7rem; font-weight:900; letter-spacing:.04em; background:#25272e; color:#ffffff;">
                            PLAN {{ $recap['week_label'] }}
                        </th>
                    </tr>
                    <tr>
                        @foreach($recap['dates'] as $d)
                            <th style="border:1px solid #9ca3af; padding:.42rem .55rem; font-weight:700; background:#25272e; color:#e5e7eb; min-width:96px; font-size:.78rem;">
                                {{ $d['label'] }}
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach($recap['aocs'] as $aoc)
                        <tr>
                            <td style="border:1px solid #9ca3af; padding:.5rem .65rem; font-weight:800; background:#1f2128; color:#ffffff;">
                                {{ $aoc }}
                            </td>
                            @foreach($recap['dates'] as $d)
                                @php $regs = $recap['plan'][$aoc][$d['date']] ?? []; @endphp
                                <td style="border:1px solid #9ca3af; padding:.5rem .55rem; font-weight:700; color:#ffffff; line-height:1.35;">
                                    {{ implode(' ', $regs) }}
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- ACTUAL PPO --}}
    <div>
        <div style="font-size:1rem; font-weight:900; letter-spacing:.05em; text-transform:uppercase; color:#f4a261; margin-bottom:.45rem;">
            ACTUAL PPO
        </div>
        <div style="overflow-x:auto;">
            <table style="width:100%; border-collapse:collapse; font-size:.84rem; text-align:center; background:#1c1d22; color:#f3f4f6;">
                <thead>
                    <tr>
                        <th rowspan="2" style="border:1px solid #9ca3af; padding:.5rem .7rem; font-weight:800; background:#25272e; color:#ffffff; min-width:66px; vertical-align:middle;">DATE</th>
                        <th colspan="7" style="border:1px solid #9ca3af; padding:.5rem .7rem; font-weight:900; letter-spacing:.04em; background:#25272e; color:#ffffff;">
                            ACTUAL {{ $recap['week_label'] }}
                        </th>
                    </tr>
                    <tr>
                        @foreach($recap['dates'] as $d)
                            <th style="border:1px solid #9ca3af; padding:.42rem .55rem; font-weight:700; background:#25272e; color:#e5e7eb; min-width:96px; font-size:.78rem;">
                                {{ $d['label'] }}
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach($recap['aocs'] as $aoc)
                        <tr>
                            <td style="border:1px solid #9ca3af; padding:.5rem .65rem; font-weight:800; background:#1f2128; color:#ffffff;">
                                {{ $aoc }}
                            </td>
                            @foreach($recap['dates'] as $d)
                                @php
                                    $actRegs = $recap['actual'][$aoc][$d['date']] ?? [];
                                    $planRegs = $recap['plan'][$aoc][$d['date']] ?? [];
                                    $cellText = $actRegs !== []
                                        ? implode(' ', $actRegs)
                                        : ((! $d['is_future'] && $planRegs !== []) ? '-' : '');
                                @endphp
                                <td style="border:1px solid #9ca3af; padding:.5rem .55rem; font-weight:700; color:{{ $actRegs !== [] ? '#ffffff' : '#9ca3af' }}; line-height:1.35;">
                                    {{ $cellText }}
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- Compact Quick-Reference Card: Logged-in Korhub's Own STAs Reporting Status (Green = Reported, Red = Missing) --}}
@if(!empty($korhubReportingCard['groups']))
    @php
        $khCard = $korhubReportingCard;
        $korhubTitle = collect($khCard['groups'])->pluck('korhub')->implode(' + ');
        $dateFormatted = \Carbon\Carbon::parse($khCard['date'] ?? now()->toDateString())->locale('id')->isoFormat('D MMM YYYY');
        $allHandledStations = collect($khCard['groups'])
            ->flatMap(fn (array $g) => collect($g['stations'])->map(fn (array $s) => $s + ['korhub' => $g['korhub']]))
            ->unique('code')
            ->values();
    @endphp
    <section class="mod-card" style="padding: 0.72rem 1rem; margin-bottom: 0.9rem; background: var(--cbm-card-bg); border: 1px solid var(--cbm-card-border); border-radius: 0.85rem;" aria-label="Status Input Laporan Harian STA">
        <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.65rem; flex-wrap: wrap; margin-bottom: 0.55rem;">
            <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                <strong style="font-size: 0.82rem; color: var(--cbm-text); letter-spacing: 0.01em;">
                    Status Input Laporan STA &bull; {{ $korhubTitle }}
                </strong>
                <span style="font-size: 0.72rem; color: var(--cbm-text-muted); font-weight: 600;">
                    ({{ $dateFormatted }})
                </span>
                <span style="display: inline-flex; align-items: center; gap: 0.3rem; font-size: 0.7rem; font-weight: 800; padding: 0.14rem 0.5rem; border-radius: 999px; background: rgba(16, 185, 129, 0.14); color: #10b981; border: 1px solid rgba(16, 185, 129, 0.32);">
                    <span style="width: 6px; height: 6px; border-radius: 999px; background: #10b981; display: inline-block;"></span>
                    {{ $khCard['reported_count'] }}/{{ $khCard['total_stations'] }} Sudah Input
                </span>
                @if(($khCard['missing_count'] ?? 0) > 0)
                    <span style="display: inline-flex; align-items: center; gap: 0.3rem; font-size: 0.7rem; font-weight: 800; padding: 0.14rem 0.5rem; border-radius: 999px; background: rgba(239, 68, 68, 0.14); color: #ef4444; border: 1px solid rgba(239, 68, 68, 0.32);">
                        <span style="width: 6px; height: 6px; border-radius: 999px; background: #ef4444; display: inline-block;"></span>
                        {{ $khCard['missing_count'] }} Belum Input
                    </span>
                @endif
            </div>

            <div style="display: flex; align-items: center; gap: 0.6rem; flex-wrap: wrap;">
                <span style="display: inline-flex; align-items: center; gap: 0.28rem; font-size: 0.68rem; color: var(--cbm-text-muted); font-weight: 600;">
                    <span style="width: 8px; height: 8px; border-radius: 2px; background: #10b981; display: inline-block;"></span> Hijau = Sudah Input
                </span>
                <span style="display: inline-flex; align-items: center; gap: 0.28rem; font-size: 0.68rem; color: var(--cbm-text-muted); font-weight: 600;">
                    <span style="width: 8px; height: 8px; border-radius: 2px; background: #ef4444; display: inline-block;"></span> Merah = Belum Input
                </span>
                @if(\Illuminate\Support\Facades\Route::has('modules.reporting'))
                    <a href="{{ route('modules.reporting') }}" wire:navigate class="mod-btn-outline" style="font-size: 0.7rem; padding: 0.2rem 0.55rem; text-decoration: none;">
                        + Input Reporting
                    </a>
                @endif
            </div>
        </div>

        {{-- Compact Single-Row STA Badges for Only the Handled STAs --}}
        <div style="display: flex; align-items: center; gap: 0.42rem; flex-wrap: wrap;">
            @foreach($allHandledStations as $sta)
                @php
                    $ok = $sta['has_data'];
                    $bg = $ok ? 'rgba(16, 185, 129, 0.16)' : 'rgba(239, 68, 68, 0.16)';
                    $border = $ok ? 'rgba(16, 185, 129, 0.48)' : 'rgba(239, 68, 68, 0.48)';
                    $color = $ok ? '#10b981' : '#ef4444';
                @endphp
                <span
                    title="{{ $sta['korhub'] }} • {{ $sta['code'] }} — {{ $sta['summary'] }}"
                    style="display: inline-flex; align-items: center; gap: 0.35rem; padding: 0.28rem 0.65rem; border-radius: 0.5rem; font-size: 0.76rem; font-weight: 800; background: {{ $bg }}; border: 1px solid {{ $border }}; color: {{ $color }};"
                >
                    <span style="width: 7px; height: 7px; border-radius: 999px; background: {{ $color }}; display: inline-block;"></span>
                    <span>{{ $sta['code'] }}</span>
                    @if($ok)
                        <span style="font-size: 0.66rem; font-weight: 700; opacity: 0.9;">({{ $sta['total_records'] }})</span>
                    @endif
                </span>
            @endforeach
        </div>
    </section>
@elseif(!empty($nationalReportingOverview['stations']))
    @php
        $natCard = $nationalReportingOverview;
        $natDateFormatted = \Carbon\Carbon::parse($natCard['date'] ?? now()->toDateString())->locale('id')->isoFormat('D MMM YYYY');
    @endphp
    <section class="mod-card" style="padding: 0.72rem 1rem; margin-bottom: 0.9rem; background: var(--cbm-card-bg); border: 1px solid var(--cbm-card-border); border-radius: 0.85rem;" aria-label="Status Input Laporan Harian STA Nasional">
        <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.65rem; flex-wrap: wrap; margin-bottom: 0.55rem;">
            <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                <strong style="font-size: 0.82rem; color: var(--cbm-text); letter-spacing: 0.01em;">
                    Status Input Laporan STA &bull; Nasional
                </strong>
                <span style="font-size: 0.72rem; color: var(--cbm-text-muted); font-weight: 600;">
                    ({{ $natDateFormatted }})
                </span>
                <span style="display: inline-flex; align-items: center; gap: 0.3rem; font-size: 0.7rem; font-weight: 800; padding: 0.14rem 0.5rem; border-radius: 999px; background: rgba(16, 185, 129, 0.14); color: #10b981; border: 1px solid rgba(16, 185, 129, 0.32);">
                    <span style="width: 6px; height: 6px; border-radius: 999px; background: #10b981; display: inline-block;"></span>
                    {{ $natCard['reported_count'] }}/{{ $natCard['total_stations'] }} Sudah Input
                </span>
                @if(($natCard['missing_count'] ?? 0) > 0)
                    <span style="display: inline-flex; align-items: center; gap: 0.3rem; font-size: 0.7rem; font-weight: 800; padding: 0.14rem 0.5rem; border-radius: 999px; background: rgba(239, 68, 68, 0.14); color: #ef4444; border: 1px solid rgba(239, 68, 68, 0.32);">
                        <span style="width: 6px; height: 6px; border-radius: 999px; background: #ef4444; display: inline-block;"></span>
                        {{ $natCard['missing_count'] }} Belum Input
                    </span>
                @endif
            </div>

            <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                @if(\Illuminate\Support\Facades\Route::has('reports.compliance-quality'))
                    <a href="{{ route('reports.compliance-quality') }}" wire:navigate class="mod-btn-outline" style="font-size: 0.7rem; padding: 0.2rem 0.55rem; text-decoration: none;">
                        Compliance Analytics
                    </a>
                @endif
                @if(\Illuminate\Support\Facades\Route::has('modules.reporting'))
                    <a href="{{ route('modules.reporting') }}" wire:navigate class="mod-btn-outline" style="font-size: 0.7rem; padding: 0.2rem 0.55rem; text-decoration: none;">
                        + Input Reporting
                    </a>
                @endif
            </div>
        </div>

        <div style="display: flex; align-items: center; gap: 0.38rem; flex-wrap: wrap;">
            @foreach($natCard['stations'] as $sta)
                @php
                    $ok = $sta['has_data'];
                    $bg = $ok ? 'rgba(16, 185, 129, 0.14)' : 'rgba(239, 68, 68, 0.14)';
                    $border = $ok ? 'rgba(16, 185, 129, 0.42)' : 'rgba(239, 68, 68, 0.42)';
                    $color = $ok ? '#10b981' : '#ef4444';
                @endphp
                <span
                    title="{{ $sta['korhub'] }} • {{ $sta['code'] }} — {{ $sta['summary'] }}"
                    style="display: inline-flex; align-items: center; gap: 0.3rem; padding: 0.24rem 0.55rem; border-radius: 0.45rem; font-size: 0.72rem; font-weight: 800; background: {{ $bg }}; border: 1px solid {{ $border }}; color: {{ $color }};"
                >
                    <span style="width: 6px; height: 6px; border-radius: 999px; background: {{ $color }}; display: inline-block;"></span>
                    <span>{{ $sta['code'] }}</span>
                    @if($ok)
                        <span style="font-size: 0.64rem; font-weight: 700; opacity: 0.9;">({{ $sta['total_records'] }})</span>
                    @endif
                </span>
            @endforeach
        </div>
    </section>
@endif

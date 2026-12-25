@php
    $pnKey = strtoupper(trim((string) ($partNumber ?? '')));
    $isBlankPn = $pnKey === '' || in_array($pnKey, ['-', 'N/A', 'NA', 'NIL', 'NONE'], true);
    $stockInfo = ! $isBlankPn ? ($imsStockMap[$pnKey] ?? null) : null;
    $canOpenIms = \Illuminate\Support\Facades\Route::has('ims.catalog')
        && auth()->check()
        && \App\Services\Auth\ModulePermissionService::canView(auth()->user(), 'ims');
@endphp

@if(! $isBlankPn)
    @if($stockInfo !== null && $stockInfo['is_available'])
        @php
            $qtyFormatted = fmod($stockInfo['total_qty'], 1.0) === 0.0
                ? number_format($stockInfo['total_qty'], 0)
                : rtrim(rtrim(number_format($stockInfo['total_qty'], 2, '.', ''), '0'), '.');
            $locTooltip = collect($stockInfo['locations'])
                ->map(fn (array $loc): string => $loc['station'].' · '.$loc['location'].': '.(fmod($loc['qty'], 1.0) === 0.0 ? number_format($loc['qty'], 0) : $loc['qty']))
                ->implode(' | ');
        @endphp
        <div style="margin-top:2px;">
            @if($canOpenIms)
                <a href="{{ route('ims.catalog') }}"
                   wire:navigate
                   title="Stok IMS tersedia — {{ $locTooltip }}"
                   style="display:inline-flex;align-items:center;gap:.25rem;padding:.1rem .4rem;border-radius:4px;font-size:.66rem;font-weight:800;background:rgba(16,185,129,0.14);color:#10b981;border:1px solid rgba(16,185,129,0.34);text-decoration:none;white-space:nowrap;">
                    IMS: {{ $qtyFormatted }} {{ $stockInfo['unit'] }}
                </a>
            @else
                <span title="Stok IMS tersedia — {{ $locTooltip }}"
                      style="display:inline-flex;align-items:center;gap:.25rem;padding:.1rem .4rem;border-radius:4px;font-size:.66rem;font-weight:800;background:rgba(16,185,129,0.14);color:#10b981;border:1px solid rgba(16,185,129,0.34);white-space:nowrap;">
                    IMS: {{ $qtyFormatted }} {{ $stockInfo['unit'] }}
                </span>
            @endif
        </div>
    @elseif($stockInfo !== null)
        <div style="margin-top:2px;">
            <span title="Terdaftar di IMS, saldo saat ini 0"
                  style="display:inline-flex;align-items:center;gap:.25rem;padding:.1rem .4rem;border-radius:4px;font-size:.66rem;font-weight:800;background:rgba(239,68,68,0.12);color:#ef4444;border:1px solid rgba(239,68,68,0.32);white-space:nowrap;">
                IMS: Habis (0)
            </span>
        </div>
    @else
        <div style="margin-top:2px;">
            <span style="font-size:.65rem;color:var(--cbm-text-muted);white-space:nowrap;">IMS: Belum terdaftar</span>
        </div>
    @endif
@endif

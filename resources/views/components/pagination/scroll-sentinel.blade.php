@if (isset($paginator) && $paginator->hasPages())
    @php
        $loaded = (int) ($paginator->lastItem() ?? $paginator->count());
        $total = (int) $paginator->total();
        $pageName = $paginator->getPageName();
        $atSafetyCap = $paginator->perPage() >= \App\Support\ScrollPaginator::MAX_ROWS && $loaded < $total;
    @endphp
    @if ($loaded < $total && ! $atSafetyCap)
        <div
            class="cbm-scroll-sentinel"
            data-cbm-scroll-sentinel
            data-page-name="{{ $pageName }}"
            data-loaded="{{ $loaded }}"
            data-total="{{ $total }}"
            wire:key="cbm-scroll-{{ $pageName }}-{{ $loaded }}-{{ $total }}"
        >
            <span class="cbm-scroll-status">
                Menampilkan {{ number_format($loaded) }} dari {{ number_format($total) }} data
            </span>
            <span class="cbm-scroll-loading" aria-live="polite">
                <span class="cbm-scroll-spinner" aria-hidden="true"></span>
                Memuat data lainnya...
            </span>
            <button
                type="button"
                class="cbm-scroll-btn"
                onclick="window.cbmTriggerScrollLoad(this)"
            >
                Muat data lainnya
            </button>
        </div>
    @elseif ($atSafetyCap)
        <div class="cbm-scroll-sentinel cbm-scroll-cap">
            Menampilkan {{ number_format($loaded) }} data teratas dari {{ number_format($total) }} &mdash; gunakan pencarian atau filter untuk melihat data lainnya
        </div>
    @endif
@endif

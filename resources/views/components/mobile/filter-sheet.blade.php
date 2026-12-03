@props([
    'title' => 'Filter Data',
    'count' => 0,
    'resetAction' => null,
    'hasReset' => false,
    'applyLabel' => 'Terapkan Filter',
    'closeLabel' => 'Tutup filter',
])

<div
    class="mcard-sheet-backdrop"
    :class="{ 'is-open': filterSheetOpen }"
    @click="filterSheetOpen = false"
    aria-hidden="true"
></div>

<div
    {{ $attributes->class(['mcard-sheet']) }}
    :class="{ 'is-open': filterSheetOpen }"
    role="dialog"
    aria-modal="true"
    aria-label="{{ $title }}"
>
    <div class="mcard-sheet-header">
        <div class="mcard-sheet-handle" aria-hidden="true"></div>
        <div class="mcard-sheet-head-row">
            <div class="mcard-sheet-title">
                <span>{{ $title }}</span>
                @if((int) $count > 0)
                    <span class="mcard-filter-badge">{{ (int) $count }}</span>
                @endif
            </div>
            <button type="button" class="mcard-sheet-close" @click="filterSheetOpen = false" aria-label="{{ $closeLabel }}">&times;</button>
        </div>
    </div>

    <div class="mcard-sheet-body">
        {{ $slot }}
    </div>

    <div class="mcard-sheet-footer">
        @if($resetAction && $hasReset)
            <button
                type="button"
                wire:click="{{ $resetAction }}"
                @click="filterSheetOpen = false"
                class="mcard-sheet-reset"
            >
                Reset
            </button>
        @endif
        <button
            type="button"
            @click="filterSheetOpen = false"
            class="mcard-sheet-apply"
        >
            {{ $applyLabel }}
        </button>
    </div>
</div>

@props([
    'count' => 0,
    'label' => 'Filter',
])

<button
    type="button"
    {{ $attributes->class(['mcard-filter-btn', 'has-active' => (int) $count > 0]) }}
    @click="filterSheetOpen = true"
    :aria-expanded="filterSheetOpen.toString()"
    aria-label="{{ $label }}"
>
    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
        <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 6h9.75M10.5 6a1.5 1.5 0 11-3 0m3 0a1.5 1.5 0 10-3 0M3.75 6H7.5m3 12h9.75m-9.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-3.75 0H7.5m9-6h3.75m-3.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-9.75 0h9.75" />
    </svg>
    <span>{{ $label }}</span>
    @if((int) $count > 0)
        <span class="mcard-filter-badge">{{ (int) $count }}</span>
    @endif
</button>

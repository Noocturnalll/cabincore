@props([
    'tone' => null,
    'defaultOpen' => false,
    'collapsible' => true,
])

@php
    $toneClass = match ($tone) {
        'danger', 'expired', 'critical' => 'mcard-tone-danger',
        'warn', 'warning', 'attention', 'pending' => 'mcard-tone-warn',
        'info', 'early', 'early_notice' => 'mcard-tone-info',
        'ok', 'safe', 'approved', 'success' => 'mcard-tone-ok',
        default => '',
    };
@endphp

<article
    {{ $attributes->class(['mcard', $toneClass]) }}
    x-data="{ open: @js((bool) $defaultOpen) }"
    :class="{ 'is-open': open }"
>
    <div
        class="mcard-head"
        @if($collapsible)
            role="button"
            tabindex="0"
            :aria-expanded="open.toString()"
            @click="open = !open"
            @keydown.enter.prevent="open = !open"
            @keydown.space.prevent="open = !open"
        @endif
    >
        <div class="mcard-head-top">
            @isset($leading)
                <div class="mcard-leading" @click.stop>
                    {{ $leading }}
                </div>
            @endisset

            <div class="mcard-head-main">
                @isset($eyebrow)
                    <div class="mcard-eyebrow">{{ $eyebrow }}</div>
                @endisset

                @isset($title)
                    <div class="mcard-title">{{ $title }}</div>
                @endisset

                @isset($subtitle)
                    <div class="mcard-sub">{{ $subtitle }}</div>
                @endisset
            </div>

            <div class="mcard-head-right">
                @isset($badge)
                    <div>{{ $badge }}</div>
                @endisset

                @if($collapsible)
                    <span class="mcard-chevron" aria-hidden="true">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.4" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" />
                        </svg>
                    </span>
                @endif
            </div>
        </div>

        @isset($summary)
            <div class="mcard-summary-grid">
                {{ $summary }}
            </div>
        @endisset
    </div>

    @isset($quickActions)
        <div class="mcard-quick-actions">
            {{ $quickActions }}
        </div>
    @endisset

    @if($collapsible)
        <div class="mcard-body" x-show="open" x-cloak x-transition.opacity.duration.150ms>
            {{ $slot }}

            @isset($actions)
                <div class="mcard-actions">
                    {{ $actions }}
                </div>
            @endisset
        </div>
    @elseif(trim($slot) !== '' || isset($actions))
        <div class="mcard-body">
            {{ $slot }}

            @isset($actions)
                <div class="mcard-actions">
                    {{ $actions }}
                </div>
            @endisset
        </div>
    @endif
</article>

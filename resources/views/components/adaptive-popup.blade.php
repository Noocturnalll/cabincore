@props(['title' => 'Detail', 'maxWidth' => 380, 'clickPins' => true])

<div
    x-data="cbmAdaptivePopup({ maxWidth: {{ (int) $maxWidth }}, clickPins: {{ $clickPins ? 'true' : 'false' }} })"
    {{ $attributes->merge(['style' => 'position: relative;']) }}
    @mouseenter="onEnter()"
    @mouseleave="onLeave()"
    @keydown.escape.window="close()"
>
    <div x-ref="trigger" @click="onTap($event)">
        {{ $trigger }}
    </div>

    <template x-teleport="body">
        <div>
            <div
                x-show="open && isMobileSheet"
                x-cloak
                x-transition.opacity.duration.150ms
                class="cbm-apop-backdrop"
                @click="close()"
                aria-hidden="true"
            ></div>
            <div
                x-show="open"
                x-cloak
                role="dialog"
                aria-label="{{ $title }}"
                class="cbm-apop-card"
                :class="{ 'is-mobile-sheet': isMobileSheet }"
                :style="popStyle"
                @mouseenter="onPanelEnter()"
                @mouseleave="onPanelLeave()"
                @click.outside="close()"
                @keydown.escape.window="close()"
            >
                <div class="cbm-apop-head">
                    @if(isset($header))
                        {{ $header }}
                    @else
                        <span>{{ $title }}</span>
                    @endif
                    <button type="button" class="cbm-apop-close" x-show="isMobileSheet || pinned" @click="close()" aria-label="Tutup">&times;</button>
                </div>
                <div class="cbm-apop-body" style="white-space: normal;">
                    {{ $slot }}
                </div>
                @if(isset($footer))
                    <div class="cbm-apop-foot">
                        {{ $footer }}
                    </div>
                @endif
            </div>
        </div>
    </template>
</div>

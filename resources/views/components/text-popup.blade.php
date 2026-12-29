@props(['text', 'title' => 'Detail', 'maxWidth' => '165px'])

@if(!empty(trim((string) $text)))
<div
    x-data="cbmAdaptivePopup({ maxWidth: 380, clickPins: true })"
    style="position: relative; max-width: {{ $maxWidth }};"
    @mouseenter="onEnter()"
    @mouseleave="onLeave()"
    @keydown.escape.window="close()"
>
    <div
        x-ref="trigger"
        @click="onTap($event)"
        style="white-space: nowrap; overflow: hidden; text-overflow: ellipsis; cursor: pointer; color: inherit;"
    >
        {{ $text }}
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
                    <span>{{ $title }}</span>
                    <button type="button" class="cbm-apop-close" x-show="isMobileSheet || pinned" @click="close()" aria-label="Tutup">&times;</button>
                </div>
                <div class="cbm-apop-body">{{ trim((string) $text) }}</div>
            </div>
        </div>
    </template>
</div>
@endif

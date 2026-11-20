@props([
    'rows' => 5,
    'cards' => 0,
])

<div {{ $attributes->merge(['class' => 'cbm-skel-table']) }} aria-hidden="true">
    @if($cards > 0)
        <div class="cbm-skel-grid" style="margin: 0 0 .75rem;">
            @for($i = 0; $i < $cards; $i++)
                <div class="cbm-skel-card">
                    <div class="cbm-skel" style="width: 45%; height: .7rem;"></div>
                    <div class="cbm-skel" style="width: 65%; height: 1.65rem;"></div>
                    <div class="cbm-skel" style="width: 80%; height: .65rem;"></div>
                </div>
            @endfor
        </div>
    @endif

    @for($r = 0; $r < $rows; $r++)
        <div class="cbm-skel-row">
            <div class="cbm-skel" style="height: .95rem; width: 85%;"></div>
            <div class="cbm-skel" style="height: .95rem; width: 70%;"></div>
            <div class="cbm-skel" style="height: .95rem; width: 60%;"></div>
            <div class="cbm-skel" style="height: 1.25rem; width: 72%; border-radius: 999px;"></div>
            <div class="cbm-skel" style="height: .95rem; width: 55%;"></div>
        </div>
    @endfor
</div>

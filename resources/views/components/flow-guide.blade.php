@props([
    'id' => 'default',
    'title' => 'Alur Kerja',
    'steps' => [],
])

@if(!empty($steps))
<div
    class="cbm-flow-guide"
    x-data="{ hidden: (function(){ try { return localStorage.getItem('cbm_flow_{{ $id }}') === '1'; } catch(e){ return false; } })() }"
    x-show="!hidden"
    x-cloak
>
    <div class="cbm-flow-guide-steps">
        <span style="font-family:'Montserrat',sans-serif;font-size:.74rem;font-weight:800;letter-spacing:.03em;text-transform:uppercase;margin-right:.2rem;">{{ $title }}</span>
        @foreach($steps as $idx => $step)
            <span class="cbm-flow-step">
                <span class="cbm-flow-num">{{ $idx + 1 }}</span>
                <span>{{ $step }}</span>
            </span>
        @endforeach
    </div>
    <button
        type="button"
        class="cbm-flow-dismiss"
        @click="hidden = true; try { localStorage.setItem('cbm_flow_{{ $id }}', '1'); } catch(e){}"
    >
        Sembunyikan
    </button>
</div>
@endif

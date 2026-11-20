<div>
    <div class="cbm-seg" role="tablist" style="margin-bottom:1.25rem;">
        @foreach($types as $key => [$class, $label])
            <button type="button" role="tab" aria-selected="{{ $type === $key ? 'true' : 'false' }}" wire:click="setType('{{ $key }}')" class="cbm-seg-btn {{ $type === $key ? 'active' : '' }}">
                {{ $label }}
            </button>
        @endforeach
    </div>

    <livewire:dynamic-component :is="$component" :key="'general-cleaning-'.$type" />
</div>


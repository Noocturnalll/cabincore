<div>
    <div class="ch-tabs" role="tablist" aria-label="Jenis cleaning">
        @foreach($types as $key => [$class, $label])
            <button type="button" role="tab" aria-selected="{{ $type === $key ? 'true' : 'false' }}" wire:click="setType('{{ $key }}')" class="ch-tab {{ $type === $key ? 'on' : '' }}">{{ $label }}</button>
        @endforeach
    </div>

    <livewire:dynamic-component :is="$component" :key="'cleaning-'.$type" />
</div>

<?php

namespace App\Livewire\Modules\AircraftCleaning;

use Livewire\Attributes\Url;
use Livewire\Component;

class DeepCleaning extends Component
{
    public const TYPES = [
        'capacity' => [CapacityView::class, 'Target Kapasitas DCIE'],
        'dci' => [Interior::class, 'DCI (Deep Cleaning Interior)'],
        'dce' => [Exterior::class, 'DCE (Deep Cleaning Exterior)'],
    ];

    #[Url(as: 'tab')]
    public string $type = 'dci';

    public function mount(): void
    {
        if (request()->query('tipe') === 'dce' || request()->query('tab') === 'dce') {
            $this->type = 'dce';
        }
    }

    public function setType(string $type): void
    {
        $this->type = array_key_exists($type, self::TYPES) ? $type : 'dci';
    }

    public function render()
    {
        $type = array_key_exists($this->type, self::TYPES) ? $this->type : 'dci';

        return view('livewire.modules.aircraft-cleaning.deep-cleaning', [
            'types' => self::TYPES,
            'type' => $type,
            'component' => self::TYPES[$type][0],
        ])->layout('components.layouts.app', ['title' => 'Deep Cleaning (DCI & DCE)']);
    }
}

<?php

namespace App\Livewire\Modules\AircraftCleaning;

use Livewire\Attributes\Url;
use Livewire\Component;

class GeneralCleaning extends Component
{
    public const TYPES = [
        'gci' => [GeneralInterior::class, 'GCI (General Cleaning Interior)'],
        'gce' => [GeneralExterior::class, 'GCE (General Cleaning Exterior)'],
    ];

    #[Url(as: 'tab')]
    public string $type = 'gci';

    public function mount(): void
    {
        if (request()->query('tipe') === 'gce' || request()->query('tab') === 'gce') {
            $this->type = 'gce';
        }
    }

    public function setType(string $type): void
    {
        $this->type = array_key_exists($type, self::TYPES) ? $type : 'gci';
    }

    public function render()
    {
        $type = array_key_exists($this->type, self::TYPES) ? $this->type : 'gci';

        return view('livewire.modules.aircraft-cleaning.general-cleaning', [
            'types' => self::TYPES,
            'type' => $type,
            'component' => self::TYPES[$type][0],
        ])->layout('components.layouts.app', ['title' => 'General Cleaning (GCI & GCE)']);
    }
}

<?php

namespace App\Livewire\Modules\AircraftCleaning;

class GeneralInterior extends CleaningLog
{
    protected function type(): string
    {
        return 'GCI';
    }

    /** @return array<int, string> */
    protected function types(): array
    {
        return ['GCI', 'General'];
    }

    protected function title(): string
    {
        return 'GCI General Interior Cleaning';
    }

    protected function subtitle(): string
    {
        return 'Log dan laporan GCI.';
    }
}

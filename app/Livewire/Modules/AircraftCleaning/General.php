<?php

namespace App\Livewire\Modules\AircraftCleaning;

class General extends CleaningLog
{
    protected function type(): string
    {
        return 'General';
    }

    /** @return array<int, string> */
    protected function types(): array
    {
        return ['General', 'GCI'];
    }

    protected function title(): string
    {
        return 'General Cleaning';
    }

    protected function subtitle(): string
    {
        return 'Log dan laporan General Cleaning.';
    }
}

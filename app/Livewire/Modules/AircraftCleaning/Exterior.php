<?php

namespace App\Livewire\Modules\AircraftCleaning;

class Exterior extends CleaningLog
{
    protected function type(): string
    {
        return 'DCE';
    }

    protected function title(): string
    {
        return 'DCE Exterior Cleaning';
    }

    protected function subtitle(): string
    {
        return 'Log dan laporan DCE.';
    }

    protected function teamLabel(): string
    {
        return 'Area Cuci / Shift';
    }

    protected function accent(): string
    {
        return 'purple';
    }
}

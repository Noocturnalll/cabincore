<?php

namespace App\Livewire\Modules\AircraftCleaning;

class GeneralExterior extends CleaningLog
{
    protected function type(): string
    {
        return 'GCE';
    }

    protected function title(): string
    {
        return 'GCE General Exterior Cleaning';
    }

    protected function subtitle(): string
    {
        return 'Log dan laporan GCE.';
    }
}

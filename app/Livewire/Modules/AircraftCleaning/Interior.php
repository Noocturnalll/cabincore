<?php

namespace App\Livewire\Modules\AircraftCleaning;

class Interior extends CleaningLog
{
    protected function type(): string
    {
        return 'DCI';
    }

    protected function title(): string
    {
        return 'DCI Interior Cleaning';
    }

    protected function subtitle(): string
    {
        return 'Log dan laporan DCI.';
    }

    protected function teamLabel(): string
    {
        return 'Tim DCI / Shift';
    }

    protected function accent(): string
    {
        return 'blue';
    }
}

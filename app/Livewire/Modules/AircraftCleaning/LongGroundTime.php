<?php

namespace App\Livewire\Modules\AircraftCleaning;

class LongGroundTime extends CleaningLog
{
    protected function type(): string
    {
        return 'LGT';
    }

    protected function title(): string
    {
        return 'LGT Cleaning';
    }

    protected function subtitle(): string
    {
        return 'Log dan laporan cleaning saat Long Ground Time.';
    }
}

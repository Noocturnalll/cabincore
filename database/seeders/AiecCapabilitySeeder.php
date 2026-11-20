<?php

namespace Database\Seeders;

use App\Models\AiecStationCapacity;
use Illuminate\Database\Seeder;

class AiecCapabilitySeeder extends Seeder
{
    public function run(): void
    {
        AiecStationCapacity::truncate();

        $capacities = [
            [
                'station' => 'CGK',
                'dci_capacity' => 4,
                'dce_capacity' => 2,
                'gc_capacity' => 12,
                'remarks' => 'Main Hub - Dual Shift RON',
            ],
            [
                'station' => 'SUB',
                'dci_capacity' => 2,
                'dce_capacity' => 1,
                'gc_capacity' => 6,
                'remarks' => 'Hangar & RON Apron Juanda',
            ],
            [
                'station' => 'KNO',
                'dci_capacity' => 1,
                'dce_capacity' => 1,
                'gc_capacity' => 4,
                'remarks' => 'Kualanamu Line Station',
            ],
            [
                'station' => 'UPG',
                'dci_capacity' => 1,
                'dce_capacity' => 1,
                'gc_capacity' => 4,
                'remarks' => 'Sultan Hasanuddin Makassar Hub',
            ],
            [
                'station' => 'MDC',
                'dci_capacity' => 1,
                'dce_capacity' => 0,
                'gc_capacity' => 2,
                'remarks' => '1 DCI OR DCE (Alternate)',
            ],
            [
                'station' => 'AMQ',
                'dci_capacity' => 1,
                'dce_capacity' => 1,
                'gc_capacity' => 2,
                'remarks' => 'WINGS ONLY',
            ],
            [
                'station' => 'HLP',
                'dci_capacity' => 0,
                'dce_capacity' => 0,
                'gc_capacity' => 2,
                'remarks' => 'Halim Perdanakusuma',
            ],
            [
                'station' => 'BPN',
                'dci_capacity' => 1,
                'dce_capacity' => 0,
                'gc_capacity' => 3,
                'remarks' => '1 DCI OR DCE (Alternate)',
            ],
            [
                'station' => 'KOE',
                'dci_capacity' => 1,
                'dce_capacity' => 1,
                'gc_capacity' => 2,
                'remarks' => 'WINGS ONLY (El Tari Kupang)',
            ],
            [
                'station' => 'CBN',
                'dci_capacity' => 1,
                'dce_capacity' => 1,
                'gc_capacity' => 2,
                'remarks' => 'AAA ONLY (Kertajati)',
            ],
            [
                'station' => 'BTH',
                'dci_capacity' => 0,
                'dce_capacity' => 0,
                'gc_capacity' => 2,
                'remarks' => 'Batam Hang Nadim (BAT Base)',
            ],
        ];

        foreach ($capacities as $cap) {
            AiecStationCapacity::create($cap);
        }
    }
}

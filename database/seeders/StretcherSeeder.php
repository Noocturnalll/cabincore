<?php

namespace Database\Seeders;

use App\Models\Stretcher;
use Illuminate\Database\Seeder;

class StretcherSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $units = [
            [
                'code' => 'STR-01',
                'name' => 'Tools Stretcher',
                'aircraft_type' => null,
                'part_number' => 'AM2003',
                'serial_number' => '1511',
                'manufacture' => '2021',
                'current_station' => 'CGK',
                'status' => 'AVAILABLE',
                'condition' => 'GOOD',
                'notes' => 'Operated',
            ],
            [
                'code' => 'STR-02',
                'name' => 'Tools Stretcher',
                'aircraft_type' => null,
                'part_number' => 'AM2003',
                'serial_number' => '1510',
                'manufacture' => '2021',
                'current_station' => 'BPN',
                'status' => 'AVAILABLE',
                'condition' => 'GOOD',
                'notes' => 'Operated move SUB',
            ],
            [
                'code' => 'STR-03',
                'name' => 'Tools Stretcher',
                'aircraft_type' => null,
                'part_number' => 'AM2003',
                'serial_number' => '2653',
                'manufacture' => 'Estimate 2007',
                'current_station' => 'UPG',
                'status' => 'AVAILABLE',
                'condition' => 'GOOD',
                'notes' => 'Operated',
            ],
            [
                'code' => 'STR-04',
                'name' => 'Tools Stretcher',
                'aircraft_type' => null,
                'part_number' => 'AM2003',
                'serial_number' => '2655',
                'manufacture' => 'Estimate 2007',
                'current_station' => 'SUB',
                'status' => 'AVAILABLE',
                'condition' => 'GOOD',
                'notes' => 'Operated',
            ],
            [
                'code' => 'STR-05',
                'name' => 'Tools Stretcher',
                'aircraft_type' => null,
                'part_number' => 'AM2003',
                'serial_number' => '2656',
                'manufacture' => 'Estimate 2007',
                'current_station' => 'KNO',
                'status' => 'AVAILABLE',
                'condition' => 'GOOD',
                'notes' => 'Operated',
            ],
            [
                'code' => 'STR-06',
                'name' => 'Tools Stretcher',
                'aircraft_type' => null,
                'part_number' => 'AM2003',
                'serial_number' => '2654',
                'manufacture' => 'Estimate 2007',
                'current_station' => 'CGK',
                'status' => 'MAINTENANCE',
                'condition' => 'DAMAGED',
                'notes' => 'UPG MOVE CGK — AOG/ Completion part',
            ],
            [
                'code' => 'STR-07',
                'name' => 'Tools Stretcher',
                'aircraft_type' => null,
                'part_number' => 'AM2003',
                'serial_number' => '1076',
                'manufacture' => 'Estimate 2007',
                'current_station' => 'CGK',
                'status' => 'MAINTENANCE',
                'condition' => 'DAMAGED',
                'notes' => 'AOG/ Completion part',
            ],
            [
                'code' => 'STR-08',
                'name' => 'Tools Stretcher',
                'aircraft_type' => null,
                'part_number' => 'AM2003',
                'serial_number' => '1075',
                'manufacture' => 'Estimate 2007',
                'current_station' => 'CGK',
                'status' => 'MAINTENANCE',
                'condition' => 'DAMAGED',
                'notes' => 'AOG/ Completion part',
            ],
        ];

        foreach ($units as $unit) {
            Stretcher::withTrashed()->updateOrCreate(
                ['code' => $unit['code']],
                array_merge($unit, ['deleted_at' => null]),
            );
        }
    }
}

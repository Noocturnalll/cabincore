<?php

namespace Database\Seeders;

use App\Models\TransitCheck;
use Illuminate\Database\Seeder;

class TransitCheckSeeder extends Seeder
{
    /**
     * Seed Transit Checks for CBM and AIEC.
     */
    public function run(): void
    {
        $cbmRecords = [
            [
                'category' => 'cbm',
                'flight' => 'JT-690',
                'reg' => 'PK-LQK',
                'route' => 'CGK - SUB',
                'station' => 'CGK',
                'time' => '08:45 - 09:25',
                'items_checked' => 'Seats & Tray Tables, Lavatory A/E, Galley FWD/AFT, Emergency Torch',
                'defects' => 'Tray table 14B loose lock (Rectified on transit)',
                'technician' => 'Bambang Irawan',
                'status' => 'Cleared',
            ],
            [
                'category' => 'cbm',
                'flight' => 'ID-6512',
                'reg' => 'PK-LJZ',
                'route' => 'CGK - DPS',
                'station' => 'CGK',
                'time' => '10:15 - 11:00',
                'items_checked' => 'Full Cabin Walkthrough, Overhead Bins, Lavatory Water System',
                'defects' => 'Nil defect',
                'technician' => 'Reza Pratama',
                'status' => 'Cleared',
            ],
            [
                'category' => 'cbm',
                'flight' => 'IU-710',
                'reg' => 'PK-SAJ',
                'route' => 'SUB - BPN',
                'station' => 'SUB',
                'time' => '12:30 - 13:10',
                'items_checked' => 'Cabin Lighting, Pax Seat Cushions, Lavatory Soap Dispenser',
                'defects' => 'Seat cushion 03A re-secured, soap refill done',
                'technician' => 'Agus Santoso',
                'status' => 'Cleared',
            ],
            [
                'category' => 'cbm',
                'flight' => 'IW-1240',
                'reg' => 'PK-WGT',
                'route' => 'UPG - MDC',
                'station' => 'UPG',
                'time' => '14:00 - 14:40',
                'items_checked' => 'FA Jumpseat harness, Galley latch, Emergency Exit lights',
                'defects' => 'Galley latch FWD adjusted (OK)',
                'technician' => 'Ferry Maryadi',
                'status' => 'Cleared',
            ],
            [
                'category' => 'cbm',
                'flight' => 'JT-820',
                'reg' => 'PK-LGP',
                'route' => 'DPS - CGK',
                'station' => 'DPS',
                'time' => '15:10 - 15:55',
                'items_checked' => 'Lavatory Flush Valve, Passenger Call Buttons, Overhead Bin Latches',
                'defects' => 'Lavatory A flush cycle checked normal',
                'technician' => 'Dedi Suhendar',
                'status' => 'Cleared',
            ],
            [
                'category' => 'cbm',
                'flight' => 'ID-7011',
                'reg' => 'PK-LUH',
                'route' => 'CGK - KNO',
                'station' => 'CGK',
                'time' => '16:20 - 17:05',
                'items_checked' => 'Seat Belts, Armrests, Window Shades Row 1-32, Life Vests spot-check',
                'defects' => 'Armrest 21C tightened',
                'technician' => 'Ilham Syahputra',
                'status' => 'Cleared',
            ],
        ];

        $aiecRecords = [
            [
                'category' => 'aiec',
                'flight' => 'JT-690',
                'reg' => 'PK-LQK',
                'route' => 'CGK - SUB',
                'station' => 'CGK',
                'time' => '08:50 - 09:15',
                'items_checked' => 'Trash removal, seat pocket clean, lavatory sanitizing, aisle sweep',
                'manpower' => 4,
                'technician' => 'Siti Rohani',
                'status' => 'Cleared',
            ],
            [
                'category' => 'aiec',
                'flight' => 'ID-6512',
                'reg' => 'PK-LJZ',
                'route' => 'CGK - DPS',
                'station' => 'CGK',
                'time' => '10:20 - 10:50',
                'items_checked' => 'Quick turn transit cleaning, galley wipe down, lavatory chemical refresh',
                'manpower' => 5,
                'technician' => 'Nurul Hidayah',
                'status' => 'Cleared',
            ],
            [
                'category' => 'aiec',
                'flight' => 'IU-710',
                'reg' => 'PK-SAJ',
                'route' => 'SUB - BPN',
                'station' => 'SUB',
                'time' => '12:35 - 13:00',
                'items_checked' => 'Full transit vacuum, passenger table wipe, trash disposal',
                'manpower' => 4,
                'technician' => 'Rina Sugiarto',
                'status' => 'Cleared',
            ],
            [
                'category' => 'aiec',
                'flight' => 'IW-1240',
                'reg' => 'PK-WGT',
                'route' => 'UPG - MDC',
                'station' => 'UPG',
                'time' => '14:05 - 14:30',
                'items_checked' => 'Cabin transit tidy up, seatback pocket check, cockpit glass wipe',
                'manpower' => 3,
                'technician' => 'Hasan Basri',
                'status' => 'Cleared',
            ],
            [
                'category' => 'aiec',
                'flight' => 'JT-820',
                'reg' => 'PK-LGP',
                'route' => 'DPS - CGK',
                'station' => 'DPS',
                'time' => '15:15 - 15:45',
                'items_checked' => 'Lavatory deep sanitize, galley mop, cabin rubbish clear',
                'manpower' => 4,
                'technician' => 'Ketut Sudarma',
                'status' => 'Cleared',
            ],
        ];

        foreach (array_merge($cbmRecords, $aiecRecords) as $item) {
            TransitCheck::firstOrCreate(
                [
                    'category' => $item['category'],
                    'flight' => $item['flight'],
                    'reg' => $item['reg'],
                    'station' => $item['station'],
                ],
                $item
            );
        }
    }
}

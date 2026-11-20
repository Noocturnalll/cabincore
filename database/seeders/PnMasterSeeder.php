<?php

namespace Database\Seeders;

use App\Models\ManualReference;
use App\Models\PnMaster;
use Illuminate\Database\Seeder;

class PnMasterSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Seed from CMM_SEAT_BOEING
        $seatBoeing = ManualReference::where('tab', 'CMM_SEAT_BOEING')->get();
        foreach ($seatBoeing as $row) {
            $c = $row->cells;
            $pn = trim($c['PART NUMBER'] ?? '');
            if ($pn === '') {
                continue;
            }

            PnMaster::updateOrCreate(
                ['part_number' => $pn, 'effectivity_ac_type' => $c['AC TYPE'] ?? 'B737'],
                [
                    'description' => ($c['ITEM CABIN'] ?? 'PAX SEAT').' - '.($c['SEAT TYPE'] ?? 'PINNACLE SEAT'),
                    'category' => 'PAX SEAT',
                    'ata_chapter' => '25',
                    'effectivity_aoc' => 'JT',
                    'effectivity_ac_reg' => $c['EFFECTIVITY FOR AC'] ?? null,
                    'effectivity_summary' => ($c['OPERATOR'] ?? 'LION AIR').' • '.($c['AC TYPE'] ?? 'B737'),
                    'cmm_ref' => $c['LINK CMM'] ?? null,
                    'ipc_ref' => 'IPC 25-22-01',
                    'amm_ref' => 'AMM 25-22-00',
                    'vendor_name' => $c['VENDOR NAME'] ?? 'COLLINS AEROSPACE',
                    'catalog_source' => 'CMM BOEING SEAT',
                    'remarks' => $c['REMARKS'] ?? 'Passenger seat assembly per CMM reference.',
                ]
            );
        }

        // 2. Seed from CMM_SEAT_A330
        $seatA330 = ManualReference::where('tab', 'CMM_SEAT_A330')->get();
        foreach ($seatA330 as $row) {
            $c = $row->cells;
            $pn = trim($c['PART NUMBER'] ?? '');
            if ($pn === '') {
                continue;
            }

            PnMaster::updateOrCreate(
                ['part_number' => $pn, 'effectivity_ac_type' => $c['AC TYPE'] ?? 'A330'],
                [
                    'description' => ($c['ITEM CABIN'] ?? 'PAX SEAT').' - '.($c['SEAT TYPE'] ?? 'Y/C SEAT'),
                    'category' => 'PAX SEAT',
                    'ata_chapter' => '25',
                    'effectivity_aoc' => 'JT',
                    'effectivity_ac_reg' => $c['EFFECTIVITY FOR'] ?? null,
                    'effectivity_summary' => ($c['OPERATOR'] ?? 'LION AIR').' • '.($c['AC TYPE'] ?? 'A330'),
                    'cmm_ref' => $c['LINK CMM'] ?? null,
                    'ipc_ref' => 'IPC 25-21-00',
                    'amm_ref' => 'AMM 25-21-00',
                    'vendor_name' => $c['VENDOR NAME'] ?? 'SAFRAN',
                    'catalog_source' => 'CMM AIRBUS A330 SEAT',
                    'remarks' => $c['REMARKS'] ?? 'Widebody seat configuration.',
                ]
            );
        }

        // 3. Seed from CMM_SEAT_AIRBUS_A320
        $seatA320 = ManualReference::where('tab', 'CMM_SEAT_AIRBUS_A320')->get();
        foreach ($seatA320 as $row) {
            $c = $row->cells;
            $pn = trim($c['PART NUMBER'] ?? '');
            if ($pn === '') {
                continue;
            }

            PnMaster::updateOrCreate(
                ['part_number' => $pn, 'effectivity_ac_type' => $c['AC TYPE'] ?? 'A320'],
                [
                    'description' => ($c['ITEM CABIN'] ?? 'PAX SEAT').' - '.($c['SEAT TYPE'] ?? 'B/C / Y/C SEAT'),
                    'category' => 'PAX SEAT',
                    'ata_chapter' => '25',
                    'effectivity_aoc' => 'ID, IU',
                    'effectivity_ac_reg' => $c['EFFECTIVITY FOR'] ?? null,
                    'effectivity_summary' => ($c['OPERATOR'] ?? 'BATIK AIR / SUPER AIR JET').' • '.($c['AC TYPE'] ?? 'A320'),
                    'cmm_ref' => $c['LINK CMM'] ?? null,
                    'ipc_ref' => 'IPC 25-21-00',
                    'amm_ref' => 'AMM 25-21-00',
                    'vendor_name' => $c['VENDOR NAME'] ?? 'B/E AEROSPACE',
                    'catalog_source' => 'CMM AIRBUS A320 SEAT',
                    'remarks' => $c['REMARKS'] ?? 'Narrowbody seat configuration.',
                ]
            );
        }

        // 4. Seed from CMM_SEAT_ATR
        $seatAtr = ManualReference::where('tab', 'CMM_SEAT_ATR')->get();
        foreach ($seatAtr as $row) {
            $c = $row->cells;
            $pn = trim($c['PART NUMBER'] ?? '');
            if ($pn === '') {
                continue;
            }

            PnMaster::updateOrCreate(
                ['part_number' => $pn, 'effectivity_ac_type' => $c['AC TYPE'] ?? 'ATR72'],
                [
                    'description' => ($c['ITEM CABIN'] ?? 'PAX SEAT').' - '.($c['SEAT TYPE'] ?? 'TOURIST CLASS'),
                    'category' => 'PAX SEAT',
                    'ata_chapter' => '25',
                    'effectivity_aoc' => 'IW',
                    'effectivity_ac_reg' => $c['EFFECTIVITY FOR AC'] ?? null,
                    'effectivity_summary' => ($c['OPERATOR'] ?? 'WINGS AIR').' • '.($c['AC TYPE'] ?? 'ATR72'),
                    'cmm_ref' => $c['LINK CMM'] ?? null,
                    'ipc_ref' => 'IPC 25-21-00',
                    'amm_ref' => 'AMM 25-21-00',
                    'vendor_name' => $c['VENDOR NAME'] ?? 'GEVEN / BRICE',
                    'catalog_source' => 'CMM ATR SEAT',
                    'remarks' => $c['REMARKS'] ?? 'Turboprop regional passenger seat.',
                ]
            );
        }

        // 5. Seed from CMM_LAVATORY_BOEING
        $lavBoeing = ManualReference::where('tab', 'CMM_LAVATORY_BOEING')->get();
        foreach ($lavBoeing as $row) {
            $c = $row->cells;
            $pn = trim($c['LAVATORY PN'] ?? '');
            if ($pn === '') {
                continue;
            }

            PnMaster::updateOrCreate(
                ['part_number' => $pn],
                [
                    'description' => 'LAVATORY MODULE ASSEMBLY - '.($c['DESCRIPTION'] ?? 'LAVATORY'),
                    'category' => 'LAVATORY',
                    'ata_chapter' => '25',
                    'effectivity_aoc' => str_contains($c['EFFECTIVITY FOR'] ?? '', 'JT') ? 'JT' : (str_contains($c['EFFECTIVITY FOR'] ?? '', 'OD') ? 'OD' : 'JT, OD'),
                    'effectivity_ac_type' => str_contains($c['EFFECTIVITY FOR'] ?? '', 'B737-8') ? 'B737-800' : 'B737-900ER',
                    'effectivity_ac_reg' => $c['EFFECTIVITY FOR'] ?? null,
                    'effectivity_summary' => $c['EFFECTIVITY FOR'] ?? 'B737 Lavatory Module',
                    'cmm_ref' => $c['LINK CMM'] ?? null,
                    'ipc_ref' => 'IPC 25-40-00',
                    'amm_ref' => 'AMM 25-40-00',
                    'vendor_name' => $c['VENDOR'] ?? 'COLLINS AEROSPACE',
                    'catalog_source' => 'CMM BOEING LAVATORY',
                    'remarks' => $c['REMARKS'] ?? 'Lavatory assembly unit.',
                ]
            );
        }

        // 6. Seed from CMM_GALLEY_BOEING
        $galleyBoeing = ManualReference::where('tab', 'CMM_GALLEY_BOEING')->get();
        foreach ($galleyBoeing as $row) {
            $c = $row->cells;
            $pn = trim($c['GALLEY PN'] ?? '');
            if ($pn === '') {
                continue;
            }

            PnMaster::updateOrCreate(
                ['part_number' => $pn],
                [
                    'description' => 'GALLEY MONUMENT ASSEMBLY - '.($c['DESCRIPTION'] ?? 'GALLEY'),
                    'category' => 'GALLEY',
                    'ata_chapter' => '25',
                    'effectivity_aoc' => 'JT, SL',
                    'effectivity_ac_type' => 'B737-900ER',
                    'effectivity_ac_reg' => $c['EFFECTIVITY'] ?? null,
                    'effectivity_summary' => 'LION AIR / THAI LION • B737-900ER',
                    'cmm_ref' => $c['LINK CMM'] ?? null,
                    'ipc_ref' => 'IPC 25-35-00',
                    'amm_ref' => 'AMM 25-35-00',
                    'vendor_name' => $c['VENDOR'] ?? 'DRIESSEN / ZODIAC',
                    'catalog_source' => 'CMM BOEING GALLEY',
                    'remarks' => $c['REMARKS'] ?? 'Galley complex monument.',
                ]
            );
        }

        // 7. Seed standard high-frequency cabin maintenance items (Lighting, Reading Light, Lavatory, Seat, Emergency)
        $standardParts = [
            [
                'part_number' => '15-0158-1',
                'description' => 'PASSENGER READING LIGHT LED ASSEMBLY ROW',
                'category' => 'LIGHTING',
                'ata_chapter' => '33',
                'effectivity_aoc' => 'JT, ID, IU',
                'effectivity_ac_type' => 'B737-800, B737-900ER',
                'effectivity_summary' => 'Lion Air (JT), Batik (ID), SAJ (IU) • B737NG',
                'amm_ref' => 'AMM 33-21-01 TASK 33-21-01-000-801',
                'cmm_ref' => 'CMM 33-21-12 R4',
                'ipc_ref' => 'IPC 33-21-01-04 FIG 1 ITEM 30',
                'alternate_pn' => '15-0158-3, 15-0158-5',
                'vendor_name' => 'LUMINATOR AEROSPACE',
                'catalog_source' => 'IPC BOEING B737NG',
                'remarks' => 'Reading light unit on PSU (Passenger Service Unit).',
            ],
            [
                'part_number' => '9500-1100-01',
                'description' => 'CEILING LIGHT BALLAST / LED POWER SUPPLY UNIT',
                'category' => 'LIGHTING',
                'ata_chapter' => '33',
                'effectivity_aoc' => 'JT, ID, OD',
                'effectivity_ac_type' => 'B737-800, B737-900ER',
                'effectivity_summary' => 'Lion Air Group • B737 Boeing Sky Interior',
                'amm_ref' => 'AMM 33-22-00 TASK 33-22-00-000-802',
                'cmm_ref' => 'CMM 33-22-45 R8',
                'ipc_ref' => 'IPC 33-22-01 FIG 3 ITEM 12',
                'alternate_pn' => '9500-1100-02',
                'vendor_name' => 'ASTRONICS COOPER CAPITOL',
                'catalog_source' => 'AMM / IPC BOEING',
                'remarks' => 'Sky Interior cabin general illumination ballast.',
            ],
            [
                'part_number' => 'D12345-001',
                'description' => 'WINDOW SHADE ASSEMBLY INNER CABIN',
                'category' => 'CABIN LINING',
                'ata_chapter' => '25',
                'effectivity_aoc' => 'JT, ID, IU, IW',
                'effectivity_ac_type' => 'B737-800, B737-900ER, A320-200',
                'effectivity_summary' => 'All AOC • B737NG / A320',
                'amm_ref' => 'AMM 25-28-01',
                'cmm_ref' => 'CMM 25-28-10 R3',
                'ipc_ref' => 'IPC 25-28-01 FIG 2 ITEM 05',
                'alternate_pn' => 'D12345-002, D12345-003',
                'vendor_name' => 'SAFRAN CABIN',
                'catalog_source' => 'IPC BOEING / AIRBUS',
                'remarks' => 'Pull-down opaque window blind mechanism.',
            ],
            [
                'part_number' => '411200-1',
                'description' => 'LAVATORY FAUCET SENSOR OPERATED (WATER SYSTEM)',
                'category' => 'LAVATORY',
                'ata_chapter' => '38',
                'effectivity_aoc' => 'JT, ID, IU',
                'effectivity_ac_type' => 'B737-800, B737-900ER, A320-200',
                'effectivity_summary' => 'Lion Air & Batik Air • B737NG & A320',
                'amm_ref' => 'AMM 38-11-00 TASK 38-11-00-000-801',
                'cmm_ref' => 'CMM 38-10-22 R5',
                'ipc_ref' => 'IPC 38-10-02 FIG 1 ITEM 45',
                'alternate_pn' => '411200-3, 411200-5',
                'vendor_name' => 'MONOGRAM SYSTEMS',
                'catalog_source' => 'CMM WATER & WASTE',
                'remarks' => 'Automatic infrared wash basin tap.',
            ],
            [
                'part_number' => '102144-101',
                'description' => 'PASSENGER SEAT BELT ASSEMBLY 2-POINT LAP BELT',
                'category' => 'PAX SEAT',
                'ata_chapter' => '25',
                'effectivity_aoc' => 'JT, ID, IW, IU, OD, SL',
                'effectivity_ac_type' => 'B737-800, B737-900ER, A320, A330, ATR72',
                'effectivity_summary' => 'All AOC & Fleets • Universal Economy Seat',
                'amm_ref' => 'AMM 25-22-00 TASK 25-22-00-000-805',
                'cmm_ref' => 'CMM 25-20-15 R12',
                'ipc_ref' => 'IPC 25-22-05 FIG 4 ITEM 10',
                'alternate_pn' => '102144-102, 501300-401',
                'vendor_name' => 'AMSAFE AVIATION',
                'catalog_source' => 'IPC / CMM SEAT BELT',
                'remarks' => 'Standard TSO-C22g certified passenger lap restraint.',
            ],
            [
                'part_number' => '115200-01',
                'description' => 'FIRST AID KIT (FAK) SEALED EMERGENCY CONTAINER',
                'category' => 'EMERGENCY EQUIPMENT',
                'ata_chapter' => '25',
                'effectivity_aoc' => 'JT, ID, IW, IU',
                'effectivity_ac_type' => 'B737-800, B737-900ER, A320, A330, ATR72',
                'effectivity_summary' => 'All Fleets • Cabin Emergency Medical Kit',
                'amm_ref' => 'AMM 25-61-00',
                'cmm_ref' => 'CMM 25-61-05 R2',
                'ipc_ref' => 'IPC 25-61-01 FIG 1 ITEM 10',
                'alternate_pn' => '115200-03',
                'vendor_name' => 'AEROMEDIC AVIATION',
                'catalog_source' => 'AMM EMERGENCY EQUIP',
                'remarks' => 'CASR 121 mandatory emergency medical equipment.',
            ],
            [
                'part_number' => '111000-11',
                'description' => 'PORTABLE OXYGEN BOTTLE (POB) 120 LITERS CABIN',
                'category' => 'EMERGENCY EQUIPMENT',
                'ata_chapter' => '35',
                'effectivity_aoc' => 'JT, ID, IW, IU',
                'effectivity_ac_type' => 'B737-800, B737-900ER, A320, A330',
                'effectivity_summary' => 'All Fleets • Cabin First Aid Oxygen',
                'amm_ref' => 'AMM 35-21-00',
                'cmm_ref' => 'CMM 35-21-02 R7',
                'ipc_ref' => 'IPC 35-21-01 FIG 2 ITEM 05',
                'alternate_pn' => '111000-15',
                'vendor_name' => 'AVOX SYSTEMS / SAFRAN',
                'catalog_source' => 'AMM OXYGEN SYSTEM',
                'remarks' => 'Constant flow portable bottle with 2 mask outlets.',
            ],
        ];

        foreach ($standardParts as $p) {
            PnMaster::updateOrCreate(
                ['part_number' => $p['part_number']],
                $p
            );
        }
    }
}

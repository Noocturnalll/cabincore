<?php

namespace Database\Seeders;

use App\Models\SpecialistProject;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class SpecialistProjectSeeder extends Seeder
{
    /**
     * Seed specialist projects covering Incoming Repair, Workshop In-Progress, Robbing, and Ready Stock.
     */
    public function run(): void
    {
        SpecialistProject::truncate();

        $now = Carbon::now();

        $records = [
            // ──────────────────────────────────────────────
            // 1. BARANG MASUK UNTUK REPAIR (INCOMING_REPAIR)
            // ──────────────────────────────────────────────
            [
                'code' => 'SP-INC-2026-001',
                'wo_number' => 'WO-INC-2026-0112',
                'title' => 'Repair Passenger Seat Triple 14ABC (Recline Jammed)',
                'part_name' => 'Passenger Seat Triple Unit (Row 14ABC)',
                'part_number' => 'SEAT-B738-14ABC',
                'serial_number' => 'SN-ST-8821',
                'quantity' => 1,
                'reg' => 'PK-LQK',
                'donor_reg' => 'PK-LQK',
                'recipient_reg' => null,
                'type' => 'Seat Mechanism & Recline',
                'category' => SpecialistProject::CAT_INCOMING,
                'station' => 'BTH (Hanggar 2)',
                'rack_location' => 'Inflow Staging Area A-1',
                'start_date' => $now->copy()->subDays(2)->toDateString(),
                'target_date' => $now->copy()->addDays(5)->toDateString(),
                'completed_at' => null,
                'progress' => 0,
                'lead' => 'Ahmad Fauzi',
                'status' => SpecialistProject::STATUS_QUEUED,
                'condition' => SpecialistProject::COND_UNSERVICEABLE,
                'priority' => SpecialistProject::PRIORITY_NORMAL,
                'description' => 'Unit kursi dilepas dari PK-LQK akibat kabel recline putus dan hidrolik macet saat flight DPS-BTH.',
                'damage_description' => 'Mekanisme hydraulic cylinder bocor oli, handle recline patah di sisi kursi 14B.',
                'repair_action' => null,
            ],
            [
                'code' => 'SP-INC-2026-002',
                'wo_number' => 'WO-INC-2026-0118',
                'title' => 'Overhead Bin Door Frame Crack (Aft Cabin)',
                'part_name' => 'Overhead Stowage Bin Door Assembly',
                'part_number' => 'OHB-A320-DOOR-AFT',
                'serial_number' => 'SN-OHB-4109',
                'quantity' => 2,
                'reg' => 'PK-SAJ',
                'donor_reg' => 'PK-SAJ',
                'recipient_reg' => null,
                'type' => 'Composite & Panel Repair',
                'category' => SpecialistProject::CAT_INCOMING,
                'station' => 'CGK (Workshop CBM)',
                'rack_location' => 'Inflow Staging Area C-2',
                'start_date' => $now->copy()->subDays(1)->toDateString(),
                'target_date' => $now->copy()->addDays(4)->toDateString(),
                'completed_at' => null,
                'progress' => 10,
                'lead' => 'Bambang Sudirgo',
                'status' => SpecialistProject::STATUS_QUEUED,
                'condition' => SpecialistProject::COND_UNSERVICEABLE,
                'priority' => SpecialistProject::PRIORITY_URGENT,
                'description' => 'Pintu overhead bin retak pada engsel kanan karena benturan koper bagasi kabin.',
                'damage_description' => 'Retak rambut sepanjang 8 cm di dekat engsel aluminium & latch aus.',
                'repair_action' => null,
            ],

            // ──────────────────────────────────────────────
            // 2. SEDANG DI-REPAIR (WORKSHOP_REPAIR)
            // ──────────────────────────────────────────────
            [
                'code' => 'SP-REP-2026-001',
                'wo_number' => 'WO-REP-2026-0841',
                'title' => 'Refurbishment & Re-lamination Tray Tables (15 Units)',
                'part_name' => 'Meal Tray Table Assembly',
                'part_number' => 'TRY-TBL-B738-STD',
                'serial_number' => 'BATCH-TRY-091',
                'quantity' => 15,
                'reg' => 'PK-LRA',
                'donor_reg' => 'PK-LRA',
                'recipient_reg' => null,
                'type' => 'Plastic & Lamination',
                'category' => SpecialistProject::CAT_REPAIR,
                'station' => 'BTH (Workshop Interior)',
                'rack_location' => 'Workbench 3 (Lamination)',
                'start_date' => $now->copy()->subDays(4)->toDateString(),
                'target_date' => $now->copy()->addDays(2)->toDateString(),
                'completed_at' => null,
                'progress' => 65,
                'lead' => 'Fajar Nugroho',
                'status' => SpecialistProject::STATUS_IN_PROGRESS,
                'condition' => SpecialistProject::COND_IN_REPAIR,
                'priority' => SpecialistProject::PRIORITY_NORMAL,
                'description' => 'Penggantian film laminasi permukaan meja makan dan peremajaan pengunci swivel latch.',
                'damage_description' => 'Permukaan tergores dan kusam, 4 meja latch pengunci longgar.',
                'repair_action' => 'Pengamplasan permukaan, pemasangan vinyl laminate baru anti-scratch, ganti swivel latch pin.',
            ],
            [
                'code' => 'SP-REP-2026-002',
                'wo_number' => 'WO-REP-2026-0902',
                'title' => 'Lavatory Door Bi-fold Hinge & Lock Overhaul',
                'part_name' => 'Lavatory Forward Door Bi-Fold Unit',
                'part_number' => 'LAV-DOOR-FWD-BF',
                'serial_number' => 'SN-LAV-9921',
                'quantity' => 1,
                'reg' => 'PK-GLA',
                'donor_reg' => 'PK-GLA',
                'recipient_reg' => null,
                'type' => 'Mechanical & Lock System',
                'category' => SpecialistProject::CAT_REPAIR,
                'station' => 'CGK (Hangar CBM)',
                'rack_location' => 'Workbench 1 (Doors)',
                'start_date' => $now->copy()->subDays(6)->toDateString(),
                'target_date' => $now->copy()->addDays(1)->toDateString(),
                'completed_at' => null,
                'progress' => 85,
                'lead' => 'Dedi Kurniawan',
                'status' => SpecialistProject::STATUS_IN_PROGRESS,
                'condition' => SpecialistProject::COND_IN_REPAIR,
                'priority' => SpecialistProject::PRIORITY_AOG,
                'description' => 'Pintu toilet depan macet tidak bisa mengunci sempurna saat posisi tertutup.',
                'damage_description' => 'Pin engsel lipat bi-fold bengkok dan mekanisme occupancy indicator aus.',
                'repair_action' => 'Pelurusan frame engsel, penggantian return spring dan deadbolt latch kit baru.',
            ],

            // ──────────────────────────────────────────────
            // 3. PROJECT ROBBING (KANIBALISASI PART)
            // ──────────────────────────────────────────────
            [
                'code' => 'SP-ROB-2026-001',
                'wo_number' => 'WO-ROB-2026-0922',
                'title' => 'Robbing Passenger Triple Seat 03DEF (AOG Release)',
                'part_name' => 'Passenger Seat Triple Unit (Row 03DEF)',
                'part_number' => 'SEAT-B738-03DEF',
                'serial_number' => 'SN-ST-7714',
                'quantity' => 1,
                'reg' => 'PK-LJF', // Recipient (Penerima yang AOG)
                'donor_reg' => 'PK-LJZ', // Donor (Pesawat yang sedang RON panjang)
                'recipient_reg' => 'PK-LJF',
                'type' => 'Part Robbing (Cannibalization)',
                'category' => SpecialistProject::CAT_ROBBING,
                'station' => 'CGK (Line Maintenance)',
                'rack_location' => null,
                'start_date' => $now->copy()->subDays(3)->toDateString(),
                'target_date' => $now->copy()->toDateString(),
                'completed_at' => $now->copy()->subDays(2),
                'progress' => 100,
                'lead' => 'Gunawan Wibisono',
                'status' => SpecialistProject::STATUS_INSTALLED,
                'condition' => SpecialistProject::COND_INSTALLED,
                'priority' => SpecialistProject::PRIORITY_AOG,
                'description' => 'Part robbing dilakukan untuk mengatasi AOG PK-LJF yang harus segera rilis flight pagi jam 06:00 WIB.',
                'damage_description' => 'Pesawat recipient kursi 03E amblas per spiralnya patah. Diambilkan dari PK-LJZ yang sedang maintenance berat.',
                'repair_action' => 'Pelepasan unit kursi dari PK-LJZ, inspeksi visual kelayakan, dan instalasi langsung ke PK-LJF sesuai AMM.',
            ],
            [
                'code' => 'SP-ROB-2026-002',
                'wo_number' => 'WO-ROB-2026-1033',
                'title' => 'Robbing Galley Oven Insert Unit #1',
                'part_name' => 'Standard Galley Convection Oven Insert',
                'part_number' => 'OVN-GLY-28V-AC',
                'serial_number' => 'SN-OVN-3301',
                'quantity' => 1,
                'reg' => 'PK-LRA',
                'donor_reg' => 'PK-LQK',
                'recipient_reg' => 'PK-LRA',
                'type' => 'Electrical Galley Robbing',
                'category' => SpecialistProject::CAT_ROBBING,
                'station' => 'SUB (Juanda)',
                'rack_location' => null,
                'start_date' => $now->copy()->subDays(1)->toDateString(),
                'target_date' => $now->copy()->addDays(2)->toDateString(),
                'completed_at' => null,
                'progress' => 70,
                'lead' => 'Ahmad Fikri',
                'status' => SpecialistProject::STATUS_IN_PROGRESS,
                'condition' => SpecialistProject::COND_IN_REPAIR,
                'priority' => SpecialistProject::PRIORITY_URGENT,
                'description' => 'Robbing oven galley untuk mendukung penerbangan charter VIP pada PK-LRA.',
                'damage_description' => 'Heating element oven asli PK-LRA trip breaker.',
                'repair_action' => 'Robbing unit dari PK-LQK donor di hangar, proses uji kelistrikan grounding & insulation resistance.',
            ],

            // ──────────────────────────────────────────────
            // 4. HASIL PRODUKSI REPAIR (READY_STOCK INVENTORY)
            // ──────────────────────────────────────────────
            [
                'code' => 'SP-RDY-2026-001',
                'wo_number' => 'WO-RDY-2026-0511',
                'title' => 'Hasil Repair: 8 Unit Armrest Assembly B737 (Ready Stock)',
                'part_name' => 'Passenger Armrest Assembly with Ashtray Cap',
                'part_number' => 'ARM-B738-STD',
                'serial_number' => 'BATCH-ARM-042',
                'quantity' => 8,
                'reg' => 'STOCK-CBM',
                'donor_reg' => 'PK-LJZ',
                'recipient_reg' => null,
                'type' => 'Finished Overhaul',
                'category' => SpecialistProject::CAT_READY,
                'station' => 'BTH (Workshop Interior)',
                'rack_location' => 'Rak R-04 (Serviceable Ready)',
                'start_date' => $now->copy()->subDays(10)->toDateString(),
                'target_date' => $now->copy()->subDays(3)->toDateString(),
                'completed_at' => $now->copy()->subDays(3),
                'progress' => 100,
                'lead' => 'Fajar Nugroho',
                'status' => SpecialistProject::STATUS_COMPLETED,
                'condition' => SpecialistProject::COND_SERVICEABLE,
                'priority' => SpecialistProject::PRIORITY_NORMAL,
                'description' => 'Armrest selesai di-rekondisi, bushing diganti baru, dilapisi cat polyurethane abu-abu kabin.',
                'damage_description' => 'Bushing aus dan tutup ashtray pecah.',
                'repair_action' => 'Penggantian bushing teflon, repainting, tagging serviceable siap masuk inventory CBM.',
            ],
            [
                'code' => 'SP-RDY-2026-002',
                'wo_number' => 'WO-RDY-2026-0590',
                'title' => 'Hasil Repair: Galley Cart Full Size ATLAS (Serviceable)',
                'part_name' => 'Full Size ATLAS Meal Trolley / Cart',
                'part_number' => 'CRT-ATLAS-FS-01',
                'serial_number' => 'SN-CRT-5519',
                'quantity' => 2,
                'reg' => 'STOCK-CBM',
                'donor_reg' => 'PK-SAJ',
                'recipient_reg' => null,
                'type' => 'Galley Equipment Repair',
                'category' => SpecialistProject::CAT_READY,
                'station' => 'CGK (Workshop CBM)',
                'rack_location' => 'Rak Gudang Siap Pakai G-01',
                'start_date' => $now->copy()->subDays(8)->toDateString(),
                'target_date' => $now->copy()->subDays(1)->toDateString(),
                'completed_at' => $now->copy()->subDays(1),
                'progress' => 100,
                'lead' => 'Budi Santoso',
                'status' => SpecialistProject::STATUS_COMPLETED,
                'condition' => SpecialistProject::COND_SERVICEABLE,
                'priority' => SpecialistProject::PRIORITY_NORMAL,
                'description' => 'Trolley selesai diperbaiki sistem rem roda dan door latch seal diganti baru.',
                'damage_description' => 'Roda depan macet dan pintu tidak mengunci rapat.',
                'repair_action' => 'Overhaul caster wheel assembly, penggantian rubber door seal, uji kelayakan dorong & rem.',
            ],
        ];

        foreach ($records as $item) {
            SpecialistProject::create($item);
        }
    }
}

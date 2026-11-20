<?php

namespace Database\Seeders;

use App\Models\WorkshopCatalogItem;
use App\Models\WorkshopRack;
use Illuminate\Database\Seeder;

class WorkshopMasterSeeder extends Seeder
{
    public function run(): void
    {
        WorkshopCatalogItem::truncate();
        WorkshopRack::truncate();

        // 1. Catalog Parts yang sering diperbaiki
        $catalog = [
            [
                'part_name' => 'Passenger Triple Seat Unit (B737)',
                'part_number' => 'SEAT-B738-STD',
                'category' => 'Seating System',
                'ata_chapter' => '25-20',
                'standard_lead_time_days' => 4,
                'description' => 'Unit kursi kelas ekonomi 3 baris lengkap mekanisme recline dan tray table.',
            ],
            [
                'part_name' => 'Double Business Class Seat Unit',
                'part_number' => 'SEAT-BC-DUAL-01',
                'category' => 'Seating System',
                'ata_chapter' => '25-20',
                'standard_lead_time_days' => 5,
                'description' => 'Unit kursi kelas bisnis 2 baris dengan legrest hidrolik dan konsol tengah.',
            ],
            [
                'part_name' => 'Passenger Armrest Assembly',
                'part_number' => 'ARM-B738-STD',
                'category' => 'Seating System',
                'ata_chapter' => '25-20',
                'standard_lead_time_days' => 2,
                'description' => 'Lengan kursi penumpang lengkap tutup ashtray cap dan mekanisme engsel.',
            ],
            [
                'part_name' => 'Meal Tray Table Assembly',
                'part_number' => 'TRY-TBL-B738-STD',
                'category' => 'Cabin Furnishings',
                'ata_chapter' => '25-20',
                'standard_lead_time_days' => 2,
                'description' => 'Meja makan lipat belakang kursi dengan swivel latch lock kit.',
            ],
            [
                'part_name' => 'Overhead Stowage Bin Door Assembly',
                'part_number' => 'OHB-A320-DOOR',
                'category' => 'Overhead Storage',
                'ata_chapter' => '25-25',
                'standard_lead_time_days' => 3,
                'description' => 'Pintu kompartemen bagasi kabin atas lengkap latch pengunci & gas spring.',
            ],
            [
                'part_name' => 'Lavatory Forward Door Bi-Fold Unit',
                'part_number' => 'LAV-DOOR-FWD-BF',
                'category' => 'Lavatory System',
                'ata_chapter' => '25-40',
                'standard_lead_time_days' => 3,
                'description' => 'Pintu lipat dua toilet kabin dengan engsel tengah dan occupancy indicator.',
            ],
            [
                'part_name' => 'Full Size ATLAS Meal Trolley / Cart',
                'part_number' => 'CRT-ATLAS-FS-01',
                'category' => 'Galley Equipment',
                'ata_chapter' => '25-30',
                'standard_lead_time_days' => 3,
                'description' => 'Troli katering kabin standar ATLAS ukuran penuh dengan sistem rem roda.',
            ],
            [
                'part_name' => 'Half Size ATLAS Meal Trolley / Cart',
                'part_number' => 'CRT-ATLAS-HS-01',
                'category' => 'Galley Equipment',
                'ata_chapter' => '25-30',
                'standard_lead_time_days' => 2,
                'description' => 'Troli katering kabin setengah ukuran dengan penutup pintu dan magnetik latch.',
            ],
            [
                'part_name' => 'Standard Galley Convection Oven Insert',
                'part_number' => 'OVN-GLY-28V-AC',
                'category' => 'Galley Equipment',
                'ata_chapter' => '25-30',
                'standard_lead_time_days' => 4,
                'description' => 'Oven pemanas makanan kabin elektrik 115V/28V dengan timer digital.',
            ],
            [
                'part_name' => 'Pax Oxygen Box Door Latch Unit',
                'part_number' => 'OXY-BOX-LATCH-01',
                'category' => 'Emergency Equipment',
                'ata_chapter' => '35-20',
                'standard_lead_time_days' => 1,
                'description' => 'Unit penutup dan solenoid drop test kotak masker oksigen kabin.',
            ],
        ];

        foreach ($catalog as $item) {
            WorkshopCatalogItem::create($item);
        }

        // 2. Workshop Racks (Lokasi Rak Workshop & Gudang)
        $racks = [
            // Inflow Staging
            ['rack_code' => 'STG-A1', 'rack_name' => 'Inflow Staging Area A-1', 'station' => 'BTH', 'zone' => WorkshopRack::ZONE_INFLOW_STAGING, 'notes' => 'Antrean part unserviceable kursi & struktur'],
            ['rack_code' => 'STG-C2', 'rack_name' => 'Inflow Staging Area C-2', 'station' => 'CGK', 'zone' => WorkshopRack::ZONE_INFLOW_STAGING, 'notes' => 'Antrean part unserviceable line CGK'],
            ['rack_code' => 'STG-S1', 'rack_name' => 'Inflow Staging Area SUB-01', 'station' => 'SUB', 'zone' => WorkshopRack::ZONE_INFLOW_STAGING, 'notes' => 'Antrean part unserviceable hangar SUB'],

            // Workshop Active
            ['rack_code' => 'WRK-BENCH-1', 'rack_name' => 'Workbench 1 (Doors & Mechanical)', 'station' => 'BTH', 'zone' => WorkshopRack::ZONE_WORKSHOP_ACTIVE, 'notes' => 'Pengerjaan pintu lavatory dan overhead bin'],
            ['rack_code' => 'WRK-BENCH-2', 'rack_name' => 'Workbench 2 (Seating & Recline)', 'station' => 'BTH', 'zone' => WorkshopRack::ZONE_WORKSHOP_ACTIVE, 'notes' => 'Pengerjaan rangka dan hidrolik kursi'],
            ['rack_code' => 'WRK-BENCH-3', 'rack_name' => 'Workbench 3 (Tray Table & Plastic)', 'station' => 'BTH', 'zone' => WorkshopRack::ZONE_WORKSHOP_ACTIVE, 'notes' => 'Laminasi dan peremajaan meja makan'],

            // Ready Serviceable
            ['rack_code' => 'RDY-R01', 'rack_name' => 'Rak Serviceable Ready R-01', 'station' => 'BTH', 'zone' => WorkshopRack::ZONE_READY_SERVICEABLE, 'notes' => 'Part serviceable siap pasang ke pesawat'],
            ['rack_code' => 'RDY-R04', 'rack_name' => 'Rak Serviceable Ready R-04', 'station' => 'BTH', 'zone' => WorkshopRack::ZONE_READY_SERVICEABLE, 'notes' => 'Armrest & Tray table serviceable'],
            ['rack_code' => 'RDY-G01', 'rack_name' => 'Rak Gudang Siap Pakai G-01', 'station' => 'CGK', 'zone' => WorkshopRack::ZONE_READY_SERVICEABLE, 'notes' => 'Troli dan oven serviceable line CGK'],

            // Main Warehouse
            ['rack_code' => 'WH-B04', 'rack_name' => 'Gudang CBM Utama Blok B-04', 'station' => 'CGK', 'zone' => WorkshopRack::ZONE_MAIN_WAREHOUSE, 'notes' => 'Gudang inventaris pusat terminal Lion Group'],
            ['rack_code' => 'WH-BTH-MAIN', 'rack_name' => 'Gudang Utama BAT Hanggar BTH', 'station' => 'BTH', 'zone' => WorkshopRack::ZONE_MAIN_WAREHOUSE, 'notes' => 'Gudang pusat Batam Aero Technic'],
            ['rack_code' => 'WH-SUB-01', 'rack_name' => 'Gudang Sparepart CBM Juanda SUB', 'station' => 'SUB', 'zone' => WorkshopRack::ZONE_MAIN_WAREHOUSE, 'notes' => 'Gudang transit logistik Surabaya'],
        ];

        foreach ($racks as $rack) {
            WorkshopRack::create($rack);
        }
    }
}

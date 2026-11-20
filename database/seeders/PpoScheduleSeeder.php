<?php

namespace Database\Seeders;

use App\Models\Aircraft;
use App\Models\Airport;
use App\Models\PpoCapacityTarget;
use App\Models\PpoSchedule;
use App\Models\ToolEquipment;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class PpoScheduleSeeder extends Seeder
{
    public function run(): void
    {
        PpoSchedule::truncate();
        PpoCapacityTarget::truncate();

        $aircraftList = Aircraft::where('status', 'Aktif')
            ->whereIn('maskapai', ['BATIK AIR', 'SUPER AIR JET', 'LION AIR', 'WINGS AIR', 'Batik Air', 'Super Air Jet', 'Lion Air', 'Wings Air'])
            ->limit(30)
            ->get();

        if ($aircraftList->isEmpty()) {
            return;
        }

        $now = Carbon::now();
        $startOfWeek = $now->copy()->startOfWeek(Carbon::MONDAY);

        // 1. Seed Dynamic Capacity Targets for 2025 and 2026 (Q1 - Q4)
        foreach ([2025, 2026] as $yr) {
            foreach ([1, 2, 3, 4] as $qtr) {
                PpoCapacityTarget::create([
                    'year' => $yr,
                    'quarter' => $qtr,
                    'station' => PpoSchedule::STATION_CGK,
                    'target_capacity' => 24,
                    'notes' => 'Target baseline operasional hangar & line painting CGK',
                ]);

                PpoCapacityTarget::create([
                    'year' => $yr,
                    'quarter' => $qtr,
                    'station' => PpoSchedule::STATION_SUB,
                    'target_capacity' => 20,
                    'notes' => 'Target baseline operasional painting SUB Juanda',
                ]);
            }
        }

        // 2. Sample Plans for Current Week
        $samplePlans = [
            // Current Week - CGK
            [
                'offset_days' => 0, // Monday
                'station' => PpoSchedule::STATION_CGK,
                'status' => PpoSchedule::STATUS_COMPLETED,
                'work_scope' => 'Paint Peel Off - Engine Cowling #1 L/H',
                'component_area' => PpoSchedule::AREA_ENGINE_COWLING,
                'severity' => 'Medium',
                'technician_lead' => 'Budi Santoso',
                'notes' => 'Primer & polyurethane white touch-up completed',
            ],
            [
                'offset_days' => 1, // Tuesday
                'station' => PpoSchedule::STATION_CGK,
                'status' => PpoSchedule::STATUS_COMPLETED,
                'work_scope' => 'Radome Leading Edge Paint Touch-up',
                'component_area' => PpoSchedule::AREA_RADOME,
                'severity' => 'Minor',
                'technician_lead' => 'Hendra Setiawan',
                'notes' => 'Erosion boot and edge touch-up',
            ],
            [
                'offset_days' => 2, // Wednesday
                'station' => PpoSchedule::STATION_CGK,
                'status' => PpoSchedule::STATUS_IN_PROGRESS,
                'work_scope' => 'Vertical Stabilizer Leading Edge PPO',
                'component_area' => PpoSchedule::AREA_VERTICAL_STABILIZER,
                'severity' => 'Major',
                'technician_lead' => 'Dedi Kurniawan',
                'notes' => 'Stripping blistered surface, applying zinc chromate primer',
            ],
            [
                'offset_days' => 3, // Thursday
                'station' => PpoSchedule::STATION_CGK,
                'status' => PpoSchedule::STATUS_PLANNED,
                'work_scope' => 'Passenger Door Surround Paint Touch-up',
                'component_area' => PpoSchedule::AREA_PAX_DOOR,
                'severity' => 'Minor',
                'technician_lead' => 'Budi Santoso',
                'notes' => 'Scheduled for night transit',
            ],
            [
                'offset_days' => 4, // Friday
                'station' => PpoSchedule::STATION_CGK,
                'status' => PpoSchedule::STATUS_PLANNED,
                'work_scope' => 'Wing Tip / Winglet Paint Peeling',
                'component_area' => PpoSchedule::AREA_WING_TIP,
                'severity' => 'Medium',
                'technician_lead' => 'Hendra Setiawan',
                'notes' => 'Scheduled for hangar check',
            ],

            // Current Week - SUB
            [
                'offset_days' => 0, // Monday
                'station' => PpoSchedule::STATION_SUB,
                'status' => PpoSchedule::STATUS_COMPLETED,
                'work_scope' => 'Wing Leading Edge PPO',
                'component_area' => PpoSchedule::AREA_LEADING_EDGE,
                'severity' => 'Minor',
                'technician_lead' => 'Ahmad Fikri',
                'notes' => 'Touch-up polyurethane completed',
            ],
            [
                'offset_days' => 2, // Wednesday
                'station' => PpoSchedule::STATION_SUB,
                'status' => PpoSchedule::STATUS_IN_PROGRESS,
                'work_scope' => 'Engine Cowling #2 R/H Lip Peeling',
                'component_area' => PpoSchedule::AREA_ENGINE_COWLING,
                'severity' => 'Medium',
                'technician_lead' => 'Rian Hidayat',
                'notes' => 'Prep and sanding in progress',
            ],
            [
                'offset_days' => 4, // Friday
                'station' => PpoSchedule::STATION_SUB,
                'status' => PpoSchedule::STATUS_PLANNED,
                'work_scope' => 'Fuselage Belly Fairing Paint Touch-up',
                'component_area' => PpoSchedule::AREA_FUSELAGE_BELLY,
                'severity' => 'Medium',
                'technician_lead' => 'Ahmad Fikri',
                'notes' => 'Awaiting aircraft arrival from DPS',
            ],
            [
                'offset_days' => 5, // Saturday
                'station' => PpoSchedule::STATION_SUB,
                'status' => PpoSchedule::STATUS_PLANNED,
                'work_scope' => 'Cargo Door Surround Paint Touch-up',
                'component_area' => PpoSchedule::AREA_CARGO_DOOR,
                'severity' => 'Minor',
                'technician_lead' => 'Rian Hidayat',
                'notes' => 'Weekend night ground time',
            ],
        ];

        $acIndex = 0;
        foreach ($samplePlans as $p) {
            $ac = $aircraftList[$acIndex % count($aircraftList)];
            $acIndex++;

            $planDate = $startOfWeek->copy()->addDays($p['offset_days']);
            $quarter = (int) ceil($planDate->month / 3);

            PpoSchedule::create([
                'ac_reg' => $ac->registration,
                'operator' => $ac->maskapai,
                'ac_type' => $ac->tipe ?: $ac->type_raw,
                'station' => $p['station'],
                'plan_date' => $planDate->toDateString(),
                'year' => $planDate->year,
                'quarter' => $quarter,
                'week_number' => $planDate->weekOfYear,
                'slot' => 'Night Transit',
                'status' => $p['status'],
                'work_scope' => $p['work_scope'],
                'component_area' => $p['component_area'],
                'severity' => $p['severity'],
                'technician_lead' => $p['technician_lead'],
                'manpower_count' => 2,
                'notes' => $p['notes'],
                'completed_at' => $p['status'] === PpoSchedule::STATUS_COMPLETED ? $planDate->copy()->setTime(23, 30) : null,
            ]);
        }

        // 3. Past schedules across various component areas for rich quarterly defect analytics
        $pastDates = [
            $now->copy()->subWeeks(3)->startOfWeek(Carbon::MONDAY),
            $now->copy()->subWeeks(2)->startOfWeek(Carbon::TUESDAY),
            $now->copy()->subWeeks(1)->startOfWeek(Carbon::WEDNESDAY),
        ];

        $areas = [
            PpoSchedule::AREA_RADOME,
            PpoSchedule::AREA_ENGINE_COWLING,
            PpoSchedule::AREA_RADOME,
            PpoSchedule::AREA_WING_TIP,
            PpoSchedule::AREA_ENGINE_COWLING,
            PpoSchedule::AREA_PAX_DOOR,
        ];

        $areaIdx = 0;
        foreach ($pastDates as $pd) {
            foreach ([PpoSchedule::STATION_CGK, PpoSchedule::STATION_SUB] as $sta) {
                $ac = $aircraftList[$acIndex % count($aircraftList)];
                $acIndex++;
                $area = $areas[$areaIdx % count($areas)];
                $areaIdx++;

                PpoSchedule::create([
                    'ac_reg' => $ac->registration,
                    'operator' => $ac->maskapai,
                    'ac_type' => $ac->tipe ?: $ac->type_raw,
                    'station' => $sta,
                    'plan_date' => $pd->toDateString(),
                    'year' => $pd->year,
                    'quarter' => (int) ceil($pd->month / 3),
                    'week_number' => $pd->weekOfYear,
                    'slot' => 'Night Transit',
                    'status' => PpoSchedule::STATUS_COMPLETED,
                    'work_scope' => 'Paint Peel Off Touch-up - '.$area,
                    'component_area' => $area,
                    'severity' => 'Minor',
                    'technician_lead' => $sta === 'CGK' ? 'Budi Santoso' : 'Ahmad Fikri',
                    'manpower_count' => 2,
                    'notes' => 'Completed per maintenance standard',
                    'completed_at' => $pd->copy()->setTime(22, 0),
                ]);
            }
        }

        // 4. Ensure Painting Consumables / Kits exist in CGK & SUB
        $cgkAirport = Airport::where('kode', 'CGK')->first();
        $subAirport = Airport::where('kode', 'SUB')->first();

        if ($cgkAirport) {
            ToolEquipment::firstOrCreate(
                ['nama' => 'Aviation Spray Gun Touch-up Kit', 'airport_id' => $cgkAirport->id],
                [
                    'serial_number' => 'SG-CGK-01',
                    'type' => ToolEquipment::TYPE_NON_CONSUMABLE,
                    'item_kind' => ToolEquipment::KIND_EQUIPMENT,
                    'division' => 'CBM',
                    'category' => 'Painting & Surface Preparation',
                    'stok' => 3,
                    'unit' => 'SET',
                    'min_stock' => 2,
                    'kondisi' => ToolEquipment::KONDISI_SERVICEABLE,
                ]
            );

            ToolEquipment::firstOrCreate(
                ['nama' => 'Polyurethane White Livery Paint & Primer Kit', 'airport_id' => $cgkAirport->id],
                [
                    'serial_number' => 'PT-CGK-01',
                    'type' => ToolEquipment::TYPE_CONSUMABLE,
                    'item_kind' => ToolEquipment::KIND_TOOLS,
                    'division' => 'CBM',
                    'category' => 'Painting & Surface Preparation',
                    'stok' => 8,
                    'unit' => 'CAN',
                    'min_stock' => 4,
                    'kondisi' => ToolEquipment::KONDISI_SERVICEABLE,
                ]
            );
        }

        if ($subAirport) {
            ToolEquipment::firstOrCreate(
                ['nama' => 'Aviation Spray Gun Touch-up Kit', 'airport_id' => $subAirport->id],
                [
                    'serial_number' => 'SG-SUB-01',
                    'type' => ToolEquipment::TYPE_NON_CONSUMABLE,
                    'item_kind' => ToolEquipment::KIND_EQUIPMENT,
                    'division' => 'CBM',
                    'category' => 'Painting & Surface Preparation',
                    'stok' => 2,
                    'unit' => 'SET',
                    'min_stock' => 1,
                    'kondisi' => ToolEquipment::KONDISI_SERVICEABLE,
                ]
            );

            ToolEquipment::firstOrCreate(
                ['nama' => 'Polyurethane White Livery Paint & Primer Kit', 'airport_id' => $subAirport->id],
                [
                    'serial_number' => 'PT-SUB-01',
                    'type' => ToolEquipment::TYPE_CONSUMABLE,
                    'item_kind' => ToolEquipment::KIND_TOOLS,
                    'division' => 'CBM',
                    'category' => 'Painting & Surface Preparation',
                    'stok' => 5,
                    'unit' => 'CAN',
                    'min_stock' => 3,
                    'kondisi' => ToolEquipment::KONDISI_SERVICEABLE,
                ]
            );
        }
    }
}

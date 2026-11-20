<?php

namespace Database\Seeders;

use App\Models\Airport;
use App\Models\ToolEquipment;
use App\Models\ToolPicAssignment;
use App\Models\ToolRequest;
use App\Models\ToolRequestItem;
use App\Models\ToolRequestLog;
use App\Models\ToolShipment;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class ToolEquipmentSeeder extends Seeder
{
    /**
     * Seed tool equipment records, Korhub/PIC assignments, and sample requests.
     */
    public function run(): void
    {
        $this->call(AirportSeeder::class);

        $airports = Airport::pluck('id', 'kode')->all();
        $cgkId = $airports['CGK'] ?? 1;
        $subId = $airports['SUB'] ?? $cgkId;
        $dpsId = $airports['DPS'] ?? $cgkId;
        $bthId = $airports['BTH'] ?? $cgkId;
        $upgId = $airports['UPG'] ?? $cgkId;
        $knoId = $airports['KNO'] ?? $cgkId;
        $bpnId = $airports['BPN'] ?? $cgkId;

        // 1. Seed Korhub & PIC Assignments
        $this->seedPicAndKorhubAssignments($airports);

        // 2. Comprehensive Inventory (Tools & Equipment + Consumable & Non-Consumable)
        $items = [
            // CGK - CBM
            [
                'nama' => 'Snap-on Torque Wrench 3/8" Drive (5-75 ft-lb)',
                'serial_number' => 'TW-CGK-001',
                'type' => ToolEquipment::TYPE_NON_CONSUMABLE,
                'item_kind' => ToolEquipment::KIND_TOOLS,
                'division' => 'CBM',
                'category' => 'Calibration Equipment',
                'stok' => 4,
                'unit' => 'EA',
                'min_stock' => 3,
                'airport_id' => $cgkId,
                'kondisi' => ToolEquipment::KONDISI_SERVICEABLE,
                'calibration_expiry' => Carbon::now()->addMonths(8)->toDateString(),
                'useful_life_end' => Carbon::now()->addYears(5)->toDateString(),
                'status' => 'Available',
                'location' => 'Tool Crib Rak A-01',
            ],
            [
                'nama' => 'Pneumatic Blind Rivet Gun 3/16" Heavy Duty',
                'serial_number' => 'RG-CGK-014',
                'type' => ToolEquipment::TYPE_NON_CONSUMABLE,
                'item_kind' => ToolEquipment::KIND_TOOLS,
                'division' => 'CBM',
                'category' => 'Power Tools',
                'stok' => 6,
                'unit' => 'EA',
                'min_stock' => 4,
                'airport_id' => $cgkId,
                'kondisi' => ToolEquipment::KONDISI_SERVICEABLE,
                'calibration_expiry' => null,
                'useful_life_end' => Carbon::now()->addYears(3)->toDateString(),
                'status' => 'Available',
                'location' => 'Tool Crib Rak B-03',
            ],
            [
                'nama' => 'Semco Pneumatic Sealant Dispenser Gun 6oz/12oz',
                'serial_number' => 'SG-CGK-005',
                'type' => ToolEquipment::TYPE_NON_CONSUMABLE,
                'item_kind' => ToolEquipment::KIND_EQUIPMENT,
                'division' => 'CBM',
                'category' => 'Painting & Sealant',
                'stok' => 2,
                'unit' => 'EA',
                'min_stock' => 5, // KURANG!
                'airport_id' => $cgkId,
                'kondisi' => ToolEquipment::KONDISI_SERVICEABLE,
                'calibration_expiry' => null,
                'useful_life_end' => Carbon::now()->addYears(4)->toDateString(),
                'status' => 'Available',
                'location' => 'Hangar Paint Shop',
            ],
            [
                'nama' => '3M 425 Aluminum Speed Tape 2" Heavy Duty',
                'serial_number' => null,
                'type' => ToolEquipment::TYPE_CONSUMABLE,
                'item_kind' => ToolEquipment::KIND_EQUIPMENT,
                'division' => 'CBM',
                'category' => 'Consumables & Tape',
                'stok' => 3, // KURANG! (min 10)
                'unit' => 'ROLL',
                'min_stock' => 10,
                'airport_id' => $cgkId,
                'kondisi' => ToolEquipment::KONDISI_SERVICEABLE,
                'calibration_expiry' => null,
                'useful_life_end' => Carbon::now()->addMonths(12)->toDateString(),
                'status' => 'Available',
                'location' => 'Gudang Material CGK Rak C-1',
            ],
            [
                'nama' => 'PR-1422 Class B-2 Fuel & Cabin Sealant Semkit',
                'serial_number' => null,
                'type' => ToolEquipment::TYPE_CONSUMABLE,
                'item_kind' => ToolEquipment::KIND_EQUIPMENT,
                'division' => 'CBM',
                'category' => 'Sealant & Chemical',
                'stok' => 8,
                'unit' => 'CAN',
                'min_stock' => 6,
                'airport_id' => $cgkId,
                'kondisi' => ToolEquipment::KONDISI_SERVICEABLE,
                'calibration_expiry' => null,
                'useful_life_end' => Carbon::now()->addMonths(6)->toDateString(),
                'status' => 'Available',
                'location' => 'Cold Storage Chemical CGK',
            ],
            [
                'nama' => 'Safety Wire 0.032" Stainless Steel Spool (1 lb)',
                'serial_number' => null,
                'type' => ToolEquipment::TYPE_CONSUMABLE,
                'item_kind' => ToolEquipment::KIND_TOOLS,
                'division' => 'CBM',
                'category' => 'Hardware & Fasteners',
                'stok' => 5,
                'unit' => 'ROLL',
                'min_stock' => 4,
                'airport_id' => $cgkId,
                'kondisi' => ToolEquipment::KONDISI_SERVICEABLE,
                'calibration_expiry' => null,
                'useful_life_end' => null,
                'status' => 'Available',
                'location' => 'Tool Crib Fasteners Rak D',
            ],

            // CGK - AIEC
            [
                'nama' => 'Fluke 87V Industrial Digital Multimeter',
                'serial_number' => 'MM-CGK-008',
                'type' => ToolEquipment::TYPE_NON_CONSUMABLE,
                'item_kind' => ToolEquipment::KIND_TOOLS,
                'division' => 'AIEC',
                'category' => 'Testing & Electrical',
                'stok' => 3,
                'unit' => 'EA',
                'min_stock' => 2,
                'airport_id' => $cgkId,
                'kondisi' => ToolEquipment::KONDISI_SERVICEABLE,
                'calibration_expiry' => Carbon::now()->addMonths(5)->toDateString(),
                'useful_life_end' => Carbon::now()->addYears(5)->toDateString(),
                'status' => 'Available',
                'location' => 'Calibration Locker 1',
            ],
            [
                'nama' => 'Aircraft Cabin Vacuum Cleaner HEPA 115V 400Hz',
                'serial_number' => 'VC-CGK-009',
                'type' => ToolEquipment::TYPE_NON_CONSUMABLE,
                'item_kind' => ToolEquipment::KIND_EQUIPMENT,
                'division' => 'AIEC',
                'category' => 'Cleaning Equipment',
                'stok' => 1, // KURANG! (min 4)
                'unit' => 'EA',
                'min_stock' => 4,
                'airport_id' => $cgkId,
                'kondisi' => ToolEquipment::KONDISI_UNSERVICEABLE, // Perlu perbaikan
                'calibration_expiry' => null,
                'useful_life_end' => Carbon::now()->addYears(2)->toDateString(),
                'status' => 'Under Repair',
                'location' => 'Line AIEC Room CGK',
            ],
            [
                'nama' => 'Heavy Duty Nitrile Gloves Blue Size L (Box of 100)',
                'serial_number' => null,
                'type' => ToolEquipment::TYPE_CONSUMABLE,
                'item_kind' => ToolEquipment::KIND_EQUIPMENT,
                'division' => 'AIEC',
                'category' => 'Safety / PPE',
                'stok' => 4, // KURANG! (min 15)
                'unit' => 'BOX',
                'min_stock' => 15,
                'airport_id' => $cgkId,
                'kondisi' => ToolEquipment::KONDISI_SERVICEABLE,
                'calibration_expiry' => null,
                'useful_life_end' => Carbon::now()->addYears(2)->toDateString(),
                'status' => 'Available',
                'location' => 'AIEC Supply Rack 1',
            ],

            // SUB - CBM
            [
                'nama' => 'Stahlwille Precision Torque Wrench 1/4" Drive',
                'serial_number' => 'TW-SUB-003',
                'type' => ToolEquipment::TYPE_NON_CONSUMABLE,
                'item_kind' => ToolEquipment::KIND_TOOLS,
                'division' => 'CBM',
                'category' => 'Calibration Equipment',
                'stok' => 2,
                'unit' => 'EA',
                'min_stock' => 2,
                'airport_id' => $subId,
                'kondisi' => ToolEquipment::KONDISI_SERVICEABLE,
                'calibration_expiry' => Carbon::now()->addMonths(4)->toDateString(),
                'useful_life_end' => Carbon::now()->addYears(4)->toDateString(),
                'status' => 'Available',
                'location' => 'Line Tool Room SUB',
            ],
            [
                'nama' => 'Aircraft Cabin Seat Track Pliers & Wire Twister Kit',
                'serial_number' => 'TK-SUB-004',
                'type' => ToolEquipment::TYPE_NON_CONSUMABLE,
                'item_kind' => ToolEquipment::KIND_TOOLS,
                'division' => 'CBM',
                'category' => 'Hand Tools',
                'stok' => 1, // KURANG!
                'unit' => 'SET',
                'min_stock' => 3,
                'airport_id' => $subId,
                'kondisi' => ToolEquipment::KONDISI_SERVICEABLE,
                'calibration_expiry' => null,
                'useful_life_end' => Carbon::now()->addYears(3)->toDateString(),
                'status' => 'Available',
                'location' => 'Line Tool Box SUB-01',
            ],
            [
                'nama' => 'Nylon UV Cable Ties 200mm (Pack of 100)',
                'serial_number' => null,
                'type' => ToolEquipment::TYPE_CONSUMABLE,
                'item_kind' => ToolEquipment::KIND_EQUIPMENT,
                'division' => 'CBM',
                'category' => 'Hardware & Fasteners',
                'stok' => 2, // KURANG! (min 8)
                'unit' => 'PACK',
                'min_stock' => 8,
                'airport_id' => $subId,
                'kondisi' => ToolEquipment::KONDISI_SERVICEABLE,
                'calibration_expiry' => null,
                'useful_life_end' => null,
                'status' => 'Available',
                'location' => 'Rack SUB Part B',
            ],

            // SUB - AIEC
            [
                'nama' => 'Aircraft Cabin Vacuum Cleaner HEPA Filtered 115V',
                'serial_number' => 'VC-SUB-011',
                'type' => ToolEquipment::TYPE_NON_CONSUMABLE,
                'item_kind' => ToolEquipment::KIND_EQUIPMENT,
                'division' => 'AIEC',
                'category' => 'Cleaning Equipment',
                'stok' => 3,
                'unit' => 'EA',
                'min_stock' => 3,
                'airport_id' => $subId,
                'kondisi' => ToolEquipment::KONDISI_SERVICEABLE,
                'calibration_expiry' => null,
                'useful_life_end' => Carbon::now()->addYears(2)->toDateString(),
                'status' => 'Available',
                'location' => 'AIEC Staging Area SUB',
            ],

            // DPS - CBM
            [
                'nama' => 'Aircraft Cabin Seat Track Pliers & Wire Twister Kit',
                'serial_number' => 'TK-DPS-007',
                'type' => ToolEquipment::TYPE_NON_CONSUMABLE,
                'item_kind' => ToolEquipment::KIND_TOOLS,
                'division' => 'CBM',
                'category' => 'Hand Tools',
                'stok' => 4,
                'unit' => 'EA',
                'min_stock' => 3,
                'airport_id' => $dpsId,
                'kondisi' => ToolEquipment::KONDISI_SERVICEABLE,
                'calibration_expiry' => null,
                'useful_life_end' => Carbon::now()->addYears(3)->toDateString(),
                'status' => 'Available',
                'location' => 'Line Transit Box DPS',
            ],

            // BTH - CBM
            [
                'nama' => 'Heavy Duty Hydraulic Stretcher Loading Ramp GSE',
                'serial_number' => 'LR-BTH-002',
                'type' => ToolEquipment::TYPE_NON_CONSUMABLE,
                'item_kind' => ToolEquipment::KIND_EQUIPMENT,
                'division' => 'CBM',
                'category' => 'Safety & GSE',
                'stok' => 1, // KURANG!
                'unit' => 'EA',
                'min_stock' => 2,
                'airport_id' => $bthId,
                'kondisi' => ToolEquipment::KONDISI_SERVICEABLE,
                'calibration_expiry' => Carbon::now()->addMonths(10)->toDateString(),
                'useful_life_end' => Carbon::now()->addYears(6)->toDateString(),
                'status' => 'Available',
                'location' => 'Hanggar 1 GSE Staging BTH',
            ],

            // UPG - CBM
            [
                'nama' => 'Aircraft Paint Thickness Gauge Positector 6000',
                'serial_number' => 'TG-UPG-004',
                'type' => ToolEquipment::TYPE_NON_CONSUMABLE,
                'item_kind' => ToolEquipment::KIND_EQUIPMENT,
                'division' => 'CBM',
                'category' => 'Calibration Equipment',
                'stok' => 1,
                'unit' => 'EA',
                'min_stock' => 1,
                'airport_id' => $upgId,
                'kondisi' => ToolEquipment::KONDISI_SERVICEABLE,
                'calibration_expiry' => Carbon::now()->addMonths(6)->toDateString(),
                'useful_life_end' => Carbon::now()->addYears(4)->toDateString(),
                'status' => 'Available',
                'location' => 'UPG Tool Room',
            ],
            [
                'nama' => 'Lint-Free Aircraft Cleaning Cloth / Cotton Rag',
                'serial_number' => null,
                'type' => ToolEquipment::TYPE_CONSUMABLE,
                'item_kind' => ToolEquipment::KIND_EQUIPMENT,
                'division' => 'AIEC',
                'category' => 'Cleaning Supplies',
                'stok' => 5, // KURANG! (min 20)
                'unit' => 'PACK',
                'min_stock' => 20,
                'airport_id' => $upgId,
                'kondisi' => ToolEquipment::KONDISI_SERVICEABLE,
                'calibration_expiry' => null,
                'useful_life_end' => null,
                'status' => 'Available',
                'location' => 'UPG AIEC Storage',
            ],
        ];

        foreach ($items as $item) {
            if ($item['serial_number']) {
                ToolEquipment::updateOrCreate(['serial_number' => $item['serial_number']], $item);
            } else {
                ToolEquipment::updateOrCreate([
                    'nama' => $item['nama'],
                    'airport_id' => $item['airport_id'],
                    'division' => $item['division'],
                    'type' => $item['type'],
                ], $item);
            }
        }

        // 3. Seed Sample Requests with Shipments
        $this->seedSampleRequests($cgkId, $subId, $bthId);
    }

    private function seedPicAndKorhubAssignments(array $airports): void
    {
        // Remove legacy HUB 1 - JKT & BTN rows if present
        ToolPicAssignment::where('hub_name', 'like', 'HUB %')->delete();

        $hubs = [
            ['name' => 'KORHUB 1', 'stations' => ['CGK', 'HLP', 'CBN'], 'painting' => false],
            ['name' => 'KORHUB 2', 'stations' => ['KNO', 'BTH', 'PLM', 'PDG', 'PKU'], 'painting' => false],
            ['name' => 'KORHUB 3', 'stations' => ['SUB', 'SRG', 'SOC', 'YIA', 'PNK'], 'painting' => false],
            ['name' => 'KORHUB 4', 'stations' => ['DPS', 'LOP', 'KOE', 'BDJ'], 'painting' => false],
            ['name' => 'KORHUB 5', 'stations' => ['UPG', 'BPN', 'MDC', 'AMQ'], 'painting' => false],
            ['name' => 'KORHUB 6', 'stations' => ['DMK'], 'painting' => false],
            ['name' => 'KORHUB 7', 'stations' => ['KUL', 'SZB'], 'painting' => false],
            ['name' => 'KORHUB A/C PAINTING', 'stations' => ['CGK', 'SUB', 'KNO', 'UPG'], 'painting' => true],
        ];

        $users = User::all();
        if ($users->isEmpty()) {
            return;
        }

        $paintingUser = User::role('PIC Painting')->first() ?? $users->first();
        $cbmUser = User::role('PIC CBM')->first() ?? $users->first();
        $aiecUser = User::role('PIC AIEC')->first() ?? $users->first();

        $userIndex = 0;
        foreach ($hubs as $h) {
            $korhubUser = $h['painting'] ? $paintingUser : $users[$userIndex % $users->count()];
            $userIndex++;

            $picCbmUser = $cbmUser ?? $users[$userIndex % $users->count()];
            $userIndex++;

            $picAiecUser = $aiecUser ?? $users[$userIndex % $users->count()];
            $userIndex++;

            foreach ($h['stations'] as $stCode) {
                $apId = $airports[$stCode] ?? null;
                if (! $apId) {
                    continue;
                }

                if ($h['painting']) {
                    ToolPicAssignment::updateOrCreate([
                        'user_id' => $korhubUser->id,
                        'role_type' => ToolPicAssignment::ROLE_KORHUB,
                        'division' => 'PAINTING',
                        'airport_id' => $apId,
                    ], [
                        'hub_name' => $h['name'],
                    ]);

                    ToolPicAssignment::updateOrCreate([
                        'user_id' => $paintingUser->id,
                        'role_type' => ToolPicAssignment::ROLE_PIC,
                        'division' => 'PAINTING',
                        'airport_id' => $apId,
                    ], [
                        'hub_name' => $h['name'],
                    ]);
                } else {
                    ToolPicAssignment::updateOrCreate([
                        'user_id' => $korhubUser->id,
                        'role_type' => ToolPicAssignment::ROLE_KORHUB,
                        'division' => null,
                        'airport_id' => $apId,
                    ], [
                        'hub_name' => $h['name'],
                    ]);

                    ToolPicAssignment::updateOrCreate([
                        'user_id' => $picCbmUser->id,
                        'role_type' => ToolPicAssignment::ROLE_PIC,
                        'division' => 'CBM',
                        'airport_id' => $apId,
                    ], [
                        'hub_name' => $h['name'],
                    ]);

                    ToolPicAssignment::updateOrCreate([
                        'user_id' => $picAiecUser->id,
                        'role_type' => ToolPicAssignment::ROLE_PIC,
                        'division' => 'AIEC',
                        'airport_id' => $apId,
                    ], [
                        'hub_name' => $h['name'],
                    ]);
                }
            }
        }
    }

    private function seedSampleRequests(int $cgkId, int $subId, int $bthId): void
    {
        $firstUser = User::first();
        if (! $firstUser) {
            return;
        }

        // Request 1: Shipped via Flight ID6178 (Reg PK-LGP)
        $req1 = ToolRequest::firstOrCreate([
            'request_no' => 'REQ-TE-202611-0001',
        ], [
            'airport_id' => $subId,
            'division' => 'CBM',
            'requested_by' => $firstUser->id,
            'status' => ToolRequest::STATUS_SHIPPED,
            'urgency' => 'URGENT',
            'reason' => 'Stok Speed Tape dan Seat Track Pliers menipis di line SUB untuk persiapan maintenance malam.',
            'korhub_approved_by' => $firstUser->id,
            'korhub_approved_at' => Carbon::now()->subDays(2),
            'pusat_approved_by' => $firstUser->id,
            'pusat_approved_at' => Carbon::now()->subDay(),
            'is_direct_approval' => false,
        ]);

        ToolRequestItem::firstOrCreate([
            'tool_request_id' => $req1->id,
            'item_name' => '3M 425 Aluminum Speed Tape 2" Heavy Duty',
        ], [
            'item_kind' => ToolEquipment::KIND_EQUIPMENT,
            'type' => ToolEquipment::TYPE_CONSUMABLE,
            'category' => 'Consumables & Tape',
            'unit' => 'ROLL',
            'qty_requested' => 5,
            'qty_approved' => 5,
            'qty_received' => 0,
        ]);

        ToolRequestItem::firstOrCreate([
            'tool_request_id' => $req1->id,
            'item_name' => 'Aircraft Cabin Seat Track Pliers & Wire Twister Kit',
        ], [
            'item_kind' => ToolEquipment::KIND_TOOLS,
            'type' => ToolEquipment::TYPE_NON_CONSUMABLE,
            'category' => 'Hand Tools',
            'unit' => 'SET',
            'qty_requested' => 2,
            'qty_approved' => 2,
            'qty_received' => 0,
        ]);

        ToolShipment::firstOrCreate([
            'tool_request_id' => $req1->id,
            'to_number' => 'TO-TRAX-2026-8891',
        ], [
            'reg' => 'PK-LGP',
            'flight_number' => 'ID6178',
            'description' => 'Speed Tape 5 Roll + Seat Track Pliers 2 Set',
            'notes' => 'Dikirim via penerbangan ID6178 rute CGK-SUB. Titip FO/Cabin Crew.',
            'shipped_by' => $firstUser->id,
            'shipped_at' => Carbon::now()->subHours(6),
            'receipt_status' => ToolShipment::RECEIPT_PENDING,
            'receipt_condition' => ToolEquipment::KONDISI_SERVICEABLE,
        ]);

        ToolRequestLog::firstOrCreate([
            'tool_request_id' => $req1->id,
            'action' => 'shipped',
        ], [
            'user_id' => $firstUser->id,
            'status_from' => ToolRequest::STATUS_PUSAT_APPROVED,
            'status_to' => ToolRequest::STATUS_SHIPPED,
            'note' => 'Dikirim via Flight ID6178 (Reg: PK-LGP), No TO: TO-TRAX-2026-8891',
        ]);

        // Request 2: Submitted (Waiting for Approval)
        $req2 = ToolRequest::firstOrCreate([
            'request_no' => 'REQ-TE-202611-0002',
        ], [
            'airport_id' => $cgkId,
            'division' => 'AIEC',
            'requested_by' => $firstUser->id,
            'status' => ToolRequest::STATUS_SUBMITTED,
            'urgency' => 'NORMAL',
            'reason' => 'Permintaan vacuum cleaner pengganti unit unserviceable dan sarung tangan kerja.',
        ]);

        ToolRequestItem::firstOrCreate([
            'tool_request_id' => $req2->id,
            'item_name' => 'Aircraft Cabin Vacuum Cleaner HEPA 115V 400Hz',
        ], [
            'item_kind' => ToolEquipment::KIND_EQUIPMENT,
            'type' => ToolEquipment::TYPE_NON_CONSUMABLE,
            'category' => 'Cleaning Equipment',
            'unit' => 'EA',
            'qty_requested' => 2,
            'qty_approved' => 2,
            'qty_received' => 0,
        ]);

        ToolRequestItem::firstOrCreate([
            'tool_request_id' => $req2->id,
            'item_name' => 'Heavy Duty Nitrile Gloves Blue Size L (Box of 100)',
        ], [
            'item_kind' => ToolEquipment::KIND_EQUIPMENT,
            'type' => ToolEquipment::TYPE_CONSUMABLE,
            'category' => 'Safety / PPE',
            'unit' => 'BOX',
            'qty_requested' => 10,
            'qty_approved' => 10,
            'qty_received' => 0,
        ]);

        ToolRequestLog::firstOrCreate([
            'tool_request_id' => $req2->id,
            'action' => 'submitted',
        ], [
            'user_id' => $firstUser->id,
            'status_from' => null,
            'status_to' => ToolRequest::STATUS_SUBMITTED,
            'note' => 'Pengajuan request dibuat oleh '.$firstUser->name,
        ]);
    }
}

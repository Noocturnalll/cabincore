<?php

namespace Database\Seeders;

use App\Models\StandardDefectCode;
use Illuminate\Database\Seeder;

class StandardDefectCodeSeeder extends Seeder
{
    public function run(): void
    {
        StandardDefectCode::truncate();

        $defects = [
            // ATA 25-20 Passenger Seats
            [
                'code' => 'CAB-2520-01',
                'ata_chapter' => '25-20',
                'item_group' => 'Passenger Seat',
                'defect_title' => 'Passenger seat recline mechanism jammed / inoperative',
                'severity' => StandardDefectCode::SEVERITY_NORMAL,
                'suggested_action' => 'Inspect recline hydraulic cylinder & cable. Adjust tension or replace cylinder.',
            ],
            [
                'code' => 'CAB-2520-02',
                'ata_chapter' => '25-20',
                'item_group' => 'Passenger Seat',
                'defect_title' => 'Meal tray table latch broken / table dropping uncommanded',
                'severity' => StandardDefectCode::SEVERITY_NORMAL,
                'suggested_action' => 'Replace tray table latch hook kit and test spring retention.',
            ],
            [
                'code' => 'CAB-2520-03',
                'ata_chapter' => '25-20',
                'item_group' => 'Passenger Seat',
                'defect_title' => 'Seat armrest loose / hinge mounting screw sheared',
                'severity' => StandardDefectCode::SEVERITY_NORMAL,
                'suggested_action' => 'Tighten hinge pivot hardware or replace armrest assembly if mounting bracket cracked.',
            ],
            [
                'code' => 'CAB-2520-04',
                'ata_chapter' => '25-20',
                'item_group' => 'Passenger Seat',
                'defect_title' => 'Seatbelt buckle jammed / webbing frayed beyond limit',
                'severity' => StandardDefectCode::SEVERITY_URGENT,
                'suggested_action' => 'Immediate replacement of seatbelt assembly. Do not occupy seat if not replaced.',
            ],
            [
                'code' => 'CAB-2520-05',
                'ata_chapter' => '25-20',
                'item_group' => 'Passenger Seat',
                'defect_title' => 'Bottom / back seat cushion torn or velcro detached',
                'severity' => StandardDefectCode::SEVERITY_NORMAL,
                'suggested_action' => 'Replace dress cover or cushion foam with serviceable spare.',
            ],

            // ATA 25-25 Overhead Bins
            [
                'code' => 'CAB-2525-01',
                'ata_chapter' => '25-25',
                'item_group' => 'Overhead Stowage Bin',
                'defect_title' => 'Overhead bin door latch mechanism broken / fail to secure',
                'severity' => StandardDefectCode::SEVERITY_URGENT,
                'suggested_action' => 'Replace latch assembly P/N OHB-LATCH. Apply INOP placard if deferral authorized by MEL.',
            ],
            [
                'code' => 'CAB-2525-02',
                'ata_chapter' => '25-25',
                'item_group' => 'Overhead Stowage Bin',
                'defect_title' => 'Overhead bin gas damper cylinder leaking / door heavy to lift',
                'severity' => StandardDefectCode::SEVERITY_NORMAL,
                'suggested_action' => 'Replace gas spring strut assembly.',
            ],

            // ATA 25-40 Lavatory
            [
                'code' => 'CAB-2540-01',
                'ata_chapter' => '25-40',
                'item_group' => 'Lavatory',
                'defect_title' => 'Lavatory bi-fold door hinge binding / hard to lock from inside',
                'severity' => StandardDefectCode::SEVERITY_NORMAL,
                'suggested_action' => 'Clean guide track, lubricate hinge pins or adjust top roller carriage.',
            ],
            [
                'code' => 'CAB-2540-02',
                'ata_chapter' => '25-40',
                'item_group' => 'Lavatory',
                'defect_title' => 'Lavatory faucet continuous dripping / water timer valve stuck',
                'severity' => StandardDefectCode::SEVERITY_NORMAL,
                'suggested_action' => 'Overhaul cartridge valve or isolate water shut-off valve if leaking excessively.',
            ],
            [
                'code' => 'CAB-2540-03',
                'ata_chapter' => '25-40',
                'item_group' => 'Lavatory',
                'defect_title' => 'Lavatory vacuum flush push switch inoperative',
                'severity' => StandardDefectCode::SEVERITY_URGENT,
                'suggested_action' => 'Inspect microswitch wiring, reset circuit breaker, or replace push button assembly.',
            ],
            [
                'code' => 'CAB-2540-04',
                'ata_chapter' => '25-40',
                'item_group' => 'Lavatory',
                'defect_title' => 'Lavatory waste flap door spring broken (fire containment hazard)',
                'severity' => StandardDefectCode::SEVERITY_NO_GO,
                'suggested_action' => 'Flap must seal completely for halon fire protection. Replace return spring immediately.',
            ],

            // ATA 25-30 Galley
            [
                'code' => 'CAB-2530-01',
                'ata_chapter' => '25-30',
                'item_group' => 'Galley Equipment',
                'defect_title' => 'Meal cart retaining latch (turn button) worn / will not lock trolley',
                'severity' => StandardDefectCode::SEVERITY_URGENT,
                'suggested_action' => 'Replace secondary turn latch. Trolley must be restrained prior to departure.',
            ],
            [
                'code' => 'CAB-2530-02',
                'ata_chapter' => '25-30',
                'item_group' => 'Galley Equipment',
                'defect_title' => 'Galley standard unit / container door latch defective',
                'severity' => StandardDefectCode::SEVERITY_NORMAL,
                'suggested_action' => 'Replace latch handle or exchange box with serviceable unit.',
            ],
            [
                'code' => 'CAB-2530-03',
                'ata_chapter' => '25-30',
                'item_group' => 'Galley Equipment',
                'defect_title' => 'Galley oven door seal torn / heating element trip breaker',
                'severity' => StandardDefectCode::SEVERITY_NORMAL,
                'suggested_action' => 'Replace perimeter silicone gasket or pull & collar C/B per MEL 25-30.',
            ],

            // ATA 35-20 Emergency / Passenger Oxygen
            [
                'code' => 'CAB-3520-01',
                'ata_chapter' => '35-20',
                'item_group' => 'Emergency Equipment',
                'defect_title' => 'PSU passenger oxygen compartment door unlatched in flight',
                'severity' => StandardDefectCode::SEVERITY_URGENT,
                'suggested_action' => 'Re-stow oxygen masks per AMM procedure. Check latch solenoid mechanical engagement.',
            ],

            // ATA 33-20 Lighting
            [
                'code' => 'CAB-3320-01',
                'ata_chapter' => '33-20',
                'item_group' => 'Cabin Lighting',
                'defect_title' => 'Passenger reading light bulb / lens cover missing or inop',
                'severity' => StandardDefectCode::SEVERITY_NORMAL,
                'suggested_action' => 'Replace LED lamp module or lens snap cover.',
            ],
            [
                'code' => 'CAB-3320-02',
                'ata_chapter' => '33-20',
                'item_group' => 'Cabin Lighting',
                'defect_title' => 'Floor proximity emergency escape path lighting segment broken',
                'severity' => StandardDefectCode::SEVERITY_NO_GO,
                'suggested_action' => 'Floor photoluminescent track or wiring damaged. Must rectify before dispatch.',
            ],
        ];

        foreach ($defects as $defect) {
            StandardDefectCode::create($defect);
        }
    }
}

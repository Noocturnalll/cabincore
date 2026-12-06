<?php

namespace Tests\Feature;

use App\Helpers\RoleHelper;
use App\Livewire\Modules\TransitCheck\Index as TransitCheckIndex;
use App\Models\AircraftCleaning;
use App\Models\CmlLog;
use App\Models\DmiLog;
use App\Models\NsrdiLog;
use App\Models\TransitCheck;
use App\Models\User;
use App\Models\WoLog;
use App\Services\Dashboard\DashboardSummarySyncService;
use Database\Seeders\RegistryPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class TransitCheckDailyReportTest extends TestCase
{
    use RefreshDatabase;

    private function makeAdmin(): User
    {
        $this->seed(RegistryPermissionSeeder::class);

        $user = User::factory()->create([
            'status' => 'active',
            'is_default_password' => false,
            'station' => 'CGK',
        ]);
        $user->assignRole(RoleHelper::SUPER_ADMIN);

        return $user;
    }

    public function test_transit_check_cbm_and_aiec_pull_live_from_daily_report_tables(): void
    {
        $admin = $this->makeAdmin();

        // Dummy/legacy transit_checks row that must NOT be surfaced when real Daily Report exists
        TransitCheck::create([
            'category' => 'cbm',
            'flight' => 'DUMMY-999',
            'reg' => 'PK-DUM',
            'route' => 'CGK - DPS',
            'station' => 'CGK',
            'status' => 'Cleared',
        ]);

        // Daily Report CBM sources (including TRANSIT CHECKPERFORM typo)
        $cmlTransit = CmlLog::create([
            'aircraft_registration' => 'PK-LFY',
            'station' => 'SUB',
            'date' => '2026-10-18',
            'operator' => 'Lion Air',
            'no_doc' => 'E0449405',
            'description' => 'DURING TRANSIT CHECKPERFORM COVER LIGHT LOOSE RECTIFIED',
            'start_perform' => '08:15',
            'finish_perform' => '08:45',
            'mp1' => 'Andi Teknisi',
            'status' => 'Closed',
        ]);
        $this->assertSame('TRANSIT', $cmlTransit->fresh()->kind);

        // Non-transit CML must NOT appear in Transit Check
        CmlLog::create([
            'aircraft_registration' => 'PK-DEF',
            'station' => 'CGK',
            'date' => '2026-10-18',
            'no_doc' => 'E0449999',
            'description' => 'REPLACED SEAT CUSHION 12A',
            'status' => 'Closed',
        ]);

        WoLog::create([
            'wo_number' => 'WO-TC-101',
            'aircraft_registration' => 'PK-WOO',
            'act_station' => 'CGK',
            'plan_station' => 'CGK',
            'date' => '2026-10-18',
            'description' => 'TRANSIT CHECK WALKTHROUGH CABIN',
            'status' => 'Closed',
            'is_submitted' => true,
        ]);

        DmiLog::create([
            'dmi_number' => 'DMI-TC-202',
            'aircraft_registration' => 'PK-DMM',
            'act_station' => 'UPG',
            'plan_station' => 'UPG',
            'date' => '2026-10-18',
            'description' => 'FOUND DURING TRANSIT INSPECTION TRAY TABLE 05A',
            'status' => 'Closed',
            'is_submitted' => true,
        ]);

        NsrdiLog::create([
            'nsrdi_number' => 'NSR-TC-303',
            'aircraft_registration' => 'PK-NSR',
            'category' => 'CBM',
            'act_station' => 'CGK',
            'plan_station' => 'CGK',
            'report_date' => '2026-10-18',
            'ac_status' => 'TRANSIT',
            'description' => 'CABIN CARPET SPOT FIX ON TRANSIT',
            'status' => 'Closed',
            'is_submitted' => true,
        ]);

        // Painting NSRDI with ac_status=TRANSIT must NOT pollute CBM Transit Check
        NsrdiLog::create([
            'nsrdi_number' => 'PNT-TRANSIT-9',
            'aircraft_registration' => 'PK-PNT',
            'category' => 'PAINTING',
            'act_station' => 'CGK',
            'plan_station' => 'CGK',
            'report_date' => '2026-10-18',
            'ac_status' => 'TRANSIT',
            'description' => 'PPO AT LOWER WING',
            'status' => 'Closed',
            'is_submitted' => true,
        ]);

        // Daily Report AIEC Transit vs non-transit cleaning rows
        AircraftCleaning::create([
            'aircraft_registration' => 'PK-BKP',
            'station' => 'UPG',
            'date' => '2026-10-18',
            'shift' => 'Malam',
            'type' => 'Transit',
            'task_type' => 'UNSCHEDULE',
            'ref_no' => 'ID6264',
            'operator' => 'Batik Air',
            'man_power' => 2,
            'man_hour' => 0.17,
            'mp_ids' => '251635, 141588',
            'start_at' => '2026-10-18 05:35:00',
            'end_at' => '2026-10-18 05:40:00',
            'status' => 'Closed',
            'import_source' => 'aiec_report',
        ]);

        AircraftCleaning::create([
            'aircraft_registration' => 'PK-NOTTR',
            'station' => 'CGK',
            'date' => '2026-10-18',
            'shift' => 'Malam',
            'type' => 'DCI',
            'ref_no' => 'DCI-SKIP',
            'status' => 'Closed',
            'import_source' => 'aiec_report',
        ]);

        // Check CBM tab shows real Daily Report CBM rows only
        $component = Livewire::actingAs($admin)
            ->test(TransitCheckIndex::class)
            ->assertSee('E0449405')
            ->assertSee('WO-TC-101')
            ->assertSee('DMI-TC-202')
            ->assertSee('NSR-TC-303')
            ->assertDontSee('E0449999')
            ->assertDontSee('PNT-TRANSIT-9')
            ->assertDontSee('DUMMY-999');

        // Filter by station UPG shows only UPG CBM row
        $component->set('stationFilter', 'UPG')
            ->assertSee('DMI-TC-202')
            ->assertDontSee('WO-TC-101');

        // Switch to AIEC tab and clear station filter
        $component->set('stationFilter', '')
            ->call('setTab', 'aiec')
            ->assertSee('PK-BKP')
            ->assertSee('ID6264')
            ->assertSee('05:35 - 05:40')
            ->assertDontSee('PK-NOTTR');

        // Dashboard / Overview support summary uses live Daily Report counts (4 CBM + 1 AIEC = 5)
        $summary = app(DashboardSummarySyncService::class)->buildSupportSummary();
        $this->assertSame(5, $summary['transit_total']);

        // Aircraft Cleaning Transit route resolves Hub + Transit component cleanly (no missing class)
        $this->actingAs($admin)
            ->get('/modules/aircraft-cleaning/transit')
            ->assertRedirect('/modules/aircraft-cleaning?tipe=transit');
        $this->actingAs($admin)
            ->get('/modules/aircraft-cleaning?tipe=transit')
            ->assertOk()
            ->assertSee('Transit Cleaning');
    }
}

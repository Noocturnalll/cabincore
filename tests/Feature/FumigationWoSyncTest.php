<?php

namespace Tests\Feature;

use App\Helpers\RoleHelper;
use App\Livewire\Modules\Fumigation\Index;
use App\Models\Aircraft;
use App\Models\DailyJobAssignment;
use App\Models\FumigationWo;
use App\Models\User;
use App\Models\WoLog;
use App\Services\Fumigation\FumigationMonitoringService;
use App\Services\Fumigation\FumigationWoSyncService;
use App\Services\JobDesk\StationJobAggregator;
use Carbon\Carbon;
use Database\Seeders\RegistryPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class FumigationWoSyncTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $this->seed(RegistryPermissionSeeder::class);
        $user = User::factory()->create([
            'is_default_password' => false,
            'status' => 'active',
        ]);
        $user->assignRole(RoleHelper::SUPER_ADMIN);

        return $user;
    }

    public function test_only_genuine_fumigation_wo_logs_sync_excluding_pest_control_bait_bit_and_disinsection(): void
    {
        $today = now()->toDateString();

        $dja = DailyJobAssignment::create([
            'aircraft_registration' => 'PK-WJL',
            'date' => $today,
            'task_id' => '1809409',
            'job_type' => 'R01/WO',
            'description' => 'FUMIGASI',
            'station' => 'DPS',
        ]);

        // 1. DJA WO (planned) matching FUMIGASI -> MUST sync
        $plannedWo = WoLog::create([
            'dja_id' => $dja->id,
            'wo_number' => '1809409',
            'aircraft_registration' => 'PK-WJL',
            'date' => $today,
            'plan_station' => 'DPS',
            'act_station' => 'DPS',
            'operator' => 'IW',
            'work_group' => 'WG 12',
            'status' => 'Open',
            'description' => 'FUMIGASI',
            'task_card' => 'GEN-EA-25-002-IDN',
            'task_card_description' => 'AIRCRAFT FUMIGATION',
        ]);

        // 2. Unplanned WO matching AIRCRAFT FUMIGATION with trailing suffix -> MUST sync
        $unplannedWo = WoLog::create([
            'dja_id' => null,
            'wo_number' => '2338197',
            'aircraft_registration' => 'PK-SGD',
            'date' => $today,
            'act_station' => 'CGK',
            'operator' => 'JT',
            'work_group' => 'WG 05',
            'description' => 'AIRCRAFT FUMIGATION FOR A320',
            'task_card' => 'GEN-EA-25-002-IDN',
        ]);

        // 3. Unplanned WO with task_card_description suffix FOR ATR -> MUST sync
        $atrWo = WoLog::create([
            'dja_id' => null,
            'wo_number' => '2338198',
            'aircraft_registration' => 'PK-WGA',
            'date' => $today,
            'act_station' => 'DPS',
            'operator' => 'IW',
            'work_group' => 'WG 06',
            'description' => 'FUMIGASI ATR',
            'task_card_description' => 'AIRCRAFT FUMIGATION FOR ATR',
            'task_card' => 'ATR-EA-25-002-IDN',
        ]);

        // 4. Excluded non-"AIRCRAFT FUMIGATION" jobs -> MUST NOT sync
        $excluded = [
            ['wo_number' => 'EX-FUM-PLAIN', 'description' => 'FUMIGASI', 'task_card' => 'GEN-EA-25-002-IDN'],
            ['wo_number' => 'EX-FUM-CABIN', 'description' => 'FUMIGASI CABIN', 'task_card' => 'GEN-EA-25-002-IDN'],
            ['wo_number' => 'EX-PEST-1', 'description' => 'AIRCRAFT PEST CONTROL APPLICATION GUIDE', 'task_card' => 'GEN-INT-12-001-IDN'],
            ['wo_number' => 'EX-BAIT-1', 'description' => 'PEST CONTROL BAIT STATION INSPECTION', 'task_card' => 'A330-EA-25-384-IDN'],
            ['wo_number' => 'EX-BIT-1', 'description' => 'PEST CONTROL BIT STATION INSPECTION', 'task_card' => 'A330-EA-25-384-IDN'],
            ['wo_number' => 'EX-DIS-1', 'description' => 'AIRCRAFT DISINSECTION CHECK', 'task_card' => 'GEN-12-002'],
            ['wo_number' => 'EX-FOG-1', 'description' => 'CABIN FOGGING TREATMENT', 'task_card' => 'GEN-12-003'],
            ['wo_number' => 'EX-WAT-1', 'description' => 'DISINFECTION OF POTABLE WATER SYSTEM', 'task_card' => 'ATA-38-001'],
        ];

        foreach ($excluded as $row) {
            WoLog::create([
                'dja_id' => null,
                'wo_number' => $row['wo_number'],
                'aircraft_registration' => 'PK-LQP',
                'date' => $today,
                'act_station' => 'CGK',
                'description' => $row['description'],
                'task_card' => $row['task_card'],
            ]);
        }

        $this->assertDatabaseHas('fumigation_wos', [
            'wo_log_id' => $plannedWo->id,
            'wo_number' => '1809409',
            'aircraft_registration' => 'PK-WJL',
            'station' => 'DPS',
            'status' => 'Open',
            'source' => 'DJA WO',
        ]);

        $this->assertDatabaseHas('fumigation_wos', [
            'wo_log_id' => $unplannedWo->id,
            'wo_number' => '2338197',
            'aircraft_registration' => 'PK-SGD',
            'station' => 'CGK',
            'status' => 'Closed',
            'source' => 'Unplanned WO',
        ]);

        $this->assertDatabaseHas('fumigation_wos', [
            'wo_log_id' => $atrWo->id,
            'wo_number' => '2338198',
            'aircraft_registration' => 'PK-WGA',
            'station' => 'DPS',
            'status' => 'Closed',
            'source' => 'Unplanned WO',
        ]);

        foreach ($excluded as $row) {
            $this->assertDatabaseMissing('fumigation_wos', [
                'wo_number' => $row['wo_number'],
            ]);
        }
    }

    public function test_mount_backfills_fumigation_only_and_prunes_stale_non_fumigation_synced_rows(): void
    {
        $user = $this->admin();
        $today = now()->toDateString();

        $dja = DailyJobAssignment::create([
            'aircraft_registration' => 'PK-LBK',
            'date' => $today,
            'task_id' => '2311401',
            'job_type' => 'R01/WO',
            'description' => 'FUMIGASI',
            'station' => 'CGK',
        ]);

        // Insert directly into DB to bypass WoLog Eloquent events and test mount backfill + cleanup
        DB::table('wo_logs')->insert([
            [
                'dja_id' => $dja->id,
                'wo_number' => '2311401',
                'aircraft_registration' => 'PK-LBK',
                'date' => $today,
                'plan_station' => 'CGK',
                'act_station' => 'CGK',
                'status' => 'Open',
                'description' => 'AIRCRAFT FUMIGATION',
                'task_card' => 'GEN-EA-25-002-IDN',
                'is_submitted' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'dja_id' => null,
                'wo_number' => '2324666',
                'aircraft_registration' => 'PK-WHF',
                'date' => $today,
                'plan_station' => 'KNO',
                'act_station' => 'KNO',
                'status' => 'Closed',
                'description' => 'AIRCRAFT FUMIGATION FOR ATR',
                'task_card' => 'GEN-EA-25-002-IDN',
                'is_submitted' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $staleWoId = DB::table('wo_logs')->insertGetId([
            'dja_id' => null,
            'wo_number' => '9900111',
            'aircraft_registration' => 'PK-PST',
            'date' => $today,
            'plan_station' => 'CGK',
            'act_station' => 'CGK',
            'status' => 'Closed',
            'description' => 'AIRCRAFT PEST CONTROL APPLICATION GUIDE',
            'task_card' => 'GEN-INT-12-001-IDN',
            'is_submitted' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Seed stale false-positive synced rows and one Manual Record
        FumigationWo::create([
            'wo_log_id' => $staleWoId,
            'wo_number' => '9900111',
            'aircraft_registration' => 'PK-PST',
            'date' => $today,
            'station' => 'CGK',
            'description' => 'AIRCRAFT PEST CONTROL APPLICATION GUIDE',
            'status' => 'Closed',
            'source' => 'Unplanned WO',
        ]);

        FumigationWo::create([
            'wo_number' => 'STALE-BAIT-01',
            'aircraft_registration' => 'PK-LEJ',
            'date' => $today,
            'station' => 'CGK',
            'description' => 'PEST CONTROL BAIT STATION INSPECTION',
            'status' => 'Open',
            'source' => 'DJA WO',
        ]);

        $manual = FumigationWo::create([
            'wo_number' => 'MAN-KEEP-01',
            'aircraft_registration' => 'PK-MAN',
            'date' => $today,
            'station' => 'CGK',
            'description' => 'Manual Fumigation Override Note',
            'status' => 'Closed',
            'source' => 'Manual Record',
        ]);

        Livewire::actingAs($user)
            ->test(Index::class)
            ->assertOk()
            ->assertSee('2311401')
            ->assertSee('2324666')
            ->assertSee('MAN-KEEP-01')
            ->assertDontSee('9900111')
            ->assertDontSee('STALE-BAIT-01')
            ->set('sourceFilter', 'DJA WO')
            ->assertSee('2311401')
            ->assertDontSee('2324666')
            ->set('sourceFilter', 'Unplanned WO')
            ->assertSee('2324666')
            ->assertDontSee('2311401')
            ->set('sourceFilter', '')
            ->set('statusFilter', 'Open')
            ->assertSee('2311401')
            ->assertDontSee('2324666');

        $this->assertDatabaseMissing('fumigation_wos', ['wo_number' => '9900111']);
        $this->assertDatabaseMissing('fumigation_wos', ['wo_number' => 'STALE-BAIT-01']);
        $this->assertDatabaseHas('fumigation_wos', ['id' => $manual->id]);

        $stats = app(FumigationWoSyncService::class)->syncAllFromWoLogs();
        $this->assertSame(0, $stats['removed']);
    }

    public function test_editing_chemical_and_dosage_on_synced_wo_is_preserved_when_wo_log_updates(): void
    {
        $user = $this->admin();
        $today = now()->toDateString();

        $dja = DailyJobAssignment::create([
            'aircraft_registration' => 'PK-SJA',
            'date' => $today,
            'task_id' => '2305269',
            'job_type' => 'R01/WO',
            'description' => 'AIRCRAFT FUMIGATION',
            'station' => 'CGK',
        ]);

        $woLog = WoLog::create([
            'dja_id' => $dja->id,
            'wo_number' => '2305269',
            'aircraft_registration' => 'PK-SJA',
            'date' => $today,
            'act_station' => 'CGK',
            'status' => 'Open',
            'description' => 'AIRCRAFT FUMIGATION',
        ]);

        $fumi = FumigationWo::where('wo_log_id', $woLog->id)->firstOrFail();

        Livewire::actingAs($user)
            ->test(Index::class)
            ->call('openEditModal', $fumi->id)
            ->set('chemical_used', 'Permethrin 10%')
            ->set('dosage', '2 Canister')
            ->set('performed_by', 'Team Bravo')
            ->call('save')
            ->assertHasNoErrors();

        $fumi->refresh();
        $this->assertSame('Permethrin 10%', $fumi->chemical_used);
        $this->assertSame('2 Canister', $fumi->dosage);
        $this->assertSame('Team Bravo', $fumi->performed_by);
        $this->assertSame('DJA WO', $fumi->source);

        $closeDate = now()->addDay()->toDateString();
        $woLog->update([
            'status' => 'Closed',
            'close_date' => $closeDate,
        ]);

        $fumi->refresh();
        $this->assertSame('Closed', $fumi->status);
        $this->assertSame($closeDate, $fumi->date?->toDateString());
        $this->assertSame('Permethrin 10%', $fumi->chemical_used);
        $this->assertSame('2 Canister', $fumi->dosage);
        $this->assertSame('Team Bravo', $fumi->performed_by);
    }

    public function test_deleting_synced_wo_log_removes_synced_fumigation_but_keeps_manual_records(): void
    {
        $today = now()->toDateString();

        $manual = FumigationWo::create([
            'wo_number' => 'WO-MANUAL-001',
            'aircraft_registration' => 'PK-LQP',
            'date' => $today,
            'station' => 'CGK',
            'description' => 'Manual Fumigation Record',
            'status' => 'Closed',
            'source' => 'Manual Record',
        ]);

        $woLog = WoLog::create([
            'dja_id' => null,
            'wo_number' => '2333896',
            'aircraft_registration' => 'PK-LFO',
            'date' => $today,
            'act_station' => 'SUB',
            'description' => 'AIRCRAFT FUMIGATION FOR 320',
        ]);

        $this->assertDatabaseHas('fumigation_wos', ['wo_log_id' => $woLog->id]);

        $woLog->delete();

        $this->assertDatabaseMissing('fumigation_wos', ['wo_log_id' => $woLog->id]);
        $this->assertDatabaseHas('fumigation_wos', ['id' => $manual->id]);
    }

    public function test_job_desk_aggregator_does_not_duplicate_wo_log_synced_fumigation_wos(): void
    {
        $user = $this->admin();
        $today = now()->toDateString();

        $dja = DailyJobAssignment::create([
            'aircraft_registration' => 'PK-WJL',
            'date' => $today,
            'task_id' => '1809499',
            'job_type' => 'R01/WO',
            'description' => 'FUMIGASI',
            'station' => 'DPS',
        ]);

        WoLog::create([
            'dja_id' => $dja->id,
            'wo_number' => '1809499',
            'aircraft_registration' => 'PK-WJL',
            'date' => $today,
            'plan_station' => 'DPS',
            'act_station' => 'DPS',
            'status' => 'Open',
            'description' => 'AIRCRAFT FUMIGATION',
        ]);

        FumigationWo::create([
            'wo_number' => 'WO-FUM-ONLY',
            'aircraft_registration' => 'PK-CGK',
            'date' => $today,
            'station' => 'CGK',
            'description' => 'Standalone Fumigation Record',
            'status' => 'Open',
            'source' => 'Manual Record',
        ]);

        $collected = app(StationJobAggregator::class)->collect($user, ['tab' => 'active']);
        $items = $collected['items'];

        $matchingSynced = $items->where('doc_no', '1809499');
        $this->assertCount(1, $matchingSynced);
        $this->assertSame('wo', $matchingSynced->first()['source_key']);

        $matchingStandalone = $items->where('doc_no', 'WO-FUM-ONLY');
        $this->assertCount(1, $matchingStandalone);
        $this->assertSame('fumigation', $matchingStandalone->first()['source_key']);
    }

    public function test_monitoring_interval_tab_calculates_due_dates_for_all_five_airlines(): void
    {
        $user = $this->admin();
        $today = now()->startOfDay();

        // Create aircraft across all 5 monitored airlines
        Aircraft::create(['registration' => 'PK-BTK1', 'tipe' => 'A320', 'maskapai' => 'Batik Air', 'status' => 'Aktif']);
        Aircraft::create(['registration' => 'PK-LNI1', 'tipe' => 'B737', 'maskapai' => 'Lion Air', 'status' => 'Aktif']);
        Aircraft::create(['registration' => 'PK-SAJ1', 'tipe' => 'A320', 'maskapai' => 'Super Air Jet', 'status' => 'Aktif']);
        Aircraft::create(['registration' => 'HS-SLK1', 'tipe' => 'B737', 'maskapai' => 'Thai Lion Air', 'status' => 'Aktif']);
        Aircraft::create(['registration' => 'PK-WON1', 'tipe' => 'ATR72', 'maskapai' => 'Wings Air', 'status' => 'Aktif']);
        Aircraft::create(['registration' => 'PK-WON2', 'tipe' => 'ATR72', 'maskapai' => 'Wings Air', 'status' => 'Aktif']);

        // Batik (ID = 1 month): closed 40 days ago -> OVERDUE
        $btkDate = $today->copy()->subDays(40);
        FumigationWo::create([
            'wo_number' => 'WO-ID-01',
            'aircraft_registration' => 'PK-BTK1',
            'date' => $btkDate->toDateString(),
            'station' => 'CGK',
            'operator' => 'ID',
            'description' => 'FUMIGASI BATIK',
            'status' => 'Closed',
            'source' => 'Manual Record',
        ]);

        // Lion (JT = 3 months): closed 85 days ago -> DUE_SOON (<= 14 days left)
        $jtDate = $today->copy()->subMonthsNoOverflow(3)->addDays(5);
        FumigationWo::create([
            'wo_number' => 'WO-JT-01',
            'aircraft_registration' => 'PK-LNI1',
            'date' => $jtDate->toDateString(),
            'station' => 'CGK',
            'operator' => 'JT',
            'description' => 'FUMIGASI LION',
            'status' => 'Closed',
            'source' => 'Manual Record',
        ]);

        // Open WO for Lion should display badge in Monitoring tab
        FumigationWo::create([
            'wo_number' => 'WO-JT-OPEN',
            'aircraft_registration' => 'PK-LNI1',
            'date' => $today->toDateString(),
            'station' => 'CGK',
            'operator' => 'JT',
            'description' => 'FUMIGASI LION SCHEDULED',
            'status' => 'Open',
            'source' => 'Manual Record',
        ]);

        // Super Air Jet (IU = 3 months): closed 15 days ago -> COMPLIANT
        $iuDate = $today->copy()->subDays(15);
        FumigationWo::create([
            'wo_number' => 'WO-IU-01',
            'aircraft_registration' => 'PK-SAJ1',
            'date' => $iuDate->toDateString(),
            'station' => 'CGK',
            'operator' => 'IU',
            'description' => 'FUMIGASI SAJ',
            'status' => 'Closed',
            'source' => 'Manual Record',
        ]);

        // Thai Lion (SL = 3 months): closed 100 days ago -> OVERDUE
        $slDate = $today->copy()->subDays(100);
        FumigationWo::create([
            'wo_number' => 'WO-SL-01',
            'aircraft_registration' => 'HS-SLK1',
            'date' => $slDate->toDateString(),
            'station' => 'DMK',
            'operator' => 'SL',
            'description' => 'FUMIGASI THAI LION',
            'status' => 'Closed',
            'source' => 'Manual Record',
        ]);

        // Wings (IW = 6 months): closed 2 months ago -> COMPLIANT; PK-WON2 has no record -> NO_RECORD
        $iwDate = $today->copy()->subMonthsNoOverflow(2);
        FumigationWo::create([
            'wo_number' => 'WO-IW-01',
            'aircraft_registration' => 'PK-WON1',
            'date' => $iwDate->toDateString(),
            'station' => 'DPS',
            'operator' => 'IW',
            'description' => 'FUMIGASI WINGS',
            'status' => 'Closed',
            'source' => 'Manual Record',
        ]);

        $monitoring = app(FumigationMonitoringService::class)->buildMonitoring([], $today);
        $byReg = $monitoring['rows']->keyBy('aircraft_registration');

        $this->assertSame(1, $byReg['PK-BTK1']['interval_months']);
        $this->assertSame($btkDate->copy()->addMonthsNoOverflow(1)->toDateString(), $byReg['PK-BTK1']['next_due_date']);
        $this->assertSame('OVERDUE', $byReg['PK-BTK1']['monitoring_status']);

        $this->assertSame(3, $byReg['PK-LNI1']['interval_months']);
        $this->assertSame($jtDate->copy()->addMonthsNoOverflow(3)->toDateString(), $byReg['PK-LNI1']['next_due_date']);
        $this->assertSame('DUE_SOON', $byReg['PK-LNI1']['monitoring_status']);
        $this->assertSame('WO-JT-OPEN', $byReg['PK-LNI1']['open_wo_number']);

        $this->assertSame(3, $byReg['PK-SAJ1']['interval_months']);
        $this->assertSame($iuDate->copy()->addMonthsNoOverflow(3)->toDateString(), $byReg['PK-SAJ1']['next_due_date']);
        $this->assertSame('COMPLIANT', $byReg['PK-SAJ1']['monitoring_status']);

        $this->assertSame(3, $byReg['HS-SLK1']['interval_months']);
        $this->assertSame($slDate->copy()->addMonthsNoOverflow(3)->toDateString(), $byReg['HS-SLK1']['next_due_date']);
        $this->assertSame('OVERDUE', $byReg['HS-SLK1']['monitoring_status']);

        $this->assertSame(6, $byReg['PK-WON1']['interval_months']);
        $this->assertSame($iwDate->copy()->addMonthsNoOverflow(6)->toDateString(), $byReg['PK-WON1']['next_due_date']);
        $this->assertSame('COMPLIANT', $byReg['PK-WON1']['monitoring_status']);

        $this->assertSame(6, $byReg['PK-WON2']['interval_months']);
        $this->assertNull($byReg['PK-WON2']['next_due_date']);
        $this->assertSame('NO_RECORD', $byReg['PK-WON2']['monitoring_status']);

        $this->assertSame([
            'total' => 6,
            'compliant' => 2,
            'due_soon' => 1,
            'overdue' => 2,
            'no_record' => 1,
        ], $monitoring['summary']);

        // Livewire Monitoring tab rendering, filters, and quick "+ Catat" prefill
        Livewire::actingAs($user)
            ->test(Index::class)
            ->assertOk()
            ->call('setTab', 'monitoring')
            ->assertSee('Monitoring Interval')
            ->assertSee('PK-BTK1')
            ->assertSee('PK-LNI1')
            ->assertSee('WO-JT-OPEN')
            ->assertSee('PK-SAJ1')
            ->assertSee('HS-SLK1')
            ->assertSee('PK-WON1')
            ->assertSee('PK-WON2')
            ->call('setAirlineFilter', 'IW')
            ->assertSee('PK-WON1')
            ->assertSee('PK-WON2')
            ->assertDontSee('PK-BTK1')
            ->call('setAirlineFilter', '')
            ->set('monitoringStatusFilter', 'OVERDUE')
            ->assertSee('PK-BTK1')
            ->assertSee('HS-SLK1')
            ->assertDontSee('PK-SAJ1')
            ->call('openCreateModal', 'PK-BTK1')
            ->assertSet('showModal', true)
            ->assertSet('aircraft_registration', 'PK-BTK1');
    }

    public function test_view_only_user_cannot_mutate_fumigation_via_livewire_actions(): void
    {
        $role = \Spatie\Permission\Models\Role::findOrCreate('Fumigation Viewer', 'web');
        $perm = \Spatie\Permission\Models\Permission::findOrCreate('module.fumigation.view', 'web');
        $role->syncPermissions([$perm]);

        $viewer = User::factory()->create([
            'is_default_password' => false,
            'status' => 'active',
            'station' => 'CGK',
        ]);
        $viewer->assignRole($role);

        Livewire::actingAs($viewer)
            ->test(Index::class)
            ->assertOk()
            ->call('syncFromWoLogs')
            ->assertForbidden();

        Livewire::actingAs($viewer)
            ->test(Index::class)
            ->call('openCreateModal')
            ->assertForbidden();

        Livewire::actingAs($viewer)
            ->test(Index::class)
            ->set('wo_number', 'WO-UNAUTH')
            ->set('aircraft_registration', 'PK-UNAUTH')
            ->set('station', 'CGK')
            ->call('save')
            ->assertForbidden();

        $this->assertDatabaseMissing('fumigation_wos', ['wo_number' => 'WO-UNAUTH']);
    }

    public function test_calendar_tab_suggests_upcoming_due_dates_and_uses_reg_ac_without_jatuh_tempo(): void
    {
        Carbon::setTestNow('2026-12-20 10:00:00');
        try {
            $user = $this->admin();

            Aircraft::create(['registration' => 'PK-LQP', 'tipe' => 'B739', 'maskapai' => 'Lion Air', 'status' => 'Aktif']);
            Aircraft::create(['registration' => 'PK-BTK2', 'tipe' => 'A320', 'maskapai' => 'Batik Air', 'status' => 'Aktif']);

            // Lion (JT = 3 months): last closed 2026-09-23 -> next due 2026-12-23 (3 hari lagi)
            FumigationWo::create([
                'wo_number' => 'WO-JT-CAL',
                'aircraft_registration' => 'PK-LQP',
                'date' => '2026-09-23',
                'station' => 'CGK',
                'operator' => 'JT',
                'description' => 'AIRCRAFT FUMIGATION',
                'status' => 'Closed',
                'source' => 'Manual Record',
            ]);

            // Batik (ID = 1 month): last closed 2026-11-10 -> next due 2026-12-10 (overdue 10 hari)
            FumigationWo::create([
                'wo_number' => 'WO-ID-CAL',
                'aircraft_registration' => 'PK-BTK2',
                'date' => '2026-11-10',
                'station' => 'CGK',
                'operator' => 'ID',
                'description' => 'AIRCRAFT FUMIGATION',
                'status' => 'Closed',
                'source' => 'Manual Record',
            ]);

            Livewire::actingAs($user)
                ->test(Index::class)
                ->assertSee('Reg AC')
                ->assertSee('WO No.')
                ->assertDontSee('Reg Pesawat')
                ->assertDontSee('Jatuh Tempo')
                ->call('setTab', 'monitoring')
                ->assertSee('Monitoring Interval')
                ->assertSee('Reg AC')
                ->assertSee('Next Due')
                ->assertSee('Last Fumigation')
                ->assertDontSee('Reg Pesawat')
                ->assertDontSee('Jatuh Tempo')
                ->call('setTab', 'calendar')
                ->assertSee('Schedule Calendar')
                ->assertSee('23 Dec 2026')
                ->assertSee('PK-LQP')
                ->assertSee('3 hari lagi')
                ->assertDontSee('Reg Pesawat')
                ->assertDontSee('Jatuh Tempo')
                ->call('selectCalendarDate', '2026-12-10')
                ->assertSee('10 Dec 2026')
                ->assertSee('PK-BTK2')
                ->call('nextCalendarMonth')
                ->assertSet('calendarYear', 2027)
                ->assertSet('calendarMonth', 1)
                ->call('prevCalendarMonth')
                ->assertSet('calendarYear', 2026)
                ->assertSet('calendarMonth', 12)
                ->call('goToCalendarToday')
                ->assertSet('selectedCalendarDate', '2026-12-20')
                ->call('openCreateModal', 'PK-LQP', '2026-12-23')
                ->assertSet('showModal', true)
                ->assertSet('aircraft_registration', 'PK-LQP')
                ->assertSet('date', '2026-12-23');
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_fumigation_wo_and_monitoring_date_filters_work_accurately(): void
    {
        Carbon::setTestNow('2026-12-22 10:00:00');
        try {
            $user = $this->admin();

            Aircraft::create(['registration' => 'PK-DT01', 'tipe' => 'A320', 'maskapai' => 'Batik Air', 'status' => 'Aktif']);
            Aircraft::create(['registration' => 'PK-DT02', 'tipe' => 'B738', 'maskapai' => 'Lion Air', 'status' => 'Aktif']);
            Aircraft::create(['registration' => 'PK-DT03', 'tipe' => 'A320', 'maskapai' => 'Super Air Jet', 'status' => 'Aktif']);

            // Batik (1 mo): last 2026-10-10 -> next due 2026-11-10
            FumigationWo::create([
                'wo_number' => 'WO-OCT-01',
                'aircraft_registration' => 'PK-DT01',
                'date' => '2026-10-10',
                'station' => 'CGK',
                'operator' => 'ID',
                'description' => 'AIRCRAFT FUMIGATION OCT',
                'status' => 'Closed',
                'source' => 'Manual Record',
            ]);

            // Lion (3 mo): last 2026-11-15 -> next due 2027-02-15
            FumigationWo::create([
                'wo_number' => 'WO-NOV-01',
                'aircraft_registration' => 'PK-DT02',
                'date' => '2026-11-15',
                'station' => 'CGK',
                'operator' => 'JT',
                'description' => 'AIRCRAFT FUMIGATION NOV',
                'status' => 'Open',
                'source' => 'DJA WO',
            ]);

            // SAJ (3 mo): last 2026-12-20 -> next due 2027-03-20
            FumigationWo::create([
                'wo_number' => 'WO-DEC-01',
                'aircraft_registration' => 'PK-DT03',
                'date' => '2026-12-20',
                'station' => 'SUB',
                'operator' => 'IU',
                'description' => 'AIRCRAFT FUMIGATION DEC',
                'status' => 'Closed',
                'source' => 'Manual Record',
            ]);

            Livewire::actingAs($user)
                ->test(Index::class)
                ->assertSee('WO-OCT-01')
                ->assertSee('WO-NOV-01')
                ->assertSee('WO-DEC-01')
                // Filter date range November..December
                ->set('dateFrom', '2026-11-01')
                ->set('dateTo', '2026-12-31')
                ->assertDontSee('WO-OCT-01')
                ->assertSee('WO-NOV-01')
                ->assertSee('WO-DEC-01')
                ->assertViewHas('summary', fn (array $s): bool => $s['total'] === 2 && $s['open'] === 1 && $s['closed'] === 1)
                // Single exact day
                ->set('dateFrom', '2026-12-20')
                ->set('dateTo', '2026-12-20')
                ->assertSee('WO-DEC-01')
                ->assertDontSee('WO-NOV-01')
                ->assertDontSee('WO-OCT-01')
                // Reversed range still normalizes gracefully
                ->set('dateFrom', '2026-11-30')
                ->set('dateTo', '2026-11-01')
                ->assertSee('WO-NOV-01')
                ->assertDontSee('WO-OCT-01')
                ->assertDontSee('WO-DEC-01')
                // Reset restores all records
                ->call('resetWoFilters')
                ->assertSet('dateFrom', '')
                ->assertSet('dateTo', '')
                ->assertSee('WO-OCT-01')
                ->assertSee('WO-NOV-01')
                ->assertSee('WO-DEC-01')
                // Monitoring tab Next Due date filter (PK-DT01 next due 2026-11-10, PK-DT03 next due 2027-03-20)
                ->call('setTab', 'monitoring')
                ->set('monitoringDateField', 'next_due')
                ->set('monitoringDateFrom', '2027-03-01')
                ->set('monitoringDateTo', '2027-03-31')
                ->assertSee('PK-DT03')
                ->assertDontSee('PK-DT01')
                // Switch monitoring date filter to Last Fumigation date
                ->set('monitoringDateField', 'last_date')
                ->set('monitoringDateFrom', '2026-10-01')
                ->set('monitoringDateTo', '2026-10-31')
                ->assertSee('PK-DT01')
                ->assertDontSee('PK-DT03')
                ->call('resetMonitoringFilters')
                ->assertSet('monitoringDateFrom', '')
                ->assertSet('monitoringDateTo', '')
                ->assertSee('PK-DT01')
                ->assertSee('PK-DT03');
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_decimal_wo_numbers_are_normalized_and_aoc_filter_and_breakdown_work(): void
    {
        $user = $this->admin();
        $today = now()->toDateString();

        $this->assertSame('2355478', FumigationWo::normalizeWoNumber('2355478.0'));
        $this->assertSame('2355478', FumigationWo::normalizeWoNumber(2355478.0));
        $this->assertSame('2355478', FumigationWo::normalizeWoNumber(' 2355478.00 '));
        $this->assertSame('WO-ABC-1', FumigationWo::normalizeWoNumber("'wo-abc-1"));

        $woLog = WoLog::create([
            'dja_id' => null,
            'wo_number' => '2355478.0',
            'aircraft_registration' => 'PK-LBK',
            'date' => $today,
            'act_station' => 'CGK',
            'operator' => 'ID',
            'description' => 'AIRCRAFT FUMIGATION',
        ]);

        $this->assertSame('2355478', $woLog->fresh()->wo_number);
        $this->assertDatabaseHas('fumigation_wos', [
            'wo_log_id' => $woLog->id,
            'wo_number' => '2355478',
            'operator' => 'ID',
        ]);

        FumigationWo::create([
            'wo_number' => '3344556.0',
            'aircraft_registration' => 'PK-SJA',
            'date' => $today,
            'station' => 'SUB',
            'operator' => 'IU',
            'description' => 'AIRCRAFT FUMIGATION',
            'status' => 'Open',
            'source' => 'Manual Record',
        ]);

        $this->assertDatabaseHas('fumigation_wos', [
            'wo_number' => '3344556',
            'operator' => 'IU',
        ]);

        Livewire::actingAs($user)
            ->test(Index::class)
            ->assertSee('2355478')
            ->assertDontSee('2355478.0')
            ->assertSee('3344556')
            ->assertDontSee('3344556.0')
            ->assertSee('Rekap WO per AOC')
            ->call('setAocFilter', 'IU')
            ->assertSet('aocFilter', 'IU')
            ->assertSee('3344556')
            ->assertDontSee('2355478')
            ->call('setAocFilter', 'IU')
            ->assertSet('aocFilter', '')
            ->assertSee('2355478')
            ->assertSee('3344556')
            ->call('setTab', 'monitoring')
            ->assertSee('Ringkasan Interval per AOC');
    }
}

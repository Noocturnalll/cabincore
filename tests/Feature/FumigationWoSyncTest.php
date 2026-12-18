<?php

namespace Tests\Feature;

use App\Helpers\RoleHelper;
use App\Livewire\Modules\Fumigation\Index;
use App\Models\DailyJobAssignment;
use App\Models\FumigationWo;
use App\Models\User;
use App\Models\WoLog;
use App\Services\JobDesk\StationJobAggregator;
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

    public function test_dja_wo_and_unplanned_wo_fumigation_auto_sync_without_matching_potable_water_disinfection(): void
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

        // 1. DJA WO (planned) matching FUMIGASI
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

        // 2. Unplanned WO matching AIRCRAFT PEST CONTROL APPLICATION GUIDE
        $unplannedWo = WoLog::create([
            'dja_id' => null,
            'wo_number' => '2338197',
            'aircraft_registration' => 'PK-SGD',
            'date' => $today,
            'act_station' => 'CGK',
            'operator' => 'JT',
            'work_group' => 'AIEC TEAM',
            'description' => 'AIRCRAFT PEST CONTROL APPLICATION GUIDE',
            'task_card' => 'GEN-INT-12-001-IDN',
        ]);

        // 3. Potable water disinfection WO must NOT be treated as fumigation
        WoLog::create([
            'dja_id' => null,
            'wo_number' => '9988776',
            'aircraft_registration' => 'PK-LQP',
            'date' => $today,
            'act_station' => 'CGK',
            'description' => 'DISINFECTION OF POTABLE WATER SYSTEM',
        ]);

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

        $this->assertDatabaseMissing('fumigation_wos', [
            'wo_number' => '9988776',
        ]);
    }

    public function test_mount_backfills_existing_wo_logs_and_supports_source_and_status_filters(): void
    {
        $user = $this->admin();
        $today = now()->toDateString();

        $dja = DailyJobAssignment::create([
            'aircraft_registration' => 'PK-LBK',
            'date' => $today,
            'task_id' => '2311401',
            'job_type' => 'R01/WO',
            'description' => 'AIRCRAFT PEST CONTROL APPLICATION GUIDE',
            'station' => 'CGK',
        ]);

        // Insert directly into DB to bypass WoLog Eloquent events and test mount backfill
        DB::table('wo_logs')->insert([
            [
                'dja_id' => $dja->id,
                'wo_number' => '2311401',
                'aircraft_registration' => 'PK-LBK',
                'date' => $today,
                'plan_station' => 'CGK',
                'act_station' => 'CGK',
                'status' => 'Open',
                'description' => 'AIRCRAFT PEST CONTROL APPLICATION GUIDE',
                'task_card' => 'GEN-INT-12-001-IDN',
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
                'description' => 'PEST CONTROL BAIT STATION INSPECTION',
                'task_card' => 'ATR72-INT-12-009-IDN',
                'is_submitted' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        Livewire::actingAs($user)
            ->test(Index::class)
            ->assertOk()
            ->assertSee('2311401')
            ->assertSee('2324666')
            ->assertSee('DJA WO')
            ->assertSee('Unplanned WO')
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
            'description' => 'AIRCRAFT PEST CONTROL APPLICATION GUIDE',
            'station' => 'CGK',
        ]);

        $woLog = WoLog::create([
            'dja_id' => $dja->id,
            'wo_number' => '2305269',
            'aircraft_registration' => 'PK-SJA',
            'date' => $today,
            'act_station' => 'CGK',
            'status' => 'Open',
            'description' => 'AIRCRAFT PEST CONTROL APPLICATION GUIDE',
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

        // Now source WoLog closes -> FumigationWo status/close_date updates without erasing chemical/dosage/performed_by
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
            'description' => 'AIRCRAFT PEST CONTROL APPLICATION GUIDE',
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
            'description' => 'FUMIGASI',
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
}

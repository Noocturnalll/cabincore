<?php

namespace Tests\Feature;

use App\Helpers\RoleHelper;
use App\Livewire\Dashboard;
use App\Models\DailyJobAssignment;
use App\Models\NsrdiLog;
use App\Models\User;
use App\Services\Dja\DjaPersister;
use Database\Seeders\RegistryPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use ReflectionMethod;
use Tests\TestCase;

class DashboardNsrdiHeatmapTest extends TestCase
{
    use RefreshDatabase;

    public function test_heatmap_counts_dja_nsrdi_deploys_per_dja_station_and_date(): void
    {
        $this->seed(RegistryPermissionSeeder::class);
        $user = User::factory()->create(['status' => 'active', 'is_default_password' => false]);
        $user->assignRole(RoleHelper::SUPER_ADMIN);
        $this->actingAs($user);

        $today = now()->toDateString();

        $amq = DailyJobAssignment::create([
            'date' => $today, 'station' => 'AMQ', 'aircraft_registration' => 'PK-AAA',
            'job_type' => 'AOC/NSRDI', 'task_id' => 'NSRDI-AMQ-1', 'description' => 'AMQ ITEM',
        ]);
        DailyJobAssignment::create([
            'date' => $today, 'station' => 'CGK', 'aircraft_registration' => 'PK-BBB',
            'job_type' => 'AOC/NSRDI', 'task_id' => 'NSRDI-CGK-1', 'description' => 'CGK ITEM',
        ]);
        DailyJobAssignment::create([
            'date' => $today, 'station' => 'AMQ', 'aircraft_registration' => 'PK-CCC',
            'job_type' => 'DMI', 'task_id' => 'DMI-AMQ-1', 'description' => 'NOT NSRDI',
        ]);

        // Several logs hanging on one AMQ item and logs carrying AMQ as actual station must not inflate AMQ.
        foreach (range(1, 5) as $i) {
            NsrdiLog::create([
                'dja_id' => $amq->id, 'aircraft_registration' => 'PK-AAA', 'nsrdi_number' => "NSRDI-AMQ-1-{$i}",
                'plan_date' => $today, 'plan_station' => 'AMQ', 'act_station' => 'AMQ', 'status' => 'Open',
            ]);
        }

        $heatmap = $this->invokeHeatmap();

        $this->assertSame(1, $heatmap['matrix']['AMQ'][$today] ?? null);
        $this->assertSame(1, $heatmap['matrix']['CGK'][$today] ?? null);
        $this->assertSame(1, $heatmap['stationTotals']['AMQ']);
        $this->assertSame(2, $heatmap['grandTotal']);
        $this->assertSame(0, $heatmap['unassignedCount']);
    }

    public function test_heatmap_excludes_soft_deleted_djas_and_irr_items(): void
    {
        $this->seed(RegistryPermissionSeeder::class);
        $user = User::factory()->create(['status' => 'active', 'is_default_password' => false]);
        $user->assignRole(RoleHelper::SUPER_ADMIN);
        $this->actingAs($user);

        $today = now()->toDateString();

        $active = DailyJobAssignment::create([
            'date' => $today, 'station' => 'BTH', 'aircraft_registration' => 'PK-AAA',
            'job_type' => 'AOC/NSRDI', 'task_id' => 'NSRDI-BTH-OK', 'description' => 'VALID BTH',
        ]);
        NsrdiLog::create([
            'dja_id' => $active->id, 'aircraft_registration' => 'PK-AAA', 'nsrdi_number' => 'NSRDI-BTH-OK',
            'plan_date' => $today, 'plan_station' => 'BTH', 'status' => 'Open',
        ]);

        $deleted = DailyJobAssignment::create([
            'date' => $today, 'station' => 'BTH', 'aircraft_registration' => 'PK-BBB',
            'job_type' => 'AOC/NSRDI', 'task_id' => 'NSRDI-BTH-DEL', 'description' => 'DELETED',
        ]);
        $deleted->delete();

        $irrHold = DailyJobAssignment::create([
            'date' => $today, 'station' => 'BTH', 'aircraft_registration' => 'PK-CCC',
            'job_type' => 'AOC/NSRDI', 'task_id' => 'NSRDI-BTH-IRR1', 'description' => 'IRR HOLD',
        ]);
        NsrdiLog::create([
            'dja_id' => $irrHold->id, 'aircraft_registration' => 'PK-CCC', 'nsrdi_number' => 'NSRDI-BTH-IRR1',
            'plan_date' => $today, 'plan_station' => 'BTH', 'status' => 'Open', 'hold_reason_category' => 'IRR',
        ]);

        $irrCode = DailyJobAssignment::create([
            'date' => $today, 'station' => 'BTH', 'aircraft_registration' => 'PK-DDD',
            'job_type' => 'AOC/NSRDI', 'task_id' => 'NSRDI-BTH-IRR2', 'description' => 'IRR CODE',
        ]);
        NsrdiLog::create([
            'dja_id' => $irrCode->id, 'aircraft_registration' => 'PK-DDD', 'nsrdi_number' => 'NSRDI-BTH-IRR2',
            'plan_date' => $today, 'plan_station' => 'BTH', 'status' => 'Open', 'code_open' => 'IRR',
        ]);

        $heatmap = $this->invokeHeatmap();

        $this->assertSame(1, $heatmap['stationTotals']['BTH'] ?? null);
        $this->assertSame(1, $heatmap['grandTotal']);
    }

    public function test_heatmap_prefers_log_station_and_never_dumps_stationless_rows_into_bth(): void
    {
        $this->seed(RegistryPermissionSeeder::class);
        $user = User::factory()->create(['status' => 'active', 'is_default_password' => false]);
        $user->assignRole(RoleHelper::SUPER_ADMIN);
        $this->actingAs($user);

        $today = now()->toDateString();

        // Stale DJA station 'BTH' whose log specifies 'CGK' must count under CGK, not BTH.
        $polluted = DailyJobAssignment::create([
            'date' => $today, 'station' => 'BTH', 'aircraft_registration' => 'PK-AAA',
            'job_type' => 'AOC/NSRDI', 'task_id' => 'NSRDI-CGK-FROM-BTH', 'description' => 'REASSIGNED',
        ]);
        NsrdiLog::create([
            'dja_id' => $polluted->id, 'aircraft_registration' => 'PK-AAA', 'nsrdi_number' => 'NSRDI-CGK-FROM-BTH',
            'plan_date' => $today, 'plan_station' => 'CGK', 'status' => 'Open',
        ]);

        // Stationless DJA row (station = null, no log station) must not be added to BTH.
        $stationless = DailyJobAssignment::create([
            'date' => $today, 'station' => null, 'aircraft_registration' => 'PK-BBB',
            'job_type' => 'AOC/NSRDI', 'task_id' => 'NSRDI-NO-STA', 'description' => 'NO STATION',
        ]);
        NsrdiLog::create([
            'dja_id' => $stationless->id, 'aircraft_registration' => 'PK-BBB', 'nsrdi_number' => 'NSRDI-NO-STA',
            'plan_date' => $today, 'plan_station' => null, 'act_station' => null, 'status' => 'Open',
        ]);

        $heatmap = $this->invokeHeatmap();

        $this->assertArrayNotHasKey('BTH', $heatmap['stationTotals']);
        $this->assertSame(1, $heatmap['stationTotals']['CGK'] ?? null);
        $this->assertSame(1, $heatmap['grandTotal']);
        $this->assertSame(1, $heatmap['unassignedCount']);
    }

    public function test_default_station_is_null_and_persister_leaves_missing_station_null(): void
    {
        $this->assertNull(config('dja.default_station'));

        $today = now()->toDateString();
        app(DjaPersister::class)->store([
            'kind' => 'nsrdi',
            'tab' => 'DJA NSRD',
            'job_type' => 'AOC/NSRDI',
            'ac_reg' => 'PK-XYZ',
            'task_id' => 'NSRDI-NO-STA-1',
            'description' => 'NO STATION ROW',
            'date' => $today,
            'station' => null,
            'log' => [
                'plan_date' => $today,
                'aircraft_registration' => 'PK-XYZ',
                'nsrdi_number' => 'NSRDI-NO-STA-1',
                'description' => 'NO STATION ROW',
                'plan_station' => null,
                'act_station' => null,
                'status' => 'Open',
            ],
        ], null, $today);

        $dja = DailyJobAssignment::firstWhere('task_id', 'NSRDI-NO-STA-1');
        $log = NsrdiLog::firstWhere('nsrdi_number', 'NSRDI-NO-STA-1');

        $this->assertNotNull($dja);
        $this->assertNull($dja->station);
        $this->assertNotNull($log);
        $this->assertNull($log->plan_station);
    }

    public function test_cleanup_migration_clears_polluted_bth_and_preserves_genuine_bth(): void
    {
        $today = now()->toDateString();

        // 1. Polluted BTH whose log has null plan_station and act_station -> should become null.
        $pollutedEmpty = DailyJobAssignment::create([
            'date' => $today, 'station' => 'BTH', 'aircraft_registration' => 'PK-111',
            'job_type' => 'AOC/NSRDI', 'task_id' => 'NSRDI-POL-EMPTY', 'description' => 'POLLUTED EMPTY',
        ]);
        NsrdiLog::create([
            'dja_id' => $pollutedEmpty->id, 'aircraft_registration' => 'PK-111', 'nsrdi_number' => 'NSRDI-POL-EMPTY',
            'plan_date' => $today, 'plan_station' => null, 'act_station' => null, 'status' => 'Open',
        ]);

        // 2. Polluted BTH whose log says CGK -> should be repaired to CGK.
        $pollutedCgk = DailyJobAssignment::create([
            'date' => $today, 'station' => 'BTH', 'aircraft_registration' => 'PK-222',
            'job_type' => 'AOC/NSRDI', 'task_id' => 'NSRDI-POL-CGK', 'description' => 'POLLUTED CGK',
        ]);
        NsrdiLog::create([
            'dja_id' => $pollutedCgk->id, 'aircraft_registration' => 'PK-222', 'nsrdi_number' => 'NSRDI-POL-CGK',
            'plan_date' => $today, 'plan_station' => 'CGK', 'act_station' => null, 'status' => 'Open',
        ]);

        // 3. Genuine BTH whose log says BTH -> must remain BTH.
        $genuineBth = DailyJobAssignment::create([
            'date' => $today, 'station' => 'BTH', 'aircraft_registration' => 'PK-333',
            'job_type' => 'AOC/NSRDI', 'task_id' => 'NSRDI-GEN-BTH', 'description' => 'GENUINE BTH',
        ]);
        NsrdiLog::create([
            'dja_id' => $genuineBth->id, 'aircraft_registration' => 'PK-333', 'nsrdi_number' => 'NSRDI-GEN-BTH',
            'plan_date' => $today, 'plan_station' => 'BTH', 'act_station' => 'BTH', 'status' => 'Closed',
        ]);

        $migration = require database_path('migrations/2026_12_17_120000_clean_polluted_default_bth_station_on_daily_job_assignments.php');
        $migration->up();

        $this->assertNull($pollutedEmpty->fresh()->station);
        $this->assertSame('CGK', $pollutedCgk->fresh()->station);
        $this->assertSame('BTH', $genuineBth->fresh()->station);
    }

    /**
     * @return array<string, mixed>
     */
    private function invokeHeatmap(): array
    {
        $component = new Dashboard;
        $method = new ReflectionMethod($component, 'getNsrdiDjaHeatmap');

        return $method->invoke($component);
    }
}

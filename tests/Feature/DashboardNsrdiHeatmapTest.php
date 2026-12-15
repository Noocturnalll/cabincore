<?php

namespace Tests\Feature;

use App\Helpers\RoleHelper;
use App\Livewire\Dashboard;
use App\Models\DailyJobAssignment;
use App\Models\NsrdiLog;
use App\Models\User;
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

        $component = new Dashboard;
        $method = new ReflectionMethod($component, 'getNsrdiDjaHeatmap');
        $heatmap = $method->invoke($component);

        $this->assertSame(1, $heatmap['matrix']['AMQ'][$today] ?? null);
        $this->assertSame(1, $heatmap['matrix']['CGK'][$today] ?? null);
        $this->assertSame(1, $heatmap['stationTotals']['AMQ']);
        $this->assertSame(2, $heatmap['grandTotal']);
    }
}

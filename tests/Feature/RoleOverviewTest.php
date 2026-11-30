<?php

namespace Tests\Feature;

use App\Livewire\Overview;
use App\Models\CbmStation;
use App\Models\DailyJobAssignment;
use App\Models\User;
use App\Models\WoLog;
use App\Services\Kpi\RoleOverview;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RoleOverviewTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role, array $attrs = []): User
    {
        $u = User::factory()->create(['status' => 'active'] + $attrs);
        $u->assignRole(Role::findOrCreate($role));
        $u->givePermissionTo(Permission::findOrCreate('kpi.view'));

        return $u;
    }

    public function test_out_station_pic_sees_its_stations_and_the_station_kpis_only(): void
    {
        CbmStation::create(['station_code' => 'KNO', 'station_name' => 'Kualanamu', 'area' => CbmStation::AREA_OUT_A, 'status' => 'Aktif']);
        CbmStation::create(['station_code' => 'UPG', 'station_name' => 'Makassar', 'area' => CbmStation::AREA_OUT_A, 'status' => 'Aktif']);
        $pic = $this->user('PIC Out Sta A');

        $djaOpen = DailyJobAssignment::create([
            'task_id' => 'W1',
            'date' => now()->toDateString(),
            'job_type' => 'R01/WO',
            'aircraft_registration' => 'PK-A',
            'station' => 'KNO',
        ]);
        WoLog::create(['dja_id' => $djaOpen->id, 'wo_number' => 'W1', 'aircraft_registration' => 'PK-A', 'act_station' => 'KNO', 'status' => 'Open', 'date' => now()->toDateString()]);
        WoLog::create(['wo_number' => 'W2', 'aircraft_registration' => 'PK-B', 'act_station' => 'CGK', 'status' => 'Closed', 'date' => now()->toDateString()]);

        $data = app(RoleOverview::class)->build($pic);

        $this->assertEqualsCanonicalizing(['KNO', 'UPG'], $data['stations']);
        $this->assertSame(['Station Operations'], array_values(array_unique(array_column($data['kpis'], 'section'))));
        $wo = collect($data['kpis'])->firstWhere('key', 'station_wo_rate');
        $this->assertEquals(0.0, $wo['now']['value']);           // only KNO counts: 0 of 1 closed; CGK is not its station
        $this->assertSame('MISSES', $wo['now']['status']);
        $this->assertNotEmpty($data['actions']);
        $this->assertStringContainsString('WO Closure Rate', $data['actions'][0]['text']);
    }

    public function test_count_kpi_action_point_says_what_is_left_per_day(): void
    {
        $manager = $this->user('Manager');
        WoLog::create(['wo_number' => 'W1', 'aircraft_registration' => 'PK-A', 'act_station' => 'CGK', 'status' => 'Closed', 'date' => '2026-10-02']);

        $data = app(RoleOverview::class)->build($manager, Carbon::parse('2026-10-28'));

        // the furthest from target comes first; a count KPI says how much is left and how much per day
        $first = $data['actions'][0]['text'] ?? '';
        $this->assertMatchesRegularExpression('/: 0 dari target \d+\. Kurang \d+ dalam 4 hari tersisa, perlu sekitar \d+ per hari\./', $first);
    }

    public function test_the_overview_tab_renders_for_each_role(): void
    {
        foreach (['Super Admin', 'Manager', 'PIC CBM', 'PIC Painting', 'PIC AIEC', 'PIC Supporting', 'COD'] as $role) {
            $this->actingAs($this->user($role));
            Livewire::test(Overview::class)
                ->assertOk()
                ->assertSee('Action Points')
                ->assertDontSee('Pembina CBM')
                ->assertDontSee('Deputy CBM')
                ->assertDontSee('PIC CBM On-Duty')
                ->assertDontSee('PIC CBM Station');
        }
    }
}

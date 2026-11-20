<?php

namespace Tests\Feature;

use App\Livewire\Dashboard;
use App\Models\CmlLog;
use App\Models\DailyJobAssignment;
use App\Models\DmiLog;
use App\Models\NsrdiLog;
use App\Models\User;
use App\Models\WoLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class TargetAchievementGaugesTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role = 'Super Admin'): User
    {
        $u = User::factory()->create(['status' => 'active']);
        $u->assignRole(Role::findOrCreate($role));

        return $u;
    }

    public function test_target_achievement_gauges_contain_wo_dmi_nsrdi_cml_and_total(): void
    {
        $today = now()->hour >= 18 ? now()->toDateString() : now()->subDays(1)->toDateString();

        // 1. WO: 10 total, 8 closed = 80%
        for ($i = 0; $i < 8; $i++) {
            WoLog::create(['aircraft_registration' => 'PK-WO'.$i, 'date' => $today, 'act_station' => 'CGK', 'status' => 'Closed']);
        }
        $dja1 = DailyJobAssignment::create(['aircraft_registration' => 'PK-WO8', 'date' => $today, 'task_id' => 'W8', 'job_type' => 'R01/WO', 'station' => 'CGK']);
        WoLog::create(['dja_id' => $dja1->id, 'aircraft_registration' => 'PK-WO8', 'date' => $today, 'act_station' => 'CGK', 'status' => 'Open', 'code_open' => 'MAT', 'reason_open' => 'Hold']);
        $dja2 = DailyJobAssignment::create(['aircraft_registration' => 'PK-WO9', 'date' => $today, 'task_id' => 'W9', 'job_type' => 'R01/WO', 'station' => 'CGK']);
        WoLog::create(['dja_id' => $dja2->id, 'aircraft_registration' => 'PK-WO9', 'date' => $today, 'act_station' => 'CGK', 'status' => 'Open', 'code_open' => 'MAT', 'reason_open' => 'Hold']);

        // 2. DMI: 5 total, 5 closed = 100%
        for ($i = 0; $i < 5; $i++) {
            DmiLog::create(['aircraft_registration' => 'PK-DM'.$i, 'date' => $today, 'act_station' => 'CGK', 'status' => 'Closed']);
        }

        // 3. NSRDI: 4 total, 3 closed, 1 open = 75%
        for ($i = 0; $i < 3; $i++) {
            NsrdiLog::create(['aircraft_registration' => 'PK-NS'.$i, 'report_date' => $today, 'act_station' => 'CGK', 'status' => 'Closed', 'category' => 'CBM']);
        }
        $dja3 = DailyJobAssignment::create(['aircraft_registration' => 'PK-NS3', 'date' => $today, 'task_id' => 'NS3', 'job_type' => 'AOC/NSRDI', 'station' => 'CGK']);
        NsrdiLog::create(['dja_id' => $dja3->id, 'aircraft_registration' => 'PK-NS3', 'plan_date' => $today, 'act_station' => 'CGK', 'status' => 'Open', 'code_open' => 'SPARE', 'reason_open' => 'Waiting', 'category' => 'CBM']);

        // 4. CML: 5 total, 4 closed, 1 open = 80%
        for ($i = 0; $i < 4; $i++) {
            CmlLog::create(['aircraft_registration' => 'PK-CM'.$i, 'date' => $today, 'status' => 'Closed']);
        }
        CmlLog::create(['aircraft_registration' => 'PK-CM4', 'date' => $today, 'status' => 'Open']);

        // Combined:
        // Total tasks = 10 (WO) + 5 (DMI) + 4 (NSRDI) + 5 (CML) = 24
        // Closed tasks = 8 + 5 + 3 + 4 = 20
        // Total rate = round(20 / 24 * 100) = 83%

        $component = Livewire::actingAs($this->user())->test(Dashboard::class);
        $kpi = $component->viewData('kpi');

        $this->assertNotNull($kpi);
        $this->assertArrayHasKey('gauges', $kpi);

        $gauges = $kpi['gauges'];
        $this->assertSame(['WO', 'DMI', 'NSRDI', 'CML', 'Total'], array_keys($gauges));

        $this->assertSame(80, $gauges['WO']);
        $this->assertSame(100, $gauges['DMI']);
        $this->assertSame(75, $gauges['NSRDI']);
        $this->assertSame(80, $gauges['CML']);
        $this->assertSame(83, $gauges['Total']);

        // Verify that the view renders the gauges properly
        $component->assertSee('Target Achievement Gauges')
            ->assertSeeHtml('<div class="kpi-gauge-label">WO</div>')
            ->assertSeeHtml('<div class="kpi-gauge-label">DMI</div>')
            ->assertSeeHtml('<div class="kpi-gauge-label">NSRDI</div>')
            ->assertSeeHtml('<div class="kpi-gauge-label">CML</div>')
            ->assertSeeHtml('<div class="kpi-gauge-label">Total</div>')
            ->assertDontSeeHtml('<div class="kpi-gauge-label">AC</div>')
            ->assertDontSeeHtml('<div class="kpi-gauge-label">Overall</div>');

        // Verify that top KPI summary cards are: DCI, DCE, WO, DMI, NSRDI, CML
        $component->assertSee('DCI Production')
            ->assertSee('DCE Production')
            ->assertSee('WO Production')
            ->assertSee('DMI Production')
            ->assertSee('NSRDI Production')
            ->assertSee('CML Defect')
            ->assertDontSee('MANPOWER (PIC)')
            ->assertDontSee('A/C MOVEMENT & STRETCHER');
    }
}

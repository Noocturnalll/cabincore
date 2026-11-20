<?php

namespace Tests\Feature;

use App\Livewire\Overview;
use App\Livewire\Reports\WeeklyProduction as WeeklyProductionPage;
use App\Models\NsrdiLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DashboardSwitchesTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role, array $attrs = []): User
    {
        $u = User::factory()->create(['status' => 'active'] + $attrs);
        $u->assignRole(Role::findOrCreate($role));
        $u->givePermissionTo(Permission::findOrCreate('kpi.view'));

        return $u;
    }

    private function nsrdi(string $no, string $sta, string $aoc): void
    {
        NsrdiLog::create(['nsrdi_number' => $no, 'aircraft_registration' => 'PK-'.$no, 'act_station' => $sta, 'aoc' => $aoc,
            'status' => 'Closed', 'plan_date' => now()->toDateString(), 'category' => 'CBM']);
    }

    public function test_overview_cards_switch_between_month_and_year_and_by_document_and_aoc(): void
    {
        $this->nsrdi('N1', 'CGK', 'JT');
        $this->nsrdi('N2', 'SUB', 'ID');
        $this->actingAs($this->user('Manager'));

        Livewire::test(Overview::class)
            ->assertSee('This Month')->assertSee('Year to Date')
            ->call('setKpiView', 'ytd')->assertSet('kpiView', 'ytd')->assertOk()
            ->call('setAoc', 'JT')->assertSet('aoc', 'JT')->assertSee('NSRDI JT Closed vs Capacity per Station')
            ->call('setDoc', 'WO')->assertSet('doc', 'WO')->assertOk()
            ->call('setAoc', 'XX')->assertSet('aoc', 'ALL');
    }

    public function test_weekly_production_station_tab_narrows_the_numbers(): void
    {
        $this->nsrdi('N1', 'CGK', 'JT');
        $this->nsrdi('N2', 'SUB', 'ID');
        $this->actingAs($this->user('Super Admin'));

        Livewire::test(WeeklyProductionPage::class)
            ->assertSee('All Station')->assertSee('SUB')
            ->call('setStation', 'SUB')
            ->assertViewHas('week', fn ($w) => $w['total']['closed'] === 1 && ! isset($w['aocs']['JT']['stations']['CGK']));
    }

    public function test_a_station_outside_the_scope_cannot_be_picked(): void
    {
        $this->nsrdi('N1', 'CGK', 'JT');
        $this->actingAs($this->user('Admin CGK'));   // scoped to CGK

        Livewire::test(WeeklyProductionPage::class)
            ->call('setStation', 'SUB')
            ->assertViewHas('week', fn ($w) => isset($w['aocs']['JT']['stations']['CGK']) && $w['total']['closed'] === 1);
    }
}

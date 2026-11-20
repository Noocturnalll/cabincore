<?php

namespace Tests\Feature;

use App\Helpers\RoleHelper;
use App\Livewire\Dashboard;
use App\Livewire\Overview;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DashboardAllModulesSummaryTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();

        $role = Role::firstOrCreate(['name' => RoleHelper::SUPER_ADMIN]);
        $this->user = User::factory()->create([
            'station' => 'CGK',
            'status' => 'active',
            'is_default_password' => false,
        ]);
        $this->user->assignRole($role);
    }

    public function test_dashboard_hub_renders_successfully(): void
    {
        $response = $this->actingAs($this->user)->get(route('dashboard'));
        $response->assertOk();
    }

    public function test_overview_displays_operational_support_metrics(): void
    {
        $this->actingAs($this->user);

        Livewire::test(Overview::class)
            ->assertOk()
            ->assertSee('Projects &amp; Operational Support', false)
            ->assertSee('R00 Part Readiness')
            ->assertSee('Transit Checks')
            ->assertSee('Active Projects')
            ->assertSee('Tools Ready')
            ->assertSee('Controlled Docs');
    }

    public function test_operations_dashboard_displays_all_modules_support_summary(): void
    {
        $this->actingAs($this->user);

        Livewire::test(Dashboard::class)
            ->assertOk()
            ->assertSee('Projects &amp; Support', false)
            ->assertSee('DJA NSRDI R00')
            ->assertSee('Transit Check')
            ->assertSee('Specialist Projects')
            ->assertSee('Tools &amp; Equipment', false)
            ->assertSee('Quality &amp; Surveillance', false)
            ->assertSee('Controlled Documents');
    }
}

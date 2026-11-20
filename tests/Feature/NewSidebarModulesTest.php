<?php

namespace Tests\Feature;

use App\Helpers\RoleHelper;
use App\Models\Division;
use App\Models\User;
use Database\Seeders\RegistryPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NewSidebarModulesTest extends TestCase
{
    use RefreshDatabase;

    private function getManagerUser(): User
    {
        $division = Division::where('name', 'Cabin')->first();
        $user = User::factory()->create([
            'is_default_password' => false,
            'status' => 'active',
            'division_id' => $division?->id,
        ]);
        $user->assignRole(RoleHelper::MANAGER);

        return $user;
    }

    public function test_new_production_modules_render_successfully(): void
    {
        $this->seed(RegistryPermissionSeeder::class);
        $user = $this->getManagerUser();
        $this->actingAs($user);

        // PPO
        $this->get(route('modules.ppo'))
            ->assertOk()
            ->assertSee('Paint Peel Off (PPO)')
            ->assertSee('Total Kasus PPO');

        // Transit Check
        $this->get(route('modules.transit-check'))
            ->assertOk()
            ->assertSee('Transit Check')
            ->assertSee('CBM')
            ->assertSee('AIEC');

        // A/C Healthy
        $this->get(route('modules.ac-healthy'))
            ->assertOk()
            ->assertSee('AC Healthy')
            ->assertSee('Daily Cleanliness');

        // Project Spesialis
        $this->get(route('modules.specialist'))
            ->assertOk()
            ->assertSee('Cabin Specialist Project')
            ->assertSee('Total Proyek Spesialis');
    }

    public function test_new_inspection_modules_render_successfully(): void
    {
        $this->seed(RegistryPermissionSeeder::class);
        $user = $this->getManagerUser();
        $this->actingAs($user);

        // A/C Surveillance
        $this->get(route('modules.inspection.ac-surveillance'))
            ->assertOk()
            ->assertSee('AC Surveillance');

        // Production Surveillance
        $this->get(route('modules.inspection.production-surveillance'))
            ->assertOk()
            ->assertSee('Production Surveillance')
            ->assertSee('Total Findings (PI)');

        // Self Audit
        $this->get(route('modules.inspection.self-audit'))
            ->assertOk()
            ->assertSee('Self Audit')
            ->assertSee('Audits This Month');

        // P/N Investigate
        $this->get(route('modules.inspection.pn-investigate'))
            ->assertOk()
            ->assertSee('P/N Investigation');
    }

    public function test_multidivision_switchers_in_capacity_and_daily_reports(): void
    {
        $this->seed(RegistryPermissionSeeder::class);
        $user = $this->getManagerUser();
        $this->actingAs($user);

        // Capacity
        $this->get(route('modules.capacity'))
            ->assertOk()
            ->assertSee('CBM')
            ->assertSee('AIEC')
            ->assertSee('PAINTING');

        // Daily report CBM
        $this->get(route('modules.daily-report'))
            ->assertOk()
            ->assertSee('CBM')
            ->assertSee('AIEC')
            ->assertSee('Painting');
    }

    public function test_sidebar_toggle_buttons_render_on_dashboard(): void
    {
        $this->seed(RegistryPermissionSeeder::class);
        $user = $this->getManagerUser();
        $this->actingAs($user);

        $response = $this->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('cbmToggleSidebar()');
        $response->assertSee('cbm-sidebar-toggle-btn');
        $response->assertSee('cbm-hamburger');
        $response->assertSee('cbm-sidebar-collapsed');
    }
}

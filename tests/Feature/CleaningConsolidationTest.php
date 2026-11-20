<?php

namespace Tests\Feature;

use App\Helpers\RoleHelper;
use App\Models\User;
use Database\Seeders\RegistryPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CleaningConsolidationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RegistryPermissionSeeder::class);

        $this->admin = User::factory()->create([
            'status' => 'active',
            'is_default_password' => false,
        ]);
        $this->admin->assignRole(RoleHelper::SUPER_ADMIN);
    }

    public function test_deep_cleaning_page_renders_with_dci_and_dce_tabs(): void
    {
        $response = $this->actingAs($this->admin)->get(route('modules.cleaning.deep'));
        $response->assertOk();
        $response->assertSee('Deep Cleaning (DCI &amp; DCE)', false);
        $response->assertSee('DCI (Deep Cleaning Interior)');
        $response->assertSee('DCE (Deep Cleaning Exterior)');
    }

    public function test_general_cleaning_page_renders_with_gci_and_gce_tabs(): void
    {
        $response = $this->actingAs($this->admin)->get(route('modules.cleaning.general-cleaning'));
        $response->assertOk();
        $response->assertSee('General Cleaning (GCI &amp; GCE)', false);
        $response->assertSee('GCI (General Cleaning Interior)');
        $response->assertSee('GCE (General Cleaning Exterior)');
    }

    public function test_painting_page_renders_with_ppo_tab(): void
    {
        $response = $this->actingAs($this->admin)->get(route('modules.painting.nsrdi'));
        $response->assertOk();
        $response->assertSee('PPO (Touch-up &amp; Defect)', false);
    }

    public function test_cml_page_renders_with_pivot_summary_tab(): void
    {
        $response = $this->actingAs($this->admin)->get(route('modules.cml'));
        $response->assertOk();
        $response->assertSee('Summary (Pivot)');
    }
}

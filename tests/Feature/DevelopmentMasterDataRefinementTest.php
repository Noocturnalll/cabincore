<?php

namespace Tests\Feature;

use App\Helpers\RoleHelper;
use App\Models\JobCategory;
use App\Models\RegistryRecord;
use App\Models\User;
use Database\Seeders\EmployeeFormSeeder;
use Database\Seeders\JobCategorySeeder;
use Database\Seeders\RegistryPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DevelopmentMasterDataRefinementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RegistryPermissionSeeder::class);
    }

    public function test_job_categories_seeder_populates_active_divisions(): void
    {
        $this->seed(JobCategorySeeder::class);

        $this->assertDatabaseHas('job_categories', ['kode' => 'CBM-SEAT', 'divisi' => 'Cabin']);
        $this->assertDatabaseHas('job_categories', ['kode' => 'AIC-DCI', 'divisi' => 'AIEC']);
        $this->assertDatabaseHas('job_categories', ['kode' => 'PNT-EXT', 'divisi' => 'Painting']);
        $this->assertDatabaseHas('job_categories', ['kode' => 'FIN-PLT', 'divisi' => 'Finishing']);
        $this->assertDatabaseHas('job_categories', ['kode' => 'SUP-LOG', 'divisi' => 'Supporting']);

        $this->assertGreaterThanOrEqual(20, JobCategory::count());
    }

    public function test_employee_forms_seeder_populates_controlled_forms(): void
    {
        $this->seed(EmployeeFormSeeder::class);

        $this->assertDatabaseHas('registry_records', [
            'module' => 'form',
            'title' => 'Form Permohonan Cuti Tahunan & Izin Karyawan',
        ]);
        $this->assertDatabaseHas('registry_records', [
            'module' => 'form',
            'title' => 'Form Pengajuan & Perpanjangan Pas Bandara',
        ]);
        $this->assertDatabaseHas('registry_records', [
            'module' => 'form',
            'title' => 'Form Surat Perintah Perjalanan Dinas (SPD)',
        ]);

        $this->assertEquals(10, RegistryRecord::where('module', 'form')->count());
    }

    public function test_user_with_permission_can_view_employee_forms_page(): void
    {
        $this->seed(EmployeeFormSeeder::class);

        $user = User::factory()->create(['is_default_password' => false, 'status' => 'active']);
        $user->assignRole(RoleHelper::SUPER_ADMIN);

        $response = $this->actingAs($user)->get('/registry/form');
        $response->assertOk();
        $response->assertSee('Employee Forms');
        $response->assertSee('FM-CBM-HR-001');
        $response->assertSee('FM-CBM-HR-002');
    }

    public function test_user_with_permission_can_view_job_categories_page(): void
    {
        $this->seed(JobCategorySeeder::class);

        $user = User::factory()->create(['is_default_password' => false, 'status' => 'active']);
        $user->assignRole(RoleHelper::SUPER_ADMIN);

        $response = $this->actingAs($user)->get('/master/categories');
        $response->assertOk();
        $response->assertSee('CBM-SEAT');
        $response->assertSee('Seat &amp; Upholstery Maintenance', false);
    }
}

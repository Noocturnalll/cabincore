<?php

namespace Tests\Feature;

use App\Helpers\RoleHelper;
use App\Models\AircraftCleaning;
use App\Models\Airport;
use App\Models\CmlLog;
use App\Models\DjaNsrdiR00;
use App\Models\Document;
use App\Models\SheetSyncLog;
use App\Models\SpecialistProject;
use App\Models\ToolEquipment;
use App\Models\User;
use Database\Seeders\DbiCleaningSeeder;
use Database\Seeders\DocumentSeeder;
use Database\Seeders\RegistryPermissionSeeder;
use Database\Seeders\SheetSyncLogSeeder;
use Database\Seeders\SpecialistProjectSeeder;
use Database\Seeders\ToolEquipmentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompleteModulesAuditRefinementTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RegistryPermissionSeeder::class);

        $this->admin = User::factory()->create([
            'is_default_password' => false,
            'status' => 'active',
        ]);
        $this->admin->assignRole(RoleHelper::SUPER_ADMIN);
    }

    public function test_dja_nsrdi_r00_page_renders_with_data(): void
    {
        DjaNsrdiR00::create([
            'plan_date' => '2026-10-28',
            'nsrdi_number' => 'NWA005226',
            'aircraft_registration' => 'PK-WGT',
            'aoc' => 'IW',
            'description' => 'BOTTOM COVER FA JUMPSEAT FWD BAD CONDITION',
            'category' => 'CBM',
            'plan_station' => 'BDJ',
            'readiness_status' => 'OK',
            'spreadsheet_id' => 'TEST_R00',
        ]);

        $response = $this->actingAs($this->admin)->get('/modules/dja-nsrdi-r00');
        $response->assertOk();
        $response->assertSee('NWA005226');
        $response->assertSee('PK-WGT');
    }

    public function test_dbi_cleaning_page_renders_with_data(): void
    {
        $this->seed(DbiCleaningSeeder::class);

        $this->assertGreaterThan(0, AircraftCleaning::where('type', 'DBI')->count());

        $response = $this->actingAs($this->admin)->get('/modules/dbi');
        $response->assertOk();
        $response->assertSee('DBI');
    }

    public function test_transit_check_page_renders_cbm_and_aiec_tabs(): void
    {
        CmlLog::create([
            'aircraft_registration' => 'PK-LQK',
            'station' => 'CGK',
            'date' => '2026-10-17',
            'operator' => 'Lion Air',
            'no_doc' => 'CML-TC-001',
            'task_type' => 'TRANSIT CHECK',
            'description' => 'PERFORMED TRANSIT CHECK CABIN ALL NORMAL',
            'mp1' => 'Bambang Irawan',
            'status' => 'Closed',
        ]);

        AircraftCleaning::create([
            'aircraft_registration' => 'PK-BKP',
            'station' => 'CGK',
            'date' => '2026-10-17',
            'shift' => 'Pagi',
            'type' => 'Transit',
            'task_type' => 'UNSCHEDULE',
            'ref_no' => 'ID-6264',
            'operator' => 'Batik Air',
            'man_power' => 4,
            'man_hour' => 1.5,
            'mp_ids' => 'Siti Rohani',
            'status' => 'Closed',
            'import_source' => 'aiec_report',
        ]);

        $response = $this->actingAs($this->admin)->get('/modules/transit-check?tab=cbm');
        $response->assertOk();
        $response->assertSee('PK-LQK');
        $response->assertSee('Bambang Irawan');

        $responseAiec = $this->actingAs($this->admin)->get('/modules/transit-check?tab=aiec');
        $responseAiec->assertOk();
        $responseAiec->assertSee('PK-BKP');
        $responseAiec->assertSee('Siti Rohani');
    }

    public function test_specialist_project_page_renders_with_projects(): void
    {
        $this->seed(SpecialistProjectSeeder::class);

        $this->assertGreaterThan(0, SpecialistProject::count());

        $response = $this->actingAs($this->admin)->get('/modules/specialist-project');
        $response->assertOk();
        $response->assertSee('PRJ-CBM-2026-001');
        $response->assertSee('Gunawan Wibisono');
    }

    public function test_tools_equipment_page_renders_and_supports_crud(): void
    {
        $airport = Airport::firstOrCreate(['kode' => 'CGK'], ['nama' => 'Soekarno Hatta', 'kota' => 'Tangerang', 'status' => 'Aktif']);

        $this->seed(ToolEquipmentSeeder::class);

        $this->assertGreaterThan(0, ToolEquipment::count());

        $response = $this->actingAs($this->admin)->get('/tools/equipment');
        $response->assertOk();
        $response->assertSee('Tools &amp; Equipment', false);
        $response->assertDontSee('Coming Soon');
    }

    public function test_document_center_renders_technical_documents(): void
    {
        $this->seed(DocumentSeeder::class);

        $this->assertGreaterThan(0, Document::count());

        $response = $this->actingAs($this->admin)->get('/documents');
        $response->assertOk();
        $response->assertSee('CMPM');
    }

    public function test_sync_log_page_renders_telemetry(): void
    {
        $this->seed(SheetSyncLogSeeder::class);

        $this->assertGreaterThan(0, SheetSyncLog::count());

        $response = $this->actingAs($this->admin)->get('/sync/log?filter=all');
        $response->assertOk();
    }
}

<?php

namespace Tests\Feature;

use App\Exports\AssetsExport;
use App\Exports\CmlExport;
use App\Exports\DmiExport;
use App\Exports\StretcherExport;
use App\Exports\Support\FormulaSafeValueBinder;
use App\Exports\WoExport;
use App\Helpers\RoleHelper;
use App\Imports\CmlImport;
use App\Imports\DmiImport;
use App\Imports\WoImport;
use App\Livewire\Master\Aircraft as AircraftPage;
use App\Livewire\Master\Airports;
use App\Livewire\Master\Categories;
use App\Livewire\Master\CbmStations;
use App\Livewire\Master\Divisions;
use App\Livewire\Master\Positions;
use App\Livewire\Modules\IctFinding\Index as IctIndex;
use App\Livewire\Modules\Ims\Master\AircraftTypes;
use App\Models\CmlLog;
use App\Models\DmiLog;
use App\Models\Ims\AircraftType;
use App\Models\SpecialistProject;
use App\Models\User;
use App\Models\WoLog;
use Database\Seeders\RegistryPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use Tests\TestCase;

class FullAuditRemediationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RegistryPermissionSeeder::class);
    }

    public function test_corrupt_and_dead_files_are_removed(): void
    {
        $this->assertFileDoesNotExist(app_path('Exports/LogExportSheet.php'));
        $this->assertFileDoesNotExist(app_path('Imports/AircraftCleaningImport.php'));
    }

    public function test_chunk_upload_and_specialist_print_routes_have_throttle_middleware(): void
    {
        $chunkRoute = Route::getRoutes()->getByName('uploads.chunk');
        $roRoute = Route::getRoutes()->getByName('modules.specialist.ro-print');
        $tagRoute = Route::getRoutes()->getByName('modules.specialist.us-tag-print');

        $this->assertNotNull($chunkRoute);
        $this->assertContains('throttle:120,1', $chunkRoute->gatherMiddleware());
        $this->assertContains('throttle:60,1', $roRoute->gatherMiddleware());
        $this->assertContains('throttle:60,1', $tagRoute->gatherMiddleware());
    }

    public function test_unauthorized_user_is_blocked_from_master_and_ict_components(): void
    {
        $plainUser = User::factory()->create(['is_default_password' => false, 'status' => 'active']);
        $this->actingAs($plainUser);

        foreach ([
            AircraftPage::class,
            Airports::class,
            Categories::class,
            CbmStations::class,
            Divisions::class,
            Positions::class,
            IctIndex::class,
        ] as $component) {
            Livewire::test($component)->assertForbidden();
        }
    }

    public function test_view_only_user_cannot_mutate_master_aircraft(): void
    {
        $viewer = User::factory()->create(['is_default_password' => false, 'status' => 'active']);
        $viewer->givePermissionTo('master.aircraft.view');

        Livewire::actingAs($viewer)
            ->test(AircraftPage::class)
            ->assertOk()
            ->call('create')
            ->assertForbidden();

        Livewire::actingAs($viewer)
            ->test(AircraftPage::class)
            ->assertOk()
            ->call('store')
            ->assertForbidden();
    }

    public function test_ims_aircraft_types_search_does_not_crash_on_missing_name_column(): void
    {
        $admin = User::factory()->create(['is_default_password' => false, 'status' => 'active']);
        $admin->assignRole(RoleHelper::SUPER_ADMIN);
        $admin->givePermissionTo('ims.master.manage');

        AircraftType::create([
            'code' => 'B738',
            'manufacturer' => 'Boeing',
            'model' => '737-800',
            'description' => 'Narrowbody',
            'is_active' => true,
        ]);

        Livewire::actingAs($admin)
            ->test(AircraftTypes::class)
            ->set('search', 'Boeing')
            ->assertOk()
            ->assertSee('B738');
    }

    public function test_specialist_document_controller_enforces_station_scope_and_avoids_readonly_mutation(): void
    {
        $project = SpecialistProject::create([
            'code' => 'SP-001',
            'reg' => 'PK-TST',
            'type' => 'B737-800',
            'title' => 'Latch Repair',
            'category' => SpecialistProject::CAT_INCOMING,
            'condition' => SpecialistProject::COND_UNSERVICEABLE,
            'status' => 'Open',
            'station' => 'SUB',
            'start_date' => '2026-10-10',
            'target_date' => '2026-10-20',
            'lead' => 'PIC Workshop',
            'quantity' => 1,
        ]);
        DB::table('specialist_projects')
            ->where('id', $project->id)
            ->update(['ro_number' => null, 'us_tag_number' => null]);

        $cgkUser = User::factory()->create([
            'is_default_password' => false,
            'status' => 'active',
            'station' => 'CGK',
            'sta_scope_mode' => 'custom_stas',
            'allowed_stations' => ['CGK'],
        ]);
        $cgkUser->assignRole(RoleHelper::PIC_CBM);
        $cgkUser->givePermissionTo('module.specialist.view');

        $this->actingAs($cgkUser)
            ->get(route('modules.specialist.ro-print', $project->id))
            ->assertForbidden();

        $subViewer = User::factory()->create([
            'is_default_password' => false,
            'status' => 'active',
            'station' => 'SUB',
            'sta_scope_mode' => 'custom_stas',
            'allowed_stations' => ['SUB'],
        ]);
        $subViewer->givePermissionTo('module.specialist.view');

        $this->actingAs($subViewer)
            ->get(route('modules.specialist.ro-print', $project->id))
            ->assertOk();

        $this->assertNull($project->fresh()->ro_number);

        $this->actingAs($subViewer)
            ->get(route('modules.specialist.us-tag-print', $project->id))
            ->assertOk();

        $this->assertNull($project->fresh()->us_tag_number);
    }

    public function test_exports_have_clean_headers_and_formula_injection_protection(): void
    {
        $this->assertSame("'=HYPERLINK(\"http://evil\")", FormulaSafeValueBinder::sanitizeString('=HYPERLINK("http://evil")'));
        $this->assertSame("'+1+1", FormulaSafeValueBinder::sanitizeString('+1+1'));
        $this->assertSame("'@SUM(A1)", FormulaSafeValueBinder::sanitizeString('@SUM(A1)'));
        $this->assertSame('-15', FormulaSafeValueBinder::sanitizeString('-15'));

        foreach ([
            new CmlExport,
            new DmiExport,
            new WoExport,
            new StretcherExport,
            new AssetsExport,
        ] as $export) {
            foreach ($export->headings() as $heading) {
                $this->assertStringNotContainsString('(', $heading);
                $this->assertStringNotContainsString(')', $heading);
                $this->assertStringNotContainsString('_', $heading);
            }
        }
    }

    public function test_cml_dmi_and_wo_imports_skip_blank_rows_and_prevent_duplicates(): void
    {
        $cmlImport = new CmlImport;
        $this->assertNull($cmlImport->model(['aircraft_registration' => '', 'no_doc' => '', 'description' => '']));
        $firstCml = $cmlImport->model(['date' => '2026-10-14', 'aircraft_registration' => 'PK-ABC', 'no_doc' => 'C100', 'description' => 'Seat fix']);
        $this->assertNotNull($firstCml);
        $firstCml->save();
        $this->assertNull($cmlImport->model(['date' => '2026-10-14', 'aircraft_registration' => 'PK-ABC', 'no_doc' => 'C100', 'description' => 'Seat fix']));
        $this->assertSame(1, CmlLog::count());
        $this->assertSame(1, $cmlImport->imported);
        $this->assertSame(2, $cmlImport->skipped);

        $dmiImport = new DmiImport;
        $this->assertNull($dmiImport->model([]));
        $firstDmi = $dmiImport->model(['date' => '2026-10-14', 'aircraft_registration' => 'PK-DEF', 'dmi_number' => 'D200', 'description' => 'Tray fix']);
        $this->assertNotNull($firstDmi);
        $firstDmi->save();
        $this->assertNull($dmiImport->model(['date' => '2026-10-14', 'aircraft_registration' => 'PK-DEF', 'dmi_number' => 'D200', 'description' => 'Tray fix']));
        $this->assertSame(1, DmiLog::count());

        $woImport = new WoImport;
        $this->assertNull($woImport->model([]));
        $firstWo = $woImport->model(['date' => '2026-10-14', 'aircraft_registration' => 'PK-GHI', 'wo_number' => '9001122', 'description' => 'Carpet fix']);
        $this->assertNotNull($firstWo);
        $firstWo->save();
        $this->assertNull($woImport->model(['date' => '2026-10-14', 'aircraft_registration' => 'PK-GHI', 'wo_number' => '9001122', 'description' => 'Carpet fix']));
        $this->assertSame(1, WoLog::count());
    }
}

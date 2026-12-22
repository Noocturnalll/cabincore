<?php

namespace Tests\Feature;

use App\Helpers\RoleHelper;
use App\Livewire\Modules\Inspection\AcSurveillance;
use App\Models\AcscDefect;
use App\Models\AcscInspection;
use App\Models\Division;
use App\Models\IctFinding;
use App\Models\RoleTier;
use App\Models\User;
use App\Services\Acsc\AcscFindingAnalyticsService;
use App\Services\Acsc\AcscIctReconciliationService;
use App\Services\Acsc\AcscPersonnelKpiService;
use Database\Seeders\RegistryPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AcscAppsScriptParityTest extends TestCase
{
    use RefreshDatabase;

    private function makeManagerUser(): User
    {
        $this->seed(RegistryPermissionSeeder::class);

        $user = User::factory()->create([
            'is_default_password' => false,
            'status' => 'active',
            'division_id' => Division::firstOrCreate(['name' => 'Cabin'])->id,
        ]);
        $user->assignRole(RoleHelper::MANAGER);

        return $user;
    }

    private function makeViewOnlyUser(): User
    {
        $this->seed(RegistryPermissionSeeder::class);

        $role = Role::firstOrCreate(['name' => 'ACSC View Only', 'guard_name' => 'web']);
        $viewPerm = Permission::firstOrCreate(['name' => 'module.ac_surveillance.view', 'guard_name' => 'web']);
        $role->syncPermissions([$viewPerm]);
        RoleTier::updateOrCreate(
            ['role_id' => $role->id],
            [
                'tier_level' => 5,
                'tier_name' => 'Viewer',
                'is_view_only' => true,
                'sta_scope_mode' => RoleTier::SCOPE_ALL,
                'module_permissions' => ['profile.view', 'module.ac_surveillance.view'],
                'is_active' => true,
            ]
        );

        $user = User::factory()->create([
            'is_default_password' => false,
            'status' => 'active',
            'division_id' => Division::firstOrCreate(['name' => 'Cabin'])->id,
        ]);
        $user->assignRole($role);

        return $user;
    }

    public function test_finding_analytics_classification_boxes_and_matrix(): void
    {
        $service = app(AcscFindingAnalyticsService::class);

        $this->assertSame('PLACARD EXTERIOR', $service->classifyItem('EXTERIOR', 'Placard peel off at fuselage'));
        $this->assertSame('PLACARD INTERIOR -VALIDITY STAMP', $service->classifyItem('CABIN', 'Validity sticker expired'));
        $this->assertSame('SEAT CAPT-FO', $service->classifyItem('COCKPIT', 'Pilot seat cover torn'));
        $this->assertSame('LAVATORY', $service->classifyItem('LAVATORIES', 'Faucet leaking'));
        $this->assertSame('CARPET-FLOOR', $service->classifyItem('CABIN', 'Carpet worn near row 5'));
        $this->assertSame('PPO & MARKING', $service->classifyItem('CABIN', 'Photoluminescent strip detached'));
        $this->assertSame('DIRTY', $service->classifyItem('CABIN', 'Sidewall stain near 12A'));
        $this->assertSame('OTHER', $service->classifyItem('OTHERS', 'Unusual rattle noise'));

        $insp = AcscInspection::create([
            'ac_reg' => 'PK-LJT',
            'operator' => 'LION AIR',
            'aoc' => 'LION AIR',
            'sta_sector' => 'CGK',
            'date' => '2026-12-10',
            'surveyor' => 'Fajar',
            'score_total' => 80,
            'grade' => 'B',
        ]);
        $insp->defects()->createMany([
            ['area' => 'EXTERIOR', 'doc_type' => 'Additional', 'status' => 'Open', 'description' => 'Placard peel off'],
            ['area' => 'CABIN', 'doc_type' => 'NSRDI', 'no_doc' => 'NLA001', 'status' => 'Closed', 'description' => 'Carpet torn'],
        ]);

        $all = $service->getFindings();
        $acData = $service->buildAcFindingData($all);
        $this->assertSame(2, $acData['summary']['total']);
        $this->assertSame(1, $acData['summary']['open']);
        $this->assertSame(1, $acData['summary']['closed']);
        $this->assertSame(50, $acData['summary']['closed_pct']);

        $itemData = $service->buildItemFindingData($all);
        $this->assertSame(2, $itemData['grand_total']);
        $this->assertSame(2, $itemData['col_totals']['JT']);
    }

    public function test_personnel_kpi_scales_target_by_quarter_span(): void
    {
        $insp1 = AcscInspection::create([
            'ac_reg' => 'PK-K1',
            'operator' => 'LION AIR',
            'aoc' => 'LION AIR',
            'type' => 'B737-800NG',
            'date' => '2026-10-05',
            'surveyor' => 'Dina',
            'score_total' => 80,
            'grade' => 'B',
        ]);
        $insp1->defects()->create(['area' => 'CABIN', 'doc_type' => 'NSRDI', 'status' => 'Open', 'description' => 'Seat torn']);

        AcscInspection::create([
            'ac_reg' => 'PK-K2',
            'operator' => 'BATIK AIR',
            'aoc' => 'BATIK AIR',
            'type' => 'A320-200',
            'date' => '2026-12-05',
            'surveyor' => 'Dina',
            'score_total' => 92,
            'grade' => 'A',
        ]);

        $kpi = app(AcscPersonnelKpiService::class)->getPersonnelKpi('2026-10-01', '2026-12-31');
        $this->assertSame(1, $kpi['quarters']);
        $this->assertSame(2, $kpi['totals']['inspections']);

        $dina = collect($kpi['people'])->firstWhere('name', 'Dina');
        $this->assertNotNull($dina);
        $this->assertSame(2, $dina['inspections']);
        $this->assertSame(27, $dina['target']);
        $this->assertSame(1, $dina['defects']);
        $this->assertSame(86.0, $dina['avg_score']);

        // Across 2 quarters (Jul..Dec, with data in Sep and Dec) -> target doubles
        AcscInspection::create([
            'ac_reg' => 'PK-K3',
            'operator' => 'LION AIR',
            'aoc' => 'LION AIR',
            'date' => '2026-09-20',
            'surveyor' => 'Dina',
            'score_total' => 85,
            'grade' => 'B',
        ]);
        $kpi2 = app(AcscPersonnelKpiService::class)->getPersonnelKpi('2026-07-01', '2026-12-31');
        $this->assertSame(2, $kpi2['quarters']);
        $dina2 = collect($kpi2['people'])->firstWhere('name', 'Dina');
        $this->assertSame(54, $dina2['target']);
    }

    public function test_ict_reconciliation_exact_similar_missing_only_ict_and_batch_close(): void
    {
        $insp = AcscInspection::create([
            'ac_reg' => 'PK-REC',
            'operator' => 'SUPER AIR JET',
            'aoc' => 'SUPER AIR JET',
            'date' => '2026-12-10',
            'surveyor' => 'Fajar',
            'score_total' => 94,
            'grade' => 'A',
        ]);
        $insp->items()->create(['area' => 'CABIN', 'item' => 'CARPETS', 'func' => 5, 'appearance' => 5]);
        $exactDefect = $insp->defects()->create(['area' => 'CABIN', 'doc_type' => 'Additional', 'status' => 'Open', 'description' => 'SEAT 12A ARMREST BROKEN']);
        $insp->defects()->create(['area' => 'CABIN', 'doc_type' => 'Additional', 'status' => 'Open', 'description' => 'CARPET NEAR ROW 15 STAINED BADLY']);
        $insp->defects()->create(['area' => 'CABIN', 'doc_type' => 'Additional', 'status' => 'Open', 'description' => 'COMPLETELY UNIQUE UNMATCHED ITEM XYZ']);

        IctFinding::create([
            'category' => 'PI',
            'no_finding' => 'F-EXACT',
            'aircraft_registration' => 'PK-REC',
            'inspector_name' => 'FAJAR HARAHAP',
            'perform_date' => '2026-12-10',
            'defect_description' => 'Seat 12A armrest broken!',
            'status' => 'Closed',
            'station' => 'CGK',
        ]);
        IctFinding::create([
            'category' => 'PI',
            'no_finding' => 'F-SIM',
            'aircraft_registration' => 'PK-REC',
            'inspector_name' => 'FAJAR HARAHAP',
            'perform_date' => '2026-12-11',
            'defect_description' => 'Carpet near row 15 stained',
            'status' => 'Open',
            'station' => 'CGK',
        ]);
        IctFinding::create([
            'category' => 'PI',
            'no_finding' => 'F-ONLY',
            'aircraft_registration' => 'PK-OTH',
            'inspector_name' => 'FAJAR HARAHAP',
            'perform_date' => '2026-12-12',
            'defect_description' => 'Galley oven latch unserviceable',
            'status' => 'Open',
            'station' => 'CGK',
        ]);

        $service = app(AcscIctReconciliationService::class);
        $result = $service->reconcile();

        $this->assertFalse($result['empty']);
        $this->assertSame(1, $result['counts']['done']);
        $this->assertSame(1, $result['counts']['similar']);
        $this->assertSame(1, $result['counts']['missing']);
        $this->assertCount(1, $result['only_ict']);
        $this->assertSame('F-ONLY', $result['only_ict'][0]['finding_no']);

        $closeStats = $service->batchCloseMatchedDefects();
        $this->assertSame(1, $closeStats['closed_count']);
        $this->assertSame(AcscDefect::STATUS_CLOSED, $exactDefect->fresh()->status);
        $this->assertNotNull($exactDefect->fresh()->closed_at);
    }

    public function test_livewire_tabs_toggle_status_rbac_and_drive_photo_edit(): void
    {
        $manager = $this->makeManagerUser();
        $viewer = $this->makeViewOnlyUser();

        $insp = AcscInspection::create([
            'ac_reg' => 'PK-LW1',
            'operator' => 'BATIK AIR',
            'aoc' => 'BATIK AIR',
            'sta_sector' => 'CGK',
            'date' => '2026-12-15',
            'surveyor' => 'Dila',
            'score_total' => 98,
            'grade' => 'A',
            'area_scores' => ['CABIN' => 98],
        ]);
        $insp->items()->create(['area' => 'CABIN', 'item' => 'CARPETS', 'func' => 5, 'appearance' => 5]);
        $defect = $insp->defects()->create([
            'area' => 'CABIN',
            'doc_type' => 'Additional',
            'status' => 'Open',
            'description' => 'Seat cover stained',
            'photos' => [['id' => '1DrivePhotoEditCheck123', 'drive_id' => '1DrivePhotoEditCheck123']],
        ]);

        // Manager can access Findings, KPI + modal, ICT Cross-Check, edit Drive photo, and toggle status
        Livewire::actingAs($manager)
            ->test(AcSurveillance::class)
            ->set('activeTab', 'findings')
            ->assertSee('A/C Findings by Area')
            ->call('setFindingsSubTab', 'item')
            ->assertSee('Summary Finding Self Audit Cabin Maintenance')
            ->call('toggleDefectStatus', $defect->id)
            ->set('activeTab', 'kpi')
            ->assertSee('KPI Personel Surveyor')
            ->call('openKpiPersonDetail', 'Dila')
            ->assertSee('Surveyor Detail')
            ->call('closeKpiPersonDetail')
            ->set('activeTab', 'ict')
            ->call('setIctSubTab', 'reconcile')
            ->assertSee('ACSC vs ICT Cross-Check')
            ->call('editInspection', $insp->id)
            ->assertSee('1DrivePhotoEditCheck123', false);

        $this->assertSame(AcscDefect::STATUS_CLOSED, $defect->fresh()->status);
        $this->assertNotNull($defect->fresh()->closed_at);

        // View-only user can navigate read-only tabs, but receives 403 on toggleDefectStatus
        Livewire::actingAs($viewer)
            ->test(AcSurveillance::class)
            ->set('activeTab', 'findings')
            ->call('setFindingsSubTab', 'item')
            ->assertSee('Summary Finding Self Audit Cabin Maintenance')
            ->call('toggleDefectStatus', $defect->id)
            ->assertForbidden();
    }
}

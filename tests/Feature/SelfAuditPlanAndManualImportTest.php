<?php

namespace Tests\Feature;

use App\Helpers\RoleHelper;
use App\Livewire\Modules\Inspection\SelfAudit as SelfAuditComponent;
use App\Models\Aircraft;
use App\Models\IctFinding;
use App\Models\SelfAudit;
use App\Models\SelfAuditPlan;
use App\Models\User;
use App\Services\Inspection\SelfAuditManualImporter;
use App\Services\Inspection\SelfAuditPlanService;
use Database\Seeders\RegistryPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Tests\TestCase;

class SelfAuditPlanAndManualImportTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsRole(string $role): User
    {
        $this->seed(RegistryPermissionSeeder::class);
        $user = User::factory()->create([
            'is_default_password' => false,
            'status' => 'active',
        ]);
        $user->assignRole($role);
        $this->actingAs($user);

        return $user;
    }

    public function test_bulk_plan_creation_and_anti_double_check_enforcement(): void
    {
        $this->actingAsRole(RoleHelper::MANAGER);

        Aircraft::create(['registration' => 'PK-LQP', 'tipe' => 'B737-800', 'maskapai' => 'Lion Air', 'status' => 'Aktif']);
        Aircraft::create(['registration' => 'PK-BKM', 'tipe' => 'A320', 'maskapai' => 'Batik Air', 'status' => 'Aktif']);

        $planDate = '2026-12-10';

        // 1. Bulk add 2 registrations for PI
        Livewire::test(SelfAuditComponent::class)
            ->call('openPlanModal')
            ->set('p_plan_date', $planDate)
            ->set('p_division', 'PI')
            ->set('p_station', 'CGK')
            ->set('p_registrations', "PK-LQP, pkbkm\nPK-LQP")
            ->set('p_inspector', 'Inspector PI 1')
            ->call('savePlan')
            ->assertHasNoErrors();

        $this->assertDatabaseCount('self_audit_plans', 2);
        $this->assertDatabaseHas('self_audit_plans', [
            'aircraft_registration' => 'PK-LQP',
            'operator' => 'JT',
            'division' => 'PI',
            'station' => 'CGK',
            'status' => 'Planned',
        ]);
        $this->assertDatabaseHas('self_audit_plans', [
            'aircraft_registration' => 'PK-BKM',
            'operator' => 'ID',
            'division' => 'PI',
            'station' => 'CGK',
            'status' => 'Planned',
        ]);

        // 2. Exact same date + registration must ALWAYS be blocked
        Livewire::test(SelfAuditComponent::class)
            ->call('openPlanModal')
            ->set('p_plan_date', $planDate)
            ->set('p_division', 'CBM')
            ->set('p_station', 'CGK')
            ->set('p_registrations', 'PK-LQP')
            ->set('p_allow_recent_overlap', true)
            ->call('savePlan')
            ->assertHasErrors(['p_registrations']);

        // 3. Different date within 14-day window blocked unless explicitly confirmed
        Livewire::test(SelfAuditComponent::class)
            ->call('openPlanModal')
            ->set('p_plan_date', '2026-12-15')
            ->set('p_division', 'PI')
            ->set('p_station', 'SUB')
            ->set('p_registrations', 'PK-LQP')
            ->set('p_allow_recent_overlap', false)
            ->call('savePlan')
            ->assertHasErrors(['p_registrations']);

        // 4. Allowed when user ticks confirmation for different date
        Livewire::test(SelfAuditComponent::class)
            ->call('openPlanModal')
            ->set('p_plan_date', '2026-12-15')
            ->set('p_division', 'PI')
            ->set('p_station', 'SUB')
            ->set('p_registrations', 'PK-LQP')
            ->set('p_allow_recent_overlap', true)
            ->call('savePlan')
            ->assertHasNoErrors();

        $this->assertDatabaseCount('self_audit_plans', 3);
    }

    public function test_saving_self_audit_auto_completes_matching_plan_and_start_from_plan_prefills_form(): void
    {
        $this->actingAsRole(RoleHelper::MANAGER);

        $plan = SelfAuditPlan::create([
            'plan_date' => '2026-12-12',
            'division' => 'PI',
            'aircraft_registration' => 'PK-SAW',
            'operator' => 'IU',
            'station' => 'SUB',
            'assigned_inspector' => 'Budi PI',
            'status' => SelfAuditPlan::STATUS_PLANNED,
        ]);

        $component = Livewire::test(SelfAuditComponent::class)
            ->call('startAuditFromPlan', $plan->id)
            ->assertSet('activeTab', 'form')
            ->assertSet('f_schedule_type', 'PI')
            ->assertSet('f_ac_reg', 'PK-SAW')
            ->assertSet('f_station', 'SUB')
            ->assertSet('f_provider', 'IU')
            ->assertSet('f_inspector_name', 'Budi PI')
            ->call('saveAudit')
            ->assertHasNoErrors();

        $savedAudit = SelfAudit::where('ac_reg', 'PK-SAW')->firstOrFail();
        $plan->refresh();

        $this->assertSame(SelfAuditPlan::STATUS_DONE, $plan->status);
        $this->assertSame($savedAudit->id, $plan->self_audit_id);
        $this->assertNotNull($component);
    }

    public function test_manual_gform_csv_import_creates_multi_division_audits_findings_and_completes_plans(): void
    {
        $this->actingAsRole(RoleHelper::MANAGER);

        $plan = SelfAuditPlan::create([
            'plan_date' => '2026-12-02',
            'division' => 'PI',
            'aircraft_registration' => 'PK-LQP',
            'operator' => 'JT',
            'station' => 'CGK',
            'status' => SelfAuditPlan::STATUS_PLANNED,
        ]);

        $csv = implode("\r\n", [
            'Tanggal,Divisi,Registrasi,AOC,Station,Inspector,Area,Defect Description,Part Category,Severity,Corrective Action,Remarks',
            '2026-12-02,CBM,PK-LQP,JT,CGK,Auditor CBM,E. CABIN AREA,Seat cover 12A sobek,SEAT,Minor,Replace cover,GForm',
            '2026-12-02,CBM,PK-LQP,JT,CGK,Auditor CBM,D. LAVATORY AREA,Wastafel mampet,LAVATORY,Major,Flush drain,GForm',
            '2026-12-02,PAINTING,PK-BKM,ID,CGK,Auditor Paint,A. GENERAL EXTERIOR AREA,Paint peel off fuselage kiri,EXTERIOR,Major,Repaint area,GForm',
            '2026-12-02,AIEC,PK-IUJ,IU,SUB,Auditor AIEC,E. CABIN AREA,No Defect,,Minor,,Clean',
        ]);

        $file = UploadedFile::fake()->createWithContent('gform_self_audit.csv', $csv);

        Livewire::test(SelfAuditComponent::class)
            ->set('manualImportFile', $file)
            ->set('manualImportDivision', 'CBM')
            ->call('importManualSelfAudit')
            ->assertHasNoErrors();

        // 3 sessions: (CBM PK-LQP with 2 defects), (PAINTING PK-BKM with 1 defect), (AIEC PK-IUJ Passed 0 defects)
        $this->assertDatabaseCount('self_audits', 3);

        $cbmAudit = SelfAudit::where('ac_reg', 'PK-LQP')->where('schedule_type', 'CBM')->firstOrFail();
        $this->assertSame(2, $cbmAudit->total_published_findings);

        $paintAudit = SelfAudit::where('ac_reg', 'PK-BKM')->where('schedule_type', 'PAINTING')->firstOrFail();
        $this->assertSame(1, $paintAudit->total_published_findings);

        $aiecAudit = SelfAudit::where('ac_reg', 'PK-IUJ')->where('schedule_type', 'AIEC')->firstOrFail();
        $this->assertSame(0, $aiecAudit->total_published_findings);
        $this->assertSame('Passed', $aiecAudit->status);

        // ICT Findings synchronized automatically for all 3 defects
        $this->assertSame(3, IctFinding::where('category', 'SELF_AUDIT')->count());

        // Matching PI plan for PK-LQP automatically completed
        $plan->refresh();
        $this->assertSame(SelfAuditPlan::STATUS_DONE, $plan->status);
        $this->assertSame($cbmAudit->id, $plan->self_audit_id);

        // Readiness summary reflects all divisions
        $readiness = app(SelfAuditPlanService::class)->readinessSummary();
        $this->assertSame(1, $readiness['divisions']['CBM']['audits']);
        $this->assertSame(2, $readiness['divisions']['CBM']['findings']);
        $this->assertSame(1, $readiness['divisions']['PAINTING']['audits']);
        $this->assertSame(1, $readiness['divisions']['AIEC']['audits']);
        $this->assertSame(3, $readiness['unique_audited_fleet']);
    }

    public function test_self_audit_page_renders_new_tabs_and_template_download(): void
    {
        $this->actingAsRole(RoleHelper::MANAGER);

        $this->get(route('modules.inspection.self-audit'))
            ->assertOk()
            ->assertSee('Self Audit Plan (PI)')
            ->assertSee('Import GForm / Manual')
            ->assertSee('Kesiapan Self Audit Multi-Divisi');

        $csv = SelfAuditManualImporter::templateCsvContent();
        $this->assertStringContainsString('Tanggal', $csv);
        $this->assertStringContainsString('PAINTING', $csv);
        $this->assertStringContainsString('AIEC', $csv);
    }
}

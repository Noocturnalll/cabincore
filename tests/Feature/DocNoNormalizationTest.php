<?php

namespace Tests\Feature;

use App\Helpers\RoleHelper;
use App\Livewire\Modules\Reporting\Index as ReportingIndex;
use App\Models\AcscDefect;
use App\Models\AircraftCleaning;
use App\Models\CmlLog;
use App\Models\DmiLog;
use App\Models\FumigationWo;
use App\Models\IctFinding;
use App\Models\NsrdiLog;
use App\Models\PnInvestigation;
use App\Models\SelfAudit;
use App\Models\SelfAuditDefect;
use App\Models\SpecialistProject;
use App\Models\User;
use App\Models\WoLog;
use App\Services\Acsc\AcscInspectionService;
use App\Support\DocNoNormalizer;
use App\Support\DocTypeNormalizer;
use Database\Seeders\RegistryPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DocNoNormalizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RegistryPermissionSeeder::class);
    }

    private function admin(): User
    {
        $user = User::factory()->create([
            'status' => 'active',
            'is_default_password' => false,
        ]);
        $user->assignRole(RoleHelper::SUPER_ADMIN);

        return $user;
    }

    public function test_normalizer_strips_all_whitespace_and_excel_artifacts_while_preserving_separators(): void
    {
        $this->assertSame('NBA8929748', DocNoNormalizer::normalize('  nba 8929 748  '));
        $this->assertSame('NBA8398247', DocNoNormalizer::normalize("NBA\t839\u{00A0}8247\u{200B}"));
        $this->assertSame('2355478', DocNoNormalizer::normalize(2355478.0));
        $this->assertSame('2355478', DocNoNormalizer::normalize("' 2355478.00 "));
        $this->assertSame('WO-123/A', DocNoNormalizer::normalize('  wo - 123 / a  '));
        $this->assertNull(DocNoNormalizer::normalize("  \t\u{00A0}  "));
        $this->assertSame('', DocNoNormalizer::normalizeOrEmpty('   '));

        [$docType, $noDoc] = DocTypeNormalizer::normalizePair('CML', '  nba 8929 748  ');
        $this->assertSame('CML', $docType);
        $this->assertSame('NBA8929748', $noDoc);
    }

    public function test_production_models_and_reporting_hub_strip_spaces_from_doc_numbers(): void
    {
        $user = $this->admin();

        $wo = WoLog::create([
            'wo_number' => '  wo 2355 478  ',
            'aircraft_registration' => 'PK-LFF',
            'act_station' => 'CGK',
            'date' => '2026-12-28',
            'status' => 'Closed',
            'description' => 'Seat repair',
        ]);
        $this->assertSame('WO2355478', $wo->fresh()->wo_number);

        $dmi = DmiLog::create([
            'dmi_number' => '  dmi 11 22  ',
            'wo_number' => '  wo 99 88  ',
            'aircraft_registration' => 'PK-LFF',
            'act_station' => 'CGK',
            'date' => '2026-12-28',
            'status' => 'Closed',
            'description' => 'Tray latch',
        ]);
        $this->assertSame('DMI1122', $dmi->fresh()->dmi_number);
        $this->assertSame('WO9988', $dmi->fresh()->wo_number);

        $nsrdi = NsrdiLog::create([
            'nsrdi_number' => '  nba 8929 748  ',
            'aircraft_registration' => 'PK-LFF',
            'act_station' => 'CGK',
            'plan_date' => '2026-12-28',
            'category' => 'CBM',
            'status' => 'Closed',
            'description' => 'Carpet tear',
        ]);
        $this->assertSame('NBA8929748', $nsrdi->fresh()->nsrdi_number);

        $cml = CmlLog::create([
            'no_doc' => '  cml 554 321  ',
            'aircraft_registration' => 'PK-LFF',
            'station' => 'CGK',
            'date' => '2026-12-28',
            'status' => 'Closed',
            'description' => 'Armrest cover',
        ]);
        $this->assertSame('CML554321', $cml->fresh()->no_doc);

        $cleaning = AircraftCleaning::create([
            'ref_no' => '  cln 77 88  ',
            'aircraft_registration' => 'PK-LFF',
            'station' => 'CGK',
            'date' => '2026-12-28',
            'shift' => 'Pagi',
            'type' => 'DCI',
            'status' => 'Closed',
        ]);
        $this->assertSame('CLN7788', $cleaning->fresh()->ref_no);

        $fum = FumigationWo::create([
            'wo_number' => '  fum 2026 01  ',
            'aircraft_registration' => 'PK-LFF',
            'station' => 'CGK',
            'date' => '2026-12-28',
            'status' => 'Open',
            'description' => 'Cabin fumigation',
        ]);
        $this->assertSame('FUM202601', $fum->fresh()->wo_number);

        $sp = SpecialistProject::create([
            'code' => 'SP-NODOC-1',
            'wo_number' => '  wo rob 01  ',
            'source_doc_ref' => '  nba 123 456  ',
            'title' => 'Repair seat',
            'part_name' => 'Seat Assembly',
            'reg' => 'PK-LFF',
            'donor_reg' => 'PK-LFF',
            'type' => 'Cabin Component Repair',
            'category' => SpecialistProject::CAT_INCOMING,
            'station' => 'CGK',
            'start_date' => '2026-12-28',
            'target_date' => '2026-12-30',
            'progress' => 0,
            'lead' => 'Lead',
            'status' => SpecialistProject::STATUS_QUEUED,
            'condition' => SpecialistProject::COND_UNSERVICEABLE,
            'priority' => SpecialistProject::PRIORITY_NORMAL,
        ]);
        $this->assertSame('WOROB01', $sp->fresh()->wo_number);
        $this->assertSame('NBA123456', $sp->fresh()->source_doc_ref);

        Livewire::actingAs($user)
            ->test(ReportingIndex::class)
            ->set('reportType', 'nsrdi')
            ->set('reportDate', '2026-12-28')
            ->set('aircraftRegistration', 'PK-LFF')
            ->set('docNumber', '  NBA 8398 247  ')
            ->set('station', 'CGK')
            ->set('status', 'Closed')
            ->set('description', 'Defect test via hub')
            ->call('submitReport')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('nsrdi_logs', ['nsrdi_number' => 'NBA8398247']);
    }

    public function test_inspection_models_and_acsc_bulk_insert_strip_spaces_and_keep_null_no_doc(): void
    {
        $inspection = app(AcscInspectionService::class)->saveInspection([
            'acReg' => 'PK-LFF',
            'operator' => 'JT',
            'type' => 'B737-800',
            'staSector' => 'CGK',
            'date' => '2026-12-28',
            'surveyor' => 'Inspector',
            'remarks' => '',
            'items' => [
                ['area' => 'CABIN', 'group' => 'Seat', 'item' => 'Cushion', 'func' => 4, 'appearance' => 4],
            ],
            'defects' => [
                [
                    'area' => 'CABIN',
                    'docType' => 'CML',
                    'noDoc' => '  NBA 8929 748  ',
                    'status' => 'Open',
                    'description' => 'Seat torn',
                    'photos' => [],
                ],
            ],
        ]);

        $this->assertSame('NBA8929748', AcscDefect::where('inspection_id', $inspection->id)->value('no_doc'));

        $defect = AcscDefect::create([
            'inspection_id' => $inspection->id,
            'area' => 'CABIN',
            'doc_type' => 'CML',
            'no_doc' => '  nba 8398 247  ',
            'status' => 'Open',
            'description' => 'Direct create',
        ]);
        $this->assertSame('NBA8398247', $defect->fresh()->no_doc);

        $ictWithDoc = IctFinding::create([
            'category' => 'PI',
            'date' => '2026-12-28',
            'no_finding' => '  ict pi 001  ',
            'no_rec' => '  rec 2026 01  ',
            'no_doc' => '  nba 8929 748  ',
            'operator' => 'JT',
            'aircraft_registration' => 'PK-LFF',
            'station' => 'CGK',
            'defect_description' => 'Finding with doc',
            'status' => 'Open',
        ]);
        $this->assertSame('ICTPI001', $ictWithDoc->fresh()->no_finding);
        $this->assertSame('REC202601', $ictWithDoc->fresh()->no_rec);
        $this->assertSame('NBA8929748', $ictWithDoc->fresh()->no_doc);

        $ictNoDoc = IctFinding::create([
            'category' => 'PI',
            'date' => '2026-12-28',
            'no_finding' => 'ICTPI002',
            'no_doc' => '   ',
            'operator' => 'JT',
            'aircraft_registration' => 'PK-LFF',
            'station' => 'CGK',
            'defect_description' => 'Finding without doc',
            'status' => 'Open',
        ]);
        $this->assertNull($ictNoDoc->fresh()->no_doc);

        $pn = PnInvestigation::create([
            'ticket_no' => 'PN-TEST-01',
            'request_date' => '2026-12-28',
            'nsrdi_number' => '  nba 8929 748  ',
            'aircraft_registration' => 'PK-LFF',
            'station' => 'CGK',
            'issue_type' => PnInvestigation::ISSUE_MISSING_EMRO_PN,
            'defect_description' => 'Missing PN',
            'status' => PnInvestigation::STATUS_OPEN,
        ]);
        $this->assertSame('NBA8929748', $pn->fresh()->nsrdi_number);

        $audit = SelfAudit::create([
            'no_rec' => 'SA-TEST-01',
            'plan_date' => '2026-12-28',
            'ac_reg' => 'PK-LFF',
            'station' => 'CGK',
            'inspector_name' => 'Inspector',
            'status' => 'Open',
        ]);
        $saDefect = SelfAuditDefect::create([
            'self_audit_id' => $audit->id,
            'no_finding' => '  sa 2026 001  ',
            'defect_description' => 'Test defect',
            'status' => 'Open',
        ]);
        $this->assertSame('SA2026001', $saDefect->fresh()->no_finding);
    }
}

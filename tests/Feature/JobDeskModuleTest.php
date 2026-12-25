<?php

namespace Tests\Feature;

use App\Helpers\RoleHelper;
use App\Livewire\Modules\DailyJobAssigment\Index as DjaIndex;
use App\Livewire\Modules\Inspection\IctFindings;
use App\Livewire\Modules\JobDesk\Index;
use App\Livewire\Modules\Lgt\Index as LgtIndex;
use App\Models\AcscDefect;
use App\Models\AcscInspection;
use App\Models\AircraftCleaning;
use App\Models\CmlLog;
use App\Models\DailyJobAssignment;
use App\Models\DjaDescriptionFilter;
use App\Models\DjaNsrdiR00;
use App\Models\DmiLog;
use App\Models\FumigationWo;
use App\Models\IctFinding;
use App\Models\LgtRecord;
use App\Models\NsrdiLog;
use App\Models\NsrdiOverdue;
use App\Models\PpoSchedule;
use App\Models\RoleTier;
use App\Models\Rotation;
use App\Models\Stretcher;
use App\Models\StretcherTransaction;
use App\Models\User;
use App\Models\WoLog;
use App\Services\Dja\DjaWorkbookImporter;
use App\Services\Dja\UnplannedSheetPusher;
use App\Services\GoogleSheetsSyncService;
use App\Services\JobDesk\StationJobAggregator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Mockery;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class JobDeskModuleTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        Role::findOrCreate(RoleHelper::SUPER_ADMIN, 'web');
        $user = User::factory()->create(['is_default_password' => false, 'status' => 'active']);
        $user->assignRole(RoleHelper::SUPER_ADMIN);

        return $user;
    }

    public function test_job_desk_route_enforces_permissions_and_renders_for_authorized_users(): void
    {
        $guestResponse = $this->get(route('modules.jobs'));
        $guestResponse->assertRedirect(route('login'));

        $plainUser = User::factory()->create(['is_default_password' => false, 'status' => 'active']);
        $this->actingAs($plainUser)
            ->get(route('modules.jobs'))
            ->assertForbidden();

        $admin = $this->admin();
        $this->actingAs($admin)
            ->get(route('modules.jobs', ['sta' => 'CGK']))
            ->assertOk()
            ->assertSee('Job')
            ->assertSee('STA CGK');
    }

    public function test_cgk_jobdesk_collects_jobs_from_dja_and_all_other_modules_and_filters_by_station(): void
    {
        $admin = $this->admin();
        $today = now()->toDateString();

        // 1. DJA Planned WO at CGK vs SUB
        $djaCgk = DailyJobAssignment::create([
            'date' => $today,
            'aircraft_registration' => 'PK-CGK1',
            'task_id' => 'WO-CGK-101',
            'job_type' => 'R01/WO',
            'description' => 'Seat track repair row 12',
            'station' => 'CGK',
        ]);
        WoLog::create([
            'dja_id' => $djaCgk->id,
            'date' => $today,
            'plan_date' => $today,
            'aircraft_registration' => 'PK-CGK1',
            'wo_number' => 'WO-CGK-101',
            'task_card' => '25-20-01',
            'task_card_description' => 'SEAT TRACK INSPECTION CGK',
            'description' => 'Seat track repair row 12',
            'plan_station' => 'CGK',
            'status' => 'Open',
            'is_submitted' => false,
        ]);

        $djaSub = DailyJobAssignment::create([
            'date' => $today,
            'aircraft_registration' => 'PK-SUB9',
            'task_id' => 'WO-SUB-909',
            'job_type' => 'R01/WO',
            'description' => 'SUB only cabin job',
            'station' => 'SUB',
        ]);
        WoLog::create([
            'dja_id' => $djaSub->id,
            'date' => $today,
            'plan_date' => $today,
            'aircraft_registration' => 'PK-SUB9',
            'wo_number' => 'WO-SUB-909',
            'description' => 'SUB only cabin job',
            'plan_station' => 'SUB',
            'status' => 'Open',
            'is_submitted' => false,
        ]);

        // 2. Standalone DJA Plan without child logs
        DailyJobAssignment::create([
            'date' => $today,
            'aircraft_registration' => 'PK-CGK2',
            'task_id' => 'DJA-PLAN-CGK',
            'job_type' => 'R01/WO',
            'description' => 'Standalone DJA CGK Assignment',
            'station' => 'CGK',
        ]);

        // 3. DJA NSRDI R00
        DjaNsrdiR00::create([
            'plan_date' => $today,
            'nsrdi_number' => 'R00-CGK-77',
            'aircraft_registration' => 'PK-CGK3',
            'aoc' => 'ID',
            'description' => 'Tray table latch R00 CGK',
            'plan_station' => 'CGK',
            'readiness_status' => DjaNsrdiR00::STATUS_OK,
            'is_matched_daily_report' => false,
        ]);

        // 4. Unplanned NSRDI (Painting Open) at CGK & SUB
        NsrdiLog::create([
            'plan_date' => $today,
            'report_date' => $today,
            'aircraft_registration' => 'PK-CGK4',
            'nsrdi_number' => 'NSR-CGK-202',
            'description' => 'Overhead bin hinge loose CGK',
            'category' => 'PAINTING',
            'import_source' => 'painting_report',
            'act_station' => 'CGK',
            'status' => 'Open',
        ]);
        NsrdiLog::create([
            'plan_date' => $today,
            'report_date' => $today,
            'aircraft_registration' => 'PK-SUB8',
            'nsrdi_number' => 'NSR-SUB-808',
            'description' => 'SUB NSRDI defect',
            'category' => 'PAINTING',
            'import_source' => 'painting_report',
            'act_station' => 'SUB',
            'status' => 'Open',
        ]);

        // 5. CML Open at CGK
        CmlLog::create([
            'date' => $today,
            'aircraft_registration' => 'PK-CGK5',
            'station' => 'CGK',
            'no_doc' => 'CML-CGK-303',
            'description' => 'Galley latch CML CGK',
            'status' => 'Open',
        ]);

        // 6. LGT Open at CGK
        LgtRecord::create([
            'work_date' => $today,
            'station' => 'CGK',
            'aircraft_registration' => 'PK-LGT1',
            'sta_time' => '08:00',
            'std_time' => '16:00',
            'cbm_action' => 'Replace 6 seat cushions LGT CGK',
            'cbm_status' => 'OPEN',
        ]);

        // 7. PPO Painting at CGK
        PpoSchedule::create([
            'ac_reg' => 'PK-PPO1',
            'operator' => 'ID',
            'station' => 'CGK',
            'plan_date' => $today,
            'year' => (int) now()->year,
            'quarter' => (int) now()->quarter,
            'week_number' => (int) now()->weekOfYear,
            'status' => PpoSchedule::STATUS_PLANNED,
            'work_scope' => 'Nose radome repaint CGK',
        ]);

        // 8. Fumigation WO Open at CGK
        FumigationWo::create([
            'wo_number' => 'FUM-CGK-404',
            'aircraft_registration' => 'PK-FUM1',
            'date' => $today,
            'station' => 'CGK',
            'description' => 'Cabin fumigation schedule CGK',
            'status' => 'Open',
        ]);

        // 9. Aircraft Cleaning AIEC Open at CGK
        AircraftCleaning::create([
            'date' => $today,
            'station' => 'CGK',
            'aircraft_registration' => 'PK-CLN1',
            'type' => 'DCI',
            'shift' => 'Night',
            'ref_no' => 'CLN-CGK-505',
            'status' => 'Open',
        ]);

        // 10. Stretcher IN_TRANSIT to CGK
        $stretcher = Stretcher::create([
            'code' => 'STR-01',
            'name' => 'Stretcher Unit 01',
            'current_station' => 'KNO',
        ]);
        StretcherTransaction::create([
            'stretcher_id' => $stretcher->id,
            'date' => $today,
            'aircraft_registration' => 'PK-STR1',
            'flight_number' => 'ID-707',
            'origin_station' => 'KNO',
            'destination_station' => 'CGK',
            'route' => 'KNO - CGK',
            'passenger_name' => 'Pasien Medis',
            'status' => 'IN_TRANSIT',
        ]);

        // 11. ICT Finding & ACSC Defect at CGK
        IctFinding::create([
            'date' => $today,
            'no_finding' => 'ICT-CGK-606',
            'aircraft_registration' => 'PK-ICT1',
            'station' => 'CGK',
            'defect_description' => 'Carpet edge frayed row 5',
            'status' => 'Open',
            'deployed_to_job_at' => now(),
        ]);
        $acsc = AcscInspection::create([
            'ac_reg' => 'PK-ASC1',
            'sta_sector' => 'CGK',
            'date' => $today,
            'score_total' => 95.0,
            'grade' => 'A',
        ]);
        AcscDefect::create([
            'inspection_id' => $acsc->id,
            'area' => 'Cabin',
            'no_doc' => 'ACSC-CGK-707',
            'status' => AcscDefect::STATUS_OPEN,
            'description' => 'Window shade stuck CGK',
        ]);

        // Check STA CGK view
        $page = Livewire::actingAs($admin)
            ->test(Index::class, ['stationFilter' => 'CGK'])
            ->assertSee('WO-CGK-101')
            ->assertSee('DJA-PLAN-CGK')
            ->assertSee('R00-CGK-77')
            ->assertSee('NSR-CGK-202')
            ->assertSee('CML-CGK-303')
            ->assertSee('Replace 6 seat cushions LGT CGK')
            ->assertSee('Nose radome repaint CGK')
            ->assertSee('FUM-CGK-404')
            ->assertSee('CLN-CGK-505')
            ->assertSee('ID-707')
            ->assertSee('ICT-CGK-606')
            ->assertSee('ACSC-CGK-707')
            ->assertDontSee('WO-SUB-909')
            ->assertDontSee('NSR-SUB-808');

        $summary = $page->viewData('summary');
        $this->assertSame(12, $summary['total']);
        $this->assertSame(3, $summary['planned']);
        $this->assertSame(9, $summary['non_dja']);

        // Switch to "Dari DJA" tab: only DJA-origin items stay
        $page->call('setTab', 'planned')
            ->assertSee('WO-CGK-101')
            ->assertSee('DJA-PLAN-CGK')
            ->assertSee('R00-CGK-77')
            ->assertDontSee('FUM-CGK-404')
            ->assertDontSee('CLN-CGK-505');

        // Switch to "Non-DJA / Sumber Lain" tab
        $page->call('setTab', 'other')
            ->assertSee('NSR-CGK-202')
            ->assertSee('FUM-CGK-404')
            ->assertDontSee('WO-CGK-101');

        // Filter by specific source + search
        $page->call('setTab', 'active')
            ->set('sourceFilter', 'lgt')
            ->assertSee('Replace 6 seat cushions LGT CGK')
            ->assertDontSee('WO-CGK-101');

        $page->call('resetFilters')
            ->set('stationFilter', 'CGK')
            ->set('search', 'Overhead bin hinge')
            ->assertSee('NSR-CGK-202')
            ->assertDontSee('WO-CGK-101');
    }

    public function test_station_scoped_user_only_sees_their_own_station_jobdesk(): void
    {
        $prodPerm = Permission::findOrCreate('menu.production', 'web');
        $leaderRole = Role::findOrCreate(RoleHelper::LEADER_CBM, 'web');
        $leaderRole->givePermissionTo($prodPerm);

        $subLeader = User::factory()->create([
            'is_default_password' => false,
            'status' => 'active',
            'station' => 'SUB',
        ]);
        $subLeader->assignRole($leaderRole);

        $today = now()->toDateString();

        $djaCgk = DailyJobAssignment::create([
            'date' => $today,
            'aircraft_registration' => 'PK-CGK1',
            'task_id' => 'NSR-SECRET-CGK',
            'job_type' => 'AOC/NSRDI',
            'station' => 'CGK',
        ]);
        NsrdiLog::create([
            'dja_id' => $djaCgk->id,
            'plan_date' => $today,
            'report_date' => $today,
            'aircraft_registration' => 'PK-CGK1',
            'nsrdi_number' => 'NSR-SECRET-CGK',
            'description' => 'CGK Only Defect',
            'category' => 'CBM',
            'plan_station' => 'CGK',
            'act_station' => 'CGK',
            'status' => 'Open',
        ]);

        $djaSub = DailyJobAssignment::create([
            'date' => $today,
            'aircraft_registration' => 'PK-SUB1',
            'task_id' => 'NSR-VISIBLE-SUB',
            'job_type' => 'AOC/NSRDI',
            'station' => 'SUB',
        ]);
        NsrdiLog::create([
            'dja_id' => $djaSub->id,
            'plan_date' => $today,
            'report_date' => $today,
            'aircraft_registration' => 'PK-SUB1',
            'nsrdi_number' => 'NSR-VISIBLE-SUB',
            'description' => 'SUB Station Defect',
            'category' => 'CBM',
            'plan_station' => 'SUB',
            'act_station' => 'SUB',
            'status' => 'Open',
        ]);

        Livewire::actingAs($subLeader)
            ->test(Index::class, ['stationFilter' => 'CGK'])
            ->assertSet('stationFilter', 'SUB')
            ->assertSee('NSR-VISIBLE-SUB')
            ->assertDontSee('NSR-SECRET-CGK');
    }

    public function test_evidence_upload_closes_wo_and_dmi_locally_without_affecting_dja(): void
    {
        Storage::fake('public');
        $admin = $this->admin();
        $today = now()->toDateString();

        $djaWo = DailyJobAssignment::create([
            'source_spreadsheet_id' => 'sheet-wo-r01',
            'date' => $today,
            'aircraft_registration' => 'PK-WO1',
            'task_id' => 'WO-EV-1',
            'job_type' => 'R01/WO',
            'description' => 'Armrest repair',
            'station' => 'CGK',
        ]);
        $wo = WoLog::create([
            'dja_id' => $djaWo->id,
            'date' => $today,
            'plan_date' => $today,
            'aircraft_registration' => 'PK-WO1',
            'wo_number' => 'WO-EV-1',
            'plan_station' => 'CGK',
            'status' => 'Open',
            'is_submitted' => false,
        ]);

        $djaDmi = DailyJobAssignment::create([
            'source_spreadsheet_id' => 'sheet-dmi-r01',
            'date' => $today,
            'aircraft_registration' => 'PK-DMI1',
            'task_id' => 'DMI-EV-1',
            'job_type' => 'DMI',
            'description' => 'Window shade fix',
            'station' => 'CGK',
        ]);
        $dmi = DmiLog::create([
            'dja_id' => $djaDmi->id,
            'date' => $today,
            'plan_date' => $today,
            'aircraft_registration' => 'PK-DMI1',
            'dmi_number' => 'DMI-EV-1',
            'plan_station' => 'CGK',
            'status' => 'Open',
            'is_submitted' => false,
        ]);

        $mockGss = Mockery::mock(GoogleSheetsSyncService::class);
        $mockGss->shouldNotReceive('pushSync');
        $this->app->instance(GoogleSheetsSyncService::class, $mockGss);

        $mockUnplanned = Mockery::mock(UnplannedSheetPusher::class);
        $mockUnplanned->shouldNotReceive('push');
        $this->app->instance(UnplannedSheetPusher::class, $mockUnplanned);

        Livewire::actingAs($admin)
            ->test(Index::class, ['stationFilter' => 'CGK'])
            ->call('openEvidenceModal', 'wo', $wo->id)
            ->assertSet('evidenceSyncTarget', 'local_only')
            ->set('evidencePhoto', UploadedFile::fake()->image('wo-proof.jpg'))
            ->set('evidenceRemarks', 'Done armrest replacement')
            ->call('submitEvidenceClose')
            ->assertHasNoErrors();

        Livewire::actingAs($admin)
            ->test(Index::class, ['stationFilter' => 'CGK'])
            ->call('openEvidenceModal', 'dmi', $dmi->id)
            ->assertSet('evidenceSyncTarget', 'local_only')
            ->set('evidencePhoto', UploadedFile::fake()->image('dmi-proof.png'))
            ->call('submitEvidenceClose')
            ->assertHasNoErrors();

        $wo->refresh();
        $this->assertSame('Closed', $wo->status);
        $this->assertNotNull($wo->evidence_path);
        $this->assertSame($wo->evidence_path, $wo->photo_evidence_path);
        Storage::disk('public')->assertExists($wo->evidence_path);

        $dmi->refresh();
        $this->assertSame('Closed', $dmi->status);
        $this->assertNotNull($dmi->evidence_path);
        Storage::disk('public')->assertExists($dmi->evidence_path);
    }

    public function test_evidence_upload_closes_dja_nsrdi_and_syncs_back_to_dja_sheet_and_r00(): void
    {
        Storage::fake('public');
        $admin = $this->admin();
        $today = now()->toDateString();

        $dja = DailyJobAssignment::create([
            'source_spreadsheet_id' => 'sheet-nsrdi-r01',
            'date' => $today,
            'aircraft_registration' => 'PK-NSR1',
            'task_id' => 'NSR-DJA-1',
            'job_type' => 'AOC/NSRDI',
            'description' => 'Seat belt buckle worn',
            'station' => 'CGK',
        ]);
        $nsrdi = NsrdiLog::create([
            'dja_id' => $dja->id,
            'plan_date' => $today,
            'report_date' => $today,
            'aircraft_registration' => 'PK-NSR1',
            'nsrdi_number' => 'NSR-DJA-1',
            'plan_station' => 'CGK',
            'status' => 'Open',
            'is_submitted' => false,
        ]);
        $r00 = DjaNsrdiR00::create([
            'plan_date' => $today,
            'nsrdi_number' => 'NSR-DJA-1',
            'aircraft_registration' => 'PK-NSR1',
            'plan_station' => 'CGK',
            'readiness_status' => DjaNsrdiR00::STATUS_OK,
            'is_matched_daily_report' => false,
        ]);
        $overdue = NsrdiOverdue::create([
            'operator' => 'ID',
            'aircraft_registration' => 'PK-NSR1',
            'nsrdi_number' => 'NSR-DJA-1',
            'status' => 'Open',
            'due_date' => now()->subDay()->toDateString(),
        ]);

        $mockGss = Mockery::mock(GoogleSheetsSyncService::class);
        $mockGss->shouldReceive('pushSync')
            ->once()
            ->with('sheet-nsrdi-r01', 'DJA NSRD', 'NSR-DJA-1', 'Closed', 'Replaced seat belt buckle', null)
            ->andReturn(true);
        $this->app->instance(GoogleSheetsSyncService::class, $mockGss);

        $mockUnplanned = Mockery::mock(UnplannedSheetPusher::class);
        $mockUnplanned->shouldNotReceive('push');
        $this->app->instance(UnplannedSheetPusher::class, $mockUnplanned);

        Livewire::actingAs($admin)
            ->test(Index::class, ['stationFilter' => 'CGK'])
            ->call('openEvidenceModal', 'nsrdi', $nsrdi->id)
            ->assertSet('evidenceSyncTarget', 'dja_nsrdi')
            ->set('evidencePhoto', UploadedFile::fake()->image('nsrdi-dja.jpg'))
            ->set('evidenceRemarks', 'Replaced seat belt buckle')
            ->call('submitEvidenceClose')
            ->assertHasNoErrors();

        $nsrdi->refresh();
        $this->assertSame('Closed', $nsrdi->status);
        $this->assertNotNull($nsrdi->close_date);
        $this->assertNotNull($nsrdi->evidence_path);
        Storage::disk('public')->assertExists($nsrdi->evidence_path);

        $r00->refresh();
        $this->assertTrue((bool) $r00->is_matched_daily_report);
        $this->assertSame('Closed', $overdue->fresh()->status);
    }

    public function test_unplanned_nsrdi_supports_evidence_upload_auto_close_and_unplanned_push_without_affecting_dja(): void
    {
        Storage::fake('public');
        $admin = $this->admin();
        $today = now()->toDateString();

        $openUnplanned = NsrdiLog::create([
            'dja_id' => null,
            'plan_date' => $today,
            'report_date' => $today,
            'aircraft_registration' => 'PK-PNT1',
            'nsrdi_number' => 'NSR-UNP-OPEN',
            'description' => 'Touch up cabin placard',
            'category' => 'PAINTING',
            'import_source' => 'painting_report',
            'act_station' => 'CGK',
            'status' => 'Open',
        ]);

        $ov1 = NsrdiOverdue::create([
            'operator' => 'ID',
            'aircraft_registration' => 'PK-PNT1',
            'nsrdi_number' => 'NSR-UNP-OPEN',
            'status' => 'Open',
        ]);
        $ov2 = NsrdiOverdue::create([
            'operator' => 'JT',
            'aircraft_registration' => 'PK-NEW1',
            'nsrdi_number' => 'NSR-UNP-NEW',
            'status' => 'Open',
        ]);

        $mockGss = Mockery::mock(GoogleSheetsSyncService::class);
        $mockGss->shouldNotReceive('pushSync');
        $this->app->instance(GoogleSheetsSyncService::class, $mockGss);

        $mockUnplanned = Mockery::mock(UnplannedSheetPusher::class);
        $mockUnplanned->shouldReceive('push')->twice()->andReturn(true);
        $this->app->instance(UnplannedSheetPusher::class, $mockUnplanned);

        // 1. Existing Open unplanned NSRDI -> upload evidence -> Closed & push to Unplanned NSRDI
        Livewire::actingAs($admin)
            ->test(Index::class, ['stationFilter' => 'CGK'])
            ->call('openEvidenceModal', 'nsrdi', $openUnplanned->id)
            ->assertSet('evidenceSyncTarget', 'unplanned_nsrdi')
            ->set('evidencePhoto', UploadedFile::fake()->image('unp-existing.jpg'))
            ->set('evidenceRemarks', 'Placard repainted')
            ->call('submitEvidenceClose')
            ->assertHasNoErrors();

        $openUnplanned->refresh();
        $this->assertNull($openUnplanned->dja_id);
        $this->assertSame('Closed', $openUnplanned->status);
        Storage::disk('public')->assertExists($openUnplanned->evidence_path);
        $this->assertSame('Closed', $ov1->fresh()->status);

        // 2. Create brand-new Unplanned NSRDI directly from Modul Job -> Closed & push to Unplanned NSRDI
        Livewire::actingAs($admin)
            ->test(Index::class, ['stationFilter' => 'CGK'])
            ->call('openUnplannedNsrdiModal')
            ->assertSet('unplannedStation', 'CGK')
            ->set('unplannedAcReg', 'PK-NEW1')
            ->set('unplannedDocNo', 'NSR-UNP-NEW')
            ->set('unplannedCategory', 'CBM')
            ->set('unplannedDescription', 'Galley latch broken')
            ->set('unplannedActionTaken', 'Replaced galley latch')
            ->set('unplannedPhoto', UploadedFile::fake()->image('unp-new.png'))
            ->call('saveUnplannedNsrdi')
            ->assertHasNoErrors();

        $created = NsrdiLog::where('nsrdi_number', 'NSR-UNP-NEW')->firstOrFail();
        $this->assertNull($created->dja_id);
        $this->assertSame('Closed', $created->status);
        $this->assertSame('CGK', $created->act_station);
        $this->assertSame('job_desk', $created->import_source);
        Storage::disk('public')->assertExists($created->evidence_path);
        $this->assertSame('Closed', $ov2->fresh()->status);
        $this->assertSame(0, DailyJobAssignment::count());
    }

    public function test_evidence_upload_validates_image_file_and_blocks_cross_station_mutation(): void
    {
        Storage::fake('public');
        $admin = $this->admin();
        $prodPerm = Permission::findOrCreate('menu.production', 'web');
        $leaderRole = Role::findOrCreate(RoleHelper::LEADER_CBM, 'web');
        $leaderRole->givePermissionTo($prodPerm);

        $subLeader = User::factory()->create([
            'is_default_password' => false,
            'status' => 'active',
            'station' => 'SUB',
        ]);
        $subLeader->assignRole($leaderRole);

        $cgkWo = WoLog::create([
            'dja_id' => DailyJobAssignment::create([
                'date' => now()->toDateString(),
                'aircraft_registration' => 'PK-CGK9',
                'task_id' => 'WO-CGK-GUARD',
                'job_type' => 'R01/WO',
                'station' => 'CGK',
            ])->id,
            'date' => now()->toDateString(),
            'aircraft_registration' => 'PK-CGK9',
            'wo_number' => 'WO-CGK-GUARD',
            'plan_station' => 'CGK',
            'status' => 'Open',
        ]);

        // Non-image upload rejected
        Livewire::actingAs($admin)
            ->test(Index::class, ['stationFilter' => 'CGK'])
            ->call('openEvidenceModal', 'wo', $cgkWo->id)
            ->set('evidencePhoto', UploadedFile::fake()->create('bad.pdf', 100, 'application/pdf'))
            ->call('submitEvidenceClose')
            ->assertHasErrors(['evidencePhoto']);

        $this->assertSame('Open', $cgkWo->fresh()->status);

        // SUB leader cannot mutate CGK job
        Livewire::actingAs($subLeader)
            ->test(Index::class)
            ->call('openEvidenceModal', 'wo', $cgkWo->id)
            ->assertForbidden();
    }

    public function test_jobdesk_separates_cbm_aiec_and_painting_divisions_directs_by_plan_station_and_renders_mobile_cards(): void
    {
        Storage::fake('public');
        $admin = $this->admin();
        $today = now()->toDateString();

        $prodPerm = Permission::findOrCreate('menu.production', 'web');
        $leaderRole = Role::findOrCreate(RoleHelper::LEADER_CBM, 'web');
        $leaderRole->givePermissionTo($prodPerm);

        $subLeader = User::factory()->create([
            'is_default_password' => false,
            'status' => 'active',
            'station' => 'SUB',
        ]);
        $subLeader->assignRole($leaderRole);

        $cgkLeader = User::factory()->create([
            'is_default_password' => false,
            'status' => 'active',
            'station' => 'CGK',
        ]);
        $cgkLeader->assignRole($leaderRole);

        // Unplanned-style / planned WO with plan_station = SUB and act_station = CGK must route to Plan STA SUB
        $djaSub = DailyJobAssignment::create([
            'date' => $today,
            'aircraft_registration' => 'PK-PLAN1',
            'task_id' => 'WO-PLAN-SUB',
            'job_type' => 'R01/WO',
            'description' => 'Routed by plan_station SUB',
            'station' => 'SUB',
        ]);
        $woPlanSub = WoLog::create([
            'dja_id' => $djaSub->id,
            'date' => $today,
            'plan_date' => $today,
            'aircraft_registration' => 'PK-PLAN1',
            'wo_number' => 'WO-PLAN-SUB',
            'plan_station' => 'SUB',
            'act_station' => 'CGK',
            'status' => 'Open',
            'is_submitted' => false,
        ]);

        // CBM: CML & LGT CBM at SUB
        CmlLog::create([
            'date' => $today,
            'station' => 'SUB',
            'aircraft_registration' => 'PK-CBM1',
            'no_doc' => 'CML-SUB-1',
            'description' => 'CBM CML Job',
            'status' => 'Open',
        ]);

        // AIEC: Cleaning + Fumigation + LGT AIEC at SUB
        AircraftCleaning::create([
            'date' => $today,
            'station' => 'SUB',
            'aircraft_registration' => 'PK-AIEC1',
            'type' => 'DCI',
            'shift' => 'Night',
            'ref_no' => 'CLN-SUB-1',
            'status' => 'Open',
        ]);
        LgtRecord::create([
            'work_date' => $today,
            'station' => 'SUB',
            'aircraft_registration' => 'PK-LGT-SUB',
            'cbm_action' => 'LGT CBM Task',
            'cbm_status' => 'OPEN',
            'aiec_action' => 'LGT AIEC Task',
            'aiec_status' => 'OPEN',
        ]);

        // Painting: PPO + NSRDI Painting at SUB
        PpoSchedule::create([
            'ac_reg' => 'PK-PNT1',
            'operator' => 'ID',
            'station' => 'SUB',
            'plan_date' => $today,
            'year' => (int) now()->year,
            'quarter' => (int) now()->quarter,
            'week_number' => (int) now()->weekOfYear,
            'status' => PpoSchedule::STATUS_PLANNED,
            'work_scope' => 'Repaint fuselage logo',
        ]);
        NsrdiLog::create([
            'plan_date' => $today,
            'report_date' => $today,
            'aircraft_registration' => 'PK-PNT2',
            'nsrdi_number' => 'NSR-PNT-SUB',
            'description' => 'Touch up livery paint',
            'category' => 'PAINTING',
            'import_source' => 'painting_report',
            'plan_station' => 'SUB',
            'act_station' => 'CGK',
            'status' => 'Open',
        ]);

        $page = Livewire::actingAs($admin)
            ->test(Index::class, ['stationFilter' => 'SUB'])
            ->assertOk()
            ->assertSee('PLAN STA')
            ->assertSee('mcard-desktop-table')
            ->assertSee('mcard-mobile-list')
            ->assertSee('WO-PLAN-SUB')
            ->assertSee('CLN-SUB-1')
            ->assertSee('NSR-PNT-SUB');

        $divisionCounts = $page->viewData('divisionCounts');
        // CBM: WO-PLAN-SUB, CML-SUB-1, LGT CBM Task = 3
        // AIEC: CLN-SUB-1, LGT AIEC Task = 2
        // Painting: PPO, NSR-PNT-SUB = 2
        $this->assertSame(['cbm' => 3, 'aiec' => 2, 'painting' => 2], $divisionCounts);

        // Division filter: AIEC only
        $page->call('setDivision', 'aiec')
            ->assertSee('CLN-SUB-1')
            ->assertSee('LGT AIEC Task')
            ->assertDontSee('WO-PLAN-SUB')
            ->assertDontSee('NSR-PNT-SUB');

        // Division filter: Painting only
        $page->call('setDivision', 'painting')
            ->assertSee('NSR-PNT-SUB')
            ->assertSee('Repaint fuselage logo')
            ->assertDontSee('CLN-SUB-1')
            ->assertDontSee('WO-PLAN-SUB');

        // Division filter: CBM only
        $page->call('setDivision', 'cbm')
            ->assertSee('WO-PLAN-SUB')
            ->assertSee('CML-SUB-1')
            ->assertDontSee('CLN-SUB-1')
            ->assertDontSee('NSR-PNT-SUB');

        // Verify Plan STA authorization: SUB leader can close WO-PLAN-SUB, CGK leader cannot
        Livewire::actingAs($cgkLeader)
            ->test(Index::class)
            ->call('openEvidenceModal', 'wo', $woPlanSub->id)
            ->assertForbidden();

        Livewire::actingAs($subLeader)
            ->test(Index::class)
            ->call('openEvidenceModal', 'wo', $woPlanSub->id)
            ->assertSet('evidenceItemStation', 'SUB')
            ->set('evidencePhoto', UploadedFile::fake()->image('sub-plan.jpg'))
            ->call('submitEvidenceClose')
            ->assertHasNoErrors();

        $this->assertSame('Closed', $woPlanSub->fresh()->status);
    }

    public function test_wo_dmi_nsrdi_show_exact_fields_default_empty_status_notif_and_require_open_reason(): void
    {
        Storage::fake('public');
        $admin = $this->admin();
        $today = now()->toDateString();

        $djaWo = DailyJobAssignment::create([
            'date' => $today,
            'aircraft_registration' => 'PK-WO9',
            'task_id' => 'WO-9001',
            'job_type' => 'R01/WO',
            'station' => 'CGK',
        ]);
        $wo = WoLog::create([
            'dja_id' => $djaWo->id,
            'date' => $today,
            'plan_date' => $today,
            'aircraft_registration' => 'PK-WO9',
            'wo_number' => 'WO-9001',
            'wo_category' => 'CABIN-MOD',
            'task_card_description' => 'Replace seat belt buckle row 7',
            'pn_picklist' => 'PN-SB-77',
            'remarks_ppc_to_lm' => 'Check harness locking pin',
            'plan_station' => 'CGK',
            'status' => 'Open',
            'is_submitted' => false,
        ]);

        $djaDmi = DailyJobAssignment::create([
            'date' => $today,
            'aircraft_registration' => 'PK-DM9',
            'task_id' => 'DMI-9002',
            'job_type' => 'DMI',
            'station' => 'CGK',
        ]);
        $dmi = DmiLog::create([
            'dja_id' => $djaDmi->id,
            'date' => $today,
            'plan_date' => $today,
            'aircraft_registration' => 'PK-DM9',
            'dmi_number' => 'DMI-9002',
            'dmi_category' => 'CABIN-DEF',
            'defer_type' => 'MEL CAT C',
            'description' => 'Overhead bin latch sticky row 11',
            'pn_required' => 'PN-BIN-11',
            'remarks' => 'Need replacement hinge',
            'plan_station' => 'CGK',
            'status' => 'Open',
            'is_submitted' => false,
        ]);

        $djaNsr = DailyJobAssignment::create([
            'source_spreadsheet_id' => 'sheet-nsr-open',
            'date' => $today,
            'aircraft_registration' => 'PK-NS9',
            'task_id' => 'NSR-9003',
            'job_type' => 'AOC/NSRDI',
            'station' => 'CGK',
        ]);
        $nsrdi = NsrdiLog::create([
            'dja_id' => $djaNsr->id,
            'plan_date' => $today,
            'report_date' => $today,
            'aircraft_registration' => 'PK-NS9',
            'nsrdi_number' => 'NSR-9003',
            'description' => 'Torn seat cushion 14A',
            'part_number' => 'PN-CUSH-14',
            'part_description' => 'Seat Bottom Cushion Economy',
            'plan_station' => 'CGK',
            'remarks' => 'Bring blue fabric cover',
            'status' => 'Open',
            'is_submitted' => false,
        ]);

        $page = Livewire::actingAs($admin)
            ->test(Index::class, ['stationFilter' => 'CGK'])
            ->assertDispatched('notify')
            ->assertSee('Perhatian Status Kosong:')
            ->assertSee('Belum Diisi');

        $summary = $page->viewData('summary');
        $this->assertSame(3, $summary['pending_status']);

        // WO table columns & fields
        $page->set('sourceFilter', 'wo')
            ->assertSee('TASK CARD DESCRIPTION')
            ->assertSee('PN PICKLIST')
            ->assertSee('REMARKS PPC WG TO LM')
            ->assertSee('PK-WO9')
            ->assertSee('WO-9001')
            ->assertSee('CABIN-MOD')
            ->assertSee('Replace seat belt buckle row 7')
            ->assertSee('PN-SB-77')
            ->assertSee('Check harness locking pin');

        // DMI table columns & fields
        $page->set('sourceFilter', 'dmi')
            ->assertSee('DMI CAT')
            ->assertSee('DEFER TYPE')
            ->assertSee('DMI DESCRIPTION')
            ->assertSee('PN REQUIRED')
            ->assertSee('PK-DM9')
            ->assertSee('DMI-9002')
            ->assertSee('CABIN-DEF')
            ->assertSee('MEL CAT C')
            ->assertSee('Overhead bin latch sticky row 11')
            ->assertSee('PN-BIN-11')
            ->assertSee('Need replacement hinge');

        // NSRDI table columns & fields
        $page->set('sourceFilter', 'nsrdi')
            ->assertSee('FINDINGS DESCRIPTION')
            ->assertSee('PART NUMBER')
            ->assertSee('PART DESCRIPTION')
            ->assertSee('PK-NS9')
            ->assertSee('NSR-9003')
            ->assertSee('Torn seat cushion 14A')
            ->assertSee('PN-CUSH-14')
            ->assertSee('Seat Bottom Cushion Economy')
            ->assertSee('Bring blue fabric cover');

        // Open option MUST require both reason code and reason remarks
        $page->set('sourceFilter', '')
            ->call('openStatusOpenModal', 'wo', $wo->id)
            ->call('submitOpenReason')
            ->assertHasErrors(['holdReasonCategory', 'holdRemarks']);

        // Mock DJA NSRDI sheet push for Open with reason
        $mockGss = Mockery::mock(GoogleSheetsSyncService::class);
        $mockGss->shouldReceive('pushSync')
            ->once()
            ->with('sheet-nsr-open', 'DJA NSRD', 'NSR-9003', 'Open', 'Waiting cushion part at CGK', 'NS')
            ->andReturn(true);
        $this->app->instance(GoogleSheetsSyncService::class, $mockGss);

        $page->call('openStatusOpenModal', 'nsrdi', $nsrdi->id)
            ->set('holdReasonCategory', 'NS')
            ->set('holdRemarks', 'Waiting cushion part at CGK')
            ->call('submitOpenReason')
            ->assertHasNoErrors();

        $nsrdi->refresh();
        $this->assertSame('Open', $nsrdi->status);
        $this->assertSame('NS', $nsrdi->hold_reason_category);
        $this->assertSame('Waiting cushion part at CGK', $nsrdi->hold_remarks);

        // Now only 2 items remain empty-status (WO & DMI)
        $this->assertSame(2, $page->viewData('summary')['pending_status']);

        // Close WO via Closed option + evidence -> remaining pending drops to 1
        $page->call('openEvidenceModal', 'wo', $wo->id)
            ->set('evidencePhoto', UploadedFile::fake()->image('wo-closed.jpg'))
            ->call('submitEvidenceClose')
            ->assertHasNoErrors();

        $this->assertSame('Closed', $wo->fresh()->status);
        $this->assertSame(1, $page->viewData('summary')['pending_status']);

        // Toggle filter to show only remaining empty-status job (DMI)
        $page->call('toggleOnlyEmptyStatus')
            ->assertSee('DMI-9002')
            ->assertDontSee('NSR-9003')
            ->assertDontSee('WO-9001');
    }

    public function test_fumigation_is_classified_as_cbm_division_not_aiec(): void
    {
        $admin = $this->admin();
        $today = now()->toDateString();

        FumigationWo::create([
            'wo_number' => 'WO-FUM-CBM1',
            'aircraft_registration' => 'PK-FUM1',
            'date' => $today,
            'station' => 'SUB',
            'description' => 'Cabin Fumigation Check',
            'status' => 'Open',
            'source' => 'Manual Record',
        ]);

        AircraftCleaning::create([
            'date' => $today,
            'station' => 'SUB',
            'aircraft_registration' => 'PK-CLN1',
            'type' => 'DCI',
            'shift' => 'Night',
            'ref_no' => 'CLN-AIEC-1',
            'status' => 'Open',
        ]);

        $page = Livewire::actingAs($admin)
            ->test(Index::class, ['stationFilter' => 'SUB'])
            ->assertOk();

        $divisionCounts = $page->viewData('divisionCounts');
        $this->assertSame(['cbm' => 1, 'aiec' => 1, 'painting' => 0], $divisionCounts);

        $page->call('setDivision', 'cbm')
            ->assertSee('WO-FUM-CBM1')
            ->assertDontSee('CLN-AIEC-1');

        $page->call('setDivision', 'aiec')
            ->assertSee('CLN-AIEC-1')
            ->assertDontSee('WO-FUM-CBM1');
    }

    public function test_top_module_tabs_separate_wo_dmi_nsrdi_findings_lgt_without_mixing(): void
    {
        $admin = $this->admin();
        $today = now()->toDateString();

        $djaTabWo = DailyJobAssignment::create([
            'date' => $today,
            'aircraft_registration' => 'PK-TAB1',
            'task_id' => 'WO-TAB-001',
            'job_type' => 'R01/WO',
            'station' => 'CGK',
        ]);
        WoLog::create([
            'dja_id' => $djaTabWo->id,
            'date' => $today,
            'plan_date' => $today,
            'aircraft_registration' => 'PK-TAB1',
            'wo_number' => 'WO-TAB-001',
            'plan_station' => 'CGK',
            'status' => 'Open',
        ]);

        $djaTabDmi = DailyJobAssignment::create([
            'date' => $today,
            'aircraft_registration' => 'PK-TAB2',
            'task_id' => 'DMI-TAB-002',
            'job_type' => 'DMI',
            'station' => 'CGK',
        ]);
        DmiLog::create([
            'dja_id' => $djaTabDmi->id,
            'date' => $today,
            'plan_date' => $today,
            'aircraft_registration' => 'PK-TAB2',
            'dmi_number' => 'DMI-TAB-002',
            'plan_station' => 'CGK',
            'status' => 'Open',
        ]);

        NsrdiLog::create([
            'plan_date' => $today,
            'report_date' => $today,
            'aircraft_registration' => 'PK-TAB3',
            'nsrdi_number' => 'NSR-TAB-003',
            'description' => 'Armrest cover tear',
            'plan_station' => 'CGK',
            'status' => 'Open',
        ]);

        IctFinding::create([
            'category' => 'PI',
            'no_finding' => 'ICT-TAB-004',
            'date' => $today,
            'perform_date' => $today,
            'operator' => 'JT',
            'aircraft_registration' => 'PK-TAB4',
            'station' => 'CGK',
            'area_dept' => 'CABIN',
            'defect_description' => 'Loose lavatory latch',
            'status' => 'Open',
            'deployed_to_job_at' => now(),
        ]);

        $inspection = AcscInspection::create([
            'ac_reg' => 'PK-TAB5',
            'operator' => 'JT',
            'aoc' => 'JT',
            'sta_sector' => 'CGK',
            'date' => $today,
            'surveyor' => 'Inspector A',
            'score_total' => 95.0,
            'grade' => 'A',
        ]);

        AcscDefect::create([
            'inspection_id' => $inspection->id,
            'area' => 'CABIN',
            'doc_type' => 'CML',
            'no_doc' => 'ACSC-TAB-005',
            'status' => 'Open',
            'description' => 'Overhead bin hinge cracked',
        ]);

        LgtRecord::create([
            'work_date' => $today,
            'station' => 'CGK',
            'aircraft_registration' => 'PK-TAB6',
            'cbm_action' => 'LGT-TAB-006 Seat Recline Fix',
            'cbm_status' => 'OPEN',
        ]);

        FumigationWo::create([
            'wo_number' => 'FUM-TAB-007',
            'aircraft_registration' => 'PK-TAB7',
            'date' => $today,
            'station' => 'CGK',
            'description' => 'Night cabin fumigation',
            'status' => 'Open',
            'source' => 'Manual Record',
        ]);

        $page = Livewire::actingAs($admin)
            ->test(Index::class, ['stationFilter' => 'CGK'])
            ->assertOk();

        // Findings tab combines ICT + ACSC and never mixes WO/DMI/LGT/Fumigation
        $page->call('setSource', 'findings')
            ->assertSee('ICT-TAB-004')
            ->assertSee('ACSC-TAB-005')
            ->assertDontSee('WO-TAB-001')
            ->assertDontSee('DMI-TAB-002')
            ->assertDontSee('LGT-TAB-006 Seat Recline Fix')
            ->assertDontSee('FUM-TAB-007');

        // LGT tab shows ONLY LGT
        $page->call('setSource', 'lgt')
            ->assertSee('LGT-TAB-006 Seat Recline Fix')
            ->assertDontSee('WO-TAB-001')
            ->assertDontSee('ICT-TAB-004');

        // WO tab shows ONLY WO
        $page->call('setSource', 'wo')
            ->assertSee('WO-TAB-001')
            ->assertDontSee('DMI-TAB-002')
            ->assertDontSee('LGT-TAB-006 Seat Recline Fix');

        // DMI tab shows ONLY DMI
        $page->call('setSource', 'dmi')
            ->assertSee('DMI-TAB-002')
            ->assertDontSee('WO-TAB-001')
            ->assertDontSee('NSR-TAB-003');
    }

    public function test_lgt_created_and_updated_in_job_desk_syncs_directly_to_lgt_module(): void
    {
        $admin = $this->admin();
        Permission::findOrCreate('lgt.view', 'web');
        Permission::findOrCreate('lgt.manage', 'web');
        $today = now()->toDateString();

        // Create LGT directly inside JobDesk
        Livewire::actingAs($admin)
            ->test(Index::class, ['stationFilter' => 'CGK'])
            ->call('openCreateModuleModal', 'lgt')
            ->set('modDate', $today)
            ->set('modStation', 'CGK')
            ->set('modAcReg', 'PK-LGT9')
            ->set('modLgtStaTime', '22:00')
            ->set('modLgtStdTime', '05:00')
            ->set('modLgtCbmAction', 'Replace carpet aisle row 10')
            ->set('modLgtCbmMp', '2')
            ->set('modLgtCbmStatus', 'OPEN')
            ->call('saveModuleRecord')
            ->assertHasNoErrors();

        $record = LgtRecord::where('aircraft_registration', 'PK-LGT9')->firstOrFail();
        $this->assertSame('CGK', $record->station);
        $this->assertSame('Replace carpet aisle row 10', $record->cbm_action);
        $this->assertSame('OPEN', $record->cbm_status);

        // Immediately visible in real LGT module (/modules/lgt)
        Livewire::actingAs($admin)
            ->test(LgtIndex::class, ['date' => $today, 'station' => 'CGK'])
            ->assertOk()
            ->assertSee('PK-LGT9')
            ->assertSee('Replace carpet aisle row 10');

        // Update LGT from JobDesk -> reflected immediately in lgt_records and LGT module
        Livewire::actingAs($admin)
            ->test(Index::class, ['stationFilter' => 'CGK'])
            ->call('openEditModuleModal', 'lgt', $record->id, 'cbm')
            ->set('modLgtCbmAction', 'Carpet aisle row 10 replaced & verified')
            ->set('modLgtCbmStatus', 'CLOSED')
            ->call('saveModuleRecord')
            ->assertHasNoErrors();

        $record->refresh();
        $this->assertSame('CLOSED', $record->cbm_status);
        $this->assertSame('Carpet aisle row 10 replaced & verified', $record->cbm_action);

        Livewire::actingAs($admin)
            ->test(LgtIndex::class, ['date' => $today, 'station' => 'CGK'])
            ->assertOk()
            ->assertSee('Carpet aisle row 10 replaced & verified');
    }

    public function test_findings_fumigation_cleaning_ppo_created_and_updated_in_job_desk_sync_to_real_modules_and_enforce_scope(): void
    {
        $admin = $this->admin();
        $today = now()->toDateString();

        // 1. Create & close ICT Finding from JobDesk
        Livewire::actingAs($admin)
            ->test(Index::class, ['stationFilter' => 'CGK'])
            ->call('openCreateModuleModal', 'ict')
            ->set('modCategory', 'PI')
            ->set('modStation', 'CGK')
            ->set('modDate', $today)
            ->set('modAcReg', 'PK-ICT1')
            ->set('modDocNo', 'ICT-PI-JOB-001')
            ->set('modArea', 'CABIN')
            ->set('modDescription', 'Broken tray table lock 12A')
            ->set('modStatus', 'Open')
            ->call('saveModuleRecord')
            ->assertHasNoErrors();

        $finding = IctFinding::where('no_finding', 'ICT-PI-JOB-001')->firstOrFail();
        $this->assertSame('Open', $finding->status);

        Livewire::actingAs($admin)
            ->test(Index::class, ['stationFilter' => 'CGK'])
            ->call('openEditModuleModal', 'ict', $finding->id)
            ->set('modStatus', 'Closed')
            ->set('modRemarks', 'Replaced tray latch at CGK')
            ->call('saveModuleRecord')
            ->assertHasNoErrors();

        $finding->refresh();
        $this->assertSame('Closed', $finding->status);
        $this->assertNotNull($finding->closed_date);
        $this->assertSame('Replaced tray latch at CGK', $finding->remarks);

        // 2. Update ACSC Defect from JobDesk
        $inspection = AcscInspection::create([
            'ac_reg' => 'PK-ASC1',
            'operator' => 'JT',
            'aoc' => 'JT',
            'sta_sector' => 'CGK',
            'date' => $today,
            'surveyor' => 'Surveyor 1',
            'score_total' => 95.0,
            'grade' => 'A',
        ]);
        $defect = AcscDefect::create([
            'inspection_id' => $inspection->id,
            'area' => 'CABIN',
            'doc_type' => 'CML',
            'no_doc' => 'ACSC-JOB-001',
            'status' => 'Open',
            'description' => 'Sidewall panel scratch',
        ]);

        Livewire::actingAs($admin)
            ->test(Index::class, ['stationFilter' => 'CGK'])
            ->call('openEditModuleModal', 'acsc', $defect->id)
            ->set('modStatus', 'Closed')
            ->call('saveModuleRecord')
            ->assertHasNoErrors();

        $this->assertSame('Closed', $defect->fresh()->status);

        // 3. Create & update Fumigation from JobDesk
        Livewire::actingAs($admin)
            ->test(Index::class, ['stationFilter' => 'CGK'])
            ->call('openCreateModuleModal', 'fumigation')
            ->set('modDocNo', 'WO-FUM-JOB1')
            ->set('modAcReg', 'PK-FM1')
            ->set('modStation', 'CGK')
            ->set('modDate', $today)
            ->set('modChemical', 'Permethrin 10%')
            ->set('modDosage', '2 Cans')
            ->set('modPerformedBy', 'Team CBM')
            ->set('modStatus', 'Open')
            ->call('saveModuleRecord')
            ->assertHasNoErrors();

        $fumi = FumigationWo::where('wo_number', 'WO-FUM-JOB1')->firstOrFail();
        $this->assertSame('Open', $fumi->status);

        Livewire::actingAs($admin)
            ->test(Index::class, ['stationFilter' => 'CGK'])
            ->call('openEditModuleModal', 'fumigation', $fumi->id)
            ->set('modStatus', 'Closed')
            ->set('modRemarks', 'Completed night disinsection')
            ->call('saveModuleRecord')
            ->assertHasNoErrors();

        $this->assertSame('Closed', $fumi->fresh()->status);
        $this->assertSame('Completed night disinsection', $fumi->fresh()->remarks);

        // 4. Create & update AIEC Cleaning from JobDesk
        Livewire::actingAs($admin)
            ->test(Index::class, ['stationFilter' => 'CGK'])
            ->call('openCreateModuleModal', 'cleaning')
            ->set('modAcReg', 'PK-CL1')
            ->set('modStation', 'CGK')
            ->set('modDate', $today)
            ->set('modCleaningType', 'DCI')
            ->set('modShift', 'Night')
            ->set('modDocNo', 'CLN-JOB-001')
            ->set('modStatus', 'Open')
            ->call('saveModuleRecord')
            ->assertHasNoErrors();

        $clean = AircraftCleaning::where('ref_no', 'CLN-JOB-001')->firstOrFail();
        $this->assertSame('Open', $clean->status);

        Livewire::actingAs($admin)
            ->test(Index::class, ['stationFilter' => 'CGK'])
            ->call('openEditModuleModal', 'cleaning', $clean->id)
            ->set('modStatus', 'Closed')
            ->set('modRemarks', 'Deep interior cleaning done')
            ->call('saveModuleRecord')
            ->assertHasNoErrors();

        $this->assertSame('Closed', $clean->fresh()->status);

        // 5. Create & update PPO Painting from JobDesk
        Livewire::actingAs($admin)
            ->test(Index::class, ['stationFilter' => 'CGK'])
            ->call('openCreateModuleModal', 'ppo')
            ->set('modAcReg', 'PK-PP1')
            ->set('modStation', 'CGK')
            ->set('modDate', $today)
            ->set('modArea', 'Radome')
            ->set('modSeverity', 'MAJOR')
            ->set('modDescription', 'Touch up radome paint peel')
            ->set('modStatus', 'PLANNED')
            ->call('saveModuleRecord')
            ->assertHasNoErrors();

        $ppo = PpoSchedule::where('ac_reg', 'PK-PP1')->firstOrFail();
        $this->assertSame(PpoSchedule::STATUS_PLANNED, $ppo->status);

        Livewire::actingAs($admin)
            ->test(Index::class, ['stationFilter' => 'CGK'])
            ->call('openEditModuleModal', 'ppo', $ppo->id)
            ->set('modStatus', PpoSchedule::STATUS_COMPLETED)
            ->set('modRemarks', 'Curing passed')
            ->call('saveModuleRecord')
            ->assertHasNoErrors();

        $this->assertSame(PpoSchedule::STATUS_COMPLETED, $ppo->fresh()->status);
        $this->assertNotNull($ppo->fresh()->completed_at);

        // 6. Station scope & View-Only RBAC enforcement
        $prodPerm = Permission::findOrCreate('menu.production', 'web');
        $leaderRole = Role::findOrCreate(RoleHelper::LEADER_CBM, 'web');
        $leaderRole->givePermissionTo($prodPerm);

        $subLeader = User::factory()->create([
            'is_default_password' => false,
            'status' => 'active',
            'station' => 'SUB',
        ]);
        $subLeader->assignRole($leaderRole);

        Livewire::actingAs($subLeader)
            ->test(Index::class)
            ->call('openEditModuleModal', 'ict', $finding->id)
            ->assertForbidden();

        $viewerRole = Role::findOrCreate('JobDesk Observer', 'web');
        $viewerRole->givePermissionTo($prodPerm);
        RoleTier::create([
            'role_id' => $viewerRole->id,
            'tier_level' => 1,
            'tier_name' => 'Observer',
            'is_view_only' => true,
            'sta_scope_mode' => RoleTier::SCOPE_ALL,
            'is_active' => true,
        ]);
        $viewer = User::factory()->create([
            'is_default_password' => false,
            'status' => 'active',
        ]);
        $viewer->assignRole($viewerRole);

        Livewire::actingAs($viewer)
            ->test(Index::class)
            ->call('setSource', 'findings')
            ->assertOk()
            ->call('openCreateModuleModal', 'lgt')
            ->assertForbidden();
    }

    public function test_plan_sta_recap_excludes_non_station_tokens_and_renders_tidy_dates_on_wo_dmi_nsrdi(): void
    {
        $admin = $this->admin();
        $today = now()->toDateString();
        $todayDisplay = now()->format('d M Y');

        $djaWoCgk = DailyJobAssignment::create([
            'date' => $today,
            'aircraft_registration' => 'PK-RC1',
            'task_id' => 'WO-RC-1',
            'job_type' => 'R01/WO',
            'station' => 'CGK',
        ]);
        WoLog::create([
            'dja_id' => $djaWoCgk->id,
            'date' => $today,
            'plan_date' => $today,
            'aircraft_registration' => 'PK-RC1',
            'wo_number' => 'WO-RC-1',
            'plan_station' => 'CGK',
            'status' => 'Open',
        ]);

        $djaDmiCgk = DailyJobAssignment::create([
            'date' => $today,
            'aircraft_registration' => 'PK-RC2',
            'task_id' => 'DMI-RC-2',
            'job_type' => 'DMI',
            'station' => 'CGK',
        ]);
        DmiLog::create([
            'dja_id' => $djaDmiCgk->id,
            'date' => $today,
            'plan_date' => $today,
            'aircraft_registration' => 'PK-RC2',
            'dmi_number' => 'DMI-RC-2',
            'plan_station' => 'CGK',
            'status' => 'Open',
        ]);

        $djaNsrSub = DailyJobAssignment::create([
            'date' => $today,
            'aircraft_registration' => 'PK-RC3',
            'task_id' => 'NSR-RC-3',
            'job_type' => 'AOC/NSRDI',
            'station' => 'SUB',
        ]);
        NsrdiLog::create([
            'dja_id' => $djaNsrSub->id,
            'plan_date' => $today,
            'report_date' => $today,
            'aircraft_registration' => 'PK-RC3',
            'nsrdi_number' => 'NSR-RC-3',
            'description' => 'Armrest loose',
            'plan_station' => 'SUB',
            'status' => 'Open',
        ]);

        // Bogus non-station value "NOT OPERATE" must NOT become station chips "NOT" or "OPERATE"
        $djaNoOp = DailyJobAssignment::create([
            'date' => $today,
            'aircraft_registration' => 'PK-NOOP',
            'task_id' => 'DMI-NOOP',
            'job_type' => 'DMI',
            'station' => 'NOT OPERATE',
        ]);
        DmiLog::create([
            'dja_id' => $djaNoOp->id,
            'date' => $today,
            'plan_date' => $today,
            'aircraft_registration' => 'PK-NOOP',
            'dmi_number' => 'DMI-NOOP',
            'plan_station' => 'NOT OPERATE',
            'status' => 'Open',
        ]);

        // Open WO with no station at all -> must appear in unassignedPlanSta warning
        $djaEmpty = DailyJobAssignment::create([
            'date' => $today,
            'aircraft_registration' => 'PK-EMPTY',
            'task_id' => 'WO-EMPTY',
            'job_type' => 'R01/WO',
            'station' => '',
        ]);
        WoLog::create([
            'dja_id' => $djaEmpty->id,
            'date' => $today,
            'plan_date' => $today,
            'aircraft_registration' => 'PK-EMPTY',
            'wo_number' => 'WO-EMPTY',
            'plan_station' => null,
            'act_station' => null,
            'status' => 'Open',
        ]);

        $page = Livewire::actingAs($admin)
            ->test(Index::class)
            ->assertOk()
            ->assertSee('Rekap Plan STA')
            ->assertSee('Perhatian Plan STA Kosong / Tidak Valid:');

        $stationCounts = $page->viewData('stationCounts');
        $this->assertArrayNotHasKey('NOT', $stationCounts);
        $this->assertArrayNotHasKey('OPERATE', $stationCounts);
        $this->assertSame(['CGK' => 2, 'SUB' => 1], $stationCounts);

        $recap = collect($page->viewData('planStaRecap'))->keyBy('station');
        $this->assertSame(1, $recap['CGK']['wo']);
        $this->assertSame(1, $recap['CGK']['dmi']);
        $this->assertSame(0, $recap['CGK']['nsrdi']);
        $this->assertSame(2, $recap['CGK']['total']);
        $this->assertSame(2, $recap['CGK']['pending_status']);

        $this->assertSame(1, $recap['SUB']['nsrdi']);
        $this->assertSame(1, $recap['SUB']['total']);

        $unassigned = $page->viewData('unassignedPlanSta');
        $this->assertSame(['wo' => 1, 'dmi' => 1, 'nsrdi' => 0, 'total' => 2], $unassigned);

        // WO, DMI, and NSRDI tabs all render tidy d M Y date and PLAN STA column
        $page->call('setSource', 'wo')
            ->assertSee('TANGGAL')
            ->assertSee('PLAN STA')
            ->assertSee($todayDisplay)
            ->assertSee('WO-RC-1');

        $page->call('setSource', 'dmi')
            ->assertSee('TANGGAL')
            ->assertSee('PLAN STA')
            ->assertSee($todayDisplay)
            ->assertSee('DMI-RC-2');

        $page->call('setSource', 'nsrdi')
            ->assertSee('TANGGAL')
            ->assertSee('PLAN STA')
            ->assertSee($todayDisplay)
            ->assertSee('NSR-RC-3');
    }

    public function test_role_division_isolation_strictly_separates_cbm_aiec_and_painting_in_job_desk(): void
    {
        $today = now()->toDateString();

        // Permissions
        $prodPerm = Permission::findOrCreate('menu.production', 'web');
        $cleanPerm = Permission::findOrCreate('menu.cleaning', 'web');
        $paintPerm = Permission::findOrCreate('menu.painting', 'web');
        $nsrdiPerm = Permission::findOrCreate('menu.nsrdi', 'web');
        $lgtView = Permission::findOrCreate('lgt.view', 'web');
        $lgtManage = Permission::findOrCreate('lgt.manage', 'web');

        // Roles
        $cbmRole = Role::findOrCreate(RoleHelper::LEADER_CBM, 'web');
        $cbmRole->syncPermissions([$prodPerm, $nsrdiPerm, $lgtView, $lgtManage]);

        $aiecRole = Role::findOrCreate(RoleHelper::LEADER_AIEC, 'web');
        $aiecRole->syncPermissions([$cleanPerm, $lgtView, $lgtManage]);

        $paintingRole = Role::findOrCreate(RoleHelper::PIC_PAINTING, 'web');
        $paintingRole->syncPermissions([$paintPerm, $nsrdiPerm]);

        $cbmLeader = User::factory()->create(['is_default_password' => false, 'status' => 'active', 'station' => 'CGK']);
        $cbmLeader->assignRole($cbmRole);

        $aiecLeader = User::factory()->create(['is_default_password' => false, 'status' => 'active', 'station' => 'CGK']);
        $aiecLeader->assignRole($aiecRole);

        $picPainting = User::factory()->create(['is_default_password' => false, 'status' => 'active', 'station' => 'CGK']);
        $picPainting->assignRole($paintingRole);

        $admin = $this->admin();

        // Seed jobs across all 3 divisions at CGK
        $djaWo = DailyJobAssignment::create([
            'date' => $today,
            'aircraft_registration' => 'PK-ISC1',
            'task_id' => 'WO-ISO-CBM',
            'job_type' => 'R01/WO',
            'station' => 'CGK',
        ]);
        $wo = WoLog::create([
            'dja_id' => $djaWo->id,
            'date' => $today,
            'plan_date' => $today,
            'aircraft_registration' => 'PK-ISC1',
            'wo_number' => 'WO-ISO-CBM',
            'plan_station' => 'CGK',
            'status' => 'Open',
        ]);

        FumigationWo::create([
            'wo_number' => 'FUM-ISO-CBM',
            'aircraft_registration' => 'PK-ISF1',
            'date' => $today,
            'station' => 'CGK',
            'description' => 'AIRCRAFT FUMIGATION',
            'status' => 'Open',
            'source' => 'Manual Record',
        ]);

        $djaNsrCbm = DailyJobAssignment::create([
            'date' => $today,
            'aircraft_registration' => 'PK-ISN1',
            'task_id' => 'NSR-ISO-CBM',
            'job_type' => 'AOC/NSRDI',
            'station' => 'CGK',
        ]);
        NsrdiLog::create([
            'dja_id' => $djaNsrCbm->id,
            'plan_date' => $today,
            'report_date' => $today,
            'aircraft_registration' => 'PK-ISN1',
            'nsrdi_number' => 'NSR-ISO-CBM',
            'description' => 'Cabin latch repair',
            'category' => 'CBM',
            'plan_station' => 'CGK',
            'status' => 'Open',
        ]);

        LgtRecord::create([
            'work_date' => $today,
            'station' => 'CGK',
            'aircraft_registration' => 'PK-ISL1',
            'cbm_action' => 'LGT-ISO-CBM Task',
            'cbm_status' => 'OPEN',
            'aiec_action' => 'LGT-ISO-AIEC Task',
            'aiec_status' => 'OPEN',
        ]);

        AircraftCleaning::create([
            'date' => $today,
            'station' => 'CGK',
            'aircraft_registration' => 'PK-ISA1',
            'type' => 'DCI',
            'shift' => 'Night',
            'ref_no' => 'CLN-ISO-AIEC',
            'status' => 'Open',
        ]);

        PpoSchedule::create([
            'ac_reg' => 'PK-ISP1',
            'operator' => 'ID',
            'station' => 'CGK',
            'plan_date' => $today,
            'year' => (int) now()->year,
            'quarter' => (int) now()->quarter,
            'week_number' => (int) now()->weekOfYear,
            'status' => PpoSchedule::STATUS_PLANNED,
            'work_scope' => 'PPO-ISO-PNT Repaint',
        ]);

        $djaNsrPnt = DailyJobAssignment::create([
            'date' => $today,
            'aircraft_registration' => 'PK-ISP2',
            'task_id' => 'NSR-ISO-PNT',
            'job_type' => 'AOC/NSRDI',
            'station' => 'CGK',
        ]);
        $paintingNsrdi = NsrdiLog::create([
            'dja_id' => $djaNsrPnt->id,
            'plan_date' => $today,
            'report_date' => $today,
            'aircraft_registration' => 'PK-ISP2',
            'nsrdi_number' => 'NSR-ISO-PNT',
            'description' => 'Fuselage paint touchup',
            'category' => 'PAINTING',
            'plan_station' => 'CGK',
            'status' => 'Open',
        ]);

        // 1. Leader AIEC sees ONLY AIEC jobs & cannot switch or mutate CBM/Painting
        Livewire::actingAs($aiecLeader)
            ->test(Index::class)
            ->assertOk()
            ->assertSet('divisionFilter', 'aiec')
            ->assertSee('CLN-ISO-AIEC')
            ->assertSee('LGT-ISO-AIEC Task')
            ->assertSee('Terkunci ke Divisi: AIEC')
            ->assertDontSee('WO-ISO-CBM')
            ->assertDontSee('FUM-ISO-CBM')
            ->assertDontSee('NSR-ISO-CBM')
            ->assertDontSee('LGT-ISO-CBM Task')
            ->assertDontSee('PPO-ISO-PNT')
            ->assertDontSee('NSR-ISO-PNT')
            ->call('setDivision', 'cbm')
            ->assertSet('divisionFilter', 'aiec')
            ->call('setDivision', '')
            ->assertSet('divisionFilter', 'aiec')
            ->call('openEvidenceModal', 'wo', $wo->id)
            ->assertForbidden();

        Livewire::actingAs($aiecLeader)
            ->test(Index::class)
            ->call('openCreateModuleModal', 'ppo')
            ->assertForbidden();

        Livewire::actingAs($aiecLeader)
            ->test(Index::class)
            ->call('openCreateModuleModal', 'fumigation')
            ->assertForbidden();

        Livewire::actingAs($aiecLeader)
            ->test(Index::class)
            ->call('openUnplannedNsrdiModal')
            ->assertForbidden();

        // 2. Leader CBM sees ONLY CBM jobs & cannot switch or mutate AIEC/Painting
        Livewire::actingAs($cbmLeader)
            ->test(Index::class)
            ->assertOk()
            ->assertSet('divisionFilter', 'cbm')
            ->assertSee('WO-ISO-CBM')
            ->assertSee('FUM-ISO-CBM')
            ->assertSee('NSR-ISO-CBM')
            ->assertSee('LGT-ISO-CBM Task')
            ->assertSee('Terkunci ke Divisi: CBM')
            ->assertDontSee('CLN-ISO-AIEC')
            ->assertDontSee('LGT-ISO-AIEC Task')
            ->assertDontSee('PPO-ISO-PNT')
            ->assertDontSee('NSR-ISO-PNT')
            ->call('setDivision', 'aiec')
            ->assertSet('divisionFilter', 'cbm')
            ->call('setDivision', 'painting')
            ->assertSet('divisionFilter', 'cbm')
            ->call('openCreateModuleModal', 'cleaning')
            ->assertForbidden();

        Livewire::actingAs($cbmLeader)
            ->test(Index::class)
            ->call('openCreateModuleModal', 'ppo')
            ->assertForbidden();

        Livewire::actingAs($cbmLeader)
            ->test(Index::class)
            ->call('openEvidenceModal', 'nsrdi', $paintingNsrdi->id)
            ->assertForbidden();

        // 3. PIC Painting sees ONLY Painting jobs & cannot switch or mutate CBM/AIEC
        Livewire::actingAs($picPainting)
            ->test(Index::class)
            ->assertOk()
            ->assertSet('divisionFilter', 'painting')
            ->assertSee('PPO-ISO-PNT')
            ->assertSee('NSR-ISO-PNT')
            ->assertSee('Terkunci ke Divisi: Painting')
            ->assertDontSee('WO-ISO-CBM')
            ->assertDontSee('FUM-ISO-CBM')
            ->assertDontSee('NSR-ISO-CBM')
            ->assertDontSee('LGT-ISO-CBM Task')
            ->assertDontSee('CLN-ISO-AIEC')
            ->assertDontSee('LGT-ISO-AIEC Task')
            ->call('setDivision', 'cbm')
            ->assertSet('divisionFilter', 'painting')
            ->call('setDivision', 'aiec')
            ->assertSet('divisionFilter', 'painting')
            ->call('openEvidenceModal', 'wo', $wo->id)
            ->assertForbidden();

        Livewire::actingAs($picPainting)
            ->test(Index::class)
            ->call('openCreateModuleModal', 'cleaning')
            ->assertForbidden();

        Livewire::actingAs($picPainting)
            ->test(Index::class)
            ->call('openCreateModuleModal', 'lgt')
            ->assertForbidden();

        // 4. Super Admin sees ALL 3 divisions and can freely switch
        Livewire::actingAs($admin)
            ->test(Index::class, ['stationFilter' => 'CGK'])
            ->assertOk()
            ->assertSee('WO-ISO-CBM')
            ->assertSee('CLN-ISO-AIEC')
            ->assertSee('PPO-ISO-PNT')
            ->call('setDivision', 'aiec')
            ->assertSet('divisionFilter', 'aiec')
            ->assertSee('CLN-ISO-AIEC')
            ->assertDontSee('WO-ISO-CBM')
            ->call('setDivision', 'painting')
            ->assertSet('divisionFilter', 'painting')
            ->assertSee('PPO-ISO-PNT')
            ->assertDontSee('CLN-ISO-AIEC')
            ->call('setDivision', 'cbm')
            ->assertSet('divisionFilter', 'cbm')
            ->assertSee('WO-ISO-CBM')
            ->assertDontSee('PPO-ISO-PNT');
    }

    public function test_wo_category_cbmic_and_cbmec_are_routed_to_aiec_division_and_isolated_from_cbm(): void
    {
        $admin = $this->admin();

        $prodPerm = Permission::findOrCreate('menu.production', 'web');
        $cleanPerm = Permission::findOrCreate('menu.cleaning', 'web');
        $nsrdiPerm = Permission::findOrCreate('menu.nsrdi', 'web');
        $lgtView = Permission::findOrCreate('lgt.view', 'web');

        $aiecRole = Role::findOrCreate(RoleHelper::LEADER_AIEC, 'web');
        $aiecRole->syncPermissions([$cleanPerm, $lgtView]);

        $cbmRole = Role::findOrCreate(RoleHelper::LEADER_CBM, 'web');
        $cbmRole->syncPermissions([$prodPerm, $nsrdiPerm]);

        $leaderAiec = User::factory()->create([
            'is_default_password' => false,
            'status' => 'active',
            'station' => 'CGK',
        ]);
        $leaderAiec->assignRole($aiecRole);

        $leaderCbm = User::factory()->create([
            'is_default_password' => false,
            'status' => 'active',
            'station' => 'CGK',
        ]);
        $leaderCbm->assignRole($cbmRole);

        $today = now()->toDateString();

        $djaCbmic = DailyJobAssignment::create([
            'date' => $today,
            'aircraft_registration' => 'PK-IC1',
            'task_id' => 'WO-CBMIC-01',
            'job_type' => 'R01/WO',
            'station' => 'CGK',
        ]);
        $woCbmic = WoLog::create([
            'dja_id' => $djaCbmic->id,
            'wo_number' => 'WO-CBMIC-01',
            'aircraft_registration' => 'PK-IC1',
            'date' => $today,
            'plan_date' => $today,
            'plan_station' => 'CGK',
            'wo_category' => 'CBMIC',
            'task_card_description' => 'FULL DEEP CLEANING INTERIOR',
            'status' => 'Open',
            'is_submitted' => false,
        ]);

        $djaCbmec = DailyJobAssignment::create([
            'date' => $today,
            'aircraft_registration' => 'PK-EC1',
            'task_id' => 'WO-CBMEC-01',
            'job_type' => 'R01/WO',
            'station' => 'CGK',
        ]);
        $woCbmec = WoLog::create([
            'dja_id' => $djaCbmec->id,
            'wo_number' => 'WO-CBMEC-01',
            'aircraft_registration' => 'PK-EC1',
            'date' => $today,
            'plan_date' => $today,
            'plan_station' => 'CGK',
            'wo_category' => 'CBMEC',
            'task_card_description' => 'DEEP CLEANING EXTERIOR',
            'status' => 'Open',
            'is_submitted' => false,
        ]);

        $djaCbm = DailyJobAssignment::create([
            'date' => $today,
            'aircraft_registration' => 'PK-CB1',
            'task_id' => 'WO-CBMS-01',
            'job_type' => 'R01/WO',
            'station' => 'CGK',
        ]);
        $woCbm = WoLog::create([
            'dja_id' => $djaCbm->id,
            'wo_number' => 'WO-CBMS-01',
            'aircraft_registration' => 'PK-CB1',
            'date' => $today,
            'plan_date' => $today,
            'plan_station' => 'CGK',
            'wo_category' => 'CBMS',
            'task_card_description' => 'CABIN STRUCTURAL REPAIR',
            'status' => 'Open',
            'is_submitted' => false,
        ]);

        // Super Admin sees division counts: 1 CBM (CBMS), 2 AIEC (CBMIC + CBMEC)
        $adminPage = Livewire::actingAs($admin)
            ->test(Index::class, ['stationFilter' => 'CGK'])
            ->assertOk();
        $this->assertSame(['cbm' => 1, 'aiec' => 2, 'painting' => 0], $adminPage->viewData('divisionCounts'));

        // Leader AIEC sees CBMIC and CBMEC, never CBMS; cannot mutate CBMS
        Livewire::actingAs($leaderAiec)
            ->test(Index::class)
            ->assertOk()
            ->assertSee('WO-CBMIC-01')
            ->assertSee('WO-CBMEC-01')
            ->assertDontSee('WO-CBMS-01')
            ->call('openStatusOpenModal', 'wo', $woCbmic->id)
            ->assertSet('isOpenReasonModalOpen', true)
            ->call('openEvidenceModal', 'wo', $woCbm->id)
            ->assertForbidden();

        // Leader CBM sees CBMS, never CBMIC/CBMEC; cannot mutate CBMIC or CBMEC
        Livewire::actingAs($leaderCbm)
            ->test(Index::class)
            ->assertOk()
            ->assertSee('WO-CBMS-01')
            ->assertDontSee('WO-CBMIC-01')
            ->assertDontSee('WO-CBMEC-01')
            ->call('openEvidenceModal', 'wo', $woCbmic->id)
            ->assertForbidden();

        Livewire::actingAs($leaderCbm)
            ->test(Index::class)
            ->call('openEvidenceModal', 'wo', $woCbmec->id)
            ->assertForbidden();
    }

    public function test_excel_dja_import_never_enters_job_desk_while_sync_dja_and_deployed_ict_do(): void
    {
        $admin = $this->admin();
        $today = now()->toDateString();

        // Pre-register Quick Filters for Planned WO/DMI and Unplanned DMI
        DjaDescriptionFilter::register('wo', 'TC-EXCEL-PL-WO', $admin->id);
        DjaDescriptionFilter::register('dmi', 'EXCEL PLANNED DMI DESC', $admin->id);
        DjaDescriptionFilter::register('dmi', 'EXCEL UNPLANNED DMI DESC', $admin->id);

        $spreadsheet = new Spreadsheet;

        $woSheet = $spreadsheet->getActiveSheet();
        $woSheet->setTitle('DJA');
        $woSheet->fromArray([
            ['DATE', $today],
            ['NO', 'WG', 'AC REG', 'WO', 'WO CAT', 'TASK CARD', 'TASK CARD DESCRIPTION', 'WO DESCRIPTION', 'PLAN STA', 'PLAN DATE', 'STATUS'],
            ['1', 'CABIN', 'PK-EX1', 'WO-EX-PL-01', 'CBM', 'TC-EXCEL-PL-WO', 'EXCEL PLANNED WO', 'EXCEL PLANNED WO', 'CGK', $today, 'Open'],
        ]);

        $dmiSheet = $spreadsheet->createSheet();
        $dmiSheet->setTitle('DJA DMI');
        $dmiSheet->fromArray([
            ['DATE', $today],
            ['NO', 'WG', 'AC REG', 'DMI NO', 'DMI CAT', 'DMI DESCRIPTION', 'ATA', 'PLAN STA', 'PLAN DATE', 'STATUS'],
            ['1', 'CABIN', 'PK-EX2', 'DMI-EX-PL-01', 'B', 'EXCEL PLANNED DMI DESC', '25-20', 'CGK', $today, 'Open'],
        ]);

        $nsrdiSheet = $spreadsheet->createSheet();
        $nsrdiSheet->setTitle('DJA NSRD');
        $nsrdiSheet->fromArray([
            ['DATE', $today],
            ['NO', 'WG', 'AC REG', 'NSRDI', 'FINDING DESCRIPTION', 'CATEGORY', 'PLAN STA', 'PLAN DATE', 'STATUS'],
            ['1', 'CABIN', 'PK-EX3', 'NSR-EX-PL-01', 'EXCEL PLANNED NSRDI', 'CBM', 'CGK', $today, 'Open'],
        ]);

        $uWoSheet = $spreadsheet->createSheet();
        $uWoSheet->setTitle('Unplanned WO');
        $uWoSheet->fromArray([
            ['DATE', $today],
            ['NO', 'WG', 'AC REG', 'WO NO', 'WO CAT', 'TASK CARD', 'TASK CARD DESCRIPTION', 'WO DESCRIPTION', 'PLAN STA', 'ACT STA', 'PLAN DATE', 'CLOSE DATE', 'STATUS'],
            ['1', 'CABIN', 'PK-EX4', 'WO-EX-UNP-01', 'CBM', 'TC-EXCEL-UNP-WO', 'EXCEL UNPLANNED WO', 'EXCEL UNPLANNED WO', 'CGK', 'CGK', $today, $today, 'Closed'],
        ]);

        $uDmiSheet = $spreadsheet->createSheet();
        $uDmiSheet->setTitle('Unplaned DMI');
        $uDmiSheet->fromArray([
            ['DATE', $today],
            ['NO', 'WG', 'AC REG', 'DMI NO', 'DMI CAT', 'DMI DESCRIPTION', 'ATA', 'PLAN STA', 'ACT STA', 'PLAN DATE', 'CLOSE DATE', 'STATUS'],
            ['1', 'CABIN', 'PK-EX5', 'DMI-EX-UNP-01', 'B', 'EXCEL UNPLANNED DMI DESC', '25-20', 'CGK', 'CGK', $today, $today, 'Closed'],
        ]);

        $uNsrdiSheet = $spreadsheet->createSheet();
        $uNsrdiSheet->setTitle('Unplaned NSRD');
        $uNsrdiSheet->fromArray([
            ['DATE', $today],
            ['NO', 'WG', 'AC REG', 'NSRDI', 'FINDING DESCRIPTION', 'CATEGORY', 'PLAN STA', 'ACT STA', 'PLAN DATE', 'CLOSE DATE', 'STATUS'],
            ['1', 'CABIN', 'PK-EX6', 'NSR-EX-UNP-01', 'EXCEL UNPLANNED NSRDI', 'CBM', 'CGK', 'CGK', $today, $today, 'Closed'],
        ]);

        $tmpPath = tempnam(sys_get_temp_dir(), 'dja_job_clean_').'.xlsx';
        (new Xlsx($spreadsheet))->save($tmpPath);

        try {
            app(DjaWorkbookImporter::class)->import($tmpPath, 'R01 DJA TEST.xlsx');

            // Accept the Unplanned WO via Quick Filter — must still be tagged as excel_unplanned and excluded from JobDesk
            $unpWoKey = DjaDescriptionFilter::normalizeKey('TC-EXCEL-UNP-WO');
            Livewire::actingAs($admin)
                ->test(DjaIndex::class)
                ->call('openQuickFilterModal', 'wo')
                ->set('quickFilterCheckedKeys', [
                    DjaDescriptionFilter::normalizeKey('TC-EXCEL-PL-WO'),
                    $unpWoKey,
                ])
                ->call('applyQuickFilter', false);

            $this->assertTrue(WoLog::where('wo_number', 'WO-EX-PL-01')->exists());
            $this->assertTrue(WoLog::where('wo_number', 'WO-EX-UNP-01')->exists());
            $this->assertTrue(DmiLog::where('dmi_number', 'DMI-EX-PL-01')->exists());
            $this->assertTrue(DmiLog::where('dmi_number', 'DMI-EX-UNP-01')->exists());
            $this->assertTrue(NsrdiLog::where('nsrdi_number', 'NSR-EX-PL-01')->exists());
            $this->assertTrue(NsrdiLog::where('nsrdi_number', 'NSR-EX-UNP-01')->exists());

            // Live synced DJA Planned WO (from Google Sheets) — MUST appear in JobDesk and stay unsubmitted
            $liveDja = DailyJobAssignment::create([
                'task_id' => 'WO-LIVE-GSS-01',
                'job_type' => 'R01/WO',
                'aircraft_registration' => 'PK-LIVE1',
                'station' => 'CGK',
                'date' => $today,
                'last_dja_date' => $today,
                'description' => 'LIVE SYNCED DJA WORK ORDER',
                'source_spreadsheet_id' => '1LiveGssSheetId',
            ]);
            $liveWo = WoLog::create([
                'dja_id' => $liveDja->id,
                'wo_number' => 'WO-LIVE-GSS-01',
                'aircraft_registration' => 'PK-LIVE1',
                'description' => 'LIVE SYNCED DJA WORK ORDER',
                'plan_station' => 'CGK',
                'date' => $today,
                'plan_date' => $today,
                'status' => 'Open',
                'is_submitted' => false,
            ]);

            // ICT Findings: 1 undeployed (hidden from JobDesk), 1 deployed via action (visible in JobDesk)
            IctFinding::create([
                'category' => 'PI',
                'no_finding' => 'ICT-HIDDEN-01',
                'date' => $today,
                'perform_date' => $today,
                'operator' => 'JT',
                'aircraft_registration' => 'PK-ICT-H',
                'station' => 'CGK',
                'defect_description' => 'Undeployed ICT finding',
                'status' => 'Open',
            ]);

            $deployedIct = IctFinding::create([
                'category' => 'PI',
                'no_finding' => 'ICT-DEPLOYED-01',
                'date' => $today,
                'perform_date' => $today,
                'operator' => 'JT',
                'aircraft_registration' => 'PK-ICT-D',
                'station' => 'CGK',
                'defect_description' => 'Deployed ICT finding',
                'status' => 'Open',
            ]);

            Livewire::actingAs($admin)
                ->test(IctFindings::class)
                ->call('deployToJob', $deployedIct->id)
                ->assertDispatched('notify');

            $this->assertNotNull($deployedIct->fresh()->deployed_to_job_at);

            $result = app(StationJobAggregator::class)->collect($admin, ['tab' => 'all']);
            $docNos = $result['items']->pluck('doc_no')->all();

            // Excel-imported items must NEVER enter JobDesk
            foreach ([
                'WO-EX-PL-01',
                'WO-EX-UNP-01',
                'DMI-EX-PL-01',
                'DMI-EX-UNP-01',
                'NSR-EX-PL-01',
                'NSR-EX-UNP-01',
            ] as $excelDoc) {
                $this->assertNotContains($excelDoc, $docNos, "{$excelDoc} from Excel import must not enter Modul Job");
            }

            // Live Sync DJA WO enters JobDesk and stays held (is_submitted = false)
            $this->assertContains('WO-LIVE-GSS-01', $docNos);
            $this->assertFalse((bool) $liveWo->fresh()->is_submitted);

            // Only deployed ICT finding enters JobDesk
            $this->assertNotContains('ICT-HIDDEN-01', $docNos);
            $this->assertContains('ICT-DEPLOYED-01', $docNos);

            // Undeploying ICT finding removes it from JobDesk
            Livewire::actingAs($admin)
                ->test(IctFindings::class)
                ->call('undeployFromJob', $deployedIct->id)
                ->assertDispatched('notify');

            $this->assertNull($deployedIct->fresh()->deployed_to_job_at);
            $afterUndeploy = app(StationJobAggregator::class)->collect($admin, ['tab' => 'all']);
            $this->assertNotContains('ICT-DEPLOYED-01', $afterUndeploy['items']->pluck('doc_no')->all());
        } finally {
            @unlink($tmpPath);
        }
    }

    public function test_lgt_from_rotation_sync_enters_job_desk_while_excel_imported_lgt_is_excluded(): void
    {
        $admin = $this->admin();
        $today = now()->toDateString();

        $rotation = Rotation::create([
            'title' => 'ROTASI BATIK AIR LGT TEST',
            'file_path' => 'rotations/test.xlsx',
            'html_path' => '',
        ]);

        LgtRecord::create([
            'work_date' => $today,
            'station' => 'CGK',
            'aircraft_registration' => 'PK-ROT1',
            'sta_time' => '09:00',
            'std_time' => '11:30',
            'source_rotation_id' => $rotation->id,
            'import_source' => 'rotation_sync',
        ]);

        LgtRecord::create([
            'work_date' => $today,
            'station' => 'CGK',
            'aircraft_registration' => 'PK-MAN1',
            'cbm_action' => 'Manual LGT task',
            'cbm_status' => 'OPEN',
        ]);

        LgtRecord::create([
            'work_date' => $today,
            'station' => 'CGK',
            'aircraft_registration' => 'PK-EXL1',
            'cbm_action' => 'Excel historical LGT',
            'cbm_status' => 'OPEN',
            'import_source' => 'excel_import',
        ]);

        $result = app(StationJobAggregator::class)->collect($admin, ['tab' => 'all', 'source' => 'lgt']);
        $regs = $result['items']->pluck('aircraft_registration')->all();

        $this->assertContains('PK-ROT1', $regs);
        $this->assertContains('PK-MAN1', $regs);
        $this->assertNotContains('PK-EXL1', $regs);
    }
}

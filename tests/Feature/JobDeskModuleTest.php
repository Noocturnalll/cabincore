<?php

namespace Tests\Feature;

use App\Helpers\RoleHelper;
use App\Livewire\Modules\JobDesk\Index;
use App\Models\AcscDefect;
use App\Models\AcscInspection;
use App\Models\AircraftCleaning;
use App\Models\CmlLog;
use App\Models\DailyJobAssignment;
use App\Models\DjaNsrdiR00;
use App\Models\DmiLog;
use App\Models\FumigationWo;
use App\Models\IctFinding;
use App\Models\LgtRecord;
use App\Models\NsrdiLog;
use App\Models\NsrdiOverdue;
use App\Models\PpoSchedule;
use App\Models\Stretcher;
use App\Models\StretcherTransaction;
use App\Models\User;
use App\Models\WoLog;
use App\Services\Dja\UnplannedSheetPusher;
use App\Services\GoogleSheetsSyncService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Mockery;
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
            ->assertSee('Modul Job')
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

        NsrdiLog::create([
            'plan_date' => $today,
            'report_date' => $today,
            'aircraft_registration' => 'PK-CGK1',
            'nsrdi_number' => 'NSR-SECRET-CGK',
            'description' => 'CGK Only Defect',
            'category' => 'PAINTING',
            'import_source' => 'painting_report',
            'act_station' => 'CGK',
            'status' => 'Open',
        ]);

        NsrdiLog::create([
            'plan_date' => $today,
            'report_date' => $today,
            'aircraft_registration' => 'PK-SUB1',
            'nsrdi_number' => 'NSR-VISIBLE-SUB',
            'description' => 'SUB Station Defect',
            'category' => 'PAINTING',
            'import_source' => 'painting_report',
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
}

<?php

namespace Tests\Feature;

use App\Helpers\RoleHelper;
use App\Livewire\Modules\Compliance\Index;
use App\Models\ComplianceEntry;
use App\Models\ComplianceShiftOff;
use App\Models\RosterEntry;
use App\Models\User;
use App\Services\Compliance\ComplianceReport;
use App\Services\Compliance\ComplianceSyncService;
use Carbon\Carbon;
use Database\Seeders\RegistryPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/** Briefing / Att List / 5R compliance migrated from Google Apps Script (AIEC + CBM + Painting + Tambahan). */
class ComplianceUnitsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-10-14 10:00:00');
        Storage::fake('public');
        $this->seed(RegistryPermissionSeeder::class);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function user(string $role, string $station = 'CGK'): User
    {
        $u = User::factory()->create(['is_default_password' => false, 'status' => 'active', 'station' => $station]);
        $u->assignRole($role);

        return $u;
    }

    private function roster(string $team, string $station, string $date, string $shift, int $people = 2): void
    {
        for ($i = 0; $i < $people; $i++) {
            RosterEntry::insert(['work_date' => $date, 'station' => $station, 'employee_id' => "$team$station$date$shift$i", 'team' => $team, 'shift' => $shift, 'shift_code' => 'X', 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    private function entry(array $attrs): ComplianceEntry
    {
        return ComplianceEntry::create($attrs + ['entry_id' => 'T'.uniqid(), 'unit' => 'AIEC', 'station' => 'CGK', 'work_date' => '2026-10-13', 'shift' => 'Pagi']);
    }

    // ── schedules & expectations

    public function test_cbm_uses_19_fixed_stations_and_painting_uses_roster(): void
    {
        $this->roster('PAINTING', 'CGK', '2026-10-13', 'PAGI');
        $this->roster('AIEC', 'CGK', '2026-10-13', 'PAGI');

        $report = new ComplianceReport;
        $cbm = $report->build(Carbon::parse('2026-10-13'), Carbon::parse('2026-10-14'), null, 'CBM');
        $painting = $report->build(Carbon::parse('2026-10-13'), Carbon::parse('2026-10-14'), null, 'PAINTING');

        $this->assertCount(19, $cbm['stations']);
        $this->assertSame(['Pagi', 'Malam'], config('compliance.cbm_stations.CGK.shifts'));
        $this->assertSame(['Malam'], config('compliance.cbm_stations.BTH.shifts'));
        $this->assertSame(['Pagi'], config('compliance.cbm_stations.SOC.shifts'));
        $this->assertSame(['Malam'], config('compliance.cbm_stations.PAI.shifts'));
        // 9 stations x 2 shifts + 10 stations x 1 shift = 28 shifts per day
        $this->assertSame(28, $cbm['total']['expected']);
        $this->assertSame(1, $painting['total']['expected']);
        $this->assertSame(['CGK'], array_keys($painting['stations']));
    }

    public function test_aiec_amq_and_cbn_are_auto_off_on_weekends(): void
    {
        // 2026-10-10 is Saturday, 2026-10-11 is Sunday, 2026-10-12 is Monday
        Carbon::setTestNow('2026-10-13 10:00:00');
        $report = new ComplianceReport;
        $res = $report->build(Carbon::parse('2026-10-10'), Carbon::parse('2026-10-12'), ['AMQ', 'CBN', 'CGK'], 'AIEC');

        $this->assertSame(1, $res['stations']['AMQ']['expected']);
        $this->assertSame(1, $res['stations']['CBN']['expected']);
        $this->assertSame(6, $res['stations']['CGK']['expected']);

        $matrix = $report->buildMonthlyMatrix(2026, 10, ['AMQ'], 'AIEC');
        $this->assertSame('auto_off', $matrix['days'][9]['cells']['AMQ|Pagi']['status']);  // Oct 10 (Sat)
        $this->assertSame('auto_off', $matrix['days'][10]['cells']['AMQ|Pagi']['status']); // Oct 11 (Sun)
        $this->assertSame('empty', $matrix['days'][11]['cells']['AMQ|Pagi']['status']);    // Oct 12 (Mon)
    }

    public function test_extra_has_no_target_and_only_lists_what_was_uploaded(): void
    {
        $this->entry(['unit' => 'EXTRA', 'station' => 'DPS', 'url_brf' => 'u', 'url_att' => 'u', 'url_5r' => 'u']);
        $this->entry(['unit' => 'EXTRA', 'station' => 'DPS', 'shift' => 'Malam', 'url_brf' => 'u']);

        $report = (new ComplianceReport)->build(Carbon::parse('2026-10-01'), Carbon::parse('2026-10-14'), null, 'EXTRA');

        $this->assertSame(0, $report['total']['expected']);
        $this->assertSame(2, $report['stations']['DPS']['submitted']);
        $this->assertSame(1, $report['stations']['DPS']['complete']);
        $this->assertNull($report['stations']['DPS']['percent']);
    }

    public function test_the_sheet_and_an_upload_for_the_same_shift_combine_their_documents(): void
    {
        $this->entry(['entry_id' => 'CGK_2026-10-13_Pagi', 'url_brf' => 'sheet-brf', 'url_att' => 'sheet-att']);
        $this->entry(['entry_id' => 'WEB|AIEC|CGK|2026-10-13|Pagi', 'url_5r' => 'web-5r']);

        $report = (new ComplianceReport)->build(Carbon::parse('2026-10-13'), Carbon::parse('2026-10-14'), ['CGK'], 'AIEC');

        $this->assertSame(1, $report['stations']['CGK']['complete'], 'three documents from two rows make one complete report');
    }

    // ── dual-tab sync from Apps Script spreadsheet

    public function test_sync_separates_aiec_and_cbm_and_normalizes_pai_and_drive_ids(): void
    {
        $header = ['entryId', 'stasiun', 'tanggal', 'shift', 'url_5r', 'url_att', 'url_brf', 'id_5r', 'id_att', 'id_brf', 'timestamp'];
        $service = new ComplianceSyncService;

        $service->store([
            $header,
            ['CGK_2026-10-13_Pagi', 'CGK', '2026-10-13', 'Morning', 'https://drive.google.com/uc?export=view&id=a1', 'https://drive.google.com/uc?export=view&id=a2', 'https://drive.google.com/uc?export=view&id=a3', 'a1', 'a2', 'a3', '13/10/2026, 08.00.00'],
        ], 'AIEC');

        $service->store([
            $header,
            ['CGK_2026-10-13_Pagi', 'CGK', '2026-10-13', 'Pagi', 'https://drive.google.com/uc?export=view&id=c1', '', '', 'c1', '', '', '13/10/2026, 08.15.00'],
            ['PAI_2026-10-13_Malam', 'PAI🎨', '2026-10-13', 'Night', 'https://drive.google.com/uc?export=view&id=p1', 'https://drive.google.com/uc?export=view&id=p2', 'https://drive.google.com/uc?export=view&id=p3', 'p1', 'p2', 'p3', '13/10/2026, 20.00.00'],
        ], 'CBM');

        $this->assertSame(3, ComplianceEntry::count());
        $aiec = ComplianceEntry::where('unit', 'AIEC')->where('station', 'CGK')->firstOrFail();
        $cbmCgk = ComplianceEntry::where('unit', 'CBM')->where('station', 'CGK')->firstOrFail();
        $cbmPai = ComplianceEntry::where('unit', 'CBM')->where('station', 'PAI')->firstOrFail();

        $this->assertSame('Pagi', $aiec->shift);
        $this->assertSame('a1', $aiec->driveFileId('5r'));
        $this->assertSame('https://drive.google.com/thumbnail?id=a1&sz=w400', $aiec->thumbnailUrl('5r'));
        $this->assertSame('CBM_CGK_2026-10-13_Pagi', $cbmCgk->entry_id);
        $this->assertSame(1, $cbmCgk->photoCount());
        $this->assertSame('PAI', $cbmPai->station);
        $this->assertSame('Malam', $cbmPai->shift);
        $this->assertTrue($cbmPai->isComplete());
    }

    // ── uploading via modal & legacy inline hook

    public function test_upload_modal_saves_photos_and_preserves_existing_slots(): void
    {
        $pic = $this->user(RoleHelper::PIC_CBM);

        Livewire::actingAs($pic)->test(Index::class)
            ->set('unit', 'CBM')
            ->call('openUploadModal', 'CGK', '2026-10-13', 'Pagi')
            ->assertSet('showUploadModal', true)
            ->set('upFile5r', UploadedFile::fake()->image('5r.jpg'))
            ->call('saveUpload')
            ->assertHasNoErrors()
            ->assertSet('showUploadModal', false);

        $entry = ComplianceEntry::where('unit', 'CBM')->where('station', 'CGK')->firstOrFail();
        $this->assertNotNull($entry->url_5r);
        $this->assertNull($entry->url_att);

        Livewire::actingAs($pic)->test(Index::class)
            ->set('unit', 'CBM')
            ->call('openUploadModal', 'CGK', '2026-10-13', 'Pagi')
            ->set('upFileAtt', UploadedFile::fake()->image('att.png'))
            ->set('upFileBrf', UploadedFile::fake()->image('brf.jpg'))
            ->call('saveUpload')
            ->assertHasNoErrors();

        $entry->refresh();
        $this->assertTrue($entry->isComplete());
        $this->assertSame(3, $entry->photoCount());
    }

    public function test_a_pic_uploads_evidence_for_their_unit_and_it_becomes_the_documents_link(): void
    {
        $pic = $this->user(RoleHelper::PIC_CBM);

        Livewire::actingAs($pic)->test(Index::class)
            ->set('unit', 'CBM')->call('pick', 'CGK')
            ->set('files.2026-10-13_Pagi_brf', UploadedFile::fake()->image('briefing.jpg'))
            ->assertHasNoErrors();

        $entry = ComplianceEntry::where('unit', 'CBM')->firstOrFail();
        $this->assertSame('CGK', $entry->station);
        $this->assertSame('2026-10-13', $entry->work_date->toDateString());
        $this->assertSame('Pagi', $entry->shift);
        $this->assertSame($pic->id, $entry->uploaded_by);
        $this->assertNotNull($entry->url_brf);
        $this->assertNull($entry->url_att);
        Storage::disk('public')->assertExists(ltrim(parse_url($entry->url_brf, PHP_URL_PATH), '/storage/'));
    }

    public function test_all_three_documents_make_the_shift_complete(): void
    {
        $this->roster('PAINTING', 'CGK', '2026-10-13', 'PAGI');
        $page = Livewire::actingAs($this->user(RoleHelper::PIC_PAINTING))->test(Index::class)->set('unit', 'PAINTING')->call('pick', 'CGK');

        foreach (['brf', 'att', '5r'] as $doc) {
            $page->set("files.2026-10-13_Pagi_$doc", UploadedFile::fake()->image("$doc.png"));
        }

        $this->assertTrue(ComplianceEntry::where('unit', 'PAINTING')->firstOrFail()->isComplete());
        $report = (new ComplianceReport)->build(Carbon::parse('2026-10-13'), Carbon::parse('2026-10-14'), null, 'PAINTING');
        $this->assertSame(100.0, $report['total']['percent']);
    }

    public function test_viewer_modal_replaces_removes_and_deletes_entry(): void
    {
        $pic = $this->user(RoleHelper::PIC_CBM);
        $entry = ComplianceEntry::create([
            'entry_id' => 'WEB|CBM|CGK|2026-10-13|Pagi',
            'unit' => 'CBM',
            'station' => 'CGK',
            'work_date' => '2026-10-13',
            'shift' => 'Pagi',
            'url_5r' => 'https://drive.google.com/uc?export=view&id=old5r',
            'id_5r' => 'old5r',
        ]);

        Livewire::actingAs($pic)->test(Index::class)
            ->set('unit', 'CBM')
            ->call('openViewModal', $entry->id)
            ->assertSet('showViewerModal', true)
            ->set('viewerFiles.5r', UploadedFile::fake()->image('new5r.jpg'))
            ->assertHasNoErrors();

        $entry->refresh();
        $this->assertNull($entry->id_5r);
        $this->assertStringContainsString('/storage/', (string) $entry->url_5r);

        Livewire::actingAs($pic)->test(Index::class)
            ->set('unit', 'CBM')
            ->call('removeDoc', $entry->id, '5r');

        $this->assertNull($entry->fresh()->url_5r);

        Livewire::actingAs($pic)->test(Index::class)
            ->set('unit', 'CBM')
            ->call('openViewModal', $entry->id)
            ->call('deleteEntry', $entry->id)
            ->assertSet('showViewerModal', false);

        $this->assertSame(0, ComplianceEntry::count());
    }

    public function test_manual_off_toggle_is_persisted_and_excluded_from_expected(): void
    {
        $pic = $this->user(RoleHelper::PIC_CBM);

        Livewire::actingAs($pic)->test(Index::class)
            ->set('unit', 'CBM')
            ->call('toggleCellOff', 'CGK', '2026-10-13', 'Pagi');

        $this->assertSame(1, ComplianceShiftOff::count());
        $report = (new ComplianceReport)->build(Carbon::parse('2026-10-13'), Carbon::parse('2026-10-14'), ['CGK'], 'CBM');
        $this->assertSame(1, $report['stations']['CGK']['expected']); // only Malam left

        Livewire::actingAs($pic)->test(Index::class)
            ->set('unit', 'CBM')
            ->call('toggleCellOff', 'CGK', '2026-10-13', 'Pagi');

        $this->assertSame(0, ComplianceShiftOff::count());
        $reportAfter = (new ComplianceReport)->build(Carbon::parse('2026-10-13'), Carbon::parse('2026-10-14'), ['CGK'], 'CBM');
        $this->assertSame(2, $reportAfter['stations']['CGK']['expected']);
    }

    public function test_a_role_cannot_upload_or_toggle_off_for_another_unit(): void
    {
        Livewire::actingAs($this->user(RoleHelper::PIC_PAINTING))->test(Index::class)
            ->set('unit', 'CBM')->call('pick', 'CGK')
            ->set('files.2026-10-13_Pagi_brf', UploadedFile::fake()->image('briefing.jpg'))
            ->assertForbidden();

        Livewire::actingAs($this->user(RoleHelper::PIC_PAINTING))->test(Index::class)
            ->set('unit', 'CBM')
            ->call('toggleCellOff', 'CGK', '2026-10-13', 'Pagi')
            ->assertForbidden();

        $this->assertSame(0, ComplianceEntry::count());
        $this->assertSame(0, ComplianceShiftOff::count());
    }

    public function test_manager_can_upload_for_any_unit(): void
    {
        Livewire::actingAs($this->user(RoleHelper::MANAGER))->test(Index::class)
            ->set('unit', 'CBM')->call('pick', 'CGK')
            ->set('files.2026-10-13_Pagi_att', UploadedFile::fake()->image('att.jpg'));

        $this->assertNotNull(ComplianceEntry::firstOrFail()->url_att);
    }

    public function test_only_photos_and_pdf_within_the_size_limit_are_accepted(): void
    {
        $page = Livewire::actingAs($this->user(RoleHelper::PIC_CBM))->test(Index::class)->set('unit', 'CBM')->call('pick', 'CGK');

        $page->set('files.2026-10-13_Pagi_brf', UploadedFile::fake()->create('virus.exe', 10, 'application/x-msdownload'));
        $page->set('files.2026-10-13_Pagi_att', UploadedFile::fake()->create('huge.pdf', 9 * 1024, 'application/pdf'));
        $this->assertSame(0, ComplianceEntry::count());

        $page->set('files.2026-10-13_Pagi_5r', UploadedFile::fake()->create('5r.pdf', 200, 'application/pdf'));
        $this->assertNotNull(ComplianceEntry::firstOrFail()->url_5r);
    }

    public function test_a_shift_that_is_not_on_the_roster_cannot_receive_evidence(): void
    {
        $this->roster('PAINTING', 'CGK', '2026-10-13', 'PAGI');

        Livewire::actingAs($this->user(RoleHelper::PIC_PAINTING))->test(Index::class)
            ->set('unit', 'PAINTING')->call('pick', 'CGK')
            ->set('files.2026-10-13_Malam_brf', UploadedFile::fake()->image('b.jpg'));

        $this->assertSame(0, ComplianceEntry::count());
    }

    public function test_todays_shift_can_be_uploaded_even_though_it_is_not_counted_yet(): void
    {
        Livewire::actingAs($this->user(RoleHelper::PIC_CBM))->test(Index::class)
            ->set('unit', 'CBM')->call('pick', 'CGK')
            ->set('files.2026-10-14_Pagi_brf', UploadedFile::fake()->image('b.jpg'));

        $this->assertNotNull(ComplianceEntry::firstOrFail()->url_brf);
        $report = (new ComplianceReport)->build(Carbon::parse('2026-10-14'), Carbon::parse('2026-10-14'), null, 'CBM');
        $this->assertSame(0, $report['total']['expected'], 'today is not expected yet');
    }

    public function test_evidence_can_be_removed_and_replaced(): void
    {
        $page = Livewire::actingAs($this->user(RoleHelper::PIC_CBM))->test(Index::class)->set('unit', 'CBM')->call('pick', 'CGK');

        $page->set('files.2026-10-13_Pagi_brf', UploadedFile::fake()->image('first.jpg'));
        $first = ComplianceEntry::firstOrFail()->url_brf;

        $page->set('files.2026-10-13_Pagi_brf', UploadedFile::fake()->image('second.jpg'));
        $second = ComplianceEntry::firstOrFail()->url_brf;
        $this->assertNotSame($first, $second, 'the new file replaced the old link');
        $this->assertCount(1, Storage::disk('public')->allFiles(), 'the replaced file is deleted, not left behind');

        $page->call('removeDoc', ComplianceEntry::firstOrFail()->id, 'brf');
        $this->assertNull(ComplianceEntry::firstOrFail()->url_brf);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_tambahan_takes_free_lines_with_their_own_evidence(): void
    {
        $page = Livewire::actingAs($this->user(RoleHelper::PIC_SUPPORTING))->test(Index::class)
            ->set('unit', 'EXTRA')
            ->set('extraStation', 'dps')->set('extraDate', '2026-10-12')->set('extraShift', 'Malam')->set('extraNote', 'Audit mendadak')
            ->call('addExtra')->assertHasNoErrors();

        $entry = ComplianceEntry::where('unit', 'EXTRA')->firstOrFail();
        $this->assertSame('DPS', $entry->station);
        $this->assertSame('Audit mendadak', $entry->note);

        $page->set('files.e'.$entry->id.'_5r', UploadedFile::fake()->image('5r.jpg'));
        $this->assertNotNull($entry->fresh()->url_5r);
    }

    public function test_tambahan_rejects_a_future_date(): void
    {
        Livewire::actingAs($this->user(RoleHelper::PIC_SUPPORTING))->test(Index::class)
            ->set('unit', 'EXTRA')->set('extraStation', 'CGK')->set('extraDate', '2026-10-20')->set('extraShift', 'Pagi')
            ->call('addExtra')->assertHasErrors(['extraDate']);

        $this->assertSame(0, ComplianceEntry::count());
    }

    public function test_dashboard_log_tabs_and_csv_export_work_for_all_units(): void
    {
        $manager = $this->user(RoleHelper::MANAGER);
        $this->entry(['entry_id' => 'CBM_CGK_2026-10-13_Pagi', 'unit' => 'CBM', 'station' => 'CGK', 'work_date' => '2026-10-13', 'shift' => 'Pagi', 'url_5r' => 'https://d/1', 'url_att' => 'https://d/2', 'url_brf' => 'https://d/3']);
        $this->entry(['entry_id' => 'CBM_SUB_2026-10-13_Pagi', 'unit' => 'CBM', 'station' => 'SUB', 'work_date' => '2026-10-13', 'shift' => 'Pagi', 'url_5r' => 'https://d/4']);

        Livewire::actingAs($manager)->test(Index::class)
            ->set('unit', 'CBM')
            ->call('setTab', 'dashboard')
            ->assertSee('Executive Summary')
            ->assertSee('Compliance Per Station')
            ->assertSee('Top 3 Stasiun Terbaik')
            ->assertSee('Perlu Perhatian')
            ->assertSee('Compliance per Shift')
            ->call('setTab', 'log')
            ->assertSee('CGK')
            ->assertSee('SUB')
            ->set('logStation', 'CGK')
            ->assertSee('3/3')
            ->call('exportCsv')
            ->assertFileDownloaded();

        foreach (['AIEC', 'CBM', 'PAINTING', 'EXTRA'] as $unit) {
            $this->actingAs($manager)->get('/compliance/daily?unit='.$unit)->assertOk();
        }
    }

    public function test_the_existing_sheet_sync_still_lands_in_aiec(): void
    {
        $this->entry(['entry_id' => 'CGK_2026-10-13_Pagi', 'url_brf' => 'u', 'url_att' => 'u', 'url_5r' => 'u']);

        $report = (new ComplianceReport)->build(Carbon::parse('2026-10-13'), Carbon::parse('2026-10-13'), ['CGK']);
        $this->assertSame(1, $report['stations']['CGK']['complete']);
    }
}

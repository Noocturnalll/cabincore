<?php

namespace Tests\Feature;

use App\Helpers\RoleHelper;
use App\Imports\DailyReportImport;
use App\Livewire\Modules\NsrdiOverdue\Index;
use App\Models\DailyJobAssignment;
use App\Models\DmiLog;
use App\Models\NsrdiLog;
use App\Models\NsrdiOverdue;
use App\Models\User;
use App\Models\WoLog;
use App\Services\Dja\DailyReportArchiver;
use App\Services\Dja\DjaPersister;
use App\Services\Nsrdi\NsrdiOverdueSync;
use App\Services\Painting\PaintingReportImporter;
use App\Support\ChunkUploadResolver;
use Carbon\Carbon;
use Database\Seeders\RegistryPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Tests\TestCase;

/** The weekly NSRDI overdue workbook against the data bank: what closes, what stays open and until when. */
class NsrdiOverdueAnalysisTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-10-14 10:00:00');
        $this->seed(RegistryPermissionSeeder::class);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function admin(): User
    {
        $u = User::factory()->create(['is_default_password' => false, 'status' => 'active']);
        $u->assignRole(RoleHelper::MANAGER);

        return $u;
    }

    /** a two-sheet workbook like the weekly file: the defect list and the part status per document */
    private function workbook(array $defects, array $parts = []): string
    {
        $book = new Spreadsheet;
        $list = $book->getActiveSheet()->setTitle('NSRDIL');
        $list->fromArray(['PROVIDER', 'A/C', 'STATUS A/C', 'DEFECT', 'MDDR', 'STATUS', 'AREA', 'REPORTED_DATE', 'DUE-DATE', 'MONTH-DUE', 'DEFECT DESCRIPTION'], null, 'A1');
        foreach ($defects as $i => $d) {
            $list->fromArray([
                $d['aoc'] ?? 'JT', $d['ac'] ?? 'PK-LJQ', 'OPERATE', $d['defect'], $d['mddr'] ?? null, $d['status'] ?? 'OPEN', 'CBM',
                Date::PHPToExcel(Carbon::parse($d['reported'] ?? '2026-09-01')), Date::PHPToExcel(Carbon::parse($d['due'] ?? '2026-12-01')),
                $d['month'] ?? '12. DEC', $d['desc'] ?? 'COVER WINDOW LIGHT BROKEN',
            ], null, 'A'.($i + 2));
        }
        $z = $book->createSheet()->setTitle('Z');
        $z->fromArray(['DOC NO.', 'STATUS', 'AOC', 'AC REG', 'A+D', 'MONTH DATE', 'FINDING DESCRIPTION', 'PART NUMBER', 'PART DESCRIPTION', 'ORDER NUMBER', 'Remark', 'STATUS PER PN', 'STATUS FINAL'], null, 'A1');
        foreach ($parts as $i => $p) {
            $z->fromArray([$p['doc'], 'OPEN', 'JT', 'PK-LJQ', '', null, '', $p['pn'], 'LENS', null, 'AVAILABLE: 1', 'AVAILABLE', $p['final'] ?? 'AVAILABLE'], null, 'A'.($i + 2));
        }

        $path = tempnam(sys_get_temp_dir(), 'nsrdi').'.xlsx';
        IOFactory::createWriter($book, 'Xlsx')->save($path);

        return $path;
    }

    private function bank(string $number, string $status = 'Closed', ?string $closeDate = '2026-10-10', bool $submitted = true): NsrdiLog
    {
        $djaId = null;
        if (! $submitted || strcasecmp($status, 'Closed') !== 0) {
            $djaId = DailyJobAssignment::create([
                'aircraft_registration' => 'PK-LJQ',
                'date' => $closeDate ?? '2026-10-10',
                'task_id' => $number,
                'job_type' => 'AOC/NSRDI',
                'station' => 'CGK',
                'description' => 'seat track cover',
            ])->id;
        }

        return NsrdiLog::create([
            'dja_id' => $djaId,
            'nsrdi_number' => $number,
            'status' => $status,
            'close_date' => $closeDate,
            'is_submitted' => $submitted,
            'aircraft_registration' => 'PK-LJQ',
            'description' => 'seat track cover',
        ]);
    }

    // ── matching

    public function test_a_document_closes_when_its_mddr_is_closed_in_the_bank_on_the_banks_date(): void
    {
        $this->bank('NLA087482', 'Closed', '2026-10-09', true);
        $path = $this->workbook([['defect' => 'E0400817', 'mddr' => 'NLA087482', 'due' => '2026-10-20']]);

        $report = app(NsrdiOverdueSync::class)->apply($path);

        $row = NsrdiOverdue::where('nsrdi_number', 'E0400817')->firstOrFail();
        $this->assertSame('Closed', $row->status);
        $this->assertSame('2026-10-09', $row->closed_at->toDateString(), 'closed on the day the bank closed it, not on the day of the import');
        $this->assertSame('daily_report', $row->closed_via);
        $this->assertSame('NLA087482', $row->bank_ref);
        $this->assertCount(1, $report['closed_by_bank']);
    }

    public function test_numbers_match_whatever_the_spaces_dashes_and_case(): void
    {
        $this->bank('nla-087482 ');
        $path = $this->workbook([['defect' => 'E1', 'mddr' => 'NLA 087482']]);

        app(NsrdiOverdueSync::class)->apply($path);

        $this->assertSame('Closed', NsrdiOverdue::where('nsrdi_number', 'E1')->value('status'));
    }

    public function test_the_defect_number_matches_too(): void
    {
        $this->bank('E0431077', 'Closed', '2026-10-05', false);
        $path = $this->workbook([['defect' => 'E0431077', 'mddr' => 'NLA074512']]);

        app(NsrdiOverdueSync::class)->apply($path);

        $row = NsrdiOverdue::firstOrFail();
        $this->assertSame('Closed', $row->status);
        $this->assertSame('bank', $row->closed_via, 'not yet archived into the Daily Report');
    }

    public function test_a_bank_record_that_is_still_open_does_not_close_anything(): void
    {
        $this->bank('NLA087482', 'Open', null, false);
        $path = $this->workbook([['defect' => 'E1', 'mddr' => 'NLA087482', 'due' => '2026-10-01']]);

        $report = app(NsrdiOverdueSync::class)->apply($path);

        $row = NsrdiOverdue::firstOrFail();
        $this->assertSame('Open', $row->status);
        $this->assertNull($row->closed_at);
        $this->assertSame(1, $report['past_due'], 'due 1 Oct, today is 14 Oct');
    }

    // ── analysis vs apply

    public function test_analysis_reports_everything_and_writes_nothing(): void
    {
        $this->bank('NLA1');
        NsrdiOverdue::create(['nsrdi_number' => 'OLD-1', 'status' => 'Open', 'due_date' => '2026-11-01']);
        $path = $this->workbook([
            ['defect' => 'E1', 'mddr' => 'NLA1', 'aoc' => 'JT'],
            ['defect' => 'E2', 'mddr' => 'NLA2', 'aoc' => 'ID', 'due' => '2026-10-01'],
            ['defect' => 'E3', 'mddr' => 'NLA3', 'aoc' => 'ID', 'due' => '2026-11-05'],
            ['defect' => 'E3', 'mddr' => 'NLA3'],     // listed twice
        ]);

        $r = app(NsrdiOverdueSync::class)->analyze($path);

        $this->assertSame(0, NsrdiOverdue::where('nsrdi_number', '!=', 'OLD-1')->count(), 'nothing written');
        $this->assertSame(4, $r['rows']);
        $this->assertSame(3, $r['unique']);
        $this->assertSame(1, $r['duplicates']);
        $this->assertSame(3, $r['created']);
        $this->assertCount(1, $r['closed_by_bank']);
        $this->assertSame(2, $r['still_open']);
        $this->assertSame(1, $r['past_due']);
        $this->assertSame(1, $r['due_30']);
        $this->assertSame(['ID' => 2], $r['by_operator']);
        $this->assertSame(1, $r['missing_from_file'], 'OLD-1 is open in the system but no longer in the file');
        $this->assertFalse($r['applied']);
    }

    public function test_importing_again_refreshes_dates_and_never_reopens_a_closed_document(): void
    {
        $first = $this->workbook([['defect' => 'E1', 'mddr' => 'NLA1', 'due' => '2026-11-01'], ['defect' => 'E2', 'mddr' => 'NLA2']]);
        app(NsrdiOverdueSync::class)->apply($first);
        $this->bank('NLA2');   // E2 is closed in the bank afterwards

        $second = $this->workbook([['defect' => 'E1', 'mddr' => 'NLA1', 'due' => '2026-12-15'], ['defect' => 'E2', 'mddr' => 'NLA2']]);
        $report = app(NsrdiOverdueSync::class)->apply($second);

        $this->assertSame(0, $report['created']);
        $this->assertSame('2026-12-15', NsrdiOverdue::where('nsrdi_number', 'E1')->first()->due_date->toDateString(), 'the new file wins for the due date');
        $this->assertSame('Closed', NsrdiOverdue::where('nsrdi_number', 'E2')->value('status'));

        // a third file that still says OPEN does not reopen it
        app(NsrdiOverdueSync::class)->apply($second);
        $this->assertSame('Closed', NsrdiOverdue::where('nsrdi_number', 'E2')->value('status'));
    }

    public function test_the_parts_sheet_adds_the_part_and_its_status(): void
    {
        $path = $this->workbook([['defect' => 'E1', 'mddr' => 'NLA1']], [['doc' => 'E1', 'pn' => '5862-00', 'final' => 'AVAILABLE'], ['doc' => 'E1', 'pn' => 'SECOND', 'final' => 'ON ORDER']]);

        app(NsrdiOverdueSync::class)->apply($path);

        $row = NsrdiOverdue::firstOrFail();
        $this->assertSame('5862-00', $row->part_number);
        $this->assertSame('AVAILABLE', $row->status_final);
    }

    // ── closing later, from the bank

    public function test_a_bank_record_closed_after_the_import_closes_the_open_document(): void
    {
        app(NsrdiOverdueSync::class)->apply($this->workbook([['defect' => 'E1', 'mddr' => 'NLA1']]));
        $this->assertSame('Open', NsrdiOverdue::firstOrFail()->status);

        $this->bank('NLA1', 'Open', null, false)->update(['status' => 'Closed', 'close_date' => '2026-10-13']);

        $row = NsrdiOverdue::firstOrFail();
        $this->assertSame('Closed', $row->status);
        $this->assertSame('2026-10-13', $row->closed_at->toDateString());
        $this->assertSame('NLA1', $row->bank_ref);
    }

    public function test_rows_closed_by_an_older_import_get_the_banks_date_and_reason(): void
    {
        NsrdiOverdue::create(['nsrdi_number' => 'E1', 'mddr' => 'NLA1', 'status' => 'Closed', 'closed_at' => '2026-10-14 08:00:00']);
        $this->bank('NLA1', 'Closed', '2026-10-02');

        $n = app(NsrdiOverdueSync::class)->tagClosedFromBank();

        $this->assertSame(1, $n);
        $this->assertSame('2026-10-02', NsrdiOverdue::firstOrFail()->closed_at->toDateString());
    }

    // ── the page

    public function test_the_page_analyzes_first_then_imports_and_shows_the_open_tab_with_days_to_due(): void
    {
        $this->bank('NLA1', 'Closed', '2026-10-09');
        $path = $this->workbook([
            ['defect' => 'E1', 'mddr' => 'NLA1'],
            ['defect' => 'E2', 'mddr' => 'NLA2', 'due' => '2026-10-10'],
            ['defect' => 'E3', 'mddr' => 'NLA3', 'due' => '2026-10-20'],
        ]);
        $file = UploadedFile::fake()->createWithContent('weekly.xlsx', file_get_contents($path));

        $page = Livewire::actingAs($this->admin())->test(Index::class)
            ->set('isImportModalOpen', true)->set('file', $file)
            ->call('analyzeFile')->assertHasNoErrors();

        $this->assertSame(3, $page->get('analysis')['unique']);
        $this->assertSame(0, NsrdiOverdue::count(), 'analysis does not save');

        $page->call('importData')->assertHasNoErrors();
        $this->assertTrue($page->get('importDone'));
        $this->assertSame(3, NsrdiOverdue::count());

        $page->call('closeImportModal')->call('setTab', 'open')
            ->assertSee('E2')->assertSee('terlambat 4 hari')
            ->assertSee('E3')->assertSee('6 hari lagi')
            ->assertDontSee('E1');

        $page->call('setTab', 'closed')->assertSee('E1')->assertSee('Daily Report')->assertSee('NLA1');
    }

    public function test_a_file_that_is_not_the_weekly_list_is_reported_not_crashed(): void
    {
        $book = new Spreadsheet;
        $book->getActiveSheet()->fromArray([['foo', 'bar'], [1, 2]]);
        $path = tempnam(sys_get_temp_dir(), 'bad').'.xlsx';
        IOFactory::createWriter($book, 'Xlsx')->save($path);
        $file = UploadedFile::fake()->createWithContent('bad.xlsx', file_get_contents($path));

        $page = Livewire::actingAs($this->admin())->test(Index::class)->set('file', $file)->call('analyzeFile');

        $this->assertSame(0, $page->get('analysis')['unique']);
        $this->assertSame(0, NsrdiOverdue::count());
    }

    public function test_chunked_upload_analyzes_then_imports_and_cleans_up_temp_file(): void
    {
        $admin = $this->admin();
        $path = $this->workbook([
            ['defect' => 'E9001', 'mddr' => 'NLA9001', 'due' => '2026-10-20'],
            ['defect' => 'E9002', 'mddr' => 'NLA9002', 'due' => '2026-10-25'],
        ]);

        $uploadId = (string) \Illuminate\Support\Str::uuid();
        $chunkFile = UploadedFile::fake()->createWithContent('weekly_chunk.xlsx', file_get_contents($path));

        $response = $this->actingAs($admin)->postJson(route('uploads.chunk'), [
            'upload_id' => $uploadId,
            'chunk_index' => 0,
            'total_chunks' => 1,
            'filename' => 'weekly_chunk.xlsx',
            'chunk' => $chunkFile,
        ])->assertOk()->assertJsonPath('done', true);

        $token = (string) $response->json('token');
        $resolvedBefore = ChunkUploadResolver::resolveForUser($token, $admin->id);
        $this->assertNotNull($resolvedBefore);
        $this->assertFileExists($resolvedBefore['path']);

        $page = Livewire::actingAs($admin)->test(Index::class)
            ->set('isImportModalOpen', true)
            ->set('chunkToken', $token)
            ->set('chunkFilename', 'weekly_chunk.xlsx')
            ->call('analyzeFile')
            ->assertHasNoErrors();

        $this->assertSame(2, $page->get('analysis')['unique']);
        $this->assertSame(0, NsrdiOverdue::count());
        $this->assertFileExists($resolvedBefore['path']);

        $page->call('importData')->assertHasNoErrors();

        $this->assertTrue($page->get('importDone'));
        $this->assertSame('', $page->get('chunkToken'));
        $this->assertSame(2, NsrdiOverdue::count());
        $this->assertFileDoesNotExist($resolvedBefore['path']);
    }

    public function test_dja_persister_with_formatted_nsrdi_number_and_plan_date_auto_closes_overdue(): void
    {
        $overdue = NsrdiOverdue::create([
            'operator' => 'JT',
            'aircraft_registration' => 'PK-LJQ',
            'nsrdi_number' => 'E0400817',
            'mddr' => 'NLA087482',
            'status' => 'Open',
            'due_date' => '2026-10-20',
        ]);

        app(DjaPersister::class)->store([
            'kind' => 'nsrdi',
            'tab' => 'DJA NSRD',
            'job_type' => 'AOC/NSRDI',
            'ac_reg' => 'PK-LJQ',
            'task_id' => 'NLA-087482',
            'description' => 'COVER WINDOW LIGHT 17DEF BROKEN',
            'date' => '2026-10-12',
            'station' => 'CGK',
            'log' => [
                'aircraft_registration' => 'PK-LJQ',
                'nsrdi_number' => 'NLA-087482',
                'description' => 'COVER WINDOW LIGHT 17DEF BROKEN',
                'plan_date' => '2026-10-12',
                'plan_station' => 'CGK',
                'status' => 'Closed',
                'close_date' => null,
                'remarks' => 'Rectified per DJA',
            ],
        ], 'sheet-dja-1', '2026-10-12');

        $fresh = $overdue->fresh();
        $this->assertSame('Closed', $fresh->status);
        $this->assertSame('2026-10-12', $fresh->closed_at->toDateString());
        $this->assertSame('NLA-087482', $fresh->bank_ref);
        $this->assertSame('Rectified per DJA', $fresh->remarks);
    }

    public function test_imported_daily_report_nsrdi_cml_and_painting_sync_with_overdue(): void
    {
        $byMddr = NsrdiOverdue::create([
            'operator' => 'JT',
            'aircraft_registration' => 'PK-LJQ',
            'nsrdi_number' => 'E0411964',
            'mddr' => 'NLA087469',
            'status' => 'Open',
        ]);

        $byCmlDefect = NsrdiOverdue::create([
            'operator' => 'JT',
            'aircraft_registration' => 'PK-LJQ',
            'nsrdi_number' => 'E0400817',
            'mddr' => 'NLA087482',
            'status' => 'Open',
        ]);

        $byPainting = NsrdiOverdue::create([
            'operator' => 'ID',
            'aircraft_registration' => 'PK-BKY',
            'nsrdi_number' => 'NID008751',
            'area' => 'PAINTING',
            'status' => 'Open',
        ]);

        // 1. Daily Report Excel import containing both a CML defect (E0400817) and a hyphenated MDDR in NSRDI (NLA-087469)
        $drBook = new Spreadsheet;
        $autoSheet = $drBook->getActiveSheet()->setTitle('DAILY REPORT');
        $autoSheet->fromArray(['DATE', 'AC REG', 'STA', 'DOC TYPE', 'NO DOC', 'ACTION TAKEN / REASON', 'STATUS', 'REMARKS'], null, 'A1');
        $autoSheet->fromArray(['2026-10-13', 'PK-LJQ', 'CGK', 'CML', 'E0400817', 'REPLACED LENS', 'CLOSED', 'Closed in CML'], null, 'A2');

        $nsrdiSheet = $drBook->createSheet()->setTitle('NSRDI');
        $nsrdiSheet->fromArray(['PLAN DATE', 'AC REG', 'NSRDI', 'FINDING DESCRIPTION', 'STATUS', 'ACT STA', 'REMARKS'], null, 'A1');
        $nsrdiSheet->fromArray(['2026-10-13', 'PK-LJQ', 'NLA-087469', 'SEAT TRACK COVER', 'CLOSED', 'CGK', 'Replaced track'], null, 'A2');

        $drPath = tempnam(sys_get_temp_dir(), 'dr_sync').'.xlsx';
        IOFactory::createWriter($drBook, 'Xlsx')->save($drPath);

        DailyReportImport::importFile($drPath, 'xlsx');

        $freshMddr = $byMddr->fresh();
        $this->assertSame('Closed', $freshMddr->status);
        $this->assertSame('daily_report', $freshMddr->closed_via);
        $this->assertSame('2026-10-13', $freshMddr->closed_at->toDateString());
        $this->assertSame('Replaced track', $freshMddr->remarks);

        $freshCml = $byCmlDefect->fresh();
        $this->assertSame('Closed', $freshCml->status);
        $this->assertSame('daily_report', $freshCml->closed_via);
        $this->assertSame('2026-10-13', $freshCml->closed_at->toDateString());

        // 2. Painting Report Excel import (uses DB::table batch inserts) also closes matching NSRDI Overdue
        $paintBook = new Spreadsheet;
        $paintSheet = $paintBook->getActiveSheet()->setTitle('PAINTING');
        $paintSheet->fromArray(['DATE', 'AC REG', 'DOC NUMBER', 'STA', 'STATUS', 'DEFECT FINDING', 'REMARKS'], null, 'A1');
        $paintSheet->fromArray(['2026-10-13', 'PK-BKY', 'NID-008751', 'CGK', 'CLOSED', 'TOUCH UP PLACARD', 'Painted ok'], null, 'A2');

        $paintPath = tempnam(sys_get_temp_dir(), 'paint_sync').'.xlsx';
        IOFactory::createWriter($paintBook, 'Xlsx')->save($paintPath);

        app(PaintingReportImporter::class)->import($paintPath, 'xlsx');

        $freshPaint = $byPainting->fresh();
        $this->assertSame('Closed', $freshPaint->status);
        $this->assertSame('daily_report', $freshPaint->closed_via);
        $this->assertSame('2026-10-13', $freshPaint->closed_at->toDateString());
        $this->assertSame('Painted ok', $freshPaint->remarks);

        // 3. Re-importing weekly overdue workbook later STILL sees Closed CML & Painting records in bank()
        $laterOverduePath = $this->workbook([
            ['defect' => 'E0400817', 'mddr' => 'NLA087482'],
            ['defect' => 'NID008751', 'mddr' => ''],
        ]);
        NsrdiOverdue::query()->delete();
        $report = app(NsrdiOverdueSync::class)->apply($laterOverduePath);
        $this->assertCount(2, $report['closed_by_bank']);
        $this->assertSame('Closed', NsrdiOverdue::where('nsrdi_number', 'E0400817')->value('status'));
        $this->assertSame('Closed', NsrdiOverdue::where('nsrdi_number', 'NID008751')->value('status'));
    }

    public function test_weekly_reader_handles_banner_rows_indonesian_dates_and_normalized_mddr_parts(): void
    {
        $book = new Spreadsheet;
        $list = $book->getActiveSheet()->setTitle('NSRDIL');
        $list->fromArray(['WEEKLY NSRDI REPORT'], null, 'A1');
        $list->fromArray(['PROVIDER', 'A/C', 'STATUS A/C', 'DEFECT', 'MDDR', 'STATUS', 'AREA', 'REPORTED_DATE', 'DUE-DATE', 'MONTH-DUE', 'DEFECT DESCRIPTION'], null, 'A3');
        $list->fromArray(['JT', 'PK-LJQ', 'OPERATE', 'E0400999', 'NLA087999', 'OPEN', 'CBM', '01 Okt 2026', '29/10/2026', '10. OCT', 'WINDOW SHADE'], null, 'A4');

        $z = $book->createSheet()->setTitle('Z');
        $z->fromArray(['PART STATUS SHEET'], null, 'A1');
        $z->fromArray(['DOC NO.', 'PART NUMBER', 'STATUS FINAL', 'REMARKS'], null, 'A2');
        // Parts sheet lists the formatted MDDR rather than defect E0400999
        $z->fromArray(['NLA-087999', 'PN-SHADE-01', 'AVAILABLE', 'Ready in store'], null, 'A3');

        $path = tempnam(sys_get_temp_dir(), 'nsrdi_offset').'.xlsx';
        IOFactory::createWriter($book, 'Xlsx')->save($path);

        $report = app(NsrdiOverdueSync::class)->apply($path);

        $this->assertSame(1, $report['created']);
        $row = NsrdiOverdue::where('nsrdi_number', 'E0400999')->firstOrFail();
        $this->assertSame('2026-10-01', $row->report_date->toDateString());
        $this->assertSame('2026-10-29', $row->due_date->toDateString());
        $this->assertSame('PN-SHADE-01', $row->part_number);
        $this->assertSame('AVAILABLE', $row->status_final);
        $this->assertSame('Ready in store', $row->remarks);
    }

    public function test_distinct_defects_sharing_same_mddr_do_not_overwrite_each_other(): void
    {
        $path = $this->workbook([
            ['defect' => 'E1', 'mddr' => 'NLA087999', 'ac' => 'PK-LJQ', 'due' => '2026-10-20'],
            ['defect' => 'E2', 'mddr' => 'NLA087999', 'ac' => 'PK-LJQ', 'due' => '2026-10-25'],
        ]);

        $firstReport = app(NsrdiOverdueSync::class)->apply($path);
        $secondReport = app(NsrdiOverdueSync::class)->apply($path);

        $this->assertSame(2, $firstReport['created']);
        $this->assertSame(0, $secondReport['created']);
        $this->assertSame(2, NsrdiOverdue::count());
        $this->assertSame('2026-10-20', NsrdiOverdue::where('nsrdi_number', 'E1')->firstOrFail()->due_date->toDateString());
        $this->assertSame('2026-10-25', NsrdiOverdue::where('nsrdi_number', 'E2')->firstOrFail()->due_date->toDateString());
    }

    public function test_closed_wo_and_dmi_daily_report_logs_auto_close_matching_nsrdi_overdue(): void
    {
        $byWo = NsrdiOverdue::create([
            'operator' => 'JT',
            'aircraft_registration' => 'PK-LJQ',
            'nsrdi_number' => 'WO-9001122',
            'status' => 'Open',
        ]);

        $byDmiNumber = NsrdiOverdue::create([
            'operator' => 'ID',
            'aircraft_registration' => 'PK-LAF',
            'nsrdi_number' => 'DMI-778899',
            'status' => 'Open',
        ]);

        $byDmiWoNumber = NsrdiOverdue::create([
            'operator' => 'ID',
            'aircraft_registration' => 'PK-LAF',
            'mddr' => 'NLA-556677',
            'nsrdi_number' => 'E0499111',
            'status' => 'Open',
        ]);

        $stillOpenByOpenLogs = NsrdiOverdue::create([
            'operator' => 'JT',
            'aircraft_registration' => 'PK-OPEN',
            'nsrdi_number' => 'WO-OPEN-01',
            'status' => 'Open',
        ]);

        $stillOpenByOpenDmi = NsrdiOverdue::create([
            'operator' => 'JT',
            'aircraft_registration' => 'PK-OPEN',
            'nsrdi_number' => 'DMI-OPEN-01',
            'status' => 'Open',
        ]);

        // Closed WO and DMI logs (without dja_id => auto-closed & is_submitted = true)
        WoLog::create([
            'aircraft_registration' => 'PK-LJQ',
            'wo_number' => 'wo 9001122',
            'date' => '2026-10-12',
            'close_date' => '2026-10-13',
            'status' => 'Closed',
        ]);

        DmiLog::create([
            'aircraft_registration' => 'PK-LAF',
            'dmi_number' => 'DMI 778899',
            'wo_number' => 'NLA556677',
            'date' => '2026-10-11',
            'close_date' => '2026-10-12',
            'remarks' => 'Closed via DMI report',
            'status' => 'Closed',
        ]);

        // Open WO and DMI logs (with dja_id so saving hook preserves Open status)
        $openDja = DailyJobAssignment::create([
            'aircraft_registration' => 'PK-OPEN',
            'date' => '2026-10-14',
            'task_id' => 'OPEN-TASK-1',
            'job_type' => 'R01/WO',
            'station' => 'CGK',
        ]);
        WoLog::create([
            'dja_id' => $openDja->id,
            'aircraft_registration' => 'PK-OPEN',
            'wo_number' => 'WO-OPEN-01',
            'date' => '2026-10-14',
            'status' => 'Open',
        ]);
        DmiLog::create([
            'dja_id' => $openDja->id,
            'aircraft_registration' => 'PK-OPEN',
            'dmi_number' => 'DMI-OPEN-01',
            'date' => '2026-10-14',
            'status' => 'Open',
        ]);

        $freshWo = $byWo->fresh();
        $this->assertSame('Closed', $freshWo->status);
        $this->assertSame('daily_report', $freshWo->closed_via);
        $this->assertSame('2026-10-13', $freshWo->closed_at->toDateString());
        $this->assertSame('WO 9001122', $freshWo->bank_ref);

        $freshDmi = $byDmiNumber->fresh();
        $this->assertSame('Closed', $freshDmi->status);
        $this->assertSame('daily_report', $freshDmi->closed_via);
        $this->assertSame('2026-10-12', $freshDmi->closed_at->toDateString());
        $this->assertSame('DMI 778899', $freshDmi->bank_ref);
        $this->assertSame('Closed via DMI report', $freshDmi->remarks);

        $freshDmiWo = $byDmiWoNumber->fresh();
        $this->assertSame('Closed', $freshDmiWo->status);
        $this->assertSame('daily_report', $freshDmiWo->closed_via);
        $this->assertSame('2026-10-12', $freshDmiWo->closed_at->toDateString());
        $this->assertSame('NLA556677', $freshDmiWo->bank_ref);

        $this->assertSame('Open', $stillOpenByOpenLogs->fresh()->status);
        $this->assertSame('Open', $stillOpenByOpenDmi->fresh()->status);

        // Open overdue rows created AFTER Closed WO/DMI already exist close via closeFromBank()
        $lateWo = NsrdiOverdue::create([
            'operator' => 'JT',
            'aircraft_registration' => 'PK-LJQ',
            'nsrdi_number' => 'WO-9001122',
            'status' => 'Open',
        ]);
        $lateDmi = NsrdiOverdue::create([
            'operator' => 'ID',
            'aircraft_registration' => 'PK-LAF',
            'nsrdi_number' => 'DMI-778899',
            'status' => 'Open',
        ]);

        $closed = app(NsrdiOverdueSync::class)->closeFromBank();

        $this->assertCount(2, $closed);
        $this->assertSame('Closed', $lateWo->fresh()->status);
        $this->assertSame('daily_report', $lateWo->fresh()->closed_via);
        $this->assertSame('Closed', $lateDmi->fresh()->status);
        $this->assertSame('daily_report', $lateDmi->fresh()->closed_via);
    }

    public function test_compound_document_numbers_in_daily_report_close_matching_nsrdi_overdue(): void
    {
        $this->assertSame(
            ['E0463600 / NLA075956', 'E0463600', 'NLA075956'],
            NsrdiOverdueSync::extractCandidates('E0463600 / NLA075956')
        );
        $this->assertSame(
            ['W/O:2104680'],
            NsrdiOverdueSync::extractCandidates('W/O:2104680')
        );

        $overdue = NsrdiOverdue::create([
            'operator' => 'JT',
            'aircraft_registration' => 'PK-LJQ',
            'nsrdi_number' => 'E0463600',
            'status' => 'Open',
        ]);

        $this->bank('E0463600 / NLA075956', 'Closed', '2026-10-10', true);

        $fresh = $overdue->fresh();
        $this->assertSame('Closed', $fresh->status);
        $this->assertSame('daily_report', $fresh->closed_via);
        $this->assertSame('E0463600', $fresh->bank_ref);
        $this->assertSame('2026-10-10', $fresh->closed_at->toDateString());

        $late = NsrdiOverdue::create([
            'operator' => 'JT',
            'aircraft_registration' => 'PK-LJQ',
            'nsrdi_number' => 'E0463600',
            'status' => 'Open',
        ]);

        app(NsrdiOverdueSync::class)->closeFromBank();

        $this->assertSame('Closed', $late->fresh()->status);
        $this->assertSame('daily_report', $late->fresh()->closed_via);
    }

    public function test_daily_report_archiver_and_auto_submit_close_matching_open_nsrdi_overdues(): void
    {
        Carbon::setTestNow('2026-10-14 18:30:00');

        $overdueFromArchiver = NsrdiOverdue::create([
            'operator' => 'JT',
            'aircraft_registration' => 'PK-ARC',
            'nsrdi_number' => 'NLA-ARC-001',
            'status' => 'Open',
        ]);

        // Bypass Eloquent saved hooks via DB::table insert
        DB::table('nsrdi_logs')->insert([
            'nsrdi_number' => 'NLA-ARC-001',
            'aircraft_registration' => 'PK-ARC',
            'plan_date' => '2026-10-13',
            'close_date' => '2026-10-13',
            'status' => 'Closed',
            'is_submitted' => false,
            'remarks' => 'Archived closed NSRDI',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $moved = app(DailyReportArchiver::class)->run();

        $this->assertSame(1, $moved['nsrdi']);
        $freshArc = $overdueFromArchiver->fresh();
        $this->assertSame('Closed', $freshArc->status);
        $this->assertSame('daily_report', $freshArc->closed_via);
        $this->assertSame('2026-10-13', $freshArc->closed_at->toDateString());
        $this->assertSame('Archived closed NSRDI', $freshArc->remarks);

        $overdueFromCml = NsrdiOverdue::create([
            'operator' => 'JT',
            'aircraft_registration' => 'PK-CML',
            'nsrdi_number' => 'E0477700',
            'status' => 'Open',
        ]);

        DB::table('cml_logs')->insert([
            'no_doc' => 'E0477700',
            'aircraft_registration' => 'PK-CML',
            'date' => '2026-10-13',
            'status' => 'Closed',
            'kind' => 'CML',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->artisan('dailyreport:auto-submit')->assertSuccessful();

        $freshCml = $overdueFromCml->fresh();
        $this->assertSame('Closed', $freshCml->status);
        $this->assertSame('daily_report', $freshCml->closed_via);
        $this->assertSame('2026-10-13', $freshCml->closed_at->toDateString());
    }

    public function test_opening_nsrdi_overdue_page_auto_closes_documents_already_closed_in_daily_report(): void
    {
        $overdue = NsrdiOverdue::create([
            'operator' => 'JT',
            'aircraft_registration' => 'PK-MNT',
            'nsrdi_number' => 'E0488811',
            'mddr' => 'NLA088811',
            'status' => 'Open',
            'due_date' => '2026-10-20',
        ]);

        DB::table('cml_logs')->insert([
            'no_doc' => 'E0488811',
            'aircraft_registration' => 'PK-MNT',
            'date' => '2026-10-12',
            'status' => 'Closed',
            'kind' => 'CML',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Livewire::actingAs($this->admin())
            ->test(Index::class)
            ->assertDontSee('E0488811')
            ->call('setTab', 'closed')
            ->assertSee('E0488811')
            ->assertSee('Daily Report');

        $fresh = $overdue->fresh();
        $this->assertSame('Closed', $fresh->status);
        $this->assertSame('daily_report', $fresh->closed_via);
        $this->assertSame('2026-10-12', $fresh->closed_at->toDateString());
    }
}

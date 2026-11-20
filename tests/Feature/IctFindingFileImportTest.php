<?php

namespace Tests\Feature;

use App\Exports\IctFindingExport;
use App\Helpers\RoleHelper;
use App\Livewire\Modules\Inspection\IctFindings;
use App\Livewire\Modules\Inspection\SelfAudit;
use App\Models\IctFinding;
use App\Models\NsrdiLog;
use App\Models\User;
use App\Models\WoLog;
use App\Services\Ict\IctFindingFileImporter;
use App\Services\Ict\IctFindingMatcher;
use App\Services\Ict\QaaOverlapService;
use App\Services\Inspection\SelfAuditService;
use Database\Seeders\RegistryPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class IctFindingFileImportTest extends TestCase
{
    use RefreshDatabase;

    private const PI_HEADERS = [
        'NO_REC', 'NOMOR', 'PERIODE', 'PERFORM_DATE', 'SCHEDULE_TYPE', 'PROVIDER', 'AC', 'STATION', 'INSPECTOR_NAME', 'INSPECTOR_ID',
        'SCOPE', 'REFERENCE', 'FINDING_DESCRIPTION', 'TYPE_OF_FINDING', 'FINDING_CLASS', 'DUE_DATE', 'STATUS', 'CLOSED_DATE',
        'QC_VERF_DATE', 'EXTEND', 'DEFER', 'NO_DOC', 'STATUS DOC', 'CLOSED DATE', 'STA',
    ];

    private function piRow(array $overrides = []): array
    {
        return array_values(array_merge(array_fill_keys(self::PI_HEADERS, null), [
            'NO_REC' => 11332,
            'NOMOR' => 18594,
            'PERIODE' => 'JT-CBM-CGK-260901',
            'PERFORM_DATE' => '2026-09-01',
            'SCHEDULE_TYPE' => 'CBM',
            'PROVIDER' => 'JT',
            'AC' => 'PK-LOP',
            'STATION' => 'CGK',
            'INSPECTOR_NAME' => 'DENI ANDREANUS',
            'INSPECTOR_ID' => 241923,
            'SCOPE' => 'D. CABIN AREA',
            'FINDING_DESCRIPTION' => 'Placard dilarang jongkok at toilet cover bad condition',
            'DUE_DATE' => '2026-10-31',
            'STATUS' => 'OPEN',
        ], $overrides));
    }

    /**
     * @param  array<string, array<int, array<int, mixed>>>  $sheets
     */
    private function workbook(array $sheets): string
    {
        $book = new Spreadsheet;
        $book->removeSheetByIndex(0);
        foreach ($sheets as $title => $rows) {
            $book->createSheet()->setTitle($title)->fromArray($rows, null, 'A1', true);
        }

        $path = tempnam(sys_get_temp_dir(), 'ict').'.xlsx';
        (new Xlsx($book))->save($path);

        return $path;
    }

    private function importPi(array ...$rows): array
    {
        return app(IctFindingFileImporter::class)->import($this->workbook([
            'Worksheet' => [['NO_REC', 'NOMOR', 'FINDING_NO', 'AC', 'FINDING_DESCRIPTION'], [99, 99999, 'RAW-1', 'PK-RAW', 'raw pull must be ignored']],
            'Sheet1' => array_merge([self::PI_HEADERS], $rows),
        ]), 'PI');
    }

    private function importQaa(array $sheets): array
    {
        return app(IctFindingFileImporter::class)->import($this->workbook($sheets), 'QAA');
    }

    private function nsrdi(array $attributes = []): NsrdiLog
    {
        $log = NsrdiLog::forceCreate($attributes + [
            'nsrdi_number' => 'NLA075509',
            'aircraft_registration' => 'PK-LOP',
            'description' => 'PLACARD DILARANG JONGKOK AT TOILET COVER BAD CONDITION',
            'status' => 'Open',
            'report_date' => '2026-09-02',
            'act_station' => 'SUB',
            'defer' => 'WAITING PERFORM',
        ]);
        DB::table('nsrdi_logs')->where('id', $log->id)->update(['status' => $attributes['status'] ?? 'Open']);

        return $log->refresh();
    }

    public function test_pi_reads_only_the_sheet_with_defer_and_no_doc(): void
    {
        $stats = $this->importPi($this->piRow());

        $this->assertSame(['Sheet1'], $stats['sheets']);
        $this->assertSame(1, IctFinding::count());

        $finding = IctFinding::firstOrFail();
        $this->assertSame('PI', $finding->category);
        $this->assertSame('18594', $finding->nomor);
        $this->assertSame('11332', $finding->no_rec);
        $this->assertSame('PK-LOP', $finding->aircraft_registration);
        $this->assertSame('2026-09-01', substr((string) $finding->date, 0, 10));
        $this->assertSame('Open', $finding->status);
    }

    public function test_pi_file_without_that_sheet_is_refused(): void
    {
        $this->expectException(InvalidArgumentException::class);

        app(IctFindingFileImporter::class)->import($this->workbook([
            'Worksheet' => [['NOMOR', 'FINDING_NO', 'AC', 'FINDING_DESCRIPTION'], [1, 'RAW-1', 'PK-RAW', 'raw']],
        ]), 'PI');
    }

    public function test_pi_document_columns_come_from_the_daily_report_not_the_file(): void
    {
        $this->nsrdi();

        $this->importPi($this->piRow([
            'DEFER' => 'nsrdi',
            'NO_DOC' => 'typed-by-hand',
            'STATUS DOC' => 'closed',
            'CLOSED DATE' => 46337,
            'STA' => 'dps',
        ]));

        $finding = IctFinding::firstOrFail();
        $this->assertSame('NSRDI', $finding->doc_source);
        $this->assertSame('NLA075509', $finding->no_doc);
        $this->assertSame('Open', $finding->doc_status);
        $this->assertSame('SUB', $finding->closed_sta);
        $this->assertSame('Closed', $finding->status, 'dokumen sudah terbit, temuan selesai walau dokumennya Open');
    }

    public function test_pi_closed_date_is_read_from_its_own_column(): void
    {
        $this->importPi($this->piRow(['STATUS' => 'CLOSED', 'CLOSED_DATE' => '2026-09-05', 'CLOSED DATE' => '2030-01-01']));

        $this->assertSame('2026-09-05', IctFinding::firstOrFail()->closed_date->toDateString());
    }

    public function test_reimporting_pi_updates_the_row_and_keeps_it_closed_once_it_has_a_document(): void
    {
        $this->nsrdi();
        $this->importPi($this->piRow());
        $this->importPi($this->piRow(['DUE_DATE' => '2026-12-31']));

        $finding = IctFinding::firstOrFail();
        $this->assertSame(1, IctFinding::count());
        $this->assertSame('Closed', $finding->status);
        $this->assertSame('2026-12-31', $finding->due_date->toDateString());
    }

    public function test_qaa_reads_every_target_sheet_without_a_date(): void
    {
        $stats = $this->importQaa([
            'TARGET SEP' => [
                ['SCHEDULE_TYPE', 'PROVIDER', 'A/C REG or STA', 'AREA_DEPT', 'NO_REC', 'FINDING_DESCRIPTION', 'STATUS'],
                ['Inspection', 'JT', 'PK-LER', 'CBM-JT', 17462, 'TABLE LOCK SEAT NUMBER 36B BROKEN', 'OPEN'],
                [null, null, null, null, null, null, null],
                ['QAA', 'JT', 'PK-LER', 'CBM-JT', null, 'NO RECORD NUMBER', 'OPEN'],
            ],
            'TARGET AUG' => [
                ['SCHEDULE_TYPE', 'PROVIDER', 'A/C REG or STA', 'AREA_DEPT', 'MONTH SUBMITTED', 'NO_REC', 'FINDING_DESCRIPTION', 'CORRECTIVE_ACTION', 'STATUS'],
                ['QAA', 'IU', 'PK-LHO', 'CBM-PAINTING', '07.JULY', 16776, 'NO STEP placard found broken', 'repaint NO STEP placard', 'CLOSED'],
                ['QAA', 'IU', 'PK-LHO', 'CBM-PAINTING', '07.JULY', 16777, 'Radome surface uneven', null, 'NEED VERIFIED'],
            ],
        ]);

        $this->assertSame(['TARGET SEP', 'TARGET AUG'], $stats['sheets']);
        $this->assertSame(3, $stats['imported']);
        $this->assertSame(1, $stats['skipped']);

        $open = IctFinding::where('no_rec', '17462')->firstOrFail();
        $this->assertSame('QAA', $open->category);
        $this->assertNull($open->date);
        $this->assertSame('INSPECTION', $open->schedule_type);
        $this->assertSame('Open', $open->status);

        $closed = IctFinding::where('no_rec', '16776')->firstOrFail();
        $this->assertSame('Closed', $closed->status);
        $this->assertSame('07.JULY', $closed->month_submitted);
        $this->assertSame('repaint NO STEP placard', $closed->remarks);

        $verifying = IctFinding::where('no_rec', '16777')->firstOrFail();
        $this->assertSame('Open', $verifying->status);
        $this->assertSame('NEED VERIFIED', $verifying->source_status);
    }

    public function test_qaa_document_in_corrective_action_closes_the_finding_while_the_document_stays_open(): void
    {
        $mddr = "MDDR NO : NLA084172 \nAC : PK-LQY \nDEFER_DATE : 2026-08-07 \nDEFECT : E0460415 \nITEM : 1 \nDEFECT_DESCRIPTION : REFF FINDING CBM-JT 16785 \nRESOLUTION_DESCRIPTION : \nDEFER : NOPARTS \nSTATION : UPG \nINTERVAL : 90 \nSTATUS : OPEN\"";

        $stats = $this->importQaa(['TARGET AUG' => [
            ['SCHEDULE_TYPE', 'PROVIDER', 'A/C REG or STA', 'AREA_DEPT', 'MONTH SUBMITTED', 'NO_REC', 'FINDING_DESCRIPTION', 'CORRECTIVE_ACTION', 'STATUS'],
            ['INSPECTION', 'JT', 'PK-LQY', 'CBM-JT', '07.JULY', 16785, 'Overhead stowage placards not installed', $mddr, 'NEED VERIFIED'],
            ['QAA', 'IW', 'PK-WGA', 'CBM-PAINTING', '07.JULY', 16790, 'Spinner engine 2 paint peel', 'CML : C026564IW PERFORM REPAINTING SPINNER C/O.', 'CLOSED'],
        ]]);

        $this->assertSame(2, $stats['from_file']);

        $finding = IctFinding::where('no_rec', '16785')->firstOrFail();
        $this->assertSame('Closed', $finding->status);
        $this->assertSame('NSRDI', $finding->doc_source);
        $this->assertSame('NLA084172', $finding->no_doc);
        $this->assertSame('Open', $finding->doc_status);
        $this->assertSame('UPG', $finding->closed_sta);
        $this->assertSame('NOPARTS', $finding->defer);
        $this->assertSame('2026-08-07', $finding->closed_date->toDateString());

        $cml = IctFinding::where('no_rec', '16790')->firstOrFail();
        $this->assertSame('CML', $cml->doc_source);
        $this->assertSame('C026564IW', $cml->no_doc);
        $this->assertSame('Closed', $cml->doc_status);
    }

    public function test_document_that_refers_to_the_record_number_matches_even_with_different_text(): void
    {
        $this->nsrdi([
            'nsrdi_number' => 'NLA084999',
            'aircraft_registration' => 'PK-LER',
            'description' => 'REFF FINDING CBM-JT 17462 TEMPORARY INSTALL DONE',
        ]);

        $this->importQaa(['TARGET SEP' => [
            ['SCHEDULE_TYPE', 'PROVIDER', 'A/C REG or STA', 'AREA_DEPT', 'NO_REC', 'FINDING_DESCRIPTION', 'STATUS'],
            ['QAA', 'JT', 'PK-LER', 'CBM-JT', 17462, 'Table lock seat 36B broken', 'OPEN'],
        ]]);

        $finding = IctFinding::firstOrFail();
        $this->assertSame('NLA084999', $finding->no_doc);
        $this->assertSame('Closed', $finding->status);
    }

    public function test_same_record_number_on_another_aircraft_does_not_match(): void
    {
        $this->nsrdi([
            'aircraft_registration' => 'PK-XXX',
            'description' => 'REFF FINDING CBM-JT 17462 TEMPORARY INSTALL DONE',
        ]);

        $this->importQaa(['TARGET SEP' => [
            ['SCHEDULE_TYPE', 'PROVIDER', 'A/C REG or STA', 'AREA_DEPT', 'NO_REC', 'FINDING_DESCRIPTION', 'STATUS'],
            ['QAA', 'JT', 'PK-LER', 'CBM-JT', 17462, 'Table lock seat 36B broken', 'OPEN'],
        ]]);

        $this->assertNull(IctFinding::firstOrFail()->no_doc);
    }

    public function test_wo_matches_only_when_no_cml_or_nsrdi_does(): void
    {
        $wo = WoLog::forceCreate([
            'wo_number' => '1752698',
            'aircraft_registration' => 'PK-LOP',
            'description' => 'PLACARD DILARANG JONGKOK AT TOILET COVER BAD CONDITION',
            'status' => 'Open',
            'date' => '2026-09-02',
            'act_station' => 'CGK',
        ]);
        DB::table('wo_logs')->where('id', $wo->id)->update(['status' => 'Open']);

        $this->importPi($this->piRow());
        $finding = IctFinding::firstOrFail();
        $this->assertSame('WO', $finding->doc_source);
        $this->assertSame('1752698', $finding->no_doc);
        $this->assertSame('Closed', $finding->status);
        $this->assertTrue($finding->isPhysicallyOpenOnAircraft());

        DB::table('wo_logs')->where('id', $wo->id)->update(['status' => 'Closed', 'close_date' => '2026-09-03']);
        app(IctFindingMatcher::class)->run();
        $this->assertSame('Closed', $finding->fresh()->doc_status);
        $this->assertFalse($finding->fresh()->isPhysicallyOpenOnAircraft());
    }

    public function test_short_wo_description_is_not_used_for_matching(): void
    {
        WoLog::forceCreate(['wo_number' => '1', 'aircraft_registration' => 'PK-LOP', 'description' => 'TOILET COVER BAD', 'status' => 'Open', 'date' => '2026-09-02']);

        $this->importPi($this->piRow());

        $this->assertNull(IctFinding::firstOrFail()->no_doc);
    }

    public function test_finding_without_aircraft_is_not_matched_to_documents_without_aircraft(): void
    {
        NsrdiLog::forceCreate(['nsrdi_number' => 'NLA1', 'aircraft_registration' => '', 'description' => 'PLACARD DILARANG JONGKOK AT TOILET COVER BAD CONDITION', 'status' => 'Open']);

        $this->importPi($this->piRow(['AC' => null]));

        $this->assertNull(IctFinding::firstOrFail()->no_doc);
    }

    public function test_area_name_wins_over_the_letter_in_front(): void
    {
        $this->assertSame('CABIN', (new IctFinding(['scope' => 'D. CABIN AREA']))->resolveAcscArea());
        $this->assertSame('LAVATORIES', (new IctFinding(['scope' => 'E. LAVATORY AREA']))->resolveAcscArea());
        $this->assertSame('EXTERIOR', (new IctFinding(['scope' => 'A. Housing and Facility']))->resolveAcscArea());
    }

    public function test_qaa_is_compared_with_our_team_findings_on_the_same_aircraft(): void
    {
        $this->importPi($this->piRow());
        $this->importQaa(['TARGET SEP' => [
            ['SCHEDULE_TYPE', 'PROVIDER', 'A/C REG or STA', 'AREA_DEPT', 'NO_REC', 'FINDING_DESCRIPTION', 'STATUS'],
            ['QAA', 'JT', 'PK-LOP', 'CBM-JT', 1, 'PLACARD DILARANG JONGKOK AT TOILET COVER BAD CONDITION', 'OPEN'],
            ['QAA', 'JT', 'PK-LOP', 'CBM-JT', 2, 'WINDOW SHADE ROW 12 STUCK', 'OPEN'],
            ['QAA', 'JT', 'PK-ZZZ', 'CBM-JT', 3, 'PLACARD DILARANG JONGKOK AT TOILET COVER BAD CONDITION', 'OPEN'],
        ]]);

        $pi = IctFinding::where('category', 'PI')->firstOrFail();
        $same = IctFinding::where('no_rec', '1')->firstOrFail();
        $this->assertSame($pi->id, $same->own_finding_id);
        $this->assertNull($same->own_finding_lead_days, 'file QAA tidak punya tanggal, jadi selisih hari tidak diklaim');
        $this->assertNull(IctFinding::where('no_rec', '2')->value('own_finding_id'));
        $this->assertNull(IctFinding::where('no_rec', '3')->value('own_finding_id'), 'pesawat lain tidak dibandingkan');

        $summary = app(QaaOverlapService::class)->summary();
        $this->assertSame(3, $summary['total']);
        $this->assertSame(1, $summary['also_found']);
        $this->assertNull($summary['average_lead_days']);
        $this->assertSame(['PK-ZZZ'], $summary['not_audited']);
    }

    public function test_days_earlier_is_counted_when_the_qaa_finding_has_a_date(): void
    {
        $this->importPi($this->piRow());
        $qaa = IctFinding::create([
            'category' => 'QAA',
            'no_finding' => 'QAA-1',
            'date' => '2026-09-13',
            'aircraft_registration' => 'PK-LOP',
            'defect_description' => 'PLACARD DILARANG JONGKOK AT TOILET COVER BAD CONDITION',
        ]);

        app(QaaOverlapService::class)->run();

        $this->assertSame(12, $qaa->fresh()->own_finding_lead_days);
        $this->assertSame(12.0, app(QaaOverlapService::class)->summary()['average_lead_days']);
    }

    public function test_qaa_comparison_includes_self_audit_and_clears_when_the_audit_is_deleted(): void
    {
        $qaa = IctFinding::create([
            'category' => 'QAA',
            'no_finding' => 'QAA-1',
            'aircraft_registration' => 'PK-SAU',
            'defect_description' => 'WASTAFEL MAMPET DI LAV AFT',
        ]);

        $service = app(SelfAuditService::class);
        $evaluated = [];
        foreach (SelfAuditService::getMasterChecklist() as $item) {
            $evaluated[] = array_merge($item, ['implementation' => $item['category_code'] === 'D' && $item['item_no'] === 3 ? 'UN' : 'SAT']);
        }
        $audit = $service->storeAudit(['no_rec' => '1', 'plan_date' => '2026-11-05', 'ac_reg' => 'PK-SAU', 'station' => 'DPS'], $evaluated, [
            'D_3' => ['defect_description' => 'WASTAFEL MAMPET DI LAV AFT'],
        ]);

        $this->assertNotNull($qaa->fresh()->own_finding_id);

        $service->deleteAudit($audit->id);

        $this->assertNull($qaa->fresh()->own_finding_id);
    }

    private function manager(): User
    {
        $this->seed(RegistryPermissionSeeder::class);
        $user = User::factory()->create(['is_default_password' => false, 'status' => 'active']);
        $user->assignRole(RoleHelper::MANAGER);

        return $user;
    }

    public function test_pi_and_qaa_tabs_show_the_excel_columns(): void
    {
        $this->nsrdi();
        $this->importPi($this->piRow());
        $this->importQaa(['TARGET AUG' => [
            ['SCHEDULE_TYPE', 'PROVIDER', 'A/C REG or STA', 'AREA_DEPT', 'MONTH SUBMITTED', 'NO_REC', 'FINDING_DESCRIPTION', 'CORRECTIVE_ACTION', 'STATUS'],
            ['QAA', 'IU', 'PK-LOP', 'CBM-PAINTING', '07.JULY', 16776, 'PLACARD DILARANG JONGKOK AT TOILET COVER BAD CONDITION', 'done', 'OPEN'],
        ]]);

        Livewire::actingAs($this->manager())
            ->test(IctFindings::class)
            ->call('setCategory', 'PI')
            ->assertSee('PERFORM_DATE')
            ->assertSee('JT-CBM-CGK-260901')
            ->assertSee('NSRDI')
            ->assertSee('NLA075509')
            ->assertSee('STATUS DOC')
            ->call('setCategory', 'QAA')
            ->assertSee('MONTH SUBMITTED')
            ->assertSee('07.JULY')
            ->assertSee('Also Found by Our Team')
            ->assertSee('18594')
            ->assertDontSee('PERFORM_DATE');
    }

    public function test_qaa_filter_shows_findings_our_team_also_found(): void
    {
        IctFinding::create(['category' => 'PI', 'no_finding' => 'P1', 'date' => '2026-09-01', 'aircraft_registration' => 'PK-A', 'defect_description' => 'CARPET ROW 12 DIRTY AND TORN']);
        IctFinding::create(['category' => 'QAA', 'no_finding' => 'Q-SAME', 'aircraft_registration' => 'PK-A', 'defect_description' => 'CARPET ROW 12 DIRTY AND TORN']);
        IctFinding::create(['category' => 'QAA', 'no_finding' => 'Q-OTHER', 'aircraft_registration' => 'PK-A', 'defect_description' => 'WINDOW SHADE STUCK']);
        app(QaaOverlapService::class)->run();

        Livewire::actingAs($this->manager())
            ->test(IctFindings::class)
            ->call('setCategory', 'QAA')
            ->set('ownFindingFilter', 'found')
            ->assertSee('Q-SAME')
            ->assertDontSee('Q-OTHER');
    }

    public function test_sync_button_runs_without_error(): void
    {
        $this->nsrdi();
        $this->importPi($this->piRow(['AC' => 'PK-OTHER']));

        Livewire::actingAs($this->manager())
            ->test(IctFindings::class)
            ->call('matchDocuments')
            ->assertDispatched('notify');
    }

    public function test_export_follows_the_excel_columns_per_tab(): void
    {
        $this->nsrdi();
        $this->importPi($this->piRow());

        $detail = (new IctFindingExport('', '', '', 'PI'))->sheets()[1];
        $this->assertSame(self::PI_HEADERS, $detail->headings());
        $row = array_combine(self::PI_HEADERS, array_values((array) $detail->collection()->first()));
        $this->assertSame('NSRDI', $row['DEFER']);
        $this->assertSame('NLA075509', $row['NO_DOC']);
        $this->assertSame('Open', $row['STATUS DOC']);
        $this->assertSame('SUB', $row['STA']);

        $qaaHeadings = (new IctFindingExport('', '', '', 'QAA'))->sheets()[1]->headings();
        $this->assertContains('A/C REG or STA', $qaaHeadings);
        $this->assertContains('ALSO FOUND BY OUR TEAM', $qaaHeadings);
    }

    public function test_self_audit_page_has_import_and_no_shift_or_auditee_contact(): void
    {
        $this->nsrdi();
        $path = $this->workbook(['Sheet1' => [self::PI_HEADERS, $this->piRow()]]);
        $user = $this->manager();

        Livewire::actingAs($user)
            ->test(SelfAudit::class)
            ->assertSee('Import ICT PI')
            ->assertDontSee('All Shifts')
            ->assertDontSee('Auditee Contact')
            ->set('importFile', UploadedFile::fake()->createWithContent('ICT FINDINGS PI.xlsx', file_get_contents($path)))
            ->call('importPi')
            ->assertHasNoErrors()
            ->assertSet('showImportModal', false);

        $this->assertSame('PI', IctFinding::firstOrFail()->category);
    }
}

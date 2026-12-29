<?php

namespace Tests\Feature;

use App\Exports\IctFindingExport;
use App\Helpers\RoleHelper;
use App\Imports\IctFindingImport;
use App\Livewire\Dashboard;
use App\Livewire\Modules\IctFinding\Index as IctIndex;
use App\Livewire\Modules\IctFindingQaa\Index as QaaIndex;
use App\Models\CmlLog;
use App\Models\IctFinding;
use App\Models\NsrdiLog;
use App\Models\User;
use App\Services\Ict\IctFindingMatcher;
use Database\Seeders\RegistryPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Maatwebsite\Excel\Facades\Excel;
use Tests\TestCase;

class IctFindingInspectionTest extends TestCase
{
    use RefreshDatabase;

    private function finding(array $attributes = []): IctFinding
    {
        return IctFinding::create($attributes + [
            'date' => '2026-10-30',
            'no_finding' => 'F-001',
            'aircraft_registration' => 'PK-LQP',
            'defect_description' => 'SEAT BELT 12A FRAYED',
            'status' => 'Open',
        ]);
    }

    private function nsrdi(array $attributes = []): NsrdiLog
    {
        $log = NsrdiLog::withoutEvents(fn () => NsrdiLog::forceCreate($attributes + [
            'nsrdi_number' => 'NLA075509',
            'aircraft_registration' => 'PKLQP',
            'description' => 'SEAT BELT 12A FRAYED FOUND',
            'status' => 'Open',
            'report_date' => '2026-10-31',
            'act_station' => 'CGK',
            'defer' => 'WAITING PERFORM',
        ]));

        // NSRDI tanpa dja_id otomatis Closed saat disimpan; di sini statusnya dipaksa sesuai kebutuhan tes
        DB::table('nsrdi_logs')->where('id', $log->id)->update(['status' => $attributes['status'] ?? 'Open']);

        return $log->refresh();
    }

    private function cml(array $attributes = []): CmlLog
    {
        return CmlLog::forceCreate($attributes + [
            'no_doc' => 'C028776',
            'aircraft_registration' => 'PK-LQP',
            'description' => 'SEAT BELT 12A FRAYED',
            'status' => 'Open',
            'date' => '2026-10-31',
            'station' => 'BDJ',
            'doc_type' => 'CML',
        ]);
    }

    public function test_finding_is_closed_when_an_nsrdi_with_the_same_description_exists(): void
    {
        $finding = $this->finding();
        $this->nsrdi();

        $stats = app(IctFindingMatcher::class)->run();

        $finding->refresh();
        $this->assertSame(1, $stats['matched']);
        $this->assertSame('Closed', $finding->status);
        $this->assertSame('NLA075509', $finding->no_doc);
        $this->assertSame('NSRDI', $finding->doc_source);
        $this->assertSame('Open', $finding->doc_status, 'status dokumen tetap apa adanya');
        $this->assertSame('CGK', $finding->closed_sta);
        $this->assertSame('WAITING PERFORM', $finding->defer);
        $this->assertSame('2026-10-31', $finding->closed_date->toDateString(), 'tanggal tutup = tanggal dokumen terbit');
    }

    public function test_cml_match_fills_the_document_but_leaves_defer_empty(): void
    {
        $finding = $this->finding();
        $this->cml(['status' => 'Closed']);

        app(IctFindingMatcher::class)->run();

        $finding->refresh();
        $this->assertSame('C028776', $finding->no_doc);
        $this->assertSame('CML', $finding->doc_source);
        $this->assertSame('Closed', $finding->doc_status);
        $this->assertSame('2026-10-31', $finding->closed_date_doc->toDateString());
        $this->assertSame('BDJ', $finding->closed_sta);
        $this->assertNull($finding->defer);
    }

    public function test_document_of_another_aircraft_is_ignored(): void
    {
        $finding = $this->finding();
        $this->nsrdi(['aircraft_registration' => 'PK-XXX']);

        app(IctFindingMatcher::class)->run();

        $this->assertSame('Open', $finding->fresh()->status);
        $this->assertNull($finding->fresh()->no_doc);
    }

    public function test_document_issued_well_before_the_finding_is_ignored(): void
    {
        $finding = $this->finding();
        $this->nsrdi(['report_date' => '2026-10-20']);

        app(IctFindingMatcher::class)->run();

        $this->assertNull($finding->fresh()->no_doc);
    }

    public function test_a_similar_but_not_close_enough_document_is_only_a_hint(): void
    {
        config(['ict.match_threshold' => 95, 'ict.hint_threshold' => 50]);
        $finding = $this->finding();
        $this->nsrdi(['description' => 'SEAT BELT 12A TORN']);

        $stats = app(IctFindingMatcher::class)->run();

        $finding->refresh();
        $this->assertSame(0, $stats['matched']);
        $this->assertSame(1, $stats['hinted']);
        $this->assertSame('Open', $finding->status);
        $this->assertNull($finding->no_doc);
        $this->assertStringStartsWith('NSRDI NLA075509 (', $finding->match_hint);
    }

    public function test_finding_already_closed_in_the_file_keeps_its_closed_date(): void
    {
        $finding = $this->finding(['status' => 'Closed', 'closed_date' => '2026-10-28']);
        $this->nsrdi();

        app(IctFindingMatcher::class)->run();

        $finding->refresh();
        $this->assertSame('NLA075509', $finding->no_doc);
        $this->assertSame('2026-10-28', $finding->closed_date->toDateString());
    }

    public function test_document_info_is_refreshed_when_the_document_closes_later(): void
    {
        $finding = $this->finding();
        $nsrdi = $this->nsrdi();
        app(IctFindingMatcher::class)->run();

        NsrdiLog::withoutEvents(function () use ($nsrdi): void {
            $nsrdi->forceFill(['status' => 'Closed', 'close_date' => '2026-11-02', 'act_station' => 'SUB'])->save();
        });
        $stats = app(IctFindingMatcher::class)->run();

        $finding->refresh();
        $this->assertSame(1, $stats['refreshed']);
        $this->assertSame('Closed', $finding->doc_status);
        $this->assertSame('2026-11-02', $finding->closed_date_doc->toDateString());
        $this->assertSame('SUB', $finding->closed_sta);
    }

    public function test_command_runs_the_matcher(): void
    {
        $this->finding();
        $this->nsrdi();

        $this->artisan('ict:match-findings')->expectsOutputToContain('Cocok baru: 1')->assertSuccessful();
    }

    private function csv(array $rows): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('inspection.csv', implode("\n", $rows));
    }

    public function test_inspection_export_is_read_by_header_name_in_any_column_order(): void
    {
        $file = $this->csv([
            'STATUS,EXTRA_COLUMN,FINDING_DESCRIPTION,AC,FINDING_NO,DATE_FINDING,PROVIDER,STATION,AREA_DEPT,DUE_DATE,NOMOR,INSPECTOR_NAME',
            'CLOSED,abaikan,SEAT BELT 12A FRAYED,PK-LQP,INS-01,30/10/2026,LION AIR,CGK,CABIN,15/11/2026,123,Deni',
            'Open,abaikan,CARPET DIRTY,PK-LQQ,INS-02,31/10/2026,BATIK AIR,BDJ,GALLEY,,124,Dina',
        ]);

        $import = new IctFindingImport;
        Excel::import($import, $file);

        $this->assertSame(2, $import->imported);
        $first = IctFinding::where('no_finding', 'INS-01')->firstOrFail();
        $this->assertSame('PK-LQP', $first->aircraft_registration);
        $this->assertSame('2026-10-30', $first->date);
        $this->assertSame('Closed', $first->status);
        $this->assertSame('2026-11-15', $first->due_date->toDateString());
        $this->assertSame('123', $first->nomor);
        $this->assertSame('LION AIR', $first->provider);
        $this->assertSame('Deni', $first->inspector_name);
        $this->assertSame('Open', IctFinding::where('no_finding', 'INS-02')->value('status'));
    }

    public function test_rows_without_finding_number_or_date_are_skipped(): void
    {
        $file = $this->csv([
            'FINDING_NO,DATE_FINDING,AC,FINDING_DESCRIPTION',
            ',30/10/2026,PK-LQP,tanpa nomor',
            'INS-09,,PK-LQP,tanpa tanggal',
            'INS-10,30/10/2026,PK-LQP,lengkap',
        ]);

        $import = new IctFindingImport;
        Excel::import($import, $file);

        $this->assertSame(1, $import->imported);
        $this->assertSame(2, $import->skipped);
        $this->assertSame(1, IctFinding::count());
    }

    public function test_reimport_with_open_status_does_not_reopen_a_finding_that_already_has_a_document(): void
    {
        $header = 'FINDING_NO,DATE_FINDING,AC,FINDING_DESCRIPTION,STATUS';
        $row = 'INS-01,30/10/2026,PK-LQP,SEAT BELT 12A FRAYED,Open';

        Excel::import(new IctFindingImport, $this->csv([$header, $row]));
        $this->nsrdi();
        app(IctFindingMatcher::class)->run();
        $this->assertSame('Closed', IctFinding::firstOrFail()->status);

        Excel::import(new IctFindingImport, $this->csv([$header, $row]));

        $finding = IctFinding::firstOrFail();
        $this->assertSame(1, IctFinding::count());
        $this->assertSame('Closed', $finding->status);
        $this->assertSame('NLA075509', $finding->no_doc);
        $this->assertSame('2026-10-31', $finding->closed_date->toDateString());
    }

    public function test_old_file_format_still_imports(): void
    {
        $file = $this->csv([
            'date,no_finding,operator,aircraft_registration,defect_description,remarks,status',
            '2026-10-30,ICT-1,Wings Air,PK-WGI,Lavatory faucet,catatan,Closed',
        ]);

        Excel::import(new IctFindingImport, $file);

        $finding = IctFinding::firstOrFail();
        $this->assertSame('Wings Air', $finding->operator);
        $this->assertSame('catatan', $finding->remarks);
        $this->assertSame('Closed', $finding->status);
    }

    private function authorizedUser(): User
    {
        $this->seed(RegistryPermissionSeeder::class);
        $user = User::factory()->create(['is_default_password' => false, 'status' => 'active']);
        $user->assignRole(RoleHelper::SUPER_ADMIN);

        return $user;
    }

    public function test_importing_through_the_page_matches_documents_and_reports_it(): void
    {
        $this->nsrdi();
        $file = $this->csv([
            'FINDING_NO,DATE_FINDING,AC,FINDING_DESCRIPTION,STATUS',
            'INS-01,30/10/2026,PK-LQP,SEAT BELT 12A FRAYED,Open',
            ',30/10/2026,PK-LQP,tanpa nomor,Open',
        ]);

        Livewire::actingAs($this->authorizedUser())
            ->test(IctIndex::class)
            ->set('file', $file)
            ->call('import')
            ->assertHasNoErrors()
            ->assertDispatched('notify', fn (string $event, array $params) => str_contains($params[0]['message'] ?? $params['message'] ?? '', '1 cocok'));

        $this->assertSame('Closed', IctFinding::where('no_finding', 'INS-01')->value('status'));
    }

    public function test_importing_a_file_without_the_needed_columns_shows_an_error(): void
    {
        $file = $this->csv(['FOO,BAR', '1,2']);

        Livewire::actingAs($this->authorizedUser())
            ->test(IctIndex::class)
            ->set('file', $file)
            ->call('import')
            ->assertDispatched('notify', fn (string $event, array $params) => ($params[0]['icon'] ?? $params['icon'] ?? '') === 'error');

        $this->assertSame(0, IctFinding::count());
    }

    public function test_qaa_and_pi_pages_show_only_their_own_findings(): void
    {
        $this->finding(['no_finding' => 'PI-ONLY']);
        $this->finding(['no_finding' => 'QAA-ONLY', 'category' => 'QAA']);
        $user = $this->authorizedUser();

        Livewire::actingAs($user)->test(IctIndex::class)
            ->assertSee('ICT Findings (PI)')
            ->assertSee('PI-ONLY')
            ->assertDontSee('QAA-ONLY');

        Livewire::actingAs($user)->test(QaaIndex::class)
            ->assertSee('ICT Findings (QAA)')
            ->assertSee('QAA-ONLY')
            ->assertDontSee('PI-ONLY');
    }

    public function test_importing_on_the_qaa_page_saves_findings_as_qaa_and_leaves_pi_alone(): void
    {
        $pi = $this->finding(['no_finding' => 'INS-01', 'defect_description' => 'ASLI PI']);
        $file = $this->csv([
            'FINDING_NO,DATE_FINDING,AC,FINDING_DESCRIPTION,STATUS',
            'INS-01,30/10/2026,PK-LQP,ISI QAA,Open',
        ]);

        Livewire::actingAs($this->authorizedUser())
            ->test(QaaIndex::class)
            ->set('file', $file)
            ->call('import');

        $this->assertSame(2, IctFinding::count());
        $this->assertSame('ASLI PI', $pi->fresh()->defect_description);
        $this->assertSame('ISI QAA', IctFinding::where('category', 'QAA')->value('defect_description'));
    }

    public function test_a_finding_of_the_other_page_cannot_be_edited(): void
    {
        $qaa = $this->finding(['category' => 'QAA']);

        Livewire::actingAs($this->authorizedUser())
            ->test(IctIndex::class)
            ->call('editFinding', $qaa->id)
            ->assertSet('showEditModal', false);
    }

    public function test_excel_export_can_be_limited_to_one_category(): void
    {
        $this->finding(['no_finding' => 'PI-ONLY']);
        $this->finding(['no_finding' => 'QAA-ONLY', 'category' => 'QAA']);

        $rows = (new IctFindingExport('', '', '', 'QAA'))->sheets()[1]->collection();

        $this->assertCount(1, $rows);
        $this->assertContains('QAA-ONLY', $rows->first());
    }

    private function dashboardUser(): User
    {
        $this->seed(RegistryPermissionSeeder::class);
        $user = User::factory()->create(['is_default_password' => false, 'status' => 'active']);
        $user->assignRole(RoleHelper::MANAGER);

        return $user;
    }

    public function test_dashboard_summarises_pi_and_qaa_separately(): void
    {
        $this->finding(['no_finding' => 'PI-1', 'status' => 'Closed', 'no_doc' => 'NLA1', 'doc_status' => 'Open']);
        $this->finding(['no_finding' => 'PI-2', 'status' => 'Closed', 'no_doc' => 'C1', 'doc_status' => 'Closed']);
        $this->finding(['no_finding' => 'PI-3', 'due_date' => now()->subDay()->toDateString()]);
        $this->finding(['no_finding' => 'PI-4', 'due_date' => now()->addDays(5)->toDateString()]);
        $this->finding(['no_finding' => 'QAA-1', 'category' => 'QAA']);

        $component = Livewire::actingAs($this->dashboardUser())->test(Dashboard::class);
        $summary = $component->viewData('ictSummary');

        $this->assertSame(
            ['total' => 4, 'open' => 2, 'closed' => 2, 'closed_percent' => 50, 'with_doc' => 2, 'doc_open' => 1, 'overdue' => 1],
            collect($summary['PI'])->only(['total', 'open', 'closed', 'closed_percent', 'with_doc', 'doc_open', 'overdue'])->all()
        );
        $this->assertSame(1, $summary['QAA']['total']);
        $this->assertSame(0, $summary['QAA']['closed_percent']);

        $component->assertSee('Ringkasan ICT Findings')->assertSee('ICT PI')->assertSee('ICT QAA')->assertSee('Lewat due date: 1');
    }

    public function test_dashboard_summary_handles_a_category_without_findings(): void
    {
        $this->finding();

        Livewire::actingAs($this->dashboardUser())
            ->test(Dashboard::class)
            ->assertSee('Belum ada temuan. Import file export inspeksi di halaman ICT QAA.');
    }

    public function test_the_old_tbd_address_redirects_to_qaa(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/modules/ict/tbd')
            ->assertRedirect('/modules/inspection/ict-findings?cat=QAA');

        $this->assertSame(url('/modules/ict/qaa'), route('modules.ict-qaa'));
    }

    public function test_match_button_runs_the_matcher(): void
    {
        $finding = $this->finding();
        $this->nsrdi();

        Livewire::actingAs($this->authorizedUser())
            ->test(IctIndex::class)
            ->call('matchDocuments')
            ->assertDispatched('notify');

        $this->assertSame('NLA075509', $finding->fresh()->no_doc);
    }

    public function test_page_shows_the_document_columns(): void
    {
        $this->finding(['no_doc' => 'NLA075509', 'doc_source' => 'NSRDI', 'doc_status' => 'Open', 'closed_sta' => 'CGK', 'defer' => 'INVESTIGATE', 'status' => 'Closed']);

        Livewire::actingAs($this->authorizedUser())
            ->test(IctIndex::class)
            ->assertSee('NO DOC')
            ->assertSee('CLOSED STA')
            ->assertSee('NLA075509')
            ->assertSee('INVESTIGATE');
    }

    public function test_excel_detail_sheet_uses_the_requested_column_order(): void
    {
        $this->finding(['no_doc' => 'NLA075509', 'doc_source' => 'NSRDI', 'doc_status' => 'Open', 'closed_sta' => 'CGK', 'defer' => 'INVESTIGATE', 'status' => 'Closed', 'closed_date' => '2026-10-31', 'provider' => 'LION AIR']);

        $sheets = (new IctFindingExport)->sheets();
        $detail = $sheets[1];
        $headings = $detail->headings();
        $row = $detail->collection()->first();

        $this->assertSame(['NOMOR', 'PERIODE', 'PERFORM_DATE', 'SCHEDULE_TYPE', 'PROVIDER', 'AC', 'STATION'], array_slice($headings, 0, 7));
        $this->assertSame(['DEFER', 'DOC STATUS', 'CLOSED_DATE_DOC', 'NO_DOC', 'CLOSED STA'], array_slice($headings, 18, 5));
        $this->assertSame(count($headings), count($row));
        $this->assertSame('NLA075509', $row[array_search('NO_DOC', $headings, true)]);
        $this->assertSame('PK-LQP', $row[array_search('AC', $headings, true)]);
        $this->assertSame('2026-10-30', $row[array_search('DATE_FINDING', $headings, true)]);
    }
}

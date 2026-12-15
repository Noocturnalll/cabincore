<?php

namespace Tests\Feature;

use App\Helpers\RoleHelper;
use App\Imports\DjaSheetImport;
use App\Livewire\Modules\DailyJobAssigment\Index as DjaPage;
use App\Livewire\Modules\NsrdiLog\Index as NsrdiPage;
use App\Livewire\Modules\WoLog\Index as WoPage;
use App\Models\DailyJobAssignment;
use App\Models\DjaDescriptionFilter;
use App\Models\DjaSyncReview;
use App\Models\NsrdiLog;
use App\Models\SheetSyncLog;
use App\Models\SyncSetting;
use App\Models\User;
use App\Models\WoLog;
use App\Services\Dja\DjaPersister;
use App\Services\GoogleSheetsReader;
use App\Services\GoogleSheetsSyncService;
use Google\Service\Sheets;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Mockery;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DjaPipelineTest extends TestCase
{
    use RefreshDatabase;

    private const SHEET = '1PipelineSheetAbCdEfGhIjKlMnOpQrStUv';

    /** Real-looking WO header: NO, WG, AC REG, TASK ID, CATEGORY, DESCRIPTION, ATA, ... PLAN STA at 10, STATUS at 13 */
    private const WO_HEADER = ['NO', 'WG', 'AC REG', 'TASK ID', 'CATEGORY', 'DESCRIPTION', 'ATA', 'MAN HOUR', 'OPERATOR', 'TYPE', 'PLAN STA', 'REMARKS PPC TO LM', 'ACT STA', 'STATUS', 'CODE REASON', 'REASON OPEN'];

    private const NSRDI_HEADER = ['NO', 'WG', 'AC REG', 'TASK ID', 'DESCRIPTION', 'CATEGORY', 'REPORT DATE', 'DUE DATE', 'PART NUMBER', 'PART DESCRIPTION', 'DEFER', 'AOC', 'TYPE', 'PLAN STA', 'REMARKS', 'STATUS', 'CLOSE DATE'];

    private function woRow(string $task, string $desc, string $ata = '', string $station = 'KNO', string $reg = 'PK-GQA'): array
    {
        return ['1', 'CABIN', $reg, $task, 'CBM', $desc, $ata, '2', 'Budi', 'ROUTINE', $station, 'note', '', '', '', ''];
    }

    private function fakeSheets(array $tabs): void
    {
        $reader = Mockery::mock(GoogleSheetsReader::class)->makePartial();
        $reader->shouldReceive('isReady')->andReturn(true);
        $reader->shouldReceive('service')->andReturn(Mockery::mock(Sheets::class));
        $reader->shouldReceive('tabTitles')->andReturn(array_keys($tabs));
        $reader->shouldReceive('values')->andReturnUsing(fn (string $id, string $tab) => $tabs[$tab] ?? []);
        $this->app->instance(GoogleSheetsReader::class, $reader);
    }

    private function sync(): array
    {
        return app(GoogleSheetsSyncService::class)->syncDja(self::SHEET);
    }

    private function admin(): User
    {
        Role::findOrCreate(RoleHelper::SUPER_ADMIN, 'web');
        $user = User::factory()->create(['is_default_password' => false, 'status' => 'active']);
        $user->assignRole(RoleHelper::SUPER_ADMIN);

        return $user;
    }

    // ── Classification & the review queue ────────────────────────────────

    public function test_rows_are_accepted_parked_or_rejected_and_nothing_disappears(): void
    {
        DjaDescriptionFilter::register('wo', 'Replace seat cover');

        $this->fakeSheets(['DJA' => [
            self::WO_HEADER,
            $this->woRow('WO-1', 'Replace seat cover', '25-21'),         // Quick Filter accept
            $this->woRow('WO-2', 'Cabin carpet worn out'),                // Unfiltered -> queue
            $this->woRow('WO-3', 'Replace fuel boost pump', '28-10'),     // Unfiltered -> queue
            $this->woRow('WO-4', 'Seat track near engine', ''),           // Unfiltered -> queue
            $this->woRow('WO-5', 'Seat belt check', '72-00'),             // Unfiltered -> queue
        ]]);

        $result = $this->sync();

        $this->assertTrue($result['success']);
        $this->assertSame(['WO-1'], DailyJobAssignment::pluck('task_id')->all());
        $this->assertSame(1, $result['stats']['created']);
        $this->assertSame(4, $result['stats']['review']);
        $this->assertSame(0, $result['stats']['rejected']);
        $this->assertStringContainsString('4 baris perlu review', $result['message']);

        $this->assertSame(4, DjaSyncReview::count(), 'Every non-accepted row stays visible.');
        $this->assertSame('dja.unfiltered', DjaSyncReview::where('task_id', 'WO-4')->value('rule'));
        $this->assertSame('dja.unfiltered', DjaSyncReview::where('task_id', 'WO-5')->value('rule'));
    }

    public function test_a_person_can_accept_a_parked_row_and_it_is_remembered(): void
    {
        $this->fakeSheets(['DJA' => [self::WO_HEADER, $this->woRow('WO-2', 'Cabin carpet worn out')]]);
        $this->sync();
        $review = DjaSyncReview::firstWhere('task_id', 'WO-2');
        $this->assertSame('review', $review->bucket);

        Livewire::actingAs($this->admin())->test(DjaPage::class)
            ->call('setTab', 'review')
            ->call('acceptReview', $review->id);

        $this->assertSame('WO-2', DailyJobAssignment::firstOrFail()->task_id);
        $this->assertSame(1, WoLog::count());
        $this->assertSame('accepted', $review->fresh()->decision);

        // Next sync keeps it (even though the rules would still only say "review") and does not duplicate it
        $result = $this->sync();
        $this->assertSame(1, DailyJobAssignment::count());
        $this->assertSame(1, $result['stats']['manual_accepted']);
        $this->assertSame(0, $result['removed'], 'A manually accepted task must not be treated as a ghost.');
    }

    public function test_a_rejected_row_is_not_asked_again(): void
    {
        $this->fakeSheets(['DJA' => [self::WO_HEADER, $this->woRow('WO-2', 'Cabin carpet worn out')]]);
        $this->sync();
        $review = DjaSyncReview::firstOrFail();

        Livewire::actingAs($this->admin())->test(DjaPage::class)->call('rejectReview', $review->id);

        $result = $this->sync();
        $this->assertSame(0, DailyJobAssignment::count());
        $this->assertSame(1, $result['stats']['manual_rejected']);
        $this->assertSame(0, $result['stats']['review']);
    }

    public function test_only_planners_can_decide_reviews(): void
    {
        $this->fakeSheets(['DJA' => [self::WO_HEADER, $this->woRow('WO-2', 'Cabin carpet worn out')]]);
        $this->sync();

        Role::findOrCreate(RoleHelper::PIC_CABIN, 'web');
        $pic = User::factory()->create(['is_default_password' => false]);
        $pic->assignRole(RoleHelper::PIC_CABIN);

        Livewire::actingAs($pic)->test(DjaPage::class)
            ->call('acceptReview', DjaSyncReview::firstOrFail()->id)
            ->assertForbidden();
        $this->assertSame(0, DailyJobAssignment::count());
    }

    public function test_rows_that_the_rules_accept_later_leave_the_review_list(): void
    {
        $this->fakeSheets(['DJA' => [self::WO_HEADER, $this->woRow('WO-9', 'Check something', '')]]);
        $this->sync();
        $this->assertSame(1, DjaSyncReview::count());

        // The planner adds the description to Quick Filter whitelist
        DjaDescriptionFilter::register('wo', 'Check something');
        $this->sync();

        $this->assertSame(0, DjaSyncReview::count());
        $this->assertSame(1, DailyJobAssignment::where('task_id', 'WO-9')->count());
    }

    // ── What gets copied from the sheet ─────────────────────────────────

    public function test_the_log_gets_the_same_columns_as_an_excel_import_would(): void
    {
        DjaDescriptionFilter::register('wo', 'Replace seat cover');
        $this->fakeSheets(['DJA' => [self::WO_HEADER, $this->woRow('WO-1', 'Replace seat cover', '25-21', 'knO')]]);
        $this->sync();

        $dja = DailyJobAssignment::firstOrFail();
        $this->assertSame('KNO', $dja->station, 'Station comes from the sheet, not a hard-coded value.');

        $log = WoLog::firstOrFail();
        $this->assertSame($dja->id, $log->dja_id);
        $this->assertSame('WO-1', $log->wo_number);
        $this->assertSame('CABIN', $log->work_group);
        $this->assertSame('CBM', $log->wo_category);
        $this->assertSame('KNO', $log->plan_station);
        $this->assertSame('Budi', $log->operator);
        $this->assertEquals(2.0, $log->man_hour);
        $this->assertSame('Open', $log->status);
    }

    public function test_default_station_is_used_when_the_sheet_has_none(): void
    {
        DjaDescriptionFilter::register('wo', 'Replace seat cover');
        $this->fakeSheets(['DJA' => [self::WO_HEADER, $this->woRow('WO-1', 'Replace seat cover', '25-21', '')]]);
        $this->sync();

        $this->assertSame(config('dja.default_station'), DailyJobAssignment::firstOrFail()->station);
    }

    public function test_reordered_columns_are_read_by_header_name(): void
    {
        DjaDescriptionFilter::register('wo', 'Replace life vest');
        $header = ['TASK ID', 'DESCRIPTION', 'AC REG', 'ATA', 'CATEGORY'];
        $this->fakeSheets(['DJA' => [$header, ['WO-7', 'Replace life vest', 'PK-ABC', '', 'CBM']]]);
        $this->sync();

        $dja = DailyJobAssignment::firstOrFail();
        $this->assertSame('WO-7', $dja->task_id);
        $this->assertSame('PK-ABC', $dja->aircraft_registration);
        $this->assertSame('Replace life vest', $dja->description);
    }

    public function test_resync_refreshes_planner_fields_but_never_overwrites_work_done_in_cbm(): void
    {
        DjaDescriptionFilter::register('wo', 'Replace seat cover');
        DjaDescriptionFilter::register('wo', 'Replace seat cover and belt');
        $this->fakeSheets(['DJA' => [self::WO_HEADER, $this->woRow('WO-1', 'Replace seat cover', '25-21')]]);
        $this->sync();

        $log = WoLog::firstOrFail();
        $log->update(['status' => 'Closed', 'hold_reason_category' => 'LT', 'hold_remarks' => 'waiting part', 'act_station' => 'CGK']);

        $this->fakeSheets(['DJA' => [self::WO_HEADER, $this->woRow('WO-1', 'Replace seat cover and belt', '25-21')]]);
        $this->sync();

        $log->refresh();
        $this->assertSame('Replace seat cover and belt', $log->description, 'Planner text is refreshed.');
        $this->assertSame('Closed', $log->status);
        $this->assertSame('LT', $log->hold_reason_category);
        $this->assertSame('waiting part', $log->hold_remarks);
        $this->assertSame('CGK', $log->act_station);
        $this->assertSame(1, WoLog::count());
    }

    public function test_resync_updates_status_to_closed_when_gss_is_marked_closed(): void
    {
        DjaDescriptionFilter::register('wo', 'Replace seat cover');
        // 1. Initially Open in GSS and created as Open in CBM
        $this->fakeSheets(['DJA' => [self::WO_HEADER, $this->woRow('WO-1', 'Replace seat cover', '25-21')]]);
        $this->sync();

        $log = WoLog::firstOrFail();
        $this->assertSame('Open', $log->status);

        // 2. Planner updates GSS status column to 'Closed'
        $closedRow = $this->woRow('WO-1', 'Replace seat cover', '25-21');
        $closedRow[13] = 'Closed';

        $this->fakeSheets(['DJA' => [self::WO_HEADER, $closedRow]]);
        $this->sync();

        $log->refresh();
        $this->assertSame('Closed', $log->status, 'Log in web app must become Closed when GSS is marked Closed.');

        // 3. Also works if status in GSS is 'CLOSE' or 'DONE'
        $closedRow[13] = 'CLOSE';
        $this->fakeSheets(['DJA' => [self::WO_HEADER, $closedRow]]);
        $this->sync();
        $this->assertSame('Closed', $log->fresh()->status);

        // 4. NSRDI: updates to Closed when sheet status is Closed or when close_date is filled
        $nsrdiRow = ['1', 'CABIN', 'PK-GQA', 'N-1', 'Replace carpet', 'CBM', '2026-10-10', '', '', '', '', 'LION', 'AOC', 'CGK', '', 'Open', ''];
        $this->fakeSheets(['DJA NSRDI' => [self::NSRDI_HEADER, $nsrdiRow]]);
        $this->sync();

        $nsrdi = NsrdiLog::where('nsrdi_number', 'N-1')->firstOrFail();
        $this->assertSame('Open', $nsrdi->status);

        // Planner marks NSRDI Closed with close date in sheet
        $nsrdiClosed = ['1', 'CABIN', 'PK-GQA', 'N-1', 'Replace carpet', 'CBM', '2026-10-10', '', '', '', '', 'LION', 'AOC', 'CGK', '', 'Closed', '2026-10-10'];
        $this->fakeSheets(['DJA NSRDI' => [self::NSRDI_HEADER, $nsrdiClosed]]);
        $this->sync();

        $nsrdi->refresh();
        $this->assertSame('Closed', $nsrdi->status);
        $this->assertSame('2026-10-10', substr((string) $nsrdi->close_date, 0, 10));
    }

    public function test_nsrdi_only_takes_cbm_and_painting(): void
    {
        $row = fn (string $task, string $category) => ['1', 'CABIN', 'PK-GQA', $task, 'desc', $category, '', '', '', '', '', 'LION', 'AOC', 'CGK', '', '', ''];
        $this->fakeSheets(['DJA NSRDI' => [self::NSRDI_HEADER, $row('N-1', 'CBM'), $row('N-2', 'Painting'), $row('N-3', 'AVIONICS'), $row('N-4', '')]]);

        $result = $this->sync();

        $this->assertEqualsCanonicalizing(['N-1', 'N-2'], DailyJobAssignment::pluck('task_id')->all());
        $this->assertSame(2, NsrdiLog::count());
        $this->assertSame(1, $result['stats']['rejected']);
        $this->assertSame(1, $result['stats']['review']);
        $this->assertSame('CGK', NsrdiLog::firstWhere('nsrdi_number', 'N-1')->plan_station);
    }

    public function test_excel_import_and_google_sync_give_the_same_result(): void
    {
        DjaDescriptionFilter::register('wo', 'Replace life vest');

        // Positional row (no header): same layout the Excel template uses
        $positional = ['1', 'CABIN', 'PK-GQA', 'WO-1', 'CBM', 'Replace life vest', '', '2', 'Budi', 'ROUTINE', 'KNO', 'note', '', '', '', ''];
        (new DjaSheetImport('DJA'))->model($positional);
        (new DjaSheetImport('DJA'))->model(['1', 'CABIN', 'PK-GQA', 'WO-2', 'CBM', 'Replace fuel pump']);

        $this->assertSame(['WO-1'], DailyJobAssignment::pluck('task_id')->all());
        $this->assertSame(1, DjaSyncReview::where('task_id', 'WO-2')->where('bucket', 'review')->count());
        $this->assertSame('KNO', WoLog::firstOrFail()->plan_station);
    }

    // ── Staleness / failure ───────────────────────────────────────────────

    public function test_stale_sync_is_flagged_on_the_page(): void
    {
        SyncSetting::for(SyncSetting::Dja)->update(['spreadsheet_id' => self::SHEET, 'last_synced_at' => now()->subMinutes(45), 'last_status' => 'success']);

        $html = Livewire::actingAs($this->admin())->test(DjaPage::class)->html();
        $this->assertStringContainsString('belum diperbarui 45 menit', $html);

        SyncSetting::for(SyncSetting::Dja)->update(['last_synced_at' => now()->subMinutes(3)]);
        $this->assertStringNotContainsString('belum diperbarui', Livewire::actingAs($this->admin())->test(DjaPage::class)->html());
    }

    public function test_failed_scheduled_sync_notifies_super_admins_once_per_streak(): void
    {
        $admin = $this->admin();
        SyncSetting::for(SyncSetting::Dja)->update(['spreadsheet_id' => self::SHEET]);

        $reader = Mockery::mock(GoogleSheetsReader::class)->makePartial();
        $reader->shouldReceive('isReady')->andReturn(true);
        $reader->shouldReceive('service')->andReturn(Mockery::mock(Sheets::class));
        $reader->shouldReceive('tabTitles')->andThrow(new \RuntimeException('Network error'));
        $this->app->instance(GoogleSheetsReader::class, $reader);

        $this->artisan('sync:daily-dja')->assertFailed();
        $this->assertSame(1, $admin->fresh()->notifications()->count());

        $this->artisan('sync:daily-dja')->assertFailed();
        $this->assertSame(1, $admin->fresh()->notifications()->count(), 'No repeat while it keeps failing.');
    }

    // ── Closed / Open actions ───────────────────────────────────────────

    private function wo(array $attrs = []): WoLog
    {
        $dja = DailyJobAssignment::create(['task_id' => 'WO-1', 'date' => now()->toDateString(), 'aircraft_registration' => 'PK-GQA', 'job_type' => 'R01/WO', 'station' => 'CGK', 'source_spreadsheet_id' => self::SHEET]);

        return WoLog::create(array_merge(['dja_id' => $dja->id, 'date' => now()->toDateString(), 'aircraft_registration' => 'PK-GQA', 'wo_number' => 'WO-1', 'status' => 'Open'], $attrs));
    }

    public function test_open_requires_both_a_reason_code_and_remarks(): void
    {
        $log = $this->wo();
        $page = Livewire::actingAs($this->admin())->test(WoPage::class)->call('openStatusModal', $log->id);

        $page->set('hold_reason_category', '')->set('hold_remarks', '')->call('updateStatus')
            ->assertHasErrors(['hold_reason_category', 'hold_remarks']);

        $page->set('hold_reason_category', 'LT')->set('hold_remarks', '  ')->call('updateStatus')
            ->assertHasErrors('hold_remarks')->assertHasNoErrors('hold_reason_category');

        $page->set('hold_reason_category', 'XX')->set('hold_remarks', 'waiting part')->call('updateStatus')
            ->assertHasErrors('hold_reason_category');

        $this->assertNull($log->fresh()->hold_reason_category, 'Nothing is saved while validation fails.');
    }

    private function nsrdi(array $attrs = []): NsrdiLog
    {
        $dja = DailyJobAssignment::create(['task_id' => 'N-1', 'date' => now()->toDateString(), 'aircraft_registration' => 'PK-GQA', 'job_type' => 'AOC/NSRDI', 'station' => 'CGK', 'source_spreadsheet_id' => self::SHEET]);

        return NsrdiLog::create(array_merge([
            'dja_id' => $dja->id,
            'plan_date' => now()->toDateString(),
            'report_date' => now()->toDateString(),
            'aircraft_registration' => 'PK-GQA',
            'nsrdi_number' => 'N-1',
            'category' => 'CBM',
            'status' => 'Open',
        ], $attrs));
    }

    public function test_wo_open_and_closed_save_locally_without_pushing_to_dja_sheet_while_dja_nsrdi_pushes(): void
    {
        $woLog = $this->wo(['status' => 'Closed']);

        $sync = Mockery::mock(GoogleSheetsSyncService::class);
        $sync->shouldNotReceive('pushSync');
        $this->app->instance(GoogleSheetsSyncService::class, $sync);

        Livewire::actingAs($this->admin())->test(WoPage::class)
            ->call('openStatusModal', $woLog->id)
            ->set('hold_reason_category', 'LT')->set('hold_remarks', 'waiting part from CGK')
            ->call('updateStatus')->assertHasNoErrors()->assertSet('isModalOpen', false);

        $woLog->refresh();
        $this->assertSame('Open', $woLog->status);
        $this->assertSame('LT', $woLog->hold_reason_category);
        $this->assertSame('waiting part from CGK', $woLog->hold_remarks);

        Livewire::actingAs($this->admin())->test(WoPage::class)->call('markClosed', $woLog->id);
        $woLog->refresh();
        $this->assertSame('Closed', $woLog->status);
        $this->assertNull($woLog->hold_reason_category);
        $this->assertNull($woLog->hold_remarks);

        $nsrdiLog = $this->nsrdi(['status' => 'Open']);
        $nsrdiSync = Mockery::mock(GoogleSheetsSyncService::class);
        $nsrdiSync->shouldReceive('pushSync')->once()->with(self::SHEET, 'DJA NSRD', 'N-1', 'Open', 'no spare available', 'NS')->andReturn(true);
        $nsrdiSync->shouldReceive('pushSync')->once()->with(self::SHEET, 'DJA NSRD', 'N-1', 'Closed', null, null)->andReturn(true);
        $this->app->instance(GoogleSheetsSyncService::class, $nsrdiSync);

        Livewire::actingAs($this->admin())->test(NsrdiPage::class)
            ->call('openStatusModal', $nsrdiLog->id)
            ->set('hold_reason_category', 'NS')->set('hold_remarks', 'no spare available')
            ->call('updateStatus')->assertHasNoErrors();

        Livewire::actingAs($this->admin())->test(NsrdiPage::class)->call('markClosed', $nsrdiLog->id);
        $this->assertSame('Closed', $nsrdiLog->fresh()->status);
    }

    public function test_a_failed_sheet_write_back_for_dja_nsrdi_is_logged_silently(): void
    {
        $log = $this->nsrdi();

        $sync = Mockery::mock(GoogleSheetsSyncService::class);
        $sync->shouldReceive('pushSync')->once()->andReturn(false);
        $this->app->instance(GoogleSheetsSyncService::class, $sync);

        Livewire::actingAs($this->admin())->test(NsrdiPage::class)
            ->call('markClosed', $log->id)
            ->assertDispatched('notify', fn (string $event, array $params) => ($params['icon'] ?? $params[0]['icon'] ?? null) === 'success');

        $this->assertSame(1, SheetSyncLog::where('event', 'failed')->count(), 'Failure goes to the sync log, not the UI.');
        $this->assertSame('Closed', $log->fresh()->status, 'The CBM status is still saved.');
    }

    public function test_closing_an_nsrdi_stamps_the_close_date_that_capacity_reports_on(): void
    {
        $dja = DailyJobAssignment::create(['task_id' => 'N-1', 'date' => now()->toDateString(), 'aircraft_registration' => 'PK-GQA', 'job_type' => 'AOC/NSRDI', 'station' => 'CGK']);
        $log = NsrdiLog::create(['dja_id' => $dja->id, 'aircraft_registration' => 'PK-GQA', 'nsrdi_number' => 'N-1', 'plan_date' => now()->toDateString(), 'report_date' => now()->toDateString(), 'status' => 'Open']);

        $page = Livewire::actingAs($this->admin())->test(NsrdiPage::class)->call('markClosed', $log->id);
        $this->assertSame(DjaPersister::activeDate(), substr((string) $log->fresh()->close_date, 0, 10));

        $page->call('openStatusModal', $log->id)->set('hold_reason_category', 'NS')->set('hold_remarks', 'no spare available')->call('updateStatus');
        $this->assertNull($log->fresh()->close_date, 'Re-opening clears the close date.');
    }

    // ── Write-back targets the right cells ─────────────────────────────

    public function test_push_writes_status_remarks_and_close_date_into_dja_nsrdi_columns(): void
    {
        $values = Mockery::mock();
        $captured = null;
        $values->shouldReceive('batchUpdate')->once()->andReturnUsing(function ($id, $request) use (&$captured) {
            $captured = $request;

            return null;
        });
        $sheets = Mockery::mock(Sheets::class);
        $sheets->spreadsheets_values = $values;

        $nsrdiRow = fn (string $task) => ['1', 'CABIN', 'PK-GQA', $task, 'desc', 'CBM', '2026-10-10', '', '', '', '', 'ID', 'AOC', 'CGK', '', '', ''];

        $reader = Mockery::mock(GoogleSheetsReader::class)->makePartial();
        $reader->shouldReceive('isReady')->andReturn(true);
        $reader->shouldReceive('service')->andReturn($sheets);
        $reader->shouldReceive('tabTitles')->andReturn(['DJA NSRDI']);
        $reader->shouldReceive('values')->andReturn([self::NSRDI_HEADER, $nsrdiRow('N-1'), $nsrdiRow('N-2')]);
        $this->app->instance(GoogleSheetsReader::class, $reader);

        $this->assertTrue(app(GoogleSheetsSyncService::class)->pushSync(self::SHEET, 'DJA NSRD', 'N-2', 'Open', 'waiting part', 'NS'));

        $written = collect($captured->getData())->mapWithKeys(fn ($vr) => [str_replace("'DJA NSRDI'!", '', $vr->getRange()) => $vr->getValues()[0][0]])->all();
        // header is row 1, N-1 row 2, N-2 row 3; REMARKS=O (col 15), STATUS=P (col 16), CLOSE DATE=Q (col 17)
        $this->assertSame(['P3' => 'Open', 'O3' => '[NS] waiting part', 'Q3' => ''], $written);
    }

    public function test_closing_old_wo_updates_operational_and_close_date_to_active_shift_and_ignores_stale_refresh_date(): void
    {
        \Carbon\Carbon::setTestNow('2026-12-15 10:00:00');

        try {
            $dja = DailyJobAssignment::create([
                'task_id' => 'WO-OLD-1',
                'date' => '2026-11-20',
                'aircraft_registration' => 'PK-GQA',
                'job_type' => 'R01/WO',
                'description' => 'Fix seat recline 12C',
                'station' => 'CGK',
            ]);

            $log = WoLog::create([
                'dja_id' => $dja->id,
                'wo_number' => 'WO-OLD-1',
                'aircraft_registration' => 'PK-GQA',
                'description' => 'Fix seat recline 12C',
                'plan_station' => 'CGK',
                'plan_date' => '2026-11-20',
                'refresh_date' => '2026-11-15',
                'date' => '2026-11-20',
                'status' => 'Open',
            ]);

            $page = Livewire::actingAs($this->admin())
                ->test(WoPage::class)
                ->call('markClosed', $log->id);

            $log->refresh();
            $dja->refresh();

            $this->assertSame('Closed', $log->status);
            $this->assertSame('2026-12-14', substr((string) $log->close_date, 0, 10));
            $this->assertSame('2026-12-14', substr((string) $log->date, 0, 10));
            $this->assertSame('2026-12-14', substr((string) $dja->date, 0, 10));

            $page->set('dateFilter', '2026-12-14')
                ->assertSee('WO-OLD-1')
                ->assertSee('14 Dec 2026')
                ->assertDontSee('15 Nov 2026');
        } finally {
            \Carbon\Carbon::setTestNow();
        }
    }

    public function test_closed_wo_reappearing_unremarked_on_newer_dja_stays_single_record_and_shows_notice_on_new_date(): void
    {
        DjaDescriptionFilter::register('wo', 'Replace seat cover');

        $mockSheetsWithTitle = function (string $title, array $tabs): void {
            $reader = Mockery::mock(GoogleSheetsReader::class)->makePartial();
            $reader->shouldReceive('isReady')->andReturn(true);
            $reader->shouldReceive('service')->andReturn(Mockery::mock(Sheets::class));
            $reader->shouldReceive('spreadsheetTitle')->andReturn($title);
            $reader->shouldReceive('tabTitles')->andReturn(array_keys($tabs));
            $reader->shouldReceive('values')->andReturnUsing(fn (string $id, string $tab) => $tabs[$tab] ?? []);
            $this->app->instance(GoogleSheetsReader::class, $reader);
        };

        $openRow = $this->woRow('WO-REAP-1', 'Replace seat cover', '25-21', 'CGK', 'PK-GQA');

        // 1. Sync on 10 Dec 2026 and mark Closed on 10 Dec 2026
        $mockSheetsWithTitle('DJA 10 DEC 2026', ['DJA' => [self::WO_HEADER, $openRow]]);
        $this->sync();

        $dja = DailyJobAssignment::where('task_id', 'WO-REAP-1')->firstOrFail();
        $log = WoLog::where('wo_number', 'WO-REAP-1')->firstOrFail();
        $log->update(['status' => 'Closed', 'close_date' => '2026-12-10', 'date' => '2026-12-10']);
        $dja->update(['date' => '2026-12-10', 'last_dja_date' => '2026-12-10']);

        // 2. Sync again on 15 Dec 2026 where WO-REAP-1 reappears Open/unremarked in DJA sheet
        $mockSheetsWithTitle('DJA 15 DEC 2026', ['DJA' => [self::WO_HEADER, $openRow]]);
        $this->sync();

        $this->assertSame(1, DailyJobAssignment::where('task_id', 'WO-REAP-1')->count());
        $this->assertSame(1, WoLog::where('wo_number', 'WO-REAP-1')->count());

        $dja->refresh();
        $log->refresh();

        $this->assertSame('Closed', $log->status);
        $this->assertSame('2026-12-10', substr((string) $log->close_date, 0, 10));
        $this->assertSame('2026-12-10', substr((string) $dja->date, 0, 10));
        $this->assertSame('2026-12-15', substr((string) $dja->last_dja_date, 0, 10));
        $this->assertSame('Sudah Closed 10 Dec 2026 — belum di-remark di DJA', $dja->reappeared_note);

        Livewire::actingAs($this->admin())
            ->test(WoPage::class)
            ->set('dateFilter', '2026-12-15')
            ->assertSee('WO-REAP-1')
            ->assertSee('Sudah Closed 10 Dec 2026 — belum di-remark di DJA');

        Livewire::actingAs($this->admin())
            ->test(DjaPage::class)
            ->set('dateFilter', '2026-12-15')
            ->assertSee('WO-REAP-1')
            ->assertSee('Sudah Closed 10 Dec 2026 — belum di-remark di DJA');

        // 3. Once planner remarks it as Closed on 15 Dec 2026, warning clears
        $closedRow = $openRow;
        $closedRow[13] = 'Closed';
        $mockSheetsWithTitle('DJA 15 DEC 2026', ['DJA' => [self::WO_HEADER, $closedRow]]);
        $this->sync();

        $this->assertNull($dja->fresh()->reappeared_note);
    }
}

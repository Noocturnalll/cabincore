<?php

namespace Tests\Feature;

use App\Helpers\RoleHelper;
use App\Livewire\Modules\DailyJobAssigment\Index;
use App\Models\ClassificationMemoryEntry;
use App\Models\DailyJobAssignment;
use App\Models\DjaDescriptionFilter;
use App\Models\DjaFilterIgnore;
use App\Models\DjaSyncReview;
use App\Models\DmiLog;
use App\Models\NsrdiLog;
use App\Models\User;
use App\Models\WoLog;
use App\Services\Dja\ClassificationMemory;
use App\Services\Dja\DjaWorkbookImporter;
use App\Services\GoogleSheetsReader;
use App\Services\GoogleSheetsSyncService;
use Google\Service\Sheets;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Mockery;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DjaQuickFilterTest extends TestCase
{
    use RefreshDatabase;

    private const SHEET = '1QuickFilterSheetAbCdEfGhIjKlMnOp';

    /** @var array<int, string> */
    private const WO_HEADER = ['NO', 'WG', 'AC REG', 'TASK ID', 'CATEGORY', 'TASKCARD', 'TASK CARD DESCRIPTION', 'WO DESCRIPTION', 'MAN HOUR', 'OPERATOR', 'TYPE', 'PLAN STA', 'REMARKS', 'ACT STA', 'STATUS'];

    /** @var array<int, string> */
    private const DMI_HEADER = ['NO', 'WG', 'AC REG', 'DMI NO', 'CATEGORY', 'DMI DESCRIPTION', 'ATA', 'PLAN STA', 'PLAN DATE', 'STATUS'];

    /** @var array<int, string> */
    private const NSRDI_HEADER = ['NO', 'WG', 'AC REG', 'NSRDI', 'DESCRIPTION', 'CATEGORY', 'REPORT DATE', 'PLAN STA', 'STATUS'];

    private function admin(): User
    {
        Role::findOrCreate(RoleHelper::SUPER_ADMIN, 'web');
        $user = User::factory()->create(['is_default_password' => false, 'status' => 'active']);
        $user->assignRole(RoleHelper::SUPER_ADMIN);

        return $user;
    }

    /**
     * @param  array<string, array<int, array<int, mixed>>>  $tabs
     */
    private function fakeSheets(array $tabs): void
    {
        $reader = Mockery::mock(GoogleSheetsReader::class)->makePartial();
        $reader->shouldReceive('isReady')->andReturn(true);
        $reader->shouldReceive('service')->andReturn(Mockery::mock(Sheets::class));
        $reader->shouldReceive('tabTitles')->andReturn(array_keys($tabs));
        $reader->shouldReceive('values')->andReturnUsing(fn (string $id, string $tab) => $tabs[$tab] ?? []);
        $this->app->instance(GoogleSheetsReader::class, $reader);
    }

    public function test_unfiltered_wo_and_dmi_park_in_queue_until_quick_filter_promotes_cbm_by_task_card_and_deletes_non_cbm(): void
    {
        $admin = $this->admin();

        // Sync initial WO (with TASKCARD column) & DMI sheet without any Quick Filter saved
        $this->fakeSheets([
            'DJA' => [
                self::WO_HEADER,
                ['1', 'CABIN', 'PK-GQA', 'WO-CBM-01', 'CBM', 'TC-25-SEAT-01', 'REPLACE SEAT COVER ROW 12', 'REPLACE SEAT COVER', '2', 'ID', 'B737', 'CGK', '', '', 'Open'],
                ['2', 'LINE', 'PK-GQA', 'WO-LINE-02', 'HT', 'TC-72-ENG-02', 'ENGINE OIL SERVICING CHECK', 'ENGINE OIL CHECK', '1', 'ID', 'B737', 'CGK', '', '', 'Open'],
            ],
            'DJA DMI' => [
                self::DMI_HEADER,
                ['1', 'CABIN', 'PK-GQB', 'DMI-CBM-01', 'B', 'CARPET TEAR AFT GALLEY', '25-20', 'SUB', '2026-10-14', 'Open'],
                ['2', 'LINE', 'PK-GQB', 'DMI-LINE-02', 'C', 'HYDRAULIC SENSOR FAULT', '29-10', 'SUB', '2026-10-14', 'Open'],
            ],
        ]);

        app(GoogleSheetsSyncService::class)->syncDja(self::SHEET);

        // Neither unfiltered WO nor DMI enters DJA directly — all 4 park in DjaSyncReview
        $this->assertSame(0, DailyJobAssignment::count());
        $this->assertSame(4, DjaSyncReview::whereNull('decision')->count());

        // Open Quick Filter for WO: verify Task Card values come directly from the sheet & no manual add input exists
        $seatCardKey = DjaDescriptionFilter::normalizeKey('TC-25-SEAT-01');

        $modal = Livewire::actingAs($admin)
            ->test(Index::class)
            ->call('openQuickFilterModal', 'wo')
            ->assertSet('isQuickFilterOpen', true)
            ->assertSet('quickFilterKind', 'wo');

        $html = $modal->html();
        $this->assertStringContainsString('TC-25-SEAT-01', $html);
        $this->assertStringContainsString('TC-72-ENG-02', $html);
        $this->assertStringNotContainsString('+ Tambah deskripsi filter', $html);

        $modal->set('quickFilterCheckedKeys', [$seatCardKey])
            ->call('applyQuickFilter')
            ->assertSet('isQuickFilterOpen', false);

        // WO-CBM-01 promoted into DJA & WoLog; WO-LINE-02 immediately deleted from queue & recorded in ignore
        $this->assertSame(['WO-CBM-01'], DailyJobAssignment::where('job_type', 'R01/WO')->pluck('task_id')->all());
        $this->assertSame(1, WoLog::count());
        $this->assertDatabaseHas('dja_description_filters', [
            'kind' => 'wo',
            'normalized_key' => $seatCardKey,
            'is_active' => true,
        ]);
        $this->assertSame(0, DjaSyncReview::where('kind', 'wo')->count());
        $this->assertSame(1, DjaFilterIgnore::where('kind', 'wo')->count());

        // Switch Quick Filter to DMI, check "CARPET TEAR AFT GALLEY", apply
        $carpetKey = DjaDescriptionFilter::normalizeKey('CARPET TEAR AFT GALLEY');

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->call('openQuickFilterModal', 'dmi')
            ->assertSet('quickFilterKind', 'dmi')
            ->set('quickFilterCheckedKeys', [$carpetKey])
            ->call('applyQuickFilter');

        $this->assertSame(['DMI-CBM-01'], DailyJobAssignment::where('job_type', 'DMI')->pluck('task_id')->all());
        $this->assertSame(1, DmiLog::count());
        $this->assertSame(0, DjaSyncReview::where('kind', 'dmi')->count());

        // Re-sync: unchanged ignored rows stay suppressed, filtered WO-CBM-03 sharing Task Card goes STRAIGHT into DJA, updated WO-LINE-02 enters queue
        $this->fakeSheets([
            'DJA' => [
                self::WO_HEADER,
                ['1', 'CABIN', 'PK-GQA', 'WO-CBM-01', 'CBM', 'TC-25-SEAT-01', 'REPLACE SEAT COVER ROW 12', 'REPLACE SEAT COVER', '2', 'ID', 'B737', 'CGK', '', '', 'Open'],
                ['2', 'LINE', 'PK-GQA', 'WO-LINE-02', 'HT', 'TC-72-ENG-02', 'ENGINE OIL SERVICING CHECK UPDATED', 'ENGINE OIL CHECK UPDATED', '1', 'ID', 'B737', 'CGK', '', '', 'Open'],
                ['3', 'CABIN', 'PK-GQC', 'WO-CBM-03', 'CBM', 'TC-25-SEAT-01', 'REPLACE SEAT COVER ROW 18', 'SEAT COVER 18A', '2', 'ID', 'B737', 'CGK', '', '', 'Open'],
            ],
            'DJA DMI' => [
                self::DMI_HEADER,
                ['1', 'CABIN', 'PK-GQB', 'DMI-CBM-01', 'B', 'CARPET TEAR AFT GALLEY', '25-20', 'SUB', '2026-10-14', 'Open'],
                ['2', 'LINE', 'PK-GQB', 'DMI-LINE-02', 'C', 'HYDRAULIC SENSOR FAULT', '29-10', 'SUB', '2026-10-14', 'Open'],
            ],
        ]);

        $syncStats = app(GoogleSheetsSyncService::class)->syncDja(self::SHEET);

        // WO-CBM-03 auto-accepted straight to DJA via saved Task Card filter!
        $this->assertTrue(DailyJobAssignment::where('task_id', 'WO-CBM-03')->exists());
        // Unchanged DMI-LINE-02 stays ignored (not re-queued)
        $this->assertSame(0, DjaSyncReview::where('kind', 'dmi')->count());
        $this->assertGreaterThanOrEqual(1, $syncStats['stats']['ignored']);
        // Updated WO-LINE-02 description re-enters queue for review
        $this->assertSame(1, DjaSyncReview::where('kind', 'wo')->where('task_id', 'WO-LINE-02')->count());
    }

    public function test_quick_filter_modal_can_remove_saved_task_card_filters_and_compare_daily_report(): void
    {
        $admin = $this->admin();

        // Pre-existing Unplanned Daily Report WO submitted by station team
        $dailyWo = WoLog::create([
            'dja_id' => null,
            'wo_number' => 'WO-DR-777',
            'aircraft_registration' => 'PK-WFT',
            'act_station' => 'CGK',
            'description' => 'LAVATORY MIRROR SEAL REPLACEMENT',
            'status' => 'Closed',
            'date' => '2026-10-14',
            'close_date' => '2026-10-14',
            'man_power' => 2,
            'man_hour' => 3.0,
            'is_submitted' => true,
        ]);

        $tempFilter = DjaDescriptionFilter::register('wo', 'TC-TEMP-000', $admin->id);
        $this->assertNotNull($tempFilter);

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->call('openQuickFilterModal', 'wo')
            ->call('removeQuickFilterItem', $tempFilter->id);
        $this->assertDatabaseMissing('dja_description_filters', ['id' => $tempFilter->id]);

        // Sync sheet containing WO matching the unplanned daily report + a queued CBM item + non-CBM item (with TASK CARD column)
        $this->fakeSheets([
            'DJA' => [
                self::WO_HEADER,
                ['1', 'CABIN', 'PK-WFT', 'WO-DR-777', 'CBM', 'TC-25-LAV-01', 'LAVATORY MIRROR SEAL REPLACEMENT', 'LAV MIRROR', '1', 'ID', 'B737', 'CGK', '', '', 'Open'],
                ['2', 'CABIN', 'PK-WFT', 'WO-Q-888', 'CBM', 'TC-25-GAL-02', 'GALLEY LATCH REPAIR', 'GALLEY LATCH', '1', 'ID', 'B737', 'CGK', '', '', 'Open'],
                ['3', 'LINE', 'PK-WFT', 'WO-DROP-999', 'HT', 'TC-32-GEAR-03', 'LANDING GEAR TORQUE CHECK', 'GEAR TORQUE', '1', 'ID', 'B737', 'CGK', '', '', 'Open'],
            ],
        ]);
        app(GoogleSheetsSyncService::class)->syncDja(self::SHEET);

        // Check CBM Task Cards from sheet and apply WITH Daily Report compare (unchecked non-CBM item is deleted)
        $mirrorCardKey = DjaDescriptionFilter::normalizeKey('TC-25-LAV-01');
        $latchCardKey = DjaDescriptionFilter::normalizeKey('TC-25-GAL-02');
        Livewire::actingAs($admin)
            ->test(Index::class)
            ->call('openQuickFilterModal', 'wo')
            ->set('quickFilterCheckedKeys', [$mirrorCardKey, $latchCardKey])
            ->call('applyQuickFilter', true);

        $dailyWo->refresh();
        $this->assertNotNull($dailyWo->dja_id, 'Compare Daily Report should link matching unplanned WO to planned DJA.');
        $this->assertTrue(DailyJobAssignment::where('task_id', 'WO-Q-888')->exists());
        $this->assertFalse(DailyJobAssignment::where('task_id', 'WO-DROP-999')->exists());
        $this->assertSame(0, DjaSyncReview::where('task_id', 'WO-DROP-999')->count());
    }

    public function test_excel_import_auto_accepts_quick_filter_task_card_items_and_queues_new_ones(): void
    {
        DjaDescriptionFilter::register('wo', 'TC-25-GAL-10');

        $book = new Spreadsheet;
        $sheet = $book->getActiveSheet();
        $sheet->setTitle('DJA');
        $sheet->fromArray([
            ['REFRESH DATE', 'WG', 'AC REG', 'WO', 'WO CAT', 'TASK CARD', 'TASK CARD DESCRIPTION', 'WO DESCRIPTION', 'PLAN STA', 'PLAN DATE', 'STATUS'],
            ['2026-10-14', 'CABIN', 'PK-BKF', 'WO-XL-1', 'CBM', 'TC-25-GAL-10', 'GALLEY DOOR GASKET', 'GALLEY DOOR', 'CGK', '2026-10-14', 'OPEN'],
            ['2026-10-14', 'CABIN', 'PK-BKF', 'WO-XL-2', 'CBM', 'TC-25-CRP-99', 'UNSEEN CARPET TASK', 'CARPET TASK', 'CGK', '2026-10-14', 'OPEN'],
        ], null, 'A1');

        $nsrd = $book->createSheet();
        $nsrd->setTitle('DJA NSRD');
        $nsrd->fromArray([
            self::NSRDI_HEADER,
            ['1', 'CABIN', 'PK-BKF', 'NS-CBM-1', 'Torn seat leather', 'CBM', '2026-10-14', 'CGK', 'Open'],
            ['2', 'PAINT', 'PK-BKF', 'NS-PNT-2', 'Touch up livery stripe', 'PAINTING', '2026-10-14', 'CGK', 'Open'],
            ['3', 'AVIONICS', 'PK-BKF', 'NS-OTH-3', 'Radar calibration', 'AVIONICS', '2026-10-14', 'CGK', 'Open'],
        ], null, 'A1');

        $tmpFile = tempnam(sys_get_temp_dir(), 'dja_qf_').'.xlsx';
        (new Xlsx($book))->save($tmpFile);

        try {
            app(DjaWorkbookImporter::class)->import($tmpFile, 'DJA_FILTER.xlsx', 'xlsx');
        } finally {
            @unlink($tmpFile);
        }

        // Filtered WO + CBM/PAINTING NSRDI entered DJA directly
        $this->assertTrue(DailyJobAssignment::where('task_id', 'WO-XL-1')->exists());
        $this->assertTrue(DailyJobAssignment::where('task_id', 'NS-CBM-1')->exists());
        $this->assertTrue(DailyJobAssignment::where('task_id', 'NS-PNT-2')->exists());
        $this->assertFalse(DailyJobAssignment::where('task_id', 'NS-OTH-3')->exists());
        $this->assertSame(2, NsrdiLog::count());

        // Unfiltered Excel WO row went to review queue instead of DJA
        $this->assertFalse(DailyJobAssignment::where('task_id', 'WO-XL-2')->exists());
        $this->assertSame(1, DjaSyncReview::where('task_id', 'WO-XL-2')->where('bucket', 'review')->count());
    }

    public function test_apply_quick_filter_with_active_search_does_not_delete_hidden_pending_items(): void
    {
        $admin = $this->admin();

        $this->fakeSheets([
            'DJA' => [
                self::WO_HEADER,
                ['1', 'CABIN', 'PK-GQA', 'WO-SEARCH-HIT', 'CBM', 'TC-11-GALLEY', 'GALLEY LATCH REPAIR', 'GALLEY LATCH', '2', 'ID', 'B737', 'CGK', '', '', 'Open'],
                ['2', 'LINE', 'PK-GQB', 'WO-SEARCH-HID', 'HT', 'TC-22-CARPET', 'CABIN CARPET REPLACE', 'CARPET REPLACE', '1', 'ID', 'B737', 'CGK', '', '', 'Open'],
            ],
        ]);

        app(GoogleSheetsSyncService::class)->syncDja(self::SHEET);
        $this->assertSame(2, DjaSyncReview::where('kind', 'wo')->whereNull('decision')->count());

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->call('openQuickFilterModal', 'wo')
            ->set('quickFilterSearch', 'GALLEY')
            ->set('quickFilterCheckedKeys', [])
            ->call('applyQuickFilter');

        // Only the search-matching unchecked item (WO-SEARCH-HIT) should be ignored/deleted
        $this->assertFalse(DjaSyncReview::where('task_id', 'WO-SEARCH-HIT')->exists());
        $this->assertSame(1, DjaFilterIgnore::where('kind', 'wo')->count());

        // The non-matching hidden item (WO-SEARCH-HID) must stay in the review queue intact
        $this->assertTrue(DjaSyncReview::where('task_id', 'WO-SEARCH-HID')->whereNull('decision')->exists());
    }

    public function test_explicit_rejected_task_is_not_reaccepted_by_quick_filter_and_sort_only_expands_pending_rows(): void
    {
        $admin = $this->admin();

        $this->fakeSheets([
            'DJA' => [
                self::WO_HEADER,
                ['1', 'CABIN', 'PK-GQA', 'WO-KEPT-OUT', 'CBM', 'TC-25-SEAT-99', 'SEAT CUSHION CHECK', 'SEAT CUSHION CHECK', '2', 'ID', 'B737', 'CGK', '', '', 'Open'],
                ['2', 'CABIN', 'PK-GQB', 'WO-NEW-CBM', 'CBM', 'TC-25-SEAT-99', 'SEAT CUSHION CHECK', 'SEAT CUSHION CHECK', '2', 'ID', 'B737', 'CGK', '', '', 'Open'],
                ['3', 'CABIN', 'PK-GQC', 'WO-BLANK-DESC', 'CBM', '', '', '', '2', 'ID', 'B737', 'CGK', '', '', 'Open'],
            ],
        ]);

        app(GoogleSheetsSyncService::class)->syncDja(self::SHEET);

        // Manually reject WO-KEPT-OUT
        $rejectedRow = DjaSyncReview::where('task_id', 'WO-KEPT-OUT')->firstOrFail();
        Livewire::actingAs($admin)->test(Index::class)->call('rejectReview', $rejectedRow->id);
        $this->assertSame('rejected', $rejectedRow->fresh()->decision);

        // Accept WO-NEW-CBM via Sortir Checkbox: must NOT flip WO-KEPT-OUT back to accepted
        $newRow = DjaSyncReview::where('task_id', 'WO-NEW-CBM')->firstOrFail();
        Livewire::actingAs($admin)
            ->test(Index::class)
            ->set('selectedSortIds', [(string) $newRow->id])
            ->call('acceptSelectedSort');

        $this->assertSame('rejected', $rejectedRow->fresh()->decision);
        $this->assertFalse(DailyJobAssignment::where('task_id', 'WO-KEPT-OUT')->exists());

        // Re-sync with Quick Filter registered for TC-25-SEAT-99: WO-KEPT-OUT remains rejected
        $result = app(GoogleSheetsSyncService::class)->syncDja(self::SHEET);
        $this->assertSame(1, $result['stats']['manual_rejected']);
        $this->assertFalse(DailyJobAssignment::where('task_id', 'WO-KEPT-OUT')->exists());

        // Check fallback task_id item (WO-BLANK-DESC) in Quick Filter: promotes cleanly & does not register 'TANPA TASK CARD'
        $blankKey = DjaDescriptionFilter::normalizeKey('WO-BLANK-DESC');
        Livewire::actingAs($admin)
            ->test(Index::class)
            ->call('openQuickFilterModal', 'wo')
            ->set('quickFilterCheckedKeys', [$blankKey])
            ->call('applyQuickFilter');

        $this->assertTrue(DailyJobAssignment::where('task_id', 'WO-BLANK-DESC')->exists());
        $this->assertFalse(DjaDescriptionFilter::where('normalized_key', 'TANPA TASK CARD')->exists());
    }

    public function test_quick_filter_lists_already_imported_wo_and_dmi_purges_unchecked_and_keeps_purged_ignored_on_reimport(): void
    {
        $admin = $this->admin();

        // Register old filters & CBM memory so all rows enter DJA/WO/DMI directly on import
        $keepCardKey = DjaDescriptionFilter::normalizeKey('TC-25-KEEP-01');
        $dropCardKey = DjaDescriptionFilter::normalizeKey('TC-72-DROP-02');
        $keepDmiKey = DjaDescriptionFilter::normalizeKey('CABIN SEAT POCKET TORN');
        $dropDmiKey = DjaDescriptionFilter::normalizeKey('ENGINE COWL LATCH CHECK');

        DjaDescriptionFilter::register('wo', 'TC-25-KEEP-01', $admin->id);
        DjaDescriptionFilter::register('wo', 'TC-72-DROP-02', $admin->id);
        DjaDescriptionFilter::register('dmi', 'CABIN SEAT POCKET TORN', $admin->id);
        DjaDescriptionFilter::register('dmi', 'ENGINE COWL LATCH CHECK', $admin->id);

        app(ClassificationMemory::class)->remember('wo', 'TC-72-DROP-02', 'ENGINE CHECK UNNEEDED', ClassificationMemory::CBM, $admin->id);
        app(ClassificationMemory::class)->remember('dmi', null, 'ENGINE COWL LATCH CHECK', ClassificationMemory::CBM, $admin->id);

        $book = new Spreadsheet;
        $woSheet = $book->getActiveSheet()->setTitle('DJA WO');
        $woSheet->fromArray([
            ['REFRESH DATE', 'WG', 'AC REG', 'WO', 'WO CAT', 'TASK CARD', 'TASK CARD DESCRIPTION', 'WO DESCRIPTION', 'PLAN STA', 'PLAN DATE', 'STATUS'],
            ['2026-10-14', 'CABIN', 'PK-GQA', 'WO-IMP-KEEP', 'CBM', 'TC-25-KEEP-01', 'REPAIR SEAT BACK', 'REPAIR SEAT BACK', 'CGK', '2026-10-14', 'OPEN'],
            ['2026-10-14', 'LINE', 'PK-GQA', 'WO-IMP-DROP', 'HT', 'TC-72-DROP-02', 'ENGINE CHECK UNNEEDED', 'ENGINE CHECK UNNEEDED', 'CGK', '2026-10-14', 'OPEN'],
        ], null, 'A1');

        $dmiSheet = $book->createSheet()->setTitle('DJA DMI');
        $dmiSheet->fromArray([
            ['INPUT DATE', 'WG', 'AC REG', 'DMI NO', 'DMI CAT', 'DMI DESCRIPTION', 'ATA', 'PLAN STA', 'PLAN DATE', 'STATUS'],
            ['2026-10-14', 'CABIN', 'PK-GQB', 'DMI-IMP-KEEP', 'B', 'CABIN SEAT POCKET TORN', '25-20', 'CGK', '2026-10-14', 'OPEN'],
            ['2026-10-14', 'LINE', 'PK-GQB', 'DMI-IMP-DROP', 'C', 'ENGINE COWL LATCH CHECK', '71-10', 'CGK', '2026-10-14', 'OPEN'],
        ], null, 'A1');

        $tmpFile = tempnam(sys_get_temp_dir(), 'dja_purge_').'.xlsx';
        (new Xlsx($book))->save($tmpFile);

        try {
            app(DjaWorkbookImporter::class)->import($tmpFile, 'DJA_PURGE.xlsx', 'xlsx');

            $this->assertSame(2, DailyJobAssignment::where('job_type', 'R01/WO')->count());
            $this->assertSame(2, DailyJobAssignment::where('job_type', 'DMI')->count());
            $this->assertSame(2, WoLog::count());
            $this->assertSame(2, DmiLog::count());

            // Pre-existing accepted review entry for WO-IMP-DROP should also be cleared when purged
            DjaSyncReview::create([
                'row_key' => DjaSyncReview::keyFor('DJA WO', 'WO-IMP-DROP', 'PK-GQA', 'ENGINE CHECK UNNEEDED'),
                'tab' => 'DJA WO',
                'kind' => 'wo',
                'task_id' => 'WO-IMP-DROP',
                'aircraft_registration' => 'PK-GQA',
                'description' => 'ENGINE CHECK UNNEEDED',
                'bucket' => 'review',
                'decision' => 'accepted',
                'rule' => 'manual.accepted',
                'reason' => 'Accepted earlier',
                'payload' => ['kind' => 'wo', 'task_id' => 'WO-IMP-DROP'],
                'last_seen_at' => now(),
            ]);

            // Open Quick Filter WO: verify both imported Task Cards appear, keep only TC-25-KEEP-01
            $woModal = Livewire::actingAs($admin)
                ->test(Index::class)
                ->call('openQuickFilterModal', 'wo');

            $woHtml = $woModal->html();
            $this->assertStringContainsString('TC-25-KEEP-01', $woHtml);
            $this->assertStringContainsString('TC-72-DROP-02', $woHtml);
            $this->assertStringContainsString('di DJA', $woHtml);

            $woModal->set('quickFilterCheckedKeys', [$keepCardKey])
                ->call('applyQuickFilter');

            $this->assertTrue(DailyJobAssignment::where('task_id', 'WO-IMP-KEEP')->exists());
            $this->assertFalse(DailyJobAssignment::where('task_id', 'WO-IMP-DROP')->exists());
            $this->assertSame(['WO-IMP-KEEP'], WoLog::pluck('wo_number')->all());
            $this->assertDatabaseMissing('dja_description_filters', ['kind' => 'wo', 'normalized_key' => $dropCardKey]);
            $this->assertSame(0, DjaSyncReview::where('task_id', 'WO-IMP-DROP')->count());
            $this->assertSame(0, ClassificationMemoryEntry::where('kind', 'wo')->where('category', ClassificationMemory::CBM)->where('signature', 'TC-72-DROP-02')->count());
            $this->assertGreaterThanOrEqual(1, DjaFilterIgnore::where('kind', 'wo')->count());

            // Open Quick Filter DMI: verify both imported DMIs appear, keep only CABIN SEAT POCKET TORN
            $dmiModal = Livewire::actingAs($admin)
                ->test(Index::class)
                ->call('openQuickFilterModal', 'dmi');

            $dmiHtml = $dmiModal->html();
            $this->assertStringContainsString('CABIN SEAT POCKET TORN', $dmiHtml);
            $this->assertStringContainsString('ENGINE COWL LATCH CHECK', $dmiHtml);

            $dmiModal->set('quickFilterCheckedKeys', [$keepDmiKey])
                ->call('applyQuickFilter');

            $this->assertTrue(DailyJobAssignment::where('task_id', 'DMI-IMP-KEEP')->exists());
            $this->assertFalse(DailyJobAssignment::where('task_id', 'DMI-IMP-DROP')->exists());
            $this->assertSame(['DMI-IMP-KEEP'], DmiLog::pluck('dmi_number')->all());
            $this->assertDatabaseMissing('dja_description_filters', ['kind' => 'dmi', 'normalized_key' => $dropDmiKey]);
            $this->assertSame(0, ClassificationMemoryEntry::where('kind', 'dmi')->where('category', ClassificationMemory::CBM)->count());
            $this->assertGreaterThanOrEqual(1, DjaFilterIgnore::where('kind', 'dmi')->count());

            // Re-import the exact same workbook (including 'DJA WO' tab name): purged items stay ignored and out of DJA & queue
            app(DjaWorkbookImporter::class)->import($tmpFile, 'DJA_PURGE.xlsx', 'xlsx');

            $this->assertFalse(DailyJobAssignment::where('task_id', 'WO-IMP-DROP')->exists());
            $this->assertFalse(DailyJobAssignment::where('task_id', 'DMI-IMP-DROP')->exists());
            $this->assertSame(0, DjaSyncReview::whereNull('decision')->count());
        } finally {
            @unlink($tmpFile);
        }
    }

    public function test_quick_filter_protects_submitted_daily_report_wo_and_dmi_from_purge(): void
    {
        $admin = $this->admin();

        $djaWo = DailyJobAssignment::create([
            'task_id' => 'WO-SUB-01',
            'job_type' => 'R01/WO',
            'aircraft_registration' => 'PK-SUB',
            'station' => 'CGK',
            'date' => '2026-10-14',
            'description' => 'SEAT BELT REPLACEMENT',
        ]);
        $submittedWo = WoLog::create([
            'dja_id' => $djaWo->id,
            'wo_number' => 'WO-SUB-01',
            'aircraft_registration' => 'PK-SUB',
            'task_card' => 'TC-25-SUB-01',
            'description' => 'SEAT BELT REPLACEMENT',
            'plan_station' => 'CGK',
            'act_station' => 'CGK',
            'status' => 'Open',
            'hold_reason_category' => 'LT',
            'hold_remarks' => 'Waiting material',
            'man_hour' => 2.5,
            'date' => '2026-10-14',
            'is_submitted' => true,
        ]);

        $djaDmi = DailyJobAssignment::create([
            'task_id' => 'DMI-SUB-01',
            'job_type' => 'DMI',
            'aircraft_registration' => 'PK-SUB',
            'station' => 'CGK',
            'date' => '2026-10-14',
            'description' => 'OVERHEAD BIN LATCH',
        ]);
        $submittedDmi = DmiLog::create([
            'dja_id' => $djaDmi->id,
            'dmi_number' => 'DMI-SUB-01',
            'aircraft_registration' => 'PK-SUB',
            'description' => 'OVERHEAD BIN LATCH',
            'plan_station' => 'CGK',
            'act_station' => 'CGK',
            'status' => 'Closed',
            'man_hour' => 1.5,
            'date' => '2026-10-14',
            'is_submitted' => true,
        ]);

        // Uncheck all in Quick Filter WO & DMI
        Livewire::actingAs($admin)
            ->test(Index::class)
            ->call('openQuickFilterModal', 'wo')
            ->set('quickFilterCheckedKeys', [])
            ->call('applyQuickFilter');

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->call('openQuickFilterModal', 'dmi')
            ->set('quickFilterCheckedKeys', [])
            ->call('applyQuickFilter');

        // Both submitted logs and their parent DJA records must remain completely intact (not deleted, not unlinked)
        $submittedWo->refresh();
        $submittedDmi->refresh();
        $this->assertTrue(DailyJobAssignment::where('id', $djaWo->id)->exists());
        $this->assertTrue(DailyJobAssignment::where('id', $djaDmi->id)->exists());
        $this->assertSame($djaWo->id, $submittedWo->dja_id);
        $this->assertSame('Open', $submittedWo->status);
        $this->assertSame('LT', $submittedWo->hold_reason_category);
        $this->assertEquals(2.5, (float) $submittedWo->man_hour);
        $this->assertSame($djaDmi->id, $submittedDmi->dja_id);
        $this->assertSame('Closed', $submittedDmi->status);
        $this->assertEquals(1.5, (float) $submittedDmi->man_hour);
    }

    public function test_apply_quick_filter_with_active_search_does_not_purge_hidden_imported_dja_items(): void
    {
        $admin = $this->admin();

        $djaHit = DailyJobAssignment::create([
            'task_id' => 'WO-IMP-HIT',
            'job_type' => 'R01/WO',
            'aircraft_registration' => 'PK-GQA',
            'station' => 'CGK',
            'date' => '2026-10-14',
            'description' => 'GALLEY LATCH REPAIR',
        ]);
        WoLog::create([
            'dja_id' => $djaHit->id,
            'wo_number' => 'WO-IMP-HIT',
            'aircraft_registration' => 'PK-GQA',
            'task_card' => 'TC-11-GALLEY-IMP',
            'description' => 'GALLEY LATCH REPAIR',
            'plan_station' => 'CGK',
            'status' => 'Open',
            'date' => '2026-10-14',
            'is_submitted' => false,
        ]);

        $djaHidden = DailyJobAssignment::create([
            'task_id' => 'WO-IMP-HID',
            'job_type' => 'R01/WO',
            'aircraft_registration' => 'PK-GQB',
            'station' => 'CGK',
            'date' => '2026-10-14',
            'description' => 'CABIN CARPET REPLACE',
        ]);
        WoLog::create([
            'dja_id' => $djaHidden->id,
            'wo_number' => 'WO-IMP-HID',
            'aircraft_registration' => 'PK-GQB',
            'task_card' => 'TC-22-CARPET-IMP',
            'description' => 'CABIN CARPET REPLACE',
            'plan_station' => 'CGK',
            'status' => 'Open',
            'date' => '2026-10-14',
            'is_submitted' => false,
        ]);

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->call('openQuickFilterModal', 'wo')
            ->set('quickFilterSearch', 'GALLEY')
            ->set('quickFilterCheckedKeys', [])
            ->call('applyQuickFilter');

        $this->assertFalse(DailyJobAssignment::where('task_id', 'WO-IMP-HIT')->exists());
        $this->assertFalse(WoLog::where('wo_number', 'WO-IMP-HIT')->exists());

        $this->assertTrue(DailyJobAssignment::where('task_id', 'WO-IMP-HID')->exists());
        $this->assertTrue(WoLog::where('wo_number', 'WO-IMP-HID')->exists());
    }

    public function test_clear_current_review_bucket_clears_stuck_review_reject_and_decided_rows_and_ignores_on_resync(): void
    {
        $admin = $this->admin();

        $this->fakeSheets([
            'DJA' => [
                self::WO_HEADER,
                ['1', 'LINE', 'PK-GQA', 'WO-STUCK-01', 'HT', 'TC-72-STUCK', 'ENGINE OIL SERVICING', 'ENGINE OIL', '1', 'ID', 'B737', 'CGK', '', '', 'Open'],
            ],
            'DJA DMI' => [
                self::DMI_HEADER,
                ['1', 'LINE', 'PK-GQB', 'DMI-STUCK-02', 'C', 'HYDRAULIC TRANSDUCER', '29-10', 'CGK', '2026-10-14', 'Open'],
            ],
            'DJA NSRD' => [
                self::NSRDI_HEADER,
                ['1', 'LINE', 'PK-GQC', 'NSR-NOCAT-03', 'UNSPECIFIED FINDING', '', '2026-10-14', 'CGK', 'Open'],
                ['2', 'AVIONICS', 'PK-GQC', 'NSR-REJ-04', 'RADAR CALIBRATION', 'AVIONICS', '2026-10-14', 'CGK', 'Open'],
            ],
        ]);

        app(GoogleSheetsSyncService::class)->syncDja(self::SHEET);

        $this->assertSame(3, DjaSyncReview::whereNull('decision')->where('bucket', 'review')->count());
        $this->assertSame(1, DjaSyncReview::whereNull('decision')->where('bucket', 'reject')->count());

        // Add a decided row to verify decided tab can also be cleared cleanly
        DjaSyncReview::create([
            'row_key' => DjaSyncReview::keyFor('DJA', 'WO-DECIDED-05', 'PK-GQA', 'OLD DECIDED ITEM'),
            'tab' => 'DJA',
            'kind' => 'wo',
            'task_id' => 'WO-DECIDED-05',
            'aircraft_registration' => 'PK-GQA',
            'description' => 'OLD DECIDED ITEM',
            'bucket' => 'review',
            'decision' => 'rejected',
            'rule' => 'manual.rejected',
            'reason' => 'Rejected earlier',
            'payload' => ['kind' => 'wo', 'task_id' => 'WO-DECIDED-05'],
            'last_seen_at' => now(),
        ]);

        // Clear 'review' bucket
        Livewire::actingAs($admin)
            ->test(Index::class)
            ->set('activeTab', 'review')
            ->set('reviewFilter', 'review')
            ->call('clearCurrentReviewBucket')
            ->assertDispatched('notify');

        $this->assertSame(0, DjaSyncReview::whereNull('decision')->where('bucket', 'review')->count());
        $this->assertSame(1, DjaSyncReview::whereNull('decision')->where('bucket', 'reject')->count());

        // Clear 'reject' bucket
        Livewire::actingAs($admin)
            ->test(Index::class)
            ->set('activeTab', 'review')
            ->set('reviewFilter', 'reject')
            ->call('clearCurrentReviewBucket')
            ->assertDispatched('notify');

        $this->assertSame(0, DjaSyncReview::whereNull('decision')->where('bucket', 'reject')->count());

        // Clear 'decided' bucket
        Livewire::actingAs($admin)
            ->test(Index::class)
            ->set('activeTab', 'review')
            ->set('reviewFilter', 'decided')
            ->call('clearCurrentReviewBucket')
            ->assertDispatched('notify');

        $this->assertSame(0, DjaSyncReview::count());
        $this->assertSame(1, DjaFilterIgnore::where('kind', 'wo')->count());
        $this->assertSame(1, DjaFilterIgnore::where('kind', 'dmi')->count());
        $this->assertSame(2, DjaFilterIgnore::where('kind', 'nsrdi')->count());

        // Re-sync the exact same sheets: cleared pending rows (WO, DMI, and both NSRDI rows) stay ignored
        $resync = app(GoogleSheetsSyncService::class)->syncDja(self::SHEET);
        $this->assertSame(0, DjaSyncReview::count());
        $this->assertSame(4, $resync['stats']['ignored']);
    }

    public function test_quick_filter_filters_unplanned_wo_and_dmi_with_unplanned_badge_and_stores_without_planned_dja(): void
    {
        $admin = $this->admin();

        $spreadsheet = new Spreadsheet;
        $woSheet = $spreadsheet->getActiveSheet();
        $woSheet->setTitle('Unplanned WO');
        $woSheet->fromArray([
            ['DATE', '2026-12-10'],
            ['NO', 'WG', 'AC REG', 'WO NO', 'WO CAT', 'TASK CARD', 'TASK CARD DESCRIPTION', 'WO DESCRIPTION', 'PLAN STA', 'ACT STA', 'PLAN DATE', 'CLOSE DATE', 'STATUS'],
            ['1', 'CABIN', 'PK-GQA', 'WO-UNP-CBM', 'CBM', 'TC-25-UNP-SEAT', 'REPLACE SEAT COVER UNPLANNED', 'REPLACE SEAT COVER UNPLANNED', 'CGK', 'CGK', '2026-12-08', '2026-12-09', 'Closed'],
            ['2', 'LINE', 'PK-GQB', 'WO-UNP-ENG', 'HT', 'TC-72-UNP-ENG', 'ENGINE OIL SERVICING UNPLANNED', 'ENGINE OIL SERVICING UNPLANNED', 'SUB', 'SUB', '2026-11-29', '2026-11-29', 'Closed'],
        ]);

        $dmiSheet = $spreadsheet->createSheet();
        $dmiSheet->setTitle('Unplaned DMI');
        $dmiSheet->fromArray([
            ['DATE', '2026-12-10'],
            ['NO', 'WG', 'AC REG', 'DMI NO', 'DMI CAT', 'DMI DESCRIPTION', 'ATA', 'PLAN STA', 'ACT STA', 'PLAN DATE', 'CLOSE DATE', 'STATUS'],
            ['1', 'CABIN', 'PK-GQC', 'DMI-UNP-CBM', 'B', 'CABIN CARPET TEAR UNPLANNED', '25-20', 'CGK', 'CGK', '2026-12-07', '2026-12-09', 'Closed'],
            ['2', 'LINE', 'PK-GQD', 'DMI-UNP-HYD', 'C', 'HYDRAULIC SENSOR UNPLANNED', '29-10', 'SUB', 'SUB', '2026-11-28', '2026-11-28', 'Closed'],
        ]);

        $tmpPath = tempnam(sys_get_temp_dir(), 'dja_qf_unp_').'.xlsx';
        (new Xlsx($spreadsheet))->save($tmpPath);

        try {
            app(DjaWorkbookImporter::class)->import($tmpPath, 'R01 DJA 10 DESEMBER 2026.xlsx');

            $this->assertSame(0, WoLog::count());
            $this->assertSame(0, DmiLog::count());
            $this->assertSame(0, DailyJobAssignment::count());
            $this->assertSame(4, DjaSyncReview::whereNull('decision')->count());
            $this->assertSame(
                4,
                DjaSyncReview::whereNull('decision')->get()->filter(fn (DjaSyncReview $r): bool => ! empty($r->payload['is_unplanned']))->count()
            );

            $seatCardKey = DjaDescriptionFilter::normalizeKey('TC-25-UNP-SEAT');
            $woModal = Livewire::actingAs($admin)
                ->test(Index::class)
                ->call('openQuickFilterModal', 'wo');

            $woHtml = $woModal->html();
            $this->assertStringContainsString('antrian Unplanned', $woHtml);
            $this->assertStringContainsString('TC-25-UNP-SEAT', $woHtml);

            $woModal->set('quickFilterCheckedKeys', [$seatCardKey])
                ->call('applyQuickFilter', false)
                ->assertSet('isQuickFilterOpen', false);

            $this->assertSame(1, WoLog::count());
            $savedWo = WoLog::where('wo_number', 'WO-UNP-CBM')->firstOrFail();
            $this->assertNull($savedWo->dja_id);
            $this->assertSame('2026-12-10', $savedWo->date?->toDateString());
            $this->assertSame('2026-12-10', $savedWo->plan_date?->toDateString());
            $this->assertSame(0, DailyJobAssignment::count());
            $this->assertSame(1, DjaFilterIgnore::where('kind', 'wo')->count());

            $carpetKey = DjaDescriptionFilter::normalizeKey('CABIN CARPET TEAR UNPLANNED');
            $dmiModal = Livewire::actingAs($admin)
                ->test(Index::class)
                ->call('openQuickFilterModal', 'dmi');

            $dmiHtml = $dmiModal->html();
            $this->assertStringContainsString('antrian Unplanned', $dmiHtml);
            $this->assertStringContainsString('CABIN CARPET TEAR UNPLANNED', $dmiHtml);

            $dmiModal->set('quickFilterCheckedKeys', [$carpetKey])
                ->call('applyQuickFilter', false)
                ->assertSet('isQuickFilterOpen', false);

            $this->assertSame(1, DmiLog::count());
            $savedDmi = DmiLog::where('dmi_number', 'DMI-UNP-CBM')->firstOrFail();
            $this->assertNull($savedDmi->dja_id);
            $this->assertSame('2026-12-10', $savedDmi->date?->toDateString());
            $this->assertSame('2026-12-10', $savedDmi->plan_date?->toDateString());
            $this->assertSame(0, DailyJobAssignment::count());
            $this->assertSame(1, DjaFilterIgnore::where('kind', 'dmi')->count());
        } finally {
            @unlink($tmpPath);
        }
    }
}

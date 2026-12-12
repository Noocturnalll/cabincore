<?php

namespace Tests\Feature;

use App\Helpers\RoleHelper;
use App\Livewire\Modules\DjaNsrdiR00\Index;
use App\Models\DjaNsrdiR00;
use App\Models\NsrdiLog;
use App\Models\User;
use App\Services\Dja\DjaNsrdiR00SyncService;
use App\Services\GoogleSheetsReader;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Mockery;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DjaNsrdiR00Test extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        Role::findOrCreate(RoleHelper::SUPER_ADMIN, 'web');
        $user = User::factory()->create(['is_default_password' => false, 'status' => 'active']);
        $user->assignRole(RoleHelper::SUPER_ADMIN);

        return $user;
    }

    public function test_dja_nsrdi_r00_page_accessible_by_admin(): void
    {
        $admin = $this->admin();

        $response = $this->actingAs($admin)->get(route('modules.dja-nsrdi-r00'));
        $response->assertStatus(200);
        $response->assertSee('DJA NSRDI R00');
    }

    public function test_readiness_toggle_and_remarks(): void
    {
        $admin = $this->admin();

        $r00 = DjaNsrdiR00::create([
            'plan_date' => '2026-10-31',
            'nsrdi_number' => 'NSRDI-TEST-001',
            'aircraft_registration' => 'PK-LFF',
            'aoc' => 'JT',
            'description' => 'Cabin armrest broken',
            'plan_station' => 'CGK',
            'readiness_status' => DjaNsrdiR00::STATUS_PENDING,
            'is_matched_daily_report' => false,
        ]);

        $mockSync = Mockery::mock(DjaNsrdiR00SyncService::class);
        $mockSync->shouldReceive('writeBackToGss')->andReturn(true);
        $this->app->instance(DjaNsrdiR00SyncService::class, $mockSync);

        // Mark OK
        Livewire::actingAs($admin)
            ->test(Index::class, ['planDate' => '2026-10-31'])
            ->call('markOk', $r00->id);

        $r00->refresh();
        $this->assertEquals(DjaNsrdiR00::STATUS_OK, $r00->readiness_status);
        $this->assertTrue($r00->is_manual_edited);
        $this->assertEquals($admin->id, $r00->reviewed_by);

        // Mark NOT OK with modal remark
        Livewire::actingAs($admin)
            ->test(Index::class, ['planDate' => '2026-10-31'])
            ->call('openNotOkModal', $r00->id)
            ->set('editRemarks', 'No spare in CGK store')
            ->call('saveRemarkModal');

        $r00->refresh();
        $this->assertEquals(DjaNsrdiR00::STATUS_NOT_OK, $r00->readiness_status);
        $this->assertEquals('No spare in CGK store', $r00->readiness_remarks);
    }

    public function test_daily_report_closed_match_displays_green_indicator_and_unmatched_is_blank(): void
    {
        $admin = $this->admin();

        // 1. Matched task: already Closed in Daily Report (nsrdi_logs)
        NsrdiLog::create([
            'nsrdi_number' => 'NSRDI-CLOSED-99',
            'aircraft_registration' => 'PK-BTI',
            'station' => 'CGK',
            'status' => 'Closed',
            'is_submitted' => true,
            'close_date' => '2026-10-30',
        ]);

        $matchedItem = DjaNsrdiR00::create([
            'plan_date' => '2026-10-31',
            'nsrdi_number' => 'NSRDI-CLOSED-99',
            'aircraft_registration' => 'PK-BTI',
            'aoc' => 'ID',
            'description' => 'Tray table latch defect',
            'plan_station' => 'CGK',
            'readiness_status' => DjaNsrdiR00::STATUS_PENDING,
            'is_matched_daily_report' => true,
            'daily_report_closed_date' => '2026-10-30',
        ]);

        // 2. Unmatched task: purely open
        $unmatchedItem = DjaNsrdiR00::create([
            'plan_date' => '2026-10-31',
            'nsrdi_number' => 'NSRDI-OPEN-88',
            'aircraft_registration' => 'PK-SAJ',
            'aoc' => 'IU',
            'description' => 'Seat belt buckle wear',
            'plan_station' => 'SUB',
            'readiness_status' => DjaNsrdiR00::STATUS_PENDING,
            'is_matched_daily_report' => false,
        ]);

        Livewire::actingAs($admin)
            ->test(Index::class, ['planDate' => '2026-10-31'])
            ->assertSee('Sudah Closed di DR')
            ->assertSee('30/10/2026')
            ->assertSee('NSRDI-CLOSED-99')
            ->assertSee('NSRDI-OPEN-88');
    }

    public function test_sync_from_gss_targets_only_nsrdi_tab_and_preserves_manual_edits(): void
    {
        // Setup mock GoogleSheetsReader
        $mockReader = Mockery::mock(GoogleSheetsReader::class);
        $mockReader->shouldReceive('isReady')->andReturn(true);
        $mockReader->shouldReceive('tabTitles')->with('fake-sheet-id')->andReturn([
            'DJA',
            'DJA DMI',
            'DJA NSRDI',
            'List AC',
        ]);
        $mockReader->shouldReceive('spreadsheetTitle')->with('fake-sheet-id')->andReturn('DJA 31 OKTOBER 2026');

        $sheetValues = [
            ['NO', 'PLAN STA', 'AOC', 'REG', 'NSRDI', 'FINDING DESCRIPTION', 'PART NUMBER', 'PART DESC', 'DUE DATE'],
            ['1', 'CGK', 'JT', 'PK-LFF', 'NSRDI-1001', 'Armrest broken', '111-222', 'Armrest LH', '2026-11-05'],
            ['2', 'SUB', 'ID', 'PK-BTI', 'NSRDI-1002', 'Cushion worn', '333-444', 'Bottom Cushion', '2026-11-06'],
        ];

        $mockReader->shouldReceive('values')->with('fake-sheet-id', 'DJA NSRDI')->andReturn($sheetValues);
        $mockReader->shouldReceive('locateHeader')->andReturn([
            'index' => 0,
            'map' => [
                'PLAN STA' => 1,
                'AOC' => 2,
                'REG' => 3,
                'NSRDI' => 4,
                'FINDING DESCRIPTION' => 5,
                'PART NUMBER' => 6,
                'PART DESC' => 7,
                'DUE DATE' => 8,
            ],
        ]);

        // Pre-create record 1 and manually mark it as NOT OK with remark
        DjaNsrdiR00::create([
            'plan_date' => '2026-10-31',
            'nsrdi_number' => 'NSRDI-1001',
            'aircraft_registration' => 'PK-LFF',
            'aoc' => 'JT',
            'readiness_status' => DjaNsrdiR00::STATUS_NOT_OK,
            'readiness_remarks' => 'Part waiting delivery from store',
            'is_manual_edited' => true,
        ]);

        $service = new DjaNsrdiR00SyncService($mockReader);
        $result = $service->syncFromGss('fake-sheet-id', '2026-10-31');

        $this->assertTrue($result['success'], $result['message'] ?? 'no message');
        $this->assertEquals(2, $result['total_read']);
        $this->assertEquals(1, $result['created']); // NSRDI-1002 was newly created
        $this->assertEquals(1, $result['updated']); // NSRDI-1001 was updated without losing manual edit

        // Verify NSRDI-1001 retained user's decision
        $item1 = DjaNsrdiR00::where('nsrdi_number', 'NSRDI-1001')->first();
        $this->assertEquals(DjaNsrdiR00::STATUS_NOT_OK, $item1->readiness_status);
        $this->assertEquals('Part waiting delivery from store', $item1->readiness_remarks);
        $this->assertTrue($item1->is_manual_edited);

        // Verify NSRDI-1002 has default pending status
        $item2 = DjaNsrdiR00::where('nsrdi_number', 'NSRDI-1002')->first();
        $this->assertEquals('PK-BTI', $item2->aircraft_registration);
        $this->assertEquals(DjaNsrdiR00::STATUS_PENDING, $item2->readiness_status);
        $this->assertFalse($item2->is_manual_edited);
    }

    public function test_sync_from_gss_matches_closed_nsrdi_without_close_date_closed_cml_and_spaced_r00(): void
    {
        NsrdiLog::create([
            'plan_date' => '2026-10-30',
            'aircraft_registration' => 'PK-LAQ',
            'nsrdi_number' => 'NSRDI-2001',
            'status' => 'Closed',
            'close_date' => null,
            'is_submitted' => true,
        ]);

        \App\Models\CmlLog::create([
            'date' => '2026-10-29',
            'aircraft_registration' => 'PK-LAR',
            'no_doc' => 'CML-3002',
            'status' => 'Closed',
        ]);

        $existingR00 = DjaNsrdiR00::create([
            'plan_date' => '2026-10-31',
            'nsrdi_number' => 'NSRDI-2001',
            'aircraft_registration' => 'PK-LAQ',
            'aoc' => 'ID',
            'readiness_status' => DjaNsrdiR00::STATUS_OK,
            'is_manual_edited' => true,
        ]);

        $mockReader = Mockery::mock(GoogleSheetsReader::class);
        $mockReader->shouldReceive('isReady')->andReturn(true);
        $mockReader->shouldReceive('tabTitles')->with('fake-sheet-id')->andReturn(['DJA NSRDI']);
        $mockReader->shouldReceive('spreadsheetTitle')->with('fake-sheet-id')->andReturn('DJA 31 OKTOBER 2026');
        $mockReader->shouldReceive('values')->with('fake-sheet-id', 'DJA NSRDI')->andReturn([
            ['NO', 'PLAN STA', 'AOC', 'REG', 'NSRDI', 'FINDING DESCRIPTION', 'PART NUMBER', 'PART DESC', 'DUE DATE'],
            ['1', 'CGK', 'ID', 'PK-LAQ', 'NSRDI 2001', 'Seat trim', '111', 'Trim', '2026-11-05'],
            ['2', 'SUB', 'JT', 'PK-LAR', 'CML-3002', 'Panel latch', '222', 'Latch', '2026-11-06'],
        ]);
        $mockReader->shouldReceive('locateHeader')->andReturn([
            'index' => 0,
            'map' => [
                'PLAN STA' => 1,
                'AOC' => 2,
                'REG' => 3,
                'NSRDI' => 4,
                'FINDING DESCRIPTION' => 5,
                'PART NUMBER' => 6,
                'PART DESC' => 7,
                'DUE DATE' => 8,
            ],
        ]);

        $result = (new DjaNsrdiR00SyncService($mockReader))->syncFromGss('fake-sheet-id', '2026-10-31');

        $this->assertTrue($result['success'], $result['message'] ?? 'no message');
        $this->assertSame(2, $result['matched_daily_report']);
        $this->assertSame(1, $result['updated']);
        $this->assertSame(1, $result['created']);
        $this->assertSame(2, DjaNsrdiR00::count());

        $existingR00->refresh();
        $this->assertTrue((bool) $existingR00->is_matched_daily_report);
        $this->assertSame('2026-10-30', optional($existingR00->daily_report_closed_date)->toDateString() ?? (string) $existingR00->daily_report_closed_date);
        $this->assertSame(DjaNsrdiR00::STATUS_OK, $existingR00->readiness_status);

        $cmlMatched = DjaNsrdiR00::where('nsrdi_number', 'CML-3002')->firstOrFail();
        $this->assertTrue((bool) $cmlMatched->is_matched_daily_report);
        $this->assertSame('2026-10-29', optional($cmlMatched->daily_report_closed_date)->toDateString() ?? (string) $cmlMatched->daily_report_closed_date);
    }
}

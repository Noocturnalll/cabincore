<?php

namespace Tests\Feature;

use App\Helpers\RoleHelper;
use App\Livewire\Modules\CmlLog\Index as CmlPage;
use App\Livewire\Modules\DailyReport\Index as DailyReportPage;
use App\Livewire\Modules\NsrdiLog\Index as NsrdiPage;
use App\Livewire\Modules\WoLog\Index as WoPage;
use App\Models\AuditLog;
use App\Models\CmlLog;
use App\Models\DailyJobAssignment;
use App\Models\DmiLog;
use App\Models\NsrdiLog;
use App\Models\RoleTier;
use App\Models\SheetSyncLog;
use App\Models\User;
use App\Models\WoLog;
use App\Models\DjaDescriptionFilter;
use App\Services\Dja\DjaPersister;
use App\Services\Dja\UnplannedSheetPusher;
use App\Services\GoogleSheetsReader;
use App\Services\GoogleSheetsSyncService;
use Database\Seeders\RegistryPermissionSeeder;
use Google\Service\Sheets;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Mockery;
use Tests\TestCase;

class LocalLogDeletionAndGssSyncTest extends TestCase
{
    use RefreshDatabase;

    private const SHEET = '1TestSheetLocalDeleteAndGssSync';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RegistryPermissionSeeder::class);
    }

    private function admin(): User
    {
        $user = User::factory()->create(['status' => 'active', 'is_default_password' => false]);
        $user->assignRole(RoleHelper::SUPER_ADMIN);

        return $user;
    }

    public function test_deleting_from_wo_nsrdi_cml_and_daily_report_only_deletes_local_db_and_never_touches_gss(): void
    {
        Carbon::setTestNow('2026-12-16 10:00:00');
        $activeDate = DjaPersister::activeDate();
        $pastDate = '2026-12-14';
        $admin = $this->admin();

        $syncMock = Mockery::mock(GoogleSheetsSyncService::class);
        $syncMock->shouldNotReceive('pushSync');
        $syncMock->shouldNotReceive('syncDja');
        $this->app->instance(GoogleSheetsSyncService::class, $syncMock);

        $pusherMock = Mockery::mock(UnplannedSheetPusher::class);
        $pusherMock->shouldNotReceive('push');
        $this->app->instance(UnplannedSheetPusher::class, $pusherMock);

        // 1. Delete Planned WO from WO module -> deletes WoLog + soft-deletes orphaned DJA
        $djaWo = DailyJobAssignment::create([
            'task_id' => 'WO-DEL-1', 'date' => $activeDate, 'aircraft_registration' => 'PK-DEL',
            'job_type' => 'R01/WO', 'station' => 'CGK', 'source_spreadsheet_id' => self::SHEET,
        ]);
        $woLog = WoLog::create([
            'dja_id' => $djaWo->id, 'wo_number' => 'WO-DEL-1', 'aircraft_registration' => 'PK-DEL',
            'plan_station' => 'CGK', 'date' => $activeDate, 'status' => 'Open',
        ]);

        Livewire::actingAs($admin)->test(WoPage::class)->call('deleteLog', $woLog->id);

        $this->assertNull(WoLog::find($woLog->id));
        $this->assertSoftDeleted('daily_job_assignments', ['id' => $djaWo->id]);
        $this->assertStringContainsString('(GSS R01 tidak berubah)', (string) AuditLog::latest('id')->value('description'));

        // 2. Delete Planned NSRDI from NSRDI module when another child shares DJA -> DJA is preserved
        $djaShared = DailyJobAssignment::create([
            'task_id' => 'NSRDI-DEL-1', 'date' => $activeDate, 'aircraft_registration' => 'PK-SHR',
            'job_type' => 'AOC/NSRDI', 'station' => 'CGK', 'source_spreadsheet_id' => self::SHEET,
        ]);
        $nsrdiMain = NsrdiLog::create([
            'dja_id' => $djaShared->id, 'nsrdi_number' => 'NSRDI-DEL-1', 'aircraft_registration' => 'PK-SHR',
            'plan_station' => 'CGK', 'plan_date' => $activeDate, 'report_date' => $activeDate, 'category' => 'CBM', 'status' => 'Open',
        ]);
        $nsrdiSibling = NsrdiLog::create([
            'dja_id' => $djaShared->id, 'nsrdi_number' => 'NSRDI-DEL-1B', 'aircraft_registration' => 'PK-SHR',
            'plan_station' => 'CGK', 'plan_date' => $activeDate, 'report_date' => $activeDate, 'category' => 'CBM', 'status' => 'Open',
        ]);

        Livewire::actingAs($admin)->test(NsrdiPage::class)->call('deleteLog', $nsrdiMain->id);

        $this->assertNull(NsrdiLog::find($nsrdiMain->id));
        $this->assertNotNull(DailyJobAssignment::find($djaShared->id), 'DJA must stay alive while another child still links to it');
        Livewire::actingAs($admin)->test(NsrdiPage::class)->call('deleteLog', $nsrdiSibling->id);
        $this->assertSoftDeleted('daily_job_assignments', ['id' => $djaShared->id]);

        // 3. Delete submitted WO & bulk delete submitted DMI from Daily Report
        $drDjaWo = DailyJobAssignment::create([
            'task_id' => 'DR-WO-1', 'date' => $pastDate, 'aircraft_registration' => 'PK-DR1',
            'job_type' => 'R01/WO', 'station' => 'CGK', 'source_spreadsheet_id' => self::SHEET,
        ]);
        $drWo = WoLog::create([
            'dja_id' => $drDjaWo->id, 'wo_number' => 'DR-WO-1', 'aircraft_registration' => 'PK-DR1',
            'plan_station' => 'CGK', 'date' => $pastDate, 'status' => 'Closed', 'is_submitted' => true,
        ]);
        $drDmi1 = DmiLog::create([
            'dmi_number' => 'DR-DMI-1', 'aircraft_registration' => 'PK-DR2',
            'plan_station' => 'SUB', 'date' => $pastDate, 'status' => 'Closed', 'is_submitted' => true,
        ]);
        $drDmi2 = DmiLog::create([
            'dmi_number' => 'DR-DMI-2', 'aircraft_registration' => 'PK-DR3',
            'plan_station' => 'SUB', 'date' => $pastDate, 'status' => 'Closed', 'is_submitted' => true,
        ]);

        Livewire::actingAs($admin)->test(DailyReportPage::class)
            ->call('setTab', 'wo')
            ->call('deleteLog', 'wo', $drWo->id);

        $this->assertNull(WoLog::find($drWo->id));
        $this->assertSoftDeleted('daily_job_assignments', ['id' => $drDjaWo->id]);

        Livewire::actingAs($admin)->test(DailyReportPage::class)
            ->call('setTab', 'dmi')
            ->set('selectedLogs', [(string) $drDmi1->id, (string) $drDmi2->id])
            ->call('deleteSelectedLogs');

        $this->assertNull(DmiLog::find($drDmi1->id));
        $this->assertNull(DmiLog::find($drDmi2->id));

        // 4. Delete single & bulk CML logs from CML module
        $cml1 = CmlLog::create(['date' => $activeDate, 'station' => 'CGK', 'aircraft_registration' => 'PK-CM1', 'no_doc' => 'CML-1', 'kind' => 'CML', 'status' => 'Closed']);
        $cml2 = CmlLog::create(['date' => $activeDate, 'station' => 'CGK', 'aircraft_registration' => 'PK-CM2', 'no_doc' => 'CML-2', 'kind' => 'CML', 'status' => 'Closed']);
        $cml3 = CmlLog::create(['date' => $activeDate, 'station' => 'CGK', 'aircraft_registration' => 'PK-CM3', 'no_doc' => 'CML-3', 'kind' => 'CML', 'status' => 'Closed']);

        Livewire::actingAs($admin)->test(CmlPage::class)
            ->call('deleteLog', $cml1->id)
            ->set('selectedLogs', [(string) $cml2->id, (string) $cml3->id])
            ->call('deleteSelectedLogs');

        $this->assertSame(0, CmlLog::whereIn('id', [$cml1->id, $cml2->id, $cml3->id])->count());
    }

    public function test_view_only_and_wrong_station_users_cannot_delete_logs(): void
    {
        $picRole = \Spatie\Permission\Models\Role::findOrCreate(RoleHelper::PIC_CABIN, 'web');
        RoleTier::create([
            'role_id' => $picRole->id, 'tier_level' => 1, 'tier_name' => 'Observer',
            'is_view_only' => true, 'sta_scope_mode' => RoleTier::SCOPE_ALL, 'is_active' => true,
        ]);
        $viewOnly = User::factory()->create(['status' => 'active', 'is_default_password' => false]);
        $viewOnly->assignRole($picRole);

        $subRole = \Spatie\Permission\Models\Role::findOrCreate('PIC Cabin Writer', 'web');
        $subRole->givePermissionTo(['menu.cabin.daily_report', 'menu.cabin.daily_report.manage', 'menu.cabin.wo', 'menu.cabin.wo.manage']);
        $picSub = User::factory()->create(['status' => 'active', 'is_default_password' => false, 'station' => 'SUB']);
        $picSub->assignRole($subRole);

        $dja = DailyJobAssignment::create([
            'task_id' => 'WO-AUTH-1', 'date' => DjaPersister::activeDate(), 'aircraft_registration' => 'PK-AUT',
            'job_type' => 'R01/WO', 'station' => 'CGK',
        ]);
        $woCgk = WoLog::create([
            'dja_id' => $dja->id, 'wo_number' => 'WO-AUTH-1', 'aircraft_registration' => 'PK-AUT',
            'plan_station' => 'CGK', 'date' => DjaPersister::activeDate(), 'status' => 'Open', 'is_submitted' => true,
        ]);

        Livewire::actingAs($viewOnly)->test(DailyReportPage::class)
            ->call('deleteLog', 'wo', $woCgk->id)
            ->assertForbidden();

        Livewire::actingAs($picSub)->test(DailyReportPage::class)
            ->call('deleteLog', 'wo', $woCgk->id)
            ->assertForbidden();

        $this->assertNotNull(WoLog::find($woCgk->id));
    }

    public function test_deleting_task_in_gss_r01_and_syncing_deletes_both_dja_and_local_log(): void
    {
        DjaDescriptionFilter::register('wo', 'Replace seat cover');

        $djaStay = DailyJobAssignment::create([
            'task_id' => 'WO-KEEP', 'date' => '2026-12-15', 'aircraft_registration' => 'PK-K1',
            'job_type' => 'R01/WO', 'station' => 'CGK', 'source_spreadsheet_id' => self::SHEET,
        ]);
        $woKeep = WoLog::create([
            'dja_id' => $djaStay->id, 'wo_number' => 'WO-KEEP', 'aircraft_registration' => 'PK-K1',
            'plan_station' => 'CGK', 'date' => '2026-12-15', 'status' => 'Open',
        ]);

        $djaGone = DailyJobAssignment::create([
            'task_id' => 'WO-GONE-FROM-GSS', 'date' => '2026-12-15', 'aircraft_registration' => 'PK-G1',
            'job_type' => 'R01/WO', 'station' => 'CGK', 'source_spreadsheet_id' => self::SHEET,
        ]);
        $woGone = WoLog::create([
            'dja_id' => $djaGone->id, 'wo_number' => 'WO-GONE-FROM-GSS', 'aircraft_registration' => 'PK-G1',
            'plan_station' => 'CGK', 'date' => '2026-12-15', 'status' => 'Open', 'is_submitted' => true,
        ]);

        $djaNsrdiGone = DailyJobAssignment::create([
            'task_id' => 'NSRDI-GONE-GSS', 'date' => '2026-12-15', 'aircraft_registration' => 'PK-N1',
            'job_type' => 'AOC/NSRDI', 'station' => 'CGK', 'source_spreadsheet_id' => self::SHEET,
        ]);
        $nsrdiGone = NsrdiLog::create([
            'dja_id' => $djaNsrdiGone->id, 'nsrdi_number' => 'NSRDI-GONE-GSS', 'aircraft_registration' => 'PK-N1',
            'plan_station' => 'CGK', 'plan_date' => '2026-12-15', 'report_date' => '2026-12-15', 'category' => 'CBM', 'status' => 'Open',
        ]);

        // Simulate GSS R01 now only having WO-KEEP (both WO-GONE-FROM-GSS and NSRDI-GONE-GSS were deleted in GSS)
        $reader = Mockery::mock(GoogleSheetsReader::class)->makePartial();
        $reader->shouldReceive('isReady')->andReturn(true);
        $reader->shouldReceive('service')->andReturn(Mockery::mock(Sheets::class));
        $reader->shouldReceive('spreadsheetTitle')->andReturn('DJA R01 15 DEC 2026');
        $reader->shouldReceive('tabTitles')->andReturn(['DJA']);
        $reader->shouldReceive('values')->with(self::SHEET, 'DJA')->andReturn([
            ['TASK ID', 'AC REG', 'DESCRIPTION', 'ATA', 'PLAN STA', 'STATUS'],
            ['WO-KEEP', 'PK-K1', 'Replace seat cover', '25-21', 'CGK', 'OPEN'],
        ]);
        $this->app->instance(GoogleSheetsReader::class, $reader);

        $res = app(GoogleSheetsSyncService::class)->syncDja(self::SHEET);

        $this->assertTrue($res['success']);
        $this->assertSame(2, $res['removed']);
        $this->assertNotNull(WoLog::find($woKeep->id));
        $this->assertNull(WoLog::find($woGone->id), 'Task deleted from GSS R01 must also delete linked WoLog in local DB');
        $this->assertNull(NsrdiLog::find($nsrdiGone->id), 'Task deleted from GSS R01 must also delete linked NsrdiLog in local DB');
        $this->assertSoftDeleted('daily_job_assignments', ['id' => $djaGone->id]);
        $this->assertSoftDeleted('daily_job_assignments', ['id' => $djaNsrdiGone->id]);
        $this->assertSame(2, SheetSyncLog::where('direction', 'pull')->where('event', 'deleted')->count());
    }
}

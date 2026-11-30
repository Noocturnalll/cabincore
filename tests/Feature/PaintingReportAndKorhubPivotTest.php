<?php

namespace Tests\Feature;

use App\Exports\PaintingDailyReportExport;
use App\Helpers\RoleHelper;
use App\Livewire\Modules\CmlLog\Pivot as CmlPivot;
use App\Livewire\Modules\NsrdiLog\Index;
use App\Livewire\Modules\Painting\DailyReport as PaintingDailyReport;
use App\Livewire\Modules\Reporting\Index as ReportingIndex;
use App\Models\CbmStation;
use App\Models\CmlLog;
use App\Models\NsrdiLog;
use App\Models\User;
use App\Services\Painting\PaintingReportImporter;
use App\Services\Reports\ProductionExecutiveService;
use App\Services\WhatsApp\UniversalWhatsAppReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PaintingReportAndKorhubPivotTest extends TestCase
{
    use RefreshDatabase;

    private function makeAuthorizedUser(): User
    {
        $role = Role::findOrCreate(RoleHelper::SUPER_ADMIN, 'web');
        foreach (['menu.production', 'menu.painting', 'menu.cabin.cml', 'kpi.view'] as $perm) {
            Permission::findOrCreate($perm, 'web');
        }

        $user = User::factory()->create([
            'status' => 'active',
            'is_default_password' => false,
        ]);
        $user->assignRole($role);

        return $user;
    }

    public function test_painting_report_importer_maps_all_columns_and_is_idempotent(): void
    {
        $tmpCsv = tempnam(sys_get_temp_dir(), 'paint_rep_').'.csv';
        $rows = [
            ['Id', 'Start time', 'Completion time', 'Email', 'Name', 'Date', 'OPERATOR', 'AC TYPE', 'AC REG', 'AC Status', 'STATION', 'SHIFT', 'TASK TYPE', 'DOC TYPE', 'DOC NUMBER', 'STATUS', 'DEFECT FINDING', 'ACTION TAKEN', 'START', 'FINISH', 'MP 1', 'MP 2', 'MP 3', 'MP 4', 'MP 5', 'MP 6'],
            ['9001', '', '', 'anon', '', '2026-11-25', 'SUPER AIR JET', 'A320', 'PK-SGD', 'RON', 'CGK', 'NIGHT', 'UNSCHEDULE', 'CML', 'P137469', 'CLOSED', 'PLACARD ENTRY DOOR BAD CONDITION', 'PERFORMED INSTALL PLACARD ENTRY DOOR', '21:07', '22:08', '135016', '83102118', '', '', '', ''],
            ['9002', '', '', 'anon', '', '2026-11-25', 'THAI LION', 'B737', 'HS-LGI', 'AOG', 'HM-BTH', 'DAY', 'SCHEDULE', 'AFML', 'T504059', 'OPEN', 'LH FUSELAGE PAINT PEEL OFF', 'WAITING CURING TIME', '09:00', '11:30', '131844', '', '', '', '', ''],
        ];

        $fh = fopen($tmpCsv, 'wb');
        foreach ($rows as $r) {
            fputcsv($fh, $r);
        }
        fclose($fh);

        $importer = app(PaintingReportImporter::class);
        $firstRun = $importer->import($tmpCsv, 'csv');
        $this->assertSame(2, $firstRun['imported']);
        $this->assertSame(0, $firstRun['updated']);

        // Re-importing same external_row_id updates in-place without duplicating
        $secondRun = $importer->import($tmpCsv, 'csv');
        $this->assertSame(0, $secondRun['imported']);
        $this->assertSame(2, $secondRun['updated']);
        @unlink($tmpCsv);

        $this->assertSame(2, NsrdiLog::where('category', 'PAINTING')->count());

        $first = NsrdiLog::where('external_row_id', 9001)->firstOrFail();
        $this->assertSame('SUPER AIR JET', $first->operator_name);
        $this->assertSame('IU', $first->aoc);
        $this->assertSame('A320', $first->type);
        $this->assertSame('PK-SGD', $first->aircraft_registration);
        $this->assertSame('RON', $first->ac_status);
        $this->assertSame('CGK', $first->act_station);
        $this->assertSame('NIGHT', $first->shift);
        $this->assertSame('UNSCHEDULE', $first->task_type);
        $this->assertSame('CML', $first->doc_type);
        $this->assertSame('P137469', $first->nsrdi_number);
        $this->assertSame('Closed', $first->status);
        $this->assertSame('21:07', $first->start_time);
        $this->assertSame('22:08', $first->finish_time);
        $this->assertSame('135016', $first->mp_1);
        $this->assertSame('83102118', $first->mp_2);

        $second = NsrdiLog::where('external_row_id', 9002)->firstOrFail();
        $this->assertSame('BTH', $second->act_station);
        $this->assertSame('Open', $second->status);
        $this->assertSame('SCHEDULE', $second->task_type);
        $this->assertSame('AFML', $second->doc_type);
    }

    public function test_painting_daily_report_renders_standard_columns_korhub_filter_and_export_headings(): void
    {
        $user = $this->makeAuthorizedUser();

        NsrdiLog::create([
            'external_row_id' => 101,
            'plan_date' => '2026-11-24',
            'report_date' => '2026-11-24',
            'operator_name' => 'BATIK AIR',
            'aoc' => 'ID',
            'type' => 'A320',
            'aircraft_registration' => 'PK-LAM',
            'ac_status' => 'RON',
            'plan_station' => 'SUB',
            'act_station' => 'SUB',
            'shift' => 'NIGHT',
            'task_type' => 'UNSCHEDULE',
            'doc_type' => 'CML',
            'nsrdi_number' => 'C158210',
            'status' => 'Closed',
            'description' => 'LH LOWER WING PAINT PEEL OFF',
            'action_taken' => 'PERFORM REPAINT LH LOWER WING',
            'start_time' => '20:00',
            'finish_time' => '23:00',
            'mp_1' => '83102118',
            'category' => 'PAINTING',
            'import_source' => 'painting_report',
            'is_submitted' => true,
        ]);

        Livewire::actingAs($user)
            ->test(PaintingDailyReport::class)
            ->assertSee('OPERATOR')
            ->assertSee('AC TYPE')
            ->assertSee('AC STATUS')
            ->assertSee('KORHUB')
            ->assertSee('DOC TYPE')
            ->assertSee('DEFECT FINDING')
            ->assertSee('ACTION TAKEN')
            ->assertSee('MP 1')
            ->assertSee('MP 6')
            ->assertSee('BATIK AIR')
            ->assertSee('PK-LAM')
            ->assertSee('C158210')
            ->assertSee('KORHUB 7')
            ->assertSee('PERFORM REPAINT LH LOWER WING')
            ->call('setTab', 'summary')
            ->assertSee('Rekapitulasi Aircraft Painting per Korhub')
            ->assertSee('KORHUB 7');

        $export = new PaintingDailyReportExport;
        $this->assertSame([
            'ID', 'DATE', 'OPERATOR', 'AC TYPE', 'AC REG', 'AC STATUS', 'STATION', 'KORHUB',
            'SHIFT', 'TASK TYPE', 'DOC TYPE', 'DOC NUMBER', 'STATUS', 'DEFECT FINDING',
            'ACTION TAKEN', 'START', 'FINISH', 'MP 1', 'MP 2', 'MP 3', 'MP 4', 'MP 5', 'MP 6',
        ], $export->headings());
        $this->assertCount(1, $export->collection());

        // Manual entry via Reporting (?division=painting) also populates standard Painting fields
        Livewire::actingAs($user)
            ->test(ReportingIndex::class, ['division' => 'painting'])
            ->set('reportDate', '2026-11-25')
            ->set('paintingOperator', 'LION AIR')
            ->set('paintingAcType', 'B737')
            ->set('paintingAircraftRegistration', 'PK-LQP')
            ->set('paintingAcStatus', 'RON')
            ->set('paintingStation', 'CGK')
            ->set('paintingShift', 'NIGHT')
            ->set('paintingTaskType', 'UNSCHEDULE')
            ->set('paintingDocType', 'NSRDIL')
            ->set('paintingDocNumber', 'N09988')
            ->set('paintingStatus', 'Closed')
            ->set('paintingDescription', 'RADOME EROSION')
            ->set('paintingActionTaken', 'REPAINTED RADOME')
            ->set('paintingStartTime', '22:00')
            ->set('paintingFinishTime', '01:00')
            ->set('paintingMp1', '145524')
            ->call('submitPaintingReport')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('nsrdi_logs', [
            'nsrdi_number' => 'N09988',
            'operator_name' => 'LION AIR',
            'ac_status' => 'RON',
            'doc_type' => 'NSRDIL',
            'action_taken' => 'REPAINTED RADOME',
            'mp_1' => '145524',
        ]);
    }

    public function test_cml_pivot_replaces_out_sta_area_with_korhub_and_filters_by_korhub(): void
    {
        $user = $this->makeAuthorizedUser();

        CbmStation::create([
            'station_code' => 'CGK',
            'station_name' => 'Soekarno-Hatta',
            'area' => CbmStation::AREA_BASE,
            'korhub' => RoleHelper::KORHUB_1,
            'status' => 'Aktif',
        ]);
        CbmStation::create([
            'station_code' => 'SUB',
            'station_name' => 'Juanda',
            'area' => CbmStation::AREA_OUT_A,
            'korhub' => RoleHelper::KORHUB_3,
            'status' => 'Aktif',
        ]);
        CbmStation::create([
            'station_code' => 'DPS',
            'station_name' => 'I Gusti Ngurah Rai',
            'area' => CbmStation::AREA_OUT_B,
            'korhub' => RoleHelper::KORHUB_4,
            'status' => 'Aktif',
        ]);
        CbmStation::flushCache();

        CmlLog::create([
            'date' => '2026-10-30',
            'aircraft_registration' => 'PK-LQP',
            'doc_type' => 'CML',
            'no_doc' => 'CML-SUB-01',
            'kind' => 'CML',
            'station' => 'SUB',
            'operator' => 'LION AIR',
            'description' => 'Replace seat table',
            'status' => 'Closed',
        ]);
        CmlLog::create([
            'date' => '2026-10-30',
            'aircraft_registration' => 'PK-LGF',
            'doc_type' => 'CML',
            'no_doc' => 'CML-DPS-01',
            'kind' => 'CML',
            'station' => 'DPS',
            'operator' => 'BATIK AIR',
            'description' => 'Fix lavatory lock',
            'status' => 'Closed',
        ]);

        Livewire::actingAs($user)
            ->test(CmlPivot::class, ['targetDate' => '2026-10-30'])
            ->assertSee('CML Closed per Korhub')
            ->assertSee('KORHUB 1')
            ->assertSee('KORHUB 3')
            ->assertSee('KORHUB 4')
            ->assertDontSee('Out Sta A')
            ->assertDontSee('Out Sta B')
            ->assertDontSee('Base (CGK)')
            ->set('filterArea', RoleHelper::KORHUB_3)
            ->assertSee('Juanda')
            ->assertDontSee('I Gusti Ngurah Rai');
    }

    public function test_whatsapp_report_executive_and_nsrdi_painting_use_korhub_and_painting_columns(): void
    {
        $user = $this->makeAuthorizedUser();

        NsrdiLog::create([
            'external_row_id' => 6777,
            'plan_date' => '2026-11-25',
            'report_date' => '2026-11-25',
            'operator_name' => 'THAI LION',
            'aoc' => 'SL',
            'type' => 'B737',
            'aircraft_registration' => 'HS-LGI',
            'ac_status' => 'RON',
            'plan_station' => 'DMK',
            'act_station' => 'DMK',
            'shift' => 'NIGHT',
            'task_type' => 'UNSCHEDULE',
            'doc_type' => 'AFML',
            'nsrdi_number' => 'T504059',
            'status' => 'Closed',
            'description' => 'LH FUSELAGE SKIN SURFACE PAINT PEEL OFF',
            'action_taken' => 'DO PAINT TOUCH UP LH FUSELAGE',
            'start_time' => '20:30',
            'finish_time' => '23:00',
            'mp_1' => '131844',
            'category' => 'PAINTING',
            'import_source' => 'painting_report',
            'is_submitted' => true,
        ]);

        CmlLog::create([
            'date' => '2026-11-25',
            'aircraft_registration' => 'PK-LQP',
            'doc_type' => 'CML',
            'no_doc' => 'CML-SUB-99',
            'kind' => 'CML',
            'station' => 'SUB',
            'operator' => 'LION AIR',
            'description' => 'Armrest repair',
            'status' => 'Closed',
        ]);

        // 1. WhatsApp Report for Painting & CML runs without SQL error and includes Korhub (Painting -> KORHUB 7)
        $waService = app(UniversalWhatsAppReportService::class);
        $paintWa = $waService->generateReport('painting', ['start_date' => '2026-11-25', 'end_date' => '2026-11-25']);
        $this->assertStringContainsString('REPORT OF AIRCRAFT PAINTING', $paintWa['report_text']);
        $this->assertStringContainsString('KORHUB 7', $paintWa['report_text']);
        $this->assertStringContainsString('AFML', $paintWa['report_text']);

        $cmlWa = $waService->generateReport('cml', ['start_date' => '2026-11-25', 'end_date' => '2026-11-25']);
        $this->assertStringContainsString('KORHUB 3', $cmlWa['report_text']);

        // 2. Executive report includes DMK Painting mapped into KORHUB 7 & Korhub summary matrix
        $exec = app(ProductionExecutiveService::class)->getProductionReport('2026-11-25', '2026-11-25');
        $this->assertSame(1, $exec['kpis']['painting']['total']);
        $this->assertSame('KORHUB 7', $exec['matrices']['painting_stations']['DMK']['korhub']);

        // 3. NSRDI Painting page (/modules/painting/nsrdi) renders standard Painting table columns & KORHUB 7
        Livewire::actingAs($user)
            ->test(Index::class, ['category' => 'PAINTING'])
            ->call('setTab', 'unplanned')
            ->set('dateFilter', '2026-11-25')
            ->assertSee('DEFECT FINDING')
            ->assertSee('ACTION TAKEN')
            ->assertSee('KORHUB 7')
            ->assertSee('HS-LGI')
            ->assertSee('T504059');
    }
}

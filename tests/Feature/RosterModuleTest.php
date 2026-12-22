<?php

namespace Tests\Feature;

use App\Exports\RosterMonthlyDualExport;
use App\Exports\RosterWorkbookExport;
use App\Helpers\RoleHelper;
use App\Imports\Sheets\AircraftCleaningSheetImport;
use App\Livewire\Modules\Roster\Index as RosterIndex;
use App\Models\Employee;
use App\Models\JobCrew;
use App\Models\LeaderReportImport;
use App\Models\LeaderReportRow;
use App\Models\NsrdiLog;
use App\Models\RosterEntry;
use App\Models\User;
use App\Services\Kpi\ManHourService;
use App\Services\Kpi\ReportPeriod;
use App\Services\Roster\RosterImporter;
use App\Services\Roster\RosterManpowerService;
use Carbon\Carbon;
use Database\Seeders\RegistryPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class RosterModuleTest extends TestCase
{
    use RefreshDatabase;

    private function managerUser(): User
    {
        $this->seed(RegistryPermissionSeeder::class);
        $user = User::factory()->create(['is_default_password' => false, 'status' => 'active']);
        $user->assignRole(RoleHelper::MANAGER);

        return $user;
    }

    private function createSampleWorkbook(): string
    {
        $book = new Spreadsheet;
        $code = $book->getActiveSheet();
        $code->setTitle('Code');
        foreach ([
            ['PAGI', '', 'SIANG', '', 'MALAM', '', 'OTHER', ''],
            ['P40', '08:00-17:00', 'S10', '12:00-21:00', 'M11', '19:00-07:00', 'P00', 'TRAINING'],
            ['P33', '07:00-19:00', null, null, null, null, 'OFF', 'OFF'],
        ] as $r => $row) {
            foreach ($row as $c => $v) {
                $code->setCellValue([$c + 1, $r + 1], $v);
            }
        }

        $sta = $book->createSheet();
        $sta->setTitle('CGK');
        // 1 Oct 2026 = 46296, 2 Oct = 46297, 3 Oct = 46298
        $sta->fromArray(['NO', 'EMPLOYEE', 'ID NO', 'POSITION', 46296, 46297, 46298], null, 'A2');
        $sta->fromArray(['', '', '', '', 'Thu', 'Fri', 'Sat', 'DIV'], null, 'A3');
        $sta->fromArray([1, 'BUDI SANTOSO', '83064072', 'MEKANIK', 'P40', 'TRN', 'SPD', 'CBM'], null, 'A4');
        $sta->fromArray([2, 'SARI DEWI', '83064073', 'STAFF PAINTING', 'S10', 'ASM', 'OFF', 'PAINTING'], null, 'A5');
        $sta->fromArray([3, 'ANDI WIJAYA', '83064074', 'CLEANING', 'P33', 'C', 'S', 'AIEC'], null, 'A6');

        $path = tempnam(sys_get_temp_dir(), 'rm').'.xlsx';
        (new Xlsx($book))->save($path);

        return $path;
    }

    public function test_route_permissions_and_non_working_codes_keep_manhour_capacity_accurate(): void
    {
        $manager = $this->managerUser();
        $nobody = User::factory()->create(['is_default_password' => false, 'status' => 'active']);

        $stats = (new RosterImporter)->import($this->createSampleWorkbook());

        $this->assertSame(1, $stats['stations']);
        $this->assertSame([], $stats['unknown_codes']);

        // TRN, SPD, ASM, C, S must all save shift = null
        $this->assertNull(RosterEntry::where('employee_id', '83064072')->whereDate('work_date', '2026-10-02')->value('shift'));
        $this->assertNull(RosterEntry::where('employee_id', '83064072')->whereDate('work_date', '2026-10-03')->value('shift'));
        $this->assertNull(RosterEntry::where('employee_id', '83064073')->whereDate('work_date', '2026-10-02')->value('shift'));

        // On 2026-10-02, none of the 3 sample staff are in active working shift, so ManHourService falls back to master (0 working entries)
        $capDay1 = (new ManHourService)->capacity(ReportPeriod::day(Carbon::parse('2026-10-01')));
        $this->assertSame('roster', $capDay1['source']);
        // 1 Oct: BUDI (P40 CBM PAGI 8h) + SARI (S10 PAINTING SIANG 8h) + ANDI (P33 AIEC PAGI 8h) = 24h
        $this->assertEquals(24, $capDay1['hours']);

        // 2 Oct: all 3 are non-working (TRN, ASM, C) -> falls back to master
        $capDay2 = (new ManHourService)->capacity(ReportPeriod::day(Carbon::parse('2026-10-02')));
        $this->assertSame('master', $capDay2['source']);

        $this->actingAs($nobody)->get('/modules/roster')->assertForbidden();
        $this->actingAs($manager)->get('/modules/roster')->assertOk()->assertSee('Roster &amp; Manpower', false);
    }

    public function test_interactive_cell_and_bulk_range_edits_recalculate_daily_weekly_and_monthly_counts(): void
    {
        $manager = $this->managerUser();
        (new RosterImporter)->import($this->createSampleWorkbook());

        $service = app(RosterManpowerService::class);
        $before = $service->dailySummary('2026-10-01', 'CGK');
        $this->assertSame(3, $before['kpis']['working']);
        $this->assertSame(0, $before['kpis']['training']);

        // Edit BUDI on 2026-10-01 from P40 -> TRN via Livewire
        Livewire::actingAs($manager)
            ->test(RosterIndex::class)
            ->set('date', '2026-10-01')
            ->set('month', '2026-10')
            ->call('openEditCell', '83064072', 'CGK', '2026-10-01', 'P40', '', 'BUDI SANTOSO', 'MEKANIK', 'CBM')
            ->set('editShiftCode', 'TRN')
            ->set('editNotes', 'Training Human Factor')
            ->call('saveCellEdit')
            ->assertHasNoErrors();

        $afterCell = $service->dailySummary('2026-10-01', 'CGK');
        $this->assertSame(2, $afterCell['kpis']['working']);
        $this->assertSame(1, $afterCell['kpis']['training']);
        $this->assertSame('Training Human Factor', RosterEntry::where('employee_id', '83064072')->whereDate('work_date', '2026-10-01')->value('notes'));

        // Bulk update ANDI across 2026-10-01 .. 2026-10-03 -> SPD
        Livewire::actingAs($manager)
            ->test(RosterIndex::class)
            ->call('openBulkModal', '83064074', 'CGK')
            ->set('bulkFromDate', '2026-10-01')
            ->set('bulkToDate', '2026-10-03')
            ->set('bulkShiftCode', 'SPD')
            ->set('bulkNotes', 'SPD Support BTH')
            ->call('saveBulkEdit')
            ->assertHasNoErrors();

        $daily = $service->dailySummary('2026-10-01', 'CGK');
        $this->assertSame(1, $daily['kpis']['working']);
        $this->assertSame(1, $daily['kpis']['training']);
        $this->assertSame(1, $daily['kpis']['spd']);

        $weekly = $service->weeklySummary('2026-10-01', 'CGK');
        $this->assertSame(1, $weekly['kpis']['working']);
        $this->assertSame(2, $weekly['kpis']['training']);
        $this->assertSame(4, $weekly['kpis']['spd']); // BUDI Oct-03 (1) + ANDI Oct-01..03 (3)

        $monthly = $service->monthlyMatrix('2026-10', 'CGK');
        $this->assertSame(3, count($monthly['rows']));
        $andiRow = collect($monthly['rows'])->firstWhere('employee_id', '83064074');
        $this->assertSame(3, $andiRow['counts']['SPD']);
    }

    public function test_daily_report_linkage_matches_nik_and_name_across_cbm_painting_and_aiec_and_flags_mismatch(): void
    {
        (new RosterImporter)->import($this->createSampleWorkbook());

        Employee::create(['nik' => '83064072', 'name' => 'BUDI SANTOSO', 'station' => 'CGK', 'status' => 'Aktif']);
        Employee::create(['nik' => '83064073', 'name' => 'SARI DEWI', 'station' => 'CGK', 'status' => 'Aktif']);

        $import = LeaderReportImport::create([
            'file_name' => 'lr.xlsx',
            'report_date' => '2026-10-01',
            'status' => 'applied',
        ]);

        // Duplicate CBM CML rows on leader_report_rows for 2026-10-01 (matched by NIK for BUDI) - must dedupe!
        LeaderReportRow::create([
            'import_id' => $import->id,
            'doc_type' => 'CML',
            'doc_no' => 'B90001',
            'station' => 'CGK',
            'work_date' => '2026-10-01',
            'crew' => '83064072',
            'man_hour' => 2.5,
        ]);
        LeaderReportRow::create([
            'import_id' => $import->id,
            'doc_type' => 'CML',
            'doc_no' => 'B90001',
            'station' => 'CGK',
            'work_date' => '2026-10-01',
            'crew' => '83064072',
            'man_hour' => 2.5,
        ]);

        // Painting NSRDI matched via job_crew by Employee Name on 2026-10-02 when SARI is ASM -> MISMATCH!
        $paintLog = NsrdiLog::withoutEvents(fn () => NsrdiLog::forceCreate([
            'nsrdi_number' => 'NP9901',
            'aircraft_registration' => 'PK-LQP',
            'description' => 'TOUCH UP PAINTING CABIN WALL',
            'category' => 'PAINTING',
            'status' => 'Closed',
            'act_station' => 'CGK',
            'close_date' => '2026-10-02',
            'plan_date' => '2026-10-02',
            'is_submitted' => true,
        ]));
        JobCrew::create([
            'jobable_type' => 'nsrdi_log',
            'jobable_id' => $paintLog->id,
            'employee_ref' => 'SARI DEWI',
            'man_hour' => 3.0,
            'work_date' => '2026-10-02',
            'station' => 'CGK',
        ]);

        // AIEC Cleaning imported via AircraftCleaningSheetImport with MP IDS linking by NIK
        $sheetImport = new AircraftCleaningSheetImport('DATABASE');
        $sheetImport->collection(collect([
            ['DATE', 'A/C REG', 'STA', 'SHIFT', 'ACTION TAKEN / REASON', 'NO. DOC', 'STATUS', 'MP IDS', 'ACTUAL MHRS'],
            ['2026-10-01', 'PK-LDK', 'CGK', 'Pagi', 'Transit', 'FLT-101', 'Closed', '83064074', 1.5],
        ]));

        $this->assertDatabaseHas('aircraft_cleanings', [
            'aircraft_registration' => 'PK-LDK',
            'mp_ids' => '83064074',
        ]);
        $this->assertDatabaseHas('job_crew', [
            'jobable_type' => 'aircraft_cleaning',
            'employee_ref' => '83064074',
        ]);

        $service = app(RosterManpowerService::class);
        $monthly = $service->monthlyMatrix('2026-10', 'CGK');

        $budi = collect($monthly['rows'])->firstWhere('employee_id', '83064072');
        $sari = collect($monthly['rows'])->firstWhere('employee_id', '83064073');
        $andi = collect($monthly['rows'])->firstWhere('employee_id', '83064074');

        $this->assertSame(1, $budi['dr']['cbm_jobs'], 'duplicate leader_report_rows must count once');
        $this->assertSame(1, $sari['dr']['painting_jobs']);
        $this->assertSame(1, $sari['dr']['mismatch_days'], 'SARI was scheduled ASM on 2026-10-02 while active on Painting DR');
        $this->assertSame(1, $andi['dr']['aiec_jobs']);
    }

    public function test_export_then_reimport_round_trip_preserves_schedules(): void
    {
        $manager = $this->managerUser();
        (new RosterImporter)->import($this->createSampleWorkbook());

        $binary = Excel::raw(new RosterWorkbookExport('2026-10', 'CGK'), \Maatwebsite\Excel\Excel::XLSX);
        $uploaded = UploadedFile::fake()->createWithContent('roster-2026-10.xlsx', $binary);

        RosterEntry::truncate();

        Livewire::actingAs($manager)
            ->test(RosterIndex::class)
            ->set('importFile', $uploaded)
            ->call('importWorkbook')
            ->assertHasNoErrors();

        $this->assertSame('TRN', RosterEntry::where('employee_id', '83064072')->whereDate('work_date', '2026-10-02')->value('shift_code'));
        $this->assertNull(RosterEntry::where('employee_id', '83064072')->whereDate('work_date', '2026-10-02')->value('shift'));
        $this->assertSame('ASM', RosterEntry::where('employee_id', '83064073')->whereDate('work_date', '2026-10-02')->value('shift_code'));
        $this->assertSame('PAGI', RosterEntry::where('employee_id', '83064072')->whereDate('work_date', '2026-10-01')->value('shift'));
    }

    public function test_read_only_user_cannot_mutate_roster_schedules(): void
    {
        $this->seed(RegistryPermissionSeeder::class);
        $reader = User::factory()->create(['is_default_password' => false, 'status' => 'active']);
        $reader->assignRole(RoleHelper::ADMIN_ICT);

        (new RosterImporter)->import($this->createSampleWorkbook());

        $this->actingAs($reader)->get('/modules/roster')->assertOk();

        Livewire::actingAs($reader)
            ->test(RosterIndex::class)
            ->call('openEditCell', '83064072', 'CGK', '2026-10-01', 'P40')
            ->assertForbidden();
    }

    public function test_monthly_matrix_ui_and_dual_export_headers_match_december_roster_cbm_template(): void
    {
        $manager = $this->managerUser();

        Employee::create([
            'nik' => '53030503',
            'name' => "NU'MAN ERIANDA",
            'station' => 'CGK',
            'job_title' => 'PEMBINA CABIN MAINTENANCE',
            'supervisor_name' => 'DENNIS FEBRIAN KIRANA',
            'status' => 'Aktif',
        ]);

        RosterEntry::create([
            'work_date' => '2026-12-01',
            'station' => 'CGK',
            'employee_id' => '53030503',
            'employee_name' => "NU'MAN ERIANDA",
            'position' => 'PEMBINA CABIN MAINTENANCE',
            'team' => 'CBM',
            'shift_code' => 'P40',
            'shift' => 'PAGI',
        ]);

        $matrix = app(RosterManpowerService::class)->monthlyMatrix('2026-12', 'CGK');
        $this->assertSame('DESEMBER 2026', $matrix['month_label_id']);
        $this->assertSame('SEL', $matrix['days'][0]['weekday_id']); // 2026-12-01 = Tuesday
        $this->assertSame('SAB', $matrix['days'][4]['weekday_id']); // 2026-12-05 = Saturday
        $this->assertSame('MIN', $matrix['days'][5]['weekday_id']); // 2026-12-06 = Sunday
        $this->assertSame('SEN', $matrix['days'][6]['weekday_id']); // 2026-12-07 = Monday

        Livewire::actingAs($manager)
            ->test(RosterIndex::class)
            ->set('tab', 'monthly')
            ->set('month', '2026-12')
            ->assertSee('ROSTER KERJA DESEMBER 2026 - CLUSTER CABIN MAINTENANCE')
            ->assertSeeInOrder(['No', 'Nama', 'No. Id', 'Sta', 'Jabatan', 'Under', 'R.1', '1', 'R.31', '31'])
            ->assertSee('SEL')
            ->assertSee('SAB')
            ->assertSee('MIN')
            ->assertSee('DENNIS FEBRIAN KIRANA');

        $binary = Excel::raw(new RosterMonthlyDualExport('2026-12', 'CGK'), \Maatwebsite\Excel\Excel::XLSX);
        $tmpPath = tempnam(sys_get_temp_dir(), 'rmd').'.xlsx';
        file_put_contents($tmpPath, $binary);

        try {
            $book = IOFactory::load($tmpPath);
            $ws = $book->getActiveSheet();

            $this->assertSame('DESEMBER 2026', $ws->getTitle());
            $this->assertSame('ROSTER KERJA DESEMBER 2026 - CLUSTER CABIN MAINTENANCE', $ws->getCell('A1')->getValue());
            $this->assertSame('SEL', $ws->getCell('G3')->getValue());
            $this->assertSame('SEL', $ws->getCell('H3')->getValue());
            $this->assertSame('SAB', $ws->getCell('O3')->getValue());
            $this->assertSame('MIN', $ws->getCell('Q3')->getValue());

            $this->assertSame(['No', 'Nama', 'No. Id', 'Sta', 'Jabatan', 'Under', 'R.1', 1], [
                $ws->getCell('A4')->getValue(),
                $ws->getCell('B4')->getValue(),
                $ws->getCell('C4')->getValue(),
                $ws->getCell('D4')->getValue(),
                $ws->getCell('E4')->getValue(),
                $ws->getCell('F4')->getValue(),
                $ws->getCell('G4')->getValue(),
                $ws->getCell('H4')->getValue(),
            ]);
            $this->assertSame('R.31', $ws->getCell('BO4')->getValue());
            $this->assertSame(31, $ws->getCell('BP4')->getValue());

            // Colors match DESEMBER 2026 template: Navy #1F3864 on weekdays, Red #FF0000 on weekends, Rose #E6B8B7 on weekend data
            $this->assertSame('1F3864', $ws->getStyle('A4')->getFill()->getStartColor()->getRGB());
            $this->assertSame('1F3864', $ws->getStyle('G4')->getFill()->getStartColor()->getRGB());
            $this->assertSame('FF0000', $ws->getStyle('O3')->getFill()->getStartColor()->getRGB());
            $this->assertSame('FF0000', $ws->getStyle('O4')->getFill()->getStartColor()->getRGB());
            $this->assertSame('E6B8B7', $ws->getStyle('O5')->getFill()->getStartColor()->getRGB());

            // Data row 5 leading values
            $this->assertSame(1, $ws->getCell('A5')->getValue());
            $this->assertSame("NU'MAN ERIANDA", $ws->getCell('B5')->getValue());
            $this->assertSame('53030503', (string) $ws->getCell('C5')->getValue());
            $this->assertSame('CGK', $ws->getCell('D5')->getValue());
            $this->assertSame('PEMBINA CABIN MAINTENANCE', $ws->getCell('E5')->getValue());
            $this->assertSame('DENNIS FEBRIAN KIRANA', $ws->getCell('F5')->getValue());
            $this->assertSame('P40', $ws->getCell('G5')->getValue());
        } finally {
            @unlink($tmpPath);
        }
    }
}

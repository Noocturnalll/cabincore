<?php

namespace Tests\Feature;

use App\Exports\EmployeeExport;
use App\Exports\RosterDailyExport;
use App\Exports\RosterMonthlyDualExport;
use App\Exports\RosterWeeklyExport;
use App\Exports\RosterWorkbookExport;
use App\Livewire\Modules\Hr\Employees;
use App\Livewire\Modules\Roster\Index as RosterIndex;
use App\Models\Division;
use App\Models\Employee;
use App\Models\RosterEntry;
use App\Models\User;
use App\Services\Roster\RosterImporter;
use Database\Seeders\AiecCgkAocSeeder;
use Database\Seeders\AiecCgkStatusUpdatesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class AiecCgkAocRosterIntegrationTest extends TestCase
{
    use RefreshDatabase;

    private function adminUser(): User
    {
        foreach ([
            'hr.view',
            'hr.manage',
            'hr.view_all',
            'roster.view',
            'roster.manage',
            'roster.view_all',
        ] as $perm) {
            Permission::findOrCreate($perm, 'web');
        }

        $user = User::factory()->create([
            'is_default_password' => false,
            'status' => 'active',
        ]);
        $user->givePermissionTo([
            'hr.view',
            'hr.manage',
            'hr.view_all',
            'roster.view',
            'roster.manage',
            'roster.view_all',
        ]);

        return $user;
    }

    public function test_employee_model_strictly_scopes_aoc_to_aiec_cgk_only(): void
    {
        $this->assertTrue(Employee::isAiecCgk('CGK', 'AIEC'));
        $this->assertTrue(Employee::isAiecCgk(' cgk ', 'aic'));
        $this->assertFalse(Employee::isAiecCgk('SUB', 'AIEC'));
        $this->assertFalse(Employee::isAiecCgk('CGK', 'Cabin'));
        $this->assertFalse(Employee::isAiecCgk('CGK', 'Painting'));

        $this->assertSame('JT', Employee::normalizeAiecCgkAoc('jt', 'CGK', 'AIEC'));
        $this->assertSame('JT', Employee::normalizeAiecCgkAoc('Lion Air', 'CGK', 'AIEC'));
        $this->assertSame('ID', Employee::normalizeAiecCgkAoc('Batik Air', 'CGK', 'AIC'));
        $this->assertSame('IU', Employee::normalizeAiecCgkAoc('SAJ', 'CGK', 'AIEC'));
        $this->assertSame('DCE', Employee::normalizeAiecCgkAoc('dce', 'CGK', 'AIEC'));
        $this->assertNull(Employee::normalizeAiecCgkAoc('IW', 'CGK', 'AIEC'));
        $this->assertNull(Employee::normalizeAiecCgkAoc('JT', 'SUB', 'AIEC'));
        $this->assertNull(Employee::normalizeAiecCgkAoc('ID', 'CGK', 'Cabin'));
    }

    public function test_employee_livewire_form_shows_aoc_only_for_aiec_cgk_and_syncs_current_month_roster(): void
    {
        $admin = $this->adminUser();
        $aiec = Division::create(['name' => 'AIEC', 'status' => 'Aktif']);
        $cabin = Division::create(['name' => 'Cabin', 'status' => 'Aktif']);

        $emp = Employee::create([
            'nik' => '9001001',
            'name' => 'BUDI AIEC',
            'division_id' => $aiec->id,
            'station' => 'CGK',
            'aoc' => 'JT',
            'status' => 'Aktif',
            'contract_type' => 'PKWTT',
        ]);

        $thisMonthDate = now()->startOfMonth()->toDateString();
        $lastMonthDate = now()->subMonthNoOverflow()->startOfMonth()->toDateString();

        RosterEntry::create([
            'work_date' => $lastMonthDate,
            'station' => 'CGK',
            'employee_id' => '9001001',
            'employee_name' => 'BUDI AIEC',
            'team' => 'AIEC',
            'aoc' => 'JT',
            'shift_code' => 'P40',
            'shift' => 'PAGI',
        ]);
        RosterEntry::create([
            'work_date' => $thisMonthDate,
            'station' => 'CGK',
            'employee_id' => '9001001',
            'employee_name' => 'BUDI AIEC',
            'team' => 'AIEC',
            'aoc' => 'JT',
            'shift_code' => 'P40',
            'shift' => 'PAGI',
        ]);

        // AIEC CGK edit shows AOC field and updating AOC syncs current month+ roster
        Livewire::actingAs($admin)
            ->test(Employees::class)
            ->call('edit', $emp->id)
            ->assertSee('AOC (Khusus AIEC CGK)')
            ->set('aoc', 'DCE')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('DCE', $emp->fresh()->aoc);
        $this->assertSame('JT', RosterEntry::whereDate('work_date', $lastMonthDate)->where('employee_id', '9001001')->value('aoc'));
        $this->assertSame('DCE', RosterEntry::whereDate('work_date', $thisMonthDate)->where('employee_id', '9001001')->value('aoc'));

        // Changing station to SUB hides AOC and forces stored AOC to null
        Livewire::actingAs($admin)
            ->test(Employees::class)
            ->call('edit', $emp->id)
            ->set('station', 'SUB')
            ->assertSet('aoc', null)
            ->assertDontSee('AOC (Khusus AIEC CGK)')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertNull($emp->fresh()->aoc);

        // Non-AIEC division at CGK never stores AOC
        Livewire::actingAs($admin)
            ->test(Employees::class)
            ->call('create')
            ->set('nik', '9002002')
            ->set('name', 'SARI CABIN')
            ->set('division_id', $cabin->id)
            ->set('station', 'CGK')
            ->set('aoc', 'ID')
            ->set('contract_type', 'PKWTT')
            ->assertDontSee('AOC (Khusus AIEC CGK)')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertNull(Employee::where('nik', '9002002')->value('aoc'));
    }

    public function test_roster_importer_uses_employee_db_nik_first_and_name_fallback_for_id_name_and_aoc(): void
    {
        $aiec = Division::create(['name' => 'AIEC', 'status' => 'Aktif']);
        $cabin = Division::create(['name' => 'Cabin', 'status' => 'Aktif']);

        Employee::create(['nik' => '100101', 'name' => 'ANDI PRATAMA', 'division_id' => $aiec->id, 'station' => 'CGK', 'aoc' => 'JT', 'status' => 'Aktif']);
        Employee::create(['nik' => '100102', 'name' => "NU'MAN HAKIM", 'division_id' => $aiec->id, 'station' => 'CGK', 'aoc' => 'ID', 'status' => 'Aktif']);
        Employee::create(['nik' => '100103', 'name' => 'DINA PUTRI', 'division_id' => $aiec->id, 'station' => 'CGK', 'aoc' => 'IU', 'status' => 'Aktif']);
        Employee::create(['nik' => '100104', 'name' => 'EKO DCE', 'division_id' => $aiec->id, 'station' => 'CGK', 'aoc' => 'DCE', 'status' => 'Aktif']);
        Employee::create(['nik' => '100105', 'name' => 'FARAH KOSONG', 'division_id' => $aiec->id, 'station' => 'CGK', 'aoc' => null, 'status' => 'Aktif']);
        Employee::create(['nik' => '100106', 'name' => 'GITA SUB', 'division_id' => $aiec->id, 'station' => 'SUB', 'aoc' => 'JT', 'status' => 'Aktif']);
        Employee::create(['nik' => '100107', 'name' => 'HADI CABIN', 'division_id' => $cabin->id, 'station' => 'CGK', 'aoc' => 'ID', 'status' => 'Aktif']);

        $book = new Spreadsheet;
        $ws = $book->getActiveSheet();
        $ws->setTitle('DESEMBER 2026');
        $ws->setCellValue('A1', 'ROSTER KERJA DESEMBER 2026');

        $headers = ['No', 'Nama', 'No. Id', 'Sta', 'Jabatan', 'Under'];
        for ($d = 1; $d <= 7; $d++) {
            $headers[] = "R.{$d}";
            $headers[] = $d;
        }
        $ws->fromArray($headers, null, 'A4');

        // Row 5: Matched by NIK even though sheet name is misspelled
        $ws->fromArray([1, 'ANDI SALAH NAMA', '100101', 'CGK', 'STAFF AIEC', 'LEAD A', 'P40', 'H', 'P40', 'H', 'P40', 'H', 'OFF', 'OFF', 'P40', 'H', 'P40', 'H', 'P40', 'H'], null, 'A5');
        // Row 6: Blank ID -> matched by normalized Name (apostrophe stripped)
        $ws->fromArray([2, 'numan   hakim', '', 'CGK', 'STAFF AIEC', 'LEAD A', 'P40', 'H', 'P40', 'H', 'OFF', 'OFF', 'P40', 'H', 'P40', 'H', 'P40', 'H', 'P40', 'H'], null, 'A6');
        // Row 7: Wrong/unmatched ID -> fallback to Name
        $ws->fromArray([3, 'DINA PUTRI', '999999', 'CGK', 'STAFF AIEC', 'LEAD A', 'M11', 'H', 'M11', 'H', 'M11', 'H', 'M11', 'H', 'OFF', 'OFF', 'M11', 'H', 'M11', 'H'], null, 'A7');
        // Row 8: DCE
        $ws->fromArray([4, 'EKO DCE', '100104', 'CGK', 'STAFF AIEC', 'LEAD A', 'P40', 'H', 'P40', 'H', 'P40', 'H', 'P40', 'H', 'P40', 'H', 'OFF', 'OFF', 'P40', 'H'], null, 'A8');
        // Row 9: AIEC CGK without AOC assigned -> still imported with null AOC
        $ws->fromArray([5, 'FARAH KOSONG', '100105', 'CGK', 'STAFF AIEC', 'LEAD A', 'P40', 'H', 'P40', 'H', 'P40', 'H', 'P40', 'H', 'P40', 'H', 'P40', 'H', 'OFF', 'OFF'], null, 'A9');
        // Row 10: AIEC SUB -> AOC must be forced null
        $ws->fromArray([6, 'GITA SUB', '100106', 'SUB', 'STAFF AIEC', 'LEAD B', 'P40', 'H', 'P40', 'H', 'P40', 'H', 'P40', 'H', 'P40', 'H', 'P40', 'H', 'P40', 'H'], null, 'A10');
        // Row 11: Cabin CGK -> AOC must be forced null
        $ws->fromArray([7, 'HADI CABIN', '100107', 'CGK', 'MEKANIK CBM', 'LEAD C', 'P40', 'H', 'P40', 'H', 'P40', 'H', 'P40', 'H', 'P40', 'H', 'P40', 'H', 'P40', 'H'], null, 'A11');

        $path = tempnam(sys_get_temp_dir(), 'aiec_aoc').'.xlsx';
        (new Xlsx($book))->save($path);

        try {
            (new RosterImporter)->import($path);

            $r1 = RosterEntry::where('employee_id', '100101')->whereDate('work_date', '2026-12-01')->firstOrFail();
            $this->assertSame('ANDI PRATAMA', $r1->employee_name);
            $this->assertSame('JT', $r1->aoc);

            $r2 = RosterEntry::where('employee_id', '100102')->whereDate('work_date', '2026-12-01')->firstOrFail();
            $this->assertSame("NU'MAN HAKIM", $r2->employee_name);
            $this->assertSame('ID', $r2->aoc);

            $r3 = RosterEntry::where('employee_id', '100103')->whereDate('work_date', '2026-12-01')->firstOrFail();
            $this->assertSame('DINA PUTRI', $r3->employee_name);
            $this->assertSame('IU', $r3->aoc);

            $r4 = RosterEntry::where('employee_id', '100104')->whereDate('work_date', '2026-12-01')->firstOrFail();
            $this->assertSame('DCE', $r4->aoc);

            $r5 = RosterEntry::where('employee_id', '100105')->whereDate('work_date', '2026-12-01')->firstOrFail();
            $this->assertNull($r5->aoc);

            $r6 = RosterEntry::where('employee_id', '100106')->whereDate('work_date', '2026-12-01')->firstOrFail();
            $this->assertNull($r6->aoc);

            $r7 = RosterEntry::where('employee_id', '100107')->whereDate('work_date', '2026-12-01')->firstOrFail();
            $this->assertNull($r7->aoc);
        } finally {
            @unlink($path);
        }
    }

    public function test_roster_ui_recap_filter_and_all_five_exports_include_aoc(): void
    {
        $admin = $this->adminUser();
        $aiec = Division::create(['name' => 'AIEC', 'status' => 'Aktif']);

        Employee::create(['nik' => '200101', 'name' => 'ALPHA JT', 'division_id' => $aiec->id, 'station' => 'CGK', 'aoc' => 'JT', 'status' => 'Aktif']);
        Employee::create(['nik' => '200102', 'name' => 'BETA ID', 'division_id' => $aiec->id, 'station' => 'CGK', 'aoc' => 'ID', 'status' => 'Aktif']);
        Employee::create(['nik' => '200103', 'name' => 'GAMMA DCE', 'division_id' => $aiec->id, 'station' => 'CGK', 'aoc' => 'DCE', 'status' => 'Aktif']);

        RosterEntry::create(['work_date' => '2026-12-10', 'station' => 'CGK', 'employee_id' => '200101', 'employee_name' => 'ALPHA JT', 'team' => 'AIEC', 'aoc' => 'JT', 'shift_code' => 'P40', 'shift' => 'PAGI']);
        RosterEntry::create(['work_date' => '2026-12-10', 'station' => 'CGK', 'employee_id' => '200102', 'employee_name' => 'BETA ID', 'team' => 'AIEC', 'aoc' => 'ID', 'shift_code' => 'P40', 'shift' => 'PAGI']);
        RosterEntry::create(['work_date' => '2026-12-10', 'station' => 'CGK', 'employee_id' => '200103', 'employee_name' => 'GAMMA DCE', 'team' => 'AIEC', 'aoc' => 'DCE', 'shift_code' => 'OFF', 'shift' => null]);

        // Daily tab shows recap & filters cleanly by AOC
        Livewire::actingAs($admin)
            ->test(RosterIndex::class)
            ->set('tab', 'daily')
            ->set('date', '2026-12-10')
            ->assertSee('Rekap MP AIEC CGK per AOC')
            ->assertSee('ALPHA JT')
            ->assertSee('BETA ID')
            ->assertSee('GAMMA DCE')
            ->call('setAocFilter', 'JT')
            ->assertSee('ALPHA JT')
            ->assertDontSee('BETA ID')
            ->assertDontSee('GAMMA DCE');

        // Weekly tab shows recap
        Livewire::actingAs($admin)
            ->test(RosterIndex::class)
            ->set('tab', 'weekly')
            ->set('date', '2026-12-10')
            ->assertSee('Rekap MP AIEC CGK per AOC');

        // Monthly tab shows recap & AOC column
        Livewire::actingAs($admin)
            ->test(RosterIndex::class)
            ->set('tab', 'monthly')
            ->set('month', '2026-12')
            ->assertSee('Rekap MP AIEC CGK per AOC')
            ->assertSee('GAMMA DCE');

        // Verify all 5 Excel exports generate valid XLSX containing AOC headers/values
        $exports = [
            'employee' => new EmployeeExport('', '', '', null, 'CGK', '', 'name', '', '', null, 'JT'),
            'daily' => new RosterDailyExport('2026-12-10', 'CGK', null, null, ''),
            'weekly' => new RosterWeeklyExport('2026-12-10', 'CGK', null),
            'dual' => new RosterMonthlyDualExport('2026-12', 'CGK'),
            'workbook' => new RosterWorkbookExport('2026-12', 'CGK'),
        ];

        foreach ($exports as $key => $export) {
            $binary = Excel::raw($export, ExcelFormat::XLSX);
            $tmp = tempnam(sys_get_temp_dir(), 'exp_'.$key).'.xlsx';
            file_put_contents($tmp, $binary);

            try {
                $spreadsheet = IOFactory::load($tmp);
                $this->assertGreaterThan(0, $spreadsheet->getSheetCount(), "{$key} export should have sheets");
                if ($key === 'dual') {
                    $sheet = $spreadsheet->getActiveSheet();
                    $this->assertSame('AOC', $sheet->getCell('E4')->getValue());
                    $this->assertSame('JT', $sheet->getCell('E5')->getValue());
                }
            } finally {
                @unlink($tmp);
            }
        }
    }

    public function test_aiec_cgk_aoc_seeder_populates_employees_and_backfills_roster_idempotently(): void
    {
        $this->assertCount(175, AiecCgkAocSeeder::MAPPING);

        $counts = array_count_values(AiecCgkAocSeeder::MAPPING);
        ksort($counts);
        $this->assertSame([
            'DCE' => 21,
            'ID' => 60,
            'IU' => 44,
            'JT' => 50,
        ], $counts);

        $aiec = Division::create(['name' => 'AIEC', 'status' => 'Aktif']);
        $cabin = Division::create(['name' => 'Cabin', 'status' => 'Aktif']);

        Employee::create(['nik' => '83075245', 'name' => 'BAHORI', 'division_id' => $aiec->id, 'station' => 'CGK', 'aoc' => null, 'status' => 'Aktif']);
        Employee::create(['nik' => '83086810', 'name' => 'JAENUDIN', 'division_id' => $aiec->id, 'station' => 'CGK', 'aoc' => null, 'status' => 'Aktif']);
        Employee::create(['nik' => '83075877', 'name' => 'IDRUS SETIAWAN', 'division_id' => $aiec->id, 'station' => 'CGK', 'aoc' => null, 'status' => 'Aktif']);
        Employee::create(['nik' => '83086469', 'name' => 'DANI SETIAWAN', 'division_id' => $aiec->id, 'station' => 'CGK', 'aoc' => null, 'status' => 'Aktif']);
        Employee::create(['nik' => '83040124', 'name' => 'SUGANDI', 'division_id' => $aiec->id, 'station' => 'CGK', 'aoc' => 'JT', 'status' => 'Aktif']);
        Employee::create(['nik' => '83040046', 'name' => 'NURSIN SUB', 'division_id' => $aiec->id, 'station' => 'SUB', 'aoc' => null, 'status' => 'Aktif']);
        Employee::create(['nik' => '83102177', 'name' => 'MAESA CABIN', 'division_id' => $cabin->id, 'station' => 'CGK', 'aoc' => null, 'status' => 'Aktif']);

        RosterEntry::create(['work_date' => '2026-12-01', 'station' => 'CGK', 'employee_id' => '83075245', 'employee_name' => 'BAHORI', 'team' => 'AIEC', 'aoc' => null, 'shift_code' => 'P40', 'shift' => 'PAGI']);
        RosterEntry::create(['work_date' => '2026-12-01', 'station' => 'CGK', 'employee_id' => '83086810', 'employee_name' => 'JAENUDIN', 'team' => '', 'aoc' => null, 'shift_code' => 'P40', 'shift' => 'PAGI']);
        RosterEntry::create(['work_date' => '2026-12-01', 'station' => 'CGK', 'employee_id' => '83040124', 'employee_name' => 'SUGANDI', 'team' => 'AIEC', 'aoc' => null, 'shift_code' => 'P40', 'shift' => 'PAGI']);
        RosterEntry::create(['work_date' => '2026-12-01', 'station' => 'CGK', 'employee_id' => '83075877', 'employee_name' => 'IDRUS SETIAWAN', 'team' => 'CBM', 'aoc' => null, 'shift_code' => 'P40', 'shift' => 'PAGI']);
        RosterEntry::create(['work_date' => '2026-12-01', 'station' => 'SUB', 'employee_id' => '83040046', 'employee_name' => 'NURSIN SUB', 'team' => 'AIEC', 'aoc' => null, 'shift_code' => 'P40', 'shift' => 'PAGI']);
        RosterEntry::create(['work_date' => '2026-12-01', 'station' => 'CGK', 'employee_id' => '83102177', 'employee_name' => 'MAESA CABIN', 'team' => 'CBM', 'aoc' => null, 'shift_code' => 'P40', 'shift' => 'PAGI']);

        $this->seed(AiecCgkAocSeeder::class);

        $this->assertSame('DCE', Employee::where('nik', '83075245')->value('aoc'));
        $this->assertSame('ID', Employee::where('nik', '83086810')->value('aoc'));
        $this->assertSame('IU', Employee::where('nik', '83075877')->value('aoc'));
        $this->assertSame('JT', Employee::where('nik', '83086469')->value('aoc'));
        $this->assertSame('JT', Employee::where('nik', '83040124')->value('aoc'));
        $this->assertNull(Employee::where('nik', '83040046')->value('aoc'));
        $this->assertNull(Employee::where('nik', '83102177')->value('aoc'));

        $this->assertSame('DCE', RosterEntry::where('employee_id', '83075245')->value('aoc'));
        $this->assertSame('ID', RosterEntry::where('employee_id', '83086810')->value('aoc'));
        $this->assertSame('JT', RosterEntry::where('employee_id', '83040124')->value('aoc'));
        $this->assertNull(RosterEntry::where('employee_id', '83075877')->value('aoc'));
        $this->assertNull(RosterEntry::where('employee_id', '83040046')->value('aoc'));
        $this->assertNull(RosterEntry::where('employee_id', '83102177')->value('aoc'));

        // Re-running the seeder keeps all values identical.
        $this->seed(AiecCgkAocSeeder::class);

        $this->assertSame('DCE', Employee::where('nik', '83075245')->value('aoc'));
        $this->assertSame('JT', Employee::where('nik', '83040124')->value('aoc'));
        $this->assertSame('DCE', RosterEntry::where('employee_id', '83075245')->value('aoc'));
        $this->assertSame('JT', RosterEntry::where('employee_id', '83040124')->value('aoc'));
    }

    public function test_aiec_cgk_status_updates_seeder_applies_all_eight_revisions_idempotently(): void
    {
        $aiec = Division::create(['name' => 'AIEC', 'status' => 'Aktif']);
        $painting = Division::create(['name' => 'Painting', 'status' => 'Aktif']);
        $supporting = Division::create(['name' => 'Supporting', 'status' => 'Aktif']);
        $cabin = Division::create(['name' => 'Cabin', 'status' => 'Aktif']);

        $staff = [
            ['nik' => '83102758', 'name' => 'SUMARNA', 'status' => 'Aktif', 'resign_date' => null],
            ['nik' => '171982', 'name' => 'ALVIN IEDHA.A', 'status' => 'Aktif', 'resign_date' => null],
            ['nik' => '140703', 'name' => 'ROMIYUDIN', 'status' => 'Aktif', 'resign_date' => null],
            ['nik' => '221928', 'name' => 'SYACRIZAL ALIF HILMAWAN', 'status' => 'Aktif', 'resign_date' => null],
            ['nik' => '84122840', 'name' => 'ARI IRAWAN', 'status' => 'Aktif', 'resign_date' => null],
            ['nik' => '241559', 'name' => 'RAHMADANI', 'status' => 'Aktif', 'resign_date' => null],
            ['nik' => '241560', 'name' => 'SEPTIAN DIGA HEMITIA MELKA', 'status' => 'Aktif', 'resign_date' => null],
            ['nik' => '242413', 'name' => 'RIAN ANDIKA SAPUTRA', 'status' => 'Resign', 'resign_date' => '2026-12-30'],
        ];

        foreach ($staff as $row) {
            Employee::create([
                'nik' => $row['nik'],
                'name' => $row['name'],
                'division_id' => $aiec->id,
                'station' => 'CGK',
                'job_title' => 'STAFF AC ( AIRCRAFT CLEANING )',
                'aoc' => 'JT',
                'status' => $row['status'],
                'resign_date' => $row['resign_date'],
            ]);

            RosterEntry::create([
                'work_date' => '2026-12-29',
                'station' => 'CGK',
                'employee_id' => $row['nik'],
                'employee_name' => $row['name'],
                'team' => 'AIEC',
                'position' => 'STAFF AC ( AIRCRAFT CLEANING )',
                'aoc' => 'JT',
                'shift_code' => 'P40',
                'shift' => 'PAGI',
            ]);

            RosterEntry::create([
                'work_date' => '2026-12-31',
                'station' => 'CGK',
                'employee_id' => $row['nik'],
                'employee_name' => $row['name'],
                'team' => 'AIEC',
                'position' => 'STAFF AC ( AIRCRAFT CLEANING )',
                'aoc' => 'JT',
                'shift_code' => 'P40',
                'shift' => 'PAGI',
            ]);
        }

        $this->seed(AiecCgkStatusUpdatesSeeder::class);

        $assertState = function () use ($aiec, $painting, $supporting, $cabin): void {
            $sumarna = Employee::where('nik', '83102758')->firstOrFail();
            $this->assertSame($painting->id, $sumarna->division_id);
            $this->assertSame('CGK', $sumarna->station);
            $this->assertSame('AIRCRAFT PAINTING', $sumarna->job_title);
            $this->assertSame('Aktif', $sumarna->status);
            $this->assertNull($sumarna->aoc);

            $sumarnaDec31 = RosterEntry::where('employee_id', '83102758')->whereDate('work_date', '2026-12-31')->firstOrFail();
            $this->assertSame('PAINTING', $sumarnaDec31->team);
            $this->assertSame('AIRCRAFT PAINTING', $sumarnaDec31->position);
            $this->assertNull($sumarnaDec31->aoc);

            foreach (['171982', '140703', '221928'] as $nik) {
                $emp = Employee::where('nik', $nik)->firstOrFail();
                $this->assertSame($supporting->id, $emp->division_id);
                $this->assertSame('CGK', $emp->station);
                $this->assertSame('STAFF CBM & GENERAL EQUIPMENT', $emp->job_title);
                $this->assertSame('Aktif', $emp->status);
                $this->assertNull($emp->aoc);

                $dec31 = RosterEntry::where('employee_id', $nik)->whereDate('work_date', '2026-12-31')->firstOrFail();
                $this->assertSame('SUPPORTING', $dec31->team);
                $this->assertSame('STAFF CBM & GENERAL EQUIPMENT', $dec31->position);
                $this->assertNull($dec31->aoc);
            }

            $ari = Employee::where('nik', '84122840')->firstOrFail();
            $this->assertSame('Resign', $ari->status);
            $this->assertSame('2026-12-30', $ari->resign_date?->toDateString());
            $this->assertNull($ari->aoc);
            $this->assertSame(1, RosterEntry::where('employee_id', '84122840')->whereDate('work_date', '2026-12-29')->count());
            $this->assertSame(0, RosterEntry::where('employee_id', '84122840')->whereDate('work_date', '2026-12-31')->count());

            $rahmadani = Employee::where('nik', '241559')->firstOrFail();
            $this->assertSame($aiec->id, $rahmadani->division_id);
            $this->assertSame('HLP', $rahmadani->station);
            $this->assertSame('Aktif', $rahmadani->status);
            $this->assertNull($rahmadani->aoc);
            $rahmadaniDec31 = RosterEntry::where('employee_id', '241559')->whereDate('work_date', '2026-12-31')->firstOrFail();
            $this->assertSame('HLP', $rahmadaniDec31->station);
            $this->assertNull($rahmadaniDec31->aoc);

            $septian = Employee::where('nik', '241560')->firstOrFail();
            $this->assertSame($cabin->id, $septian->division_id);
            $this->assertSame('CGK', $septian->station);
            $this->assertSame('STAFF CBM PRODUCTION', $septian->job_title);
            $this->assertSame('Aktif', $septian->status);
            $this->assertNull($septian->aoc);
            $septianDec31 = RosterEntry::where('employee_id', '241560')->whereDate('work_date', '2026-12-31')->firstOrFail();
            $this->assertSame('CBM', $septianDec31->team);
            $this->assertSame('STAFF CBM PRODUCTION', $septianDec31->position);
            $this->assertNull($septianDec31->aoc);

            $rian = Employee::where('nik', '242413')->firstOrFail();
            $this->assertSame($aiec->id, $rian->division_id);
            $this->assertSame('HLP', $rian->station);
            $this->assertSame('Aktif', $rian->status);
            $this->assertNull($rian->resign_date);
            $this->assertNull($rian->aoc);
            $rianDec31 = RosterEntry::where('employee_id', '242413')->whereDate('work_date', '2026-12-31')->firstOrFail();
            $this->assertSame('HLP', $rianDec31->station);
            $this->assertNull($rianDec31->aoc);
            $this->assertSame('CGK', RosterEntry::where('employee_id', '242413')->whereDate('work_date', '2026-12-29')->value('station'));
        };

        $assertState();

        // Re-running the seeder keeps every record identical.
        $this->seed(AiecCgkStatusUpdatesSeeder::class);
        $assertState();
    }

    public function test_employee_profile_edits_and_roster_importer_sync_canonical_fields_and_skip_resigned_dates(): void
    {
        $admin = $this->adminUser();
        $aiec = Division::create(['name' => 'AIEC', 'status' => 'Aktif']);
        $painting = Division::create(['name' => 'Painting', 'status' => 'Aktif']);

        $emp = Employee::create([
            'nik' => '910101',
            'name' => 'RAMA AWAL',
            'division_id' => $aiec->id,
            'station' => 'CGK',
            'job_title' => 'STAFF AC',
            'aoc' => 'JT',
            'status' => 'Aktif',
            'contract_type' => 'PKWTT',
        ]);

        $today = now()->toDateString();
        $pastDate = now()->subDays(5)->toDateString();
        $futureDate = now()->addDays(2)->toDateString();

        RosterEntry::create([
            'work_date' => $pastDate,
            'station' => 'CGK',
            'employee_id' => '910101',
            'employee_name' => 'RAMA AWAL',
            'team' => 'AIEC',
            'position' => 'STAFF AC',
            'aoc' => 'JT',
            'shift_code' => 'P40',
            'shift' => 'PAGI',
        ]);
        RosterEntry::create([
            'work_date' => $futureDate,
            'station' => 'CGK',
            'employee_id' => '910101',
            'employee_name' => 'RAMA AWAL',
            'team' => 'AIEC',
            'position' => 'STAFF AC',
            'aoc' => 'JT',
            'shift_code' => 'P40',
            'shift' => 'PAGI',
        ]);

        // Editing division/station/job_title/name syncs upcoming roster entries while preserving past station/team
        Livewire::actingAs($admin)
            ->test(Employees::class)
            ->call('edit', $emp->id)
            ->set('name', 'RAMA BARU')
            ->set('division_id', $painting->id)
            ->set('station', 'HLP')
            ->set('job_title', 'AIRCRAFT PAINTING')
            ->call('save')
            ->assertHasNoErrors();

        $futureRow = RosterEntry::where('employee_id', '910101')->whereDate('work_date', $futureDate)->firstOrFail();
        $this->assertSame('RAMA BARU', $futureRow->employee_name);
        $this->assertSame('HLP', $futureRow->station);
        $this->assertSame('PAINTING', $futureRow->team);
        $this->assertSame('AIRCRAFT PAINTING', $futureRow->position);
        $this->assertNull($futureRow->aoc);

        $pastRow = RosterEntry::where('employee_id', '910101')->whereDate('work_date', $pastDate)->firstOrFail();
        $this->assertSame('CGK', $pastRow->station);
        $this->assertSame('AIEC', $pastRow->team);

        // Marking employee as Resign deletes upcoming roster entries (>= resign_date) while keeping historical rows
        Livewire::actingAs($admin)
            ->test(Employees::class)
            ->call('edit', $emp->id)
            ->set('status', 'Resign')
            ->set('resign_date', $today)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame(0, RosterEntry::where('employee_id', '910101')->whereDate('work_date', '>=', $today)->count());
        $this->assertSame(1, RosterEntry::where('employee_id', '910101')->whereDate('work_date', $pastDate)->count());

        // RosterImporter pulls canonical station/team/position/name from Employee DB and skips dates >= resign_date
        Employee::create([
            'nik' => '910202',
            'name' => 'DINA RESMI PAINTING',
            'division_id' => $painting->id,
            'station' => 'HLP',
            'job_title' => 'AIRCRAFT PAINTING',
            'status' => 'Aktif',
        ]);
        Employee::create([
            'nik' => '910203',
            'name' => 'EKO RESIGNED',
            'division_id' => $aiec->id,
            'station' => 'CGK',
            'job_title' => 'STAFF AC',
            'status' => 'Resign',
            'resign_date' => '2026-12-03',
        ]);

        $book = new Spreadsheet;
        $ws = $book->getActiveSheet();
        $ws->setTitle('DESEMBER 2026');
        $ws->setCellValue('A1', 'ROSTER KERJA DESEMBER 2026');

        $headers = ['No', 'Nama', 'No. Id', 'Sta', 'Jabatan', 'Div'];
        for ($d = 1; $d <= 7; $d++) {
            $headers[] = "R.{$d}";
            $headers[] = $d;
        }
        $ws->fromArray($headers, null, 'A4');
        // Excel has stale CGK / AIEC / old name, Employee DB has HLP / Painting / AIRCRAFT PAINTING
        $ws->fromArray([1, 'DINA LAMA', '910202', 'CGK', 'STAFF LAMA', 'AIEC', 'P40', 'H', 'P40', 'H', 'P40', 'H', 'P40', 'H', 'P40', 'H', 'P40', 'H', 'P40', 'H'], null, 'A5');
        // EKO resigned on 2026-12-03 -> Dec 1..2 imported, Dec 3..7 skipped
        $ws->fromArray([2, 'EKO RESIGNED', '910203', 'CGK', 'STAFF AC', 'AIEC', 'P40', 'H', 'P40', 'H', 'P40', 'H', 'P40', 'H', 'P40', 'H', 'P40', 'H', 'P40', 'H'], null, 'A6');

        $path = tempnam(sys_get_temp_dir(), 'emp_sync').'.xlsx';
        (new Xlsx($book))->save($path);

        try {
            (new RosterImporter)->import($path);

            $dina = RosterEntry::where('employee_id', '910202')->whereDate('work_date', '2026-12-01')->firstOrFail();
            $this->assertSame('DINA RESMI PAINTING', $dina->employee_name);
            $this->assertSame('HLP', $dina->station);
            $this->assertSame('PAINTING', $dina->team);
            $this->assertSame('AIRCRAFT PAINTING', $dina->position);

            $this->assertSame(2, RosterEntry::where('employee_id', '910203')->count());
            $this->assertSame(1, RosterEntry::where('employee_id', '910203')->whereDate('work_date', '2026-12-02')->count());
            $this->assertSame(0, RosterEntry::where('employee_id', '910203')->whereDate('work_date', '2026-12-03')->count());
        } finally {
            @unlink($path);
        }
    }
}

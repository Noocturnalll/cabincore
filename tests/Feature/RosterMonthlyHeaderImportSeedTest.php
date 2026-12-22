<?php

namespace Tests\Feature;

use App\Exports\RosterMonthlyDualExport;
use App\Models\AttendanceRecord;
use App\Models\Division;
use App\Models\Employee;
use App\Models\RosterEntry;
use App\Models\ShiftCode;
use App\Services\Roster\RosterImporter;
use Database\Seeders\InitialRosterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class RosterMonthlyHeaderImportSeedTest extends TestCase
{
    use RefreshDatabase;

    private function createDualHeaderWorkbook(): string
    {
        $book = new Spreadsheet;

        // Sheet 1: NOVEMBER 2026  layout (Row 1 metadata, Row 2 R.1 / 1 pairs, No. Id before Nama)
        $nov = $book->getActiveSheet();
        $nov->setTitle('NOVEMBER 2026 ');
        $nov->fromArray(['No', 'No. Id ', 'Nama ', 'Station ', 'Jabatan ', 'Under ', 'ROSTER NOVEMBER 2026 '], null, 'A1');

        $novDateHeaders = [];
        for ($d = 1; $d <= 7; $d++) {
            $novDateHeaders[] = "R.{$d}";
            $novDateHeaders[] = $d;
        }
        $nov->fromArray($novDateHeaders, null, 'G2');

        $nov->fromArray([1, '83064072', 'BUDI SANTOSO', 'CGK', 'MEKANIK CBM', 'LEAD A', 'P40', 'H', '0FF', 'OFF', 'P00', 'ASMT', 'P40', 'H', 'P40', 'H', 'OFF', 'OFF', 'P40', 'H'], null, 'A3');
        $nov->fromArray([2, '83064073', 'SARI DEWI', 'SUB', 'STAFF AC ( AIRCRAFT CLEANING )', 'LEAD B', 'M11', 'H', 'M11', 'SPD', 'OFF', 'OFF', 'M11', 'C', 'M11', 'S', 'M11', 'TR', 'M11', 'H'], null, 'A4');

        // Sheet 2: DESEMBER 2026 layout (Row 1 banner, Row 3 weekdays, Row 4 unified header, Nama before No. Id)
        $dec = $book->createSheet();
        $dec->setTitle('DESEMBER 2026');
        $dec->setCellValue('A1', 'ROSTER KERJA DESEMBER 2026 - CLUSTER CABIN MAINTENANCE');

        $decWeekdays = [];
        $decHeaders = ['No', 'Nama', 'No. Id', 'Sta', 'Jabatan', 'Under'];
        for ($d = 1; $d <= 7; $d++) {
            $decWeekdays[] = 'SEL';
            $decWeekdays[] = 'SEL';
            $decHeaders[] = "R.{$d}";
            $decHeaders[] = $d;
        }
        $dec->fromArray($decWeekdays, null, 'G3');
        $dec->fromArray($decHeaders, null, 'A4');

        $dec->fromArray([1, 'BUDI SANTOSO', 83064072, 'CGK', 'MEKANIK CBM', 'LEAD A', 'P40', 'SPD', 'OFF', '0FF', 'P40', 'H', 'P40', 'H', 'P40', 'H', 'P40', 'H', 'P40', 'M'], null, 'A5');
        $dec->fromArray([2, 'ANDI PAINT', 83064099, 'KNO', 'STAFF PAINTING', 'LEAD C', 'P33', 'H', 'P33', 'H', 'P33', 'H', 'P33', 'H', 'OFF', 'OFF', 'P33', 'H', 'P33', 'H'], null, 'A6');
        $dec->fromArray([3, 'DEWI PI', 83064100, 'DPS', 'SURVEYOR ( PI )', 'LEAD D', 'P40', 'H', 'P40', 'H', 'P40', 'H', 'OFF', 'OFF', 'P40', 'H', 'P40', 'H', 'P40', 'H'], null, 'A7');
        $dec->fromArray(['', 'TOTAL WORKING MP', '3 employees', '', '', '', 3, 3], null, 'A8');

        $path = tempnam(sys_get_temp_dir(), 'rmh').'.xlsx';
        (new Xlsx($book))->save($path);

        return $path;
    }

    public function test_imports_both_november_and_december_dual_header_formats_without_wiping_october(): void
    {
        // Pre-existing October 2026 entry (must be preserved)
        RosterEntry::create([
            'work_date' => '2026-10-15',
            'station' => 'CGK',
            'employee_id' => '83064072',
            'employee_name' => 'BUDI SANTOSO',
            'position' => 'MEKANIK CBM',
            'team' => 'CBM',
            'shift_code' => 'P40',
            'shift' => 'PAGI',
        ]);

        // Employee division fallback for team resolution
        $paintDiv = Division::create(['name' => 'Painting']);
        Employee::create([
            'nik' => '83064099',
            'name' => 'ANDI PAINT',
            'station' => 'KNO',
            'division_id' => $paintDiv->id,
            'status' => 'Aktif',
        ]);

        $path = $this->createDualHeaderWorkbook();

        try {
            $stats = (new RosterImporter)->import($path);

            $this->assertSame(4, $stats['stations']); // CGK, SUB, KNO, DPS
            $this->assertSame(35, $stats['entries']); // 2*7 (Nov) + 3*7 (Dec)
            $this->assertSame(34, $stats['attendance_entries']); // 14 (Nov) + 20 (Dec, 'M' skipped)
            $this->assertSame(0, $stats['duplicates']);
            $this->assertSame([], $stats['unknown_codes']);
            $this->assertSame('2026-11-01', $stats['from']);
            $this->assertSame('2026-12-07', $stats['to']);

            // October entry preserved
            $this->assertDatabaseHas('roster_entries', [
                'work_date' => '2026-10-15',
                'station' => 'CGK',
                'employee_id' => '83064072',
                'shift_code' => 'P40',
            ]);

            // 0FF normalized to OFF
            $this->assertSame('OFF', RosterEntry::where('employee_id', '83064072')->whereDate('work_date', '2026-11-02')->value('shift_code'));
            $this->assertNull(RosterEntry::where('employee_id', '83064072')->whereDate('work_date', '2026-11-02')->value('shift'));

            // ASMT mapped to ASM (training) and 0FF attendance normalized to OFF
            $this->assertDatabaseHas('attendance_records', [
                'employee_nik' => '83064072',
                'work_date' => '2026-11-03',
                'status_code' => 'ASM',
                'status_group' => 'training',
                'source' => 'roster',
            ]);
            $this->assertDatabaseHas('attendance_records', [
                'employee_nik' => '83064072',
                'work_date' => '2026-12-02',
                'status_code' => 'OFF',
                'status_group' => 'libur',
                'source' => 'roster',
            ]);

            // Team resolved from existing roster, Employee division, and position keywords
            $this->assertSame('CBM', RosterEntry::where('employee_id', '83064072')->whereDate('work_date', '2026-11-01')->value('team'));
            $this->assertSame('AIEC', RosterEntry::where('employee_id', '83064073')->whereDate('work_date', '2026-11-01')->value('team'));
            $this->assertSame('PAINTING', RosterEntry::where('employee_id', '83064099')->whereDate('work_date', '2026-12-01')->value('team'));
            $this->assertSame('PI', RosterEntry::where('employee_id', '83064100')->whereDate('work_date', '2026-12-01')->value('team'));

            // Footer TOTAL WORKING MP row must not be imported
            $this->assertSame(36, RosterEntry::count()); // 1 Oct + 35 Nov/Dec

            // Re-importing must be idempotent
            (new RosterImporter)->import($path);
            $this->assertSame(36, RosterEntry::count());
            $this->assertSame(34, AttendanceRecord::count());
        } finally {
            @unlink($path);
        }
    }

    public function test_roster_monthly_dual_export_round_trips_back_through_importer(): void
    {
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
        RosterEntry::create([
            'work_date' => '2026-12-02',
            'station' => 'CGK',
            'employee_id' => '53030503',
            'employee_name' => "NU'MAN ERIANDA",
            'position' => 'PEMBINA CABIN MAINTENANCE',
            'team' => 'CBM',
            'shift_code' => 'OFF',
            'shift' => null,
        ]);
        AttendanceRecord::create([
            'employee_nik' => '53030503',
            'employee_name' => "NU'MAN ERIANDA",
            'station' => 'CGK',
            'work_date' => '2026-12-01',
            'status_code' => 'SPD',
            'status_group' => 'hadir',
            'source' => 'roster',
        ]);

        $binary = Excel::raw(new RosterMonthlyDualExport('2026-12', 'CGK'), ExcelFormat::XLSX);
        $tmpPath = tempnam(sys_get_temp_dir(), 'rmdrt').'.xlsx';
        file_put_contents($tmpPath, $binary);

        try {
            RosterEntry::truncate();
            AttendanceRecord::truncate();

            $stats = (new RosterImporter)->import($tmpPath);

            $this->assertSame(1, $stats['stations']);
            $this->assertSame(31, $stats['entries']); // export renders full month (OFF for unscheduled days)
            $this->assertSame(1, $stats['attendance_entries']);
            $this->assertSame('P40', RosterEntry::where('employee_id', '53030503')->whereDate('work_date', '2026-12-01')->value('shift_code'));
            $this->assertSame('PAGI', RosterEntry::where('employee_id', '53030503')->whereDate('work_date', '2026-12-01')->value('shift'));
            $this->assertSame('CBM', RosterEntry::where('employee_id', '53030503')->whereDate('work_date', '2026-12-01')->value('team'));
            $this->assertSame('OFF', RosterEntry::where('employee_id', '53030503')->whereDate('work_date', '2026-12-02')->value('shift_code'));
            $this->assertDatabaseHas('attendance_records', [
                'employee_nik' => '53030503',
                'work_date' => '2026-12-01',
                'status_code' => 'SPD',
                'status_group' => 'hadir',
            ]);
        } finally {
            @unlink($tmpPath);
        }
    }

    public function test_initial_roster_seeder_populates_oct_nov_dec_idempotently(): void
    {
        $seeder = new InitialRosterSeeder;
        $seeder->run();

        $shiftCount = ShiftCode::count();
        $rosterCount = RosterEntry::count();
        $attCount = AttendanceRecord::count();

        $this->assertSame(47, $shiftCount);
        $this->assertSame(47998, $rosterCount);
        $this->assertSame(34364, $attCount);

        $this->assertSame(11596, RosterEntry::whereBetween('work_date', ['2026-10-01', '2026-10-31'])->count());
        $this->assertSame(19230, RosterEntry::whereBetween('work_date', ['2026-11-01', '2026-11-30'])->count());
        $this->assertSame(17172, RosterEntry::whereBetween('work_date', ['2026-12-01', '2026-12-31'])->count());

        // Second run must be strictly idempotent
        $seeder->run();

        $this->assertSame($shiftCount, ShiftCode::count());
        $this->assertSame($rosterCount, RosterEntry::count());
        $this->assertSame($attCount, AttendanceRecord::count());
    }
}

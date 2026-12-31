<?php

namespace Tests\Feature;

use App\Helpers\RoleHelper;
use App\Livewire\Modules\Attendance\LeaderDailyCheckin;
use App\Models\AttendanceRecord;
use App\Models\CbmStation;
use App\Models\Division;
use App\Models\Employee;
use App\Models\RosterEntry;
use App\Models\ShiftCode;
use App\Models\User;
use App\Services\Attendance\AttendanceScorer;
use App\Services\Roster\RosterManpowerService;
use Carbon\Carbon;
use Database\Seeders\RegistryPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class LeaderDailyAttendanceCheckinTest extends TestCase
{
    use RefreshDatabase;

    private string $date = '2026-12-20';

    private Division $divCabin;

    private Division $divAiec;

    private Division $divPainting;

    private Division $divSupporting;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-20 08:00:00');
        $this->seed(RegistryPermissionSeeder::class);

        $this->divCabin = Division::firstOrCreate(['name' => 'Cabin'], ['status' => 'Aktif']);
        $this->divAiec = Division::firstOrCreate(['name' => 'AIEC'], ['status' => 'Aktif']);
        $this->divPainting = Division::firstOrCreate(['name' => 'Painting'], ['status' => 'Aktif']);
        $this->divSupporting = Division::firstOrCreate(['name' => 'Supporting'], ['status' => 'Aktif']);

        ShiftCode::firstOrCreate(['code' => 'P40'], ['shift' => 'PAGI', 'time_range' => '08:00-17:00']);
        ShiftCode::firstOrCreate(['code' => 'P33'], ['shift' => 'PAGI', 'time_range' => '07:00-19:00']);
        ShiftCode::firstOrCreate(['code' => 'S12'], ['shift' => 'SIANG', 'time_range' => '14:00-23:00']);
        ShiftCode::firstOrCreate(['code' => 'M40'], ['shift' => 'MALAM', 'time_range' => '20:00-05:00']);
        ShiftCode::firstOrCreate(['code' => 'M11'], ['shift' => 'MALAM', 'time_range' => '19:00-07:00']);
        ShiftCode::firstOrCreate(['code' => 'S66'], ['shift' => 'MALAM', 'time_range' => '19:00-07:00']);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function makeUser(string $role, ?string $station, ?string $nik = null): User
    {
        $attrs = [
            'is_default_password' => false,
            'status' => 'active',
            'station' => $station,
        ];
        if ($nik !== null) {
            $attrs['nik'] = $nik;
        }
        $user = User::factory()->create($attrs);
        $user->assignRole($role);

        return $user;
    }

    private function seedRosterPerson(
        string $nik,
        string $name,
        string $station,
        ?string $team,
        Division $division,
        ?string $shift,
        string $shiftCode,
        ?string $date = null
    ): RosterEntry {
        Employee::create([
            'nik' => $nik,
            'name' => $name,
            'station' => $station,
            'division_id' => $division->id,
            'status' => 'active',
        ]);

        return RosterEntry::create([
            'work_date' => $date ?? $this->date,
            'station' => $station,
            'employee_id' => $nik,
            'employee_name' => $name,
            'team' => $team,
            'shift_code' => $shiftCode,
            'shift' => $shift,
        ]);
    }

    public function test_shows_only_working_roster_entries_and_excludes_off_leave_sick(): void
    {
        $leader = $this->makeUser(RoleHelper::LEADER_AIEC, 'CGK');

        $this->seedRosterPerson('A101', 'Budi Masuk P40', 'CGK', 'AIEC', $this->divAiec, 'PAGI', 'P40');
        $this->seedRosterPerson('A102', 'Siti Libur OFF', 'CGK', 'AIEC', $this->divAiec, null, 'OFF');
        $this->seedRosterPerson('A103', 'Andi Cuti C', 'CGK', 'AIEC', $this->divAiec, null, 'C');
        $this->seedRosterPerson('A104', 'Dina Sakit S', 'CGK', 'AIEC', $this->divAiec, null, 'S');

        Livewire::actingAs($leader)
            ->test(LeaderDailyCheckin::class)
            ->assertSee('Budi Masuk P40')
            ->assertDontSee('Siti Libur OFF')
            ->assertDontSee('Andi Cuti C')
            ->assertDontSee('Dina Sakit S');
    }

    public function test_strictly_isolates_stations_per_leader(): void
    {
        $leaderCgk = $this->makeUser(RoleHelper::LEADER_AIEC, 'CGK');
        $leaderCbn = $this->makeUser(RoleHelper::LEADER_AIEC, 'CBN');

        $cgkEntry = $this->seedRosterPerson('A201', 'Staff AIEC CGK', 'CGK', 'AIEC', $this->divAiec, 'PAGI', 'P40');
        $cbnEntry = $this->seedRosterPerson('A202', 'Staff AIEC CBN', 'CBN', 'AIEC', $this->divAiec, 'PAGI', 'P40');
        $upgEntry = $this->seedRosterPerson('A203', 'Staff AIEC UPG', 'UPG', 'AIEC', $this->divAiec, 'PAGI', 'P40');

        Livewire::actingAs($leaderCgk)
            ->test(LeaderDailyCheckin::class)
            ->assertSee('Staff AIEC CGK')
            ->assertDontSee('Staff AIEC CBN')
            ->assertDontSee('Staff AIEC UPG')
            ->call('setAttendance', $cbnEntry->id, 'H')
            ->assertStatus(403);

        Livewire::actingAs($leaderCgk)
            ->test(LeaderDailyCheckin::class)
            ->call('setAttendance', $upgEntry->id, 'H')
            ->assertStatus(403);

        Livewire::actingAs($leaderCbn)
            ->test(LeaderDailyCheckin::class)
            ->assertSee('Staff AIEC CBN')
            ->assertDontSee('Staff AIEC CGK')
            ->assertDontSee('Staff AIEC UPG')
            ->call('setAttendance', $cgkEntry->id, 'H')
            ->assertStatus(403);
    }

    public function test_strictly_isolates_cbm_painting_and_aiec_units(): void
    {
        $leaderAiec = $this->makeUser(RoleHelper::LEADER_AIEC, 'CGK');
        $leaderCbm = $this->makeUser(RoleHelper::LEADER_CBM, 'CGK');
        $picPainting = $this->makeUser(RoleHelper::PIC_PAINTING, 'CGK');

        $aiecEntry = $this->seedRosterPerson('U101', 'Karyawan AIEC NullTeam', 'CGK', null, $this->divAiec, 'PAGI', 'P40');
        $cbmEntry = $this->seedRosterPerson('U102', 'Karyawan CBM Cabin', 'CGK', 'CBM', $this->divCabin, 'PAGI', 'P40');
        $suppEntry = $this->seedRosterPerson('U103', 'Karyawan Supporting', 'CGK', null, $this->divSupporting, 'PAGI', 'P40');
        $paintEntry = $this->seedRosterPerson('U104', 'Karyawan Painting', 'CGK', 'PAINTING', $this->divPainting, 'PAGI', 'P40');

        // AIEC leader sees only AIEC
        Livewire::actingAs($leaderAiec)
            ->test(LeaderDailyCheckin::class)
            ->assertSee('Karyawan AIEC NullTeam')
            ->assertDontSee('Karyawan CBM Cabin')
            ->assertDontSee('Karyawan Supporting')
            ->assertDontSee('Karyawan Painting')
            ->call('setAttendance', $cbmEntry->id, 'H')
            ->assertStatus(403);

        // CBM leader sees Cabin + Supporting, never AIEC or Painting
        Livewire::actingAs($leaderCbm)
            ->test(LeaderDailyCheckin::class)
            ->assertSee('Karyawan CBM Cabin')
            ->assertSee('Karyawan Supporting')
            ->assertDontSee('Karyawan AIEC NullTeam')
            ->assertDontSee('Karyawan Painting')
            ->call('setAttendance', $aiecEntry->id, 'H')
            ->assertStatus(403);

        // Painting PIC sees only Painting
        Livewire::actingAs($picPainting)
            ->test(LeaderDailyCheckin::class)
            ->assertSee('Karyawan Painting')
            ->assertDontSee('Karyawan AIEC NullTeam')
            ->assertDontSee('Karyawan CBM Cabin')
            ->call('setAttendance', $cbmEntry->id, 'H')
            ->assertStatus(403);
    }

    public function test_records_all_five_radio_statuses_and_scorer_recognizes_spd_and_asm(): void
    {
        $leader = $this->makeUser(RoleHelper::LEADER_AIEC, 'CGK');

        $e1 = $this->seedRosterPerson('S101', 'Staff Hadir', 'CGK', 'AIEC', $this->divAiec, 'PAGI', 'P40');
        $e2 = $this->seedRosterPerson('S102', 'Staff Sakit', 'CGK', 'AIEC', $this->divAiec, 'PAGI', 'P40');
        $e3 = $this->seedRosterPerson('S103', 'Staff SPD', 'CGK', 'AIEC', $this->divAiec, 'PAGI', 'P40');
        $e4 = $this->seedRosterPerson('S104', 'Staff ASM', 'CGK', 'AIEC', $this->divAiec, 'PAGI', 'P40');
        $e5 = $this->seedRosterPerson('S105', 'Staff Cuti', 'CGK', 'AIEC', $this->divAiec, 'PAGI', 'P40');

        Livewire::actingAs($leader)
            ->test(LeaderDailyCheckin::class)
            ->call('setAttendance', $e1->id, 'H')
            ->call('setAttendance', $e2->id, 'S')
            ->call('setAttendance', $e3->id, 'SPD')
            ->call('setAttendance', $e4->id, 'ASM')
            ->call('setAttendance', $e5->id, 'C');

        $expected = [
            'S101' => ['code' => 'H', 'group' => 'hadir'],
            'S102' => ['code' => 'S', 'group' => 'sakit'],
            'S103' => ['code' => 'SPD', 'group' => 'spd'],
            'S104' => ['code' => 'ASM', 'group' => 'assessment'],
            'S105' => ['code' => 'C', 'group' => 'cuti'],
        ];

        foreach ($expected as $nik => $meta) {
            $rec = AttendanceRecord::query()->where('employee_nik', $nik)->whereDate('work_date', $this->date)->first();
            $this->assertNotNull($rec, "Missing AttendanceRecord for {$nik}");
            $this->assertSame($meta['code'], $rec->status_code);
            $this->assertSame($meta['group'], $rec->status_group);
            $this->assertSame('08:00:00', $rec->scheduled_start);
            $this->assertSame('LEADER_CHECKIN', $rec->source);
        }

        $score = app(AttendanceScorer::class)->build(
            Carbon::parse($this->date),
            Carbon::parse($this->date),
            ['CGK'],
            'AIEC'
        );
        $byNik = $score['rows']->keyBy('nik');
        $this->assertSame(1, $byNik['S103']['present'], 'SPD should count as present');
        $this->assertSame(0, $byNik['S103']['absent'], 'SPD should not count as absent');
        $this->assertSame(1, $byNik['S104']['assessment'], 'ASM should count as assessment');
    }

    public function test_bulk_mark_visible_present_skips_already_marked_rows(): void
    {
        $leader = $this->makeUser(RoleHelper::LEADER_AIEC, 'CGK');

        $e1 = $this->seedRosterPerson('B101', 'Staff Pagi 1', 'CGK', 'AIEC', $this->divAiec, 'PAGI', 'P40');
        $e2 = $this->seedRosterPerson('B102', 'Staff Pagi 2', 'CGK', 'AIEC', $this->divAiec, 'PAGI', 'P40');
        $e3 = $this->seedRosterPerson('B103', 'Staff Malam 1', 'CGK', 'AIEC', $this->divAiec, 'MALAM', 'M40');

        Livewire::actingAs($leader)
            ->test(LeaderDailyCheckin::class)
            ->call('setAttendance', $e1->id, 'S')
            ->set('shiftFilter', 'PAGI')
            ->call('markVisiblePresent');

        $this->assertSame('S', AttendanceRecord::where('employee_nik', 'B101')->value('status_code'));
        $this->assertSame('H', AttendanceRecord::where('employee_nik', 'B102')->value('status_code'));
        $this->assertNull(AttendanceRecord::where('employee_nik', 'B103')->first());
    }

    public function test_leader_can_access_checkin_under_production_without_development_attendance_access(): void
    {
        $leaderAiec = $this->makeUser(RoleHelper::LEADER_AIEC, 'CGK');
        $leaderCbm = $this->makeUser(RoleHelper::LEADER_CBM, 'CGK');

        $this->actingAs($leaderAiec)
            ->get(route('modules.leader-attendance'))
            ->assertOk()
            ->assertSee('Daily Attendance')
            ->assertDontSee('Kehadiran Harian');

        $this->actingAs($leaderCbm)
            ->get(route('modules.leader-attendance'))
            ->assertOk()
            ->assertSee('Daily Attendance')
            ->assertDontSee('Kehadiran Harian');

        // Leaders still cannot open Development / Attendance analytics
        $this->actingAs($leaderAiec)->get(route('attendance.index'))->assertForbidden();
        $this->actingAs($leaderCbm)->get(route('attendance.index'))->assertForbidden();
    }

    public function test_station_compliance_monitoring_shift_cutoffs_and_excel_export(): void
    {
        Carbon::setTestNow('2026-12-20 10:30:00');
        $admin = $this->makeUser(RoleHelper::SUPER_ADMIN, null);

        $c1 = $this->seedRosterPerson('C101', 'CGK AIEC 1', 'CGK', 'AIEC', $this->divAiec, 'PAGI', 'P40');
        $this->seedRosterPerson('C102', 'CGK AIEC 2', 'CGK', 'AIEC', $this->divAiec, 'MALAM', 'M40');
        $c3 = $this->seedRosterPerson('C103', 'SUB CBM 1', 'SUB', 'CBM', $this->divCabin, 'PAGI', 'P40');

        // Record SUB CBM 1 completely, leave CGK AIEC 1 (Morning, past 09:00 cutoff) pending
        Livewire::actingAs($admin)
            ->test(LeaderDailyCheckin::class)
            ->call('setAttendance', $c3->id, 'H')
            ->assertSee('Station & Unit Compliance')
            ->assertSee('Past Cutoff')
            ->assertSee('Complete')
            ->assertSee('Export Excel')
            ->call('exportExcel')
            ->assertFileDownloaded('Daily Attendance 2026-12-20.xlsx');

        // Verify compliance summary helper
        $summary = LeaderDailyCheckin::complianceSummaryForUser($admin, $this->date);
        $this->assertSame(3, $summary['scheduled']);
        $this->assertSame(1, $summary['recorded']);
        $this->assertSame(2, $summary['pending']);
        $this->assertSame(1, $summary['complete_groups']);
        $this->assertSame(1, $summary['past_cutoff_groups']);

        // Record CGK AIEC 1 (Morning), leaving only Night shift (21:00 cutoff) pending -> status becomes Pending
        Livewire::actingAs($admin)
            ->test(LeaderDailyCheckin::class)
            ->call('setAttendance', $c1->id, 'H');

        $afterMorning = LeaderDailyCheckin::complianceSummaryForUser($admin, $this->date);
        $this->assertSame(0, $afterMorning['past_cutoff_groups']);
        $cgkGroup = collect($afterMorning['groups'])->firstWhere('station', 'CGK');
        $this->assertSame('Pending', $cgkGroup['status_label']);

        // Main Attendance & Discipline page displays Today's Daily Attendance Compliance widget
        $this->actingAs($admin)
            ->get(route('attendance.index'))
            ->assertOk()
            ->assertSee("Today's Daily Attendance Compliance", false)
            ->assertSee('2 / 3 Recorded');
    }

    public function test_leader_with_p33_day_code_sees_and_records_morning_to_afternoon_only(): void
    {
        $leader = $this->makeUser(RoleHelper::LEADER_AIEC, 'CGK', 'L001');
        $this->seedRosterPerson('L001', 'Leader Pagi P33', 'CGK', 'AIEC', $this->divAiec, 'PAGI', 'P33');

        // Notice p33NullShift has shift = null to verify resolution directly from shift_code
        $p33Entry = $this->seedRosterPerson('D101', 'Staff P33 NullShift', 'CGK', 'AIEC', $this->divAiec, null, 'P33');
        $p40Entry = $this->seedRosterPerson('D102', 'Staff P40 Pagi', 'CGK', 'AIEC', $this->divAiec, 'PAGI', 'P40');
        $s12Entry = $this->seedRosterPerson('D103', 'Staff S12 Siang', 'CGK', 'AIEC', $this->divAiec, null, 'S12');
        $m11Entry = $this->seedRosterPerson('D104', 'Staff M11 Malam', 'CGK', 'AIEC', $this->divAiec, 'MALAM', 'M11');
        $s66Entry = $this->seedRosterPerson('D105', 'Staff S66 MalamCode', 'CGK', 'AIEC', $this->divAiec, null, 'S66');
        $this->seedRosterPerson('D106', 'Staff OFF Libur', 'CGK', 'AIEC', $this->divAiec, null, 'OFF');

        Livewire::actingAs($leader)
            ->test(LeaderDailyCheckin::class)
            ->assertSee('Your Shift: P33')
            ->assertSee('Staff P33 NullShift')
            ->assertSee('Staff P40 Pagi')
            ->assertSee('Staff S12 Siang')
            ->assertDontSee('Staff M11 Malam')
            ->assertDontSee('Staff S66 MalamCode')
            ->assertDontSee('Staff OFF Libur')
            ->call('setAttendance', $p33Entry->id, 'H')
            ->call('setAttendance', $s12Entry->id, 'H');

        $this->assertSame('H', AttendanceRecord::where('employee_nik', 'D101')->value('status_code'));
        $this->assertSame('H', AttendanceRecord::where('employee_nik', 'D103')->value('status_code'));

        // Attempting to record Night staff (M11 / S66) from a P33 day leader is blocked
        Livewire::actingAs($leader)
            ->test(LeaderDailyCheckin::class)
            ->call('setAttendance', $m11Entry->id, 'H')
            ->assertStatus(403);

        Livewire::actingAs($leader)
            ->test(LeaderDailyCheckin::class)
            ->call('setAttendance', $s66Entry->id, 'H')
            ->assertStatus(403);

        // Verify p40Entry exists cleanly in scope
        $this->assertNotNull($p40Entry->id);
    }

    public function test_leader_with_m11_night_code_sees_and_records_night_shift_only(): void
    {
        $leader = $this->makeUser(RoleHelper::LEADER_AIEC, 'CGK', 'L002');
        $this->seedRosterPerson('L002', 'Leader Malam M11', 'CGK', 'AIEC', $this->divAiec, 'MALAM', 'M11');

        $p33Entry = $this->seedRosterPerson('N101', 'Staff P33 Day', 'CGK', 'AIEC', $this->divAiec, 'PAGI', 'P33');
        $s12Entry = $this->seedRosterPerson('N102', 'Staff S12 Afternoon', 'CGK', 'AIEC', $this->divAiec, 'SIANG', 'S12');
        $m11Entry = $this->seedRosterPerson('N103', 'Staff M11 Night', 'CGK', 'AIEC', $this->divAiec, null, 'M11');
        $m40Entry = $this->seedRosterPerson('N104', 'Staff M40 Night', 'CGK', 'AIEC', $this->divAiec, 'MALAM', 'M40');
        $s66Entry = $this->seedRosterPerson('N105', 'Staff S66 Night', 'CGK', 'AIEC', $this->divAiec, null, 'S66');

        Livewire::actingAs($leader)
            ->test(LeaderDailyCheckin::class)
            ->assertSee('Your Shift: M11')
            ->assertSee('Staff M11 Night')
            ->assertSee('Staff M40 Night')
            ->assertSee('Staff S66 Night')
            ->assertDontSee('Staff P33 Day')
            ->assertDontSee('Staff S12 Afternoon')
            ->call('setAttendance', $m11Entry->id, 'H')
            ->call('setAttendance', $s66Entry->id, 'H');

        $this->assertSame('H', AttendanceRecord::where('employee_nik', 'N103')->value('status_code'));
        $this->assertSame('H', AttendanceRecord::where('employee_nik', 'N105')->value('status_code'));

        // Attempting to record Day staff (P33 / S12) from an M11 night leader is blocked
        Livewire::actingAs($leader)
            ->test(LeaderDailyCheckin::class)
            ->call('setAttendance', $p33Entry->id, 'H')
            ->assertStatus(403);

        Livewire::actingAs($leader)
            ->test(LeaderDailyCheckin::class)
            ->call('setAttendance', $s12Entry->id, 'H')
            ->assertStatus(403);

        $this->assertNotNull($m40Entry->id);
    }

    public function test_off_duty_leader_sees_no_staff_and_cannot_record_attendance(): void
    {
        $leader = $this->makeUser(RoleHelper::LEADER_AIEC, 'CGK', 'L003');
        $this->seedRosterPerson('L003', 'Leader Off Duty', 'CGK', 'AIEC', $this->divAiec, null, 'OFF');
        $dayEntry = $this->seedRosterPerson('O101', 'Staff P33 Active', 'CGK', 'AIEC', $this->divAiec, 'PAGI', 'P33');

        Livewire::actingAs($leader)
            ->test(LeaderDailyCheckin::class)
            ->assertSee('Off Duty')
            ->assertDontSee('Staff P33 Active')
            ->call('setAttendance', $dayEntry->id, 'H')
            ->assertStatus(403);
    }

    public function test_station_report_status_grid_shows_green_and_red_cards_with_filter_and_click(): void
    {
        $admin = $this->makeUser(RoleHelper::SUPER_ADMIN, null);

        CbmStation::updateOrCreate(
            ['station_code' => 'CGK'],
            ['station_name' => 'Station CGK', 'has_cbm' => true, 'has_aiec' => true, 'is_painting_hub' => true, 'status' => 'Aktif']
        );
        CbmStation::updateOrCreate(
            ['station_code' => 'SUB'],
            ['station_name' => 'Station SUB', 'has_cbm' => true, 'has_aiec' => false, 'is_painting_hub' => false, 'status' => 'Aktif']
        );
        CbmStation::updateOrCreate(
            ['station_code' => 'DPS'],
            ['station_name' => 'Station DPS', 'has_cbm' => true, 'has_aiec' => false, 'is_painting_hub' => false, 'status' => 'Aktif']
        );

        // SUB: CBM Day 1/1 -> complete (green)
        $subDay = $this->seedRosterPerson('G_SUB1', 'SUB CBM Day', 'SUB', 'CBM', $this->divCabin, 'PAGI', 'P40');

        // CGK: CBM Day 1/1 + CBM Night 0/1 (partial), AIEC JT Day 1/1 + AIEC JT Night 0/1 (partial), Painting Day 0/1 (missing)
        $cgkCbmDay = $this->seedRosterPerson('G_CC1', 'CGK CBM Day', 'CGK', 'CBM', $this->divCabin, 'PAGI', 'P40');
        $this->seedRosterPerson('G_CC2', 'CGK CBM Night', 'CGK', 'CBM', $this->divCabin, 'MALAM', 'M40');
        $cgkAiecDay = $this->seedRosterPerson('G_CA1', 'CGK AIEC JT Day', 'CGK', 'AIEC', $this->divAiec, 'PAGI', 'P40');
        Employee::where('nik', 'G_CA1')->update(['aoc' => 'JT']);
        $this->seedRosterPerson('G_CA2', 'CGK AIEC JT Night', 'CGK', 'AIEC', $this->divAiec, 'MALAM', 'M40');
        Employee::where('nik', 'G_CA2')->update(['aoc' => 'JT']);
        $this->seedRosterPerson('G_CA_NO_AOC', 'CGK AIEC Tanpa AOC', 'CGK', 'AIEC', $this->divAiec, 'PAGI', 'P40');
        Employee::where('nik', 'G_CA_NO_AOC')->update(['aoc' => null]);
        $this->seedRosterPerson('G_CP1', 'CGK Paint Day', 'CGK', 'PAINTING', $this->divPainting, 'PAGI', 'P40');

        // DPS: CBM Day 0/1 -> missing (red)
        $this->seedRosterPerson('G_DPS1', 'DPS CBM Day', 'DPS', 'CBM', $this->divCabin, 'PAGI', 'P40');

        $component = Livewire::actingAs($admin)
            ->test(LeaderDailyCheckin::class)
            ->call('setAttendance', $subDay->id, 'H')
            ->call('setAttendance', $cgkCbmDay->id, 'H')
            ->call('setAttendance', $cgkAiecDay->id, 'H')
            ->assertSee('Station Report Status')
            ->assertSee('All (3)')
            ->assertSee('Lengkap (1)')
            ->assertSee('Sebagian (1)')
            ->assertSee('Belum Input (1)')
            ->assertSeeHtml('data-sta-code="SUB"')
            ->assertSeeHtml('data-sta-status="complete"')
            ->assertSeeHtml('data-sta-code="CGK"')
            ->assertSeeHtml('data-sta-status="partial"')
            ->assertSeeHtml('data-sta-code="DPS"')
            ->assertSeeHtml('data-sta-status="missing"')
            ->assertSeeHtml('data-unit="cbm" data-unit-status="partial"')
            ->assertSeeHtml('data-unit="aiec" data-unit-status="partial"')
            ->assertSeeHtml('data-unit="painting" data-unit-status="missing"');

        // Filter Lengkap -> only SUB
        $component->call('setStationStatusFilter', 'complete')
            ->assertSeeHtml('data-sta-code="SUB"')
            ->assertDontSeeHtml('data-sta-code="CGK"')
            ->assertDontSeeHtml('data-sta-code="DPS"');

        // Filter Sebagian -> only CGK
        $component->call('setStationStatusFilter', 'partial')
            ->assertSeeHtml('data-sta-code="CGK"')
            ->assertDontSeeHtml('data-sta-code="SUB"')
            ->assertDontSeeHtml('data-sta-code="DPS"');

        // Filter Belum Input -> only DPS
        $component->call('setStationStatusFilter', 'missing')
            ->assertSeeHtml('data-sta-code="DPS"')
            ->assertDontSeeHtml('data-sta-code="SUB"')
            ->assertDontSeeHtml('data-sta-code="CGK"');

        // Click CGK card opens detail modal WITHOUT auto-filtering table below
        $component->call('setStationStatusFilter', 'all')
            ->call('openStationDetailModal', 'CGK')
            ->assertSet('stationFilter', '')
            ->assertSet('detailModalStation', 'CGK')
            ->assertSee('Status Input Daily Attendance — STA CGK')
            ->assertSee('Shift 2 · Night (Malam)')
            ->assertSee('Shift 1 · Day (Pagi–Siang)')
            ->assertSee('AIEC')
            ->assertSee('JT')
            ->assertSee('TANPA AOC')
            ->assertSee('Painting')
            ->assertSee('Salin Peringatan WA')
            ->assertSee('[REMINDER DAILY ATTENDANCE]')
            ->assertSee('AIEC [JT] — Night (Malam): 0/1 tercatat (1 belum input)');

        // Apply targeted filter for TANPA AOC slot -> clears stale search, sets AOC_NONE, dispatches scroll event, shows only Tanpa AOC rows
        $component->set('search', 'stale-term')
            ->call('applyStationModalFilter', 'CGK', 'aiec', 'DAY', LeaderDailyCheckin::AOC_NONE)
            ->assertSet('stationFilter', 'CGK')
            ->assertSet('divisionFilter', 'aiec')
            ->assertSet('shiftFilter', 'DAY')
            ->assertSet('aocFilter', LeaderDailyCheckin::AOC_NONE)
            ->assertSet('search', '')
            ->assertSet('detailModalStation', '')
            ->assertDispatched('la-scroll-to-table')
            ->assertSee('CGK AIEC Tanpa AOC')
            ->assertDontSee('CGK AIEC JT Day');

        // Apply targeted filter from inside modal -> filters main table to CGK AIEC Night JT and closes modal
        $component->call('applyStationModalFilter', 'CGK', 'aiec', 'MALAM', 'JT')
            ->assertSet('stationFilter', 'CGK')
            ->assertSet('divisionFilter', 'aiec')
            ->assertSet('shiftFilter', 'MALAM')
            ->assertSet('aocFilter', 'JT')
            ->assertSet('detailModalStation', '')
            ->assertDispatched('la-scroll-to-table')
            ->assertSee('CGK AIEC JT Night')
            ->assertDontSee('CGK CBM Day')
            ->assertDontSee('SUB CBM Day');
    }

    public function test_single_station_leader_does_not_see_other_stations_status_grid(): void
    {
        $leader = $this->makeUser(RoleHelper::LEADER_AIEC, 'CGK');
        $leaderCbm = $this->makeUser(RoleHelper::LEADER_CBM, 'CGK');

        foreach (['CGK', 'SUB', 'DPS'] as $code) {
            CbmStation::updateOrCreate(
                ['station_code' => $code],
                [
                    'station_name' => "Station {$code}",
                    'has_cbm' => true,
                    'has_aiec' => true,
                    'status' => 'Aktif',
                ]
            );
        }

        $this->seedRosterPerson('L201', 'CGK AIEC Only', 'CGK', 'AIEC', $this->divAiec, 'PAGI', 'P40');
        $this->seedRosterPerson('L202', 'SUB AIEC Other', 'SUB', 'AIEC', $this->divAiec, 'PAGI', 'P40');

        // Single-station Leader AIEC never sees Station Report Status or can call oversight actions
        Livewire::actingAs($leader)
            ->test(LeaderDailyCheckin::class)
            ->assertDontSee('Station Report Status')
            ->assertDontSeeHtml('data-sta-code="SUB"')
            ->assertDontSeeHtml('data-sta-code="DPS"')
            ->assertSee('CGK AIEC Only')
            ->assertDontSee('SUB AIEC Other')
            ->call('openStationDetailModal', 'CGK')
            ->assertForbidden();

        Livewire::actingAs($leader)
            ->test(LeaderDailyCheckin::class)
            ->call('setStationStatusFilter', 'missing')
            ->assertForbidden();

        // Even a Leader CBM with multi-STA access must not see Station Report Status
        Livewire::actingAs($leaderCbm)
            ->test(LeaderDailyCheckin::class)
            ->assertDontSee('Station Report Status')
            ->call('openStationDetailModal', 'CGK')
            ->assertForbidden();
    }

    public function test_whatsapp_format_modal_generates_attendance_summary_with_present_and_absent_reasons(): void
    {
        $leader = $this->makeUser(RoleHelper::LEADER_AIEC, 'CGK');

        $rDayPresent = $this->seedRosterPerson('WA101', 'Budi Santoso', 'CGK', 'AIEC', $this->divAiec, 'PAGI', 'P40');
        $rDaySick = $this->seedRosterPerson('WA102', 'Siti Aminah', 'CGK', 'AIEC', $this->divAiec, 'PAGI', 'P40');
        $rDayLeave = $this->seedRosterPerson('WA103', 'Andi Wijaya', 'CGK', 'AIEC', $this->divAiec, 'PAGI', 'P40');
        $rNightPresent = $this->seedRosterPerson('WA104', 'Dedi Pratama', 'CGK', 'AIEC', $this->divAiec, 'MALAM', 'M40');

        AttendanceRecord::create([
            'employee_nik' => $rDayPresent->employee_id,
            'employee_name' => $rDayPresent->employee_name,
            'station' => 'CGK',
            'work_date' => $this->date,
            'status_code' => 'H',
            'status_group' => 'hadir',
            'source' => 'LEADER_CHECKIN',
        ]);
        AttendanceRecord::create([
            'employee_nik' => $rDaySick->employee_id,
            'employee_name' => $rDaySick->employee_name,
            'station' => 'CGK',
            'work_date' => $this->date,
            'status_code' => 'S',
            'status_group' => 'sakit',
            'source' => 'LEADER_CHECKIN',
            'notes' => 'Demam tinggi',
        ]);
        AttendanceRecord::create([
            'employee_nik' => $rDayLeave->employee_id,
            'employee_name' => $rDayLeave->employee_name,
            'station' => 'CGK',
            'work_date' => $this->date,
            'status_code' => 'C',
            'status_group' => 'cuti',
            'source' => 'LEADER_CHECKIN',
        ]);
        AttendanceRecord::create([
            'employee_nik' => $rNightPresent->employee_id,
            'employee_name' => $rNightPresent->employee_name,
            'station' => 'CGK',
            'work_date' => $this->date,
            'status_code' => 'H',
            'status_group' => 'hadir',
            'source' => 'LEADER_CHECKIN',
        ]);

        $component = Livewire::actingAs($leader)
            ->test(LeaderDailyCheckin::class)
            ->call('openWhatsappModal')
            ->assertSet('isWhatsappModalOpen', true)
            ->assertSee('Salin Format WhatsApp');

        $waText = (string) $component->get('whatsappText');
        $this->assertStringContainsString('Selamat Pagi,', $waText);
        $this->assertStringContainsString('Day Shift', $waText);
        $this->assertStringContainsString('1. Budi Santoso / WA101', $waText);
        $this->assertStringContainsString('Night Shift', $waText);
        $this->assertStringContainsString('1. Dedi Pratama / WA104', $waText);
        $this->assertStringContainsString('Tidak Hadir :', $waText);
        $this->assertStringContainsString('Siti Aminah / WA102 / Sakit - Demam tinggi', $waText);
        $this->assertStringContainsString('Andi Wijaya / WA103 / Cuti', $waText);
        $this->assertStringContainsString('Terimakasih', $waText);
        $this->assertStringContainsString('AIEC CGK', $waText);
    }

    public function test_toggle_and_clear_attendance_uncheck_records_and_enforce_scope(): void
    {
        $leader = $this->makeUser(RoleHelper::LEADER_AIEC, 'CGK');
        $cgkEntry = $this->seedRosterPerson('UN101', 'Rina Present', 'CGK', 'AIEC', $this->divAiec, 'PAGI', 'P40');
        $upgEntry = $this->seedRosterPerson('UN102', 'Tono UPG', 'UPG', 'AIEC', $this->divAiec, 'PAGI', 'P40');

        // 1. Toggle ON sets H, second toggle OFF deletes record and clears note
        Livewire::actingAs($leader)
            ->test(LeaderDailyCheckin::class)
            ->call('toggleAttendance', $cgkEntry->id, 'H')
            ->assertSee('Uncheck All (1)');

        $this->assertDatabaseHas('attendance_records', [
            'employee_nik' => 'UN101',
            'work_date' => $this->date,
            'status_code' => 'H',
        ]);

        Livewire::actingAs($leader)
            ->test(LeaderDailyCheckin::class)
            ->call('toggleAttendance', $cgkEntry->id, 'H')
            ->assertDontSee('Uncheck All (');

        $this->assertDatabaseMissing('attendance_records', [
            'employee_nik' => 'UN101',
            'work_date' => $this->date,
        ]);

        // 2. Toggle switches directly from H to S without clearing
        Livewire::actingAs($leader)
            ->test(LeaderDailyCheckin::class)
            ->call('toggleAttendance', $cgkEntry->id, 'H')
            ->call('toggleAttendance', $cgkEntry->id, 'S');

        $this->assertDatabaseHas('attendance_records', [
            'employee_nik' => 'UN101',
            'work_date' => $this->date,
            'status_code' => 'S',
        ]);

        // 3. Explicit clearAttendance removes record and denies out-of-scope station
        Livewire::actingAs($leader)
            ->test(LeaderDailyCheckin::class)
            ->call('clearAttendance', $cgkEntry->id);

        $this->assertDatabaseMissing('attendance_records', [
            'employee_nik' => 'UN101',
            'work_date' => $this->date,
        ]);

        AttendanceRecord::create([
            'employee_nik' => $upgEntry->employee_id,
            'employee_name' => $upgEntry->employee_name,
            'station' => 'UPG',
            'work_date' => $this->date,
            'status_code' => 'H',
            'status_group' => 'hadir',
            'source' => 'LEADER_CHECKIN',
        ]);

        Livewire::actingAs($leader)
            ->test(LeaderDailyCheckin::class)
            ->call('clearAttendance', $upgEntry->id)
            ->assertForbidden();

        $this->assertDatabaseHas('attendance_records', [
            'employee_nik' => 'UN102',
            'work_date' => $this->date,
        ]);
    }

    public function test_clear_visible_attendance_only_unchecks_filtered_staff(): void
    {
        $leader = $this->makeUser(RoleHelper::LEADER_AIEC, 'CGK');
        $morning = $this->seedRosterPerson('BV101', 'Pagi Staff', 'CGK', 'AIEC', $this->divAiec, 'PAGI', 'P40');
        $night = $this->seedRosterPerson('BV102', 'Malam Staff', 'CGK', 'AIEC', $this->divAiec, 'MALAM', 'M40');
        $otherSta = $this->seedRosterPerson('BV103', 'Other STA', 'SUB', 'AIEC', $this->divAiec, 'PAGI', 'P40');

        foreach ([$morning, $night, $otherSta] as $entry) {
            AttendanceRecord::create([
                'employee_nik' => $entry->employee_id,
                'employee_name' => $entry->employee_name,
                'station' => $entry->station,
                'work_date' => $this->date,
                'status_code' => 'H',
                'status_group' => 'hadir',
                'source' => 'LEADER_CHECKIN',
            ]);
        }

        Livewire::actingAs($leader)
            ->test(LeaderDailyCheckin::class)
            ->set('shiftFilter', 'PAGI')
            ->call('clearVisibleAttendance');

        $this->assertDatabaseMissing('attendance_records', ['employee_nik' => 'BV101', 'work_date' => $this->date]);
        $this->assertDatabaseHas('attendance_records', ['employee_nik' => 'BV102', 'work_date' => $this->date]);
        $this->assertDatabaseHas('attendance_records', ['employee_nik' => 'BV103', 'work_date' => $this->date]);
    }

    public function test_daily_attendance_pulls_canonical_profile_from_employee_db_and_excludes_resigned_or_unregistered_staff(): void
    {
        $admin = $this->makeUser(RoleHelper::SUPER_ADMIN, null);

        // Employee DB has authoritative name, station, division, job_title, and AOC
        Employee::create([
            'nik' => 'EM101',
            'name' => 'BUDI RESMI DB',
            'station' => 'CGK',
            'division_id' => $this->divAiec->id,
            'job_title' => 'STAFF AC RESMI',
            'aoc' => 'JT',
            'status' => 'Aktif',
        ]);

        // Stale roster entry has old name, old station (SUB), old team (CBM), old position
        $staleEntry = RosterEntry::create([
            'work_date' => $this->date,
            'station' => 'SUB',
            'employee_id' => 'EM101',
            'employee_name' => 'BUDI LAMA ROSTER',
            'team' => 'CBM',
            'position' => 'JABATAN LAMA',
            'shift_code' => 'P40',
            'shift' => 'PAGI',
        ]);

        // Resigned employee with resign_date <= work_date must be excluded
        Employee::create([
            'nik' => 'EM102',
            'name' => 'RESIGNED STAFF',
            'station' => 'CGK',
            'division_id' => $this->divAiec->id,
            'status' => 'Resign',
            'resign_date' => '2026-12-19',
        ]);
        $resignedEntry = RosterEntry::create([
            'work_date' => $this->date,
            'station' => 'CGK',
            'employee_id' => 'EM102',
            'employee_name' => 'RESIGNED STAFF',
            'team' => 'AIEC',
            'shift_code' => 'P40',
            'shift' => 'PAGI',
        ]);

        // Roster entry with no matching Employee DB record must be excluded
        $unregisteredEntry = RosterEntry::create([
            'work_date' => $this->date,
            'station' => 'CGK',
            'employee_id' => 'EM999',
            'employee_name' => 'ORPHAN ROSTER STAFF',
            'team' => 'AIEC',
            'shift_code' => 'P40',
            'shift' => 'PAGI',
        ]);

        Livewire::actingAs($admin)
            ->test(LeaderDailyCheckin::class)
            ->set('stationFilter', 'CGK')
            ->set('divisionFilter', 'aiec')
            ->assertSee('BUDI RESMI DB')
            ->assertSee('STAFF AC RESMI')
            ->assertSee('JT')
            ->assertDontSee('BUDI LAMA ROSTER')
            ->assertDontSee('RESIGNED STAFF')
            ->assertDontSee('ORPHAN ROSTER STAFF');

        // Attempting to check in resigned or unregistered staff is blocked with 422
        Livewire::actingAs($admin)
            ->test(LeaderDailyCheckin::class)
            ->call('setAttendance', $resignedEntry->id, 'H')
            ->assertStatus(422);

        Livewire::actingAs($admin)
            ->test(LeaderDailyCheckin::class)
            ->call('setAttendance', $unregisteredEntry->id, 'H')
            ->assertStatus(422);

        // Checking in EM101 syncs canonical Employee DB fields onto both attendance_records & roster_entries
        Livewire::actingAs($admin)
            ->test(LeaderDailyCheckin::class)
            ->call('setAttendance', $staleEntry->id, 'H');

        $this->assertDatabaseHas('attendance_records', [
            'employee_nik' => 'EM101',
            'employee_name' => 'BUDI RESMI DB',
            'station' => 'CGK',
            'status_code' => 'H',
        ]);

        $staleEntry->refresh();
        $this->assertSame('BUDI RESMI DB', $staleEntry->employee_name);
        $this->assertSame('CGK', $staleEntry->station);
        $this->assertSame('AIEC', $staleEntry->team);
        $this->assertSame('STAFF AC RESMI', $staleEntry->position);
        $this->assertSame('JT', $staleEntry->aoc);
    }

    public function test_daily_attendance_posts_status_to_roster_and_restores_original_shift_on_present_or_uncheck(): void
    {
        $leader = $this->makeUser(RoleHelper::LEADER_AIEC, 'CGK');
        $entry = $this->seedRosterPerson('PS101', 'Siti Post Roster', 'CGK', 'AIEC', $this->divAiec, 'PAGI', 'P40');

        // 1. Mark S (Sick) -> posts S & shift=null to roster_entries while backing up P40/PAGI
        Livewire::actingAs($leader)
            ->test(LeaderDailyCheckin::class)
            ->call('setAttendance', $entry->id, 'S')
            ->assertSee('Siti Post Roster')
            ->assertSee('P40');

        $entry->refresh();
        $this->assertSame('S', $entry->shift_code);
        $this->assertNull($entry->shift);
        $this->assertSame('P40', $entry->original_shift_code);
        $this->assertSame('PAGI', $entry->original_shift);

        // RosterManpowerService::dailySummary immediately reflects S (SAKIT) instead of WORKING
        $daily = app(RosterManpowerService::class)->dailySummary($this->date, 'CGK', 'AIEC');
        $this->assertSame(1, $daily['kpis']['sakit']);
        $this->assertSame(0, $daily['kpis']['working']);

        // 2. Switch back to H (Present) -> restores original P40/PAGI shift on roster_entries
        Livewire::actingAs($leader)
            ->test(LeaderDailyCheckin::class)
            ->call('setAttendance', $entry->id, 'H');

        $entry->refresh();
        $this->assertSame('P40', $entry->shift_code);
        $this->assertSame('PAGI', $entry->shift);
        $this->assertNull($entry->original_shift_code);
        $this->assertNull($entry->original_shift);

        // 3. Mark C (Leave) then Uncheck (clearAttendance) -> deletes attendance_records & restores P40/PAGI
        Livewire::actingAs($leader)
            ->test(LeaderDailyCheckin::class)
            ->call('setAttendance', $entry->id, 'C');

        $entry->refresh();
        $this->assertSame('C', $entry->shift_code);
        $this->assertNull($entry->shift);
        $this->assertSame('P40', $entry->original_shift_code);

        Livewire::actingAs($leader)
            ->test(LeaderDailyCheckin::class)
            ->call('clearAttendance', $entry->id);

        $this->assertDatabaseMissing('attendance_records', [
            'employee_nik' => 'PS101',
            'work_date' => $this->date,
        ]);

        $entry->refresh();
        $this->assertSame('P40', $entry->shift_code);
        $this->assertSame('PAGI', $entry->shift);
        $this->assertNull($entry->original_shift_code);
        $this->assertNull($entry->original_shift);
    }

    public function test_aiec_cgk_leader_is_strictly_scoped_by_both_aoc_and_own_shift_and_implicit_off_day(): void
    {
        // Leader IU on Day shift (P33)
        $leaderIuDay = $this->makeUser(RoleHelper::LEADER_AIEC, 'CGK', 'LIU01');
        $leaderIuDay->update(['aiec_aoc' => 'IU']);
        $this->seedRosterPerson('LIU01', 'Leader IU Pagi', 'CGK', 'AIEC', $this->divAiec, 'PAGI', 'P33');
        Employee::where('nik', 'LIU01')->update(['aoc' => 'IU']);

        // Leader JT on Night shift (M11)
        $leaderJtNight = $this->makeUser(RoleHelper::LEADER_AIEC, 'CGK', 'LJT01');
        $leaderJtNight->update(['aiec_aoc' => 'JT']);
        $this->seedRosterPerson('LJT01', 'Leader JT Malam', 'CGK', 'AIEC', $this->divAiec, 'MALAM', 'M11');
        Employee::where('nik', 'LJT01')->update(['aoc' => 'JT']);

        // Leader DCE without users.aiec_aoc set -> must still fall back to Employee DB AOC ('DCE')
        $leaderDceOff = $this->makeUser(RoleHelper::LEADER_AIEC, 'CGK', 'LDCE01');
        Employee::create([
            'nik' => 'LDCE01',
            'name' => 'Leader DCE Off',
            'station' => 'CGK',
            'division_id' => $this->divAiec->id,
            'aoc' => 'DCE',
            'status' => 'Aktif',
        ]);
        // Has a roster entry on another day in Dec 2026, but NO entry on $this->date (implicit OFF day)
        RosterEntry::create([
            'work_date' => '2026-12-21',
            'station' => 'CGK',
            'employee_id' => 'LDCE01',
            'employee_name' => 'Leader DCE Off',
            'team' => 'AIEC',
            'aoc' => 'DCE',
            'shift_code' => 'P33',
            'shift' => 'PAGI',
        ]);

        // Seed subordinates across IU, JT, ID, DCE and Day (P33/S12) vs Night (M11)
        $iuPagi = $this->seedRosterPerson('SUB_IU_P', 'Staff IU Pagi', 'CGK', 'AIEC', $this->divAiec, 'PAGI', 'P33');
        Employee::where('nik', 'SUB_IU_P')->update(['aoc' => 'IU']);

        $iuSiang = $this->seedRosterPerson('SUB_IU_S', 'Staff IU Siang', 'CGK', 'AIEC', $this->divAiec, 'SIANG', 'S12');
        Employee::where('nik', 'SUB_IU_S')->update(['aoc' => 'IU']);

        $iuMalam = $this->seedRosterPerson('SUB_IU_M', 'Staff IU Malam', 'CGK', 'AIEC', $this->divAiec, 'MALAM', 'M11');
        Employee::where('nik', 'SUB_IU_M')->update(['aoc' => 'IU']);

        $jtPagi = $this->seedRosterPerson('SUB_JT_P', 'Staff JT Pagi', 'CGK', 'AIEC', $this->divAiec, 'PAGI', 'P33');
        Employee::where('nik', 'SUB_JT_P')->update(['aoc' => 'JT']);

        $jtMalam = $this->seedRosterPerson('SUB_JT_M', 'Staff JT Malam', 'CGK', 'AIEC', $this->divAiec, 'MALAM', 'M11');
        Employee::where('nik', 'SUB_JT_M')->update(['aoc' => 'JT']);

        $idPagi = $this->seedRosterPerson('SUB_ID_P', 'Staff ID Pagi', 'CGK', 'AIEC', $this->divAiec, 'PAGI', 'P33');
        Employee::where('nik', 'SUB_ID_P')->update(['aoc' => 'ID']);

        $dcePagi = $this->seedRosterPerson('SUB_DCE_P', 'Staff DCE Pagi', 'CGK', 'AIEC', $this->divAiec, 'PAGI', 'P33');
        Employee::where('nik', 'SUB_DCE_P')->update(['aoc' => 'DCE']);

        // 1. Leader IU (P33) sees ONLY IU Morning-Afternoon, cannot view or check in IU Night or JT/ID/DCE
        $iuComponent = Livewire::actingAs($leaderIuDay)
            ->test(LeaderDailyCheckin::class)
            ->assertSee('AOC IU')
            ->assertSee('Your Shift: P33')
            ->assertSee('Staff IU Pagi')
            ->assertSee('Staff IU Siang')
            ->assertDontSee('Staff IU Malam')
            ->assertDontSee('Staff JT Pagi')
            ->assertDontSee('Staff JT Malam')
            ->assertDontSee('Staff ID Pagi')
            ->assertDontSee('Staff DCE Pagi')
            ->call('setAttendance', $iuPagi->id, 'H')
            ->call('setAttendance', $iuSiang->id, 'H')
            ->call('openWhatsappModal');

        $this->assertStringContainsString('AIEC CGK - IU', (string) $iuComponent->get('whatsappText'));
        $this->assertDatabaseHas('attendance_records', ['employee_nik' => 'SUB_IU_P', 'status_code' => 'H']);
        $this->assertDatabaseHas('attendance_records', ['employee_nik' => 'SUB_IU_S', 'status_code' => 'H']);

        // Leader IU (P33) is blocked (403) from checking in IU Night, JT Day, ID Day, DCE Day
        Livewire::actingAs($leaderIuDay)->test(LeaderDailyCheckin::class)->call('setAttendance', $iuMalam->id, 'H')->assertForbidden();
        Livewire::actingAs($leaderIuDay)->test(LeaderDailyCheckin::class)->call('setAttendance', $jtPagi->id, 'H')->assertForbidden();
        Livewire::actingAs($leaderIuDay)->test(LeaderDailyCheckin::class)->call('setAttendance', $idPagi->id, 'H')->assertForbidden();
        Livewire::actingAs($leaderIuDay)->test(LeaderDailyCheckin::class)->call('setAttendance', $dcePagi->id, 'H')->assertForbidden();

        // 2. Leader JT (M11) sees ONLY JT Night, cannot view or check in JT Day or IU Night
        Livewire::actingAs($leaderJtNight)
            ->test(LeaderDailyCheckin::class)
            ->assertSee('AOC JT')
            ->assertSee('Your Shift: M11')
            ->assertSee('Staff JT Malam')
            ->assertDontSee('Staff JT Pagi')
            ->assertDontSee('Staff IU Malam')
            ->assertDontSee('Staff IU Pagi')
            ->call('setAttendance', $jtMalam->id, 'H');

        $this->assertDatabaseHas('attendance_records', ['employee_nik' => 'SUB_JT_M', 'status_code' => 'H']);
        Livewire::actingAs($leaderJtNight)->test(LeaderDailyCheckin::class)->call('setAttendance', $jtPagi->id, 'H')->assertForbidden();
        Livewire::actingAs($leaderJtNight)->test(LeaderDailyCheckin::class)->call('setAttendance', $iuMalam->id, 'H')->assertForbidden();

        // 3. Leader DCE on implicit OFF day (no row on Dec 20, has row on Dec 21) resolves AOC=DCE from Employee DB and is Off Duty
        $this->assertSame('DCE', LeaderDailyCheckin::allowedAocFor($leaderDceOff));
        Livewire::actingAs($leaderDceOff)
            ->test(LeaderDailyCheckin::class)
            ->assertSee('AOC DCE')
            ->assertSee('Off Duty')
            ->assertDontSee('Staff DCE Pagi')
            ->call('setAttendance', $dcePagi->id, 'H')
            ->assertForbidden();
    }

    public function test_sole_or_multi_station_leader_with_all_shifts_flag_can_manage_both_shifts_across_assigned_stations(): void
    {
        // 1. MDC + AMQ AIEC Leader (scheduled Morning P33, covers MDC & AMQ both shifts)
        $leaderMdcAmq = $this->makeUser(RoleHelper::LEADER_AIEC, 'MDC', 'LDR_MDC_AMQ');
        $leaderMdcAmq->update([
            'sta_scope_mode' => \App\Services\Auth\StationScopeService::MODE_CUSTOM_STAS,
            'allowed_stations' => ['MDC', 'AMQ'],
            'work_sta_scope_mode' => \App\Services\Auth\StationScopeService::MODE_CUSTOM_STAS,
            'work_allowed_stations' => ['MDC', 'AMQ'],
            'attendance_all_shifts' => true,
        ]);
        $this->seedRosterPerson('LDR_MDC_AMQ', 'Leader MDC AMQ', 'MDC', 'AIEC', $this->divAiec, 'PAGI', 'P33');

        $mdcPagi = $this->seedRosterPerson('MDC_P1', 'AIEC MDC Pagi', 'MDC', 'AIEC', $this->divAiec, 'PAGI', 'P33');
        $mdcMalam = $this->seedRosterPerson('MDC_M1', 'AIEC MDC Malam', 'MDC', 'AIEC', $this->divAiec, 'MALAM', 'M11');
        $amqPagi = $this->seedRosterPerson('AMQ_P1', 'AIEC AMQ Pagi', 'AMQ', 'AIEC', $this->divAiec, 'PAGI', 'P33');
        $amqMalam = $this->seedRosterPerson('AMQ_M1', 'AIEC AMQ Malam', 'AMQ', 'AIEC', $this->divAiec, 'MALAM', 'M11');
        $cgkAiec = $this->seedRosterPerson('CGK_A1', 'AIEC CGK Luar', 'CGK', 'AIEC', $this->divAiec, 'PAGI', 'P33');
        $mdcCbm = $this->seedRosterPerson('MDC_C1', 'CBM MDC Luar', 'MDC', 'CBM', $this->divCabin, 'PAGI', 'P40');

        $this->assertFalse(LeaderDailyCheckin::canViewStationStatusOverview($leaderMdcAmq));

        Livewire::actingAs($leaderMdcAmq)
            ->test(LeaderDailyCheckin::class)
            ->assertSee('AIEC MDC Pagi')
            ->assertSee('AIEC MDC Malam')
            ->assertSee('AIEC AMQ Pagi')
            ->assertSee('AIEC AMQ Malam')
            ->assertDontSee('AIEC CGK Luar')
            ->assertDontSee('CBM MDC Luar')
            ->call('setAttendance', $mdcPagi->id, 'H')
            ->call('setAttendance', $mdcMalam->id, 'H')
            ->call('setAttendance', $amqPagi->id, 'H')
            ->call('setAttendance', $amqMalam->id, 'H');

        $this->assertDatabaseHas('attendance_records', ['employee_nik' => 'MDC_P1', 'status_code' => 'H']);
        $this->assertDatabaseHas('attendance_records', ['employee_nik' => 'MDC_M1', 'status_code' => 'H']);
        $this->assertDatabaseHas('attendance_records', ['employee_nik' => 'AMQ_P1', 'status_code' => 'H']);
        $this->assertDatabaseHas('attendance_records', ['employee_nik' => 'AMQ_M1', 'status_code' => 'H']);

        Livewire::actingAs($leaderMdcAmq)->test(LeaderDailyCheckin::class)->call('setAttendance', $cgkAiec->id, 'H')->assertForbidden();
        Livewire::actingAs($leaderMdcAmq)->test(LeaderDailyCheckin::class)->call('setAttendance', $mdcCbm->id, 'H')->assertForbidden();

        // 2. BTH Sole Leader (scheduled OFF, still manages both shifts at BTH)
        $leaderBth = $this->makeUser(RoleHelper::LEADER_AIEC, 'BTH', 'LDR_BTH');
        $leaderBth->update([
            'attendance_all_shifts' => true,
        ]);
        $this->seedRosterPerson('LDR_BTH', 'Leader BTH', 'BTH', 'AIEC', $this->divAiec, null, 'OFF');

        $bthPagi = $this->seedRosterPerson('BTH_P1', 'AIEC BTH Pagi', 'BTH', 'AIEC', $this->divAiec, 'PAGI', 'P33');
        $bthMalam = $this->seedRosterPerson('BTH_M1', 'AIEC BTH Malam', 'BTH', 'AIEC', $this->divAiec, 'MALAM', 'M11');

        Livewire::actingAs($leaderBth)
            ->test(LeaderDailyCheckin::class)
            ->assertSee('AIEC BTH Pagi')
            ->assertSee('AIEC BTH Malam')
            ->call('setAttendance', $bthPagi->id, 'H')
            ->call('setAttendance', $bthMalam->id, 'H');

        $this->assertDatabaseHas('attendance_records', ['employee_nik' => 'BTH_P1', 'status_code' => 'H']);
        $this->assertDatabaseHas('attendance_records', ['employee_nik' => 'BTH_M1', 'status_code' => 'H']);

        // 3. Super Admin toggles attendance_all_shifts via User Management
        \App\Models\Airport::firstOrCreate(['kode' => 'SUB'], ['nama' => 'Juanda', 'kota' => 'Surabaya', 'status' => 'Aktif']);
        CbmStation::firstOrCreate(['station_code' => 'SUB'], ['station_name' => 'Juanda', 'status' => 'Aktif']);
        $superAdmin = $this->makeUser(RoleHelper::SUPER_ADMIN, null, 'SA_TEST_SHIFT');
        $leaderDefault = $this->makeUser(RoleHelper::LEADER_AIEC, 'SUB', 'LDR_SUB_DEF');
        $pos = \App\Models\Position::firstOrCreate(['name' => 'Leader'], ['status' => 'Aktif']);
        $leaderDefault->update(['position_id' => $pos->id]);

        Livewire::actingAs($superAdmin)
            ->test(\App\Livewire\Users\Index::class)
            ->call('edit', $leaderDefault->id)
            ->assertSet('attendance_all_shifts', false)
            ->set('attendance_all_shifts', true)
            ->call('update')
            ->assertHasNoErrors();

        $this->assertTrue((bool) $leaderDefault->fresh()->attendance_all_shifts);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'Ubah akses shift absensi',
        ]);
    }
}

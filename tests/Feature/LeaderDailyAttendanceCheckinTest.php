<?php

namespace Tests\Feature;

use App\Helpers\RoleHelper;
use App\Livewire\Modules\Attendance\LeaderDailyCheckin;
use App\Models\AttendanceRecord;
use App\Models\Division;
use App\Models\Employee;
use App\Models\RosterEntry;
use App\Models\ShiftCode;
use App\Models\User;
use App\Services\Attendance\AttendanceScorer;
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
        ShiftCode::firstOrCreate(['code' => 'M40'], ['shift' => 'MALAM', 'time_range' => '20:00-05:00']);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function makeUser(string $role, ?string $station): User
    {
        $user = User::factory()->create([
            'is_default_password' => false,
            'status' => 'active',
            'station' => $station,
        ]);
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
            ->assertFileDownloaded('Daily-Attendance-2026-12-20.xlsx');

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
}

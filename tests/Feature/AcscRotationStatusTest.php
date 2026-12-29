<?php

namespace Tests\Feature;

use App\Livewire\Modules\Inspection\AcSurveillance;
use App\Models\AcscInspection;
use App\Models\Aircraft;
use App\Models\Rotation;
use App\Models\User;
use App\Services\Acsc\AcscCalendarPlanner;
use App\Services\Acsc\AcscFleetService;
use App\Services\Acsc\AcscRotationStatusService;
use App\Services\Acsc\AcscSummaryService;
use App\Helpers\RoleHelper;
use Database\Seeders\RegistryPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class AcscRotationStatusTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        app(AcscRotationStatusService::class)->clearMemoryCache();
        $this->seed(RegistryPermissionSeeder::class);
    }

    private function makeAdmin(): User
    {
        $user = User::factory()->create([
            'status' => 'active',
            'is_default_password' => false,
        ]);
        $user->assignRole(RoleHelper::SUPER_ADMIN);

        return $user;
    }

    /**
     * @param  array<string, array<int, array<int, mixed>>>  $sheets
     */
    private function createRotationWorkbook(string $title, string $filename, array $sheets): Rotation
    {
        $spreadsheet = new Spreadsheet;
        $sheetIndex = 0;

        foreach ($sheets as $sheetTitle => $rows) {
            $sheet = $sheetIndex === 0
                ? $spreadsheet->getActiveSheet()
                : $spreadsheet->createSheet();
            $sheet->setTitle($sheetTitle);
            $sheet->fromArray($rows);
            $sheetIndex++;
        }

        $relPath = 'rotations/'.$filename;
        $absPath = Storage::path($relPath);
        @mkdir(dirname($absPath), 0777, true);
        (new Xlsx($spreadsheet))->save($absPath);
        $spreadsheet->disconnectWorksheets();

        return Rotation::create([
            'title' => $title,
            'file_path' => $relPath,
            'html_path' => '',
        ]);
    }

    public function test_falls_back_to_master_fleet_status_when_no_rotation_exists(): void
    {
        Storage::fake('local');

        Aircraft::create(['registration' => 'PK-LUV', 'maskapai' => 'BATIK AIR', 'tipe' => 'A320', 'status' => 'Aktif']);
        Aircraft::create(['registration' => 'PK-LRG', 'maskapai' => 'BATIK AIR', 'tipe' => 'A320', 'status' => 'AOG']);

        $fleetService = app(AcscFleetService::class);
        $snapshot = $fleetService->getRotationStatusSnapshot();

        $this->assertFalse($snapshot['has_rotation']);

        $luv = $fleetService->resolveAircraftStatus('PK-LUV', 'Aktif');
        $this->assertSame('Aktif', $luv['status']);
        $this->assertSame('master', $luv['source']);
        $this->assertFalse($luv['is_grounded']);

        $lrg = $fleetService->resolveAircraftStatus('PK-LRG', 'AOG');
        $this->assertSame('AOG', $lrg['status']);
        $this->assertSame('master', $lrg['source']);
        $this->assertTrue($lrg['is_grounded']);

        Livewire::actingAs($this->makeAdmin())
            ->test(AcSurveillance::class)
            ->assertSee('Status: Master Fleet');
    }

    public function test_resolves_dynamic_statuses_from_all_aoc_rotation_and_updates_when_newer_rotation_uploaded(): void
    {
        Storage::fake('local');

        // Master fleet has defaults that differ from the rotation
        Aircraft::create(['registration' => 'PK-LUV', 'maskapai' => 'BATIK AIR', 'tipe' => 'A320', 'status' => 'Aktif']);
        Aircraft::create(['registration' => 'PK-LRG', 'maskapai' => 'BATIK AIR', 'tipe' => 'A320', 'status' => 'Aktif']);
        Aircraft::create(['registration' => 'PK-LFK', 'maskapai' => 'BATIK AIR', 'tipe' => 'A320', 'status' => 'Aktif']);
        Aircraft::create(['registration' => 'PK-BGF', 'maskapai' => 'BATIK AIR', 'tipe' => 'B738', 'status' => 'Aktif']);
        Aircraft::create(['registration' => 'PK-XYZ', 'maskapai' => 'BATIK AIR', 'tipe' => 'A320', 'status' => 'Maintenance']);
        Aircraft::create(['registration' => 'PK-LQP', 'maskapai' => 'LION AIR', 'tipe' => 'B739', 'status' => 'Aktif']);

        $this->createRotationWorkbook(
            'AIRCRAFT ROTATION 01 OKT 2026',
            'all-aoc-01okt2026.xlsx',
            [
                'BOEING BATIK' => [
                    ['AIRCRAFT ROTATION BATIK AIR 01 OKT 2026'],
                    [],
                    [],
                    [null, null, null, null, null, '6200', null, null, '6201'],
                    ['LUV', null, null, 'CGK', null, null, 'UPG', null, null, 'CGK'],
                    [],
                    [null, '1', null, null, '11:40', null, '13:50', '15:30', null, '15:40'],
                    [],
                    ['LRG', null, null, 'UPG', null, null, 'AOG D/T HYD FAULT'],
                    [],
                    ['LFK', null, null, 'CGK', null, null, 'C-CHECK'],
                    [],
                    ['BGF', null, null, 'SUB', null, null, 'STBY'],
                ],
                'LION AIR' => [
                    ['LION AIR 01 OKT 2026'],
                    [],
                    [],
                    [null, null, null, null, null, '610'],
                    ['LQP', null, null, 'CGK', null, null, 'SUB'],
                    [],
                    [null, '1', null, null, '08:00', null, '09:30'],
                ],
            ]
        );

        app(AcscRotationStatusService::class)->clearMemoryCache();
        $fleetService = app(AcscFleetService::class);
        $summaryService = app(AcscSummaryService::class);
        $planner = app(AcscCalendarPlanner::class);

        $activeByAoc = $fleetService->getActiveFleetByAoc();
        $groundedByAoc = $fleetService->getGroundedFleetByAoc();

        $batikActiveRegs = collect($activeByAoc['BATIK AIR'])->pluck('reg')->all();
        $batikGroundedRegs = collect($groundedByAoc['BATIK AIR'])->pluck('reg')->all();
        $nonRotationRegs = collect($fleetService->getNonRotationFleet())->pluck('reg')->all();

        $this->assertEqualsCanonicalizing(['PK-LUV', 'PK-BGF'], $batikActiveRegs);
        $this->assertEqualsCanonicalizing(['PK-LRG', 'PK-LFK'], $batikGroundedRegs);
        $this->assertEqualsCanonicalizing(['PK-XYZ'], $nonRotationRegs);

        // Input / Plan dropdown only includes rotated aircraft when rotation exists
        $rotRegs = $fleetService->getRotationRegistrations();
        $this->assertContains('PK-LUV', $rotRegs);
        $this->assertNotContains('PK-XYZ', $rotRegs);

        $luvStatus = $fleetService->resolveAircraftStatus('PK-LUV', 'Aktif');
        $this->assertSame('Operate', $luvStatus['status']);
        $this->assertSame('rotation', $luvStatus['source']);
        $this->assertSame('CGK', $luvStatus['station']);

        $lrgStatus = $fleetService->resolveAircraftStatus('PK-LRG', 'Aktif');
        $this->assertSame('AOG', $lrgStatus['status']);
        $this->assertSame('UPG', $lrgStatus['station']);
        $this->assertTrue($lrgStatus['is_grounded']);

        $lfkStatus = $fleetService->resolveAircraftStatus('PK-LFK', 'Aktif');
        $this->assertSame('Maintenance', $lfkStatus['status']);
        $this->assertTrue($lfkStatus['is_grounded']);

        $bgfStatus = $fleetService->resolveAircraftStatus('PK-BGF', 'Aktif');
        $this->assertSame('Standby', $bgfStatus['status']);
        $this->assertFalse($bgfStatus['is_grounded']);

        // Unlisted aircraft falls back to Master Fleet status in resolveAircraftStatus,
        // and is separated into the Non-Rotasi tab instead of active surveillance targets
        $xyzStatus = $fleetService->resolveAircraftStatus('PK-XYZ', 'Maintenance');
        $this->assertSame('Maintenance', $xyzStatus['status']);
        $this->assertSame('master', $xyzStatus['source']);

        $dash = $summaryService->getDashboardData(2026, 4);
        $this->assertSame(2, $dash['BATIK AIR']['total']);
        $this->assertSame(2, $dash['BATIK AIR']['aog']);
        $this->assertSame(1, $dash['BATIK AIR']['statusBreakdown']['operate']);
        $this->assertSame(1, $dash['BATIK AIR']['statusBreakdown']['standby']);
        $this->assertSame(1, $dash['BATIK AIR']['statusBreakdown']['aog']);
        $this->assertSame(1, $dash['BATIK AIR']['statusBreakdown']['maintenance']);

        $calStatus = $planner->getFleetSurveillanceStatus(2026, 4);
        $lrgCal = collect($calStatus['BATIK AIR']['aircraft'])->firstWhere('reg', 'PK-LRG');
        $this->assertSame('aog', $lrgCal['status']);
        $this->assertSame('AOG', $lrgCal['opStatus']);
        $this->assertSame('rotation', $lrgCal['opSource']);

        // Create an inspection for PK-LUV to verify Detail Modal renders live status
        $insp = AcscInspection::create([
            'ac_reg' => 'PK-LUV',
            'operator' => 'BATIK AIR',
            'aoc' => 'BATIK AIR',
            'type' => 'A320',
            'sta_sector' => 'CGK',
            'surveyor' => 'Tester',
            'date' => '2026-10-01',
            'score_total' => 95,
            'grade' => 'A',
            'area_scores' => ['CABIN' => 95],
        ]);

        // Upload a NEWER rotation: PK-LRG becomes Operate, PK-LUV becomes AOG
        $this->createRotationWorkbook(
            'AIRCRAFT ROTATION 02 OKT 2026',
            'all-aoc-02okt2026.xlsx',
            [
                'BOEING BATIK' => [
                    ['AIRCRAFT ROTATION BATIK AIR 02 OKT 2026'],
                    [],
                    [],
                    [null, null, null, null, null, '6220'],
                    ['LRG', null, null, 'UPG', null, null, 'CGK'],
                    [],
                    [null, '1', null, null, '09:00', null, '10:30'],
                    [],
                    ['LUV', null, null, 'CGK', null, null, 'AOG ENGINE CHECK'],
                ],
                'LION AIR' => [
                    ['LION AIR 02 OKT 2026'],
                    [],
                    [],
                    [null, null, null, null, null, '610'],
                    ['LQP', null, null, 'CGK', null, null, 'SUB'],
                    [],
                    [null, '1', null, null, '08:00', null, '09:30'],
                ],
            ]
        );

        app(AcscRotationStatusService::class)->clearMemoryCache();

        $this->assertSame('Operate', $fleetService->resolveAircraftStatus('PK-LRG', 'Aktif')['status']);
        $this->assertSame('AOG', $fleetService->resolveAircraftStatus('PK-LUV', 'Aktif')['status']);

        $component = Livewire::actingAs($this->makeAdmin())
            ->test(AcSurveillance::class)
            ->assertSee('Sync AC Rotation: 02 Oct 2026');

        // Ensure zero emojis / forbidden symbols in rendered output on Overview tab
        $this->assertSame(0, preg_match('/[\x{1F300}-\x{1F9FF}]|[\x{2600}-\x{26FF}]|[\x{2700}-\x{27BF}]/u', $component->html()));

        $component->call('openDetail', $insp->id)
            ->assertSee('Fleet Status: AOG')
            ->assertSee('AOG ENGINE CHECK')
            ->call('openFleetStatusModal', 'PK-LUV')
            ->assertSee('Live dari AC Rotation');
    }

    public function test_batik_only_rotation_overlays_batik_without_wiping_lion_air_statuses(): void
    {
        Storage::fake('local');

        Aircraft::create(['registration' => 'PK-LUV', 'maskapai' => 'BATIK AIR', 'tipe' => 'A320', 'status' => 'Aktif']);
        Aircraft::create(['registration' => 'PK-LQP', 'maskapai' => 'LION AIR', 'tipe' => 'B739', 'status' => 'Aktif']);

        // Earlier All-AOC rotation: PK-LUV Operate, PK-LQP AOG
        $this->createRotationWorkbook(
            'AIRCRAFT ROTATION 01 OKT 2026',
            'all-aoc-base.xlsx',
            [
                'BATIK' => [
                    ['BATIK 01 OKT 2026'],
                    [],
                    [],
                    [null, null, null, null, null, '6200'],
                    ['LUV', null, null, 'CGK', null, null, 'UPG'],
                    [],
                    [null, '1', null, null, '07:00', null, '09:00'],
                ],
                'LION' => [
                    ['LION 01 OKT 2026'],
                    [],
                    [],
                    ['LQP', null, null, 'CGK', null, null, 'AOG'],
                ],
            ]
        );

        // Newer Batik-only LGT rotation: PK-LUV now AOG; Lion Air not included
        $this->createRotationWorkbook(
            'BATIK AIR ROTATION 02 OKT 2026',
            'batik-only-02okt2026.xlsx',
            [
                'BATIK' => [
                    ['BATIK AIR 02 OKT 2026'],
                    [],
                    [],
                    ['LUV', null, null, 'CGK', null, null, 'AOG'],
                ],
            ]
        );

        app(AcscRotationStatusService::class)->clearMemoryCache();
        $fleetService = app(AcscFleetService::class);

        $luv = $fleetService->resolveAircraftStatus('PK-LUV', 'Aktif');
        $lqp = $fleetService->resolveAircraftStatus('PK-LQP', 'Aktif');

        $this->assertSame('AOG', $luv['status']);
        $this->assertSame('2026-10-02', $luv['rotation_date']);

        // Lion Air stays AOG from the All-AOC baseline instead of reverting to Master Fleet "Aktif"
        $this->assertSame('AOG', $lqp['status']);
        $this->assertSame('rotation', $lqp['source']);
        $this->assertSame('2026-10-01', $lqp['rotation_date']);
    }

    public function test_non_rotation_tab_lists_and_deletes_unrotated_aircraft_while_preserving_past_inspections(): void
    {
        Storage::fake('local');

        $activeAc = Aircraft::create(['registration' => 'PK-LUV', 'maskapai' => 'BATIK AIR', 'tipe' => 'A320', 'status' => 'Aktif']);
        $staleAc = Aircraft::create(['registration' => 'PK-OLD', 'maskapai' => 'BATIK AIR', 'tipe' => 'A320', 'status' => 'Non-Aktif']);

        $oldInsp = AcscInspection::create([
            'ac_reg' => 'PK-OLD',
            'operator' => 'BATIK AIR',
            'aoc' => 'BATIK AIR',
            'type' => 'A320',
            'sta_sector' => 'CGK',
            'surveyor' => 'Surveyor',
            'date' => now()->subDays(95)->toDateString(),
            'score_total' => 88,
            'grade' => 'B',
            'area_scores' => ['CABIN' => 88],
        ]);

        $this->createRotationWorkbook(
            'AIRCRAFT ROTATION TODAY',
            'rot-nonrot-test.xlsx',
            [
                'BATIK' => [
                    ['BATIK AIR'],
                    [],
                    [],
                    [null, null, null, null, null, '6200'],
                    ['LUV', null, null, 'CGK', null, null, 'UPG'],
                    [],
                    [null, '1', null, null, '07:00', null, '09:00'],
                ],
            ]
        );

        app(AcscRotationStatusService::class)->clearMemoryCache();
        $admin = $this->makeAdmin();

        $component = Livewire::actingAs($admin)
            ->test(AcSurveillance::class)
            ->set('activeTab', 'non_rotation')
            ->assertSee('PK-OLD')
            ->assertSee('3 bulan lalu')
            ->assertDontSee('<td>PK-LUV</td>', false);

        // Safety guard: active rotated aircraft cannot be deleted through Non-Rotasi endpoint
        $component->call('deleteNonRotationAircraft', $activeAc->id);
        $this->assertDatabaseHas('aircrafts', ['id' => $activeAc->id]);

        // Deleting non-rotation aircraft removes only master aircraft row, preserving past inspection
        $component->call('deleteNonRotationAircraft', $staleAc->id);
        $this->assertDatabaseMissing('aircrafts', ['id' => $staleAc->id]);
        $this->assertDatabaseHas('acsc_inspections', ['id' => $oldInsp->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'Hapus Pesawat Non-Rotasi']);
    }
}

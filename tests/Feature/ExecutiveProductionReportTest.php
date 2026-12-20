<?php

namespace Tests\Feature;

use App\Helpers\RoleHelper;
use App\Models\AircraftCleaning;
use App\Models\CmlLog;
use App\Models\NsrdiLog;
use App\Models\User;
use App\Services\Reports\ProductionExecutiveService;
use Database\Seeders\RegistryPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExecutiveProductionReportTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RegistryPermissionSeeder::class);

        $this->admin = User::factory()->create([
            'status' => 'active',
            'is_default_password' => false,
        ]);
        $this->admin->assignRole(RoleHelper::SUPER_ADMIN);
    }

    public function test_executive_production_report_page_renders_successfully(): void
    {
        $this->actingAs($this->admin)
            ->get(route('reports.executive'))
            ->assertOk()
            ->assertSee('Executive Production Meeting Dashboard')
            ->assertSee('3 Pillars')
            ->assertSee('Pillar 1: Cabin Maintenance')
            ->assertSee('Pillar 2: Aircraft Painting')
            ->assertSee('Pillar 3: Aircraft Cleaning')
            ->assertSee('Top Aircraft by Defect / Task Volume')
            ->assertSee('Total Production Man-Hours')
            ->assertSee('Open Task Bottleneck Analysis')
            ->assertDontSee('Armada')
            ->assertDontSee('Kirim Laporan WA')
            ->assertDontSee('Hari Ini')
            ->assertDontSee('Total Produksi')
            ->assertDontSee('Analisis Kendala');

        $this->actingAs($this->admin)
            ->get(route('reports.executive.pdf'))
            ->assertOk()
            ->assertSee('Production Output Matrix by Station')
            ->assertSee('Top 5 Open Task Bottlenecks')
            ->assertDontSee('Pesawat')
            ->assertDontSee('Matriks Hasil Produksi');
    }

    public function test_production_executive_service_calculates_all_pillars(): void
    {
        NsrdiLog::create([
            'aircraft_registration' => 'PK-LNF',
            'nsrdi_number' => 'NSRDI-TEST-001',
            'plan_date' => now()->toDateString(),
            'category' => 'CBM',
            'plan_station' => 'CGK',
            'act_station' => 'CGK',
            'aoc' => 'JT',
            'status' => 'Closed',
            'description' => 'Tray table latch broken',
            'is_submitted' => true,
        ]);

        NsrdiLog::create([
            'aircraft_registration' => 'PK-LPA',
            'nsrdi_number' => 'NSRDI-PAINT-001',
            'plan_date' => now()->toDateString(),
            'category' => 'PAINTING',
            'plan_station' => 'CGK',
            'act_station' => 'CGK',
            'aoc' => 'ID',
            'status' => 'Closed',
            'description' => 'Repainting section 41 due to PPO',
            'is_submitted' => true,
        ]);

        CmlLog::create([
            'aircraft_registration' => 'PK-LNF',
            'station' => 'CGK',
            'date' => now()->toDateString(),
            'operator' => 'LION AIR',
            'status' => 'Closed',
            'description' => 'Recline wire broken at seat 14A',
        ]);

        AircraftCleaning::create([
            'aircraft_registration' => 'PK-LNF',
            'aircraft_type' => 'B737-800NG',
            'date' => now()->toDateString(),
            'station' => 'CGK',
            'shift' => 'Pagi',
            'type' => 'DCI',
            'status' => 'Closed',
            'operator' => 'LION AIR',
            'man_power' => 6,
            'man_hour' => 1.5,
        ]);

        $service = app(ProductionExecutiveService::class);
        $report = $service->getProductionReport(now()->toDateString(), now()->toDateString());

        $this->assertGreaterThanOrEqual(1, $report['kpis']['cbm']['total']);
        $this->assertGreaterThanOrEqual(1, $report['kpis']['painting']['total']);
        $this->assertGreaterThanOrEqual(1, $report['kpis']['cleaning']['total']);
        $this->assertArrayHasKey('cbm_stations', $report['matrices']);
        $this->assertArrayHasKey('painting_stations', $report['matrices']);
        $this->assertArrayHasKey('top_defects', $report['pareto']);
    }

    public function test_cml_index_page_renders_standalone(): void
    {
        CmlLog::create([
            'aircraft_registration' => 'PK-BGF',
            'station' => 'SUB',
            'date' => now()->toDateString(),
            'operator' => 'BATIK AIR',
            'status' => 'Open',
            'description' => 'Lavatory sink faucet loose',
        ]);

        $this->actingAs($this->admin)
            ->get(route('modules.cml'))
            ->assertOk()
            ->assertSee('CML')
            ->assertSee('Daftar Log CML')
            ->assertSee('CML Summary');
    }

    public function test_cml_tab_pivot_renders_pivot_summary(): void
    {
        $this->actingAs($this->admin)
            ->get(route('modules.cml', ['tab' => 'pivot']))
            ->assertOk()
            ->assertSee('CML Closed Summary');
    }

    public function test_cml_pivot_page_renders_successfully(): void
    {
        CmlLog::create([
            'aircraft_registration' => 'PK-BGF',
            'station' => 'SUB',
            'date' => now()->toDateString(),
            'operator' => 'BATIK AIR',
            'status' => 'Open',
            'description' => 'Lavatory sink faucet loose',
        ]);

        $this->actingAs($this->admin)
            ->get(route('modules.cml.pivot'))
            ->assertOk()
            ->assertSee('CML Closed Summary')
            ->assertSee('CML Closed per Station')
            ->assertSee('CML Closed per AOC')
            ->assertSee('CML Closed per Defect Category')
            ->assertSee('SUB');
    }
}

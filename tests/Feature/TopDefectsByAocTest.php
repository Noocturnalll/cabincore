<?php

namespace Tests\Feature;

use App\Helpers\RoleHelper;
use App\Models\CmlLog;
use App\Models\NsrdiLog;
use App\Models\User;
use App\Models\WoLog;
use App\Services\Analytics\TopDefectsByAocService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class TopDefectsByAocTest extends TestCase
{
    use RefreshDatabase;

    public function test_aggregates_top_15_defects_with_exact_per_aoc_and_station_breakdown(): void
    {
        $date = '2026-11-15';

        // Roller Blind: JT 10, ID 4, IU 2, IW 1 (total 17)
        for ($i = 0; $i < 10; $i++) {
            NsrdiLog::create([
                'nsrdi_number' => "NSRDI-RB-JT-{$i}",
                'aircraft_registration' => 'PK-LUV',
                'aoc' => 'Lion Air',
                'plan_date' => $date,
                'act_station' => $i < 6 ? 'CGK' : 'SUB',
                'description' => 'ROLLER BLIND WINDOW 12A MISSING',
                'status' => 'Open',
            ]);
        }
        for ($i = 0; $i < 4; $i++) {
            NsrdiLog::create([
                'nsrdi_number' => "NSRDI-RB-ID-{$i}",
                'aircraft_registration' => 'PK-BGZ',
                'aoc' => 'Batik Air',
                'plan_date' => $date,
                'act_station' => 'CGK',
                'description' => 'WINDOW SHADE 4F BROKEN',
                'status' => 'Closed',
            ]);
        }
        for ($i = 0; $i < 2; $i++) {
            WoLog::create([
                'wo_number' => "WO-RB-IU-{$i}",
                'aircraft_registration' => 'PK-SAJ',
                'date' => $date,
                'act_station' => 'DPS',
                'description' => 'BLIND ROLLER WINDOW 8C JAMMED',
                'status' => 'Open',
            ]);
        }
        CmlLog::create([
            'cml_number' => 'CML-RB-IW-1',
            'aircraft_registration' => 'PK-WHK',
            'date' => $date,
            'act_station' => 'UPG',
            'description' => 'SUNSHADE WINDOW 5A BROKEN',
            'status' => 'Closed',
        ]);

        // Routine housekeeping note must be ignored
        CmlLog::create([
            'cml_number' => 'CML-DBI-SKIP',
            'aircraft_registration' => 'PK-WHP',
            'date' => $date,
            'act_station' => 'CGK',
            'description' => 'BEAUTIFICATION INSPECTION DAILY HAS BEEN PERFORMED',
            'status' => 'Closed',
        ]);

        // Tray Table: OD 3, SL 2 (total 5)
        for ($i = 0; $i < 3; $i++) {
            NsrdiLog::create([
                'nsrdi_number' => "NSRDI-TT-OD-{$i}",
                'aircraft_registration' => '9M-LCF',
                'aoc' => 'Batik Air Malaysia',
                'plan_date' => $date,
                'act_station' => 'CGK',
                'description' => 'TRAY TABLE 14E BROKEN',
                'status' => 'Open',
            ]);
        }
        for ($i = 0; $i < 2; $i++) {
            NsrdiLog::create([
                'nsrdi_number' => "NSRDI-TT-SL-{$i}",
                'aircraft_registration' => 'HS-LTH',
                'aoc' => 'Thai Lion Air',
                'plan_date' => $date,
                'act_station' => 'DPS',
                'description' => 'TRAY TABLE LATCH 9B MISSING',
                'status' => 'Open',
            ]);
        }

        $service = app(TopDefectsByAocService::class);
        $result = $service->build($date, $date, null, 15);

        $this->assertSame(22, $result['total_defects']);
        $this->assertCount(2, $result['items']);

        $first = $result['items'][0];
        $this->assertSame(1, $first['rank']);
        $this->assertSame('Roller Blind / Window Shade', $first['defect']);
        $this->assertSame(17, $first['count']);
        $this->assertSame('JT', $first['dominant_aoc']);
        $this->assertSame(['JT' => 10, 'ID' => 4, 'IU' => 2, 'IW' => 1], $first['aoc_breakdown']);
        $this->assertSame(10, $first['aoc_matrix']['JT']);
        $this->assertSame(4, $first['aoc_matrix']['ID']);
        $this->assertSame(2, $first['aoc_matrix']['IU']);
        $this->assertSame(1, $first['aoc_matrix']['IW']);
        $this->assertSame(0, $first['aoc_matrix']['OD']);
        $this->assertSame(10, $first['top_stations']['CGK']);

        $second = $result['items'][1];
        $this->assertSame('Tray Table & Latch', $second['defect']);
        $this->assertSame(['OD' => 3, 'SL' => 2], $second['aoc_breakdown']);

        // Aircraft section / area aggregation (Window = 17, Seat & Passenger Area = 5)
        $this->assertCount(2, $result['areas']);
        $this->assertSame('Window', $result['areas'][0]['area']);
        $this->assertSame(17, $result['areas'][0]['count']);
        $this->assertSame(['JT' => 10, 'ID' => 4, 'IU' => 2, 'IW' => 1], $result['areas'][0]['aoc_breakdown']);
        $this->assertSame('Seat & Passenger Area', $result['areas'][1]['area']);
        $this->assertSame(5, $result['areas'][1]['count']);
        $this->assertSame(['OD' => 3, 'SL' => 2], $result['areas'][1]['aoc_breakdown']);

        // Station filter restricts strictly to CGK
        $cgkOnly = $service->build($date, $date, ['CGK'], 15);
        $this->assertSame(13, $cgkOnly['total_defects']);
        $this->assertSame(['JT' => 6, 'ID' => 4], $cgkOnly['items'][0]['aoc_breakdown']);
    }

    public function test_executive_report_and_pdf_render_top_15_defects_by_aoc(): void
    {
        Role::findOrCreate(RoleHelper::SUPER_ADMIN, 'web');
        $admin = User::factory()->create([
            'status' => 'active',
            'is_default_password' => false,
        ]);
        $admin->assignRole(RoleHelper::SUPER_ADMIN);

        NsrdiLog::create([
            'nsrdi_number' => 'NSRDI-EXEC-RB-1',
            'aircraft_registration' => 'PK-LUV',
            'aoc' => 'JT',
            'plan_date' => '2026-11-15',
            'act_station' => 'CGK',
            'description' => 'ROLLER BLIND 10A BROKEN',
            'status' => 'Open',
        ]);

        $this->actingAs($admin)
            ->get(route('reports.executive.pdf', ['from' => '2026-11-01', 'to' => '2026-11-30']))
            ->assertOk()
            ->assertSee('Top 15 Defect Temuan Cabin')
            ->assertSee('Roller Blind / Window Shade');
    }
}

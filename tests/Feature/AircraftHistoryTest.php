<?php

namespace Tests\Feature;

use App\Exports\AircraftHistoryExport;
use App\Helpers\RoleHelper;
use App\Livewire\Aircraft\History;
use App\Models\AcscDefect;
use App\Models\AcscInspection;
use App\Models\Aircraft;
use App\Models\CbmStation;
use App\Models\CmlLog;
use App\Models\Division;
use App\Models\DmiLog;
use App\Models\Employee;
use App\Models\IctFinding;
use App\Models\JobCrew;
use App\Models\NsrdiLog;
use App\Models\NsrdiOverdue;
use App\Models\User;
use App\Models\WoLog;
use App\Services\Acsc\AcscInspectionService;
use Database\Seeders\RegistryPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class AircraftHistoryTest extends TestCase
{
    use RefreshDatabase;

    private function createManagerUser(): User
    {
        $division = Division::firstOrCreate(['name' => 'Cabin']);
        $user = User::factory()->create([
            'is_default_password' => false,
            'status' => 'active',
            'division_id' => $division->id,
        ]);
        $user->assignRole(RoleHelper::MANAGER);

        return $user;
    }

    public function test_korhub_for_station_resolves_known_stations(): void
    {
        $this->assertNotNull(CbmStation::korhubForStation('SUB'));
        $this->assertSame(CbmStation::korhubForStation('sub'), CbmStation::korhubForStation('SUB'));
        $this->assertNull(CbmStation::korhubForStation(''));
        $this->assertNull(CbmStation::korhubForStation(null));
    }

    public function test_aircraft_history_displays_employee_name_and_nik_without_shift_placeholders(): void
    {
        $this->seed(RegistryPermissionSeeder::class);
        $user = $this->createManagerUser();

        Aircraft::create([
            'registration' => 'PK-LGP',
            'tipe' => 'B737-800',
            'maskapai' => 'LION AIR',
            'status' => 'Aktif',
        ]);

        $empBudi = Employee::create([
            'nik' => '250409',
            'name' => 'Budi Santoso',
            'station' => 'SUB',
            'status' => 'Aktif',
        ]);

        $empAndi = Employee::create([
            'nik' => '83117667',
            'name' => 'Andi Pratama',
            'station' => 'CGK',
            'status' => 'Aktif',
        ]);

        // Closed CML within 7 days (matched by name -> resolves NIK too, has evidence photo)
        CmlLog::create([
            'date' => now()->subDays(2)->toDateString(),
            'aircraft_registration' => 'PK-LGP',
            'station' => 'SUB',
            'shift' => 'Pagi',
            'kind' => 'CML',
            'no_doc' => 'CML-2026-001',
            'description' => 'Seat belt 12A replaced',
            'status' => 'Closed',
            'mp1' => 'Budi Santoso',
            'evidence_path' => 'photos/cml_seatbelt_proof.jpg',
        ]);

        // Closed WO with crew linked in job_crew (by NIK/employee_id)
        $wo = WoLog::create([
            'date' => now()->subDay()->toDateString(),
            'aircraft_registration' => 'PK-LGP',
            'act_station' => 'CGK',
            'work_group' => 'Cabin',
            'wo_number' => 'WO-99881',
            'description' => 'Replace passenger reading light',
            'status' => 'Closed',
        ]);

        JobCrew::create([
            'jobable_type' => 'wo_log',
            'jobable_id' => $wo->id,
            'employee_ref' => '83117667',
            'employee_id' => $empAndi->id,
            'man_hour' => 1.5,
            'work_date' => now()->subDay()->toDateString(),
            'station' => 'CGK',
        ]);

        // Open CML older than 7 days with NO technician assigned (must NOT show "Team Shift" or "CBM Technician")
        CmlLog::create([
            'date' => now()->subDays(15)->toDateString(),
            'aircraft_registration' => 'PK-LGP',
            'station' => 'CGK',
            'shift' => 'Siang',
            'kind' => 'CML',
            'no_doc' => 'CML-2026-002',
            'description' => 'Tray table 14C hinge loose',
            'status' => 'Open',
        ]);

        // ACSC Inspection with 1 Open defect + 1 Closed defect
        $insp = AcscInspection::create([
            'ac_reg' => 'PK-LGP',
            'operator' => 'LION AIR',
            'type' => 'B737-800',
            'aoc' => 'JT',
            'sta_sector' => 'SUB',
            'date' => now()->subDay()->toDateString(),
            'surveyor' => 'Rudi QC',
            'remarks' => 'Routine cabin check',
            'score_total' => 92.5,
            'grade' => 'A',
        ]);

        AcscDefect::create([
            'inspection_id' => $insp->id,
            'area' => 'Seat & Carpet',
            'doc_type' => 'CML',
            'no_doc' => 'DEF-OPEN-1',
            'status' => AcscDefect::STATUS_OPEN,
            'description' => 'Seat cover 08F torn',
        ]);

        AcscDefect::create([
            'inspection_id' => $insp->id,
            'area' => 'Lavatory',
            'doc_type' => 'CML',
            'no_doc' => 'DEF-CLOSED-1',
            'status' => AcscDefect::STATUS_CLOSED,
            'description' => 'Lavatory mirror cleaned and secured',
        ]);

        // 1. Simple List view renders cleanly
        $this->actingAs($user)
            ->get(route('aircraft.history'))
            ->assertOk()
            ->assertSee('PK-LGP')
            ->assertSee('B737-800')
            ->assertSee('LION AIR');

        // 2. Detail view shows real employee Name + NIK, and NEVER shift/generic placeholders
        $component = Livewire::actingAs($user)
            ->test(History::class)
            ->call('inspectAircraft', 'PK-LGP')
            ->assertSet('viewMode', 'detail')
            ->assertSet('selectedReg', 'PK-LGP')
            ->assertSee($empBudi->name)
            ->assertSee($empBudi->nik)
            ->assertSee($empAndi->name)
            ->assertSee($empAndi->nik)
            ->assertDontSee('Team Shift')
            ->assertDontSee('CBM Technician')
            ->assertDontSee('CBM Maintenance Team')
            ->assertDontSee('WG: Cabin');

        // 3. Open tab shows ONLY open items (including >7 days old open CML + open ACSC defect)
        $component->call('setDetailTab', 'open')
            ->assertSee('Tray table 14C hinge loose')
            ->assertSee('Seat cover 08F torn')
            ->assertDontSee('Seat belt 12A replaced')
            ->assertDontSee('Lavatory mirror cleaned and secured');

        // 4. Closed tab shows ONLY closed items
        $component->call('setDetailTab', 'closed')
            ->assertSee('Seat belt 12A replaced')
            ->assertSee('Lavatory mirror cleaned and secured')
            ->assertSee('Replace passenger reading light')
            ->assertDontSee('Tray table 14C hinge loose')
            ->assertDontSee('Seat cover 08F torn');

        // 5. Findings tab shows BOTH Open & Closed defects/findings
        $component->call('setDetailTab', 'findings')
            ->assertSee('Seat cover 08F torn')
            ->assertSee('Lavatory mirror cleaned and secured')
            ->assertSee('Tray table 14C hinge loose');

        // 6. Station quick filter works and isolates target station
        $component->call('setDetailTab', 'all')
            ->call('selectStation', 'SUB')
            ->assertSet('detailStation', 'SUB')
            ->assertSee('Seat belt 12A replaced')
            ->assertDontSee('Replace passenger reading light');

        $component->call('resetDetailFilters')
            ->assertSet('detailStation', '')
            ->assertSee('Replace passenger reading light');

        // 7. Inspect Job Detail modal opens and displays complete metadata
        $component->call('openJobDetail', 0)
            ->assertSet('showDetailModal', true)
            ->assertSee('Rincian Pengerjaan');
        $this->assertNotNull($component->get('activeJob'));

        $component->call('closeJobDetail')
            ->assertSet('showDetailModal', false)
            ->assertSet('activeJob', null);

        // 8. Photo lightbox preview opens and closes
        $component->call('openPhotoPreview', 'https://example.com/seat-torn.jpg', 'Foto Bukti Defect 08F')
            ->assertSet('previewPhotoUrl', 'https://example.com/seat-torn.jpg')
            ->assertSee('Foto Bukti Defect 08F')
            ->call('closePhotoPreview')
            ->assertSet('previewPhotoUrl', null);

        // 9. Executive Cabin Health Gauge & Station Maintenance Trajectory render
        $component->assertSee('Cabin Health Index')
            ->assertSee('Station Maintenance Trajectory');

        // 10. Cabin Blueprint seat & zone interactive filtering
        $component->call('selectCabinSeat', '08F')
            ->assertSet('detailSeat', '08F')
            ->assertSee('Seat cover 08F torn')
            ->call('resetCabinLocation')
            ->assertSet('detailSeat', '')
            ->assertSet('detailZone', '');

        $component->call('selectCabinZone', 'zone_a')
            ->assertSet('detailZone', 'zone_a')
            ->call('setCabinViewMode', 'blueprint')
            ->assertSet('cabinViewMode', 'blueprint');
    }

    public function test_cabin_blueprint_supports_multi_oem_aircraft_types(): void
    {
        $this->seed(RegistryPermissionSeeder::class);
        $user = $this->createManagerUser();

        // 1. ATR 72-600 Aircraft (Wings Air / Regional Turboprop)
        $atr = Aircraft::create([
            'registration' => 'PK-WFG',
            'tipe' => 'ATR72',
            'maskapai' => 'WINGS AIR',
            'status' => 'Aktif',
        ]);

        // 2. Airbus A330-900neo Aircraft (Lion Air / Widebody Twin-Aisle)
        $a330 = Aircraft::create([
            'registration' => 'PK-LDW',
            'tipe' => 'A330',
            'maskapai' => 'LION AIR',
            'status' => 'Aktif',
        ]);

        // 3. Boeing 737-900ER Aircraft (Lion Air / Extended Narrowbody)
        $b739 = Aircraft::create([
            'registration' => 'PK-LKF',
            'tipe' => 'B739ER',
            'maskapai' => 'LION AIR',
            'status' => 'Aktif',
        ]);

        // 4. Airbus A320 Aircraft (Batik Air / SpaceFlex)
        $a320 = Aircraft::create([
            'registration' => 'PK-BKF',
            'tipe' => 'A320',
            'maskapai' => 'BATIK AIR',
            'status' => 'Aktif',
        ]);

        // Test ATR 72 Blueprint (2-2 Seating, FWD Cargo & Rear Boarding Door)
        Livewire::actingAs($user)
            ->test(History::class)
            ->call('inspectAircraft', 'PK-WFG')
            ->assertSee('ATR 72-500 / ATR 72-600')
            ->assertSee('CARGO HOLD')
            ->assertSee('PROP ZONE')
            ->assertSee('PAX DOOR LH')
            ->assertSee('AFT LAV (LH)')
            ->assertDontSee('TIRAI');

        // Test Airbus A330 Blueprint (Widebody Twin-Aisle 3-3-3, 4 Doors & Mid Lavatories)
        Livewire::actingAs($user)
            ->test(History::class)
            ->call('inspectAircraft', 'PK-LDW')
            ->assertSee('Airbus A330-300 / A330-900neo')
            ->assertSee('DOOR 1L')
            ->assertSee('DOOR 2L')
            ->assertSee('DOOR 3L')
            ->assertSee('DOOR 4L')
            ->assertSee('LAV 1A')
            ->assertSee('LAV 4A');

        // Test Boeing 737-900ER Blueprint (Extended 39 Rows, Mid-Cabin Exit Door 3L/3R)
        Livewire::actingAs($user)
            ->test(History::class)
            ->call('inspectAircraft', 'PK-LKF')
            ->assertSee('Boeing 737-900ER / MAX 9')
            ->assertSee('DOOR 3L')
            ->assertSee('DOOR 3R')
            ->assertSee('TIRAI');

        // Test Airbus A320 Blueprint (SpaceFlex Lavatories & Overwing Type III)
        Livewire::actingAs($user)
            ->test(History::class)
            ->call('inspectAircraft', 'PK-BKF')
            ->assertSee('Airbus A320-200 / A320neo')
            ->assertSee('LAV F (LH)')
            ->assertSee('LAV L (LH)');

        // Known DB aircraft locks layout to database type and hides unrelated OEM switchers
        Livewire::actingAs($user)
            ->test(History::class)
            ->call('inspectAircraft', 'PK-WFG')
            ->assertSee('ATR 72-500 / ATR 72-600')
            ->assertSee('Layout Sesuai Database:')
            ->assertDontSee('Airbus A330neo (Widebody)')
            ->assertDontSee('Boeing 737-900ER')
            ->call('setLayoutOverride', 'A330')
            ->assertSet('layoutOverride', '')
            ->assertSee('ATR 72-500 / ATR 72-600');

        // Unregistered aircraft (no DB type) still supports fallback OEM layout override
        Livewire::actingAs($user)
            ->test(History::class)
            ->call('inspectAircraft', 'PK-UNK')
            ->assertSee('Pilih Layout (Tipe DB Belum Tercatat):')
            ->call('setLayoutOverride', 'A330')
            ->assertSet('layoutOverride', 'A330')
            ->assertSee('Airbus A330-300 / A330-900neo')
            ->call('setLayoutOverride', 'B739')
            ->assertSet('layoutOverride', 'B739')
            ->assertSee('Boeing 737-900ER / MAX 9');
    }

    public function test_aircraft_history_resets_stale_filters_excludes_nsrdi_overdue_and_loads_ict_defects(): void
    {
        $this->seed(RegistryPermissionSeeder::class);
        $user = $this->createManagerUser();

        Aircraft::create([
            'registration' => 'PK-DEF',
            'tipe' => 'B737-800',
            'maskapai' => 'LION AIR',
            'status' => 'Aktif',
        ]);

        Aircraft::create([
            'registration' => 'PK-CLN',
            'tipe' => 'ATR72',
            'maskapai' => 'WINGS AIR',
            'status' => 'Aktif',
        ]);

        // Duplicate NSRDI already in nsrdi_logs (must not appear twice from nsrdi_overdues)
        NsrdiLog::create([
            'aircraft_registration' => 'PK-DEF',
            'nsrdi_number' => 'NLA-DUP-001',
            'description' => 'Overhead bin 10A latch stiff',
            'plan_date' => now()->subDays(3)->toDateString(),
            'status' => 'Open',
            'plan_station' => 'CGK',
        ]);

        NsrdiOverdue::create([
            'operator' => 'JT',
            'aircraft_registration' => 'PK-DEF',
            'nsrdi_number' => 'NLA-DUP-001',
            'status' => 'Open',
            'area' => 'CBM',
            'report_date' => now()->subDays(20)->toDateString(),
            'description' => 'Duplicate overdue text that should be deduplicated',
        ]);

        // Unique open NSRDI Overdue defect
        NsrdiOverdue::create([
            'operator' => 'JT',
            'aircraft_registration' => 'PK-DEF',
            'nsrdi_number' => 'NLA-OVD-999',
            'status' => 'Open',
            'area' => 'CBM',
            'report_date' => now()->subDays(25)->toDateString(),
            'description' => 'Cover window light 17DEF broken',
        ]);

        // ICT Finding defect
        IctFinding::create([
            'date' => now()->subDays(2)->toDateString(),
            'no_finding' => 'ICT-TEST-01',
            'operator' => 'Lion Air',
            'aircraft_registration' => 'PK-DEF',
            'defect_description' => 'Armrest cover 08F torn',
            'status' => 'Open',
            'station' => 'SUB',
            'category' => 'PI',
        ]);

        // Aircraft with only historical cleaning records (>7 days old)
        DB::table('aircraft_cleanings')->insert([
            'date' => now()->subDays(20)->toDateString(),
            'aircraft_registration' => 'PK-CLN',
            'station' => 'CGK',
            'shift' => 'Pagi',
            'type' => 'General',
            'status' => 'Closed',
            'remarks' => 'General cabin cleaning completed',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Stale exterior filter + blueprint-only mode on PK-CLN must reset cleanly when inspecting PK-DEF
        $component = Livewire::actingAs($user)
            ->test(History::class)
            ->call('inspectAircraft', 'PK-CLN')
            ->assertSee('General cabin cleaning completed')
            ->call('selectExteriorArea', 'radome')
            ->call('setCabinViewMode', 'blueprint')
            ->call('backToList')
            ->assertSet('detailExteriorArea', '')
            ->assertSet('cabinViewMode', 'all')
            ->call('inspectAircraft', 'PK-DEF')
            ->assertSet('detailExteriorArea', '')
            ->assertSet('cabinViewMode', 'all')
            ->assertSee('Overhead bin 10A latch stiff')
            ->assertDontSee('Cover window light 17DEF broken')
            ->assertDontSee('NLA-OVD-999')
            ->assertSee('Armrest cover 08F torn')
            ->assertDontSee('Duplicate overdue text that should be deduplicated');

        // Selecting cabin seat must clear exterior filter cleanly
        $component->call('selectExteriorGroup', 'fuselage')
            ->assertSet('detailExteriorGroup', 'fuselage')
            ->call('selectCabinSeat', '08F')
            ->assertSet('detailExteriorGroup', '')
            ->assertSet('detailSeat', '08F')
            ->assertSee('Armrest cover 08F torn');

        // Detail modal still opens cleanly via openJobDetail without bloating snapshot
        $component->call('resetDetailFilters')
            ->call('openJobDetail', 0)
            ->assertSet('showDetailModal', true)
            ->assertSee('Rincian Pengerjaan');
        $this->assertNotNull($component->get('activeJob'));
    }

    public function test_aircraft_history_exports_pdf_and_excel_summary_for_single_aircraft(): void
    {
        $this->seed(RegistryPermissionSeeder::class);
        $user = $this->createManagerUser();

        Aircraft::create([
            'registration' => 'PK-EXP',
            'tipe' => 'B737-800',
            'maskapai' => 'LION AIR',
            'status' => 'Aktif',
        ]);

        CmlLog::create([
            'date' => now()->subDay()->toDateString(),
            'aircraft_registration' => 'PK-EXP',
            'station' => 'CGK',
            'shift' => 'Pagi',
            'kind' => 'CML',
            'no_doc' => 'CML-EXP-001',
            'description' => 'Seat cushion 14A replaced',
            'status' => 'Open',
        ]);

        $pdfResponse = $this->actingAs($user)
            ->get(route('aircraft.history.export.pdf', ['reg' => 'PK-EXP', 'days' => 7]));

        $pdfResponse->assertOk()
            ->assertSee('PK-EXP')
            ->assertSee('CML-EXP-001')
            ->assertSee('Seat cushion 14A replaced');

        $payload = (new History)->buildExportPayload('PK-EXP', 7, 'all', '', '', $user);
        $export = new AircraftHistoryExport($payload);
        $sheets = $export->sheets();

        $this->assertCount(2, $sheets);
        $this->assertSame('Rekapitulasi', $sheets[0]->title());
        $this->assertSame('Riwayat Pengerjaan', $sheets[1]->title());
        $this->assertSame(1, $sheets[1]->collection()->count());
        $this->assertStringContainsString('Seat cushion 14A replaced', (string) $sheets[1]->collection()->first()[6]);
    }

    public function test_aircraft_history_cascading_classified_types_and_full_fleet_scroll(): void
    {
        $this->seed(RegistryPermissionSeeder::class);
        $user = $this->createManagerUser();

        $this->assertSame(
            'Aircraft History',
            \App\Services\Auth\RbacTierService::availableModulePermissions()['menu.aircraft_history']
        );

        $sidebar = file_get_contents(resource_path('views/components/layouts/partials/sidebar.blade.php'));
        $this->assertIsString($sidebar);
        $this->assertStringNotContainsString('Aircraft &amp; Station History', $sidebar);
        $this->assertStringContainsString('Aircraft History', $sidebar);

        // Seed 35 Batik Air aircraft (including raw type variants B737-800NG and B738) plus other operators
        for ($i = 1; $i <= 20; $i++) {
            Aircraft::create([
                'registration' => sprintf('PK-B%02d', $i),
                'tipe' => 'A320',
                'maskapai' => 'Batik Air',
                'status' => 'Aktif',
            ]);
        }
        for ($i = 21; $i <= 34; $i++) {
            Aircraft::create([
                'registration' => sprintf('PK-B%02d', $i),
                'tipe' => $i === 34 ? 'B738' : 'B737-800NG',
                'maskapai' => 'Batik Air',
                'status' => 'Aktif',
            ]);
        }
        Aircraft::create([
            'registration' => 'PK-B35',
            'tipe' => 'A320',
            'maskapai' => 'Batik Air',
            'status' => 'Aktif',
        ]);
        Aircraft::create([
            'registration' => 'PK-W01',
            'tipe' => 'ATR72',
            'maskapai' => 'Wings Air',
            'status' => 'Aktif',
        ]);
        Aircraft::create([
            'registration' => 'PK-L01',
            'tipe' => 'B739ER',
            'maskapai' => 'Lion Air',
            'status' => 'Aktif',
        ]);

        // Selecting Batik Air must render ALL 35 rows (no 25-row cutoff) and only Batik Air classified types
        $component = Livewire::actingAs($user)
            ->test(History::class)
            ->set('filterAoc', 'Batik Air')
            ->assertViewHas('availableTypes', function ($types): bool {
                $arr = $types->all();

                return in_array('A320', $arr, true)
                    && in_array('B737-800', $arr, true)
                    && ! in_array('ATR72', $arr, true)
                    && ! in_array('B737-900ER', $arr, true)
                    && ! in_array('B737-800NG', $arr, true)
                    && ! in_array('B738', $arr, true);
            })
            ->assertViewHas('fleetList', fn ($list): bool => $list->count() === 35 && $list->total() === 35)
            ->assertSee('PK-B01')
            ->assertSee('PK-B35')
            ->assertDontSee('PK-W01');

        // Filtering Batik Air + B737-800 must match both B737-800NG (PK-B21) and B738 (PK-B34)
        $component->set('filterType', 'B737-800')
            ->assertViewHas('fleetList', fn ($list): bool => $list->total() === 14)
            ->assertSee('PK-B21')
            ->assertSee('PK-B34')
            ->assertDontSee('PK-B01');

        // Switching operator to Wings Air must reset invalid B737-800 type filter automatically
        $component->set('filterAoc', 'Wings Air')
            ->assertSet('filterType', '')
            ->assertViewHas('availableTypes', fn ($types): bool => $types->all() === ['ATR72'])
            ->assertSee('PK-W01');
    }

    public function test_excel_fractional_times_render_as_hh_mm_below_date_in_ac_history(): void
    {
        $this->seed(RegistryPermissionSeeder::class);
        $user = $this->createManagerUser();

        CmlLog::create([
            'date' => '2026-10-14',
            'aircraft_registration' => 'PK-WGO',
            'station' => 'CGK',
            'doc_type' => 'CML',
            'kind' => 'CML',
            'no_doc' => 'CML-TIME-01',
            'description' => 'CHECK CABIN LIGHTS',
            'status' => 'Closed',
            'start_perform' => '0.042824074074074',
            'finish_perform' => '0.0625',
        ]);

        Livewire::actingAs($user)
            ->test(History::class)
            ->call('inspectAircraft', 'PK-WGO')
            ->assertSee('01:02 - 01:30')
            ->assertDontSee('0.0428');
    }

    public function test_aircraft_history_health_score_matches_ac_surveillance_and_ignores_nsrdi_overdue(): void
    {
        $this->seed(RegistryPermissionSeeder::class);
        $user = $this->createManagerUser();

        foreach (['PK-SRV', 'PK-GRD-B', 'PK-GRD-C', 'PK-GRD-D', 'PK-NOSRV'] as $reg) {
            Aircraft::create([
                'registration' => $reg,
                'tipe' => 'B737-800',
                'maskapai' => 'LION AIR',
                'status' => 'Aktif',
            ]);
        }

        $perfectItems = collect(config('acsc.checklist'))
            ->map(fn (array $area): array => [
                'area' => $area['name'],
                'item' => 'ITEM',
                'func' => 5,
                'appearance' => 5,
            ])
            ->all();

        $inspection = app(AcscInspectionService::class)->saveInspection([
            'acReg' => 'PK-SRV',
            'date' => now()->subDay()->toDateString(),
            'surveyor' => 'Deni',
            'items' => $perfectItems,
            'defects' => [
                [
                    'area' => 'CABIN',
                    'docType' => 'NSRDI',
                    'noDoc' => 'NLA-SRV-001',
                    'description' => 'Seat pocket 12A torn',
                    'photos' => [],
                ],
            ],
        ]);

        $this->assertSame(99.5, (float) $inspection->score_total);
        $this->assertSame('A', $inspection->grade);

        for ($i = 1; $i <= 20; $i++) {
            NsrdiOverdue::create([
                'operator' => 'JT',
                'aircraft_registration' => 'PK-SRV',
                'nsrdi_number' => 'NSRDI-OVD-BULK-'.$i,
                'status' => 'Open',
                'area' => 'CBM',
                'report_date' => now()->subDays(30)->toDateString(),
                'description' => 'Overdue bulk defect #'.$i,
            ]);
        }

        for ($i = 1; $i <= 5; $i++) {
            DmiLog::withoutEvents(fn () => DmiLog::forceCreate([
                'date' => now()->subDays(2)->toDateString(),
                'aircraft_registration' => 'PK-SRV',
                'dmi_number' => 'DMI-SRV-'.$i,
                'description' => 'Open DMI item '.$i,
                'plan_station' => 'CGK',
                'status' => 'Open',
            ]));

            CmlLog::create([
                'date' => now()->subDays(2)->toDateString(),
                'aircraft_registration' => 'PK-SRV',
                'station' => 'CGK',
                'kind' => 'CML',
                'no_doc' => 'CML-SRV-'.$i,
                'description' => 'Open CML item '.$i,
                'status' => 'Open',
            ]);
        }

        Livewire::actingAs($user)
            ->test(History::class)
            ->call('inspectAircraft', 'PK-SRV')
            ->assertViewHas('healthData', function (array $h): bool {
                return $h['has_surveillance'] === true
                    && $h['score'] === 99.5
                    && $h['grade_letter'] === 'A'
                    && $h['grade'] === 'GRADE A'
                    && $h['status'] === 'READY FOR SERVICE'
                    && $h['open_findings'] === 1;
            })
            ->assertSee('99.5')
            ->assertSee('GRADE A')
            ->assertSee('READY FOR SERVICE')
            ->assertDontSee('NSRDI-OVD-BULK-1');

        // Closing the ACSC defect via CBM NSRDI log raises AC History score to 100 automatically like AC Surveillance
        NsrdiLog::forceCreate([
            'nsrdi_number' => 'NLA-SRV-001',
            'aircraft_registration' => 'PK-SRV',
            'status' => 'Closed',
        ]);

        Livewire::actingAs($user)
            ->test(History::class)
            ->call('inspectAircraft', 'PK-SRV')
            ->assertViewHas('healthData', function (array $h): bool {
                return $h['has_surveillance'] === true
                    && $h['score'] === 100.0
                    && $h['grade_letter'] === 'A'
                    && $h['open_findings'] === 0;
            })
            ->assertSee('100')
            ->assertDontSee('NSRDI-OVD-BULK-1');

        // Grade B, C, D stored inspections map accurately
        AcscInspection::create([
            'ac_reg' => 'PK-GRD-B',
            'operator' => 'LION AIR',
            'type' => 'B737-800',
            'aoc' => 'JT',
            'sta_sector' => 'CGK',
            'date' => now()->subDay()->toDateString(),
            'surveyor' => 'Deni',
            'score_total' => 84.5,
            'grade' => 'B',
        ]);
        AcscInspection::create([
            'ac_reg' => 'PK-GRD-C',
            'operator' => 'LION AIR',
            'type' => 'B737-800',
            'aoc' => 'JT',
            'sta_sector' => 'CGK',
            'date' => now()->subDay()->toDateString(),
            'surveyor' => 'Deni',
            'score_total' => 68.0,
            'grade' => 'C',
        ]);
        AcscInspection::create([
            'ac_reg' => 'PK-GRD-D',
            'operator' => 'LION AIR',
            'type' => 'B737-800',
            'aoc' => 'JT',
            'sta_sector' => 'CGK',
            'date' => now()->subDay()->toDateString(),
            'surveyor' => 'Deni',
            'score_total' => 52.0,
            'grade' => 'D',
        ]);

        Livewire::actingAs($user)
            ->test(History::class)
            ->call('inspectAircraft', 'PK-GRD-B')
            ->assertViewHas('healthData', fn (array $h): bool => $h['score'] === 84.5 && $h['grade_letter'] === 'B' && $h['grade'] === 'GRADE B' && $h['status'] === 'CONDITIONAL SERVICE')
            ->assertSee('84.5')
            ->assertSee('GRADE B')
            ->assertSee('CONDITIONAL SERVICE');

        Livewire::actingAs($user)
            ->test(History::class)
            ->call('inspectAircraft', 'PK-GRD-C')
            ->assertViewHas('healthData', fn (array $h): bool => $h['score'] === 68.0 && $h['grade_letter'] === 'C' && $h['grade'] === 'GRADE C' && $h['status'] === 'MAINTENANCE REQUIRED')
            ->assertSee('68')
            ->assertSee('GRADE C')
            ->assertSee('MAINTENANCE REQUIRED');

        Livewire::actingAs($user)
            ->test(History::class)
            ->call('inspectAircraft', 'PK-GRD-D')
            ->assertViewHas('healthData', fn (array $h): bool => $h['score'] === 52.0 && $h['grade_letter'] === 'D' && $h['grade'] === 'GRADE D' && $h['status'] === 'CRITICAL ATTENTION')
            ->assertSee('52')
            ->assertSee('GRADE D')
            ->assertSee('CRITICAL ATTENTION');

        // Aircraft without AC Surveillance inspection shows Belum Disurvei and ignores NSRDI Overdue
        NsrdiOverdue::create([
            'operator' => 'JT',
            'aircraft_registration' => 'PK-NOSRV',
            'nsrdi_number' => 'NSRDI-OVD-NOSRV-1',
            'status' => 'Open',
            'area' => 'CBM',
            'report_date' => now()->subDays(10)->toDateString(),
            'description' => 'Overdue nose carpet peeling on NOSRV',
        ]);
        CmlLog::create([
            'date' => now()->subDay()->toDateString(),
            'aircraft_registration' => 'PK-NOSRV',
            'station' => 'CGK',
            'kind' => 'CML',
            'no_doc' => 'CML-NOSRV-1',
            'description' => 'Regular cabin defect on NOSRV',
            'status' => 'Open',
        ]);

        Livewire::actingAs($user)
            ->test(History::class)
            ->call('inspectAircraft', 'PK-NOSRV')
            ->assertViewHas('healthData', fn (array $h): bool => $h['has_surveillance'] === false && $h['score'] === null && $h['grade'] === 'BELUM SURVEI' && $h['status'] === 'BELUM DISURVEI')
            ->assertSee('BELUM SURVEI')
            ->assertSee('BELUM DISURVEI')
            ->assertSee('Belum ada inspeksi AC Surveillance')
            ->assertDontSee('Overdue nose carpet peeling on NOSRV');

        $payload = (new History)->buildExportPayload('PK-SRV', 7, 'all', '', '', $user);
        $this->assertTrue($payload['health_data']['has_surveillance']);
        $this->assertSame(100.0, $payload['health_data']['score']);
        $this->assertSame('A', $payload['health_data']['grade_letter']);
        $this->assertFalse(
            $payload['records']->contains(fn (array $row): bool => str_contains((string) ($row['doc_no'] ?? ''), 'NSRDI-OVD-BULK-'))
        );

        $export = new AircraftHistoryExport($payload);
        $this->assertCount(2, $export->sheets());
    }

    public function test_nsrdi_open_and_cml_open_have_separate_tabs_and_compute_man_hours(): void
    {
        $this->seed(RegistryPermissionSeeder::class);
        $user = $this->createManagerUser();

        Aircraft::create([
            'registration' => 'PK-MHS',
            'tipe' => 'B737-800',
            'maskapai' => 'LION AIR',
            'status' => 'Aktif',
        ]);

        // Open NSRDI with no explicit man_hour -> auto-computed from start_time/finish_time (2 hours x 2 MP = 4.0 MH)
        $djaNsrdi = \App\Models\DailyJobAssignment::create([
            'task_id' => 'NSRDI-OPEN-MHS',
            'date' => now()->subDays(25)->toDateString(),
            'aircraft_registration' => 'PK-MHS',
            'job_type' => 'AOC/NSRDI',
            'station' => 'CGK',
        ]);

        $nsrdiOpen = NsrdiLog::create([
            'dja_id' => $djaNsrdi->id,
            'nsrdi_number' => 'NSRDI-OPEN-MHS',
            'aircraft_registration' => 'PK-MHS',
            'plan_station' => 'CGK',
            'category' => 'CBM',
            'description' => 'Damaged armrest cover row 15F',
            'status' => 'Open',
            'report_date' => now()->subDays(25)->toDateString(),
            'plan_date' => now()->subDays(25)->toDateString(),
            'start_time' => '08:00',
            'finish_time' => '10:00',
            'mp_1' => 'Budi',
            'mp_2' => 'Andi',
        ]);
        $this->assertEquals(4.0, (float) $nsrdiOpen->man_hour);

        // Open CML older than 7 days with 1.5 hours x 2 MP = 3.0 MH
        $cmlOpen = CmlLog::create([
            'date' => now()->subDays(18)->toDateString(),
            'aircraft_registration' => 'PK-MHS',
            'station' => 'SUB',
            'kind' => 'CML',
            'no_doc' => 'CML-OPEN-MHS',
            'description' => 'Broken tray table latch 20A',
            'status' => 'Open',
            'start_perform' => '13:00',
            'finish_perform' => '14:30',
            'mp1' => 'Citra',
            'mp2' => 'Deni',
        ]);
        $this->assertEquals(3.0, (float) $cmlOpen->man_hour);

        // Fleet list shows English H1, open counters & total MH
        Livewire::actingAs($user)
            ->test(History::class)
            ->assertSeeHtml('<h1 class="mod-title" style="margin-top: 0.25rem;">Aircraft History</h1>')
            ->assertDontSee('Direktori Pesawat')
            ->assertSee('NSRDI Open: 1')
            ->assertSee('CML Open: 1')
            ->assertSee('7 MH');

        // Detail view stats & separate tabs
        $component = Livewire::actingAs($user)
            ->test(History::class)
            ->call('inspectAircraft', 'PK-MHS')
            ->assertViewHas('detailStats', fn (array $s): bool => $s['nsrdi_open'] === 1
                && $s['cml_open'] === 1
                && (float) $s['total_man_hours'] === 7.0
                && (float) $s['nsrdi_open_man_hours'] === 4.0
                && (float) $s['cml_open_man_hours'] === 3.0)
            ->assertSee('Damaged armrest cover row 15F')
            ->assertSee('Broken tray table latch 20A');

        // NSRDI Open tab isolates NSRDI open items only
        $component->call('setDetailTab', 'nsrdi_open')
            ->assertSet('activeTab', 'nsrdi_open')
            ->assertSee('NSRDI-OPEN-MHS')
            ->assertSee('4 MH')
            ->assertDontSee('CML-OPEN-MHS');

        // CML Open tab isolates CML open items only
        $component->call('setDetailTab', 'cml_open')
            ->assertSet('activeTab', 'cml_open')
            ->assertSee('CML-OPEN-MHS')
            ->assertSee('3 MH')
            ->assertDontSee('NSRDI-OPEN-MHS');

        // Export contains Man Hour column and stats
        $payload = (new History)->buildExportPayload('PK-MHS', 7, 'all', '', '', $user);
        $this->assertSame(7.0, (float) $payload['stats']['total_man_hours']);
        $export = new AircraftHistoryExport($payload);
        $sheets = $export->sheets();
        $this->assertSame(2, $sheets[1]->collection()->count());
        $this->assertContains((float) $sheets[1]->collection()->first()[11], [3.0, 4.0]);
    }

    public function test_aircraft_history_defaults_to_user_region_with_cross_region_search_and_foreign_work_toggle(): void
    {
        $this->seed(RegistryPermissionSeeder::class);
        CbmStation::firstOrCreate(['station_code' => 'CGK'], ['station_name' => 'Soekarno-Hatta', 'korhub' => RoleHelper::KORHUB_1, 'status' => 'Aktif']);
        CbmStation::firstOrCreate(['station_code' => 'KUL'], ['station_name' => 'Kuala Lumpur', 'korhub' => RoleHelper::KORHUB_7, 'status' => 'Aktif']);
        CbmStation::firstOrCreate(['station_code' => 'DMK'], ['station_name' => 'Don Mueang', 'korhub' => RoleHelper::KORHUB_6, 'status' => 'Aktif']);

        Aircraft::create(['registration' => 'PK-IND', 'tipe' => 'B737-800', 'maskapai' => 'LION AIR', 'status' => 'Aktif']);
        Aircraft::create(['registration' => '9M-LRP', 'tipe' => 'A330-300', 'maskapai' => 'BATIK AIR MALAYSIA', 'status' => 'Aktif']);
        Aircraft::create(['registration' => 'HS-LGI', 'tipe' => 'B737-800', 'maskapai' => 'THAI LION AIR', 'status' => 'Aktif']);

        // 9M-LRP has an open CML logged at CGK (Indonesia)
        CmlLog::create([
            'date' => now()->toDateString(),
            'aircraft_registration' => '9M-LRP',
            'station' => 'CGK',
            'kind' => 'CML',
            'no_doc' => 'CML-MY-CGK-1',
            'description' => 'Seat pocket repair at CGK',
            'status' => 'Open',
        ]);

        $idUser = User::factory()->create(['is_default_password' => false, 'status' => 'active', 'station' => 'CGK']);
        $idUser->assignRole(RoleHelper::MANAGER);

        $myUser = User::factory()->create(['is_default_password' => false, 'status' => 'active', 'station' => 'KUL']);
        $myUser->assignRole(RoleHelper::MANAGER);

        $thUser = User::factory()->create(['is_default_password' => false, 'status' => 'active', 'station' => 'DMK']);
        $thUser->assignRole(RoleHelper::MANAGER);

        // 1. Default region matches user location
        Livewire::actingAs($idUser)
            ->test(History::class)
            ->assertSet('region', 'ID')
            ->assertSee('PK-IND')
            ->assertDontSee('9M-LRP')
            ->assertDontSee('HS-LGI')
            ->assertSee('Pesawat asing dikerjakan di Indonesia (1)')
            // 2. Toggle foreign aircraft worked in Indonesia
            ->call('toggleForeignInRegion')
            ->assertSee('PK-IND')
            ->assertSee('9M-LRP')
            ->assertDontSee('HS-LGI')
            // 3. Switch back off & Smart Cross-Region Search finds 9M-LRP immediately from ID tab
            ->call('toggleForeignInRegion')
            ->assertDontSee('9M-LRP')
            ->set('search', '9M-LRP')
            ->assertSee('9M-LRP')
            ->assertSee('Malaysia · 9M')
            // 4. Switching tabs manually
            ->set('search', '')
            ->call('setRegion', 'TH')
            ->assertSee('HS-LGI')
            ->assertDontSee('PK-IND')
            ->call('setRegion', 'ALL')
            ->assertSee('PK-IND')
            ->assertSee('9M-LRP')
            ->assertSee('HS-LGI');

        Livewire::actingAs($myUser)
            ->test(History::class)
            ->assertSet('region', 'MY')
            ->assertSee('9M-LRP')
            ->assertDontSee('PK-IND');

        Livewire::actingAs($thUser)
            ->test(History::class)
            ->assertSet('region', 'TH')
            ->assertSee('HS-LGI')
            ->assertDontSee('PK-IND');
    }
}

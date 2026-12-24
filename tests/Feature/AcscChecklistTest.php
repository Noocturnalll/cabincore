<?php

namespace Tests\Feature;

use App\Helpers\RoleHelper;
use App\Livewire\Master\CapacityConfig;
use App\Livewire\Modules\Inspection\AcSurveillance;
use App\Models\AcscInspection;
use App\Models\Aircraft;
use App\Models\CapacityTarget;
use App\Models\Division;
use App\Models\User;
use Database\Seeders\RegistryPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AcscChecklistTest extends TestCase
{
    use RefreshDatabase;

    private function getManagerUser(): User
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

    public function test_acsc_inspection_page_renders_successfully(): void
    {
        $this->seed(RegistryPermissionSeeder::class);
        $user = $this->getManagerUser();

        $response = $this->actingAs($user)->get(route('modules.inspection.ac-surveillance'));

        $response->assertStatus(200);
        $response->assertSee('AC Surveillance');
    }

    public function test_acsc_pdf_export_renders_successfully(): void
    {
        $this->seed(RegistryPermissionSeeder::class);
        $user = $this->getManagerUser();

        $inspection = AcscInspection::create([
            'ac_reg' => 'PK-LQP',
            'operator' => 'LION AIR',
            'type' => 'B737-900ER',
            'aoc' => 'JT',
            'sta_sector' => 'CGK',
            'date' => now()->toDateString(),
            'surveyor' => 'AHMAD FAUZI',
            'remarks' => 'Cabin clean and ready.',
            'score_total' => 95.0,
            'grade' => 'A',
            'area_scores' => ['CABIN' => 95.0],
        ]);

        $response = $this->actingAs($user)->get(route('modules.inspection.acsc.pdf', $inspection->id));

        $response->assertStatus(200);
        $response->assertSee('PK-LQP');
        $response->assertSee('GRADE A');
        $response->assertSee('AHMAD FAUZI');
    }

    public function test_acsc_pdf_export_breakdown_uses_stored_scores_after_penalty(): void
    {
        $this->seed(RegistryPermissionSeeder::class);
        $user = $this->getManagerUser();

        $inspection = AcscInspection::create([
            'ac_reg' => 'PK-LQP',
            'operator' => 'LION AIR',
            'date' => now()->toDateString(),
            'score_total' => 12.5,
            'grade' => 'D',
            'area_scores' => ['CABIN' => 50.0],
        ]);
        $inspection->items()->create(['area' => 'CABIN', 'item' => 'SEAT', 'func' => 5, 'appearance' => 5]);
        $inspection->defects()->create(['area' => 'CABIN', 'doc_type' => 'NSRDI', 'description' => 'SEAT TORN']);

        $response = $this->actingAs($user)->get(route('modules.inspection.acsc.pdf', $inspection->id));

        $response->assertStatus(200);
        $response->assertSee('12.50 pts');
        $response->assertDontSee('25.00 pts');
        $response->assertSee('1 Temuan');
        $response->assertDontSee('-2 Pts');
    }

    public function test_aircraft_history_page_renders_with_surveillance_data(): void
    {
        $this->seed(RegistryPermissionSeeder::class);
        $user = $this->getManagerUser();

        $response = $this->actingAs($user)->get(route('aircraft.history'));

        $response->assertStatus(200);
        $response->assertSee('Aircraft History');
        $response->assertSee('Cabin Surveillance');
    }

    public function test_ac_surveillance_displays_closed_open_and_quarterly_monthly(): void
    {
        $this->seed(RegistryPermissionSeeder::class);
        $user = $this->getManagerUser();

        $response = $this->actingAs($user)->get(route('modules.inspection.ac-surveillance'));

        $response->assertStatus(200);
        $response->assertSee('CLOSED');
        $response->assertSee('OPEN');
        $response->assertSee('Quarterly');
        $response->assertSee('Monthly');
        $response->assertSee('Cabin Cleanliness Leaderboard');
        $response->assertDontSee('SUDAH');
        $response->assertDontSee('BELUM');

        // Verify no emoji exists in HTML
        $content = $response->getContent();
        $hasEmoji = preg_match('/[\x{1F300}-\x{1F9FF}]|[\x{2600}-\x{26FF}]|[\x{2700}-\x{27BF}]/u', $content);
        $this->assertEquals(0, $hasEmoji, 'AC Surveillance view contains emojis');
    }

    public function test_october_surveillance_marks_achieved_and_shows_aoc_breakdown(): void
    {
        $this->seed(RegistryPermissionSeeder::class);
        $user = $this->getManagerUser();

        // Ensure Capacity targets: ID=17, JT=17, IU=17, IW=14 (Total 65)
        CapacityTarget::updateOrCreate(['aoc' => 'ID'], ['target_surveillance_monthly' => 17]);
        CapacityTarget::updateOrCreate(['aoc' => 'JT'], ['target_surveillance_monthly' => 17]);
        CapacityTarget::updateOrCreate(['aoc' => 'IU'], ['target_surveillance_monthly' => 17]);
        CapacityTarget::updateOrCreate(['aoc' => 'IW'], ['target_surveillance_monthly' => 14]);

        // Create October 2026 inspections: ID=20, JT=18, IU=21, IW=16 => Total 75
        $fleet = [
            'ID' => ['name' => 'BATIK AIR', 'count' => 20],
            'JT' => ['name' => 'LION AIR', 'count' => 18],
            'IU' => ['name' => 'SUPER AIR JET', 'count' => 21],
            'IW' => ['name' => 'WINGS AIR', 'count' => 16],
        ];

        foreach ($fleet as $aocCode => $info) {
            for ($i = 1; $i <= $info['count']; $i++) {
                AcscInspection::create([
                    'ac_reg' => "PK-{$aocCode}".str_pad((string) $i, 3, '0', STR_PAD_LEFT),
                    'operator' => $info['name'],
                    'type' => 'A320',
                    'aoc' => $aocCode,
                    'sta_sector' => 'CGK',
                    'date' => '2026-10-15',
                    'surveyor' => 'AHMAD',
                    'remarks' => 'Normal',
                    'score_total' => 85.0,
                    'grade' => 'B',
                    'area_scores' => ['CABIN' => 85.0],
                ]);
            }
        }

        $response = $this->actingAs($user)->get(route('modules.inspection.ac-surveillance'));

        $response->assertStatus(200);
        $response->assertSee('75 / 65 (115.4%)');
        $response->assertSee('ACHIEVED');
        $response->assertSee('20');
        $response->assertSee('/17');
        $response->assertSee('18');
        $response->assertSee('21');
        $response->assertSee('16');
        $response->assertSee('/14');
    }

    public function test_master_capacity_config_surveillance_targets(): void
    {
        $this->seed(RegistryPermissionSeeder::class);
        $user = $this->getManagerUser();

        Livewire::actingAs($user)
            ->test(CapacityConfig::class)
            ->assertSee('Target Surveillance')
            ->set('activeTab', 'surveillance')
            ->set('target_surv_id', 18)
            ->set('target_surv_jt', 19)
            ->set('target_surv_iu', 16)
            ->set('target_surv_iw', 15)
            ->call('updateSurveillanceTargets');

        $this->assertDatabaseHas('capacity_targets', ['aoc' => 'ID', 'target_surveillance_monthly' => 18]);
        $this->assertDatabaseHas('capacity_targets', ['aoc' => 'JT', 'target_surveillance_monthly' => 19]);
        $this->assertDatabaseHas('capacity_targets', ['aoc' => 'IU', 'target_surveillance_monthly' => 16]);
        $this->assertDatabaseHas('capacity_targets', ['aoc' => 'IW', 'target_surveillance_monthly' => 15]);
    }

    public function test_leaderboard_row_click_opens_detail_modal_with_print_button(): void
    {
        $this->seed(RegistryPermissionSeeder::class);
        $user = $this->getManagerUser();

        $insp = AcscInspection::create([
            'ac_reg' => 'PK-LSH',
            'operator' => 'LION AIR',
            'type' => 'B737-900ER',
            'aoc' => 'JT',
            'sta_sector' => 'CGK',
            'date' => '2026-10-09',
            'surveyor' => 'Arfi',
            'remarks' => 'Good condition overall',
            'score_total' => 85.2,
            'grade' => 'B',
            'area_scores' => [
                'EXTERIOR' => 93,
                'OTHERS' => 82.33,
                'COCKPIT' => 79.2,
                'DOORS' => 84.67,
                'CABIN' => 83.333333333333,
                'GALLEYS' => 90,
                'LAVATORIES' => 84.89,
            ],
        ]);

        Livewire::actingAs($user)
            ->test(AcSurveillance::class)
            ->assertDontSee('Latest Score')
            ->assertDontSee('Avg 3 Inspections')
            ->call('openDetailByReg', 'PK-LSH')
            ->assertSet('showDetailModal', true)
            ->assertSet('selectedInspectionId', $insp->id)
            ->assertSee('Detail')
            ->assertSee('PK-LSH')
            ->assertSee('85.2')
            ->assertSee('2026-10-09')
            ->assertSee('Arfi')
            ->assertSee('Skor per Area')
            ->assertSee('EXTERIOR')
            ->assertSee('93')
            ->assertSee('CABIN')
            ->assertSee('83.33')
            ->assertDontSee('83.333333')
            ->assertSee('Print');
    }

    public function test_calendar_tab_displays_schedule_and_legend(): void
    {
        $this->seed(RegistryPermissionSeeder::class);
        $user = $this->getManagerUser();

        Livewire::actingAs($user)
            ->test(AcSurveillance::class)
            ->assertDontSee('Input Inspection')
            ->set('activeTab', 'calendar')
            ->assertSee('Status Survei per AOC')
            ->assertSee('Rencana Harian')
            ->assertSee('Sudah disurvei')
            ->assertSee('Belum disurvei')
            ->assertSee('AOG / Maintenance')
            ->assertSee('Jadwal manual')
            ->assertSee('Edit Manual: OFF')
            ->call('toggleEditManual')
            ->assertSee('Edit Manual: ON')
            ->call('moveAircraftSchedule', 'PK-LSK', '2026-11-15')
            ->assertDispatched('swal:modal')
            ->call('resetCalendarOverrides')
            ->assertDispatched('swal:modal');
    }

    public function test_input_form_renders_accessible_add_defect_controls_and_adds_defects_with_area(): void
    {
        $this->seed(RegistryPermissionSeeder::class);
        $user = $this->getManagerUser();

        Livewire::actingAs($user)
            ->test(AcSurveillance::class)
            ->call('openNewInspection')
            ->assertSee('Defect Findings (0)')
            ->assertSee('cbm-defect-sticky-bar', false)
            ->assertSee('+ Add Defect')
            ->assertSee('+ Add Defect (LAVATORIES)')
            ->call('addDefect')
            ->assertCount('defects', 1)
            ->assertSet('defects.0.area', 'CABIN')
            ->assertDispatched('acsc-defect-added', id: 1)
            ->assertSee('DEFECT #1')
            ->assertSee('cbm-add-defect-bottom-btn', false)
            ->call('addDefect', 'LAVATORIES')
            ->assertCount('defects', 2)
            ->assertSet('defects.1.area', 'LAVATORIES')
            ->assertDispatched('acsc-defect-added', id: 2)
            ->assertSee('DEFECT #2')
            ->call('addDefect', 'NON_EXISTENT_AREA')
            ->assertCount('defects', 3)
            ->assertSet('defects.2.area', 'CABIN');
    }

    public function test_checklist_rating_isolates_duplicate_item_names_across_groups(): void
    {
        $this->seed(RegistryPermissionSeeder::class);
        $user = $this->getManagerUser();
        Aircraft::create([
            'registration' => 'PK-BTK',
            'maskapai' => 'BATIK AIR',
            'tipe' => 'A320-200',
            'status' => 'Aktif',
        ]);

        Livewire::actingAs($user)
            ->test(AcSurveillance::class)
            ->call('openNewInspection')
            ->set('f_acreg', 'PK-BTK')
            ->assertSet('f_has_biz', true)
            ->call('setRating', 'CABIN', 'SEAT BELTS', 'func', 3, 'Y CLASS SEAT')
            ->call('setRating', 'CABIN', 'COVERS', 'appearance', 2, 'Y CLASS SEAT')
            ->call('setRating', 'COCKPIT', 'COVERS', 'func', 4, 'PILOT SEAT')
            ->assertSet('ratingState', [
                'CABIN|Y CLASS SEAT|SEAT BELTS' => [
                    'area' => 'CABIN',
                    'group' => 'Y CLASS SEAT',
                    'item' => 'SEAT BELTS',
                    'func' => 3,
                    'appearance' => null,
                ],
                'CABIN|Y CLASS SEAT|COVERS' => [
                    'area' => 'CABIN',
                    'group' => 'Y CLASS SEAT',
                    'item' => 'COVERS',
                    'func' => null,
                    'appearance' => 2,
                ],
                'COCKPIT|PILOT SEAT|COVERS' => [
                    'area' => 'COCKPIT',
                    'group' => 'PILOT SEAT',
                    'item' => 'COVERS',
                    'func' => 4,
                    'appearance' => null,
                ],
            ]);
    }

    public function test_checklist_rating_leaves_sibling_dimension_empty_and_keeps_live_estimate_consistent(): void
    {
        $this->seed(RegistryPermissionSeeder::class);
        $user = $this->getManagerUser();
        Aircraft::create([
            'registration' => 'PK-LNY',
            'maskapai' => 'LION AIR',
            'tipe' => 'B737-900ER',
            'status' => 'Aktif',
        ]);

        $component = Livewire::actingAs($user)
            ->test(AcSurveillance::class)
            ->call('openNewInspection')
            ->set('f_acreg', 'PK-LNY')
            ->call('setRating', 'CABIN', 'CARPETS', 'func', 3, 'GENERAL');

        $this->assertNull($component->get('ratingState')['CABIN|GENERAL|CARPETS']['appearance']);
        $this->assertNull($component->viewData('currentEstimateScore'));

        $component->call('submitInspection')
            ->assertDispatched('swal:modal');
        $this->assertDatabaseCount('acsc_inspections', 0);

        // Toggle same value clears the dimension and removes empty entry
        $component->call('setRating', 'CABIN', 'CARPETS', 'func', 3, 'GENERAL')
            ->assertSet('ratingState', []);

        // Complete rating: func=4, appearance=2 => avg 3/5 * 100 = 60.0 for CABIN (weight 25%) => finalScore 15.0
        $component->call('setRating', 'CABIN', 'CARPETS', 'func', 4, 'GENERAL')
            ->call('setRating', 'CABIN', 'CARPETS', 'appearance', 2, 'GENERAL');

        $estimate = $component->viewData('currentEstimateScore');
        $this->assertNotNull($estimate);
        $this->assertSame(15.0, $estimate['finalScore']);

        // Adding an incomplete item must not skew the live score estimate
        $component->call('setRating', 'COCKPIT', 'COVERS', 'func', 1, 'PILOT SEAT');
        $estimateWithPartial = $component->viewData('currentEstimateScore');
        $this->assertSame(15.0, $estimateWithPartial['finalScore']);

        $component->call('submitInspection');
        $saved = AcscInspection::firstOrFail();
        $this->assertSame(15.0, (float) $saved->score_total);
        $this->assertCount(1, $saved->items);
        $this->assertSame('GENERAL', $saved->items->first()->group_label);
    }

    public function test_all_good_save_and_edit_round_trip_preserves_distinct_groups(): void
    {
        $this->seed(RegistryPermissionSeeder::class);
        $user = $this->getManagerUser();
        Aircraft::create([
            'registration' => 'PK-BTL',
            'maskapai' => 'BATIK AIR',
            'tipe' => 'A320-200',
            'status' => 'Aktif',
        ]);

        $component = Livewire::actingAs($user)
            ->test(AcSurveillance::class)
            ->call('openNewInspection')
            ->set('f_acreg', 'PK-BTL')
            ->call('setAreaAllGood', 'CABIN')
            ->call('setAreaAllGood', 'COCKPIT')
            ->call('setRating', 'CABIN', 'SEAT BELTS', 'func', 3, 'Y CLASS SEAT')
            ->call('setRating', 'CABIN', 'SEAT BELTS', 'appearance', 2, 'Y CLASS SEAT')
            ->call('setRating', 'COCKPIT', 'COVERS', 'func', 4, 'FO SEAT')
            ->call('setRating', 'COCKPIT', 'COVERS', 'appearance', 3, 'FO SEAT');

        $ratingState = $component->get('ratingState');
        $cabinCount = count(array_filter($ratingState, static fn (array $r): bool => $r['area'] === 'CABIN'));
        $cockpitCount = count(array_filter($ratingState, static fn (array $r): bool => $r['area'] === 'COCKPIT'));
        $this->assertSame(51, $cabinCount);
        $this->assertSame(27, $cockpitCount);

        $component->call('submitInspection');

        $saved = AcscInspection::with('items')->firstOrFail();
        $this->assertCount(78, $saved->items);
        $this->assertDatabaseHas('acsc_inspection_items', [
            'inspection_id' => $saved->id,
            'area' => 'CABIN',
            'group_label' => 'Y CLASS SEAT',
            'item' => 'SEAT BELTS',
            'func' => 3,
            'appearance' => 2,
        ]);
        $this->assertDatabaseHas('acsc_inspection_items', [
            'inspection_id' => $saved->id,
            'area' => 'CABIN',
            'group_label' => 'C CLASS SEAT',
            'item' => 'SEAT BELTS',
            'func' => 5,
            'appearance' => 5,
        ]);
        $this->assertDatabaseHas('acsc_inspection_items', [
            'inspection_id' => $saved->id,
            'area' => 'COCKPIT',
            'group_label' => 'PILOT SEAT',
            'item' => 'COVERS',
            'func' => 5,
            'appearance' => 5,
        ]);
        $this->assertDatabaseHas('acsc_inspection_items', [
            'inspection_id' => $saved->id,
            'area' => 'COCKPIT',
            'group_label' => 'FO SEAT',
            'item' => 'COVERS',
            'func' => 4,
            'appearance' => 3,
        ]);

        // Edit round-trip restores every group without collisions
        $edited = Livewire::actingAs($user)
            ->test(AcSurveillance::class)
            ->call('editInspection', $saved->id);

        $restored = $edited->get('ratingState');
        $this->assertCount(78, $restored);
        $this->assertSame(3, $restored['CABIN|Y CLASS SEAT|SEAT BELTS']['func']);
        $this->assertSame(2, $restored['CABIN|Y CLASS SEAT|SEAT BELTS']['appearance']);
        $this->assertSame(5, $restored['CABIN|C CLASS SEAT|SEAT BELTS']['func']);
        $this->assertSame(5, $restored['CABIN|C CLASS SEAT|SEAT BELTS']['appearance']);
        $this->assertSame(5, $restored['COCKPIT|PILOT SEAT|COVERS']['func']);
        $this->assertSame(4, $restored['COCKPIT|FO SEAT|COVERS']['func']);
        $this->assertSame(3, $restored['COCKPIT|FO SEAT|COVERS']['appearance']);

        // Resetting one area clears only that area
        $edited->call('resetAreaRating', 'COCKPIT');
        $afterReset = $edited->get('ratingState');
        $this->assertCount(51, $afterReset);
    }

    public function test_edit_inspection_maps_legacy_null_group_items_without_overwrite(): void
    {
        $this->seed(RegistryPermissionSeeder::class);
        $user = $this->getManagerUser();

        $insp = AcscInspection::create([
            'ac_reg' => 'PK-LGC',
            'operator' => 'LION AIR',
            'type' => 'B737-900ER',
            'aoc' => 'JT',
            'sta_sector' => 'CGK',
            'date' => '2026-11-01',
            'surveyor' => 'Deni',
            'score_total' => 80.0,
            'grade' => 'B',
        ]);

        $insp->items()->createMany([
            ['area' => 'COCKPIT', 'group_label' => null, 'item' => 'COVERS', 'func' => 4, 'appearance' => 3],
            ['area' => 'COCKPIT', 'group_label' => null, 'item' => 'COVERS', 'func' => 5, 'appearance' => 4],
            ['area' => 'CABIN', 'group_label' => null, 'item' => 'COVERS', 'func' => 2, 'appearance' => 2],
            ['area' => 'CABIN', 'group_label' => null, 'item' => 'COVERS', 'func' => 5, 'appearance' => 5],
        ]);

        $component = Livewire::actingAs($user)
            ->test(AcSurveillance::class)
            ->call('editInspection', $insp->id);

        $state = $component->get('ratingState');
        $this->assertCount(4, $state);
        $this->assertSame(4, $state['COCKPIT|PILOT SEAT|COVERS']['func']);
        $this->assertSame(3, $state['COCKPIT|PILOT SEAT|COVERS']['appearance']);
        $this->assertSame(5, $state['COCKPIT|FO SEAT|COVERS']['func']);
        $this->assertSame(4, $state['COCKPIT|FO SEAT|COVERS']['appearance']);
        $this->assertSame(2, $state['CABIN|ATTENDANT SEAT|COVERS']['func']);
        $this->assertSame(5, $state['CABIN|Y CLASS SEAT|COVERS']['func']);
    }

    public function test_switching_aircraft_from_batik_to_non_batik_prunes_business_class_ratings(): void
    {
        $this->seed(RegistryPermissionSeeder::class);
        $user = $this->getManagerUser();
        Aircraft::create([
            'registration' => 'PK-BZ1',
            'maskapai' => 'BATIK AIR',
            'tipe' => 'A320-200',
            'status' => 'Aktif',
        ]);
        Aircraft::create([
            'registration' => 'PK-LN1',
            'maskapai' => 'LION AIR',
            'tipe' => 'B737-900ER',
            'status' => 'Aktif',
        ]);

        $component = Livewire::actingAs($user)
            ->test(AcSurveillance::class)
            ->call('openNewInspection')
            ->set('f_acreg', 'PK-BZ1')
            ->assertSet('f_has_biz', true)
            ->call('setRating', 'CABIN', 'SEAT BELTS', 'func', 3, 'C CLASS SEAT')
            ->call('setRating', 'CABIN', 'SEAT BELTS', 'appearance', 3, 'C CLASS SEAT')
            ->call('setRating', 'CABIN', 'SEAT BELTS', 'func', 4, 'Y CLASS SEAT')
            ->call('setRating', 'CABIN', 'SEAT BELTS', 'appearance', 5, 'Y CLASS SEAT')
            ->set('f_acreg', 'PK-LN1')
            ->assertSet('f_has_biz', false);

        $state = $component->get('ratingState');
        $this->assertArrayNotHasKey('CABIN|C CLASS SEAT|SEAT BELTS', $state);
        $this->assertArrayHasKey('CABIN|Y CLASS SEAT|SEAT BELTS', $state);
        $this->assertSame(4, $state['CABIN|Y CLASS SEAT|SEAT BELTS']['func']);
    }
}

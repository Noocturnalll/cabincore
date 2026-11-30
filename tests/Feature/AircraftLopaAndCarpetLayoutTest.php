<?php

namespace Tests\Feature;

use App\Helpers\RoleHelper;
use App\Livewire\Aircraft\History;
use App\Models\Aircraft;
use App\Models\User;
use App\Models\WoLog;
use App\Support\AircraftLopaCarpetSchema;
use Database\Seeders\RegistryPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AircraftLopaAndCarpetLayoutTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        $this->seed(RegistryPermissionSeeder::class);
        $admin = User::factory()->create(['is_default_password' => false, 'status' => 'active']);
        $admin->assignRole(RoleHelper::SUPER_ADMIN);

        return $admin;
    }

    public function test_official_lopa_and_aerolopa_seat_counts_match_engineering_drawings(): void
    {
        // 1. Batik Air A320-214 — Official Drawing A322-25-LOPA-0050 Rev 8.0 (156 PAX: 12C + 144Y)
        $batikA320 = AircraftLopaCarpetSchema::resolveLopa('A320', 'ID', 'PK-LUV');
        $this->assertSame(156, $batikA320['total_seats']);
        $this->assertSame(3, $batikA320['business_rows']);
        $this->assertSame(4, $batikA320['economy_start_row']);
        $this->assertSame(29, $batikA320['max_row']);
        $this->assertSame([13, 14], $batikA320['skip_rows']);
        $this->assertSame([10, 11], $batikA320['exit_rows']);
        $this->assertStringContainsString('A322-25-LOPA-0050', $batikA320['lopa_ref']);

        // 2. Lion Air B737-9 MAX — Official Drawing B739MAX-25-LOPA-0001 Rev 7.0 (215 PAX: Rows 1-36, 01A omitted)
        $lionMax9 = AircraftLopaCarpetSchema::resolveLopa('B737-9', 'JT', 'PK-LRF');
        $this->assertSame(215, $lionMax9['total_seats']);
        $this->assertSame(36, $lionMax9['max_row']);
        $this->assertSame(['01A'], $lionMax9['missing_seats']);
        $this->assertSame([16, 17], $lionMax9['exit_rows']);
        $this->assertSame(28, $lionMax9['mid_exit_row']);
        $this->assertStringContainsString('B739MAX-25-LOPA-0001', $lionMax9['lopa_ref']);

        // 3. Lion Air B737-800NG — AeroLOPA jt-738 (189Y: 01D/01E/01F omitted, Row 13 omitted)
        $lion738 = AircraftLopaCarpetSchema::resolveLopa('B737-800NG', 'JT', 'PK-LJQ');
        $this->assertSame(189, $lion738['total_seats']);
        $this->assertSame(['01D', '01E', '01F'], $lion738['missing_seats']);
        $this->assertSame([13], $lion738['skip_rows']);

        // 4. Batik Air B737-800NG — AeroLOPA id-738 (162 PAX: 12C + 150Y, Row 13-14 omitted)
        $batik738 = AircraftLopaCarpetSchema::resolveLopa('B737-800NG', 'ID', 'PK-BGF');
        $this->assertSame(162, $batik738['total_seats']);
        $this->assertSame([13, 14], $batik738['skip_rows']);
        $this->assertSame(30, $batik738['max_row']);

        // 5. Super Air Jet A320 — SeatMaps (180Y, Row 13 omitted, Exits 12 & 14)
        $sajA320 = AircraftLopaCarpetSchema::resolveLopa('A320', 'IU', 'PK-SAA');
        $this->assertSame(180, $sajA320['total_seats']);
        $this->assertFalse($sajA320['has_business']);
        $this->assertSame([12, 14], $sajA320['exit_rows']);

        // 6. Lion Air A330-900neo — AeroLOPA jt-339 (436Y, Rows 1-54)
        $lionA339 = AircraftLopaCarpetSchema::resolveLopa('A330', 'JT', 'PK-LEI');
        $this->assertSame(436, $lionA339['total_seats']);
        $this->assertSame(54, $lionA339['max_row']);

        // 7. Wings Air ATR 72 — SeatMaps (72Y 2-2, Row 13 omitted)
        $wingsAtr = AircraftLopaCarpetSchema::resolveLopa('ATR72', 'IW', 'PK-WFG');
        $this->assertSame(72, $wingsAtr['total_seats']);
        $this->assertSame(19, $wingsAtr['max_row']);
    }

    public function test_aircraft_history_renders_interactive_carpet_layout_and_detects_carpet_panel_defects(): void
    {
        $admin = $this->createAdmin();

        Aircraft::create([
            'registration' => 'PK-LUV',
            'tipe' => 'A320',
            'maskapai' => 'Batik Air',
            'status' => 'Aktif',
        ]);

        Aircraft::create([
            'registration' => 'PK-LEI',
            'tipe' => 'A330',
            'maskapai' => 'Lion Air',
            'status' => 'Aktif',
        ]);

        WoLog::create([
            'date' => now()->toDateString(),
            'aircraft_registration' => 'PK-LUV',
            'wo_number' => 'WO-CARPET-001',
            'act_station' => 'CGK',
            'description' => 'Replace worn aisle carpet panel D1 (PN A320-25-0171-019)',
            'status' => 'Open',
        ]);

        // Verify A320-214 official LOPA + 43-panel Carpet Layout + Defect matching on PK-LUV
        Livewire::actingAs($admin)
            ->test(History::class, ['reg' => 'PK-LUV'])
            ->assertSee('A322-25-LOPA-0050')
            ->assertSee('Denah Karpet')
            ->assertSee('A320-25-15/10-0171')
            ->assertSee('A320-25-0171-ASSY')
            ->assertSee('A320-25-0171-019')
            ->assertSee('EFG2')
            ->assertSee('Riwayat Karpet (1)');

        // Verify A330-900neo official Twin-Aisle Carpet Layout on PK-LEI
        Livewire::actingAs($admin)
            ->test(History::class, ['reg' => 'PK-LEI'])
            ->assertSee('A330-25-23/09-0536')
            ->assertSee('A330-25-0536-KIT')
            ->assertSee('A330-25-0536-0001')
            ->assertSee('3BWW930');
    }

    public function test_cabin_and_exterior_top_down_orientation_db_lock_and_all_blueprints_visible_by_default(): void
    {
        $admin = $this->createAdmin();

        Aircraft::create([
            'registration' => '9M-LCR',
            'tipe' => 'B737-800',
            'maskapai' => 'Malindo Air',
            'status' => 'Aktif',
        ]);

        $component = Livewire::actingAs($admin)
            ->test(History::class, ['reg' => '9M-LCR'])
            ->assertSee('Layout Sesuai Database:')
            ->assertSee('Denah Karpet')
            ->assertSee('Denah Eksterior')
            ->assertDontSee('Airbus A320')
            ->assertDontSee('Airbus A330neo (Widebody)')
            ->assertDontSee('ATR 72-600');

        $html = $component->html();

        // Default blueprintTab must show all 3 layouts (Interior, Carpet, Exterior)
        $this->assertStringContainsString("blueprintTab: 'both'", $html);

        // Top-Down Nose-Left Interior LOPA Physics: RH/Starboard on TOP, LH/Port on BOTTOM
        $this->assertLessThan(strpos($html, 'SAYAP KIRI'), strpos($html, 'SAYAP KANAN'));
        $this->assertLessThan(strpos($html, 'STAB LH'), strpos($html, 'STAB RH'));
        $this->assertLessThan(strpos($html, 'WINDOW LIGHT LH (PORT)'), strpos($html, 'WINDOW LIGHT RH (STARBOARD)'));
        $this->assertLessThan(strpos($html, 'DOOR 1L'), strpos($html, 'DOOR 1R'));
        $this->assertLessThan(strpos($html, 'LAV B (LH)'), strpos($html, 'LAV C (RH)'));
        $this->assertLessThan(strpos($html, 'DOOR 2L'), strpos($html, 'DOOR 2R'));

        // Seat order top-to-bottom for row 04: 04F (RH window) -> 04D (RH aisle) -> 04C (LH aisle) -> 04A (LH window)
        $pos04F = strpos($html, "pickSeat('04F'");
        $pos04D = strpos($html, "pickSeat('04D'");
        $pos04C = strpos($html, "pickSeat('04C'");
        $pos04A = strpos($html, "pickSeat('04A'");
        $this->assertNotFalse($pos04F);
        $this->assertNotFalse($pos04D);
        $this->assertNotFalse($pos04C);
        $this->assertNotFalse($pos04A);
        $this->assertLessThan($pos04D, $pos04F);
        $this->assertLessThan($pos04C, $pos04D);
        $this->assertLessThan($pos04A, $pos04C);

        // Top-Down Nose-Left Exterior Physics (inside View B Top-Down Planform): RH/Starboard on TOP, LH/Port on BOTTOM
        $topDownPos = strpos($html, 'Tampak Atas (Top-Down Planform');
        $bellyPos = strpos($html, 'Tampak Bawah (Belly');
        $this->assertNotFalse($topDownPos);
        $this->assertNotFalse($bellyPos);
        $topDownHtml = substr($html, $topDownPos, $bellyPos - $topDownPos);

        $this->assertLessThan(strpos($topDownHtml, 'PORT / LH'), strpos($topDownHtml, 'STARBOARD / RH'));
        $this->assertLessThan(strpos($topDownHtml, 'WING LH'), strpos($topDownHtml, 'WING RH'));
        $this->assertLessThan(strpos($topDownHtml, 'MLG LH'), strpos($topDownHtml, 'MLG RH'));
    }

    public function test_roles_header_does_not_double_escape_ampersands(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->get(route('roles.index'))
            ->assertOk()
            ->assertSee('Roles & Permissions')
            ->assertSee('System & Security')
            ->assertDontSee('&amp;amp;', false);
    }
}

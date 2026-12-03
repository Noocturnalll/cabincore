<?php

namespace Tests\Feature;

use App\Helpers\RoleHelper;
use App\Livewire\Dashboard;
use App\Models\CbmStation;
use App\Models\IctFinding;
use App\Models\SelfAudit;
use App\Models\SelfAuditDefect;
use App\Models\User;
use App\Services\Inspection\SelfAuditService;
use Database\Seeders\RegistryPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DashboardOpenFindingsTabsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RegistryPermissionSeeder::class);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function makeUser(string $role, array $attributes = []): User
    {
        $user = User::factory()->create(array_merge([
            'status' => 'active',
            'is_default_password' => false,
        ], $attributes));

        $user->assignRole($role);

        return $user;
    }

    private function createRoomDefect(
        string $station,
        string $division,
        string $noFinding,
        string $roomName,
        string $defectStatus = 'Open',
    ): SelfAuditDefect {
        static $seq = 1;
        $seq++;

        $audit = SelfAudit::create([
            'no_rec' => sprintf('REC-RM-%04d', $seq),
            'audit_type' => SelfAudit::TYPE_ROOM,
            'schedule_type' => $division,
            'objectivity' => 'SELF_AUDIT',
            'plan_date' => now()->toDateString(),
            'periode' => "RM-{$station}-{$division}-{$seq}",
            'provider' => 'ROOM',
            'room_name' => $roomName,
            'room_location' => "Terminal {$station}",
            'station' => $station,
            'inspector_name' => 'Auditor Test',
            'checklist_no' => 'ROOM-FORM',
            'total_sat' => 0,
            'total_un' => 1,
            'total_na' => 0,
            'total_np' => 0,
            'score' => 0.00,
            'total_published_findings' => 1,
            'status' => $defectStatus === 'Closed' ? 'Passed' : 'Defect Found',
            'owner' => 'system',
        ]);

        return SelfAuditDefect::create([
            'self_audit_id' => $audit->id,
            'no_finding' => $noFinding,
            'category_code' => 'RM',
            'item_no' => 1,
            'checkpoint_title' => 'Area Penyimpanan',
            'part_category' => 'ROOM FACILITY',
            'defect_description' => "Temuan di {$roomName}",
            'severity' => 'Major',
            'status' => $defectStatus,
        ]);
    }

    public function test_dashboard_shows_open_findings_with_ict_qaa_and_room_tabs_for_manager(): void
    {
        $manager = $this->makeUser(RoleHelper::MANAGER, ['station' => null]);

        IctFinding::create([
            'category' => 'PI',
            'date' => now()->toDateString(),
            'no_finding' => 'ICT-OPEN-01',
            'operator' => 'JT',
            'aircraft_registration' => 'PK-LQP',
            'station' => 'CGK',
            'defect_description' => 'Seat pocket loose',
            'status' => 'Open',
        ]);

        IctFinding::create([
            'category' => 'QAA',
            'date' => now()->toDateString(),
            'no_finding' => 'QAA-OPEN-01',
            'operator' => 'ID',
            'aircraft_registration' => 'PK-BKL',
            'station' => 'CGK',
            'defect_description' => 'Carpet edge frayed',
            'status' => 'Open',
        ]);

        IctFinding::create([
            'category' => 'PI',
            'date' => now()->toDateString(),
            'no_finding' => 'ICT-CLOSED-99',
            'operator' => 'JT',
            'aircraft_registration' => 'PK-LQR',
            'station' => 'CGK',
            'defect_description' => 'Closed issue',
            'status' => 'Closed',
        ]);

        $roomAudit = app(SelfAuditService::class)->storeRoomAudit([
            'no_rec' => 'REC-ROOM-MGR-01',
            'schedule_type' => 'AIEC',
            'plan_date' => now()->toDateString(),
            'room_name' => 'Chemical Store CGK',
            'room_location' => 'Hangar 1',
            'station' => 'CGK',
            'inspector_name' => $manager->name,
        ], [
            [
                'area' => 'Storage Rack',
                'defect_description' => 'Rak kimia belum berlabel',
                'severity' => 'Major',
            ],
            [
                'area' => 'Ventilation',
                'defect_description' => 'Ventilasi sudah diperbaiki',
                'severity' => 'Minor',
            ],
        ]);

        $closedDefect = $roomAudit->defects()->where('checkpoint_title', 'Ventilation')->firstOrFail();
        $closedDefect->update(['status' => 'Closed']);

        $openRoomNo = $roomAudit->defects()->where('status', 'Open')->firstOrFail()->no_finding;

        $component = Livewire::actingAs($manager)
            ->test(Dashboard::class)
            ->assertOk()
            ->assertSee('Open Findings')
            ->assertDontSee('Open ICT Findings Priority')
            ->assertSee('ICT')
            ->assertSee('QAA')
            ->assertSee('Room')
            ->assertSee('ICT-OPEN-01')
            ->assertSee('QAA-OPEN-01')
            ->assertSee($openRoomNo)
            ->assertDontSee('ICT-CLOSED-99')
            ->assertDontSee($closedDefect->no_finding);

        $this->assertTrue((bool) $component->viewData('canViewIctFindings'));
        $this->assertTrue((bool) $component->viewData('canViewRoomFindings'));
        $this->assertSame(['ict' => 1, 'qaa' => 1, 'room' => 1], $component->viewData('openFindingsCounts'));
        $this->assertSame(['ICT-OPEN-01'], $component->viewData('openIctFindings')->pluck('no_finding')->all());
        $this->assertSame(['QAA-OPEN-01'], $component->viewData('openQaaFindings')->pluck('no_finding')->all());
        $this->assertSame([$openRoomNo], $component->viewData('openRoomFindings')->pluck('no_finding')->all());
    }

    public function test_pic_aiec_sees_only_room_tab_scoped_to_own_korhub_and_division(): void
    {
        CbmStation::create([
            'station_code' => 'CGK',
            'station_name' => 'Soekarno-Hatta',
            'area' => 'HUB 1',
            'korhub' => 'KORHUB 1',
            'status' => 'Aktif',
        ]);
        CbmStation::create([
            'station_code' => 'HLP',
            'station_name' => 'Halim Perdanakusuma',
            'area' => 'HUB 1',
            'korhub' => 'KORHUB 1',
            'status' => 'Aktif',
        ]);
        CbmStation::create([
            'station_code' => 'KNO',
            'station_name' => 'Kualanamu',
            'area' => 'HUB 2',
            'korhub' => 'KORHUB 2',
            'status' => 'Aktif',
        ]);

        $picAiec = $this->makeUser(RoleHelper::PIC_AIEC, [
            'station' => 'CGK',
            'korhub' => 'KORHUB 1',
        ]);

        $this->createRoomDefect('CGK', 'AIEC', 'RM-CGK-AIEC', 'AIEC Room CGK');
        $this->createRoomDefect('CGK', 'CBM', 'RM-CGK-CBM', 'CBM Room CGK');
        $this->createRoomDefect('KNO', 'AIEC', 'RM-KNO-AIEC', 'AIEC Room KNO');

        $component = Livewire::actingAs($picAiec)
            ->test(Dashboard::class)
            ->assertOk()
            ->assertSee('Open Findings')
            ->assertSee('RM-CGK-AIEC')
            ->assertDontSee('RM-CGK-CBM')
            ->assertDontSee('RM-KNO-AIEC');

        $this->assertFalse((bool) $component->viewData('canViewIctFindings'));
        $this->assertTrue((bool) $component->viewData('canViewRoomFindings'));
        $this->assertSame(['RM-CGK-AIEC'], $component->viewData('openRoomFindings')->pluck('no_finding')->all());
    }

    public function test_korhub_sees_all_divisions_in_own_korhub_room_findings_and_excludes_other_korhub(): void
    {
        CbmStation::create([
            'station_code' => 'CGK',
            'station_name' => 'Soekarno-Hatta',
            'area' => 'HUB 1',
            'korhub' => 'KORHUB 1',
            'status' => 'Aktif',
        ]);
        CbmStation::create([
            'station_code' => 'KNO',
            'station_name' => 'Kualanamu',
            'area' => 'HUB 2',
            'korhub' => 'KORHUB 2',
            'status' => 'Aktif',
        ]);

        $korhub1 = $this->makeUser(RoleHelper::KORHUB_1, [
            'station' => 'CGK',
            'korhub' => 'KORHUB 1',
        ]);

        $this->createRoomDefect('CGK', 'AIEC', 'RM-KOR1-AIEC', 'AIEC Room CGK');
        $this->createRoomDefect('CGK', 'CBM', 'RM-KOR1-CBM', 'CBM Room CGK');
        $this->createRoomDefect('KNO', 'AIEC', 'RM-KOR2-AIEC', 'AIEC Room KNO');

        $component = Livewire::actingAs($korhub1)
            ->test(Dashboard::class)
            ->assertOk()
            ->assertSee('RM-KOR1-AIEC')
            ->assertSee('RM-KOR1-CBM')
            ->assertDontSee('RM-KOR2-AIEC');

        $roomNos = $component->viewData('openRoomFindings')->pluck('no_finding')->all();
        sort($roomNos);
        $this->assertSame(['RM-KOR1-AIEC', 'RM-KOR1-CBM'], $roomNos);
    }
}

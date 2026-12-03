<?php

namespace Tests\Feature;

use App\Helpers\RoleHelper;
use App\Livewire\Modules\Inspection\SelfAudit as SelfAuditComponent;
use App\Livewire\Users\Index as UsersIndex;
use App\Models\Airport;
use App\Models\CbmStation;
use App\Models\Position;
use App\Models\SelfAudit;
use App\Models\User;
use Database\Seeders\RegistryPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class HierarchyAndSelfAuditScopeTest extends TestCase
{
    use RefreshDatabase;

    private User $korhub1;

    private User $korhub2;

    private User $picAiecKorhub1;

    private User $picCbmKorhub1;

    private User $picAiecKorhub2;

    private User $leaderAiecCgk;

    private User $leaderCbmCgk;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RegistryPermissionSeeder::class);

        CbmStation::create([
            'station_code' => 'CGK',
            'station_name' => 'Soekarno-Hatta Jakarta',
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
            'station_name' => 'Kualanamu Medan',
            'area' => 'HUB 2',
            'korhub' => 'KORHUB 2',
            'status' => 'Aktif',
        ]);

        $this->korhub1 = $this->makeUser(RoleHelper::KORHUB_1, [
            'station' => 'CGK',
            'korhub' => 'KORHUB 1',
        ]);

        $this->korhub2 = $this->makeUser(RoleHelper::KORHUB_2, [
            'station' => 'KNO',
            'korhub' => 'KORHUB 2',
        ]);

        $this->picAiecKorhub1 = $this->makeUser(RoleHelper::PIC_AIEC, [
            'station' => 'CGK',
            'korhub' => 'KORHUB 1',
            'supervisor_id' => $this->korhub1->id,
        ]);

        $this->picCbmKorhub1 = $this->makeUser(RoleHelper::PIC_CBM, [
            'station' => 'CGK',
            'korhub' => 'KORHUB 1',
            'supervisor_id' => $this->korhub1->id,
        ]);

        $this->picAiecKorhub2 = $this->makeUser(RoleHelper::PIC_AIEC, [
            'station' => 'KNO',
            'korhub' => 'KORHUB 2',
            'supervisor_id' => $this->korhub2->id,
        ]);

        $this->leaderAiecCgk = $this->makeUser(RoleHelper::LEADER_AIEC, [
            'station' => 'CGK',
            'korhub' => 'KORHUB 1',
            'supervisor_id' => $this->picAiecKorhub1->id,
        ]);

        $this->leaderCbmCgk = $this->makeUser(RoleHelper::LEADER_CBM, [
            'station' => 'CGK',
            'korhub' => 'KORHUB 1',
            'supervisor_id' => $this->picCbmKorhub1->id,
        ]);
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

    public function test_leader_cbm_and_leader_aiec_receive_minimal_permissions(): void
    {
        $this->assertTrue($this->leaderCbmCgk->can('menu.production'));
        $this->assertTrue($this->leaderCbmCgk->can('menu.inventory'));
        $this->assertTrue($this->leaderCbmCgk->can('leader.import'));
        $this->assertTrue($this->leaderCbmCgk->can('compliance.view'));
        $this->assertTrue($this->leaderCbmCgk->can('compliance.upload'));
        $this->assertFalse($this->leaderCbmCgk->can('menu.cleaning'));
        $this->assertFalse($this->leaderCbmCgk->can('menu.painting'));
        $this->assertFalse($this->leaderCbmCgk->can('menu.users'));
        $this->assertFalse($this->leaderCbmCgk->can('kpi.view'));
        $this->assertFalse($this->leaderCbmCgk->can('leader.view'));
        $this->assertFalse($this->leaderCbmCgk->can('admin.access'));

        $this->assertTrue($this->leaderAiecCgk->can('menu.cleaning'));
        $this->assertTrue($this->leaderAiecCgk->can('menu.inventory'));
        $this->assertTrue($this->leaderAiecCgk->can('compliance.view'));
        $this->assertTrue($this->leaderAiecCgk->can('compliance.upload'));
        $this->assertFalse($this->leaderAiecCgk->can('menu.production'));
        $this->assertFalse($this->leaderAiecCgk->can('menu.painting'));
        $this->assertFalse($this->leaderAiecCgk->can('menu.users'));
        $this->assertFalse($this->leaderAiecCgk->can('kpi.view'));
        $this->assertFalse($this->leaderAiecCgk->can('leader.view'));
        $this->assertFalse($this->leaderAiecCgk->can('leader.import'));
        $this->assertFalse($this->leaderAiecCgk->can('admin.access'));
    }

    public function test_leader_sta_and_division_are_locked_and_cannot_be_spoofed_on_save(): void
    {
        Livewire::actingAs($this->leaderAiecCgk)
            ->test(SelfAuditComponent::class)
            ->call('startInput', SelfAudit::TYPE_ROOM)
            ->assertSet('f_station', 'CGK')
            ->assertSet('f_schedule_type', 'AIEC')
            ->assertSee('STA terkunci sesuai akun')
            ->assertSee('Divisi terkunci sesuai akun')
            ->set('f_station', 'KNO')
            ->set('f_schedule_type', 'CBM')
            ->set('f_room_name', 'AIEC Store Room CGK')
            ->set('f_room_condition', 'passed')
            ->call('saveAudit')
            ->assertHasNoErrors();

        $audit = SelfAudit::query()->latest('id')->firstOrFail();
        $this->assertSame(SelfAudit::TYPE_ROOM, $audit->audit_type);
        $this->assertSame('CGK', $audit->station);
        $this->assertSame('AIEC', $audit->schedule_type);

        $unassignedLeader = $this->makeUser(RoleHelper::LEADER_CBM, [
            'station' => null,
            'korhub' => null,
        ]);

        Livewire::actingAs($unassignedLeader)
            ->test(SelfAuditComponent::class)
            ->call('startInput', SelfAudit::TYPE_ROOM)
            ->set('f_room_name', 'Unassigned Room')
            ->set('f_room_condition', 'passed')
            ->call('saveAudit')
            ->assertForbidden();
    }

    public function test_room_audit_from_leader_escalates_and_isolates_by_korhub_and_division(): void
    {
        Livewire::actingAs($this->leaderAiecCgk)
            ->test(SelfAuditComponent::class)
            ->call('startInput', SelfAudit::TYPE_ROOM)
            ->set('f_room_name', 'Locker Room AIEC')
            ->set('f_room_location', 'Terminal 3')
            ->set('f_room_condition', 'finding')
            ->set('roomFindings', [
                [
                    'area' => 'Storage Rack',
                    'defect_description' => 'Label rak kimia terkelupas',
                    'severity' => 'Major',
                    'corrective_action' => 'Pasang ulang label baru',
                ],
            ])
            ->call('saveAudit')
            ->assertHasNoErrors();

        $audit = SelfAudit::query()->where('room_name', 'Locker Room AIEC')->firstOrFail();

        // Superior PIC AIEC KORHUB 1 and KORHUB 1 receive database notifications without parentheses
        $picNotification = DB::table('notifications')
            ->where('notifiable_id', $this->picAiecKorhub1->id)
            ->first();
        $this->assertNotNull($picNotification);
        $this->assertStringNotContainsString('(', (string) $picNotification->data);
        $this->assertStringNotContainsString(')', (string) $picNotification->data);

        $korhubNotification = DB::table('notifications')
            ->where('notifiable_id', $this->korhub1->id)
            ->first();
        $this->assertNotNull($korhubNotification);
        $this->assertStringNotContainsString('(', (string) $korhubNotification->data);

        // Other division PIC, other Korhub PIC, and other Korhub do NOT receive notifications
        $this->assertSame(0, DB::table('notifications')->where('notifiable_id', $this->picCbmKorhub1->id)->count());
        $this->assertSame(0, DB::table('notifications')->where('notifiable_id', $this->picAiecKorhub2->id)->count());
        $this->assertSame(0, DB::table('notifications')->where('notifiable_id', $this->korhub2->id)->count());

        // Visibility in Self Audit module respects Korhub + division isolation
        Livewire::actingAs($this->picAiecKorhub1)
            ->test(SelfAuditComponent::class)
            ->assertSee($audit->no_rec)
            ->assertSee('Locker Room AIEC');

        Livewire::actingAs($this->korhub1)
            ->test(SelfAuditComponent::class)
            ->assertSee($audit->no_rec)
            ->assertSee('Locker Room AIEC');

        Livewire::actingAs($this->picCbmKorhub1)
            ->test(SelfAuditComponent::class)
            ->assertDontSee($audit->no_rec);

        Livewire::actingAs($this->picAiecKorhub2)
            ->test(SelfAuditComponent::class)
            ->assertDontSee($audit->no_rec);

        Livewire::actingAs($this->korhub2)
            ->test(SelfAuditComponent::class)
            ->assertDontSee($audit->no_rec);
    }

    public function test_pic_can_submit_across_own_korhub_stations_but_blocked_outside_korhub(): void
    {
        Livewire::actingAs($this->picAiecKorhub1)
            ->test(SelfAuditComponent::class)
            ->call('startInput', SelfAudit::TYPE_ROOM)
            ->set('f_station', 'HLP')
            ->set('f_schedule_type', 'CBM')
            ->set('f_room_name', 'HLP AIEC Room')
            ->set('f_room_condition', 'passed')
            ->call('saveAudit')
            ->assertHasNoErrors();

        $saved = SelfAudit::query()->where('room_name', 'HLP AIEC Room')->firstOrFail();
        $this->assertSame('HLP', $saved->station);
        $this->assertSame('AIEC', $saved->schedule_type);

        Livewire::actingAs($this->picAiecKorhub1)
            ->test(SelfAuditComponent::class)
            ->call('startInput', SelfAudit::TYPE_ROOM)
            ->set('f_station', 'KNO')
            ->set('f_room_name', 'KNO Unauthorized Room')
            ->set('f_room_condition', 'passed')
            ->call('saveAudit')
            ->assertForbidden();
    }

    public function test_users_index_persists_korhub_and_supervisor_id(): void
    {
        $superAdmin = $this->makeUser(RoleHelper::SUPER_ADMIN);
        $position = Position::create(['name' => 'Leader', 'status' => 'Aktif']);
        Airport::create(['kode' => 'HLP', 'nama' => 'Halim Perdanakusuma', 'kota' => 'Jakarta', 'status' => 'Aktif']);

        Livewire::actingAs($superAdmin)
            ->test(UsersIndex::class)
            ->call('create')
            ->set('nik', '99001122')
            ->set('name', 'Leader AIEC HLP')
            ->set('email', 'leader.hlp@example.com')
            ->set('position_id', $position->id)
            ->set('station', 'HLP')
            ->set('korhub', 'KORHUB 1')
            ->set('supervisor_id', $this->picAiecKorhub1->id)
            ->set('role', RoleHelper::LEADER_AIEC)
            ->call('store')
            ->assertHasNoErrors();

        $created = User::where('nik', '99001122')->firstOrFail();
        $this->assertSame('KORHUB 1', $created->korhub);
        $this->assertSame($this->picAiecKorhub1->id, $created->supervisor_id);
        $this->assertTrue($created->hasRole(RoleHelper::LEADER_AIEC));
    }
}

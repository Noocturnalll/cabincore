<?php

namespace Tests\Feature;

use App\Helpers\RoleHelper;
use App\Livewire\Auth\Login;
use App\Livewire\Modules\AircraftCleaning\MaterialStock;
use App\Livewire\Users\Index as UsersIndex;
use App\Models\AiecMaterial;
use App\Models\AiecStationStock;
use App\Models\CbmStation;
use App\Models\Position;
use App\Models\User;
use App\Services\Aiec\AiecStockService;
use Database\Seeders\RegistryPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class AiecCgkAocSplitAndStokerRoleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RegistryPermissionSeeder::class);
        CbmStation::firstOrCreate(['station_code' => 'CGK'], ['station_name' => 'Soekarno-Hatta', 'korhub' => RoleHelper::KORHUB_1, 'status' => 'Aktif']);
        CbmStation::firstOrCreate(['station_code' => 'SUB'], ['station_name' => 'Juanda', 'korhub' => RoleHelper::KORHUB_3, 'status' => 'Aktif']);
        AiecMaterial::ensureDefaultCatalogSeeded();
    }

    private function makeUser(string $role, array $overrides = []): User
    {
        $user = User::factory()->create(array_merge([
            'status' => 'active',
            'is_default_password' => false,
            'station' => 'CGK',
        ], $overrides));
        $user->assignRole($role);

        return $user;
    }

    public function test_stoker_aiec_locked_to_single_cgk_aoc_and_redirects_to_materials(): void
    {
        $stokerJt = $this->makeUser(RoleHelper::STOKER_AIEC, [
            'nik' => '99001122',
            'password' => Hash::make('Secret123'),
            'station' => 'CGK',
            'aiec_aoc' => 'JT',
        ]);

        Livewire::test(Login::class)
            ->set('nik', '99001122')
            ->set('password', 'Secret123')
            ->call('login')
            ->assertRedirect(route('modules.cleaning.materials'));

        $comp = Livewire::actingAs($stokerJt)
            ->test(MaterialStock::class, ['station' => 'CGK-ID'])
            ->assertSet('station', 'CGK-JT')
            ->assertSee('STA CGK JT')
            ->assertDontSee('Matrix Stok')
            ->assertDontSee('Compare');

        $comp->set('station', 'CGK-IU')->assertSet('station', 'CGK-JT');
        $comp->call('inspectStation', 'CGK-ID')->assertStatus(403);
        Livewire::actingAs($stokerJt)
            ->test(MaterialStock::class)
            ->call('inspectStation', 'SUB')
            ->assertStatus(403);

        $this->actingAs($stokerJt)->get(route('modules.cleaning.materials'))->assertOk();
        $this->actingAs($stokerJt)->get(route('users.index'))->assertForbidden();
        $this->actingAs($stokerJt)->get(route('modules.jobs'))->assertForbidden();
    }

    public function test_stoker_aiec_without_aoc_can_access_only_the_three_cgk_buckets(): void
    {
        $stokerAllCgk = $this->makeUser(RoleHelper::STOKER_AIEC, [
            'station' => 'CGK',
            'aiec_aoc' => null,
        ]);

        $comp = Livewire::actingAs($stokerAllCgk)
            ->test(MaterialStock::class)
            ->assertSet('station', 'CGK-JT')
            ->assertSee('CGK JT')
            ->assertSee('CGK ID')
            ->assertSee('CGK IU');

        $comp->set('station', 'CGK-ID')->assertSet('station', 'CGK-ID');
        $comp->set('station', 'CGK-IU')->assertSet('station', 'CGK-IU');
        $comp->call('inspectStation', 'SUB')->assertStatus(403);
    }

    public function test_leader_aiec_cgk_is_locked_to_assigned_aoc_while_keeping_station_cgk(): void
    {
        $leaderId = $this->makeUser(RoleHelper::LEADER_AIEC, [
            'station' => 'CGK',
            'aiec_aoc' => 'ID',
        ]);
        $leaderIu = $this->makeUser(RoleHelper::LEADER_AIEC, [
            'station' => 'CGK',
            'aiec_aoc' => 'IU',
        ]);

        $this->assertSame('CGK', $leaderId->station);

        Livewire::actingAs($leaderId)
            ->test(MaterialStock::class, ['station' => 'CGK-JT'])
            ->assertSet('station', 'CGK-ID')
            ->assertSee('STA CGK ID')
            ->call('inspectStation', 'CGK-IU')
            ->assertStatus(403);

        Livewire::actingAs($leaderIu)
            ->test(MaterialStock::class, ['station' => 'CGK-ID'])
            ->assertSet('station', 'CGK-IU')
            ->assertSee('STA CGK IU')
            ->call('inspectStation', 'CGK-JT')
            ->assertStatus(403);
    }

    public function test_pic_aiec_sees_three_cgk_buckets_under_korhub_1_without_plain_cgk(): void
    {
        $pic = $this->makeUser(RoleHelper::PIC_AIEC, ['station' => 'CGK']);
        $service = app(AiecStockService::class);
        $service->ensureStationInitialized('CGK-JT', $pic->id);
        $service->ensureStationInitialized('CGK-ID', $pic->id);
        $service->ensureStationInitialized('CGK-IU', $pic->id);

        $mat = AiecMaterial::query()->firstOrFail();
        AiecStationStock::where('station', 'CGK-JT')->where('aiec_material_id', $mat->id)->update(['qty' => 11]);
        AiecStationStock::where('station', 'CGK-ID')->where('aiec_material_id', $mat->id)->update(['qty' => 22]);
        AiecStationStock::where('station', 'CGK-IU')->where('aiec_material_id', $mat->id)->update(['qty' => 33]);

        $matrix = $service->buildStationItemMatrix(
            AiecStockService::expandStations(['CGK', 'SUB']),
            'stock',
            now()->startOfMonth()->toDateString(),
            now()->endOfMonth()->toDateString(),
            '',
            '',
            false,
            false,
            true
        );

        $this->assertSame(['CGK-JT', 'CGK-ID', 'CGK-IU', 'SUB'], $matrix['stations']);
        $this->assertNotContains('CGK', $matrix['stations']);
        $this->assertSame(RoleHelper::KORHUB_1, $matrix['station_korhubs']['CGK-JT']);
        $this->assertSame(RoleHelper::KORHUB_1, $matrix['station_korhubs']['CGK-ID']);
        $this->assertSame(RoleHelper::KORHUB_1, $matrix['station_korhubs']['CGK-IU']);

        Livewire::actingAs($pic)
            ->test(MaterialStock::class, ['activeTab' => 'matrix'])
            ->assertSee('CGK JT')
            ->assertSee('CGK ID')
            ->assertSee('CGK IU')
            ->assertSee('KORHUB 1');
    }

    public function test_users_management_saves_and_clears_aiec_aoc_when_station_changes(): void
    {
        $admin = $this->makeUser(RoleHelper::SUPER_ADMIN, ['station' => 'CGK']);
        $pos = Position::firstOrCreate(['name' => 'Stoker AIEC Test']);

        Livewire::actingAs($admin)
            ->test(UsersIndex::class)
            ->call('create')
            ->set('nik', '77889900')
            ->set('name', 'Stoker JT Test')
            ->set('email', 'stokerjt@bat.local')
            ->set('position_id', $pos->id)
            ->set('station', 'CGK')
            ->set('aiec_aoc', 'JT')
            ->set('selectedRoles', [RoleHelper::STOKER_AIEC])
            ->set('role', RoleHelper::STOKER_AIEC)
            ->call('store')
            ->assertHasNoErrors();

        $created = User::where('nik', '77889900')->firstOrFail();
        $this->assertSame('JT', $created->aiec_aoc);
        $this->assertTrue($created->hasRole(RoleHelper::STOKER_AIEC));

        Livewire::actingAs($admin)
            ->test(UsersIndex::class)
            ->call('edit', $created->id)
            ->assertSet('aiec_aoc', 'JT')
            ->set('station', 'SUB')
            ->call('update')
            ->assertHasNoErrors();

        $this->assertNull($created->fresh()->aiec_aoc);
    }
}

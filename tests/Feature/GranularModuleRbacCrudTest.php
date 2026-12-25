<?php

namespace Tests\Feature;

use App\Helpers\RoleHelper;
use App\Livewire\Modules\DailyJobAssigment\Index as DjaIndex;
use App\Livewire\Modules\JobDesk\Index as JobDeskIndex;
use App\Livewire\Modules\Stretcher\Index as StretcherIndex;
use App\Livewire\Modules\WoLog\Index as WoLogIndex;
use App\Livewire\Roles\Index as RolesIndex;
use App\Models\CbmStation;
use App\Models\DailyJobAssignment;
use App\Models\DjaSyncReview;
use App\Models\User;
use App\Models\WoLog;
use App\Services\Auth\ModulePermissionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class GranularModuleRbacCrudTest extends TestCase
{
    use RefreshDatabase;

    private function superAdmin(): User
    {
        ModulePermissionService::ensurePermissionsRegistered(true);
        Role::findOrCreate(RoleHelper::SUPER_ADMIN, 'web');

        $admin = User::factory()->create(['is_default_password' => false, 'status' => 'active']);
        $admin->assignRole(RoleHelper::SUPER_ADMIN);

        CbmStation::firstOrCreate(['station_code' => 'CGK'], ['station_name' => 'Soekarno-Hatta', 'status' => 'Aktif']);

        return $admin;
    }

    public function test_custom_granular_role_has_zero_leaks_and_enforces_read_only_vs_crud(): void
    {
        $admin = $this->superAdmin();

        // Create custom role via /roles Matrix UI: DJA Read-Only, WO Read-Only, Stretcher CRUD, Job Desk CRUD
        Livewire::actingAs($admin)
            ->test(RolesIndex::class)
            ->call('createRole')
            ->set('roleName', 'Custom Ops')
            ->call('saveRole');

        $customRole = Role::where('name', 'Custom Ops')->firstOrFail();

        Livewire::actingAs($admin)
            ->test(RolesIndex::class)
            ->call('openPermissionsMatrix', $customRole->id)
            ->call('setAllModulesAccess', 'none')
            ->call('setModuleAccess', 'dja', 'read')
            ->call('setModuleAccess', 'wo', 'read')
            ->call('setModuleAccess', 'stretcher', 'crud')
            ->call('setModuleAccess', 'jobs', 'crud')
            ->call('savePermissions');

        $customUser = User::factory()->create(['is_default_password' => false, 'status' => 'active']);
        $customUser->assignRole($customRole->fresh());

        // Sidebar parity check: granted modules visible, ungranted modules hidden (zero leaks)
        $dashboard = $this->actingAs($customUser)->get(route('dashboard'));
        $dashboard->assertOk()
            ->assertSee(route('modules.dja'), false)
            ->assertSee(route('modules.wo'), false)
            ->assertSee(route('modules.stretcher.index'), false)
            ->assertSee(route('modules.jobs'), false)
            ->assertDontSee(route('modules.dmi'), false)
            ->assertDontSee(route('modules.cml'), false)
            ->assertDontSee(route('modules.nsrdi'), false)
            ->assertDontSee(route('documents.index'), false)
            ->assertDontSee(route('manual.index'), false)
            ->assertDontSee(route('tools.equipment'), false)
            ->assertDontSee(route('hr.employees'), false)
            ->assertDontSee(route('master.aocs'), false)
            ->assertDontSee(route('reports.executive'), false)
            ->assertDontSee(route('sync.log'), false);

        // All ungranted routes return 403
        foreach ([
            route('modules.dmi'),
            route('modules.cml'),
            route('modules.nsrdi'),
            route('modules.cleaning.hub'),
            route('documents.index'),
            route('manual.index'),
            route('tools.equipment'),
            route('hr.employees'),
            route('ims.catalog'),
            route('master.aocs'),
            route('reports.executive'),
            route('sync.log'),
        ] as $forbiddenUrl) {
            $this->actingAs($customUser)->get($forbiddenUrl)->assertForbidden();
        }

        // Granted Read-Only modules open cleanly with Read-Only banner
        $this->actingAs($customUser)
            ->get(route('modules.dja'))
            ->assertOk()
            ->assertSee('Mode Read-Only', false);

        $this->actingAs($customUser)
            ->get(route('modules.wo'))
            ->assertOk()
            ->assertSee('Mode Read-Only', false);

        // Livewire mutations on Read-Only modules (DJA & WO) are blocked with 403
        $review = DjaSyncReview::create([
            'row_key' => 'wo|wo-ro-1',
            'tab' => 'DJA',
            'kind' => 'wo',
            'task_id' => 'WO-RO-1',
            'aircraft_registration' => 'PK-RO1',
            'description' => 'Read only guard check',
            'bucket' => 'review',
            'rule' => 'queue.pending',
            'payload' => ['kind' => 'wo', 'task_id' => 'WO-RO-1'],
            'last_seen_at' => now(),
        ]);

        Livewire::actingAs($customUser)
            ->test(DjaIndex::class)
            ->call('openQuickFilterModal', 'wo')
            ->assertForbidden();

        Livewire::actingAs($customUser)
            ->test(DjaIndex::class)
            ->set('selectedSortIds', [(string) $review->id])
            ->call('acceptSelectedSort')
            ->assertForbidden();

        $woLog = WoLog::create([
            'date' => now()->toDateString(),
            'aircraft_registration' => 'PK-RO1',
            'wo_number' => 'WO-RO-1',
            'description' => 'Read only WO check',
            'plan_station' => 'CGK',
            'status' => 'Open',
        ]);

        Livewire::actingAs($customUser)
            ->test(WoLogIndex::class)
            ->call('updateWoCategory', $woLog->id, 'CBM')
            ->assertForbidden();

        // Read-Only user with zero CRUD permissions cannot upload chunks either
        Livewire::actingAs($admin)
            ->test(RolesIndex::class)
            ->call('createRole')
            ->set('roleName', 'Strict Viewer')
            ->call('saveRole');
        $viewerRole = Role::where('name', 'Strict Viewer')->firstOrFail();

        Livewire::actingAs($admin)
            ->test(RolesIndex::class)
            ->call('openPermissionsMatrix', $viewerRole->id)
            ->call('setAllModulesAccess', 'none')
            ->call('setModuleAccess', 'dja', 'read')
            ->call('savePermissions');

        $viewerUser = User::factory()->create(['is_default_password' => false, 'status' => 'active']);
        $viewerUser->assignRole($viewerRole->fresh());

        $this->actingAs($viewerUser)
            ->postJson('/uploads/chunk', [
                'upload_id' => '11111111-1111-1111-1111-111111111111',
                'chunk_index' => 0,
                'total_chunks' => 1,
                'filename' => 'test.xlsx',
                'chunk' => UploadedFile::fake()->create('chunk.bin', 1),
            ])
            ->assertForbidden();

        // Granted CRUD modules (Stretcher & Job Desk) open without Read-Only banner and allow writes
        $this->actingAs($customUser)
            ->get(route('modules.stretcher.index'))
            ->assertOk()
            ->assertDontSee('Mode Read-Only', false);

        Livewire::actingAs($customUser)
            ->test(StretcherIndex::class)
            ->call('openCreateUnit')
            ->set('unit_code', 'STR-CUST-01')
            ->set('unit_name', 'Stretcher Custom 01')
            ->set('unit_current_station', 'CGK')
            ->set('unit_status', 'AVAILABLE')
            ->set('unit_condition', 'GOOD')
            ->call('saveUnit')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('stretchers', ['code' => 'STR-CUST-01']);

        $djaJob = DailyJobAssignment::create([
            'task_id' => 'WO-CRUD-99',
            'date' => now()->toDateString(),
            'aircraft_registration' => 'PK-CR99',
            'job_type' => 'R01/WO',
            'description' => 'JobDesk CRUD allowed',
            'station' => 'CGK',
        ]);
        $crudWo = WoLog::create([
            'dja_id' => $djaJob->id,
            'wo_number' => 'WO-CRUD-99',
            'aircraft_registration' => 'PK-CR99',
            'description' => 'JobDesk CRUD allowed',
            'plan_station' => 'CGK',
            'date' => now()->toDateString(),
            'plan_date' => now()->toDateString(),
            'status' => 'Open',
            'is_submitted' => false,
        ]);

        Livewire::actingAs($customUser)
            ->test(JobDeskIndex::class)
            ->call('openStatusOpenModal', 'wo', $crudWo->id)
            ->set('holdReasonCategory', 'MP')
            ->set('holdRemarks', 'Menunggu teknisi shift berikutnya')
            ->call('submitOpenReason')
            ->assertHasNoErrors();

        $this->assertSame('MP', $crudWo->fresh()->hold_reason_category);
    }

    public function test_editing_legacy_role_in_matrix_revokes_umbrella_leaks(): void
    {
        $admin = $this->superAdmin();

        $picRole = Role::findOrCreate(RoleHelper::PIC_CBM_PRODUCTION, 'web');
        $prodPerm = Permission::findOrCreate('menu.production', 'web');
        $picRole->givePermissionTo($prodPerm);

        $picUser = User::factory()->create(['is_default_password' => false, 'status' => 'active']);
        $picUser->assignRole($picRole);

        // Before editing in Matrix, legacy menu.production opened both WO and DJA
        $this->actingAs($picUser)->get(route('modules.wo'))->assertOk();

        // Super Admin opens PIC CBM Production in Matrix, revokes WO and limits DJA to Read-Only
        Livewire::actingAs($admin)
            ->test(RolesIndex::class)
            ->call('openPermissionsMatrix', $picRole->id)
            ->call('setModuleAccess', 'wo', 'none')
            ->call('setModuleAccess', 'dja', 'read')
            ->call('savePermissions');

        $picUser = $picUser->fresh();

        // menu.production must no longer leak WO or allow DJA mutations
        $this->actingAs($picUser)->get(route('modules.wo'))->assertForbidden();
        $this->actingAs($picUser)
            ->get(route('modules.dja'))
            ->assertOk()
            ->assertSee('Mode Read-Only', false);

        Livewire::actingAs($picUser)
            ->test(DjaIndex::class)
            ->call('openQuickFilterModal', 'wo')
            ->assertForbidden();
    }

    public function test_roles_matrix_labels_and_descriptions_contain_no_parentheses(): void
    {
        $admin = $this->superAdmin();
        $role = Role::findOrCreate('Matrix Copy Check', 'web');

        foreach (\App\Support\Security\ModuleAccessRegistry::GROUP_META as $meta) {
            $this->assertStringNotContainsString('(', $meta['title']);
            $this->assertStringNotContainsString(')', $meta['title']);
            $this->assertStringNotContainsString('(', $meta['desc']);
            $this->assertStringNotContainsString(')', $meta['desc']);
        }

        foreach (\App\Support\Security\ModuleAccessRegistry::all() as $mod) {
            $this->assertStringNotContainsString('(', $mod['label']);
            $this->assertStringNotContainsString(')', $mod['label']);
            $this->assertStringNotContainsString('(', $mod['description']);
            $this->assertStringNotContainsString(')', $mod['description']);
        }

        foreach (\App\Support\Security\ModuleAccessRegistry::extraSpecialPermissions() as $permLabel) {
            $this->assertStringNotContainsString('(', $permLabel);
            $this->assertStringNotContainsString(')', $permLabel);
        }

        $html = Livewire::actingAs($admin)
            ->test(RolesIndex::class)
            ->call('openPermissionsMatrix', $role->id)
            ->html();

        $this->assertStringContainsString('Workflow &amp; Scope Capabilities', $html);
        $this->assertStringNotContainsString('<code>ims.master.manage</code>', $html);
        $this->assertStringNotContainsString('(tanpa modul bocor)', $html);
    }
}

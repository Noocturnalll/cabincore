<?php

namespace Tests\Feature;

use App\Helpers\RoleHelper;
use App\Livewire\Roles\Index as RolesIndex;
use App\Models\Division;
use App\Models\User;
use Database\Seeders\RegistryPermissionSeeder;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SidebarAccessParityTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(?string $role = null): User
    {
        $division = Division::where('name', 'Cabin')->first();
        $user = User::factory()->create([
            'is_default_password' => false,
            'status' => 'active',
            'division_id' => $division?->id,
        ]);

        if ($role !== null) {
            $user->assignRole($role);
        }

        return $user;
    }

    /**
     * Extract the HTML of #cbm-sidebar and every <a href> inside it.
     *
     * @return array{html: string, links: list<string>, emptyAccordions: int}
     */
    private function inspectSidebar(string $html): array
    {
        $dom = new DOMDocument;
        @$dom->loadHTML('<?xml encoding="utf-8" ?>'.$html, LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new DOMXPath($dom);

        $aside = $xpath->query('//aside[@id="cbm-sidebar"]')->item(0);
        $this->assertNotNull($aside, 'Sidebar #cbm-sidebar was not rendered.');

        $links = [];
        foreach ($xpath->query('.//a[@href]', $aside) as $anchor) {
            $href = trim((string) $anchor->getAttribute('href'));
            if ($href === '' || $href === '#' || str_starts_with($href, 'javascript:')) {
                continue;
            }
            $links[] = $href;
        }

        $emptyAccordions = 0;
        foreach ($xpath->query('.//nav//div[@x-show="open" or @x-show="openDr"]', $aside) as $panel) {
            $childLinks = $xpath->query('.//a[@href]', $panel);
            if ($childLinks->length === 0) {
                $emptyAccordions++;
            }
        }

        return [
            'html' => (string) $dom->saveHTML($aside),
            'links' => array_values(array_unique($links)),
            'emptyAccordions' => $emptyAccordions,
        ];
    }

    public function test_every_visible_sidebar_link_is_accessible_without_403_for_all_roles(): void
    {
        $this->seed(RegistryPermissionSeeder::class);

        $roles = Role::query()->orderBy('name')->pluck('name')->all();
        $this->assertNotEmpty($roles);

        // Include a user with zero roles and zero permissions as well.
        $subjects = array_merge([null], $roles);

        $leaks = [];

        foreach ($subjects as $roleName) {
            $label = $roleName ?? '[No Role]';
            $user = $this->createUser($roleName);
            $this->actingAs($user);

            $dashboardResponse = $this->get(route('dashboard'));
            $dashboardResponse->assertOk();

            $sidebar = $this->inspectSidebar($dashboardResponse->getContent());

            if ($sidebar['emptyAccordions'] > 0) {
                $leaks[] = "{$label}: rendered {$sidebar['emptyAccordions']} empty accordion dropdown(s) in sidebar.";
            }

            foreach ($sidebar['links'] as $url) {
                $path = parse_url($url, PHP_URL_PATH) ?: $url;
                $query = parse_url($url, PHP_URL_QUERY);
                $target = $query ? "{$path}?{$query}" : $path;

                $res = $this->get($target);
                $status = $res->status();

                if ($status === 403 || $status >= 500) {
                    $leaks[] = "{$label}: sidebar link [{$target}] returned HTTP {$status}";
                }
            }
        }

        $this->assertSame([], $leaks, "Unauthorized or broken sidebar links detected:\n".implode("\n", $leaks));
    }

    public function test_zero_permission_user_sees_only_dashboard_and_no_empty_sections(): void
    {
        $this->seed(RegistryPermissionSeeder::class);

        $user = $this->createUser(null);
        $this->actingAs($user);

        $response = $this->get(route('dashboard'));
        $response->assertOk();

        $sidebar = $this->inspectSidebar($response->getContent());

        $this->assertSame([route('dashboard')], $sidebar['links']);
        $this->assertSame(0, $sidebar['emptyAccordions']);
        $this->assertStringNotContainsString('Operations &amp; Management', $sidebar['html']);
        $this->assertStringNotContainsString('System Administration', $sidebar['html']);
        $this->assertStringNotContainsString('Documents &amp; Profile', $sidebar['html']);
        $this->assertStringNotContainsString(route('aircraft.history'), $sidebar['html']);
    }

    public function test_restricted_roles_do_not_see_leaking_admin_master_or_module_links(): void
    {
        $this->seed(RegistryPermissionSeeder::class);

        // Admin CGK: must not see Aircraft History, Users, Roles, Airports, Aircraft Registry, or Documents Master.
        $adminCgk = $this->createUser(RoleHelper::ADMIN_CGK);
        $this->actingAs($adminCgk);
        $sidebarCgk = $this->inspectSidebar($this->get(route('dashboard'))->assertOk()->getContent());
        $this->assertNotContains(route('aircraft.history'), $sidebarCgk['links']);
        $this->assertNotContains(route('users.index'), $sidebarCgk['links']);
        $this->assertNotContains(route('roles.index'), $sidebarCgk['links']);
        $this->assertNotContains(route('master.airports'), $sidebarCgk['links']);
        $this->assertNotContains(route('master.aircraft'), $sidebarCgk['links']);
        $this->assertNotContains(route('documents.master'), $sidebarCgk['links']);

        // Deputy: must not see Super Admin-only pages or Executive Report.
        $deputy = $this->createUser(RoleHelper::DEPUTY);
        $this->actingAs($deputy);
        $sidebarDeputy = $this->inspectSidebar($this->get(route('dashboard'))->assertOk()->getContent());
        $this->assertNotContains(route('users.index'), $sidebarDeputy['links']);
        $this->assertNotContains(route('roles.index'), $sidebarDeputy['links']);
        $this->assertNotContains(route('audit.index'), $sidebarDeputy['links']);
        $this->assertNotContains(route('reports.executive'), $sidebarDeputy['links']);
        $this->assertNotContains(route('master.categories'), $sidebarDeputy['links']);
        $this->assertNotContains(route('master.divisions'), $sidebarDeputy['links']);
        $this->assertNotContains(route('master.positions'), $sidebarDeputy['links']);
        $this->assertContains(route('master.airports'), $sidebarDeputy['links']);
        $this->assertContains(route('master.aircraft'), $sidebarDeputy['links']);

        // PIC CBM Production: can see Checklists & Workshop, but not Compliance & KPI or Defect & Shift Codes.
        $picProd = $this->createUser(RoleHelper::PIC_CBM_PRODUCTION);
        $this->actingAs($picProd);
        $sidebarPicProd = $this->inspectSidebar($this->get(route('dashboard'))->assertOk()->getContent());
        $this->assertContains(route('master.checklists'), $sidebarPicProd['links']);
        $this->assertContains(route('master.workshop'), $sidebarPicProd['links']);
        $this->assertNotContains(route('master.compliance-kpi'), $sidebarPicProd['links']);
        $this->assertNotContains(route('master.codes'), $sidebarPicProd['links']);
    }

    public function test_aircraft_history_access_follows_role_list_and_matrix_permission(): void
    {
        $this->seed(RegistryPermissionSeeder::class);

        // Every role in the shared list sees the link and can open the page.
        foreach ([RoleHelper::PIC_OUT_STA_A, RoleHelper::PIC_OUT_STA_B, RoleHelper::PIC_CBM, RoleHelper::KORHUB_1] as $roleName) {
            $this->actingAs($this->createUser($roleName));
            $sidebar = $this->inspectSidebar($this->get(route('dashboard'))->assertOk()->getContent());
            $this->assertContains(route('aircraft.history'), $sidebar['links'], "{$roleName} should see Aircraft History.");
            $this->get(route('aircraft.history'))->assertOk();
        }

        // A role outside the list has no link and gets 403 until Aircraft History is ticked in the matrix.
        $role = Role::create(['name' => 'Role Uji History', 'guard_name' => 'web']);

        $this->actingAs($this->createUser($role->name));
        $sidebar = $this->inspectSidebar($this->get(route('dashboard'))->assertOk()->getContent());
        $this->assertNotContains(route('aircraft.history'), $sidebar['links']);
        $this->get(route('aircraft.history'))->assertForbidden();

        $superAdmin = $this->createUser(RoleHelper::SUPER_ADMIN);
        Livewire::actingAs($superAdmin)
            ->test(RolesIndex::class)
            ->call('openPermissionsMatrix', $role->id)
            ->set('selectedPermissions.menu.aircraft_history', true)
            ->call('savePermissions');

        $this->assertTrue($role->fresh()->hasPermissionTo('menu.aircraft_history'));

        $this->actingAs($this->createUser($role->name));
        $sidebar = $this->inspectSidebar($this->get(route('dashboard'))->assertOk()->getContent());
        $this->assertContains(route('aircraft.history'), $sidebar['links']);
        $this->get(route('aircraft.history'))->assertOk();
    }
}

<?php

namespace Tests\Feature;

use App\Helpers\RoleHelper;
use App\Livewire\Aircraft\History as AircraftHistory;
use App\Livewire\Modules\Assets\Index as AssetsIndex;
use App\Livewire\Modules\Hr\Employees;
use App\Livewire\Modules\NsrdiOverdue\Index as NsrdiOverdueIndex;
use App\Models\Aircraft;
use App\Models\Asset;
use App\Models\AssetRequest;
use App\Models\CmlLog;
use App\Models\Division;
use App\Models\Employee;
use App\Models\NsrdiOverdue;
use App\Models\User;
use App\Support\ScrollPaginator;
use Database\Seeders\RegistryPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\Paginator;
use Livewire\Livewire;
use Tests\TestCase;

class MobileCardsAndScrollPaginationTest extends TestCase
{
    use RefreshDatabase;

    private function adminUser(): User
    {
        $this->seed(RegistryPermissionSeeder::class);

        $user = User::factory()->create([
            'is_default_password' => false,
            'status' => 'active',
            'station' => 'CGK',
        ]);
        $user->assignRole(RoleHelper::SUPER_ADMIN);

        return $user;
    }

    public function test_scroll_paginator_accumulates_rows_cumulatively_from_builder_and_collection(): void
    {
        $division = Division::firstOrCreate(['name' => 'Cabin'], ['status' => 'Aktif']);

        for ($i = 1; $i <= 60; $i++) {
            Employee::create([
                'nik' => sprintf('8800%04d', $i),
                'name' => sprintf('SCROLL USER %02d', $i),
                'station' => 'CGK',
                'division_id' => $division->id,
                'status' => 'Aktif',
            ]);
        }

        Paginator::currentPageResolver(static fn (): int => 1);
        $batch1 = Employee::query()->orderBy('id')->scrollPaginate(25);
        $this->assertSame(1, $batch1->firstItem());
        $this->assertSame(25, $batch1->lastItem());
        $this->assertSame(60, $batch1->total());
        $this->assertTrue($batch1->hasMorePages());
        $this->assertCount(25, $batch1->items());

        Paginator::currentPageResolver(static fn (): int => 2);
        $batch2 = Employee::query()->orderBy('id')->scrollPaginate(25);
        $this->assertSame(1, $batch2->firstItem());
        $this->assertSame(50, $batch2->lastItem());
        $this->assertCount(50, $batch2->items());
        $this->assertTrue($batch2->hasMorePages());

        Paginator::currentPageResolver(static fn (): int => 3);
        $batch3 = Employee::query()->orderBy('id')->scrollPaginate(25);
        $this->assertSame(1, $batch3->firstItem());
        $this->assertSame(60, $batch3->lastItem());
        $this->assertCount(60, $batch3->items());
        $this->assertFalse($batch3->hasMorePages());

        $collection = collect(range(1, 30));
        $colPage1 = ScrollPaginator::fromCollection($collection, 25, 'page', 1);
        $colPage2 = ScrollPaginator::fromCollection($collection, 25, 'page', 2);
        $colCapped = ScrollPaginator::fromCollection($collection, 25, 'page', 5, 28);

        $this->assertSame(range(1, 25), $colPage1->items());
        $this->assertSame(range(1, 30), $colPage2->items());
        $this->assertCount(28, $colCapped->items());
        $this->assertTrue($colCapped->hasMorePages());

        Paginator::currentPageResolver(static fn (): int => 1);
    }

    public function test_assets_module_renders_mobile_cards_and_accumulates_rows_on_scroll(): void
    {
        $admin = $this->adminUser();

        for ($i = 1; $i <= 30; $i++) {
            Asset::create([
                'code' => sprintf('AST-CBM-%03d', $i),
                'barcode' => sprintf('BC-CBM-%03d', $i),
                'name' => sprintf('ASET BENTO %02d', $i),
                'category' => 'GENERAL',
                'condition' => 'GOOD',
                'item_state' => 'NEW',
                'user_type' => 'PUBLIC',
                'station' => 'CGK',
                'qty_total' => 1,
            ]);

            AssetRequest::create([
                'request_no' => sprintf('REQ-CBM-%03d', $i),
                'title' => sprintf('PENGAJUAN BENTO %02d', $i),
                'category' => 'GENERAL',
                'user_type' => 'PUBLIC',
                'status' => 'MENUNGGU PENGADAAN',
            ]);
        }

        // Initial render loads newest 25 items (#30 down to #06), hiding #01..#05,
        // and calling nextPage keeps both newest (#30) and oldest (#01) loaded together.
        Livewire::actingAs($admin)
            ->test(AssetsIndex::class)
            ->assertSeeHtml('mod-table-wrap mcard-desktop-table')
            ->assertSeeHtml('class="mcard-mobile-list"')
            ->assertSeeHtml('data-cbm-scroll-sentinel')
            ->assertSee('ASET BENTO 30')
            ->assertDontSee('ASET BENTO 01')
            ->call('nextPage', 'assets_page')
            ->assertSee('ASET BENTO 30')
            ->assertSee('ASET BENTO 01')
            ->call('switchTab', 'requests')
            ->assertSeeHtml('aria-label="Daftar kartu pengajuan aset"')
            ->assertSee('PENGAJUAN BENTO 30')
            ->assertDontSee('PENGAJUAN BENTO 01')
            ->call('nextPage', 'requests_page')
            ->assertSee('PENGAJUAN BENTO 30')
            ->assertSee('PENGAJUAN BENTO 01');
    }

    public function test_hr_employees_and_nsrdi_overdue_accumulate_beyond_first_25_rows_with_scroll_sentinel(): void
    {
        $admin = $this->adminUser();
        $division = Division::firstOrCreate(['name' => 'Cabin'], ['status' => 'Aktif']);

        for ($i = 1; $i <= 30; $i++) {
            Employee::create([
                'nik' => sprintf('8900%04d', $i),
                'name' => sprintf('EMP BENTO %02d', $i),
                'station' => 'CGK',
                'division_id' => $division->id,
                'status' => 'Aktif',
            ]);

            NsrdiOverdue::create([
                'operator' => 'JT',
                'aircraft_registration' => 'PK-LJQ',
                'nsrdi_number' => sprintf('DEF-SCROLL-%03d', $i),
                'status' => 'Open',
                'due_date' => now()->addDays(5),
                'description' => sprintf('Defect Item %02d', $i),
            ]);
        }

        Livewire::actingAs($admin)
            ->test(Employees::class)
            ->set('perPage', 25)
            ->set('sortBy', 'name')
            ->assertSeeHtml('data-cbm-scroll-sentinel')
            ->assertDontSeeHtml('Go to page')
            ->assertSee('EMP BENTO 01')
            ->assertDontSee('EMP BENTO 30')
            ->call('nextPage')
            ->assertSee('EMP BENTO 01')
            ->assertSee('EMP BENTO 30');

        Livewire::actingAs($admin)
            ->test(NsrdiOverdueIndex::class)
            ->assertSeeHtml('data-cbm-scroll-sentinel')
            ->call('nextPage')
            ->assertSee('DEF-SCROLL-030')
            ->assertSee('DEF-SCROLL-001');
    }

    public function test_layout_css_uses_clean_bento_mobile_cards_and_exposes_scroll_pagination(): void
    {
        $layout = file_get_contents(resource_path('views/components/layouts/app.blade.php'));
        $this->assertNotFalse($layout);
        $this->assertStringContainsString('css/cbm-layout.css', $layout);

        $css = file_get_contents(public_path('css/cbm-layout.css'));
        $this->assertNotFalse($css);

        // Rainbow 3.5px mobile card stripes must be neutralized to uniform clean Bento borders
        $this->assertStringNotContainsString('.mcard-tone-danger { border-left: 3.5px solid #ef4444; }', $css);
        $this->assertStringNotContainsString('.mcard-tone-ok     { border-left: 3.5px solid #10b981; }', $css);
        $this->assertStringContainsString(".mcard-tone-danger,\n        .mcard-tone-warn,\n        .mcard-tone-info,\n        .mcard-tone-ok {\n            border-left: 1px solid var(--cbm-card-border);", str_replace("\r\n", "\n", $css));

        // Automatic table-to-card CSS must be present and use stacked blocks for multi-div cells
        $this->assertStringContainsString('.cbm-auto-card-table', $css);
        $this->assertStringContainsString(".cbm-auto-card-table tbody td {\n            display: block !important;", str_replace("\r\n", "\n", $css));

        // Pagination wrapper must not be hidden globally while nav page buttons remain suppressed
        $normalized = str_replace("\r\n", "\n", $css);
        $this->assertStringNotContainsString(".mod-pagination,\n    nav[aria-label=\"Pagination Navigation\"]", $normalized);
        $this->assertStringContainsString('.cbm-scroll-sentinel', $css);
    }

    public function test_aircraft_history_renders_mobile_bento_cards_on_fleet_list_and_detail_timeline(): void
    {
        $admin = $this->adminUser();

        Aircraft::create([
            'registration' => 'PK-MBL',
            'tipe' => 'B737-800',
            'maskapai' => 'LION AIR',
            'status' => 'Aktif',
        ]);

        CmlLog::create([
            'date' => now()->subDay()->toDateString(),
            'aircraft_registration' => 'PK-MBL',
            'station' => 'CGK',
            'shift' => 'Pagi',
            'kind' => 'CML',
            'no_doc' => 'CML-MOB-001',
            'description' => 'Armrest 14C loose',
            'status' => 'Open',
            'mp1' => 'Budi Santoso',
        ]);

        Livewire::actingAs($admin)
            ->test(AircraftHistory::class)
            ->assertSeeHtml('mod-table-wrap mcard-desktop-table')
            ->assertSeeHtml('aria-label="Daftar kartu direktori pesawat"')
            ->assertSeeHtml('ach-fleet-card')
            ->assertSee('PK-MBL')
            ->call('inspectAircraft', 'PK-MBL')
            ->assertSeeHtml('ach-detail-hero')
            ->assertSeeHtml('ach-pill-group')
            ->assertSeeHtml('aria-label="Daftar kartu riwayat defect pesawat"')
            ->assertSee('CML-MOB-001')
            ->assertSee('Armrest 14C loose');
    }
}

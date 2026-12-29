<?php

namespace Tests\Feature;

use App\Exports\NsrdiOverdueExport;
use App\Helpers\RoleHelper;
use App\Livewire\Modules\NsrdiOverdue\Index as NsrdiOverdueIndex;
use App\Models\NsrdiLog;
use App\Models\NsrdiOverdue;
use App\Models\Rotation;
use App\Models\User;
use App\Services\Acsc\AcscRotationStatusService;
use Database\Seeders\RegistryPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class NsrdiOverdueTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RegistryPermissionSeeder::class);
    }

    private function adminUser(): User
    {
        $user = User::factory()->create([
            'is_default_password' => false,
            'status' => 'active',
            'station' => 'CGK',
        ]);
        $user->assignRole(RoleHelper::SUPER_ADMIN);

        return $user;
    }

    public function test_nsrdi_overdue_page_renders_with_tabs(): void
    {
        $user = $this->adminUser();
        $this->actingAs($user);

        NsrdiOverdue::create([
            'operator' => 'JT',
            'aircraft_registration' => 'PK-LJQ',
            'nsrdi_number' => 'E0400817',
            'status' => 'Open',
            'due_date' => now()->addDays(5),
            'description' => 'Cover window broken',
        ]);

        NsrdiOverdue::create([
            'operator' => 'ID',
            'aircraft_registration' => 'PK-LAF',
            'nsrdi_number' => 'NID006909',
            'status' => 'Closed',
            'due_date' => now()->subDays(2),
            'description' => 'Blind roller fixed',
            'closed_at' => now(),
        ]);

        Livewire::test(NsrdiOverdueIndex::class)
            ->assertSee('Tab Open / Outstanding')
            ->assertSee('Tab Closed')
            ->assertSee('All Data')
            ->assertSee('E0400817')
            ->assertDontSee('NID006909')
            ->call('setTab', 'closed')
            ->assertSee('NID006909')
            ->assertDontSee('E0400817')
            ->call('setTab', 'all')
            ->assertSee('E0400817')
            ->assertSee('NID006909');
    }

    public function test_sync_data_marks_overdue_as_closed_when_found_in_nsrdi_log(): void
    {
        $user = $this->adminUser();
        $this->actingAs($user);

        // NsrdiLog has closed defect
        NsrdiLog::create([
            'nsrdi_number' => 'DEF-9988',
            'status' => 'Closed',
            'aircraft_registration' => 'PK-LHF',
            'description' => 'Seat belt replaced',
        ]);

        // Overdue has open defect with same number
        $overdue = NsrdiOverdue::create([
            'operator' => 'JT',
            'aircraft_registration' => 'PK-LHF',
            'nsrdi_number' => 'DEF-9988',
            'status' => 'Open',
            'due_date' => now()->addDays(3),
        ]);

        Livewire::test(NsrdiOverdueIndex::class)
            ->call('syncData')
            ->assertDispatched('notify');

        $this->assertSame('Closed', $overdue->fresh()->status);
        $this->assertNotNull($overdue->fresh()->closed_at);
    }

    public function test_update_status_modal_works(): void
    {
        $user = $this->adminUser();
        $this->actingAs($user);

        $overdue = NsrdiOverdue::create([
            'operator' => 'JT',
            'aircraft_registration' => 'PK-LJQ',
            'nsrdi_number' => 'DEF-1122',
            'status' => 'Open',
        ]);

        Livewire::test(NsrdiOverdueIndex::class)
            ->call('openEditModal', $overdue->id)
            ->set('editStatus', 'Closed')
            ->set('editStatusFinal', 'REPLACED')
            ->set('editRemarks', 'Closed manually by leader')
            ->call('updateOverdue')
            ->assertDispatched('notify');

        $fresh = $overdue->fresh();
        $this->assertSame('Closed', $fresh->status);
        $this->assertSame('manual', $fresh->closed_via);
        $this->assertSame('REPLACED', $fresh->status_final);
        $this->assertSame('Closed manually by leader', $fresh->remarks);
        $this->assertNotNull($fresh->closed_at);

        // Re-opening to Overdue must clear closure metadata
        Livewire::test(NsrdiOverdueIndex::class)
            ->call('openEditModal', $overdue->id)
            ->set('editStatus', 'Overdue')
            ->call('updateOverdue')
            ->assertDispatched('notify');

        $reopened = $overdue->fresh();
        $this->assertSame('Overdue', $reopened->status);
        $this->assertNull($reopened->closed_at);
        $this->assertNull($reopened->closed_via);
        $this->assertNull($reopened->bank_ref);
    }

    public function test_pivot_click_switches_between_month_and_status_filters_cleanly(): void
    {
        $user = $this->adminUser();
        $this->actingAs($user);

        NsrdiOverdue::create([
            'operator' => 'JT',
            'aircraft_registration' => 'PK-PIV1',
            'nsrdi_number' => 'DEF-PIV-1',
            'status' => 'Open',
            'month_due' => '10. OCT',
            'status_final' => 'AVAILABLE',
        ]);

        NsrdiOverdue::create([
            'operator' => 'JT',
            'aircraft_registration' => 'PK-PIV2',
            'nsrdi_number' => 'DEF-PIV-2',
            'status' => 'Open',
            'month_due' => '11. NOV',
            'status_final' => 'WAITING PARTS PMA',
        ]);

        Livewire::test(NsrdiOverdueIndex::class)
            ->call('filterByPivot', 'month', 'JT', '10. OCT')
            ->assertSet('filterMonthDue', '10. OCT')
            ->assertSet('filterStatusFinal', '')
            ->assertSee('DEF-PIV-1')
            ->assertDontSee('DEF-PIV-2')
            ->call('filterByPivot', 'status', 'JT', 'WAITING PARTS PMA')
            ->assertSet('filterMonthDue', '')
            ->assertSet('filterStatusFinal', 'WAITING PARTS PMA')
            ->assertSee('DEF-PIV-2')
            ->assertDontSee('DEF-PIV-1');
    }

    public function test_export_data_downloads_excel_file(): void
    {
        $user = $this->adminUser();
        $this->actingAs($user);

        NsrdiOverdue::create([
            'operator' => 'JT',
            'aircraft_registration' => 'PK-LJQ',
            'nsrdi_number' => 'E0400817',
            'status' => 'Open',
            'due_date' => now()->addDays(5),
            'description' => 'Cover window broken',
            'part_number' => '5862-00',
        ]);

        Livewire::test(NsrdiOverdueIndex::class)
            ->call('exportData')
            ->assertFileDownloaded();
    }

    public function test_import_data_handles_file_upload(): void
    {
        $user = $this->adminUser();
        $this->actingAs($user);

        $path = base_path('files/NSRDI WEEK 1 OCT.xlsx');
        if (! file_exists($path)) {
            $this->markTestSkipped('Sample file not found');
        }

        $file = UploadedFile::fake()->createWithContent('nsrdi.xlsx', file_get_contents($path));

        Livewire::test(NsrdiOverdueIndex::class)
            ->set('file', $file)
            ->call('importData')
            ->assertHasNoErrors()
            ->assertDispatched('notify');

        $this->assertGreaterThan(0, NsrdiOverdue::count());
    }

    public function test_nsrdi_overdue_auto_closes_when_nsrdi_log_is_saved_as_closed(): void
    {
        $user = $this->adminUser();
        $this->actingAs($user);

        $overdue = NsrdiOverdue::create([
            'operator' => 'JT',
            'aircraft_registration' => 'PK-LHF',
            'nsrdi_number' => 'AUTO-CLOSE-123',
            'status' => 'Open',
            'due_date' => now()->addDays(2),
        ]);

        NsrdiLog::create([
            'nsrdi_number' => 'AUTO-CLOSE-123',
            'status' => 'Closed',
            'aircraft_registration' => 'PK-LHF',
            'description' => 'Tray table fixed',
        ]);

        $this->assertSame('Closed', $overdue->fresh()->status);
        $this->assertNotNull($overdue->fresh()->closed_at);
    }

    public function test_filters_by_ac_status_and_area_and_resets_cleanly(): void
    {
        $user = $this->adminUser();
        $this->actingAs($user);

        NsrdiOverdue::create([
            'operator' => 'JT',
            'aircraft_registration' => 'PK-OPR',
            'ac_status' => 'OPERATE',
            'nsrdi_number' => 'DEF-OPR-1',
            'status' => 'Open',
            'area' => 'CBM',
            'due_date' => now()->addDays(2),
        ]);

        NsrdiOverdue::create([
            'operator' => 'JT',
            'aircraft_registration' => 'PK-MNT',
            'ac_status' => 'MAINTENANCE',
            'nsrdi_number' => 'DEF-MNT-2',
            'status' => 'Open',
            'area' => 'PAINTING',
            'due_date' => now()->addDays(3),
        ]);

        $component = Livewire::test(NsrdiOverdueIndex::class)
            ->assertSee('Status A/C:')
            ->assertSee('OPERATE')
            ->assertSee('MAINT')
            ->assertSee('Area:')
            ->assertDontSee('Status Final:')
            ->set('filterAcStatus', 'MAINT')
            ->assertSee('DEF-MNT-2')
            ->assertDontSee('DEF-OPR-1')
            ->set('filterAcStatus', 'OPERATE')
            ->assertSee('DEF-OPR-1')
            ->assertDontSee('DEF-MNT-2')
            ->set('filterAcStatus', '')
            ->set('filterArea', 'CBM')
            ->assertSee('DEF-OPR-1')
            ->assertDontSee('DEF-MNT-2')
            ->call('resetFilters')
            ->assertSee('DEF-OPR-1')
            ->assertSee('DEF-MNT-2');

        $this->assertSame('', $component->get('filterAcStatus'));
        $this->assertSame('', $component->get('filterArea'));
    }

    /**
     * @param  array<string, array<int, array<int, mixed>>>  $sheets
     */
    private function createRotationWorkbook(string $title, string $filename, array $sheets): Rotation
    {
        $spreadsheet = new Spreadsheet;
        $sheetIndex = 0;

        foreach ($sheets as $sheetTitle => $rows) {
            $sheet = $sheetIndex === 0
                ? $spreadsheet->getActiveSheet()
                : $spreadsheet->createSheet();
            $sheet->setTitle($sheetTitle);
            $sheet->fromArray($rows);
            $sheetIndex++;
        }

        $relPath = 'rotations/'.$filename;
        $absPath = Storage::path($relPath);
        @mkdir(dirname($absPath), 0777, true);
        (new Xlsx($spreadsheet))->save($absPath);
        $spreadsheet->disconnectWorksheets();

        return Rotation::create([
            'title' => $title,
            'file_path' => $relPath,
            'html_path' => '',
        ]);
    }

    public function test_syncs_ac_status_display_filter_and_export_from_live_ac_rotation(): void
    {
        Storage::fake('local');
        Cache::flush();
        app(AcscRotationStatusService::class)->clearMemoryCache();

        $user = $this->adminUser();
        $this->actingAs($user);

        $this->createRotationWorkbook(
            'AIRCRAFT ROTATION 02 OKT 2026',
            'all-aoc-02okt2026.xlsx',
            [
                'LION AIR' => [
                    ['LION AIR 02 OKT 2026'],
                    [],
                    [],
                    [null, null, null, null, null, '610', null, null, '611'],
                    ['LJQ', null, null, 'CGK', null, null, 'SUB', null, null, 'CGK'],
                    [],
                    [null, '1', null, null, '08:00', null, '09:30', '10:30', null, '11:45'],
                    [],
                    ['LAF', null, null, 'CGK', null, null, 'C-CHECK'],
                    [],
                    ['LHF', null, null, 'SUB', null, null, 'AOG ENGINE'],
                    [],
                    ['BGF', null, null, 'UPG', null, null, 'STBY'],
                ],
            ]
        );

        Cache::flush();
        app(AcscRotationStatusService::class)->clearMemoryCache();

        NsrdiOverdue::create([
            'operator' => 'JT',
            'aircraft_registration' => 'PK-LJQ',
            'ac_status' => 'MAINT',
            'nsrdi_number' => 'DEF-ROT-OPR',
            'status' => 'Open',
            'due_date' => now()->addDays(2),
        ]);

        NsrdiOverdue::create([
            'operator' => 'JT',
            'aircraft_registration' => 'PK-LAF',
            'ac_status' => null,
            'nsrdi_number' => 'DEF-ROT-MNT',
            'status' => 'Open',
            'due_date' => now()->addDays(3),
        ]);

        NsrdiOverdue::create([
            'operator' => 'JT',
            'aircraft_registration' => 'PK-LHF',
            'ac_status' => 'OPERATE',
            'nsrdi_number' => 'DEF-ROT-AOG',
            'status' => 'Open',
            'due_date' => now()->addDays(4),
        ]);

        NsrdiOverdue::create([
            'operator' => 'JT',
            'aircraft_registration' => 'PK-BGF',
            'ac_status' => 'OPERATE',
            'nsrdi_number' => 'DEF-ROT-STB',
            'status' => 'Open',
            'due_date' => now()->addDays(5),
        ]);

        NsrdiOverdue::create([
            'operator' => 'JT',
            'aircraft_registration' => 'PK-OLD',
            'ac_status' => 'PARKED',
            'nsrdi_number' => 'DEF-ROT-OLD',
            'status' => 'Open',
            'due_date' => now()->addDays(6),
        ]);

        Livewire::test(NsrdiOverdueIndex::class)
            ->assertSee('Sync AC Rotation:')
            ->assertSee('OPERATE')
            ->assertSee('MAINTENANCE')
            ->assertSee('AOG')
            ->assertSee('STANDBY')
            ->assertSee('PARKED')
            ->assertSee('STA: CGK')
            ->set('filterAcStatus', 'MAINTENANCE')
            ->assertSee('DEF-ROT-MNT')
            ->assertDontSee('DEF-ROT-OPR')
            ->assertDontSee('DEF-ROT-AOG')
            ->set('filterAcStatus', 'OPERATE')
            ->assertSee('DEF-ROT-OPR')
            ->assertDontSee('DEF-ROT-MNT')
            ->assertDontSee('DEF-ROT-AOG')
            ->set('filterAcStatus', 'AOG')
            ->assertSee('DEF-ROT-AOG')
            ->assertDontSee('DEF-ROT-OPR')
            ->set('filterAcStatus', 'STANDBY')
            ->assertSee('DEF-ROT-STB')
            ->assertDontSee('DEF-ROT-OPR')
            ->set('filterAcStatus', 'NON_ROTATION')
            ->assertSee('DEF-ROT-OLD')
            ->assertDontSee('DEF-ROT-OPR')
            ->assertDontSee('DEF-ROT-MNT');

        $export = new NsrdiOverdueExport('', 'open');
        $detailSheet = $export->sheets()[1];
        $byReg = $detailSheet->collection()->keyBy('aircraft_registration');

        $this->assertSame('Operate', $byReg['PK-LJQ']['ac_status']);
        $this->assertSame('Maintenance', $byReg['PK-LAF']['ac_status']);
        $this->assertSame('AOG', $byReg['PK-LHF']['ac_status']);
        $this->assertSame('Standby', $byReg['PK-BGF']['ac_status']);
        $this->assertSame('PARKED', $byReg['PK-OLD']['ac_status']);
    }
}

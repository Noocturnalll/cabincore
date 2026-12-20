<?php

namespace Tests\Feature;

use App\Exports\TaskCardsExport;
use App\Helpers\RoleHelper;
use App\Livewire\Documents\TaskCards;
use App\Models\Aircraft;
use App\Models\TaskCard;
use App\Models\User;
use App\Models\WoLog;
use App\Services\TaskCard\TaskCardSyncService;
use Database\Seeders\RegistryPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class TaskCardsDocumentTest extends TestCase
{
    use RefreshDatabase;

    private function manager(): User
    {
        $this->seed(RegistryPermissionSeeder::class);
        $user = User::factory()->create(['is_default_password' => false, 'status' => 'active']);
        $user->assignRole(RoleHelper::MANAGER);

        return $user;
    }

    public function test_wo_save_automatically_captures_task_card_and_never_overwrites_existing_same_type(): void
    {
        WoLog::create([
            'wo_number' => 'WO-1001',
            'aircraft_registration' => 'PK-SGD',
            'date' => '2026-12-01',
            'type' => 'A320',
            'operator' => 'IU',
            'wo_category' => 'OP',
            'ata' => '38',
            'task_card' => 'A320-381000-01-1-SJV-IDN',
            'task_card_description' => 'POTABLE WATER SYSTEM ORIGINAL',
            'description' => 'POTABLE WATER SYSTEM',
            'man_hour' => 2.00,
            'materials' => 'ACCON : CM-240BAT (1)',
            'tools' => 'TOOLS : WT500 (1)',
        ]);

        $saved = TaskCard::where('task_card_key', 'A320-381000-01-1-SJV-IDN')
            ->where('aircraft_type_key', 'A320')
            ->first();

        $this->assertNotNull($saved);
        $this->assertSame('POTABLE WATER SYSTEM ORIGINAL', $saved->task_card_description);
        $this->assertSame('WO-1001', $saved->first_wo_number);
        $this->assertSame('2.00', (string) $saved->man_hour);
        $this->assertSame('ACCON : CM-240BAT (1)', $saved->materials);

        // User enriches notes on the kept Task Card
        $saved->update(['notes' => 'Disimpan permanen oleh engineering']);

        // Later WO with the exact same task_card & aircraft type arrives with changed metadata
        WoLog::create([
            'wo_number' => 'WO-1002',
            'aircraft_registration' => 'PK-SGE',
            'date' => '2026-12-10',
            'type' => 'a320',
            'operator' => 'ID',
            'wo_category' => 'HT',
            'ata' => '99',
            'task_card' => 'a320-381000-01-1-sjv-idn',
            'task_card_description' => 'OVERWRITTEN DESCRIPTION SHOULD BE IGNORED',
            'description' => 'DIFFERENT WO DESCRIPTION',
            'man_hour' => 9.50,
            'materials' => 'OTHER MATERIAL',
        ]);

        $syncStats = app(TaskCardSyncService::class)->syncAllFromWoLogs();
        $this->assertSame(0, $syncStats['created']);
        $this->assertSame(2, $syncStats['kept_unchanged']);

        $this->assertSame(1, TaskCard::count());
        $saved->refresh();
        $this->assertSame('POTABLE WATER SYSTEM ORIGINAL', $saved->task_card_description);
        $this->assertSame('WO-1001', $saved->first_wo_number);
        $this->assertSame('38', $saved->ata);
        $this->assertSame('OP', $saved->wo_category);
        $this->assertSame('2.00', (string) $saved->man_hour);
        $this->assertSame('ACCON : CM-240BAT (1)', $saved->materials);
        $this->assertSame('Disimpan permanen oleh engineering', $saved->notes);
    }

    public function test_same_task_card_or_same_wo_type_with_different_aircraft_type_creates_separate_task_cards(): void
    {
        Aircraft::create([
            'registration' => 'PK-WJY',
            'tipe' => 'ATR72',
            'maskapai' => 'IW',
            'status' => 'active',
        ]);

        // Same task_card code across A320 and B737
        WoLog::create([
            'wo_number' => 'WO-2001',
            'aircraft_registration' => 'PK-SJA',
            'date' => '2026-12-01',
            'type' => 'A320',
            'wo_category' => 'CBMS',
            'ata' => '12',
            'task_card' => 'GEN-INT-12-001-IDN',
            'task_card_description' => 'AIRCRAFT PEST CONTROL A320',
            'description' => 'PEST CONTROL',
        ]);

        WoLog::create([
            'wo_number' => 'WO-2002',
            'aircraft_registration' => 'PK-LSU',
            'date' => '2026-12-02',
            'type' => 'B737',
            'wo_category' => 'CBMS',
            'ata' => '12',
            'task_card' => 'GEN-INT-12-001-IDN',
            'task_card_description' => 'AIRCRAFT PEST CONTROL B737',
            'description' => 'PEST CONTROL',
        ]);

        // Same WO category & job ("POTABLE WATER"), different taskcard + different aircraft type
        WoLog::create([
            'wo_number' => 'WO-2003',
            'aircraft_registration' => 'PK-LUV',
            'date' => '2026-12-03',
            'type' => 'A320',
            'wo_category' => 'OP',
            'ata' => '38',
            'task_card' => 'A320-381000-01-1-SJV-IDN',
            'task_card_description' => 'POTABLE WATER A320',
            'description' => 'DISINFECT POTABLE WATER SYSTEM',
        ]);

        WoLog::create([
            'wo_number' => 'WO-2004',
            'aircraft_registration' => 'PK-LKU',
            'date' => '2026-12-04',
            'type' => 'B737',
            'wo_category' => 'OP',
            'ata' => '38',
            'task_card' => 'B789-38-070-00-01-IDN',
            'task_card_description' => 'POTABLE WATER B737',
            'description' => 'DISINFECT POTABLE WATER SYSTEM',
        ]);

        // Empty WO type falls back to Aircraft master `tipe`
        WoLog::create([
            'wo_number' => 'WO-2005',
            'aircraft_registration' => 'PK-WJY',
            'date' => '2026-12-05',
            'type' => null,
            'wo_category' => 'EO',
            'ata' => '25',
            'task_card' => 'GEN-INT-25-015-IDN',
            'task_card_description' => 'REPLACEMENT LIFEVEST',
            'description' => 'LIFEVEST ATR72',
        ]);

        // Placeholder task_card must be ignored
        WoLog::create([
            'wo_number' => 'WO-2006',
            'aircraft_registration' => 'PK-SJA',
            'date' => '2026-12-06',
            'type' => 'A320',
            'task_card' => '---',
            'description' => 'NO TASKCARD',
        ]);

        $this->assertSame(5, TaskCard::count());
        $this->assertTrue(TaskCard::where('task_card_key', 'GEN-INT-12-001-IDN')->where('aircraft_type_key', 'A320')->exists());
        $this->assertTrue(TaskCard::where('task_card_key', 'GEN-INT-12-001-IDN')->where('aircraft_type_key', 'B737')->exists());
        $this->assertTrue(TaskCard::where('task_card_key', 'A320-381000-01-1-SJV-IDN')->where('aircraft_type_key', 'A320')->exists());
        $this->assertTrue(TaskCard::where('task_card_key', 'B789-38-070-00-01-IDN')->where('aircraft_type_key', 'B737')->exists());
        $this->assertTrue(TaskCard::where('task_card_key', 'GEN-INT-25-015-IDN')->where('aircraft_type_key', 'ATR72')->exists());
    }

    public function test_task_cards_page_renders_filters_crud_attachment_download_sync_and_export(): void
    {
        Storage::fake('public');

        $user = $this->manager();

        // Bulk insert bypassing Eloquent saved event to verify initial mount() / syncFromWo() auto-pull
        DB::table('wo_logs')->insert([
            [
                'wo_number' => 'WO-3001',
                'aircraft_registration' => 'PK-SGA',
                'date' => '2026-12-01',
                'type' => 'A320',
                'operator' => 'IU',
                'wo_category' => 'OP',
                'ata' => '38',
                'task_card' => 'A320-383100-06-1-SJV-IDN',
                'task_card_description' => 'VACUUM TOILET SYSTEM',
                'description' => 'CLEANING VACUUM LINES',
                'man_hour' => 1.00,
                'status' => 'Closed',
                'is_submitted' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'wo_number' => 'WO-3002',
                'aircraft_registration' => 'PK-LZV',
                'date' => '2026-12-02',
                'type' => 'B737',
                'operator' => 'ID',
                'wo_category' => 'AD',
                'ata' => '11',
                'task_card' => 'B737NG-EA-11-430',
                'task_card_description' => 'NO SMOKING PLACARDS INSPECTION',
                'description' => 'AD 1974-08-09 R3',
                'man_hour' => 1.00,
                'status' => 'Closed',
                'is_submitted' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $this->actingAs($user)
            ->get(route('documents.task-cards'))
            ->assertOk()
            ->assertSee('Task Card Library')
            ->assertSee('A320-383100-06-1-SJV-IDN')
            ->assertSee('B737NG-EA-11-430');

        $component = Livewire::actingAs($user)->test(TaskCards::class);

        $component->call('setAircraftTypeFilter', 'B737')
            ->assertSee('B737NG-EA-11-430')
            ->assertDontSee('A320-383100-06-1-SJV-IDN');

        $component->call('resetTaskCardFilters')
            ->set('woCategoryFilter', 'OP')
            ->assertSee('A320-383100-06-1-SJV-IDN')
            ->assertDontSee('B737NG-EA-11-430');

        $component->call('resetTaskCardFilters');

        // Attempt duplicate manual add -> validation error
        $component->call('create')
            ->set('taskCard', 'B737NG-EA-11-430')
            ->set('aircraftType', 'B737')
            ->call('save')
            ->assertHasErrors(['taskCard']);

        // Add manual Task Card for A330 with attached PDF document
        $pdf = UploadedFile::fake()->create('tc-a330.pdf', 120, 'application/pdf');
        $component->set('taskCard', 'A330-250001-01')
            ->set('aircraftType', 'A330')
            ->set('ata', '25')
            ->set('woCategory', 'OP')
            ->set('operator', 'JT')
            ->set('manHour', '1.50')
            ->set('taskCardDescription', 'CABIN SEATBELT CHECK')
            ->set('file', $pdf)
            ->call('save')
            ->assertHasNoErrors()
            ->assertDispatched('notify');

        $created = TaskCard::where('task_card_key', 'A330-250001-01')->where('aircraft_type_key', 'A330')->firstOrFail();
        $this->assertTrue($created->fileExists());

        $this->actingAs($user)
            ->get(route('documents.task-cards.download', $created))
            ->assertOk();

        // Sync button + Detail modal + Excel export
        $existingWoCard = TaskCard::where('task_card_key', 'A320-383100-06-1-SJV-IDN')->firstOrFail();
        $component->call('syncFromWo')
            ->assertDispatched('notify')
            ->call('openDetail', $existingWoCard->id)
            ->assertSee('WO-3001')
            ->call('closeDetail')
            ->call('exportExcel')
            ->assertFileDownloaded();
    }

    public function test_task_card_library_table_filters_skill_normalization_and_export_match_requested_columns(): void
    {
        $user = $this->manager();

        // Auto-captured WO Task Card has null scope and null skill (kept blank when missing)
        WoLog::create([
            'wo_number' => 'WO-4001',
            'aircraft_registration' => 'PK-SGA',
            'date' => '2026-12-01',
            'type' => 'A320',
            'task_card' => 'A320-250000-01-IDN',
            'task_card_description' => 'SEAT COVER REPLACEMENT',
            'description' => 'SEAT COVER',
            'man_hour' => null,
        ]);

        $autoCard = TaskCard::where('task_card_key', 'A320-250000-01-IDN')->firstOrFail();
        $this->assertNull($autoCard->scope);
        $this->assertNull($autoCard->skill);

        // Verify TaskCard::normalizeSkill covers CA, A/P, MECH, MECH, A/P, and placeholders/blanks
        $this->assertSame('CA', TaskCard::normalizeSkill('ca'));
        $this->assertSame('A/P', TaskCard::normalizeSkill('a/p'));
        $this->assertSame('MECH', TaskCard::normalizeSkill('mech'));
        $this->assertSame('MECH, A/P', TaskCard::normalizeSkill('mech, a/p'));
        $this->assertSame('CA, A/P', TaskCard::normalizeSkill('ca, a/p, ca'));
        $this->assertNull(TaskCard::normalizeSkill('-'));
        $this->assertNull(TaskCard::normalizeSkill(''));

        $component = Livewire::actingAs($user)->test(TaskCards::class);

        // Table renders exact 6 column headers
        $component->assertSeeInOrder([
            'TASK CARD',
            'A/C TYPE',
            'TASK CARD DESCRIPTION',
            'SCOPE',
            'EST MAN HOURS',
            'SKILL',
        ]);

        // Create manual cards with scope, est man hours, and skills (plus one blank)
        $component->call('create')
            ->set('taskCard', 'B737-251000-02')
            ->set('aircraftType', 'B737')
            ->set('taskCardDescription', 'GALLEY LATCH REPAIR')
            ->set('scope', 'CABIN')
            ->set('manHour', '1.75')
            ->set('skill', 'mech, a/p')
            ->call('save')
            ->assertHasNoErrors();

        $component->call('create')
            ->set('taskCard', 'ATR72-252000-03')
            ->set('aircraftType', 'ATR72')
            ->set('taskCardDescription', 'CARPET CHECK')
            ->set('scope', 'INTERIOR')
            ->set('manHour', '0.50')
            ->set('skill', 'ca')
            ->call('save')
            ->assertHasNoErrors();

        $b737Card = TaskCard::where('task_card_key', 'B737-251000-02')->firstOrFail();
        $this->assertSame('CABIN', $b737Card->scope);
        $this->assertSame('MECH, A/P', $b737Card->skill);

        // Edit auto-captured card with '-' skill -> remains null (blank)
        $component->call('edit', $autoCard->id)
            ->set('scope', '-')
            ->set('skill', '-')
            ->call('save')
            ->assertHasNoErrors();
        $autoCard->refresh();
        $this->assertNull($autoCard->scope);
        $this->assertNull($autoCard->skill);

        // Filter by scopeFilter and skillFilter (including __EMPTY__)
        $component->set('scopeFilter', 'CABIN')
            ->assertSee('B737-251000-02')
            ->assertDontSee('ATR72-252000-03')
            ->assertDontSee('A320-250000-01-IDN');

        $component->call('resetTaskCardFilters')
            ->set('skillFilter', 'CA')
            ->assertSee('ATR72-252000-03')
            ->assertDontSee('B737-251000-02');

        $component->call('resetTaskCardFilters')
            ->set('skillFilter', '__EMPTY__')
            ->assertSee('A320-250000-01-IDN')
            ->assertDontSee('B737-251000-02')
            ->assertDontSee('ATR72-252000-03');

        // Verify Excel export headings and empty string for missing values
        $export = new TaskCardsExport(collect([$b737Card, $autoCard]));
        $sheet = $export->sheets()[0];
        $this->assertSame(
            ['TASK CARD', 'A/C TYPE', 'TASK CARD DESCRIPTION', 'SCOPE', 'EST MAN HOURS', 'SKILL'],
            $sheet->headings()
        );
        $rows = $sheet->collection()->all();
        $this->assertSame(['B737-251000-02', 'B737', 'GALLEY LATCH REPAIR', 'CABIN', 1.75, 'MECH, A/P'], $rows[0]);
        $this->assertSame(['A320-250000-01-IDN', 'A320', 'SEAT COVER REPLACEMENT', '', '', ''], $rows[1]);
    }

    public function test_task_card_library_supports_full_scroll_and_cumulative_loading(): void
    {
        $user = $this->manager();

        for ($i = 1; $i <= 35; $i++) {
            TaskCard::create([
                'task_card' => sprintf('TC-SCROLL-%02d', $i),
                'aircraft_type' => 'A320',
                'task_card_description' => sprintf('DESCRIPTION %02d', $i),
                'source' => 'manual',
            ]);
        }

        $component = Livewire::actingAs($user)
            ->test(TaskCards::class)
            ->assertSeeHtml('tc-table-wrap')
            ->assertSeeHtml('max-height:none !important;')
            ->assertSeeHtml('overflow-y:visible !important;')
            ->assertSeeHtml('tc-top-scroll')
            ->assertSeeHtml('data-cbm-scroll-sentinel');

        $component
            ->assertSee('TC-SCROLL-01')
            ->assertDontSee('TC-SCROLL-35')
            ->call('nextPage')
            ->assertSee('TC-SCROLL-01')
            ->assertSee('TC-SCROLL-35');
    }

    public function test_strictly_keeps_one_task_card_per_aircraft_family_and_deduplicates_variants(): void
    {
        Storage::fake('public');
        $user = $this->manager();

        // Family normalization checks
        $this->assertSame('B737', TaskCard::normalizeAircraftType('B737-800'));
        $this->assertSame('B737', TaskCard::normalizeAircraftType('B737-800NG'));
        $this->assertSame('B737', TaskCard::normalizeAircraftType('B739ER'));
        $this->assertSame('B737', TaskCard::normalizeAircraftType('B737-MAX 8'));
        $this->assertSame('B737', TaskCard::normalizeAircraftType('B738'));
        $this->assertSame('A320', TaskCard::normalizeAircraftType('A320 NEO'));
        $this->assertSame('A330', TaskCard::normalizeAircraftType('A330-900NEO'));
        $this->assertSame('ATR72', TaskCard::normalizeAircraftType('ATR 72-600'));

        // Multiple WO Fumigation records for B737 variants + different codes -> strictly 1 B737 card
        WoLog::create([
            'wo_number' => 'WO-FUM-1',
            'aircraft_registration' => 'PK-LKA',
            'date' => '2026-12-01',
            'type' => 'B737-800',
            'task_card' => 'B737-FUM-001',
            'task_card_description' => 'AIRCRAFT FUMIGATION FOR B737-800',
            'description' => 'FUMIGATION',
        ]);
        WoLog::create([
            'wo_number' => 'WO-FUM-2',
            'aircraft_registration' => 'PK-LKB',
            'date' => '2026-12-02',
            'type' => 'B739ER',
            'task_card' => 'B737-FUM-001',
            'task_card_description' => 'AIRCRAFT FUMIGATION FOR B739ER',
            'description' => 'FUMIGATION',
        ]);
        WoLog::create([
            'wo_number' => 'WO-FUM-3',
            'aircraft_registration' => 'PK-LKC',
            'date' => '2026-12-03',
            'type' => 'B737-MAX 8',
            'task_card' => 'B737-FUM-ALT-002',
            'task_card_description' => 'AIRCRAFT FUMIGATION FOR B737 MAX',
            'description' => 'FUMIGATION',
        ]);

        // Different aircraft families (A320 & ATR72) each keep 1 card
        WoLog::create([
            'wo_number' => 'WO-FUM-4',
            'aircraft_registration' => 'PK-SGA',
            'date' => '2026-12-04',
            'type' => 'A320 NEO',
            'task_card' => 'A320-FUM-001',
            'task_card_description' => 'AIRCRAFT FUMIGATION FOR A320',
            'description' => 'FUMIGATION',
        ]);
        WoLog::create([
            'wo_number' => 'WO-FUM-5',
            'aircraft_registration' => 'PK-WGA',
            'date' => '2026-12-05',
            'type' => 'ATR 72-600',
            'task_card' => 'ATR72-FUM-001',
            'task_card_description' => 'AIRCRAFT FUMIGATION FOR ATR72',
            'description' => 'FUMIGATION',
        ]);

        $this->assertSame(3, TaskCard::count());
        $this->assertSame(1, TaskCard::where('aircraft_type_key', 'B737')->count());
        $this->assertSame(1, TaskCard::where('aircraft_type_key', 'A320')->count());
        $this->assertSame(1, TaskCard::where('aircraft_type_key', 'ATR72')->count());

        // Manual duplicate via Livewire with different code for same B737 fumigation task is blocked
        Livewire::actingAs($user)
            ->test(TaskCards::class)
            ->call('create')
            ->set('taskCard', 'B737-FUM-DUP-999')
            ->set('aircraftType', 'B737-800NG')
            ->set('taskCardDescription', 'AIRCRAFT FUMIGATION FOR B737')
            ->call('save')
            ->assertHasErrors(['taskCard']);

        $this->assertSame(3, TaskCard::count());

        // Legacy duplicate cleanup preserves uploaded file when consolidating
        $oldNoFile = TaskCard::where('aircraft_type_key', 'B737')->firstOrFail();
        $dupWithFile = new TaskCard([
            'task_card' => 'B737-FUM-LEGACY-DUP',
            'task_card_key' => 'B737-FUM-LEGACY-DUP',
            'aircraft_type' => 'B737',
            'aircraft_type_key' => 'B737',
            'task_card_description' => 'AIRCRAFT FUMIGATION',
            'file_path' => 'task-cards/legacy-b737.pdf',
            'file_extension' => 'pdf',
            'file_size' => '512 KB',
            'source' => 'manual',
        ]);
        $dupWithFile->saveQuietly();

        $deleted = app(TaskCardSyncService::class)->deduplicateExisting();
        $this->assertSame(1, $deleted);
        $this->assertSame(1, TaskCard::where('aircraft_type_key', 'B737')->count());
        $kept = TaskCard::where('aircraft_type_key', 'B737')->firstOrFail();
        $this->assertSame('task-cards/legacy-b737.pdf', $kept->file_path);
        $this->assertSame($oldNoFile->id !== $kept->id, true);
    }
}

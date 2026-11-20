<?php

namespace Tests\Feature;

use App\Livewire\Modules\Ppo\Index;
use App\Models\Aircraft;
use App\Models\Airport;
use App\Models\PpoSchedule;
use App\Models\ToolEquipment;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\RegistryPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class PpoScheduleTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Airport $cgk;

    private Airport $sub;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RegistryPermissionSeeder::class);

        $this->cgk = Airport::create([
            'kode' => 'CGK',
            'nama' => 'Soekarno-Hatta',
            'kota' => 'Jakarta',
            'timezone' => 'Asia/Jakarta',
            'hub' => 'HUB-1',
        ]);

        $this->sub = Airport::create([
            'kode' => 'SUB',
            'nama' => 'Juanda',
            'kota' => 'Surabaya',
            'timezone' => 'Asia/Jakarta',
            'hub' => 'HUB-2',
        ]);

        $this->user = User::factory()->create([
            'name' => 'Painting Coordinator',
            'is_default_password' => false,
            'status' => 'active',
        ]);
        $this->user->assignRole('Super Admin');

        // Create aircraft fleet for testing
        Aircraft::create([
            'registration' => 'PK-LRA',
            'maskapai' => 'Lion Air',
            'tipe' => 'B737-800',
            'is_active' => true,
        ]);

        Aircraft::create([
            'registration' => 'PK-GLA',
            'maskapai' => 'Batik Air',
            'tipe' => 'A320-200',
            'is_active' => true,
        ]);
    }

    public function test_ppo_page_renders_successfully(): void
    {
        $this->actingAs($this->user);

        Livewire::test(Index::class)
            ->assertStatus(200)
            ->assertSee('Paint Peel Off (PPO)')
            ->assertSee('CGK')
            ->assertSee('SUB')
            ->assertSee('Pool Pesawat Siap Dijadwalkan');
    }

    public function test_week_navigation_cycles_dates_correctly(): void
    {
        $this->actingAs($this->user);

        $test = Livewire::test(Index::class);
        $initialWeekStart = $test->get('weekStart');

        $test->call('nextWeek');
        $expectedNext = Carbon::parse($initialWeekStart)->addWeek()->startOfWeek(Carbon::MONDAY)->toDateString();
        $this->assertEquals($expectedNext, $test->get('weekStart'));

        $test->call('prevWeek');
        $this->assertEquals($initialWeekStart, $test->get('weekStart'));

        $test->call('todayWeek');
        $this->assertEquals(Carbon::now()->startOfWeek(Carbon::MONDAY)->toDateString(), $test->get('weekStart'));
    }

    public function test_schedule_from_pool_creates_record_at_valid_station(): void
    {
        $this->actingAs($this->user);

        $targetDate = now()->startOfWeek()->toDateString();

        Livewire::test(Index::class)
            ->call('scheduleFromPool', 'PK-LRA', $targetDate, 'CGK')
            ->assertDispatched('notify');

        $this->assertDatabaseHas('ppo_schedules', [
            'ac_reg' => 'PK-LRA',
            'station' => 'CGK',
            'status' => PpoSchedule::STATUS_PLANNED,
        ]);

        $saved = PpoSchedule::where('ac_reg', 'PK-LRA')->firstOrFail();
        $this->assertEquals($targetDate, $saved->plan_date->toDateString());
    }

    public function test_schedule_from_pool_rejects_station_other_than_cgk_and_sub(): void
    {
        $this->actingAs($this->user);

        $targetDate = now()->startOfWeek()->toDateString();

        Livewire::test(Index::class)
            ->call('scheduleFromPool', 'PK-LRA', $targetDate, 'DPS')
            ->assertDispatched('notify');

        $this->assertDatabaseMissing('ppo_schedules', [
            'ac_reg' => 'PK-LRA',
            'station' => 'DPS',
        ]);
    }

    public function test_move_schedule_updates_station_and_date(): void
    {
        $this->actingAs($this->user);

        $schedule = PpoSchedule::create([
            'ac_reg' => 'PK-GLA',
            'operator' => 'Batik Air',
            'ac_type' => 'A320-200',
            'station' => 'CGK',
            'plan_date' => now()->startOfWeek()->toDateString(),
            'year' => (int) now()->format('Y'),
            'quarter' => (int) ceil(now()->month / 3),
            'week_number' => (int) now()->isoWeek(),
            'slot' => 'D1',
            'status' => PpoSchedule::STATUS_PLANNED,
            'work_scope' => 'Leading Edge & Radome',
            'component_area' => PpoSchedule::AREA_RADOME,
            'severity' => 'Medium',
            'manpower_count' => 3,
            'created_by' => $this->user->id,
        ]);

        $newDate = now()->startOfWeek()->addDays(2)->toDateString();

        Livewire::test(Index::class)
            ->call('moveSchedule', $schedule->id, $newDate, 'SUB')
            ->assertDispatched('notify');

        $schedule->refresh();
        $this->assertEquals('SUB', $schedule->station);
        $this->assertEquals($newDate, $schedule->plan_date->format('Y-m-d'));
    }

    public function test_move_schedule_rejects_invalid_station(): void
    {
        $this->actingAs($this->user);

        $schedule = PpoSchedule::create([
            'ac_reg' => 'PK-GLA',
            'operator' => 'Batik Air',
            'ac_type' => 'A320-200',
            'station' => 'CGK',
            'plan_date' => now()->startOfWeek()->toDateString(),
            'year' => (int) now()->format('Y'),
            'quarter' => (int) ceil(now()->month / 3),
            'week_number' => (int) now()->isoWeek(),
            'slot' => 'D1',
            'status' => PpoSchedule::STATUS_PLANNED,
            'work_scope' => 'Full Engine Cowling',
            'component_area' => PpoSchedule::AREA_ENGINE_COWLING,
            'severity' => 'Minor',
            'manpower_count' => 2,
            'created_by' => $this->user->id,
        ]);

        Livewire::test(Index::class)
            ->call('moveSchedule', $schedule->id, now()->toDateString(), 'BTH')
            ->assertDispatched('notify');

        $schedule->refresh();
        $this->assertEquals('CGK', $schedule->station);
    }

    public function test_quick_status_update_marks_completed_and_sets_timestamp(): void
    {
        $this->actingAs($this->user);

        $schedule = PpoSchedule::create([
            'ac_reg' => 'PK-GLA',
            'operator' => 'Batik Air',
            'ac_type' => 'A320-200',
            'station' => 'CGK',
            'plan_date' => now()->toDateString(),
            'year' => (int) now()->format('Y'),
            'quarter' => (int) ceil(now()->month / 3),
            'week_number' => (int) now()->isoWeek(),
            'slot' => 'D1',
            'status' => PpoSchedule::STATUS_IN_PROGRESS,
            'work_scope' => 'Wing Tip Repaint',
            'component_area' => PpoSchedule::AREA_WING_TIP,
            'severity' => 'Major',
            'manpower_count' => 4,
            'created_by' => $this->user->id,
        ]);

        Livewire::test(Index::class)
            ->call('updateStatus', $schedule->id, PpoSchedule::STATUS_COMPLETED)
            ->assertDispatched('notify');

        $schedule->refresh();
        $this->assertEquals(PpoSchedule::STATUS_COMPLETED, $schedule->status);
        $this->assertNotNull($schedule->completed_at);
    }

    public function test_quarterly_tab_computes_metrics_and_capacities(): void
    {
        $this->actingAs($this->user);

        $currentYear = (int) now()->format('Y');
        $currentQuarter = (int) ceil(now()->month / 3);

        // Seed 1 completed in CGK and 1 planned in SUB
        PpoSchedule::create([
            'ac_reg' => 'PK-QU1',
            'operator' => 'Lion Air',
            'ac_type' => 'B737-800',
            'station' => 'CGK',
            'plan_date' => now()->toDateString(),
            'year' => $currentYear,
            'quarter' => $currentQuarter,
            'week_number' => (int) now()->isoWeek(),
            'slot' => 'D1',
            'status' => PpoSchedule::STATUS_COMPLETED,
            'completed_at' => now(),
            'work_scope' => 'Touch Up',
            'component_area' => PpoSchedule::AREA_RADOME,
            'created_by' => $this->user->id,
        ]);

        PpoSchedule::create([
            'ac_reg' => 'PK-QU2',
            'operator' => 'Batik Air',
            'ac_type' => 'A320-200',
            'station' => 'SUB',
            'plan_date' => now()->toDateString(),
            'year' => $currentYear,
            'quarter' => $currentQuarter,
            'week_number' => (int) now()->isoWeek(),
            'slot' => 'D1',
            'status' => PpoSchedule::STATUS_PLANNED,
            'work_scope' => 'Nose Cone',
            'component_area' => PpoSchedule::AREA_RADOME,
            'created_by' => $this->user->id,
        ]);

        Livewire::test(Index::class)
            ->set('activeTab', 'quarterly')
            ->set('quarterYear', $currentYear)
            ->set('quarter', $currentQuarter)
            ->assertSee('Kapasitas Painting')
            ->assertSee('CGK - Jakarta Cengkareng')
            ->assertSee('SUB - Surabaya Juanda');
    }

    public function test_modal_save_creates_and_updates_schedule(): void
    {
        $this->actingAs($this->user);

        $planDate = now()->toDateString();

        $component = Livewire::test(Index::class)
            ->call('openScheduleModal', null, $planDate, 'CGK')
            ->set('m_acreg', 'PK-LRA')
            ->set('m_station', 'CGK')
            ->set('m_date', $planDate)
            ->set('m_slot', 'Night Transit')
            ->set('m_scope', 'Tail Logo Refresh')
            ->set('m_component_area', PpoSchedule::AREA_VERTICAL_STABILIZER)
            ->set('m_severity', 'Minor')
            ->set('m_manpower', 3)
            ->set('m_status', PpoSchedule::STATUS_PLANNED)
            ->call('saveSchedule')
            ->assertDispatched('notify');

        $this->assertDatabaseHas('ppo_schedules', [
            'ac_reg' => 'PK-LRA',
            'station' => 'CGK',
            'work_scope' => 'Tail Logo Refresh',
            'component_area' => PpoSchedule::AREA_VERTICAL_STABILIZER,
        ]);

        $created = PpoSchedule::where('ac_reg', 'PK-LRA')->where('work_scope', 'Tail Logo Refresh')->firstOrFail();

        // Edit
        $component->call('openScheduleModal', $created->id)
            ->set('m_scope', 'Updated Work Scope')
            ->call('saveSchedule')
            ->assertDispatched('notify');

        $created->refresh();
        $this->assertEquals('Updated Work Scope', $created->work_scope);

        // Delete
        $component->call('deleteSchedule', $created->id)
            ->assertDispatched('notify');

        $this->assertDatabaseMissing('ppo_schedules', [
            'id' => $created->id,
        ]);
    }

    public function test_ground_time_and_curing_time_validation(): void
    {
        $this->actingAs($this->user);

        $planDate = now()->toDateString();

        // 1. Safe curing time (Ground Time 8h >= Curing Time 4h)
        Livewire::test(Index::class)
            ->call('openScheduleModal', null, $planDate, 'CGK')
            ->set('m_acreg', 'PK-LRA')
            ->set('m_station', 'CGK')
            ->set('m_date', $planDate)
            ->set('m_scope', 'Leading Edge Touch-up')
            ->set('m_component_area', PpoSchedule::AREA_LEADING_EDGE)
            ->set('m_ground_time', 8.0)
            ->set('m_curing_time', 4.0)
            ->assertSee('Curing Time Aman')
            ->call('saveSchedule')
            ->assertDispatched('notify');

        $safe = PpoSchedule::where('ac_reg', 'PK-LRA')->where('work_scope', 'Leading Edge Touch-up')->firstOrFail();
        $this->assertEquals('SUFFICIENT', $safe->ground_time_status);
        $this->assertTrue($safe->isCuringSafe());

        // 2. Insufficient ground time warning (Ground Time 2h < Curing Time 5h)
        Livewire::test(Index::class)
            ->call('openScheduleModal', null, $planDate, 'SUB')
            ->set('m_acreg', 'PK-GLA')
            ->set('m_station', 'SUB')
            ->set('m_date', $planDate)
            ->set('m_scope', 'Quick Radome Patch')
            ->set('m_component_area', PpoSchedule::AREA_RADOME)
            ->set('m_ground_time', 2.0)
            ->set('m_curing_time', 5.0)
            ->assertSee('Peringatan Risiko Curing')
            ->call('saveSchedule')
            ->assertDispatched('notify');

        $risk = PpoSchedule::where('ac_reg', 'PK-GLA')->where('work_scope', 'Quick Radome Patch')->firstOrFail();
        $this->assertEquals('INSUFFICIENT', $risk->ground_time_status);
        $this->assertFalse($risk->isCuringSafe());
    }

    public function test_dynamic_capacity_target_modal_saves_and_updates_dashboard(): void
    {
        $this->actingAs($this->user);

        $currentYear = (int) now()->format('Y');
        $currentQuarter = (int) ceil(now()->month / 3);

        Livewire::test(Index::class)
            ->set('activeTab', 'quarterly')
            ->set('quarterYear', $currentYear)
            ->set('quarter', $currentQuarter)
            ->call('openCapacityModal')
            ->assertSet('showCapacityModal', true)
            ->set('inputCapacityCgk', 32)
            ->set('inputCapacitySub', 26)
            ->set('capacityNotes', 'Target revisi manajer painting Q'.$currentQuarter)
            ->call('saveQuarterCapacity')
            ->assertDispatched('notify')
            ->assertSet('showCapacityModal', false);

        $this->assertDatabaseHas('ppo_capacity_targets', [
            'year' => $currentYear,
            'quarter' => $currentQuarter,
            'station' => 'CGK',
            'target_capacity' => 32,
        ]);

        $this->assertDatabaseHas('ppo_capacity_targets', [
            'year' => $currentYear,
            'quarter' => $currentQuarter,
            'station' => 'SUB',
            'target_capacity' => 26,
        ]);
    }

    public function test_photo_upload_saves_before_and_after_images(): void
    {
        Storage::fake('public');
        $this->actingAs($this->user);

        $planDate = now()->toDateString();
        $fileBefore = UploadedFile::fake()->image('peel_before.jpg');
        $fileAfter = UploadedFile::fake()->image('touchup_after.jpg');

        Livewire::test(Index::class)
            ->call('openScheduleModal', null, $planDate, 'CGK')
            ->set('m_acreg', 'PK-LRA')
            ->set('m_station', 'CGK')
            ->set('m_date', $planDate)
            ->set('m_scope', 'Engine Cowl Paint Touch-up')
            ->set('m_component_area', PpoSchedule::AREA_ENGINE_COWLING)
            ->set('photo_before_upload', $fileBefore)
            ->set('photo_after_upload', $fileAfter)
            ->call('saveSchedule')
            ->assertDispatched('notify');

        $schedule = PpoSchedule::where('ac_reg', 'PK-LRA')->where('work_scope', 'Engine Cowl Paint Touch-up')->firstOrFail();
        $this->assertNotNull($schedule->photo_before);
        $this->assertNotNull($schedule->photo_after);

        Storage::disk('public')->assertExists($schedule->photo_before);
        Storage::disk('public')->assertExists($schedule->photo_after);

        // Test view photo modal
        Livewire::test(Index::class)
            ->call('viewPhoto', $schedule->photoBeforeUrl(), 'Foto Before: PK-LRA')
            ->assertSet('showPhotoModal', true)
            ->assertSet('photoModalUrl', $schedule->photoBeforeUrl())
            ->call('closePhotoModal')
            ->assertSet('showPhotoModal', false);
    }

    public function test_component_defect_breakdown_and_painting_materials(): void
    {
        $this->actingAs($this->user);

        $currentYear = (int) now()->format('Y');
        $currentQuarter = (int) ceil(now()->month / 3);

        // Seed a painting tool equipment
        ToolEquipment::create([
            'nama' => 'Aviation Spray Gun Touch-up Kit',
            'serial_number' => 'SG-CGK-TEST',
            'type' => ToolEquipment::TYPE_NON_CONSUMABLE,
            'item_kind' => ToolEquipment::KIND_EQUIPMENT,
            'division' => 'CBM',
            'category' => 'Painting & Surface Preparation',
            'stok' => 5,
            'unit' => 'SET',
            'min_stock' => 2,
            'kondisi' => ToolEquipment::KONDISI_SERVICEABLE,
            'airport_id' => $this->cgk->id,
        ]);

        // Seed defect schedules
        PpoSchedule::create([
            'ac_reg' => 'PK-LRA',
            'operator' => 'Lion Air',
            'station' => 'CGK',
            'plan_date' => now()->toDateString(),
            'year' => $currentYear,
            'quarter' => $currentQuarter,
            'week_number' => (int) now()->isoWeek(),
            'slot' => 'D1',
            'status' => PpoSchedule::STATUS_COMPLETED,
            'work_scope' => 'Radome erosion boot peeling',
            'component_area' => PpoSchedule::AREA_RADOME,
            'created_by' => $this->user->id,
        ]);

        Livewire::test(Index::class)
            ->assertSee('Kesiapan Material &amp; Kit Painting', false)
            ->set('activeTab', 'quarterly')
            ->assertSee('Distribusi Area Kerusakan Cat')
            ->assertSee('Radome');
    }
}

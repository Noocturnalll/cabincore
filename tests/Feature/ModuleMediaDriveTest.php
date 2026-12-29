<?php

namespace Tests\Feature;

use App\Helpers\RoleHelper;
use App\Models\SelfAudit;
use App\Models\SelfAuditDefect;
use App\Models\User;
use App\Services\Cloud\GoogleDriveStorageService;
use App\Services\Cloud\ModuleMediaDriveService;
use Database\Seeders\RegistryPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Mockery;
use Tests\TestCase;

class ModuleMediaDriveTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::fake('public');
        $this->seed(RegistryPermissionSeeder::class);
    }

    public function test_falls_back_to_public_disk_when_drive_is_unconfigured(): void
    {
        $mockDrive = Mockery::mock(GoogleDriveStorageService::class);
        $mockDrive->shouldReceive('isConfigured')->andReturn(false);
        $this->app->instance(GoogleDriveStorageService::class, $mockDrive);

        $service = app(ModuleMediaDriveService::class);
        $file = UploadedFile::fake()->image('defect.jpg', 400, 300);

        $path = $service->store($file, 'ict-finding-photos', 'ict-finding-photos', true);

        $this->assertFalse($service->isDrivePath($path));
        Storage::disk('public')->assertExists($path);
        $this->assertSame(Storage::disk('public')->url($path), ModuleMediaDriveService::url($path));
    }

    public function test_uploads_caches_serves_via_proxy_and_deletes_drive_media(): void
    {
        $fakeDriveId = '1AbCdEfGhIjKlMnOpQrStUvWx';

        $mockDrive = Mockery::mock(GoogleDriveStorageService::class);
        $mockDrive->shouldReceive('isConfigured')->andReturn(true);
        $mockDrive->shouldReceive('upload')
            ->once()
            ->withArgs(fn (string $bytes, string $name, string $folder, ?int $acc, ?string $mime): bool => $bytes !== '' && str_ends_with($name, '.jpg') && $folder === 'ict-finding-photos' && $mime === 'image/jpeg')
            ->andReturn($fakeDriveId);
        $mockDrive->shouldReceive('delete')->once()->with($fakeDriveId);
        $this->app->instance(GoogleDriveStorageService::class, $mockDrive);

        $service = app(ModuleMediaDriveService::class);
        $file = UploadedFile::fake()->image('finding.jpg', 800, 600);

        $stored = $service->store($file, 'ict-finding-photos', 'ict-finding-photos', true);

        $this->assertSame('gdrive:'.$fakeDriveId, $stored);
        $this->assertSame(route('media.drive', ['driveId' => $fakeDriveId]), ModuleMediaDriveService::url($stored));
        Storage::disk('local')->assertExists('drive-media-cache/'.$fakeDriveId);

        // Guest redirected to login
        $this->get(route('media.drive', ['driveId' => $fakeDriveId]))->assertRedirect('/login');

        // Authenticated user receives proxied image with nosniff
        $user = User::factory()->create(['is_default_password' => false, 'status' => 'active']);
        $this->actingAs($user)
            ->get(route('media.drive', ['driveId' => $fakeDriveId]))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/jpeg')
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        // Invalid key returns 404
        $this->actingAs($user)->get('/media/drive/bad!id')->assertNotFound();

        // Delete removes local cache & triggers Drive delete
        $service->delete($stored);
        Storage::disk('local')->assertMissing('drive-media-cache/'.$fakeDriveId);
    }

    public function test_pdf_attachment_skips_image_optimization_and_preserves_pdf_mime(): void
    {
        $fakeDriveId = '1PdfCertificateDriveId12345';

        $mockDrive = Mockery::mock(GoogleDriveStorageService::class);
        $mockDrive->shouldReceive('isConfigured')->andReturn(true);
        $mockDrive->shouldReceive('upload')
            ->once()
            ->withArgs(fn (string $bytes, string $name, string $folder, ?int $acc, ?string $mime): bool => str_ends_with($name, '.pdf') && $folder === 'training-certificates' && $mime === 'application/pdf')
            ->andReturn($fakeDriveId);
        $this->app->instance(GoogleDriveStorageService::class, $mockDrive);

        $service = app(ModuleMediaDriveService::class);
        $pdf = UploadedFile::fake()->create('cert.pdf', 50, 'application/pdf');

        $stored = $service->store($pdf, 'training-certificates', 'training_certificates', false);

        $this->assertSame('gdrive:'.$fakeDriveId, $stored);
    }

    public function test_self_audit_defect_photo_controller_serves_drive_photo_with_station_scope(): void
    {
        $fakeDriveId = '1SelfAuditDefectPhotoId99';
        $jpegBytes = (string) UploadedFile::fake()->image('sa.jpg', 200, 150)->get();

        $mockDrive = Mockery::mock(GoogleDriveStorageService::class);
        $mockDrive->shouldReceive('isConfigured')->andReturn(true);
        $mockDrive->shouldReceive('download')->once()->with($fakeDriveId)->andReturn($jpegBytes);
        $this->app->instance(GoogleDriveStorageService::class, $mockDrive);

        $audit = SelfAudit::create([
            'no_rec' => 'SA-DRIVE-01',
            'audit_type' => SelfAudit::TYPE_AIRCRAFT,
            'schedule_type' => 'ROUTINE',
            'plan_date' => '2026-10-15',
            'ac_reg' => 'PK-DRV',
            'station' => 'CGK',
            'inspector_name' => 'Inspector A',
        ]);

        $defect = SelfAuditDefect::create([
            'self_audit_id' => $audit->id,
            'no_finding' => 'SA-F-01',
            'defect_description' => 'Seat latch loose',
            'photo_path' => 'gdrive:'.$fakeDriveId,
            'status' => 'Open',
        ]);

        $subUser = User::factory()->create([
            'is_default_password' => false,
            'status' => 'active',
            'station' => 'SUB',
            'sta_scope_mode' => 'custom_stas',
            'allowed_stations' => ['SUB'],
        ]);
        $subUser->assignRole(RoleHelper::PIC_CBM);
        $subUser->givePermissionTo('module.self_audit.view');

        $this->actingAs($subUser)
            ->get(route('modules.inspection.self-audit.defect-photo', ['defect' => $defect->id, 'type' => 'open']))
            ->assertForbidden();

        $admin = User::factory()->create(['is_default_password' => false, 'status' => 'active']);
        $admin->assignRole(RoleHelper::SUPER_ADMIN);

        $this->actingAs($admin)
            ->get(route('modules.inspection.self-audit.defect-photo', ['defect' => $defect->id, 'type' => 'open']))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/jpeg')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
    }
}

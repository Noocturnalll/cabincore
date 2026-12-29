<?php

namespace Tests\Feature;

use App\Helpers\RoleHelper;
use App\Livewire\Modules\Inspection\AcSurveillance;
use App\Models\AcscDefect;
use App\Models\AcscInspection;
use App\Models\Division;
use App\Models\EvidenceSubmission;
use App\Models\NsrdiLog;
use App\Models\User;
use App\Services\Acsc\AcscDefectAttachmentService;
use App\Services\Acsc\AcscDefectPhotoService;
use App\Services\Acsc\AcscInspectionService;
use App\Services\Cloud\GoogleDriveStorageService;
use Database\Seeders\RegistryPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Mockery\MockInterface;
use RuntimeException;
use Tests\TestCase;

class AcscDefectPhotoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');
    }

    private function getManagerUser(): User
    {
        $this->seed(RegistryPermissionSeeder::class);

        $user = User::factory()->create([
            'is_default_password' => false,
            'status' => 'active',
            'division_id' => Division::firstOrCreate(['name' => 'Cabin'])->id,
        ]);
        $user->assignRole(RoleHelper::MANAGER);

        return $user;
    }

    /**
     * @return array{id: string, drive_id: null, size: int}
     */
    private function storePhoto(): array
    {
        return app(AcscDefectPhotoService::class)->store(UploadedFile::fake()->image('defect.jpg', 3000, 2000));
    }

    /**
     * @param  array<int, array<string, mixed>>  $photos
     */
    private function createInspectionWithDefect(array $photos, string $noDoc = 'NLA075509'): AcscInspection
    {
        $inspection = AcscInspection::create([
            'ac_reg' => 'PK-LQP',
            'operator' => 'LION AIR',
            'date' => '2026-11-01',
            'score_total' => 90,
            'grade' => 'A',
            'area_scores' => ['CABIN' => 90.0],
        ]);
        $inspection->defects()->create([
            'area' => 'CABIN',
            'doc_type' => 'NSRDI',
            'no_doc' => $noDoc,
            'description' => 'SEAT TORN',
            'photos' => $photos,
        ]);

        return $inspection;
    }

    /**
     * @param  array<int, array<string, mixed>>  $photos
     * @return array<string, mixed>
     */
    private function savePayload(array $photos): array
    {
        return [
            'acReg' => 'PK-LQP',
            'date' => '2026-11-01',
            'items' => [['area' => 'CABIN', 'item' => 'SEAT', 'func' => 5, 'appearance' => 5]],
            'defects' => [['area' => 'CABIN', 'docType' => 'NSRDI', 'noDoc' => 'NLA075509', 'description' => 'SEAT TORN', 'photos' => $photos]],
        ];
    }

    public function test_store_shrinks_photo_and_keeps_full_and_print_copies(): void
    {
        $photo = $this->storePhoto();
        $service = app(AcscDefectPhotoService::class);

        Storage::disk('local')->assertExists($service->fullPath($photo['id']));
        Storage::disk('local')->assertExists($service->printPath($photo['id']));

        [$fullWidth] = getimagesizefromstring(Storage::disk('local')->get($service->fullPath($photo['id'])));
        [$printWidth] = getimagesizefromstring(Storage::disk('local')->get($service->printPath($photo['id'])));
        $this->assertSame(1600, $fullWidth);
        $this->assertSame(900, $printWidth);
    }

    public function test_form_upload_adds_photos_and_stops_at_the_limit(): void
    {
        Livewire::actingAs($this->getManagerUser())
            ->test(AcSurveillance::class)
            ->call('addDefect')
            ->set('photoUploads.1', [
                UploadedFile::fake()->image('1.jpg'),
                UploadedFile::fake()->image('2.jpg'),
                UploadedFile::fake()->image('3.jpg'),
                UploadedFile::fake()->image('4.jpg'),
            ])
            ->assertCount('defects.0.photos', 3)
            ->assertDispatched('swal:modal');
    }

    public function test_form_upload_rejects_non_image_files(): void
    {
        Livewire::actingAs($this->getManagerUser())
            ->test(AcSurveillance::class)
            ->call('addDefect')
            ->set('photoUploads.1', [UploadedFile::fake()->create('report.pdf', 100, 'application/pdf')])
            ->assertCount('defects.0.photos', 0)
            ->assertDispatched('swal:modal');
    }

    public function test_photos_survive_editing_and_removed_photos_are_deleted(): void
    {
        $service = app(AcscInspectionService::class);
        $photoService = app(AcscDefectPhotoService::class);
        $kept = $this->storePhoto();
        $removed = $this->storePhoto();

        $saved = $service->saveInspection($this->savePayload([$kept, $removed]));
        AcscDefect::where('inspection_id', $saved->id)->first()->update([
            'photos' => [[...$kept, 'drive_id' => 'drive-kept'], $removed],
        ]);

        $service->saveInspection($this->savePayload([$kept]), $saved->id);

        $photos = AcscDefect::where('inspection_id', $saved->id)->first()->photos;
        $this->assertCount(1, $photos);
        $this->assertSame($kept['id'], $photos[0]['id']);
        $this->assertSame('drive-kept', $photos[0]['drive_id']);
        Storage::disk('local')->assertExists($photoService->printPath($kept['id']));
        Storage::disk('local')->assertMissing($photoService->printPath($removed['id']));
    }

    public function test_save_ignores_photo_ids_that_do_not_exist(): void
    {
        $saved = app(AcscInspectionService::class)->saveInspection($this->savePayload([['id' => '../../secret', 'drive_id' => 'x']]));

        $this->assertSame([], AcscDefect::where('inspection_id', $saved->id)->first()->photos);
    }

    public function test_deleting_inspection_deletes_its_photos(): void
    {
        $service = app(AcscInspectionService::class);
        $photo = $this->storePhoto();
        $saved = $service->saveInspection($this->savePayload([$photo]));

        $service->deleteInspection($saved->id);

        Storage::disk('local')->assertMissing(app(AcscDefectPhotoService::class)->printPath($photo['id']));
    }

    public function test_pdf_shows_status_without_station_and_photo_attachment(): void
    {
        $user = $this->getManagerUser();
        $photo = $this->storePhoto();
        $inspection = $this->createInspectionWithDefect([$photo]);
        NsrdiLog::forceCreate(['nsrdi_number' => 'NLA075509', 'aircraft_registration' => 'PK-LQP', 'status' => 'Closed', 'act_station' => 'CGK']);
        Storage::disk('public')->put('evidence/NSRDI/NLA075509/after.jpg', 'image');
        EvidenceSubmission::create([
            'doc_type' => 'NSRDI',
            'doc_no' => 'NLA075509',
            'filename' => 'after.jpg',
            'mime_type' => 'image/jpeg',
            'local_path' => 'evidence/NSRDI/NLA075509/after.jpg',
        ]);

        $response = $this->actingAs($user)->get(route('modules.inspection.acsc.pdf', $inspection->id));

        $response->assertStatus(200);
        $response->assertSee('CLOSED');
        $response->assertDontSee('CLOSED @');
        $response->assertSee('Lampiran Foto Temuan');
        $response->assertSee(route('modules.inspection.acsc.photo', $photo['id']));
        $response->assertSee('Foto Defect');
        $response->assertSee('Foto Evidence');
        $response->assertSee('after.jpg');
    }

    public function test_detail_shows_photo_and_evidence_links_with_drive_link(): void
    {
        $user = $this->getManagerUser();
        $photo = [...$this->storePhoto(), 'drive_id' => 'drive-abc'];
        $inspection = $this->createInspectionWithDefect([$photo]);
        Storage::disk('public')->put('evidence/NSRDI/NLA075509/after.jpg', 'image');
        EvidenceSubmission::create([
            'doc_type' => 'NSRDI',
            'doc_no' => 'NLA075509',
            'filename' => 'after.jpg',
            'mime_type' => 'image/jpeg',
            'local_path' => 'evidence/NSRDI/NLA075509/after.jpg',
        ]);

        Livewire::actingAs($user)
            ->test(AcSurveillance::class)
            ->call('openDetail', $inspection->id)
            ->assertSee('Foto Defect 1')
            ->assertSee('Foto Evidence 1')
            ->assertSee('Buka di Google Drive')
            ->assertSee('drive-abc', false)
            ->assertSee($photo['id'], false)
            ->assertSee('after.jpg', false);
    }

    public function test_detail_without_photos_says_no_photo_yet(): void
    {
        $inspection = $this->createInspectionWithDefect([]);

        Livewire::actingAs($this->getManagerUser())
            ->test(AcSurveillance::class)
            ->call('openDetail', $inspection->id)
            ->assertSee('Belum ada foto')
            ->assertDontSee('Foto Defect 1');
    }

    public function test_pdf_without_photos_has_no_attachment_section(): void
    {
        $user = $this->getManagerUser();
        $inspection = $this->createInspectionWithDefect([]);

        $response = $this->actingAs($user)->get(route('modules.inspection.acsc.pdf', $inspection->id));

        $response->assertStatus(200);
        $response->assertDontSee('Lampiran Foto Temuan');
    }

    public function test_photo_route_requires_login_and_serves_the_image(): void
    {
        $user = $this->getManagerUser();
        $photo = $this->storePhoto();
        $url = route('modules.inspection.acsc.photo', $photo['id']);

        $this->get($url)->assertRedirect();
        $this->actingAs($user)->get($url)->assertStatus(200);
        $this->actingAs($user)->get(route('modules.inspection.acsc.photo', '6f1c9c7e-0000-4000-8000-000000000000'))->assertStatus(404);
    }

    public function test_sync_command_does_nothing_without_a_google_account(): void
    {
        config([
            'services.google_drive.refresh_token' => null,
            'services.google_drive.refresh_token_1' => null,
            'services.google_drive.refresh_token_2' => null,
        ]);
        $photo = $this->storePhoto();
        $inspection = $this->createInspectionWithDefect([$photo]);

        $this->artisan('acsc:sync-photos')->assertSuccessful();

        $this->assertNull($inspection->defects()->first()->photos[0]['drive_id']);
        Storage::disk('local')->assertExists(app(AcscDefectPhotoService::class)->fullPath($photo['id']));
    }

    public function test_sync_command_uploads_pending_photos_and_removes_the_full_copy(): void
    {
        $photo = $this->storePhoto();
        $inspection = $this->createInspectionWithDefect([$photo]);

        $this->mock(GoogleDriveStorageService::class, function (MockInterface $drive) {
            $drive->shouldReceive('isConfigured')->andReturnTrue();
            $drive->shouldReceive('storageUsage')->andReturn(['used' => 1, 'limit' => 100]);
            $drive->shouldReceive('upload')->once()->withArgs(
                fn (string $contents, string $filename, string $folder) => str_starts_with($filename, 'PK-LQP_20261101_NLA075509_') && $folder === 'PK-LQP'
            )->andReturn('drive-file-1');
        });

        $this->artisan('acsc:sync-photos')->assertSuccessful();
        $this->artisan('acsc:sync-photos')->assertSuccessful();

        $service = app(AcscDefectPhotoService::class);
        $this->assertSame('drive-file-1', $inspection->defects()->first()->photos[0]['drive_id']);
        Storage::disk('local')->assertMissing($service->fullPath($photo['id']));
        Storage::disk('local')->assertExists($service->printPath($photo['id']));
    }

    public function test_sync_command_keeps_photo_pending_when_upload_fails(): void
    {
        $photo = $this->storePhoto();
        $inspection = $this->createInspectionWithDefect([$photo]);

        $this->mock(GoogleDriveStorageService::class, function (MockInterface $drive) {
            $drive->shouldReceive('isConfigured')->andReturnTrue();
            $drive->shouldReceive('storageUsage')->andReturn(['used' => 1, 'limit' => 100]);
            $drive->shouldReceive('upload')->andThrow(new RuntimeException('quota'));
        });

        $this->artisan('acsc:sync-photos')->assertFailed();

        $this->assertNull($inspection->defects()->first()->photos[0]['drive_id']);
        Storage::disk('local')->assertExists(app(AcscDefectPhotoService::class)->fullPath($photo['id']));
    }

    public function test_photo_route_proxies_and_caches_drive_only_photo_with_drive_id(): void
    {
        $user = $this->getManagerUser();
        $driveId = '1B0LMOO9k5tTXgPnI23LzMtkh-AdxaCQh';
        $inspection = $this->createInspectionWithDefect([
            ['id' => $driveId, 'drive_id' => $driveId],
        ]);

        // Generate valid JPEG bytes for mock Drive download
        $im = imagecreatetruecolor(120, 80);
        imagefill($im, 0, 0, imagecolorallocate($im, 20, 120, 220));
        ob_start();
        imagejpeg($im, null, 80);
        $jpegBytes = (string) ob_get_clean();

        $this->mock(GoogleDriveStorageService::class, function (MockInterface $drive) use ($driveId, $jpegBytes) {
            $drive->shouldReceive('isConfigured')->andReturnTrue();
            $drive->shouldReceive('download')->once()->with($driveId)->andReturn($jpegBytes);
        });

        $url = route('modules.inspection.acsc.photo', $driveId);

        // Attachment service returns the CBM proxy URL + original Google Drive view link
        $attachments = app(AcscDefectAttachmentService::class)->forInspection($inspection->fresh('defects'));
        $this->assertSame($url, $attachments[0][0]['url']);
        $this->assertStringContainsString($driveId, (string) $attachments[0][0]['drive_url']);

        // First request fetches from Google Drive and caches locally
        $response = $this->actingAs($user)->get($url);
        $response->assertOk();
        $this->assertStringContainsString('image/jpeg', (string) $response->headers->get('Content-Type'));
        Storage::disk('local')->assertExists(app(AcscDefectPhotoService::class)->printPath($driveId));

        // Second request serves directly from local cache (download mock expects ->once())
        $this->actingAs($user)->get($url)->assertOk();

        // Unlinked arbitrary Drive ID must return 404
        $this->actingAs($user)->get(route('modules.inspection.acsc.photo', '1UnknownDriveIdNotInDatabase123'))->assertNotFound();
    }
}

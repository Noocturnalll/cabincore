<?php

namespace Tests\Feature;

use App\Helpers\RoleHelper;
use App\Livewire\Modules\AircraftRotation\Index as AircraftRotationIndex;
use App\Models\Rotation;
use App\Models\User;
use App\Support\ChunkUploadResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AircraftRotationExcelMirrorTest extends TestCase
{
    use RefreshDatabase;

    private function createSuperAdmin(): User
    {
        Role::findOrCreate(RoleHelper::SUPER_ADMIN, 'web');
        $user = User::factory()->create([
            'status' => 'active',
            'is_default_password' => false,
        ]);
        $user->assignRole(RoleHelper::SUPER_ADMIN);

        return $user;
    }

    public function test_excel_rotation_renders_exact_borders_colors_tab_colors_and_streams_pdf(): void
    {
        Storage::fake('local');
        $admin = $this->createSuperAdmin();

        // Build a miniature Lion Group style rotation Excel workbook
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('B737-900ER');
        $sheet->getTabColor()->setRGB('4A86E8');
        $sheet->mergeCells('D1:J1');
        $sheet->setCellValue('D1', 'BOEING 737-900 ER ( SEAT CONFIG 215Y )');
        $sheet->getStyle('D1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FFFF00');
        $sheet->setCellValue('A5', 'LSO');
        $sheet->setCellValue('D5', 'CGK');
        $sheet->getStyle('D5')->getBorders()->getOutline()->setBorderStyle(Border::BORDER_THIN);
        $sheet->getStyle('E5')->getBorders()->getBottom()->setBorderStyle(Border::BORDER_THIN);
        $sheet->setCellValue('E4', '890');
        $sheet->setCellValue('F5', 'AMQ');
        $sheet->getStyle('F5')->getBorders()->getOutline()->setBorderStyle(Border::BORDER_THIN);

        $tmpXlsx = tempnam(sys_get_temp_dir(), 'rot_test_').'.xlsx';
        (new Xlsx($spreadsheet))->save($tmpXlsx);
        $xlsxContent = (string) file_get_contents($tmpXlsx);
        @unlink($tmpXlsx);

        $upload = UploadedFile::fake()->createWithContent('AIRCRAFT ROTATION TEST.xlsx', $xlsxContent);

        $this->actingAs($admin)
            ->post(route('import.aircraft-rotation'), ['importFile' => $upload])
            ->assertRedirect();

        $rotation = Rotation::firstOrFail();
        $this->assertSame('AIRCRAFT ROTATION TEST', $rotation->title);
        $this->assertNotNull($rotation->html_path);
        $this->assertTrue(Storage::exists($rotation->html_path));

        $htmlRes = $this->actingAs($admin)
            ->get(route('rotations.view', $rotation))
            ->assertOk();

        $html = $htmlRes->getContent();
        $this->assertStringContainsString('BOEING 737-900 ER ( SEAT CONFIG 215Y )', $html);
        $this->assertStringContainsString('background-color:#FFFF00', $html);
        $this->assertStringContainsString('--tab-bg:#4A86E8', $html);
        $this->assertStringContainsString('border-bottom:1px solid', $html);
        $this->assertStringContainsString('LSO', $html);
        $this->assertStringContainsString('AMQ', $html);

        if ($rotation->pdf_path && Storage::exists($rotation->pdf_path)) {
            $this->actingAs($admin)
                ->get(route('rotations.pdf', $rotation))
                ->assertOk()
                ->assertHeader('Content-Type', 'application/pdf');
        }
    }

    public function test_direct_pdf_rotation_upload_works_and_rejects_spoofed_pdf(): void
    {
        Storage::fake('local');
        $admin = $this->createSuperAdmin();

        $badPdf = UploadedFile::fake()->createWithContent('fake.pdf', '<html>not a pdf</html>');
        $this->actingAs($admin)
            ->post(route('import.aircraft-rotation'), ['importFile' => $badPdf])
            ->assertRedirect();
        $this->assertSame(0, Rotation::count());

        $validPdf = UploadedFile::fake()->createWithContent('ROTATION DIRECT.pdf', "%PDF-1.4\n1 0 obj\n<<>>\nendobj\n%%EOF\n");
        $this->actingAs($admin)
            ->post(route('import.aircraft-rotation'), ['importFile' => $validPdf])
            ->assertRedirect();

        $rotation = Rotation::firstOrFail();
        $this->assertNotNull($rotation->pdf_path);

        $this->actingAs($admin)
            ->get(route('rotations.pdf', $rotation))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_aircraft_rotation_page_and_viewer_include_mobile_support_for_new_and_legacy_html(): void
    {
        Storage::fake('local');
        $admin = $this->createSuperAdmin();

        $legacyHtml = '<!doctype html><html><head><meta charset="utf-8"><style>.excel-shell{height:100vh;width:100vw;}</style></head><body><div class="excel-shell">LEGACY</div></body></html>';
        Storage::put('rotations/legacy-rot.html', $legacyHtml);

        $rotation = Rotation::create([
            'title' => 'Legacy Rotation Mobile Check',
            'file_path' => 'rotations/legacy-rot.xlsx',
            'html_path' => 'rotations/legacy-rot.html',
            'pdf_path' => null,
        ]);

        // 1. Main page includes global rotationTracker registration, chunked uploader without restrictive accept=, and PDF fallback UI
        $page = $this->actingAs($admin)
            ->get(route('modules.aircraft-rotation'))
            ->assertOk();

        $pageHtml = $page->getContent();
        $this->assertStringContainsString('window.rotationTracker', $pageHtml);
        $this->assertStringContainsString("Alpine.data('rotationTracker'", $pageHtml);
        $this->assertStringContainsString('cbmRotationChunkUploader', $pageHtml);
        $this->assertStringContainsString('data-chunk-url', $pageHtml);
        $this->assertStringContainsString('data-import-url', $pageHtml);
        $this->assertStringContainsString('wire:ignore', $pageHtml);
        $this->assertDoesNotMatchRegularExpression('/<input[^>]*id="rotImportFile"[^>]*accept=/i', $pageHtml);
        $this->assertStringContainsString('Buka PDF (Layar Penuh)', $pageHtml);

        // 2. Legacy cached HTML without marker gets mobile CSS patch injected dynamically
        $viewRes = $this->actingAs($admin)
            ->get(route('rotations.view', $rotation))
            ->assertOk();

        $patchedHtml = $viewRes->getContent();
        $this->assertStringContainsString('cbm-rot-mobile-v1', $patchedHtml);
        $this->assertStringContainsString('touch-action: pan-x pan-y', $patchedHtml);
        $this->assertStringContainsString('LEGACY', $patchedHtml);
    }

    public function test_chunked_rotation_excel_upload_renders_html_and_cleans_up_temp_file(): void
    {
        Storage::fake('local');
        $admin = $this->createSuperAdmin();

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('A320');
        $sheet->setCellValue('A1', 'AIRCRAFT ROTATION CHUNK');
        $sheet->setCellValue('D5', 'CGK');

        $tmpXlsx = tempnam(sys_get_temp_dir(), 'rot_chunk_').'.xlsx';
        (new Xlsx($spreadsheet))->save($tmpXlsx);
        $rawBytes = (string) file_get_contents($tmpXlsx);
        @unlink($tmpXlsx);

        $parts = str_split($rawBytes, max(1, (int) ceil(strlen($rawBytes) / 2)));
        $uploadId = 'rotchunk-xlsx-1234567890';

        foreach ($parts as $idx => $partContent) {
            $partTmp = tempnam(sys_get_temp_dir(), 'rotpart_');
            file_put_contents($partTmp, $partContent);
            $uploadedPart = new UploadedFile($partTmp, 'rotation_mobile.xlsx', 'application/octet-stream', null, true);

            $this->actingAs($admin)->postJson(route('uploads.chunk'), [
                'scope' => 'rotation',
                'upload_id' => $uploadId,
                'chunk_index' => $idx,
                'total_chunks' => count($parts),
                'filename' => 'ROTATION MOBILE.xlsx',
                'chunk' => $uploadedPart,
            ])->assertOk();

            @unlink($partTmp);
        }

        $this->assertNotNull(ChunkUploadResolver::resolveForUser($uploadId, (int) $admin->id, ChunkUploadResolver::ROTATION_EXTENSIONS));

        $res = $this->actingAs($admin)
            ->postJson(route('import.aircraft-rotation'), [
                'chunk_token' => $uploadId,
                'filename' => 'ROTATION MOBILE.xlsx',
            ])
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'title' => 'ROTATION MOBILE',
                'has_html' => true,
            ]);

        $rotationId = (int) $res->json('rotation_id');
        $rotation = Rotation::findOrFail($rotationId);
        $this->assertSame('ROTATION MOBILE', $rotation->title);
        $this->assertTrue(Storage::exists($rotation->html_path));
        $this->assertNull($rotation->pdf_path);
        $this->assertNull(ChunkUploadResolver::resolveForUser($uploadId, (int) $admin->id, ChunkUploadResolver::ROTATION_EXTENSIONS));

        Livewire::actingAs($admin)
            ->test(AircraftRotationIndex::class)
            ->set('flightSearch', 'CGK')
            ->set('airlineFilter', 'ID')
            ->call('onRotationUploaded', $rotation->id, 'Upload sukses')
            ->assertSet('selectedRotationId', $rotation->id)
            ->assertSet('flightSearch', '')
            ->assertSet('airlineFilter', '')
            ->assertDispatched('notify');
    }

    public function test_chunked_pdf_respects_scope_and_rejects_spoofed_pdf(): void
    {
        Storage::fake('local');
        $admin = $this->createSuperAdmin();

        // 1. Default excel scope still rejects PDF
        $pdfTmp = tempnam(sys_get_temp_dir(), 'rotpdf_def_');
        $validPdfBytes = "%PDF-1.4\n1 0 obj\n<<>>\nendobj\n%%EOF\n";
        file_put_contents($pdfTmp, $validPdfBytes);
        $pdfPart = new UploadedFile($pdfTmp, 'ROTATION.pdf', 'application/pdf', null, true);

        $this->actingAs($admin)->postJson(route('uploads.chunk'), [
            'upload_id' => 'rotchunk-defpdf-123456',
            'chunk_index' => 0,
            'total_chunks' => 1,
            'filename' => 'ROTATION.pdf',
            'chunk' => $pdfPart,
        ])->assertStatus(422);

        // 2. Rotation scope accepts valid PDF
        $validToken = 'rotchunk-validpdf-123456';
        $this->actingAs($admin)->postJson(route('uploads.chunk'), [
            'scope' => 'rotation',
            'upload_id' => $validToken,
            'chunk_index' => 0,
            'total_chunks' => 1,
            'filename' => 'ROTATION VALID.pdf',
            'chunk' => new UploadedFile($pdfTmp, 'ROTATION VALID.pdf', 'application/octet-stream', null, true),
        ])->assertOk()->assertJson(['done' => true, 'extension' => 'pdf']);
        @unlink($pdfTmp);

        $res = $this->actingAs($admin)->postJson(route('import.aircraft-rotation'), [
            'chunk_token' => $validToken,
            'filename' => 'ROTATION VALID.pdf',
        ])->assertOk()->assertJson(['ok' => true, 'has_html' => false]);

        $this->assertNotNull(Rotation::findOrFail((int) $res->json('rotation_id'))->pdf_path);

        // 3. Spoofed PDF is rejected with 422 and temp chunk is cleaned up
        $spoofTmp = tempnam(sys_get_temp_dir(), 'rotpdf_bad_');
        file_put_contents($spoofTmp, '<html>not a real pdf</html>');
        $spoofToken = 'rotchunk-badpdf-1234567';

        $this->actingAs($admin)->postJson(route('uploads.chunk'), [
            'scope' => 'rotation',
            'upload_id' => $spoofToken,
            'chunk_index' => 0,
            'total_chunks' => 1,
            'filename' => 'SPOOF.pdf',
            'chunk' => new UploadedFile($spoofTmp, 'SPOOF.pdf', 'application/pdf', null, true),
        ])->assertOk();
        @unlink($spoofTmp);

        $this->actingAs($admin)->postJson(route('import.aircraft-rotation'), [
            'chunk_token' => $spoofToken,
            'filename' => 'SPOOF.pdf',
        ])->assertStatus(422)->assertJson(['ok' => false]);

        $this->assertNull(ChunkUploadResolver::resolveForUser($spoofToken, (int) $admin->id, ChunkUploadResolver::ROTATION_EXTENSIONS));
    }

    public function test_direct_upload_accepts_mobile_mime_uppercase_extension_and_extensionless_xlsx(): void
    {
        Storage::fake('local');
        $admin = $this->createSuperAdmin();

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('B737');
        $sheet->setCellValue('A1', 'MOBILE EXCEL');

        $tmpXlsx = tempnam(sys_get_temp_dir(), 'rot_mob_').'.xlsx';
        (new Xlsx($spreadsheet))->save($tmpXlsx);
        $rawBytes = (string) file_get_contents($tmpXlsx);
        @unlink($tmpXlsx);

        $cases = [
            ['filename' => 'ROTATION_OCTET.xlsx', 'mime' => 'application/octet-stream', 'expected_title' => 'ROTATION_OCTET'],
            ['filename' => 'ROTATION_UPPER.XLSX', 'mime' => 'application/zip', 'expected_title' => 'ROTATION_UPPER'],
            ['filename' => 'ROTATION_NOEXT', 'mime' => 'application/octet-stream', 'expected_title' => 'ROTATION_NOEXT'],
        ];

        foreach ($cases as $case) {
            $tmp = tempnam(sys_get_temp_dir(), 'rot_case_');
            file_put_contents($tmp, $rawBytes);
            $upload = new UploadedFile($tmp, $case['filename'], $case['mime'], null, true);

            $this->actingAs($admin)
                ->post(route('import.aircraft-rotation'), ['importFile' => $upload])
                ->assertRedirect();

            @unlink($tmp);

            $this->assertTrue(Rotation::where('title', $case['expected_title'])->exists());
        }
    }
}

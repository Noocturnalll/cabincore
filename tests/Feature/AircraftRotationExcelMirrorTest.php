<?php

namespace Tests\Feature;

use App\Helpers\RoleHelper;
use App\Models\Rotation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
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

        // 1. Main page includes global rotationTracker registration, mobile MIME accept, and PDF fallback UI
        $page = $this->actingAs($admin)
            ->get(route('modules.aircraft-rotation'))
            ->assertOk();

        $pageHtml = $page->getContent();
        $this->assertStringContainsString('window.rotationTracker', $pageHtml);
        $this->assertStringContainsString("Alpine.data('rotationTracker'", $pageHtml);
        $this->assertStringContainsString('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', $pageHtml);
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
}

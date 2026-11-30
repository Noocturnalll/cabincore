<?php

namespace Tests\Feature;

use App\Helpers\RoleHelper;
use App\Livewire\Modules\Manual\Index as ManualIndex;
use App\Models\ManualDocument;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ManualPdfQueryTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Build a minimal valid 2-page PDF binary with searchable text on page 1 and page 2.
     */
    private function buildTwoPageSamplePdf(string $page1Text, string $page2Text): string
    {
        $escape = static fn (string $s): string => str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $s);

        $stream1 = "BT /F1 12 Tf 50 720 Td ({$escape($page1Text)}) Tj ET";
        $stream2 = "BT /F1 12 Tf 50 720 Td ({$escape($page2Text)}) Tj ET";

        $objects = [
            1 => '<< /Type /Catalog /Pages 2 0 R >>',
            2 => '<< /Type /Pages /Kids [3 0 R 4 0 R] /Count 2 >>',
            3 => '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Resources << /Font << /F1 5 0 R >> >> /Contents 6 0 R >>',
            4 => '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Resources << /Font << /F1 5 0 R >> >> /Contents 7 0 R >>',
            5 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
            6 => '<< /Length '.strlen($stream1)." >>\nstream\n{$stream1}\nendstream",
            7 => '<< /Length '.strlen($stream2)." >>\nstream\n{$stream2}\nendstream",
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [0 => 0];
        foreach ($objects as $num => $body) {
            $offsets[$num] = strlen($pdf);
            $pdf .= "{$num} 0 obj\n{$body}\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $count = count($objects) + 1;
        $pdf .= "xref\n0 {$count}\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i <= count($objects); $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }
        $pdf .= "trailer\n<< /Size {$count} /Root 1 0 R >>\nstartxref\n{$xrefOffset}\n%%EOF\n";

        return $pdf;
    }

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

    public function test_upload_indexes_pdf_pages_and_query_finds_exact_page_and_streams_securely(): void
    {
        Storage::fake('local');
        $admin = $this->createSuperAdmin();

        $pdfBytes = $this->buildTwoPageSamplePdf(
            'AMM ATA 25-21-01 PASSENGER SEAT RECLINE CABLE REMOVAL PROCEDURE',
            'IPC PART NUMBER PN 65C26780-1 ROLLER BLIND WINDOW SHADE TORQUE 25 IN-LB'
        );

        $upload = UploadedFile::fake()->createWithContent('amm-b737-ata25.pdf', $pdfBytes);

        Livewire::actingAs($admin)
            ->test(ManualIndex::class)
            ->call('openUploadModal')
            ->set('uploadDocType', 'IPC')
            ->set('uploadTitle', 'IPC ATA 25 Cabin Furnishing B737NG')
            ->set('uploadAircraftType', 'B737-800 / 900ER')
            ->set('uploadAtaChapter', '25-21')
            ->set('uploadDocumentNo', 'IPC-737-25-21')
            ->set('uploadRevisionNo', 'Rev 14')
            ->set('uploadFile', $upload)
            ->call('uploadPdf')
            ->assertHasNoErrors();

        $doc = ManualDocument::firstOrFail();
        $this->assertSame('IPC', $doc->doc_type);
        $this->assertSame('indexed', $doc->status);
        $this->assertSame(2, $doc->page_count);
        $this->assertSame(2, $doc->indexed_pages);
        $this->assertTrue(Storage::disk('local')->exists($doc->file_path));

        // Query a term on Page 2 (P/N + Roller Blind) -> finds Page 2 with highlight and page jump
        Livewire::actingAs($admin)
            ->test(ManualIndex::class)
            ->set('pdfQuery', '65C26780-1 roller blind')
            ->assertSee('IPC ATA 25 Cabin Furnishing B737NG')
            ->assertSee('Hal. 2')
            ->assertSee('Buka Hal. 2')
            ->call('previewPdf', $doc->id, 2)
            ->assertSet('previewUrl', route('manual.pdfs.view', $doc).'#page=2');

        // Authenticated inline view and download succeed; guest is redirected to login
        auth()->logout();
        $this->get(route('manual.pdfs.view', $doc))->assertRedirect(route('login'));

        $this->actingAs($admin)
            ->get(route('manual.pdfs.view', $doc))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $this->actingAs($admin)
            ->get(route('manual.pdfs.download', $doc))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        // Delete removes DB record, pages, and private storage file
        Livewire::actingAs($admin)
            ->test(ManualIndex::class)
            ->call('deletePdf', $doc->id);

        $this->assertDatabaseMissing('manual_documents', ['id' => $doc->id]);
        $this->assertFalse(Storage::disk('local')->exists($doc->file_path));
    }

    public function test_non_pdf_binary_spoofed_as_pdf_is_rejected(): void
    {
        Storage::fake('local');
        $admin = $this->createSuperAdmin();

        $fakePdf = UploadedFile::fake()->createWithContent('malicious.pdf', '<html><script>alert(1)</script></html>');

        Livewire::actingAs($admin)
            ->test(ManualIndex::class)
            ->call('openUploadModal')
            ->set('uploadDocType', 'AMM')
            ->set('uploadTitle', 'Invalid File')
            ->set('uploadAircraftType', 'General')
            ->set('uploadFile', $fakePdf)
            ->call('uploadPdf')
            ->assertHasErrors('uploadFile');

        $this->assertSame(0, ManualDocument::count());
    }
}

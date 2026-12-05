<?php

namespace Tests\Feature;

use App\Exports\EmployeeDocumentExport;
use App\Exports\EmployeeExport;
use App\Helpers\RoleHelper;
use App\Livewire\Modules\Assets\Index as AssetsIndex;
use App\Livewire\Modules\Assets\Track as AssetsTrack;
use App\Livewire\Modules\Documents\Index as DocumentsIndex;
use App\Livewire\Modules\Hr\Employees;
use App\Models\Asset;
use App\Models\Division;
use App\Models\Employee;
use App\Models\RegistryRecord;
use App\Models\User;
use App\Services\Asset\QrCodeService;
use App\Services\Hr\HrExcelImporter;
use Database\Seeders\RegistryPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class AssetQrAndEmployeeExcelTest extends TestCase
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

    public function test_qr_code_service_produces_valid_iso_18004_matrices_across_versions_1_to_10(): void
    {
        $samples = [
            'AST-001',
            'https://cbm.batamaerotechnic.co.id/assets/track/AST-2026-0001?sig=a1b2c3d4e5f6',
            'https://cbm.batamaerotechnic.co.id/assets/track/AST-CBM-LONG-REGISTRATION-1234567890?sig=0123456789abcdef&note=' . str_repeat('X', 45),
            'https://cbm.batamaerotechnic.co.id/assets/track/AST-V8-PAYLOAD?' . str_repeat('k=v&', 40),
        ];

        foreach ($samples as $payload) {
            $matrix = QrCodeService::encodeToMatrix($payload);
            $decoded = $this->decodeAndVerifyIsoQrMatrix($matrix);
            $this->assertSame($payload, $decoded, "Failed ISO 18004 verification for payload length " . strlen($payload));
        }

        $svg = QrCodeService::svg('AST-001', 200, 4);
        $this->assertStringContainsString('viewBox="0 0 29 29"', $svg);
    }

    public function test_asset_track_and_scanner_verify_signed_legacy_tampered_and_unknown_qr_codes(): void
    {
        $admin = $this->adminUser();

        $asset = Asset::create([
            'code' => 'AST-QR-001',
            'barcode' => 'BC-QR-001',
            'name' => 'TROLLEY CABIN',
            'category' => 'GENERAL',
            'condition' => 'GOOD',
            'item_state' => 'NEW',
            'user_type' => 'PUBLIC',
            'station' => 'CGK',
            'qty_total' => 1,
        ]);

        $signedUrl = QrCodeService::assetTrackUrl($asset);
        $sig = QrCodeService::signatureForAsset($asset);

        // 1. Valid signed URL -> verified
        $this->actingAs($admin)
            ->get($signedUrl)
            ->assertOk()
            ->assertSee('VALID')
            ->assertSee('AST-QR-001');

        // 2. Tampered signature -> warning
        $this->actingAs($admin)
            ->get(route('assets.track', ['code' => $asset->code, 'sig' => 'deadbeef0000']))
            ->assertOk()
            ->assertSee('TANDA TANGAN QR TIDAK COCOK');

        // 3. Unsigned legacy QR -> registered_legacy
        $this->actingAs($admin)
            ->get(route('assets.track', ['code' => $asset->code]))
            ->assertOk()
            ->assertSee('TERDAFTAR DI DATABASE');

        // 4. Unknown asset code -> clean NOT FOUND card instead of 404
        $this->actingAs($admin)
            ->get(route('assets.track', ['code' => 'AST-TIDAK-ADA']))
            ->assertOk()
            ->assertSee('TIDAK VALID')
            ->assertSee('AST-TIDAK-ADA');

        // 5. In-app scanner parses track URL + ?sig= and sets verification state
        Livewire::actingAs($admin)
            ->test(AssetsIndex::class)
            ->call('scanCode', $signedUrl)
            ->assertSet('detailAssetId', $asset->id)
            ->assertSet('detailScanStatus', 'verified')
            ->call('scanCode', "https://cbm.local/assets/track/{$asset->code}?sig=bad999999999")
            ->assertSet('detailScanStatus', 'tampered');

        Livewire::actingAs($admin)
            ->test(AssetsTrack::class, ['code' => $asset->code])
            ->assertSee($asset->name);

        $this->assertTrue(QrCodeService::verifyAssetSignature($asset, $sig));
        $this->assertFalse(QrCodeService::verifyAssetSignature($asset, 'wrong'));
    }

    public function test_google_lens_and_external_scanners_verify_asset_qr_publicly_without_exposing_pii(): void
    {
        $asset = Asset::create([
            'code' => 'AST-LENS-001',
            'barcode' => 'BC-LENS-001',
            'name' => 'LAPTOP AUDIT',
            'category' => 'IT',
            'brand' => 'Lenovo',
            'condition' => 'GOOD',
            'item_state' => 'NEW',
            'user_type' => 'PERSONAL',
            'pic_name' => 'BUDI PRIVAT',
            'pic_id_number' => '83099999',
            'station' => 'CGK',
            'room_name' => 'Ruang Engineering',
            'notes' => 'Rahasia Internal',
            'qty_total' => 1,
        ]);

        $signedUrl = QrCodeService::assetTrackUrl($asset);

        // 1. Unauthenticated Google Lens GET with valid signature -> public verification card (no PII)
        $this->get($signedUrl)
            ->assertOk()
            ->assertSee('VALID · ASET RESMI TERDAFTAR')
            ->assertSee('AST-LENS-001')
            ->assertSee('LAPTOP AUDIT')
            ->assertSee('Ruang Engineering')
            ->assertDontSee('BUDI PRIVAT')
            ->assertDontSee('83099999')
            ->assertDontSee('Rahasia Internal');

        // 2. Unauthenticated tampered signature -> TIDAK VALID, leaks zero asset details
        $this->get(route('assets.track', ['code' => $asset->code, 'sig' => 'deadbeef0000']))
            ->assertOk()
            ->assertSee('TIDAK VALID')
            ->assertDontSee('LAPTOP AUDIT')
            ->assertDontSee('BUDI PRIVAT');

        // 3. Unauthenticated legacy unsigned URL -> prompts login, leaks zero details
        $this->get(route('assets.track', ['code' => $asset->code]))
            ->assertOk()
            ->assertSee('LOGIN DIPERLUKAN')
            ->assertDontSee('LAPTOP AUDIT')
            ->assertDontSee('BUDI PRIVAT');

        // 4. Unauthenticated unknown code -> TIDAK VALID
        $this->get(route('assets.track', ['code' => 'FAKE-999', 'sig' => '1234567890ab']))
            ->assertOk()
            ->assertSee('TIDAK VALID');
    }

    public function test_toolbars_remove_export_sql_and_id_card_pas_template_while_keeping_excel_import_export(): void
    {
        $admin = $this->adminUser();

        Livewire::actingAs($admin)
            ->test(Employees::class)
            ->assertDontSee('Export SQL')
            ->assertDontSee('ID Card & PAS Template')
            ->assertSee('Import Excel')
            ->assertSee('Export Excel');

        Livewire::actingAs($admin)
            ->test(DocumentsIndex::class)
            ->assertDontSee('ID Card & PAS Template')
            ->assertSee('Import Excel')
            ->assertSee('Export Excel');

        Livewire::actingAs($admin)
            ->test(AssetsIndex::class)
            ->assertDontSee('Export SQL')
            ->assertSee('Scan QR')
            ->assertSee('Import Excel')
            ->assertSee('Export Excel');
    }

    public function test_employee_and_document_excel_exports_can_be_reimported_round_trip(): void
    {
        $this->adminUser();
        $cabin = Division::firstOrCreate(['name' => 'Cabin'], ['status' => 'Aktif']);

        $emp = Employee::create([
            'nik' => '87001234',
            'name' => 'RINA ROUNDTRIP',
            'division_id' => $cabin->id,
            'station' => 'CGK',
            'job_title' => 'Cabin Mechanic',
            'status' => 'Aktif',
            'contract_type' => 'PKWT',
            'contract_end' => today()->addMonths(6)->toDateString(),
            'id_card_no' => 'IDC-OLD',
            'id_card_expiry' => today()->addMonths(6)->toDateString(),
        ]);

        // 1. Export Employee Database workbook to temp file, edit a row, and re-import via autoImport()
        $empPath = storage_path('app/test_employee_roundtrip.xlsx');
        @unlink($empPath);
        file_put_contents($empPath, Excel::raw(new EmployeeExport, \Maatwebsite\Excel\Excel::XLSX));

        $spreadsheet = IOFactory::load($empPath);
        $sheet = $spreadsheet->getSheetByName('Employee Database');
        $this->assertNotNull($sheet);

        $highestRow = $sheet->getHighestDataRow();
        $targetRow = null;
        for ($r = 2; $r <= $highestRow; $r++) {
            if (trim((string) $sheet->getCell("A{$r}")->getValue()) === '87001234') {
                $targetRow = $r;
                break;
            }
        }
        $this->assertNotNull($targetRow);

        // Columns in EmployeeExport: F = Station, U = ID Card No., V = ID Card Expiry
        $sheet->setCellValue("F{$targetRow}", 'SUB');
        $sheet->setCellValue("U{$targetRow}", 'IDC-NEW-99');
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save($empPath);

        $importer = app(HrExcelImporter::class);
        $empStats = $importer->autoImport($empPath, false, false);
        @unlink($empPath);

        $this->assertSame('employees', $empStats['type']);
        $emp->refresh();
        $this->assertSame('SUB', $emp->station);
        $this->assertSame('IDC-NEW-99', $emp->id_card_no);

        // 2. Export ID & Pas (Airport Pass tab) workbook, update PAS No., and re-import via autoImport()
        RegistryRecord::create([
            'module' => 'pas',
            'division_id' => $cabin->id,
            'title' => 'RINA ROUNDTRIP',
            'due_date' => today()->addMonths(8)->toDateString(),
            'data' => [
                'nik' => '87001234',
                'holder' => 'RINA ROUNDTRIP',
                'airport' => 'SUB',
                'pas_no' => 'PAS-OLD',
                'codes' => 'A, P',
                'valid_until' => today()->addMonths(8)->toDateString(),
            ],
        ]);

        $docPath = storage_path('app/test_doc_pas_roundtrip.xlsx');
        @unlink($docPath);
        file_put_contents($docPath, Excel::raw(new EmployeeDocumentExport('pas'), \Maatwebsite\Excel\Excel::XLSX));

        $docBook = IOFactory::load($docPath);
        $pasSheet = $docBook->getSheetByName('Airport Pass List');
        $this->assertNotNull($pasSheet);

        $pasRow = null;
        for ($r = 2; $r <= $pasSheet->getHighestDataRow(); $r++) {
            if (trim((string) $pasSheet->getCell("A{$r}")->getValue()) === '87001234') {
                $pasRow = $r;
                break;
            }
        }
        $this->assertNotNull($pasRow);
        // Column G = PAS NO in EmployeeDocumentExport('pas')
        $pasSheet->setCellValue("G{$pasRow}", 'PAS-UPDATED-777');
        IOFactory::createWriter($docBook, 'Xlsx')->save($docPath);

        $docStats = $importer->autoImport($docPath, false, false);
        @unlink($docPath);

        $this->assertSame('id_card_pas', $docStats['type']);
        $updatedPas = RegistryRecord::where('module', 'pas')->where('data->nik', '87001234')->first();
        $this->assertNotNull($updatedPas);
        $this->assertSame('PAS-UPDATED-777', $updatedPas->data['pas_no'] ?? null);
    }

    /**
     * Independent ISO/IEC 18004 QR Decoder & Reed-Solomon Syndrome Verifier.
     *
     * @param  array<int, array<int, bool>>  $matrix
     */
    private function decodeAndVerifyIsoQrMatrix(array $matrix): string
    {
        $size = count($matrix);
        $version = intdiv($size - 17, 4);
        $this->assertGreaterThanOrEqual(1, $version);
        $this->assertLessThanOrEqual(10, $version);

        // Verify dark module
        $this->assertTrue($matrix[4 * $version + 9][8]);

        // Read format bits (top-left copy)
        $coordsTopLeft = [
            [8, 0], [8, 1], [8, 2], [8, 3], [8, 4], [8, 5], [8, 7], [8, 8],
            [7, 8], [5, 8], [4, 8], [3, 8], [2, 8], [1, 8], [0, 8],
        ];
        $fmtVal = 0;
        foreach ($coordsTopLeft as [$r, $c]) {
            $fmtVal = ($fmtVal << 1) | ($matrix[$r][$c] ? 1 : 0);
        }
        $unmaskedFmt = $fmtVal ^ 0x5412;
        $eccBits = ($unmaskedFmt >> 13) & 0x3;
        $maskId = ($unmaskedFmt >> 10) & 0x7;
        $this->assertSame(1, $eccBits, 'Expected ECC Level L (01)');

        // Verify BCH(15,5) remainder === 0
        $rem = $unmaskedFmt;
        for ($i = 14; $i >= 10; $i--) {
            if (($rem >> $i) & 1) {
                $rem ^= (0x537 << ($i - 10));
            }
        }
        $this->assertSame(0, $rem, 'Format info BCH(15,5) check failed');

        // Build reserved mask to extract raw interleaved data+EC bits
        $reserved = array_fill(0, $size, array_fill(0, $size, false));
        foreach ([[0, 0], [$size - 7, 0], [0, $size - 7]] as [$fx, $fy]) {
            for ($r = -1; $r <= 7; $r++) {
                for ($c = -1; $c <= 7; $c++) {
                    if ($fy + $r >= 0 && $fy + $r < $size && $fx + $c >= 0 && $fx + $c < $size) {
                        $reserved[$fy + $r][$fx + $c] = true;
                    }
                }
            }
        }
        if ($version >= 2) {
            $alignTable = [
                2 => [6, 18], 3 => [6, 22], 4 => [6, 26], 5 => [6, 30], 6 => [6, 34],
                7 => [6, 22, 38], 8 => [6, 24, 42], 9 => [6, 26, 46], 10 => [6, 28, 50],
            ][$version];
            foreach ($alignTable as $ax) {
                foreach ($alignTable as $ay) {
                    if (($ax === 6 && $ay === 6) || ($ax === 6 && $ay === $size - 7) || ($ax === $size - 7 && $ay === 6)) {
                        continue;
                    }
                    for ($r = -2; $r <= 2; $r++) {
                        for ($c = -2; $c <= 2; $c++) {
                            $reserved[$ay + $r][$ax + $c] = true;
                        }
                    }
                }
            }
        }
        for ($i = 8; $i < $size - 8; $i++) {
            $reserved[6][$i] = true;
            $reserved[$i][6] = true;
        }
        $reserved[4 * $version + 9][8] = true;
        for ($i = 0; $i < 9; $i++) {
            $reserved[8][$i] = true;
            $reserved[$i][8] = true;
        }
        for ($i = 0; $i < 8; $i++) {
            $reserved[8][$size - 1 - $i] = true;
            $reserved[$size - 1 - $i][8] = true;
        }
        if ($version >= 7) {
            $vBits = 0;
            for ($k = 0; $k < 18; $k++) {
                $a = intdiv($k, 3);
                $b = $k % 3;
                $reserved[$size - 11 + $b][$a] = true;
                $reserved[$a][$size - 11 + $b] = true;
                $this->assertSame($matrix[$size - 11 + $b][$a], $matrix[$a][$size - 11 + $b]);
                if ($matrix[$size - 11 + $b][$a]) {
                    $vBits |= (1 << $k);
                }
            }
            $this->assertSame($version, ($vBits >> 12) & 0x3F);
            $vRem = $vBits;
            for ($i = 17; $i >= 12; $i--) {
                if (($vRem >> $i) & 1) {
                    $vRem ^= (0x1F25 << ($i - 12));
                }
            }
            $this->assertSame(0, $vRem, 'Version info BCH(18,6) check failed');
        }

        // Read unmasked zig-zag data bits
        $rawBits = '';
        $right = $size - 1;
        $dir = -1;
        while ($right > 0) {
            if ($right === 6) {
                $right--;
            }
            $rows = $dir === -1 ? range($size - 1, 0, -1) : range(0, $size - 1);
            foreach ($rows as $r) {
                for ($c = 0; $c < 2; $c++) {
                    $col = $right - $c;
                    if (! $reserved[$r][$col]) {
                        $mask = match ($maskId) {
                            0 => (($r + $col) % 2) === 0,
                            1 => ($r % 2) === 0,
                            2 => ($col % 3) === 0,
                            3 => (($r + $col) % 3) === 0,
                            4 => ((intdiv($r, 2) + intdiv($col, 3)) % 2) === 0,
                            5 => ((($r * $col) % 2) + (($r * $col) % 3)) === 0,
                            6 => (((($r * $col) % 2) + (($r * $col) % 3)) % 2) === 0,
                            7 => (((($r + $col) % 2) + (($r * $col) % 3)) % 2) === 0,
                        };
                        $bit = $matrix[$r][$col];
                        if ($mask) {
                            $bit = ! $bit;
                        }
                        $rawBits .= $bit ? '1' : '0';
                    }
                }
            }
            $right -= 2;
            $dir = -$dir;
        }

        // De-interleave blocks & verify Reed-Solomon syndromes === 0 for every block
        $specs = [
            1 => [7, [[1, 19]]],
            2 => [10, [[1, 34]]],
            3 => [15, [[1, 55]]],
            4 => [20, [[1, 80]]],
            5 => [26, [[1, 108]]],
            6 => [18, [[2, 68]]],
            7 => [20, [[2, 78]]],
            8 => [24, [[2, 97]]],
            9 => [30, [[2, 116]]],
            10 => [18, [[2, 68], [2, 69]]],
        ];
        [$ecPerBlock, $blockGroups] = $specs[$version];
        $blockLengths = [];
        foreach ($blockGroups as [$cnt, $dLen]) {
            for ($b = 0; $b < $cnt; $b++) {
                $blockLengths[] = $dLen;
            }
        }
        $totalDataBytes = array_sum($blockLengths);
        $totalBytes = $totalDataBytes + (count($blockLengths) * $ecPerBlock);

        $codewords = [];
        for ($i = 0; $i < $totalBytes; $i++) {
            $codewords[] = bindec(substr($rawBits, $i * 8, 8));
        }

        $dataBlocks = array_fill(0, count($blockLengths), []);
        $maxDataLen = max($blockLengths);
        $pos = 0;
        for ($c = 0; $c < $maxDataLen; $c++) {
            foreach ($blockLengths as $bi => $lenB) {
                if ($c < $lenB) {
                    $dataBlocks[$bi][] = $codewords[$pos++];
                }
            }
        }
        $ecBlocks = array_fill(0, count($blockLengths), []);
        for ($c = 0; $c < $ecPerBlock; $c++) {
            foreach ($blockLengths as $bi => $_) {
                $ecBlocks[$bi][] = $codewords[$pos++];
            }
        }

        // GF(256) syndrome evaluation at roots alpha^0 .. alpha^(ecPerBlock - 1)
        $exp = [];
        $x = 1;
        for ($i = 0; $i < 255; $i++) {
            $exp[$i] = $x;
            $x <<= 1;
            if ($x & 0x100) {
                $x ^= 0x11D;
            }
        }
        $gfMul = static function (int $a, int $b): int {
            $res = 0;
            for ($k = 0; $k < 8; $k++) {
                if ($b & 1) {
                    $res ^= $a;
                }
                $hi = $a & 0x80;
                $a = ($a << 1) & 0xFF;
                if ($hi) {
                    $a ^= 0x1D;
                }
                $b >>= 1;
            }

            return $res;
        };

        $dataStreamBits = '';
        foreach ($dataBlocks as $bi => $dBlk) {
            $fullBlk = array_merge($dBlk, $ecBlocks[$bi]);
            for ($rootIdx = 0; $rootIdx < $ecPerBlock; $rootIdx++) {
                $alpha = $exp[$rootIdx];
                $syndrome = 0;
                foreach ($fullBlk as $cw) {
                    $syndrome = $gfMul($syndrome, $alpha) ^ $cw;
                }
                $this->assertSame(0, $syndrome, "Non-zero Reed-Solomon syndrome for V{$version} block {$bi} root {$rootIdx}");
            }
            foreach ($dBlk as $cw) {
                $dataStreamBits .= str_pad(decbin($cw), 8, '0', STR_PAD_LEFT);
            }
        }

        // Decode Byte-Mode payload
        $this->assertSame('0100', substr($dataStreamBits, 0, 4), 'Expected Byte Mode 0100');
        $countLen = $version < 10 ? 8 : 16;
        $charCount = bindec(substr($dataStreamBits, 4, $countLen));
        $out = '';
        $bitCursor = 4 + $countLen;
        for ($i = 0; $i < $charCount; $i++) {
            $out .= chr(bindec(substr($dataStreamBits, $bitCursor + ($i * 8), 8)));
        }

        return $out;
    }
}

<?php

namespace Tests\Feature;

use App\Helpers\RoleHelper;
use App\Livewire\Modules\DailyJobAssigment\Index as DjaIndex;
use App\Livewire\Modules\Reporting\Index as ReportingIndex;
use App\Models\AircraftCleaning;
use App\Models\DailyJobAssignment;
use App\Models\DmiLog;
use App\Models\User;
use App\Models\WoLog;
use App\Support\ChunkUploadResolver;
use Database\Seeders\RegistryPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class ChunkUploadImportTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RegistryPermissionSeeder::class);

        $this->admin = User::factory()->create([
            'status' => 'active',
            'is_default_password' => false,
        ]);
        $this->admin->assignRole(RoleHelper::SUPER_ADMIN);
    }

    public function test_chunked_upload_assembles_and_imports_aiec_and_prevents_cross_user_access(): void
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('AIEC');

        $mpHeaders = [];
        for ($i = 1; $i <= 15; $i++) {
            $mpHeaders[] = 'MP '.$i;
        }

        $headers = [
            'DATE', 'OPERATOR', 'A/C TYPE', 'A/C REG', 'A/C STATUS', 'STA', 'SHIFT',
            'TASK TYPE', 'DOC TYPE', 'STATUS', 'NO. DOC', 'CLEANING TYPE',
            'START PERFORM', 'FINISH PERFORM', ...$mpHeaders,
            'TOTAL MP', 'INDIVIDUAL MHRS', 'ACTUAL MHRS',
        ];
        $row = [
            '2026-10-14', 'BATIK AIR', 'A320', 'PK-BKF', 'RON', 'CGK', 'MALAM',
            'CLEANING', 'AIEC', 'CLOSE', 'AIEC-CHUNK-001', 'DCI',
            '22:00', '23:30',
            '231001', '231002', '', '', '', '', '', '', '', '', '', '', '', '', '',
            2, 1.50, 3.00,
        ];

        $sheet->fromArray($headers, null, 'A1');
        $sheet->fromArray($row, null, 'A2');

        $tmpXlsx = tempnam(sys_get_temp_dir(), 'chunk_aiec_').'.xlsx';
        (new Xlsx($spreadsheet))->save($tmpXlsx);
        $rawBytes = (string) file_get_contents($tmpXlsx);
        @unlink($tmpXlsx);

        $parts = str_split($rawBytes, max(1, (int) ceil(strlen($rawBytes) / 3)));
        $uploadId = 'testchunk-aiec-1234567890';

        foreach ($parts as $idx => $partContent) {
            $partTmp = tempnam(sys_get_temp_dir(), 'part_');
            file_put_contents($partTmp, $partContent);
            $uploadedPart = new UploadedFile($partTmp, 'aiec_report.xlsx', null, null, true);

            $response = $this->actingAs($this->admin)->postJson(route('uploads.chunk'), [
                'upload_id' => $uploadId,
                'chunk_index' => $idx,
                'total_chunks' => count($parts),
                'filename' => 'AIEC_REPORT_TEST.xlsx',
                'chunk' => $uploadedPart,
            ]);

            $response->assertOk();
            if ($idx < count($parts) - 1) {
                $response->assertJson(['done' => false]);
            } else {
                $response->assertJson([
                    'done' => true,
                    'token' => $uploadId,
                    'extension' => 'xlsx',
                ]);
            }
            @unlink($partTmp);
        }

        // Another user cannot resolve this upload token
        $otherUser = User::factory()->create(['status' => 'active', 'is_default_password' => false]);
        $this->assertNull(ChunkUploadResolver::resolveForUser($uploadId, (int) $otherUser->id));
        $this->assertNotNull(ChunkUploadResolver::resolveForUser($uploadId, (int) $this->admin->id));

        Livewire::actingAs($this->admin)
            ->test(ReportingIndex::class)
            ->set('activeDivision', 'aiec')
            ->set('aiecChunkToken', $uploadId)
            ->set('aiecChunkFilename', 'AIEC_REPORT_TEST.xlsx')
            ->call('importAiecExcel')
            ->assertHasNoErrors()
            ->assertSet('aiecChunkToken', '');

        $saved = AircraftCleaning::where('ref_no', 'AIEC-CHUNK-001')->first();
        $this->assertNotNull($saved);
        $this->assertSame('DCI', $saved->type);
        $this->assertEquals(3.0, (float) $saved->man_hour);

        // Temp assembled file is cleaned up automatically after import
        $this->assertNull(ChunkUploadResolver::resolveForUser($uploadId, (int) $this->admin->id));
    }

    public function test_chunked_upload_imports_dja_workbook(): void
    {
        $book = new Spreadsheet;
        $sheet = $book->getActiveSheet();
        $sheet->setTitle('DJA');
        $sheet->fromArray([
            ['REFRESH DATE', 'WG', 'AC REG', 'WO', 'WO CAT', 'WO DESCRIPTION', 'ATA', 'PLAN STA', 'PLAN DATE', 'STATUS'],
            ['2026-10-14', 'WG 10', 'PK-BKF', 'WO-CHUNK-888', 'CBM', 'REPLACE SEAT COVER 12A', '2520', 'CGK', '2026-10-14', 'OPEN'],
        ], null, 'A1');

        $tmpXlsx = tempnam(sys_get_temp_dir(), 'chunk_dja_').'.xlsx';
        (new Xlsx($book))->save($tmpXlsx);
        $rawBytes = (string) file_get_contents($tmpXlsx);
        @unlink($tmpXlsx);

        $parts = str_split($rawBytes, max(1, (int) ceil(strlen($rawBytes) / 2)));
        $uploadId = 'testchunk-dja-1234567890';

        foreach ($parts as $idx => $partContent) {
            $partTmp = tempnam(sys_get_temp_dir(), 'partd_');
            file_put_contents($partTmp, $partContent);
            $uploadedPart = new UploadedFile($partTmp, 'dja_r01.xlsx', null, null, true);

            $this->actingAs($this->admin)->postJson(route('uploads.chunk'), [
                'upload_id' => $uploadId,
                'chunk_index' => $idx,
                'total_chunks' => count($parts),
                'filename' => 'R01 DJA 14 OKTOBER 2026.xlsx',
                'chunk' => $uploadedPart,
            ])->assertOk();

            @unlink($partTmp);
        }

        Livewire::actingAs($this->admin)
            ->test(DjaIndex::class)
            ->set('djaChunkToken', $uploadId)
            ->set('djaChunkFilename', 'R01 DJA 14 OKTOBER 2026.xlsx')
            ->call('import')
            ->assertHasNoErrors()
            ->assertSet('djaChunkToken', '');

        $this->assertNotNull(DailyJobAssignment::where('task_id', 'WO-CHUNK-888')->first());
        $this->assertNull(ChunkUploadResolver::resolveForUser($uploadId, (int) $this->admin->id));
    }

    public function test_chunked_upload_imports_multiple_dja_workbooks_sequentially_and_in_batch(): void
    {
        $buildDjaBytes = static function (array $rows, string $sheetTitle = 'DJA', array $headers = ['REFRESH DATE', 'WG', 'AC REG', 'WO', 'WO CAT', 'WO DESCRIPTION', 'ATA', 'PLAN STA', 'PLAN DATE', 'STATUS']): string {
            $book = new Spreadsheet;
            $sheet = $book->getActiveSheet();
            $sheet->setTitle($sheetTitle);
            $sheet->fromArray(array_merge([$headers], $rows), null, 'A1');

            $tmp = tempnam(sys_get_temp_dir(), 'multi_dja_').'.xlsx';
            (new Xlsx($book))->save($tmp);
            $bytes = (string) file_get_contents($tmp);
            @unlink($tmp);

            return $bytes;
        };

        $uploadChunked = function (string $uploadId, string $filename, string $rawBytes): void {
            $parts = str_split($rawBytes, max(1, (int) ceil(strlen($rawBytes) / 2)));
            foreach ($parts as $idx => $partContent) {
                $partTmp = tempnam(sys_get_temp_dir(), 'partm_');
                file_put_contents($partTmp, $partContent);
                $uploadedPart = new UploadedFile($partTmp, 'dja.xlsx', null, null, true);

                $this->actingAs($this->admin)->postJson(route('uploads.chunk'), [
                    'upload_id' => $uploadId,
                    'chunk_index' => $idx,
                    'total_chunks' => count($parts),
                    'filename' => $filename,
                    'chunk' => $uploadedPart,
                ])->assertOk();

                @unlink($partTmp);
            }
        };

        $bytesOne = $buildDjaBytes([
            ['2026-10-14', 'WG 10', 'PK-BKF', 'WO-MULTI-001', 'CBM', 'REPLACE SEAT COVER 11A', '2520', 'CGK', '2026-10-14', 'OPEN'],
        ]);
        $bytesTwo = $buildDjaBytes([
            ['2026-10-15', 'WG 10', 'PK-LGP', 'WO-MULTI-002', 'CBM', 'REPAIR TRAY TABLE 14C', '2520', 'SUB', '2026-10-15', 'OPEN'],
            ['2026-10-15', 'WG 10', 'PK-SJV', 'DMI-MULTI-003', 'CBM', 'CABIN READING LIGHT 06A', '2520', 'CGK', '2026-10-15', 'OPEN'],
        ]);

        $tokenOne = 'testchunk-multi-0001-1234';
        $tokenTwo = 'testchunk-multi-0002-1234';
        $uploadChunked($tokenOne, 'R01 DJA 14 OKT.xlsx', $bytesOne);
        $uploadChunked($tokenTwo, 'R01 DJA 15 OKT.xlsx', $bytesTwo);

        $component = Livewire::actingAs($this->admin)
            ->test(DjaIndex::class)
            ->set('activeTab', 'sync')
            ->assertSeeHtml('multiple')
            ->assertSeeHtml('wire:ignore')
            ->assertSeeHtml('data-upload-url')
            ->assertSeeHtml('importSingleChunk')
            ->assertSeeHtml('this.$root')
            ->assertDontSee('this.$el.dataset.uploadUrl', false);

        $component
            ->call('importSingleChunk', $tokenOne, 'R01 DJA 14 OKT.xlsx')
            ->assertReturned(fn (array $res): bool => ($res['ok'] ?? false) === true && ($res['stored'] ?? 0) === 1);

        $component
            ->call('importSingleChunk', $tokenTwo, 'R01 DJA 15 OKT.xlsx')
            ->assertReturned(fn (array $res): bool => ($res['ok'] ?? false) === true && ($res['stored'] ?? 0) === 2);

        $component
            ->call('finishBatchImport', 2, 2, 0, 2, 3, 3, 0, 0, 0, 0, 0)
            ->assertDispatched('notify')
            ->assertSet('activeTab', 'data');

        $this->assertNotNull(DailyJobAssignment::where('task_id', 'WO-MULTI-001')->first());
        $this->assertNotNull(DailyJobAssignment::where('task_id', 'WO-MULTI-002')->first());
        $this->assertNotNull(DailyJobAssignment::where('task_id', 'DMI-MULTI-003')->first());
        $this->assertNull(ChunkUploadResolver::resolveForUser($tokenOne, (int) $this->admin->id));
        $this->assertNull(ChunkUploadResolver::resolveForUser($tokenTwo, (int) $this->admin->id));

        // Partial batch failure via djaChunkItems keeps activeTab on 'sync' while persisting valid workbooks
        $bytesThree = $buildDjaBytes([
            ['2026-10-16', 'WG 10', 'PK-WFT', 'WO-BATCH-004', 'CBM', 'INSTALL ARMREST CAP 08B', '2520', 'CGK', '2026-10-16', 'OPEN'],
        ]);
        $tokenThree = 'testchunk-batch-0003-1234';
        $uploadChunked($tokenThree, 'R01 DJA 16 OKT.xlsx', $bytesThree);

        Livewire::actingAs($this->admin)
            ->test(DjaIndex::class)
            ->set('activeTab', 'sync')
            ->set('djaChunkItems', [
                ['token' => $tokenThree, 'filename' => 'R01 DJA 16 OKT.xlsx'],
                ['token' => 'missing-token-9999-1234', 'filename' => 'MISSING.xlsx'],
            ])
            ->call('import')
            ->assertDispatched('notify')
            ->assertSet('djaChunkItems', [])
            ->assertSet('activeTab', 'sync');

        $this->assertNotNull(DailyJobAssignment::where('task_id', 'WO-BATCH-004')->first());
        $this->assertNull(ChunkUploadResolver::resolveForUser($tokenThree, (int) $this->admin->id));
    }

    public function test_reporting_supports_direct_chunk_arguments_and_layout_intercepts_livewire_dark_error_modal(): void
    {
        $uploadChunked = function (string $uploadId, string $filename, string $rawBytes): void {
            $parts = str_split($rawBytes, max(1, (int) ceil(strlen($rawBytes) / 2)));
            foreach ($parts as $idx => $partContent) {
                $partTmp = tempnam(sys_get_temp_dir(), 'partrp_');
                file_put_contents($partTmp, $partContent);
                $uploadedPart = new UploadedFile($partTmp, $filename, null, null, true);

                $this->actingAs($this->admin)->postJson(route('uploads.chunk'), [
                    'upload_id' => $uploadId,
                    'chunk_index' => $idx,
                    'total_chunks' => count($parts),
                    'filename' => $filename,
                    'chunk' => $uploadedPart,
                ])->assertOk();

                @unlink($partTmp);
            }
        };

        $makeXlsxBytes = static function (string $sheetName, array $rows): string {
            $book = new Spreadsheet;
            $sheet = $book->getActiveSheet();
            $sheet->setTitle($sheetName);
            $sheet->fromArray($rows, null, 'A1');

            $tmp = tempnam(sys_get_temp_dir(), 'rp_direct_').'.xlsx';
            (new Xlsx($book))->save($tmp);
            $bytes = (string) file_get_contents($tmp);
            @unlink($tmp);

            return $bytes;
        };

        // 1. CBM direct chunked import arguments
        $cbmToken = 'testchunk-rp-cbm-1234';
        $uploadChunked($cbmToken, 'CBM_DIRECT.xlsx', $makeXlsxBytes('DAILY REPORT', [
            ['DATE', 'REG A/C', 'STA', 'DOC TYPE', 'STATUS', 'NO. DOC', 'ACTION TAKEN / REASON'],
            ['2026-10-18', 'PK-BKF', 'CGK', 'WO', 'CLOSED', 'WO-DIRECT-001', 'REPLACED SEATBELT'],
        ]));

        // 2. Painting direct chunked import arguments
        $paintToken = 'testchunk-rp-paint-1234';
        $uploadChunked($paintToken, 'PAINT_DIRECT.xlsx', $makeXlsxBytes('PAINTING REPORT', [
            ['DATE', 'OPERATOR', 'AC TYPE', 'AC REG', 'AC STATUS', 'STATION', 'SHIFT', 'TASK TYPE', 'DOC TYPE', 'DOC NUMBER', 'STATUS', 'DEFECT FINDING', 'ACTION TAKEN'],
            ['2026-10-18', 'LION AIR', 'A320', 'PK-SJV', 'RON', 'CGK', 'NIGHT', 'REPAINT', 'PPO', 'P-DIRECT-001', 'CLOSED', 'PEEL OFF', 'REPAINTED'],
        ]));

        // 3. AIEC direct chunked import arguments (including single sheet named DAILY REPORT)
        $aiecToken = 'testchunk-rp-aiec-1234';
        $uploadChunked($aiecToken, 'AIEC_DIRECT.xlsx', $makeXlsxBytes('DAILY REPORT', [
            ['DATE', 'OPERATOR', 'A/C TYPE', 'REG A/C', 'A/C STATUS', 'STA', 'SHIFT', 'TASK TYPE', 'DOC TYPE', 'STATUS', 'NO. DOC', 'ACTION TAKEN / REASON'],
            ['2026-10-18', 'BATIK AIR', 'A320', 'PK-LGP', 'RON', 'CGK', 'MALAM', 'CLEANING', 'AIEC', 'CLOSE', 'AIEC-DIRECT-001', 'DCI'],
        ]));

        Livewire::actingAs($this->admin)
            ->test(ReportingIndex::class)
            ->call('importCbmExcel', $cbmToken, 'CBM_DIRECT.xlsx')
            ->assertHasNoErrors()
            ->assertSet('errorMessage', '')
            ->call('setDivision', 'painting')
            ->call('importPaintingExcel', $paintToken, 'PAINT_DIRECT.xlsx')
            ->assertHasNoErrors()
            ->assertSet('errorMessage', '')
            ->call('setDivision', 'aiec')
            ->call('importAiecExcel', $aiecToken, 'AIEC_DIRECT.xlsx')
            ->assertHasNoErrors()
            ->assertSet('errorMessage', '');

        $this->assertTrue(AircraftCleaning::where('ref_no', 'AIEC-DIRECT-001')->exists());
        $this->assertNull(ChunkUploadResolver::resolveForUser($cbmToken, (int) $this->admin->id));
        $this->assertNull(ChunkUploadResolver::resolveForUser($paintToken, (int) $this->admin->id));
        $this->assertNull(ChunkUploadResolver::resolveForUser($aiecToken, (int) $this->admin->id));

        // Layout renders the Livewire HTTP error interceptor that prevents raw #livewire-error dark modal
        $this->actingAs($this->admin)
            ->get(route('modules.reporting'))
            ->assertOk()
            ->assertSee('handleLivewireHttpError', false)
            ->assertSee('cbmDirectChunkUploader', false);
    }

    public function test_cbm_chunked_import_supports_step_by_step_sheet_processing(): void
    {
        $book = new Spreadsheet;
        $woSheet = $book->getActiveSheet();
        $woSheet->setTitle('WO');
        $woSheet->fromArray([
            ['DATE', 'REG A/C', 'STA', 'DOC TYPE', 'STATUS', 'NO. DOC', 'ACTION TAKEN / REASON'],
            ['2026-10-19', 'PK-BKF', 'CGK', 'WO', 'CLOSED', 'WO-STEP-001', 'CHECKED GEAR'],
        ], null, 'A1');

        $dmiSheet = $book->createSheet();
        $dmiSheet->setTitle('DMI');
        $dmiSheet->fromArray([
            ['DATE', 'REG A/C', 'STA', 'DOC TYPE', 'STATUS', 'NO. DOC', 'ACTION TAKEN / REASON'],
            ['2026-10-19', 'PK-LUV', 'CGK', 'DMI', 'CLOSED', 'DMI-STEP-001', 'RECTIFIED READING'],
        ], null, 'A1');

        $tmp = tempnam(sys_get_temp_dir(), 'cbm_multi_').'.xlsx';
        (new Xlsx($book))->save($tmp);
        $rawBytes = (string) file_get_contents($tmp);
        @unlink($tmp);

        $token = 'testchunk-cbm-step-0001';
        $partTmp = tempnam(sys_get_temp_dir(), 'partstep_');
        file_put_contents($partTmp, $rawBytes);
        $uploadedPart = new UploadedFile($partTmp, 'CBM_MULTI.xlsx', null, null, true);

        $this->actingAs($this->admin)->postJson(route('uploads.chunk'), [
            'upload_id' => $token,
            'chunk_index' => 0,
            'total_chunks' => 1,
            'filename' => 'CBM_MULTI.xlsx',
            'chunk' => $uploadedPart,
        ])->assertOk();
        @unlink($partTmp);

        Livewire::actingAs($this->admin)
            ->test(ReportingIndex::class)
            ->call('prepareCbmImport', $token, 'CBM_MULTI.xlsx')
            ->assertReturned(['ok' => true, 'sheets' => ['WO', 'DMI'], 'total' => 2])
            ->call('processCbmImportSheet', $token, 0)
            ->assertReturned(['ok' => true, 'sheet' => 'WO', 'saved' => 1])
            ->call('processCbmImportSheet', $token, 1)
            ->assertReturned(['ok' => true, 'sheet' => 'DMI', 'saved' => 1])
            ->call('finishCbmImport', $token)
            ->assertHasNoErrors()
            ->assertSet('errorMessage', '')
            ->assertDispatched('notify');

        $this->assertTrue(WoLog::where('wo_number', 'WO-STEP-001')->exists());
        $this->assertTrue(DmiLog::where('dmi_number', 'DMI-STEP-001')->exists());
        $this->assertNull(ChunkUploadResolver::resolveForUser($token, (int) $this->admin->id));
    }
}

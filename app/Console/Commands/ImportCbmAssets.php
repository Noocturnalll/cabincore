<?php

namespace App\Console\Commands;

use App\Models\Asset;
use App\Models\AssetAssignment;
use App\Models\AssetRequest;
use App\Models\Employee;
use Illuminate\Console\Command;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date;

class ImportCbmAssets extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'cbm:import-assets {--fresh : Kosongkan data aset & pengajuan sebelum import}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Import data Database Asset dan Pengajuan Aset General dari file Excel CBM';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $fresh = (bool) $this->option('fresh');

        if ($fresh) {
            $this->warn('Mengosongkan data Asset & Asset Requests existing...');
            AssetAssignment::query()->forceDelete();
            AssetRequest::withTrashed()->forceDelete();
            Asset::withTrashed()->forceDelete();
        }

        $this->importAssets();
        $this->importRequests();

        $this->info('Selesai mengimpor seluruh data aset!');

        return Command::SUCCESS;
    }

    private function importAssets(): void
    {
        $filePath = base_path('files/Database Asset (1).xlsx');
        if (! file_exists($filePath)) {
            $this->error("File tidak ditemukan: {$filePath}");

            return;
        }

        $this->info("Memproses: {$filePath}");
        $spreadsheet = IOFactory::load($filePath);
        $sheet = $spreadsheet->getActiveSheet();
        $highestRow = $sheet->getHighestRow();

        $imported = 0;
        $updated = 0;

        for ($r = 2; $r <= $highestRow; $r++) {
            $ts = $sheet->getCell('A'.$r)->getValue();
            $name = trim((string) $sheet->getCell('B'.$r)->getValue());
            $idNum = trim((string) $sheet->getCell('C'.$r)->getValue());
            $assetName = trim((string) $sheet->getCell('D'.$r)->getValue());
            $barcode = trim((string) $sheet->getCell('E'.$r)->getValue());
            $year = trim((string) $sheet->getCell('F'.$r)->getValue());
            $roomName = trim((string) $sheet->getCell('G'.$r)->getValue());
            $roomCode = trim((string) $sheet->getCell('H'.$r)->getValue());
            $color = trim((string) $sheet->getCell('I'.$r)->getValue());
            $brand = trim((string) $sheet->getCell('J'.$r)->getValue());
            $userType = trim((string) $sheet->getCell('K'.$r)->getValue());
            $type = trim((string) $sheet->getCell('L'.$r)->getValue());

            if (empty($assetName) && empty($barcode)) {
                continue;
            }

            // Normalisasi barcode / kode
            $code = ! empty($barcode) && $barcode !== '-' ? $barcode : 'AST-'.($year ?: '2025').'-'.str_pad((string) $r, 4, '0', STR_PAD_LEFT);

            // Deteksi stasiun dari lokasi / barcode
            $station = $this->resolveStation($roomName, $roomCode, $code);

            // Deteksi kategori
            $category = $this->resolveCategory($assetName, $type);

            // Tanggal perolehan
            $acquiredAt = is_numeric($ts) ? Date::excelToDateTimeObject($ts)->format('Y-m-d') : ($year ? "{$year}-01-01" : null);

            $asset = Asset::updateOrCreate(
                ['code' => $code],
                [
                    'barcode' => ! empty($barcode) && $barcode !== '-' ? $barcode : $code,
                    'name' => $assetName ?: 'ASSET LAINNYA',
                    'type' => $type !== 'NO' && $type !== '-' ? $type : null,
                    'brand' => $brand !== 'NO' && $brand !== '-' ? $brand : null,
                    'color' => $color !== 'NO' && $color !== '-' ? $color : null,
                    'year' => $year ?: null,
                    'user_type' => strtoupper($userType) === 'PUBLIC' ? 'PUBLIC' : 'PERSONAL',
                    'pic_name' => $name ?: null,
                    'pic_id_number' => $idNum ?: null,
                    'room_name' => $roomName ?: null,
                    'room_code' => $roomCode ?: null,
                    'category' => $category,
                    'condition' => 'GOOD',
                    'item_state' => 'NEW',
                    'station' => $station,
                    'qty_total' => 1,
                    'unit' => 'unit',
                    'acquired_at' => $acquiredAt,
                ]
            );

            // Jika pemegang adalah personal dan ada nama/NIK, catat assignment
            if ($asset->user_type === 'PERSONAL' && ! empty($name)) {
                $employee = ! empty($idNum) ? Employee::where('nik', $idNum)->first() : null;
                AssetAssignment::updateOrCreate(
                    [
                        'asset_id' => $asset->id,
                        'holder_type' => 'employee',
                        'holder_name' => $name,
                    ],
                    [
                        'employee_id' => $employee?->id,
                        'qty' => 1,
                        'assigned_at' => $acquiredAt ?: now()->toDateString(),
                        'notes' => 'Tercatat sebagai pemegang di Database Asset',
                    ]
                );
            }

            if ($asset->wasRecentlyCreated) {
                $imported++;
            } else {
                $updated++;
            }
        }

        $this->info("Database Asset: {$imported} baru dibuat, {$updated} diperbarui (Total baris diproses: {$highestRow}).");
    }

    private function importRequests(): void
    {
        $filePath = base_path('files/files/List pengajuan asset General & IT.xlsx');
        if (! file_exists($filePath)) {
            $this->error("File tidak ditemukan: {$filePath}");

            return;
        }

        $this->info("Memproses: {$filePath}");
        $spreadsheet = IOFactory::load($filePath);
        $sheet = $spreadsheet->getActiveSheet();
        $highestRow = $sheet->getHighestRow();

        $imported = 0;
        $updated = 0;

        for ($r = 2; $r <= $highestRow; $r++) {
            $no = $sheet->getCell('A'.$r)->getValue();
            $ts = $sheet->getCell('B'.$r)->getValue();
            $name = trim((string) $sheet->getCell('C'.$r)->getValue());
            $idNum = trim((string) $sheet->getCell('D'.$r)->getValue());
            $assetName = trim((string) $sheet->getCell('E'.$r)->getValue());
            $barcode = trim((string) $sheet->getCell('F'.$r)->getValue());
            $barcode = ltrim($barcode, "'");
            $rawYear = trim((string) $sheet->getCell('G'.$r)->getValue());
            $year = preg_match('/^\d{4}$/', $rawYear) ? $rawYear : '2026';
            $roomName = trim((string) $sheet->getCell('H'.$r)->getValue());
            $roomCode = trim((string) $sheet->getCell('I'.$r)->getValue());
            $color = trim((string) $sheet->getCell('J'.$r)->getValue());
            $brand = trim((string) $sheet->getCell('K'.$r)->getValue());
            $userType = trim((string) $sheet->getCell('L'.$r)->getValue());
            $type = trim((string) $sheet->getCell('M'.$r)->getValue());
            $remarks = trim((string) $sheet->getCell('N'.$r)->getValue());

            if (empty($assetName) && empty($type)) {
                continue;
            }

            $reqNo = ! empty($barcode) && $barcode !== '-' ? $barcode : 'REQ-'.$year.'-'.str_pad((string) $no, 3, '0', STR_PAD_LEFT);
            $reqDate = is_numeric($ts) ? Date::excelToDateTimeObject($ts)->format('Y-m-d H:i:s') : "{$year}-01-01 00:00:00";

            // Tentukan status
            $status = 'PROSES PENGAJUAN';
            $upperRem = strtoupper($remarks);
            if (str_contains($upperRem, 'SUDAH DITERIMA') && ! str_contains($upperRem, 'BELUM')) {
                $status = 'SUDAH DITERIMA';
            } elseif (str_contains($upperRem, 'BELUM') || str_contains($upperRem, 'SEBAGIAN')) {
                $status = 'SEBAGIAN DITERIMA';
            }

            // Kategori: jika type komputer, license, hp -> IT, lainnya GENERAL
            $upperType = strtoupper($type);
            $upperAsset = strtoupper($assetName);
            $category = (str_contains($upperType, 'KOMPUTER') || str_contains($upperType, 'HP') || str_contains($upperType, 'LICENSE') || str_contains($upperAsset, 'KOMPUTER') || str_contains($upperAsset, 'HP CUG')) ? 'IT' : 'GENERAL';

            $req = AssetRequest::updateOrCreate(
                [
                    'request_no' => $reqNo,
                    'title' => $assetName ?: $type,
                ],
                [
                    'request_date' => $reqDate,
                    'requester_name' => $name ?: null,
                    'requester_id_number' => $idNum ?: null,
                    'item_type' => $type ?: null,
                    'category' => $category,
                    'brand' => $brand !== '-' && $brand !== 'NO' ? $brand : null,
                    'color' => $color !== '-' && $color !== 'NO' ? $color : null,
                    'year' => $year ?: '2026',
                    'room_name' => $roomName ?: null,
                    'room_code' => $roomCode ?: null,
                    'user_type' => strtoupper($userType) === 'PERSONAL' || strtoupper($userType) === 'PERSONEL' ? 'PERSONAL' : 'PUBLIC',
                    'status' => $status,
                    'remarks' => $remarks ?: null,
                ]
            );

            if ($req->wasRecentlyCreated) {
                $imported++;
            } else {
                $updated++;
            }
        }

        $this->info("Pengajuan Aset General: {$imported} baru dibuat, {$updated} diperbarui (Total baris diproses: {$highestRow}).");
    }

    private function resolveStation(?string $roomName, ?string $roomCode, string $code): string
    {
        $haystack = strtoupper(($roomName ?? '').' '.($roomCode ?? '').' '.$code);
        if (str_contains($haystack, 'BTH')) {
            return 'BTH';
        }
        if (str_contains($haystack, 'PLM')) {
            return 'PLM';
        }
        if (str_contains($haystack, 'SUB') || str_contains($haystack, 'APOSUB')) {
            return 'SUB';
        }
        if (str_contains($haystack, 'PKU')) {
            return 'PKU';
        }
        if (str_contains($haystack, 'PDG')) {
            return 'PDG';
        }
        if (str_contains($haystack, 'DPS')) {
            return 'DPS';
        }
        if (str_contains($haystack, 'KNO')) {
            return 'KNO';
        }
        if (str_contains($haystack, 'UPG')) {
            return 'UPG';
        }

        return 'CGK';
    }

    private function resolveCategory(string $assetName, string $type): string
    {
        $haystack = strtoupper($assetName.' '.$type);
        if (str_contains($haystack, 'LAPTOP') || str_contains($haystack, 'NOTEBOOK') || str_contains($haystack, 'CPU') || str_contains($haystack, 'KOMPUTER') || str_contains($haystack, 'MONITOR') || str_contains($haystack, 'PRINTER') || str_contains($haystack, 'WPS') || str_contains($haystack, 'CAMERA') || str_contains($haystack, 'ROUTER') || str_contains($haystack, 'ACCESS POINT') || str_contains($haystack, 'TP-LINK')) {
            return 'IT';
        }
        if (str_contains($haystack, 'HANDY TALKIE') || str_contains($haystack, 'HT') || str_contains($haystack, 'MULTIMETER') || str_contains($haystack, 'TOOLKIT') || str_contains($haystack, 'GENSET') || str_contains($haystack, 'FIREX')) {
            return 'TOOLS';
        }

        return 'GENERAL';
    }
}

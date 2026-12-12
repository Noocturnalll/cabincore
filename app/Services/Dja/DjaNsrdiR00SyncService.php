<?php

namespace App\Services\Dja;

use App\Models\DjaNsrdiR00;
use App\Models\NsrdiLog;
use App\Models\SheetSyncLog;
use App\Models\SyncSetting;
use App\Services\Audit\AocResolver;
use App\Services\GoogleSheetsReader;
use Google\Service\Sheets\BatchUpdateValuesRequest;
use Google\Service\Sheets\ValueRange;
use Illuminate\Support\Facades\Log;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;

class DjaNsrdiR00SyncService
{
    public const NSRDI_TAB_PATTERNS = [
        'DJA NSRDI',
        'DJA NSRD',
        'NSRDI R00',
        'DJA NSRDI R00',
        'NSRDI',
    ];

    private const HEADERS = [
        'nsrdi_number' => ['NSRDI', 'NSRDI NO', 'NSRDI NUMBER', 'DOC NO', 'NO DOC', 'TASK ID', 'NO NSRDI'],
        'aircraft_registration' => ['AC REG', 'A/C REG', 'REG', 'AIRCRAFT REG', 'AIRCRAFT REGISTRATION'],
        'description' => ['FINDING DESCRIPTION', 'FINDING DESC', 'DESCRIPTION', 'DEFECT DESCRIPTION', 'URAIAN PEKERJAAN', 'DESKRIPSI', 'TASK DESCRIPTION'],
        'part_number' => ['PART NUMBER', 'PN', 'PART NO', 'PN REQUIRED'],
        'part_description' => ['PART DESCRIPTION', 'PART DESC', 'PART NAME', 'P/N DESC', 'DESCRIPTION PART'],
        'plan_station' => ['PLAN STA', 'PLAN STATION', 'PLAN STN', 'STATION', 'STA', 'ACT STA'],
        'plan_date' => ['PLAN DATE', 'DATE PLAN', 'PLANNING DATE', 'TGL PLAN', 'TANGGAL PLAN'],
        'report_date' => ['REPORT DATE', 'REPORTED DATE', 'TGL REPORT'],
        'due_date' => ['DUE DATE', 'DUE DATE NSRDI', 'TGL DUE'],
        'category' => ['CATEGORY', 'CAT', 'KATEGORI', 'TRADE', 'DIVISI'],
        'aoc' => ['AOC', 'OPERATOR'],
        'status' => ['STATUS KESIAPAN', 'KESIAPAN', 'STATUS R00', 'READY', 'STATUS PART', 'STATUS'],
        'remarks' => ['REMARKS KESIAPAN', 'REMARK KESIAPAN', 'REMARKS R00', 'REMARK R00', 'REMARKS', 'REMARK', 'KETERANGAN'],
    ];

    public function __construct(
        protected ?GoogleSheetsReader $reader = null,
        protected ?AocResolver $aocResolver = null,
    ) {
        $this->reader ??= app(GoogleSheetsReader::class);
        $this->aocResolver ??= app(AocResolver::class);
    }

    public static function extractSpreadsheetId(string $input): string
    {
        $input = trim($input);
        if (preg_match('/\/spreadsheets\/d\/([a-zA-Z0-9-_]+)/', $input, $matches)) {
            return $matches[1];
        }

        return $input;
    }

    /**
     * Locate the targeted NSRDI tab in the given spreadsheet.
     */
    public function findNsrdiTab(string $spreadsheetId): ?string
    {
        if (! $this->reader->isReady()) {
            return null;
        }

        try {
            $titles = $this->reader->tabTitles($spreadsheetId);
            foreach ($titles as $title) {
                $upper = strtoupper(trim($title));
                foreach (self::NSRDI_TAB_PATTERNS as $pattern) {
                    if (str_contains($upper, $pattern)) {
                        return $title;
                    }
                }
            }

            return null;
        } catch (\Throwable $e) {
            Log::error('findNsrdiTab error: '.$e->getMessage());

            return null;
        }
    }

    /**
     * Pull and sync only the NSRDI tab from Google Sheets into dja_nsrdi_r00s.
     * Non-destructive: preserves existing records and existing manual user edits.
     *
     * @return array{success: bool, message: string, total_read: int, created: int, updated: int, matched_daily_report: int}
     */
    public function syncFromGss(string $spreadsheetInput, ?string $targetDate = null): array
    {
        $spreadsheetId = self::extractSpreadsheetId($spreadsheetInput);

        if (! $this->reader->isReady()) {
            return [
                'success' => false,
                'message' => 'Integrasi Google Sheets API belum terkonfigurasi pada server.',
                'total_read' => 0,
                'created' => 0,
                'updated' => 0,
                'matched_daily_report' => 0,
            ];
        }

        $tabTitle = $this->findNsrdiTab($spreadsheetId);
        if (! $tabTitle) {
            return [
                'success' => false,
                'message' => "Tab sheet 'NSRDI' atau 'DJA NSRDI' tidak ditemukan di dokumen Google Spreadsheet ini. Sheet lain (WO/DMI) diabaikan.",
                'total_read' => 0,
                'created' => 0,
                'updated' => 0,
                'matched_daily_report' => 0,
            ];
        }

        try {
            $values = $this->reader->values($spreadsheetId, $tabTitle);
            if (empty($values)) {
                return [
                    'success' => false,
                    'message' => "Tab '{$tabTitle}' kosong atau tidak memiliki data.",
                    'total_read' => 0,
                    'created' => 0,
                    'updated' => 0,
                    'matched_daily_report' => 0,
                ];
            }

            // Find header row
            $headerScan = $this->reader->locateHeader($values, DjaRowMapper::knownHeaders(), 2, 20);
            if (! $headerScan) {
                return [
                    'success' => false,
                    'message' => "Header kolom pada tab '{$tabTitle}' tidak dikenali.",
                    'total_read' => 0,
                    'created' => 0,
                    'updated' => 0,
                    'matched_daily_report' => 0,
                ];
            }

            $headerIndex = $headerScan['index'];
            $headerMap = $headerScan['map'];
            $colMap = $this->resolveColumns($headerMap);

            if (! isset($colMap['nsrdi_number'])) {
                return [
                    'success' => false,
                    'message' => "Kolom nomor dokumen NSRDI (NSRDI / TASK ID) tidak ditemukan pada tab '{$tabTitle}'.",
                    'total_read' => 0,
                    'created' => 0,
                    'updated' => 0,
                    'matched_daily_report' => 0,
                ];
            }

            // Sheet default date fallback (from sheet title, targetDate, or today)
            $sheetTitle = $this->reader->spreadsheetTitle($spreadsheetId);
            $extractedDate = GoogleSheetsReader::extractDateFromText($sheetTitle);
            $fallbackPlanDate = $targetDate ?: ($extractedDate ?: now()->toDateString());

            // Preload Closed NSRDI from Daily Report & CML for mix & match
            $closedDailyReportLogs = collect();

            NsrdiLog::query()
                ->whereNotNull('nsrdi_number')
                ->whereRaw('LOWER(status) = ?', ['closed'])
                ->get(['nsrdi_number', 'close_date', 'plan_date', 'report_date', 'updated_at'])
                ->each(function (NsrdiLog $log) use ($closedDailyReportLogs) {
                    $key = strtoupper(preg_replace('/[^A-Z0-9]/', '', (string) $log->nsrdi_number));
                    if ($key !== '' && ! $closedDailyReportLogs->has($key)) {
                        $closedDailyReportLogs->put($key, (object) [
                            'closed_date' => $log->close_date ?? ($log->plan_date ?? ($log->report_date ?? $log->updated_at?->toDateString())),
                        ]);
                    }
                });

            \App\Models\CmlLog::query()
                ->whereNotNull('no_doc')
                ->whereRaw('LOWER(status) = ?', ['closed'])
                ->get(['no_doc', 'date', 'updated_at'])
                ->each(function (\App\Models\CmlLog $log) use ($closedDailyReportLogs) {
                    $key = strtoupper(preg_replace('/[^A-Z0-9]/', '', (string) $log->no_doc));
                    if ($key !== '' && ! $closedDailyReportLogs->has($key)) {
                        $closedDailyReportLogs->put($key, (object) [
                            'closed_date' => $log->date ?? $log->updated_at?->toDateString(),
                        ]);
                    }
                });

            $totalRead = 0;
            $created = 0;
            $updated = 0;
            $matchedCount = 0;

            $dataRows = array_slice($values, $headerIndex + 1, null, true);

            foreach ($dataRows as $rowIdx => $row) {
                $nsrdiNo = trim((string) ($row[$colMap['nsrdi_number']] ?? ''));
                if ($nsrdiNo === '' || $nsrdiNo === '-') {
                    continue;
                }

                $reg = strtoupper(trim((string) ($row[$colMap['aircraft_registration'] ?? -1] ?? '')));
                if ($reg === '' || $reg === '-') {
                    continue;
                }

                $totalRead++;

                $desc = trim((string) ($row[$colMap['description'] ?? -1] ?? ''));
                $pn = trim((string) ($row[$colMap['part_number'] ?? -1] ?? ''));
                $pDesc = trim((string) ($row[$colMap['part_description'] ?? -1] ?? ''));
                $sta = strtoupper(trim((string) ($row[$colMap['plan_station'] ?? -1] ?? '')));
                $rawAoc = trim((string) ($row[$colMap['aoc'] ?? -1] ?? ''));
                $cat = strtoupper(trim((string) ($row[$colMap['category'] ?? -1] ?? '')));
                $category = str_contains($cat, 'PAINT') ? 'PAINTING' : 'CBM';

                // Resolve AOC
                $resolvedAoc = $this->aocResolver->resolve($reg, $rawAoc)?->code ?? $this->normalizeAocCode($rawAoc, $reg);

                // Dates
                $rawPlanDate = $row[$colMap['plan_date'] ?? -1] ?? null;
                $rowPlanDate = GoogleSheetsReader::parseDate($rawPlanDate) ?: $fallbackPlanDate;
                $rowReportDate = GoogleSheetsReader::parseDate($row[$colMap['report_date'] ?? -1] ?? null);
                $rowDueDate = GoogleSheetsReader::parseDate($row[$colMap['due_date'] ?? -1] ?? null);

                // Initial sheet status & remarks if available
                $sheetStatusRaw = strtoupper(trim((string) ($row[$colMap['status'] ?? -1] ?? '')));
                $sheetRemarks = trim((string) ($row[$colMap['remarks'] ?? -1] ?? ''));

                $initialReadiness = DjaNsrdiR00::STATUS_PENDING;
                if ($sheetStatusRaw === 'OK' || str_contains($sheetStatusRaw, 'READY')) {
                    $initialReadiness = DjaNsrdiR00::STATUS_OK;
                } elseif ($sheetStatusRaw === 'NOT OK' || str_contains($sheetStatusRaw, 'HOLD') || str_contains($sheetStatusRaw, 'NO SPARE')) {
                    $initialReadiness = DjaNsrdiR00::STATUS_NOT_OK;
                }

                // Mix & match with Daily Report
                $normalizedKey = strtoupper(preg_replace('/[^A-Z0-9]/', '', $nsrdiNo));
                $isMatched = $closedDailyReportLogs->has($normalizedKey);
                $closedDate = null;
                if ($isMatched) {
                    $matchedLog = $closedDailyReportLogs->get($normalizedKey);
                    $closedDate = $matchedLog->closed_date ?? null;
                    $matchedCount++;
                }

                $gssRowIndex = $rowIdx + 1; // 1-based index in GSS

                // Non-destructive upsert
                $cleanPlanDate = substr((string) $rowPlanDate, 0, 10);
                $existing = DjaNsrdiR00::whereDate('plan_date', $cleanPlanDate)
                    ->where('nsrdi_number', $nsrdiNo)
                    ->where('aircraft_registration', $reg)
                    ->first();

                if (! $existing && $normalizedKey !== '') {
                    $existing = DjaNsrdiR00::whereDate('plan_date', $cleanPlanDate)
                        ->where('aircraft_registration', $reg)
                        ->get()
                        ->first(fn (DjaNsrdiR00 $candidate) => strtoupper(preg_replace('/[^A-Z0-9]/', '', (string) $candidate->nsrdi_number)) === $normalizedKey);
                }

                if ($existing) {
                    $updatePayload = [
                        'aoc' => $resolvedAoc,
                        'description' => $desc ?: $existing->description,
                        'category' => $category,
                        'part_number' => $pn ?: $existing->part_number,
                        'part_description' => $pDesc ?: $existing->part_description,
                        'plan_station' => $sta ?: $existing->plan_station,
                        'report_date' => $rowReportDate ?: $existing->report_date,
                        'due_date' => $rowDueDate ?: $existing->due_date,
                        'gss_row_index' => $gssRowIndex,
                        'spreadsheet_id' => $spreadsheetId,
                        'is_matched_daily_report' => $isMatched,
                        'daily_report_closed_date' => $closedDate,
                        'raw_payload' => $row,
                    ];

                    // PRESERVE user manual edits! Only adopt sheet status/remarks if NOT edited by user yet
                    if (! $existing->is_manual_edited) {
                        if ($initialReadiness !== DjaNsrdiR00::STATUS_PENDING) {
                            $updatePayload['readiness_status'] = $initialReadiness;
                        }
                        if ($sheetRemarks !== '') {
                            $updatePayload['readiness_remarks'] = $sheetRemarks;
                        }
                    }

                    $existing->update($updatePayload);
                    $updated++;
                } else {
                    DjaNsrdiR00::create([
                        'plan_date' => $cleanPlanDate,
                        'nsrdi_number' => $nsrdiNo,
                        'aircraft_registration' => $reg,
                        'aoc' => $resolvedAoc,
                        'description' => $desc,
                        'category' => $category,
                        'part_number' => $pn,
                        'part_description' => $pDesc,
                        'plan_station' => $sta,
                        'report_date' => $rowReportDate,
                        'due_date' => $rowDueDate,
                        'readiness_status' => $initialReadiness,
                        'readiness_remarks' => $sheetRemarks ?: null,
                        'is_manual_edited' => false,
                        'is_matched_daily_report' => $isMatched,
                        'daily_report_closed_date' => $closedDate,
                        'gss_row_index' => $gssRowIndex,
                        'spreadsheet_id' => $spreadsheetId,
                        'raw_payload' => $row,
                    ]);
                    $created++;
                }
            }

            SyncSetting::recordResult(
                SyncSetting::DjaR00,
                true,
                "Sync NSRDI R00 berhasil: {$totalRead} baris terbaca ({$created} baru, {$updated} diperbarui, {$matchedCount} match Daily Report)."
            );

            return [
                'success' => true,
                'message' => "Sync NSRDI R00 berhasil dari tab '{$tabTitle}': {$totalRead} baris ({$created} baru, {$updated} tersimpan, {$matchedCount} match Daily Report).",
                'total_read' => $totalRead,
                'created' => $created,
                'updated' => $updated,
                'matched_daily_report' => $matchedCount,
            ];
        } catch (\Throwable $e) {
            Log::error('DJA NSRDI R00 sync failed: '.$e->getMessage(), ['trace' => $e->getTraceAsString()]);
            SyncSetting::recordResult(SyncSetting::DjaR00, false, 'Gagal sync: '.$e->getMessage());

            return [
                'success' => false,
                'message' => 'Gagal menyinkronkan data NSRDI R00: '.$e->getMessage(),
                'total_read' => 0,
                'created' => 0,
                'updated' => 0,
                'matched_daily_report' => 0,
            ];
        }
    }

    /**
     * Write user's OK / NOT OK decision and remarks back to Google Spreadsheet.
     * Note: Does NOT send green match indicators; only writes readiness_status and readiness_remarks.
     */
    public function writeBackToGss(DjaNsrdiR00 $record): bool
    {
        $spreadsheetId = $record->spreadsheet_id ?: SyncSetting::spreadsheetIdFor(SyncSetting::DjaR00);
        if (! $spreadsheetId || ! $this->reader->isReady()) {
            return false;
        }

        $tabTitle = $this->findNsrdiTab($spreadsheetId);
        if (! $tabTitle) {
            return false;
        }

        try {
            $values = $this->reader->values($spreadsheetId, $tabTitle);
            if (empty($values)) {
                return false;
            }

            $headerScan = $this->reader->locateHeader($values, DjaRowMapper::knownHeaders(), 2, 20);
            if (! $headerScan) {
                return false;
            }

            $headerIndex = $headerScan['index'];
            $colMap = $this->resolveColumns($headerScan['map']);

            $statusColIdx = $colMap['status'] ?? null;
            $remarksColIdx = $colMap['remarks'] ?? null;

            // If dedicated readiness columns are missing in header, append them to the header row
            $headerRow = $values[$headerIndex] ?? [];
            $updates = [];

            if ($statusColIdx === null) {
                $statusColIdx = count($headerRow);
                $colLetter = Coordinate::stringFromColumnIndex($statusColIdx + 1);
                $headerRowNumber = $headerIndex + 1;
                $updates[] = new ValueRange([
                    'range' => "'{$tabTitle}'!{$colLetter}{$headerRowNumber}",
                    'values' => [['STATUS KESIAPAN']],
                ]);
            }

            if ($remarksColIdx === null) {
                $remarksColIdx = $statusColIdx + 1;
                $colLetter = Coordinate::stringFromColumnIndex($remarksColIdx + 1);
                $headerRowNumber = $headerIndex + 1;
                $updates[] = new ValueRange([
                    'range' => "'{$tabTitle}'!{$colLetter}{$headerRowNumber}",
                    'values' => [['REMARKS KESIAPAN']],
                ]);
            }

            // Find matching row in sheet
            $targetRowNumber = null;
            $docColIdx = $colMap['nsrdi_number'] ?? 3;

            // Check if existing gss_row_index is still valid
            if ($record->gss_row_index && isset($values[$record->gss_row_index - 1])) {
                $checkRow = $values[$record->gss_row_index - 1];
                if (trim((string) ($checkRow[$docColIdx] ?? '')) === $record->nsrdi_number) {
                    $targetRowNumber = $record->gss_row_index;
                }
            }

            // Fallback: scan for matching document number
            if (! $targetRowNumber) {
                foreach (array_slice($values, $headerIndex + 1, null, true) as $idx => $r) {
                    if (trim((string) ($r[$docColIdx] ?? '')) === $record->nsrdi_number) {
                        $targetRowNumber = $idx + 1;
                        $record->update(['gss_row_index' => $targetRowNumber]);
                        break;
                    }
                }
            }

            if (! $targetRowNumber) {
                Log::warning("writeBackToGss: Document {$record->nsrdi_number} not found in GSS tab '{$tabTitle}'.");

                return false;
            }

            // Prepare cell updates for status & remarks
            $statusColLetter = Coordinate::stringFromColumnIndex($statusColIdx + 1);
            $remarksColLetter = Coordinate::stringFromColumnIndex($remarksColIdx + 1);

            $updates[] = new ValueRange([
                'range' => "'{$tabTitle}'!{$statusColLetter}{$targetRowNumber}",
                'values' => [[(string) $record->readiness_status]],
            ]);

            $updates[] = new ValueRange([
                'range' => "'{$tabTitle}'!{$remarksColLetter}{$targetRowNumber}",
                'values' => [[(string) ($record->readiness_remarks ?? '')]],
            ]);

            $batchRequest = new BatchUpdateValuesRequest([
                'valueInputOption' => 'USER_ENTERED',
                'data' => $updates,
            ]);

            $this->reader->service()->spreadsheets_values->batchUpdate($spreadsheetId, $batchRequest);

            SheetSyncLog::note(
                'push',
                'success',
                'nsrdi_r00',
                $record->nsrdi_number,
                "Tulis balik R00 ke GSS berhasil: {$record->readiness_status} ({$record->readiness_remarks})",
                ['status' => $record->readiness_status, 'remarks' => $record->readiness_remarks]
            );

            return true;
        } catch (\Throwable $e) {
            Log::error('writeBackToGss failed: '.$e->getMessage());
            SheetSyncLog::note(
                'push',
                'failed',
                'nsrdi_r00',
                $record->nsrdi_number,
                'Gagal menulis balik ke GSS: '.$e->getMessage(),
                ['error' => $e->getMessage()]
            );

            return false;
        }
    }

    /**
     * Resolve header mapping into field => column index.
     *
     * @param  array<string, int>  $headerMap
     * @return array<string, int>
     */
    private function resolveColumns(array $headerMap): array
    {
        $cols = [];
        foreach (self::HEADERS as $field => $aliases) {
            foreach ($aliases as $alias) {
                $norm = GoogleSheetsReader::normalizeName($alias);
                if (isset($headerMap[$norm])) {
                    $cols[$field] = $headerMap[$norm];
                    break;
                }
            }
        }

        return $cols;
    }

    private function normalizeAocCode(?string $operator, ?string $reg): ?string
    {
        $op = strtoupper(trim((string) $operator));
        if ($op === 'JT' || (str_contains($op, 'LION') && ! str_contains($op, 'THAI'))) {
            return 'JT';
        }
        if ($op === 'ID' || (str_contains($op, 'BATIK') && ! str_contains($op, 'MALAYSIA'))) {
            return 'ID';
        }
        if ($op === 'IU' || str_contains($op, 'SUPER') || $op === 'SAJ') {
            return 'IU';
        }
        if ($op === 'IW' || str_contains($op, 'WINGS')) {
            return 'IW';
        }

        $r = strtoupper(trim((string) $reg));
        if (str_starts_with($r, 'PK-L') || str_starts_with($r, 'PK-J')) {
            return 'JT';
        }
        if (str_starts_with($r, 'PK-B') || str_starts_with($r, 'PK-LU')) {
            return 'ID';
        }
        if (str_starts_with($r, 'PK-S') || str_starts_with($r, 'PK-SA')) {
            return 'IU';
        }
        if (str_starts_with($r, 'PK-W')) {
            return 'IW';
        }

        return null;
    }
}

<?php

namespace App\Services;

use App\Models\DailyJobAssignment;
use App\Models\DmiLog;
use App\Models\NsrdiLog;
use App\Models\SheetSyncLog;
use App\Models\SyncSetting;
use App\Models\WoLog;
use App\Services\Dja\DailyReportArchiver;
use App\Services\Dja\DjaIngestor;
use App\Services\Dja\DjaPersister;
use App\Services\Dja\DjaRonSyncService;
use App\Services\Dja\DjaRowMapper;
use App\Services\Dja\UnplannedSheetPuller;
use App\Services\Dja\UnplannedSheetPusher;
use Google\Service\Sheets\BatchUpdateValuesRequest;
use Google\Service\Sheets\ValueRange;
use Illuminate\Support\Facades\Log;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;

class GoogleSheetsSyncService
{
    public const Tabs = ['DJA', 'DJA DMI', 'DJA NSRD', 'DJA NSRDI'];

    protected $service;

    protected ?string $lastError = null;

    /** @var array<string, int> counters of the last pull */
    protected array $lastStats = [];

    public function __construct(
        protected GoogleSheetsReader $reader,
        protected ?DjaIngestor $ingestor = null,
        protected ?DjaRowMapper $mapper = null,
    ) {
        $this->service = $reader->isReady() ? $reader->service() : null;
        $this->ingestor ??= app(DjaIngestor::class);
        $this->mapper ??= new DjaRowMapper;
    }

    public function lastError(): ?string
    {
        return $this->lastError;
    }

    /** @return array<string, int> */
    public function lastStats(): array
    {
        return $this->lastStats;
    }

    /**
     * Full DJA sync for one spreadsheet: pull tasks, then apply the Ghost Task Protocol.
     *
     * @return array{success: bool, message: string, synced: int, removed: int, archived?: int, stats: array<string, int>}
     */
    public function syncDja(string $spreadsheetId): array
    {
        $title = $this->reader->spreadsheetTitle($spreadsheetId);
        $sheetDate = GoogleSheetsReader::extractDateFromText($title) ?: DjaPersister::activeDate();

        $pulledTaskIds = $this->pullSync($spreadsheetId, $sheetDate);

        if (! is_array($pulledTaskIds)) {
            $message = 'Sync DJA gagal: '.($this->lastError ?? 'unknown error');
            SyncSetting::recordResult(SyncSetting::Dja, false, $message);

            return ['success' => false, 'message' => $message, 'synced' => 0, 'removed' => 0, 'stats' => []];
        }

        // Jika ada tab yang gagal dibaca, jangan hapus task apapun (bisa jadi task-nya ada di tab tersebut)
        $removed = 0;
        if (! $this->lastError) {
            if ($this->ghostRemovalLooksSafe($spreadsheetId, $pulledTaskIds)) {
                $removed = $this->removeGhostTasks($spreadsheetId, $pulledTaskIds);
            } else {
                $this->lastError = 'Penghapusan task ditahan: terlalu banyak task yang "hilang" sekaligus (kemungkinan sheet terbaca tidak lengkap).';
            }
        }
        $synced = count(array_unique($pulledTaskIds));
        $this->ingestor->pruneStale();

        // A sync after the 18:00 cutoff must not wait for the next scheduler tick to bank yesterday's logs
        $archived = array_sum(app(DailyReportArchiver::class)->run());

        $s = $this->lastStats;
        $message = "DJA tersinkron: {$synced} task (baru {$s['created']}, diperbarui {$s['updated']}), {$removed} task dihapus dari DJA.";
        if (($s['review'] ?? 0) > 0) {
            $message .= " {$s['review']} baris perlu review.";
        }
        if (($s['rejected'] ?? 0) > 0) {
            $message .= " {$s['rejected']} baris ditolak aturan.";
        }

        if ($archived > 0) {
            $message .= " {$archived} log masuk Daily Report.";
        }

        // Synchronize RON from Sheet 1 ('List AC')
        $ronResult = $this->syncRonSheet($spreadsheetId, $sheetDate);
        if ($ronResult && $ronResult['total_stations'] > 0) {
            $message .= " Data RON {$ronResult['total_stations']} station ({$ronResult['total_aircraft']} A/C) berhasil disinkronkan dari {$ronResult['tab_title']}.";
        }

        // Unplanned tabs typed in the sheet -> web (read-only on the sheet; never fails the DJA sync)
        try {
            // failed web -> GSS writes are retried in the same run, so one task does everything
            app(UnplannedSheetPusher::class)->retryFailed();
            $u = app(UnplannedSheetPuller::class)->pull($spreadsheetId);
            if ($u['created'] > 0) {
                $message .= " {$u['created']} unplanned baru dari GSS.";
            }
            if ($u['conflicts'] > 0) {
                $message .= " {$u['conflicts']} dokumen status berbeda (cek log sinkron).";
            }
        } catch (\Throwable $e) {
            Log::warning('Unplanned pull failed: '.$e->getMessage());
        }

        if ($this->lastError) {
            $message .= ' Catatan: '.$this->lastError;
        }

        SyncSetting::recordResult(SyncSetting::Dja, true, $message);

        return ['success' => true, 'message' => $message, 'synced' => $synced, 'removed' => $removed, 'archived' => $archived, 'stats' => $s, 'ron' => $ronResult];
    }

    /**
     * Synchronize RON aircraft from Sheet 1 ('List AC') into CapacityStation and CapacityReport.
     *
     * @return array{total_stations: int, total_aircraft: int, tab_title: string}|null
     */
    public function syncRonSheet(string $spreadsheetId, ?string $targetDate = null): ?array
    {
        if (! $this->service) {
            return null;
        }

        try {
            $allTitles = $this->reader->tabTitles($spreadsheetId);
            if (empty($allTitles)) {
                return null;
            }

            // Find tab matching 'List AC' or fallback to the 1st sheet ($allTitles[0])
            $targetTitle = null;
            foreach ($allTitles as $title) {
                $norm = strtoupper(trim($title));
                if (str_contains($norm, 'LIST AC') || str_contains($norm, 'LIST_AC') || $norm === 'AC' || $norm === 'A/C') {
                    $targetTitle = $title;
                    break;
                }
            }

            $targetTitle ??= $allTitles[0];

            $values = $this->reader->values($spreadsheetId, $targetTitle);
            if (empty($values)) {
                return null;
            }

            return app(DjaRonSyncService::class)->syncFromArray($values, $targetTitle, $targetDate);
        } catch (\Throwable $e) {
            Log::warning("Failed to sync RON from Sheet 1 ({$spreadsheetId}): ".$e->getMessage());

            return null;
        }
    }

    /** Columns the sync cannot work without; a renamed header is reported in the sync log instead of reading blanks. */
    protected function warnAboutMissingColumns(string $tab, array $headerMap): void
    {
        $kind = DjaRowMapper::kindForTab($tab);
        if (! $kind || $headerMap === []) {
            return;
        }
        $missing = [];
        foreach (['task_id' => 'nomor dokumen', 'ac_reg' => 'AC REG', 'status' => 'STATUS'] as $field => $label) {
            if ($this->mapper->columnFor($kind, $field, $headerMap) === null) {
                $missing[] = $label;
            }
        }
        if ($missing) {
            SheetSyncLog::note('pull', 'failed', $kind, null, "Tab {$tab}: kolom ".implode(', ', $missing).' tidak ditemukan (header diganti nama?).');
        }
    }

    /**
     * A read that comes back empty or partial (quota, timeout, a tab renamed) would make every task look deleted by
     * the planner. When more than 40% of this sheet's known tasks go missing at once, nothing is removed and the
     * event is written to the sync log for a person to look at.
     *
     * @param  array<int, string>  $pulledTaskIds
     */
    public function ghostRemovalLooksSafe(string $spreadsheetId, array $pulledTaskIds): bool
    {
        $known = DailyJobAssignment::where('source_spreadsheet_id', $spreadsheetId)->count();
        if ($known < 10) {
            return true;   // too few to judge
        }
        $ghosts = DailyJobAssignment::where('source_spreadsheet_id', $spreadsheetId)->whereNotIn('task_id', $pulledTaskIds)->count();
        if ($ghosts / $known <= 0.4) {
            return true;
        }

        SheetSyncLog::note('pull', 'failed', null, null, "Penghapusan ditahan: {$ghosts} dari {$known} task tidak ditemukan di sheet pada sinkron ini.", ['ghosts' => $ghosts, 'known' => $known]);

        return false;
    }

    /**
     * Ghost Task Protocol: tasks of this spreadsheet removed from Google Spreadsheet R01 are also
     * deleted from the local database (both the DJA header and its linked WO / DMI / NSRDI log)
     * so deleting in GSS R01 + syncing removes the task in both places.
     *
     * @param  array<int, string>  $pulledTaskIds
     */
    public function removeGhostTasks(string $spreadsheetId, array $pulledTaskIds): int
    {
        $ghostTasks = DailyJobAssignment::where('source_spreadsheet_id', $spreadsheetId)
            ->whereNotIn('task_id', $pulledTaskIds)
            ->get();

        foreach ($ghostTasks as $ghost) {
            $logClass = match ($ghost->job_type) {
                'R01/WO' => WoLog::class,
                'DMI' => DmiLog::class,
                'AOC/NSRDI' => NsrdiLog::class,
                default => null,
            };

            $kind = match ($ghost->job_type) {
                'R01/WO' => 'wo',
                'DMI' => 'dmi',
                'AOC/NSRDI' => 'nsrdi',
                default => null,
            };

            if ($logClass) {
                $logClass::where('dja_id', $ghost->id)->delete();
            }

            $ghost->delete();

            SheetSyncLog::note(
                'pull',
                'deleted',
                $kind,
                (string) $ghost->task_id,
                'Task dihapus dari database lokal karena sudah dihapus pada Google Spreadsheet R01.',
                ['spreadsheet_id' => $spreadsheetId, 'ac_reg' => $ghost->aircraft_registration]
            );
        }

        return $ghostTasks->count();
    }

    /**
     * Pulls DJA tabs into the database. Returns the synced task IDs, or false when nothing could be read.
     *
     * @return array<int, string>|false
     */
    public function pullSync($spreadsheetId, ?string $targetDate = null)
    {
        $this->lastError = null;
        $this->lastStats = [];

        if (! $this->service) {
            $this->lastError = 'Integrasi Google Sheets belum terkonfigurasi pada server.';
            Log::error('Cannot sync: Missing Google Credentials or SDK.');

            return false;
        }

        try {
            $tabs = $this->reader->resolveTabs(self::Tabs, $this->reader->tabTitles($spreadsheetId));
        } catch (\Throwable $e) {
            $msg = $e->getMessage();
            $email = GoogleSheetsReader::getServiceAccountEmail();
            $shareHint = $email ? " Tambahkan email Service Account ({$email}) sebagai Viewer." : ' Pastikan Service Account telah diberi akses Viewer.';

            if (str_contains($msg, '403') || str_contains($msg, 'PERMISSION_DENIED') || str_contains($msg, 'does not have permission')) {
                $this->lastError = 'Izin ditolak (403): Google Sheet belum dibagikan ke Service Account.'.$shareHint;
            } elseif (str_contains($msg, '404') || str_contains($msg, 'NOT_FOUND')) {
                $this->lastError = 'Spreadsheet tidak ditemukan (404). Pastikan URL atau ID Google Sheet sudah benar.';
            } else {
                $this->lastError = 'Spreadsheet tidak bisa dibuka. Pastikan sheet valid dan dapat diakses.';
            }

            Log::error("DJA sync: cannot open spreadsheet {$spreadsheetId}: ".$e->getMessage());

            return false;
        }

        if ($tabs === []) {
            $this->lastError = 'Tidak ada tab DJA / DJA DMI / DJA NSRDI di spreadsheet ini.';

            return false;
        }

        $this->ingestor->begin();
        $pulledTaskIds = [];
        $tabsRead = 0;
        $failedTabs = [];

        foreach ($tabs as $tabName => $actualTitle) {
            try {
                $values = $this->reader->values($spreadsheetId, $actualTitle);
                $tabsRead++;

                if (empty($values)) {
                    continue;
                }

                $header = $this->reader->locateHeader($values, DjaRowMapper::knownHeaders(), 1);
                $headerIndex = $header['index'] ?? 0;
                $headerMap = $header['map'] ?? [];
                $this->warnAboutMissingColumns($tabName, $headerMap);

                foreach (array_slice($values, $headerIndex + 1) as $row) {
                    $taskId = $this->ingestor->ingest($tabName, $row, $headerMap, $spreadsheetId, $targetDate);
                    if ($taskId) {
                        $pulledTaskIds[] = $taskId;
                    }
                }
            } catch (\Throwable $e) {
                $failedTabs[] = $actualTitle;
                Log::warning("Skipped tab {$actualTitle}: ".$e->getMessage());
            }
        }

        $this->lastStats = $this->ingestor->stats();

        if ($tabsRead === 0) {
            $this->lastError = 'Semua tab gagal dibaca: '.implode(', ', $failedTabs);

            return false;
        }

        if ($failedTabs) {
            $this->lastError = 'Tab gagal dibaca: '.implode(', ', $failedTabs);
        }

        return $pulledTaskIds;
    }

    /**
     * Writes a status change back to the planner sheet in one request: status, reason code and remarks
     * (and the close date for NSRDI), each into the column that tab uses for it.
     *
     * @return bool true when the sheet was updated
     */
    public function pushSync($spreadsheetId, $tabName, $taskId, $status, $remarks, $code = null)
    {
        $isNsrdi = in_array($tabName, ['DJA NSRD', 'DJA NSRDI'], true);
        if (! $isNsrdi) {
            // Write-back of Closed/Open to R01 is strictly restricted to DJA NSRDI.
            return true;
        }

        if (! $this->service || empty($spreadsheetId)) {
            return false;
        }

        try {
            $candidates = ['DJA NSRDI', 'DJA NSRD'];
            $resolved = $this->reader->resolveTabs($candidates, $this->reader->tabTitles($spreadsheetId));
            $actualTitle = reset($resolved);

            if (! $actualTitle) {
                Log::error("Push sync failed: tab {$tabName} not found in spreadsheet {$spreadsheetId}");

                return false;
            }

            $values = $this->reader->values($spreadsheetId, $actualTitle);
            if (empty($values)) {
                return false;
            }

            $header = $this->reader->locateHeader($values, DjaRowMapper::knownHeaders(), 1);
            $headerIndex = $header['index'] ?? 0;
            $headerMap = $header['map'] ?? [];
            $rows = array_slice($values, $headerIndex + 1);

            $kind = DjaRowMapper::kindForTab($tabName);
            $col = fn (string $field) => $this->mapper->columnFor($kind, $field, $headerMap);

            $taskIdx = $col('task_id');
            $statusIdx = $col('status');
            if ($taskIdx === null || $statusIdx === null) {
                Log::error("Push sync failed: Task ID / Status column not found in tab {$tabName}");

                return false;
            }

            $targetRow = null;
            foreach ($rows as $idx => $row) {
                if (trim((string) ($row[$taskIdx] ?? '')) === (string) $taskId) {
                    $targetRow = $headerIndex + $idx + 2; // 1-based sheet row
                    break;
                }
            }

            if ($targetRow === null) {
                Log::error("Push sync failed: Task ID {$taskId} not found in tab {$tabName}");

                return false;
            }

            $isOpen = $status === 'Open';
            $cells = [$statusIdx => $status];

            if ($kind === 'wo') {
                // WO has dedicated code + reason columns
                if (($codeIdx = $col('code_open')) !== null) {
                    $cells[$codeIdx] = $isOpen ? (string) $code : '';
                }
                if (($reasonIdx = $col('reason_open')) !== null) {
                    $cells[$reasonIdx] = $isOpen ? (string) $remarks : '';
                }
            } else {
                // DMI / NSRDI only have a remarks column: keep the code visible as a prefix
                if (($remarksIdx = $col('remarks')) !== null) {
                    $cells[$remarksIdx] = $isOpen ? trim(($code ? "[{$code}] " : '').$remarks) : '';
                }
            }

            if ($kind === 'nsrdi' && ($closeIdx = $col('close_date')) !== null) {
                $cells[$closeIdx] = $status === 'Closed' ? now()->format('d/m/Y') : '';
            }

            $range = "'".str_replace("'", "''", $actualTitle)."'";
            $data = [];
            foreach ($cells as $index => $value) {
                $letter = Coordinate::stringFromColumnIndex($index + 1);
                $data[] = new ValueRange(['range' => "{$range}!{$letter}{$targetRow}", 'values' => [[$value]]]);
            }

            $this->service->spreadsheets_values->batchUpdate($spreadsheetId, new BatchUpdateValuesRequest([
                'valueInputOption' => 'USER_ENTERED',
                'data' => $data,
            ]));

            return true;
        } catch (\Throwable $e) {
            Log::error('Push sync failed: '.$e->getMessage());

            return false;
        }
    }
}

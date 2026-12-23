<?php

namespace App\Services\Compliance;

use App\Models\ComplianceEntry;
use App\Models\SyncSetting;
use App\Services\GoogleSheetsReader;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * Mirrors the compliance spreadsheet ("Entries AIEC" / legacy "Entries" and "Entries CBM") into compliance_entries.
 * Read only: nothing is written back to the sheet. All new uploads/edits/deletes live directly in the web app.
 */
class ComplianceSyncService
{
    public const Key = 'compliance';

    protected ?string $lastError = null;

    public function __construct(private ?GoogleSheetsReader $reader = null) {}

    public function lastError(): ?string
    {
        return $this->lastError;
    }

    public function spreadsheetId(): string
    {
        return SyncSetting::spreadsheetIdFor(self::Key) ?: config('compliance.default_spreadsheet');
    }

    /** @return array{read: int, created: int, updated: int}|null null when the sheet could not be read */
    public function sync(string $unit = 'AIEC'): ?array
    {
        $unit = strtoupper(trim($unit)) ?: 'AIEC';
        $this->lastError = null;

        $tabs = (array) config("compliance.sheet_tabs.{$unit}", [(string) config('compliance.tab', 'Entries')]);
        $spreadsheetId = $this->spreadsheetId();

        $rows = null;
        foreach ($tabs as $tab) {
            $fetched = $this->fetchRows($spreadsheetId, (string) $tab);
            if ($fetched !== null && $fetched !== []) {
                $rows = $fetched;
                break;
            }
        }

        if ($rows === null) {
            SyncSetting::recordResult(self::Key, false, $this->lastError ?? "Gagal membaca tab {$unit} di sheet compliance.");

            return null;
        }

        $stats = $this->store($rows, $unit);
        SyncSetting::recordResult(
            self::Key,
            true,
            "[{$unit}] {$stats['read']} entri dibaca, {$stats['created']} baru, {$stats['updated']} diperbarui."
        );

        return $stats;
    }

    /**
     * Sync all configured spreadsheet unit tabs (AIEC and CBM).
     *
     * @return array{read: int, created: int, updated: int, units: array<string, array{read: int, created: int, updated: int}|null>}|null
     */
    public function syncAll(): ?array
    {
        $units = array_keys((array) config('compliance.sheet_tabs', ['AIEC' => []]));
        $totals = ['read' => 0, 'created' => 0, 'updated' => 0, 'units' => []];
        $anySuccess = false;
        $errors = [];

        foreach ($units as $unit) {
            $res = $this->sync((string) $unit);
            $totals['units'][$unit] = $res;
            if ($res !== null) {
                $anySuccess = true;
                $totals['read'] += $res['read'];
                $totals['created'] += $res['created'];
                $totals['updated'] += $res['updated'];
            } else {
                $errors[] = "{$unit}: ".($this->lastError ?? 'gagal');
            }
        }

        if (! $anySuccess) {
            $this->lastError = implode(' | ', $errors);
            SyncSetting::recordResult(self::Key, false, $this->lastError);

            return null;
        }

        $summary = "{$totals['read']} entri dibaca, {$totals['created']} baru, {$totals['updated']} diperbarui.";
        if ($errors !== []) {
            $summary .= ' (Catatan: '.implode(' | ', $errors).')';
        }
        SyncSetting::recordResult(self::Key, true, $summary);

        return $totals;
    }

    /** @param  array<int, array<int, mixed>>  $rows  header row first */
    public function store(array $rows, string $unit = 'AIEC'): array
    {
        $unit = strtoupper(trim($unit)) ?: 'AIEC';
        $header = array_map(fn ($h) => strtolower(trim((string) $h)), array_shift($rows) ?? []);
        $ix = array_flip($header);
        $stationCol = isset($ix['station']) ? 'station' : (isset($ix['sta']) ? 'sta' : (isset($ix['stasiun']) ? 'stasiun' : null));
        if (! $stationCol) {
            $this->lastError = "Kolom station tidak ada di tab {$unit}.";

            return ['read' => 0, 'created' => 0, 'updated' => 0];
        }

        foreach (['entryid', 'tanggal', 'shift'] as $required) {
            if (! isset($ix[$required])) {
                $this->lastError = "Kolom {$required} tidak ada di tab {$unit}.";

                return ['read' => 0, 'created' => 0, 'updated' => 0];
            }
        }

        $stats = ['read' => 0, 'created' => 0, 'updated' => 0];
        $get = fn (array $r, string $col) => isset($ix[$col], $r[$ix[$col]]) && trim((string) $r[$ix[$col]]) !== '' ? trim((string) $r[$ix[$col]]) : null;

        $disk = (string) config('compliance.upload.disk', 'public');
        $localUrlPrefix = rtrim(Storage::disk($disk)->url(''), '/').'/';

        foreach ($rows as $r) {
            $rawEntryId = $get($r, 'entryid');
            $rawDate = $get($r, 'tanggal');
            if (! $rawEntryId || ! $rawDate) {
                continue;
            }

            $station = $this->normalizeStation((string) $get($r, $stationCol));
            if ($station === '') {
                continue;
            }

            $date = $this->parseDate($rawDate);
            if ($date === null) {
                continue;
            }

            $shift = $this->normalizeShift((string) $get($r, 'shift'));
            $entryId = $unit === 'AIEC'
                ? $rawEntryId
                : (str_starts_with(strtoupper($rawEntryId), $unit.'_') ? $rawEntryId : "{$unit}_{$rawEntryId}");

            $stats['read']++;

            $entry = ComplianceEntry::firstOrNew(['entry_id' => $entryId]);
            $created = ! $entry->exists;

            $payload = [
                'unit' => $unit,
                'station' => $station,
                'work_date' => $date,
                'shift' => $shift,
                'submitted_at' => $this->timestamp($get($r, 'timestamp')) ?? $entry->submitted_at,
            ];

            foreach (['5r', 'att', 'brf'] as $doc) {
                $sheetUrl = $get($r, 'url_'.$doc);
                $sheetId = $get($r, 'id_'.$doc);
                $existingUrl = (string) ($entry->{'url_'.$doc} ?? '');
                $isLocalUpload = $existingUrl !== '' && str_starts_with($existingUrl, $localUrlPrefix);

                if ($isLocalUpload) {
                    // Never overwrite a photo uploaded natively in the web app with an empty/stale sheet cell.
                    $payload['url_'.$doc] = $existingUrl;
                    $payload['id_'.$doc] = $entry->{'id_'.$doc};
                } else {
                    $payload['url_'.$doc] = $sheetUrl;
                    $payload['id_'.$doc] = $sheetId;
                }
            }

            $entry->fill($payload);
            if ($created || $entry->isDirty()) {
                $entry->save();
                $stats[$created ? 'created' : 'updated']++;
            }
        }

        return $stats;
    }

    /** @return array<int, array<int, mixed>>|null */
    private function fetchRows(string $spreadsheetId, string $tab): ?array
    {
        $reader = $this->reader ?? app(GoogleSheetsReader::class);
        if ($reader->isReady()) {
            try {
                return $reader->values($spreadsheetId, $tab);
            } catch (\Throwable $e) {
                Log::warning("Compliance sync ({$tab}) via service account failed, trying public export: ".$e->getMessage());
            }
        }

        try {
            $response = Http::timeout(60)->get("https://docs.google.com/spreadsheets/d/{$spreadsheetId}/gviz/tq", ['tqx' => 'out:csv', 'sheet' => $tab]);
        } catch (\Throwable $e) {
            $this->lastError = 'Sheet compliance tidak bisa dihubungi: '.$e->getMessage();

            return null;
        }
        if (! $response->successful() || str_starts_with(ltrim($response->body()), '<')) {
            $this->lastError = 'Sheet compliance tidak bisa dibaca. Bagikan sebagai "Anyone with the link" atau ke akun service account.';

            return null;
        }

        $rows = [];
        $stream = fopen('php://temp', 'r+');
        fwrite($stream, $response->body());
        rewind($stream);
        while (($line = fgetcsv($stream)) !== false) {
            $rows[] = $line;
        }
        fclose($stream);

        return $rows;
    }

    private function normalizeStation(string $station): string
    {
        $clean = preg_replace('/[^A-Za-z0-9]/', '', $station) ?? '';

        return strtoupper(trim($clean));
    }

    private function normalizeShift(string $shift): string
    {
        $lower = strtolower(trim($shift));

        return match ($lower) {
            'morning', 'pagi' => 'Pagi',
            'night', 'malam' => 'Malam',
            'afternoon', 'siang' => 'Siang',
            default => ucfirst($lower),
        };
    }

    private function parseDate(string $value): ?string
    {
        $trimmed = trim($value);
        if (str_contains($trimmed, 'T')) {
            $trimmed = substr($trimmed, 0, 10);
        }
        try {
            return Carbon::parse($trimmed)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }

    /** "8/10/2026, 09.47.58" (d/m/Y, H.i.s) as written by the Apps Script. */
    private function timestamp(?string $value): ?string
    {
        if (! $value) {
            return null;
        }
        foreach (['j/n/Y, H.i.s', 'j/n/Y H.i.s', 'd/m/Y, H.i.s', 'd/m/Y H.i.s', 'Y-m-d H:i:s'] as $format) {
            try {
                $parsed = Carbon::createFromFormat($format, $value);
                if ($parsed) {
                    return $parsed->toDateTimeString();
                }
            } catch (\Throwable) {
            }
        }

        return null;
    }
}

<?php

namespace App\Services\TaskCard;

use App\Models\Aircraft;
use App\Models\TaskCard;
use App\Models\WoLog;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Schema;

class TaskCardSyncService
{
    /**
     * Keep a WO's taskcard permanently per (task_card, aircraft_type).
     * If that (task_card, aircraft_type) already exists, it is NEVER overwritten.
     * If the same WO job or same task_card code appears with a different aircraft type,
     * a distinct TaskCard entry is stored for that aircraft type.
     *
     * @param  array<string, string>|null  $aircraftTypeMap
     */
    public function captureFromWoLog(WoLog $wo, ?array $aircraftTypeMap = null): ?TaskCard
    {
        if (! Schema::hasTable('task_cards')) {
            return null;
        }

        $tcKey = TaskCard::normalizeTaskCard($wo->task_card);
        if ($tcKey === '') {
            return null;
        }

        $resolvedType = $this->resolveAircraftType($wo, $aircraftTypeMap);
        $typeKey = TaskCard::normalizeAircraftType($resolvedType);
        $descCandidate = $wo->task_card_description ?: $wo->description;

        if (TaskCard::findDuplicateForAircraft($tcKey, $typeKey, $descCandidate) !== null) {
            return null;
        }

        return $this->createFromWoLog($wo, $tcKey, $typeKey, $typeKey !== '' ? $typeKey : null);
    }

    /**
     * Consolidate any existing duplicate TaskCard rows sharing the same canonical aircraft family
     * and either task_card_key or canonical task description fingerprint.
     * Keeps the richest/earliest row and preserves uploaded files when present.
     */
    public function deduplicateExisting(): int
    {
        if (! Schema::hasTable('task_cards')) {
            return 0;
        }

        $cards = TaskCard::query()
            ->orderByRaw("CASE WHEN file_path IS NOT NULL AND file_path != '' THEN 0 ELSE 1 END")
            ->orderByRaw("CASE WHEN notes IS NOT NULL AND notes != '' THEN 0 ELSE 1 END")
            ->orderByRaw("CASE WHEN scope IS NOT NULL AND scope != '' THEN 0 ELSE 1 END")
            ->orderBy('id')
            ->get();

        $keptByCode = [];
        $keptByDesc = [];
        $deleted = 0;

        foreach ($cards as $card) {
            $normalizedType = TaskCard::normalizeAircraftType($card->aircraft_type ?: $card->aircraft_type_key);
            $normalizedCode = TaskCard::normalizeTaskCard($card->task_card ?: $card->task_card_key);
            $descKey = TaskCard::normalizeDescriptionKey($card->task_card_description);

            $codeComposite = $this->compositeKey($normalizedCode, $normalizedType);
            $descComposite = strlen($descKey) >= 4 ? $this->compositeKey('DESC:'.$descKey, $normalizedType) : '';

            $keeper = $keptByCode[$codeComposite] ?? ($descComposite !== '' ? ($keptByDesc[$descComposite] ?? null) : null);

            if ($keeper !== null && $keeper->id !== $card->id) {
                if (empty($keeper->file_path) && ! empty($card->file_path)) {
                    $keeper->update([
                        'file_path' => $card->file_path,
                        'file_extension' => $card->file_extension,
                        'file_size' => $card->file_size,
                    ]);
                }
                $card->delete();
                $deleted++;

                continue;
            }

            if ($card->aircraft_type !== ($normalizedType !== '' ? $normalizedType : null)
                || $card->aircraft_type_key !== $normalizedType
                || $card->task_card_key !== $normalizedCode) {
                $card->aircraft_type = $normalizedType !== '' ? $normalizedType : null;
                $card->aircraft_type_key = $normalizedType;
                $card->task_card_key = $normalizedCode;
                $card->saveQuietly();
            }

            $keptByCode[$codeComposite] = $card;
            if ($descComposite !== '') {
                $keptByDesc[$descComposite] = $card;
            }
        }

        return $deleted;
    }

    /**
     * Pull all uncaptured (task_card, aircraft_type) combinations from wo_logs
     * while leaving all previously saved Task Cards untouched.
     *
     * @return array{scanned: int, created: int, kept_unchanged: int, skipped_empty: int, deduplicated: int}
     */
    public function syncAllFromWoLogs(): array
    {
        if (! Schema::hasTable('task_cards') || ! Schema::hasTable('wo_logs')) {
            return [
                'scanned' => 0,
                'created' => 0,
                'kept_unchanged' => 0,
                'skipped_empty' => 0,
                'deduplicated' => 0,
            ];
        }

        $deduplicated = $this->deduplicateExisting();

        $existingKeys = [];
        $existingDescKeys = [];
        foreach (TaskCard::query()->get(['task_card_key', 'aircraft_type_key', 'task_card_description']) as $row) {
            $typeKey = (string) $row->aircraft_type_key;
            $existingKeys[$this->compositeKey((string) $row->task_card_key, $typeKey)] = true;
            $descKey = TaskCard::normalizeDescriptionKey($row->task_card_description);
            if (strlen($descKey) >= 4) {
                $existingDescKeys[$this->compositeKey($descKey, $typeKey)] = true;
            }
        }

        $aircraftTypeMap = $this->loadAircraftTypeMap();

        $scanned = 0;
        $created = 0;
        $keptUnchanged = 0;
        $skippedEmpty = 0;

        WoLog::query()
            ->whereNotNull('task_card')
            ->where('task_card', '!=', '')
            ->orderBy('date')
            ->orderBy('id')
            ->chunk(500, function ($logs) use (&$existingKeys, &$existingDescKeys, $aircraftTypeMap, &$scanned, &$created, &$keptUnchanged, &$skippedEmpty): void {
                foreach ($logs as $wo) {
                    $scanned++;
                    $tcKey = TaskCard::normalizeTaskCard($wo->task_card);
                    if ($tcKey === '') {
                        $skippedEmpty++;

                        continue;
                    }

                    $resolvedType = $this->resolveAircraftType($wo, $aircraftTypeMap);
                    $typeKey = TaskCard::normalizeAircraftType($resolvedType);
                    $composite = $this->compositeKey($tcKey, $typeKey);
                    $descKey = TaskCard::normalizeDescriptionKey($wo->task_card_description ?: $wo->description);
                    $descComposite = strlen($descKey) >= 4 ? $this->compositeKey($descKey, $typeKey) : '';

                    if (isset($existingKeys[$composite]) || ($descComposite !== '' && isset($existingDescKeys[$descComposite]))) {
                        $keptUnchanged++;

                        continue;
                    }

                    $stored = $this->createFromWoLog($wo, $tcKey, $typeKey, $typeKey !== '' ? $typeKey : null);
                    $existingKeys[$composite] = true;
                    if ($descComposite !== '') {
                        $existingDescKeys[$descComposite] = true;
                    }
                    if ($stored !== null) {
                        $created++;
                    }
                }
            });

        return [
            'scanned' => $scanned,
            'created' => $created,
            'kept_unchanged' => $keptUnchanged,
            'skipped_empty' => $skippedEmpty,
            'deduplicated' => $deduplicated,
        ];
    }

    /**
     * Count how many WO logs reference each (task_card_key|aircraft_type_key).
     *
     * @return array<string, int>
     */
    public function woCountsByKey(): array
    {
        if (! Schema::hasTable('wo_logs')) {
            return [];
        }

        $aircraftTypeMap = $this->loadAircraftTypeMap();
        $counts = [];

        foreach (WoLog::query()
            ->whereNotNull('task_card')
            ->where('task_card', '!=', '')
            ->get(['task_card', 'type', 'aircraft_registration']) as $wo) {
            $tcKey = TaskCard::normalizeTaskCard($wo->task_card);
            if ($tcKey === '') {
                continue;
            }
            $typeKey = TaskCard::normalizeAircraftType($this->resolveAircraftType($wo, $aircraftTypeMap));
            $key = $this->compositeKey($tcKey, $typeKey);
            $counts[$key] = ($counts[$key] ?? 0) + 1;
        }

        return $counts;
    }

    public function compositeKey(string $taskCardKey, string $aircraftTypeKey): string
    {
        return $taskCardKey.'|'.$aircraftTypeKey;
    }

    /**
     * @param  array<string, string>|null  $aircraftTypeMap
     */
    private function resolveAircraftType(WoLog $wo, ?array $aircraftTypeMap = null): ?string
    {
        $rawType = TaskCard::cleanString($wo->type);
        if ($rawType !== null && ! TaskCard::isPlaceholder($rawType)) {
            return strtoupper($rawType);
        }

        $reg = strtoupper(trim((string) ($wo->aircraft_registration ?? '')));
        if ($reg === '') {
            return null;
        }

        if ($aircraftTypeMap !== null) {
            return $aircraftTypeMap[$reg] ?? null;
        }

        if (! Schema::hasTable('aircrafts')) {
            return null;
        }

        $masterType = Aircraft::query()
            ->whereRaw('UPPER(TRIM(registration)) = ?', [$reg])
            ->value('tipe');

        $clean = TaskCard::cleanString($masterType !== null ? (string) $masterType : null);

        return $clean !== null && ! TaskCard::isPlaceholder($clean) ? strtoupper($clean) : null;
    }

    /**
     * @return array<string, string>
     */
    private function loadAircraftTypeMap(): array
    {
        if (! Schema::hasTable('aircrafts')) {
            return [];
        }

        $map = [];
        foreach (Aircraft::query()
            ->whereNotNull('registration')
            ->whereNotNull('tipe')
            ->get(['registration', 'tipe']) as $ac) {
            $reg = strtoupper(trim((string) $ac->registration));
            $tipe = TaskCard::cleanString((string) $ac->tipe);
            if ($reg !== '' && $tipe !== null && ! TaskCard::isPlaceholder($tipe)) {
                $map[$reg] = strtoupper($tipe);
            }
        }

        return $map;
    }

    private function createFromWoLog(WoLog $wo, string $tcKey, string $typeKey, ?string $resolvedType): ?TaskCard
    {
        $tcDesc = TaskCard::cleanString($wo->task_card_description);
        $woDesc = TaskCard::cleanString($wo->description);

        try {
            return TaskCard::create([
                'task_card' => TaskCard::cleanString($wo->task_card) ?? $tcKey,
                'task_card_key' => $tcKey,
                'aircraft_type' => $typeKey !== '' ? ($resolvedType ?: $typeKey) : null,
                'aircraft_type_key' => $typeKey,
                'task_card_description' => $tcDesc ?: $woDesc,
                'wo_description' => $woDesc,
                'wo_category' => $this->cleanMeta($wo->wo_category),
                'ata' => $this->cleanMeta($wo->ata),
                'operator' => $this->cleanMeta($wo->operator),
                'man_hour' => $wo->man_hour,
                'rii' => $this->cleanMeta($wo->rii),
                'etops' => $this->cleanMeta($wo->etops),
                'eru' => $this->cleanMeta($wo->eru),
                'iera' => $this->cleanMeta($wo->iera),
                'materials' => $this->cleanMultilineMeta($wo->materials),
                'tools' => $this->cleanMultilineMeta($wo->tools),
                'source' => 'wo',
                'first_wo_number' => $this->cleanMeta($wo->wo_number),
                'first_aircraft_registration' => $this->cleanMeta($wo->aircraft_registration),
                'captured_at' => $wo->created_at ?? now(),
            ]);
        } catch (QueryException $e) {
            // Concurrent insert for the same (task_card_key, aircraft_type_key) - keep existing intact.
            if (in_array((string) ($e->errorInfo[1] ?? ''), ['1062', '19'], true)
                || str_contains(strtolower($e->getMessage()), 'unique')) {
                return null;
            }

            throw $e;
        }
    }

    private function cleanMeta(?string $value): ?string
    {
        $clean = TaskCard::cleanString($value);
        if ($clean === null || TaskCard::isPlaceholder($clean)) {
            return null;
        }

        return $clean;
    }

    private function cleanMultilineMeta(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim($value);
        if ($trimmed === '' || TaskCard::isPlaceholder($trimmed)) {
            return null;
        }

        return $trimmed;
    }
}

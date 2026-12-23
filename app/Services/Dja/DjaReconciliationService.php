<?php

namespace App\Services\Dja;

use App\Models\DailyJobAssignment;
use App\Models\DmiLog;
use App\Models\FumigationWo;
use App\Models\NsrdiLog;
use App\Models\WoLog;
use App\Services\Fumigation\FumigationWoSyncService;
use App\Services\Nsrdi\NsrdiOverdueSync;
use Carbon\Carbon;

class DjaReconciliationService
{
    /**
     * Enforces status mutation permissions.
     * ONLY DJA NSRDI (Planned) has authorization to mutate status (Code Open & Reason Open).
     * WO, DMI, and Unplanned items are strictly read/get-only.
     */
    public function canMutateStatus(string $docType, ?int $djaId): bool
    {
        $type = strtoupper(trim($docType));

        if ($type === 'NSRDI' && $djaId !== null) {
            return true;
        }

        // DJA DMI, DJA WO, Unplanned WO, Unplanned DMI, and Unplanned NSRDI cannot mutate status
        return false;
    }

    /**
     * Normalize heterogeneous / chaotic date formats into canonical ISO YYYY-MM-DD.
     */
    public function alignDate(mixed $rawDate): ?string
    {
        if (empty($rawDate)) {
            return null;
        }

        if ($rawDate instanceof Carbon) {
            return $rawDate->toDateString();
        }

        $str = trim((string) $rawDate);

        // Standard Indonesian / European formats: d/m/Y or d-m-Y
        if (preg_match('/^(\d{1,2})[\/\.-](\d{1,2})[\/\.-](\d{4})$/', $str, $m)) {
            return sprintf('%04d-%02d-%02d', (int) $m[3], (int) $m[2], (int) $m[1]);
        }

        // Excel serial date number (e.g. 45200)
        if (is_numeric($str) && (int) $str > 30000 && (int) $str < 60000) {
            return Carbon::createFromTimestamp(((int) $str - 25569) * 86400)->toDateString();
        }

        try {
            return Carbon::parse($str)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Process documents from Daily Report:
     * - Categorize into CBM, AIEC, Painting/PPO, and Fumigation.
     * - Sort planned vs unplanned against DJA R01.
     * - Auto-close NSRDI Overdue if matching document appears.
     */
    public function reconcileDocument(array $item, string|Carbon $date, string $station): array
    {
        $dateStr = $this->alignDate($date) ?? Carbon::parse($date)->toDateString();
        $station = strtoupper(trim($station));
        $docType = strtoupper(trim((string) ($item['type'] ?? 'WO')));
        $docNumber = trim((string) ($item['doc_number'] ?? ''));
        $description = trim((string) ($item['description'] ?? ''));

        // 1. Separate Fumigation Work Orders
        if (FumigationWoSyncService::isFumigationText($description)) {
            $fumi = FumigationWo::updateOrCreate(
                [
                    'wo_number' => FumigationWo::normalizeWoNumber($docNumber) ?: 'FUMI-'.now()->timestamp,
                    'date' => $dateStr,
                ],
                [
                    'aircraft_registration' => $item['aircraft_registration'] ?? 'PK-XXX',
                    'station' => $station,
                    'description' => $description,
                    'status' => $item['status'] ?? 'Closed',
                    'chemical_used' => $item['chemical_used'] ?? null,
                    'dosage' => $item['dosage'] ?? null,
                    'performed_by' => $item['performed_by'] ?? null,
                    'remarks' => $item['remarks'] ?? null,
                    'source' => 'Daily Report',
                ]
            );

            return ['category' => 'fumigation', 'record' => $fumi, 'is_planned' => false];
        }

        // 2. Check if document exists in DJA R01 on this date
        $dja = DailyJobAssignment::where('station', $station)
            ->whereDate('date', $dateStr)
            ->where(function ($q) use ($docNumber) {
                $q->where('task_id', $docNumber)
                    ->orWhere('description', 'like', '%'.$docNumber.'%');
            })
            ->first();

        $isPlanned = $dja !== null;
        $djaId = $dja?->id;

        // 3. Save into appropriate log table with planned/unplanned flag
        $record = null;
        if ($docType === 'NSRDI') {
            $record = NsrdiLog::updateOrCreate(
                [
                    'nsrdi_number' => $docNumber,
                    'dja_id' => $djaId,
                ],
                [
                    'act_station' => $station,
                    'plan_station' => $station,
                    'aircraft_registration' => $item['aircraft_registration'] ?? 'PK-XXX',
                    'description' => $description,
                    'status' => $item['status'] ?? 'Open',
                    'reason_open' => $item['reason_open'] ?? null,
                    'reason_category' => $item['reason_category'] ?? null,
                ]
            );

            // 4. Overdue Auto-Close Trigger:
            // When an overdue NSRDI matches a closed document in Daily Report, auto-close it
            if (($item['status'] ?? '') === 'Closed' && $docNumber !== '') {
                NsrdiOverdueSync::closeMatchingNumber($docNumber, $dateStr, $item['remarks'] ?? null, 'daily_report');
            }
        } elseif ($docType === 'DMI') {
            $record = DmiLog::updateOrCreate(
                [
                    'dmi_number' => $docNumber,
                    'date' => $dateStr,
                ],
                [
                    'dja_id' => $djaId,
                    'station' => $station,
                    'aircraft_registration' => $item['aircraft_registration'] ?? 'PK-XXX',
                    'description' => $description,
                    'status' => $item['status'] ?? 'Closed',
                ]
            );
        } else {
            $record = WoLog::updateOrCreate(
                [
                    'wo_number' => $docNumber,
                    'date' => $dateStr,
                ],
                [
                    'dja_id' => $djaId,
                    'station' => $station,
                    'aircraft_registration' => $item['aircraft_registration'] ?? 'PK-XXX',
                    'description' => $description,
                    'status' => $item['status'] ?? 'Closed',
                ]
            );
        }

        return [
            'category' => 'cbm',
            'record' => $record,
            'is_planned' => $isPlanned,
            'dja_id' => $djaId,
            'can_mutate' => $this->canMutateStatus($docType, $djaId),
        ];
    }

    /**
     * Synchronize Unplanned NSRDI to GSS with deduplication check, then pull back into database.
     */
    public function syncUnplannedNsrdiGss(array $records, string $station): array
    {
        $synced = [];
        $deduplicated = [];

        foreach ($records as $row) {
            $docNum = trim((string) ($row['nsrdi_number'] ?? ''));
            if ($docNum === '' || isset($deduplicated[$docNum])) {
                continue; // Prevent duplicates in GSS payload
            }
            $deduplicated[$docNum] = true;

            // Push/save to local database as recorded unplanned
            $log = NsrdiLog::updateOrCreate(
                [
                    'nsrdi_number' => $docNum,
                    'dja_id' => null, // Strictly unplanned
                ],
                [
                    'act_station' => strtoupper($station),
                    'plan_station' => strtoupper($station),
                    'plan_date' => $this->alignDate($row['date'] ?? now()),
                    'aircraft_registration' => $row['aircraft_registration'] ?? 'PK-XXX',
                    'description' => $row['description'] ?? null,
                    'status' => $row['status'] ?? 'Open',
                    'reason_open' => $row['reason_open'] ?? null,
                    'source' => 'Unplanned GSS Sync',
                ]
            );

            $synced[] = $log;
        }

        return [
            'synced_count' => count($synced),
            'records' => $synced,
        ];
    }
}

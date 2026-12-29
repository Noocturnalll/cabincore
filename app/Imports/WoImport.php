<?php

namespace App\Imports;

use App\Models\FumigationWo;
use App\Models\WoLog;
use App\Services\Dja\DjaPersister;
use App\Services\GoogleSheetsReader;
use Illuminate\Database\Eloquent\Model;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class WoImport implements ToModel, WithHeadingRow
{
    public int $imported = 0;

    public int $skipped = 0;

    public function model(array $row): Model|array|null
    {
        $reg = strtoupper(trim((string) ($row['aircraft_registration'] ?? $row['ac_reg'] ?? '')));
        $woNumber = FumigationWo::normalizeWoNumber($row['wo_number'] ?? $row['wo'] ?? null);
        $description = trim((string) ($row['description'] ?? $row['wo_description'] ?? ''));

        if ($reg === '' && ($woNumber === null || $woNumber === '') && $description === '') {
            $this->skipped++;

            return null;
        }

        $djaId = $row['dja_id'] ?? null;

        $rawCategory = $row['wo_category'] ?? $row['wo_cat'] ?? $row['category'] ?? null;

        $rawType = $row['type'] ?? $row['ac_type'] ?? $row['a_c_type'] ?? null;

        $date = GoogleSheetsReader::parseDate($row['date'] ?? $row['plan_date'] ?? null) ?? DjaPersister::activeDate();
        $status = $djaId ? ($row['status'] ?? 'Open') : 'Closed';
        $closeDate = GoogleSheetsReader::parseDate($row['close_date'] ?? null)
            ?? (strcasecmp(trim((string) $status), 'Closed') === 0 ? $date : null);

        $dupQuery = WoLog::query()
            ->whereDate('date', $date)
            ->where('aircraft_registration', $reg !== '' ? $reg : null);

        if ($woNumber !== null && $woNumber !== '') {
            $dupQuery->where('wo_number', $woNumber);
        } else {
            $dupQuery->where('description', $description !== '' ? $description : null);
        }

        if ($dupQuery->exists()) {
            $this->skipped++;

            return null;
        }

        $this->imported++;

        return new WoLog([
            'dja_id' => $djaId,
            'date' => $date,
            'close_date' => $closeDate,
            'aircraft_registration' => $reg !== '' ? $reg : null,
            'wo_number' => $woNumber,
            'wo_category' => $rawCategory !== null && trim((string) $rawCategory) !== '' ? strtoupper(trim((string) $rawCategory)) : null,
            'description' => $description !== '' ? $description : null,
            'task_card' => $row['task_card'] ?? $row['taskcard'] ?? null,
            'task_card_description' => $row['task_card_description'] ?? $row['taskcard_description'] ?? null,
            'ata' => $row['ata'] ?? null,
            'operator' => $row['operator'] ?? $row['aoc'] ?? null,
            'type' => $rawType !== null && trim((string) $rawType) !== '' ? strtoupper(trim((string) $rawType)) : null,
            'man_hour' => $row['man_hour'] ?? $row['man_hours'] ?? null,
            'materials' => $row['materials'] ?? $row['material'] ?? null,
            'tools' => $row['tools'] ?? $row['tool'] ?? null,
            'status' => $status,
            'reason_open' => $djaId ? ($row['reason_open'] ?? null) : null,
            'code_open' => $djaId ? ($row['code_open'] ?? null) : null,
            'plan_station' => $row['plan_station'] ?? null,
            'is_submitted' => true,
        ]);
    }
}

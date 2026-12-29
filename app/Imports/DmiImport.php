<?php

namespace App\Imports;

use App\Models\DmiLog;
use App\Services\Dja\DjaPersister;
use App\Services\GoogleSheetsReader;
use App\Support\DocNoNormalizer;
use Illuminate\Database\Eloquent\Model;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class DmiImport implements ToModel, WithHeadingRow
{
    public int $imported = 0;

    public int $skipped = 0;

    public function model(array $row): Model|array|null
    {
        $reg = strtoupper(trim((string) ($row['aircraft_registration'] ?? $row['ac_reg'] ?? '')));
        $dmiNumber = DocNoNormalizer::normalize($row['dmi_number'] ?? null);
        $description = trim((string) ($row['description'] ?? ''));

        if ($reg === '' && ($dmiNumber === null || $dmiNumber === '') && $description === '') {
            $this->skipped++;

            return null;
        }

        $djaId = $row['dja_id'] ?? null;
        $date = GoogleSheetsReader::parseDate($row['date'] ?? $row['plan_date'] ?? null) ?? DjaPersister::activeDate();
        $status = $djaId ? ($row['status'] ?? 'Open') : 'Closed';
        $closeDate = GoogleSheetsReader::parseDate($row['close_date'] ?? null)
            ?? (strcasecmp(trim((string) $status), 'Closed') === 0 ? $date : null);

        $dupQuery = DmiLog::query()
            ->whereDate('date', $date)
            ->where('aircraft_registration', $reg !== '' ? $reg : null);

        if ($dmiNumber !== null && $dmiNumber !== '') {
            $dupQuery->where('dmi_number', $dmiNumber);
        } else {
            $dupQuery->where('description', $description !== '' ? $description : null);
        }

        if ($dupQuery->exists()) {
            $this->skipped++;

            return null;
        }

        $this->imported++;

        return new DmiLog([
            'dja_id' => $djaId,
            'date' => $date,
            'close_date' => $closeDate,
            'aircraft_registration' => $reg !== '' ? $reg : null,
            'dmi_number' => $dmiNumber,
            'description' => $description !== '' ? $description : null,
            'status' => $status,
            'remarks' => $row['remarks'] ?? null,
            'plan_station' => $row['plan_station'] ?? null,
            'is_submitted' => true,
        ]);
    }
}

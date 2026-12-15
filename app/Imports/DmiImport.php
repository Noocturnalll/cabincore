<?php

namespace App\Imports;

use App\Models\DmiLog;
use App\Services\Dja\DjaPersister;
use App\Services\GoogleSheetsReader;
use Illuminate\Database\Eloquent\Model;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class DmiImport implements ToModel, WithHeadingRow
{
    public function model(array $row): Model|array|null
    {
        $djaId = $row['dja_id'] ?? null;
        $date = GoogleSheetsReader::parseDate($row['date'] ?? $row['plan_date'] ?? null) ?? DjaPersister::activeDate();
        $status = $djaId ? ($row['status'] ?? 'Open') : 'Closed';
        $closeDate = GoogleSheetsReader::parseDate($row['close_date'] ?? null)
            ?? (strcasecmp(trim((string) $status), 'Closed') === 0 ? $date : null);

        return new DmiLog([
            'dja_id' => $djaId,
            'date' => $date,
            'close_date' => $closeDate,
            'aircraft_registration' => $row['aircraft_registration'] ?? $row['ac_reg'] ?? null,
            'dmi_number' => $row['dmi_number'] ?? null,
            'description' => $row['description'] ?? null,
            'status' => $djaId ? ($row['status'] ?? 'Open') : 'Closed',
            'remarks' => $row['remarks'] ?? null,
            'plan_station' => $row['plan_station'] ?? null,
            'is_submitted' => true,
        ]);
    }
}

<?php

namespace App\Imports;

use App\Models\WoLog;
use Illuminate\Database\Eloquent\Model;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class WoImport implements ToModel, WithHeadingRow
{
    public function model(array $row): Model|array|null
    {
        $djaId = $row['dja_id'] ?? null;

        $rawCategory = $row['wo_category'] ?? $row['wo_cat'] ?? $row['category'] ?? null;

        return new WoLog([
            'dja_id' => $djaId,
            'aircraft_registration' => $row['aircraft_registration'] ?? $row['ac_reg'] ?? null,
            'wo_number' => $row['wo_number'] ?? null,
            'wo_category' => $rawCategory !== null && trim((string) $rawCategory) !== '' ? strtoupper(trim((string) $rawCategory)) : null,
            'description' => $row['description'] ?? null,
            'status' => $djaId ? ($row['status'] ?? 'Open') : 'Closed',
            'reason_open' => $djaId ? ($row['reason_open'] ?? null) : null,
            'code_open' => $djaId ? ($row['code_open'] ?? null) : null,
            'plan_station' => $row['plan_station'] ?? null,
            'is_submitted' => true,
        ]);
    }
}

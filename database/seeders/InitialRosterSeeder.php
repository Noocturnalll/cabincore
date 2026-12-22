<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class InitialRosterSeeder extends Seeder
{
    public function run(): void
    {
        $path = database_path('seeders/data/roster_data_seed.json.gz');
        if (! is_file($path)) {
            return;
        }

        $raw = file_get_contents($path);
        if ($raw === false) {
            return;
        }

        $json = gzdecode($raw);
        if ($json === false) {
            return;
        }

        /** @var array<string, mixed>|null $payload */
        $payload = json_decode($json, true);
        if (! is_array($payload)) {
            return;
        }

        $now = now();

        DB::transaction(function () use ($payload, $now): void {
            $this->seedTable(
                'shift_codes',
                $payload['shift_columns'] ?? [],
                $payload['shift_rows'] ?? [],
                $now,
                200
            );

            $this->seedTable(
                'roster_entries',
                $payload['roster_columns'] ?? [],
                $payload['roster_rows'] ?? [],
                $now,
                200
            );

            $this->seedTable(
                'attendance_records',
                $payload['attendance_columns'] ?? [],
                $payload['attendance_rows'] ?? [],
                $now,
                200
            );
        });
    }

    /**
     * Inserts compact positional rows into the target table idempotently via insertOrIgnore.
     *
     * @param  array<int, string>  $columns
     * @param  array<int, array<int, mixed>>  $rows
     */
    private function seedTable(string $table, array $columns, array $rows, mixed $now, int $chunkSize): void
    {
        if ($columns === [] || $rows === []) {
            return;
        }

        $batch = [];
        $colCount = count($columns);

        foreach ($rows as $row) {
            if (! is_array($row) || count($row) !== $colCount) {
                continue;
            }

            $record = array_combine($columns, $row);
            $record['created_at'] = $now;
            $record['updated_at'] = $now;
            $batch[] = $record;

            if (count($batch) >= $chunkSize) {
                DB::table($table)->insertOrIgnore($batch);
                $batch = [];
            }
        }

        if ($batch !== []) {
            DB::table($table)->insertOrIgnore($batch);
        }
    }
}

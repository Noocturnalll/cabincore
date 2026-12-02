<?php

namespace Database\Seeders;

use App\Models\Division;
use App\Models\Employee;
use App\Models\Position;
use App\Models\RegistryRecord;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Production Employee Database & PAS Bandara seeder backed by database/seeders/data/initial_employees.json.gz.
 *   php artisan db:seed --class=InitialEmployeesSeeder --force
 *
 * Strictly idempotent: an existing NIK (including soft-deleted) is never overwritten or restored,
 * so production edits and resignations are always preserved across deploys.
 */
class InitialEmployeesSeeder extends Seeder
{
    private const DATASET_PATH = __DIR__.'/data/initial_employees.json.gz';

    public function run(): void
    {
        if (! is_file(self::DATASET_PATH) || ! Schema::hasTable('employees')) {
            return;
        }

        $compressed = file_get_contents(self::DATASET_PATH);
        if ($compressed === false) {
            return;
        }

        $raw = gzdecode($compressed);
        if ($raw === false) {
            return;
        }

        /** @var array{employees?: array<int, array<string, mixed>>, pas_records?: array<int, array<string, mixed>>}|null $dataset */
        $dataset = json_decode($raw, true);
        if (! is_array($dataset)) {
            return;
        }

        $divisionCache = Division::query()->pluck('id', 'name')->all();
        $positionCache = Position::query()->pluck('id', 'name')->all();

        $resolveDivisionId = static function (?string $name) use (&$divisionCache): ?int {
            $clean = trim((string) $name);
            if ($clean === '') {
                return null;
            }
            if (! isset($divisionCache[$clean])) {
                $divisionCache[$clean] = Division::firstOrCreate(['name' => $clean])->id;
            }

            return (int) $divisionCache[$clean];
        };

        $resolvePositionId = static function (?string $name) use (&$positionCache): ?int {
            $clean = trim((string) $name);
            if ($clean === '') {
                return null;
            }
            if (! isset($positionCache[$clean])) {
                $positionCache[$clean] = Position::firstOrCreate(['name' => $clean])->id;
            }

            return (int) $positionCache[$clean];
        };

        $now = now();
        $existingNiks = array_flip(
            Employee::withTrashed()
                ->pluck('nik')
                ->map(static fn ($nik): string => strtoupper(trim((string) $nik)))
                ->all()
        );

        $empRows = [];
        foreach ($dataset['employees'] ?? [] as $row) {
            $nik = trim((string) ($row['nik'] ?? ''));
            $nikKey = strtoupper($nik);
            if ($nik === '' || isset($existingNiks[$nikKey])) {
                continue;
            }
            $existingNiks[$nikKey] = true;

            $empRows[] = [
                'nik' => $nik,
                'name' => trim((string) ($row['name'] ?? $nik)),
                'division_id' => $resolveDivisionId($row['division'] ?? null),
                'position_id' => $resolvePositionId($row['position'] ?? null),
                'station' => ! empty($row['station']) ? strtoupper(trim((string) $row['station'])) : null,
                'job_title' => $row['job_title'] ?? null,
                'gender' => $row['gender'] ?? null,
                'company' => $row['company'] ?? null,
                'directorate' => $row['directorate'] ?? null,
                'supervisor_name' => $row['supervisor_name'] ?? null,
                'phone' => $row['phone'] ?? null,
                'join_date' => $row['join_date'] ?? null,
                'resign_date' => $row['resign_date'] ?? null,
                'resign_reason' => $row['resign_reason'] ?? null,
                'status' => $row['status'] ?: 'Aktif',
                'contract_type' => $row['contract_type'] ?: 'PKWT',
                'contract_start' => $row['contract_start'] ?? null,
                'contract_end' => $row['contract_end'] ?? null,
                'passport_no' => $row['passport_no'] ?? null,
                'passport_expiry' => $row['passport_expiry'] ?? null,
                'id_card_no' => $row['id_card_no'] ?? null,
                'id_card_expiry' => $row['id_card_expiry'] ?? null,
                'notes' => $row['notes'] ?? null,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        foreach (array_chunk($empRows, 200) as $chunk) {
            DB::table('employees')->insert($chunk);
        }

        if (! Schema::hasTable('registry_records')) {
            return;
        }

        $existingPasNiks = [];
        RegistryRecord::withTrashed()
            ->where('module', 'pas')
            ->get(['data'])
            ->each(function (RegistryRecord $r) use (&$existingPasNiks): void {
                $k = strtoupper(trim((string) ($r->data['nik'] ?? '')));
                if ($k !== '') {
                    $existingPasNiks[$k] = true;
                }
            });

        $pasRows = [];
        foreach ($dataset['pas_records'] ?? [] as $p) {
            $data = is_array($p['data'] ?? null) ? $p['data'] : [];
            $nikKey = strtoupper(trim((string) ($data['nik'] ?? '')));
            if ($nikKey !== '' && isset($existingPasNiks[$nikKey])) {
                continue;
            }
            if ($nikKey !== '') {
                $existingPasNiks[$nikKey] = true;
            }

            $pasRows[] = [
                'module' => 'pas',
                'division_id' => $resolveDivisionId($p['division'] ?? null),
                'title' => (string) ($p['title'] ?? ($data['holder'] ?? 'Airport Pass')),
                'due_date' => $p['due_date'] ?? null,
                'data' => json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'created_by' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        foreach (array_chunk($pasRows, 200) as $chunk) {
            DB::table('registry_records')->insert($chunk);
        }
    }
}

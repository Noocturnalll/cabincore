<?php

namespace Database\Seeders;

use App\Models\Division;
use App\Models\Employee;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Applies revised transfers and resignations for 8 AIEC CGK staff members
 * effective 2026-12-30 (7 transfers + 1 resignation).
 *   php artisan db:seed --class=AiecCgkStatusUpdatesSeeder --force
 *
 * Strictly idempotent.
 */
class AiecCgkStatusUpdatesSeeder extends Seeder
{
    public const EFFECTIVE_DATE = '2026-12-30';

    /**
     * Confirmed employee transfers keyed by uppercase NIK.
     *
     * @var array<string, array{division?: string, station: string, job_title?: string, roster_team?: string, restore_active?: bool}>
     */
    public const TRANSFERS = [
        '83102758' => [
            'division' => 'Painting',
            'station' => 'CGK',
            'job_title' => 'AIRCRAFT PAINTING',
            'roster_team' => 'PAINTING',
        ],
        '171982' => [
            'division' => 'Supporting',
            'station' => 'CGK',
            'job_title' => 'STAFF CBM & GENERAL EQUIPMENT',
            'roster_team' => 'SUPPORTING',
        ],
        '140703' => [
            'division' => 'Supporting',
            'station' => 'CGK',
            'job_title' => 'STAFF CBM & GENERAL EQUIPMENT',
            'roster_team' => 'SUPPORTING',
        ],
        '221928' => [
            'division' => 'Supporting',
            'station' => 'CGK',
            'job_title' => 'STAFF CBM & GENERAL EQUIPMENT',
            'roster_team' => 'SUPPORTING',
        ],
        '241559' => [
            'station' => 'HLP',
        ],
        '241560' => [
            'division' => 'Cabin',
            'station' => 'CGK',
            'job_title' => 'STAFF CBM PRODUCTION',
            'roster_team' => 'CBM',
        ],
        '242413' => [
            'station' => 'HLP',
            'restore_active' => true,
        ],
    ];

    /**
     * Confirmed resigned employee NIKs.
     *
     * @var array<int, string>
     */
    public const RESIGNATIONS = [
        '84122840',
    ];

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (! Schema::hasTable('employees')) {
            return;
        }

        $now = now();
        $hasAocColumn = Schema::hasColumn('employees', 'aoc');
        $hasTrainingsTable = Schema::hasTable('employee_trainings');
        $hasRosterTable = Schema::hasTable('roster_entries');
        $hasRosterAocColumn = $hasRosterTable && Schema::hasColumn('roster_entries', 'aoc');

        DB::transaction(function () use ($now, $hasAocColumn, $hasTrainingsTable, $hasRosterTable, $hasRosterAocColumn): void {
            /** @var array<string, int> $divisionIds */
            $divisionIds = [];

            foreach (self::TRANSFERS as $nikKey => $transfer) {
                $nik = (string) $nikKey;
                $employee = Employee::query()
                    ->whereRaw('UPPER(TRIM(nik)) = ?', [$nik])
                    ->first();

                if (! $employee) {
                    continue;
                }

                $employeeUpdates = [
                    'station' => $transfer['station'],
                ];

                if (($transfer['restore_active'] ?? false) === true) {
                    $employeeUpdates['status'] = 'Aktif';
                    $employeeUpdates['resign_date'] = null;
                }

                if (isset($transfer['division'])) {
                    $divName = $transfer['division'];
                    if (! isset($divisionIds[$divName])) {
                        $divisionIds[$divName] = (int) Division::firstOrCreate(
                            ['name' => $divName],
                            ['status' => 'Aktif']
                        )->id;
                    }
                    $employeeUpdates['division_id'] = $divisionIds[$divName];
                }

                if (isset($transfer['job_title'])) {
                    $employeeUpdates['job_title'] = $transfer['job_title'];
                }

                if ($hasAocColumn) {
                    $employeeUpdates['aoc'] = null;
                }

                $employee->update($employeeUpdates);

                if ($hasTrainingsTable) {
                    $trainingUpdates = [
                        'station' => $transfer['station'],
                    ];

                    if (isset($transfer['job_title'])) {
                        $trainingUpdates['job_title'] = $transfer['job_title'];
                    }

                    DB::table('employee_trainings')
                        ->where(function ($query) use ($employee, $nik): void {
                            $query->where('employee_id', $employee->id)
                                ->orWhereRaw('UPPER(TRIM(employee_nik)) = ?', [$nik]);
                        })
                        ->update($trainingUpdates);
                }

                if ($hasRosterTable) {
                    $rosterUpdates = [
                        'station' => $transfer['station'],
                        'updated_at' => $now,
                    ];

                    if (isset($transfer['roster_team'])) {
                        $rosterUpdates['team'] = $transfer['roster_team'];
                    }

                    if (isset($transfer['job_title'])) {
                        $rosterUpdates['position'] = $transfer['job_title'];
                    }

                    if ($hasRosterAocColumn) {
                        $rosterUpdates['aoc'] = null;
                    }

                    DB::table('roster_entries')
                        ->whereRaw('UPPER(TRIM(employee_id)) = ?', [$nik])
                        ->whereDate('work_date', '>=', self::EFFECTIVE_DATE)
                        ->update($rosterUpdates);
                }
            }

            foreach (self::RESIGNATIONS as $nik) {
                $employee = Employee::query()
                    ->whereRaw('UPPER(TRIM(nik)) = ?', [$nik])
                    ->first();

                if (! $employee) {
                    continue;
                }

                $resignUpdates = [
                    'status' => 'Resign',
                    'resign_date' => $employee->resign_date
                        ? $employee->resign_date->toDateString()
                        : self::EFFECTIVE_DATE,
                ];

                if ($hasAocColumn) {
                    $resignUpdates['aoc'] = null;
                }

                $employee->update($resignUpdates);

                if ($hasRosterTable) {
                    DB::table('roster_entries')
                        ->whereRaw('UPPER(TRIM(employee_id)) = ?', [$nik])
                        ->whereDate('work_date', '>=', self::EFFECTIVE_DATE)
                        ->delete();
                }
            }
        });
    }
}

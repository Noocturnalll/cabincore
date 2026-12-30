<?php

namespace Database\Seeders;

use App\Models\Employee;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Authoritative AIEC CGK AOC assignment seeder sourced from Sheet "JANUARI 2027"
 * (175 employees: DCE = 21, ID = 60, IU = 44, JT = 50).
 *   php artisan db:seed --class=AiecCgkAocSeeder --force
 *
 * Strictly idempotent: existing manual AOC values are preserved unless $overwrite = true.
 */
class AiecCgkAocSeeder extends Seeder
{
    /**
     * Authoritative NIK => AOC mapping for active AIEC CGK employees.
     *
     * @var array<string, string>
     */
    public const MAPPING = [
        // DCE (21)
        '83075245' => 'DCE',
        '83040124' => 'DCE',
        '83040046' => 'DCE',
        '83102177' => 'DCE',
        '83086322' => 'DCE',
        '83040133' => 'DCE',
        '83117968' => 'DCE',
        '132513' => 'DCE',
        '145548' => 'DCE',
        '84122957' => 'DCE',
        '83040130' => 'DCE',
        '83102181' => 'DCE',
        '83040032' => 'DCE',
        '242186' => 'DCE',
        '242185' => 'DCE',
        '242184' => 'DCE',
        '140219' => 'DCE',
        '84122956' => 'DCE',
        '83086316' => 'DCE',
        '242209' => 'DCE',
        '83105157' => 'DCE',

        // ID (60)
        '83086810' => 'ID',
        '83074917' => 'ID',
        '152579' => 'ID',
        '132533' => 'ID',
        '143572' => 'ID',
        '134564' => 'ID',
        '241133' => 'ID',
        '242409' => 'ID',
        '147324' => 'ID',
        '83105164' => 'ID',
        '83075242' => 'ID',
        '241137' => 'ID',
        '83120900' => 'ID',
        '242165' => 'ID',
        '83075250' => 'ID',
        '141864' => 'ID',
        '221920' => 'ID',
        '221924' => 'ID',
        '147334' => 'ID',
        '143585' => 'ID',
        '83102190' => 'ID',
        '242159' => 'ID',
        '83103445' => 'ID',
        '147332' => 'ID',
        '140296' => 'ID',
        '221923' => 'ID',
        '132711' => 'ID',
        '83086324' => 'ID',
        '84122962' => 'ID',
        '83122118' => 'ID',
        '132522' => 'ID',
        '152587' => 'ID',
        '141777' => 'ID',
        '143583' => 'ID',
        '143582' => 'ID',
        '140691' => 'ID',
        '143577' => 'ID',
        '134362' => 'ID',
        '147347' => 'ID',
        '140292' => 'ID',
        '84124763' => 'ID',
        '83104434' => 'ID',
        '221919' => 'ID',
        '83117954' => 'ID',
        '221929' => 'ID',
        '83120037' => 'ID',
        '241557' => 'ID',
        '242408' => 'ID',
        '83086320' => 'ID',
        '134355' => 'ID',
        '132527' => 'ID',
        '152582' => 'ID',
        '84122965' => 'ID',
        '83120032' => 'ID',
        '83074622' => 'ID',
        '152597' => 'ID',
        '147328' => 'ID',
        '83040194' => 'ID',
        '134566' => 'ID',
        '84122948' => 'ID',

        // IU (44)
        '83075877' => 'IU',
        '83040090' => 'IU',
        '83040044' => 'IU',
        '83104431' => 'IU',
        '152600' => 'IU',
        '84122947' => 'IU',
        '221925' => 'IU',
        '83117959' => 'IU',
        '147322' => 'IU',
        '83099396' => 'IU',
        '140585' => 'IU',
        '83086318' => 'IU',
        '84122951' => 'IU',
        '83119926' => 'IU',
        '241136' => 'IU',
        '140244' => 'IU',
        '83075884' => 'IU',
        '83103420' => 'IU',
        '250755' => 'IU',
        '241138' => 'IU',
        '242407' => 'IU',
        '221926' => 'IU',
        '83122109' => 'IU',
        '140274' => 'IU',
        '83087497' => 'IU',
        '147361' => 'IU',
        '83040048' => 'IU',
        '83075887' => 'IU',
        '84050998' => 'IU',
        '242412' => 'IU',
        '154176' => 'IU',
        '83105165' => 'IU',
        '83102553' => 'IU',
        '242410' => 'IU',
        '83119917' => 'IU',
        '83102200' => 'IU',
        '83103415' => 'IU',
        '84124758' => 'IU',
        '83119918' => 'IU',
        '84122949' => 'IU',
        '83116130' => 'IU',
        '152596' => 'IU',
        '152561' => 'IU',
        '83040095' => 'IU',

        // JT (50)
        '83086469' => 'JT',
        '83075871' => 'JT',
        '83087494' => 'JT',
        '242411' => 'JT',
        '241552' => 'JT',
        '241562' => 'JT',
        '140594' => 'JT',
        '83119911' => 'JT',
        '83090015' => 'JT',
        '134550' => 'JT',
        '241554' => 'JT',
        '83103429' => 'JT',
        '83102185' => 'JT',
        '84122966' => 'JT',
        '132514' => 'JT',
        '134354' => 'JT',
        '83075885' => 'JT',
        '83102429' => 'JT',
        '83088475' => 'JT',
        '143586' => 'JT',
        '241553' => 'JT',
        '241134' => 'JT',
        '134584' => 'JT',
        '241556' => 'JT',
        '83117969' => 'JT',
        '147371' => 'JT',
        '83105169' => 'JT',
        '241555' => 'JT',
        '154179' => 'JT',
        '242417' => 'JT',
        '83040208' => 'JT',
        '147365' => 'JT',
        '147356' => 'JT',
        '140692' => 'JT',
        '241561' => 'JT',
        '162692' => 'JT',
        '83102749' => 'JT',
        '83105168' => 'JT',
        '141878' => 'JT',
        '83116127' => 'JT',
        '140685' => 'JT',
        '83074618' => 'JT',
        '241131' => 'JT',
        '221918' => 'JT',
        '83075874' => 'JT',
        '83040045' => 'JT',
        '140689' => 'JT',
        '83116138' => 'JT',
        '83102201' => 'JT',
        '83105221' => 'JT',
    ];

    /**
     * Run the database seeds.
     */
    public function run(bool $overwrite = false): void
    {
        if (! Schema::hasTable('employees') || ! Schema::hasColumn('employees', 'aoc')) {
            return;
        }

        $employees = Employee::query()
            ->with('division:id,name')
            ->whereRaw("UPPER(TRIM(COALESCE(station, ''))) = 'CGK'")
            ->get(['id', 'nik', 'division_id', 'station', 'aoc']);

        /** @var array<string, array<int, int>> $idsToUpdateByAoc */
        $idsToUpdateByAoc = [];
        /** @var array<string, array<int, string>> $niksByAoc */
        $niksByAoc = [];

        foreach ($employees as $employee) {
            $nikKey = strtoupper(trim((string) $employee->nik));
            if (! isset(self::MAPPING[$nikKey])) {
                continue;
            }

            $normalizedAoc = Employee::normalizeAiecCgkAoc(
                self::MAPPING[$nikKey],
                $employee->station,
                $employee->division?->name
            );

            if ($normalizedAoc === null) {
                continue;
            }

            if ($overwrite || trim((string) $employee->aoc) === '') {
                $idsToUpdateByAoc[$normalizedAoc][] = (int) $employee->id;
                $effectiveAoc = $normalizedAoc;
            } else {
                $effectiveAoc = Employee::normalizeAiecCgkAoc(
                    $employee->aoc,
                    $employee->station,
                    $employee->division?->name
                );
            }

            if ($effectiveAoc !== null) {
                $niksByAoc[$effectiveAoc][] = $nikKey;
            }
        }

        $now = now();

        DB::transaction(function () use ($idsToUpdateByAoc, $niksByAoc, $overwrite, $now): void {
            foreach ($idsToUpdateByAoc as $aoc => $ids) {
                foreach (array_chunk($ids, 200) as $chunk) {
                    Employee::query()
                        ->whereIn('id', $chunk)
                        ->update([
                            'aoc' => $aoc,
                            'updated_at' => $now,
                        ]);
                }
            }

            if (! Schema::hasTable('roster_entries') || ! Schema::hasColumn('roster_entries', 'aoc')) {
                return;
            }

            foreach ($niksByAoc as $aoc => $niks) {
                foreach (array_chunk(array_values(array_unique($niks)), 200) as $chunk) {
                    $placeholders = implode(', ', array_fill(0, count($chunk), '?'));

                    $query = DB::table('roster_entries')
                        ->whereRaw("UPPER(TRIM(COALESCE(station, ''))) = 'CGK'")
                        ->whereRaw("UPPER(TRIM(COALESCE(team, ''))) IN ('AIEC', 'AIC', '')")
                        ->whereRaw("UPPER(TRIM(employee_id)) IN ({$placeholders})", $chunk);

                    if (! $overwrite) {
                        $query->where(function ($subQuery): void {
                            $subQuery->whereNull('aoc')
                                ->orWhereRaw("TRIM(aoc) = ''");
                        });
                    }

                    $query->update([
                        'aoc' => $aoc,
                        'updated_at' => $now,
                    ]);
                }
            }
        });
    }
}

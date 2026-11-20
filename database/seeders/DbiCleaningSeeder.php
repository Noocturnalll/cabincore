<?php

namespace Database\Seeders;

use App\Models\Aircraft;
use App\Models\AircraftCleaning;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class DbiCleaningSeeder extends Seeder
{
    /**
     * Seed DBI (Daily Beautification Interior) records into aircraft_cleanings.
     */
    public function run(): void
    {
        $aircrafts = Aircraft::inRandomOrder()->limit(30)->pluck('registration')->all();
        if (empty($aircrafts)) {
            $aircrafts = ['PK-LGF', 'PK-LGP', 'PK-LUT', 'PK-LJZ', 'PK-BGF', 'PK-BKF', 'PK-LAT', 'PK-SAJ', 'PK-SAU', 'PK-WGT'];
        }

        $stations = ['CGK', 'SUB', 'DPS', 'UPG', 'KNO', 'BPN', 'YIA'];
        $shifts = ['Pagi', 'Siang', 'Malam'];
        $operators = ['Lion Air', 'Batik Air', 'Super Air Jet', 'Wings Air'];

        $remarksOptions = [
            'Daily beautification interior cockpit, passenger seats & sidewall panels',
            'Full cabin sanitization, insect/bug disinfection & air freshening treatment',
            'Deep lavatory refresh, carpet extraction & galley sanitizing',
            'Overhead bin wipe-down, PSU beautification & leather seat conditioning',
            'Cabin carpet shampooing, aisle runner refresh & cockpit glass detailing',
            'Cockpit deep beautification & passenger cabin anti-bacterial treatment',
            'Routine daily beautification interior & curtain cleaning perform',
        ];

        $records = [];
        $baseDate = Carbon::parse('2026-10-01');

        for ($i = 0; $i < 45; $i++) {
            $date = $baseDate->copy()->addDays($i % 28);
            $reg = $aircrafts[$i % count($aircrafts)];
            $station = $stations[$i % count($stations)];
            $shift = $shifts[$i % count($shifts)];
            $operator = $operators[$i % count($operators)];
            $remarks = $remarksOptions[$i % count($remarksOptions)];

            $startHour = ($shift === 'Pagi') ? 7 : (($shift === 'Siang') ? 14 : 22);
            $startAt = $date->copy()->setTime($startHour, ($i * 7) % 60);
            $endAt = $startAt->copy()->addMinutes(90 + (($i * 11) % 60));
            $manPower = ($i % 3) + 2;
            $manHour = round($startAt->diffInMinutes($endAt) / 60 * $manPower, 2);

            $status = ($i % 8 === 0) ? 'Open' : 'Closed';

            $records[] = [
                'aircraft_registration' => $reg,
                'date' => $date->toDateString(),
                'shift' => $shift,
                'type' => 'DBI',
                'status' => $status,
                'station' => $station,
                'operator' => $operator,
                'start_at' => $startAt->toDateTimeString(),
                'end_at' => $endAt->toDateTimeString(),
                'man_power' => $manPower,
                'man_hour' => $manHour,
                'remarks' => $remarks,
                'ac_status' => 'RON',
                'task_type' => 'SCHEDULED',
                'ref_no' => 'DBI-'.strtoupper(substr($station, 0, 3)).'-'.str_pad((string) ($i + 1), 4, '0', STR_PAD_LEFT),
                'created_at' => $date->toDateTimeString(),
                'updated_at' => $date->toDateTimeString(),
            ];
        }

        foreach ($records as $rec) {
            AircraftCleaning::firstOrCreate(
                [
                    'type' => 'DBI',
                    'ref_no' => $rec['ref_no'],
                ],
                $rec
            );
        }
    }
}

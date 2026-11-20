<?php

namespace Database\Seeders;

use App\Models\Ims\Category;
use App\Models\Ims\Item;
use App\Models\Ims\Location;
use App\Models\Ims\Stock;
use App\Models\Ims\Unit;
use App\Models\Stretcher;
use App\Models\StretcherTransaction;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ComprehensiveDummySeeder extends Seeder
{
    public function run(): void
    {
        $this->command?->info('🚀 Generating large volume of realistic dummy data across ALL AOCs and modules...');

        $now = now();
        $today = Carbon::today()->format('Y-m-d');

        $stations = ['CGK', 'SUB', 'KNO', 'UPG', 'DPS', 'BTH', 'HLP', 'MDC', 'BPN', 'AMQ', 'SRG', 'PLM', 'BDJ', 'KOE', 'LOP', 'PKU', 'PDG'];

        // All 6 AOC definitions supported across Lion Group
        $aocDefinitions = [
            'JT' => ['operator' => 'Lion Air', 'fltPrefix' => 'JT', 'color' => '#ef4444', 'defaultStations' => ['CGK', 'SUB', 'KNO', 'UPG', 'SRG', 'DPS', 'KOE', 'SOC', 'PDG']],
            'ID' => ['operator' => 'Batik Air', 'fltPrefix' => 'ID', 'color' => '#8b5cf6', 'defaultStations' => ['CGK', 'HLP', 'SUB', 'KNO', 'UPG', 'PLM', 'SOC']],
            'IU' => ['operator' => 'Super Air Jet', 'fltPrefix' => 'IU', 'color' => '#f59e0b', 'defaultStations' => ['CGK', 'SUB', 'KNO', 'UPG', 'MDC', 'BPN', 'SRG', 'PLM', 'DPS', 'BTH']],
            'IW' => ['operator' => 'Wings Air', 'fltPrefix' => 'IW', 'color' => '#ec4899', 'defaultStations' => ['KNO', 'UPG', 'AMQ', 'KOE', 'LOP', 'MDC']],
            'SL' => ['operator' => 'Thai Lion Air', 'fltPrefix' => 'SL', 'color' => '#10b981', 'defaultStations' => ['CGK', 'DPS', 'SUB', 'KNO']],
            'OD' => ['operator' => 'Batik Air Malaysia', 'fltPrefix' => 'OD', 'color' => '#06b6d4', 'defaultStations' => ['CGK', 'DPS', 'KNO', 'SUB']],
        ];

        // Gather aircraft registrations matched to each AOC
        $aircraftByAoc = [
            'JT' => DB::table('aircrafts')->where('maskapai', 'Lion Air')->pluck('registration')->all(),
            'ID' => DB::table('aircrafts')->where('maskapai', 'Batik Air')->pluck('registration')->all(),
            'IU' => DB::table('aircrafts')->where('maskapai', 'Super Air Jet')->pluck('registration')->all(),
            'IW' => DB::table('aircrafts')->where('maskapai', 'Wings Air')->pluck('registration')->all(),
            'OD' => DB::table('aircrafts')->where('maskapai', 'Malindo Air')->pluck('registration')->all(),
            'SL' => DB::table('aircrafts')->where('maskapai', 'Thai Lion Air')->pluck('registration')->all(),
        ];

        // Realistic fallbacks if any list is sparse
        if (count($aircraftByAoc['JT']) < 5) {
            $aircraftByAoc['JT'] = ['PK-LQA', 'PK-LQB', 'PK-LQC', 'PK-LQD', 'PK-LQE', 'PK-LZA', 'PK-LZB', 'PK-LZC', 'PK-LGF', 'PK-LGP', 'PK-LGQ'];
        }
        if (count($aircraftByAoc['ID']) < 5) {
            $aircraftByAoc['ID'] = ['PK-BAX', 'PK-BAY', 'PK-BAZ', 'PK-BKG', 'PK-BKH', 'PK-BKL', 'PK-BKM', 'PK-BKU', 'PK-LUH', 'PK-LUJ'];
        }
        if (count($aircraftByAoc['IU']) < 5) {
            $aircraftByAoc['IU'] = ['PK-SAA', 'PK-SAB', 'PK-SAC', 'PK-SJA', 'PK-SJB', 'PK-SJC', 'PK-SJD', 'PK-SJE', 'PK-SJF'];
        }
        if (count($aircraftByAoc['IW']) < 5) {
            $aircraftByAoc['IW'] = ['PK-WGA', 'PK-WGB', 'PK-WGC', 'PK-WGD', 'PK-WGE', 'PK-WGF', 'PK-WGG', 'PK-WGH'];
        }
        if (count($aircraftByAoc['SL']) < 5) {
            $aircraftByAoc['SL'] = ['HS-LGI', 'HS-LGJ', 'HS-LGK', 'HS-LGL', 'HS-LGM', 'HS-LGO', 'HS-LUH', 'HS-LUJ', 'HS-LTL', 'HS-LTP'];
        }
        if (count($aircraftByAoc['OD']) < 5) {
            $aircraftByAoc['OD'] = ['9M-LRR', '9M-LRP', '9M-LNC', '9M-LNG', '9M-LNM', '9M-LNP', '9M-LNQ', '9M-LNR', '9M-LNV', '9M-LNY'];
        }

        // All aircraft flattened
        $allRegistrations = array_merge(...array_values($aircraftByAoc));

        // Grab employees
        $employees = DB::table('employees')->select('nik', 'name', 'station')->take(100)->get();

        // ══════════════════════════════════════════════════════════
        // 0. AOC STATION CAPACITIES MASTER (SL & OD added if missing)
        // ══════════════════════════════════════════════════════════
        if (Schema::hasTable('aoc_station_capacities')) {
            $this->command?->info('  -> Ensuring AOC Station Capacities for ALL AOCs...');
            $slCaps = [
                ['doc_type' => 'NSRDI', 'station' => 'CGK', 'aoc' => 'SL', 'per_day' => 2],
                ['doc_type' => 'NSRDI', 'station' => 'DPS', 'aoc' => 'SL', 'per_day' => 2],
                ['doc_type' => 'NSRDI', 'station' => 'SUB', 'aoc' => 'SL', 'per_day' => 1],
                ['doc_type' => 'WO', 'station' => 'CGK', 'aoc' => 'SL', 'per_day' => 2],
                ['doc_type' => 'WO', 'station' => 'DPS', 'aoc' => 'SL', 'per_day' => 1],
            ];
            $odCaps = [
                ['doc_type' => 'NSRDI', 'station' => 'CGK', 'aoc' => 'OD', 'per_day' => 2],
                ['doc_type' => 'NSRDI', 'station' => 'DPS', 'aoc' => 'OD', 'per_day' => 2],
                ['doc_type' => 'NSRDI', 'station' => 'KNO', 'aoc' => 'OD', 'per_day' => 1],
                ['doc_type' => 'WO', 'station' => 'CGK', 'aoc' => 'OD', 'per_day' => 2],
                ['doc_type' => 'WO', 'station' => 'DPS', 'aoc' => 'OD', 'per_day' => 1],
            ];
            foreach (array_merge($slCaps, $odCaps) as $cap) {
                DB::table('aoc_station_capacities')->updateOrInsert(
                    ['doc_type' => $cap['doc_type'], 'station' => $cap['station'], 'aoc' => $cap['aoc']],
                    ['per_day' => $cap['per_day'], 'created_at' => $now, 'updated_at' => $now]
                );
            }
        }

        // ══════════════════════════════════════════════════════════
        // 1. A/C RON & STANDBY (Past 14 Days + Today across ALL AOCs)
        // ══════════════════════════════════════════════════════════
        $this->command?->info('  -> Seeding A/C RON & Standbies for ALL AOCs (hundreds of rows)...');
        $ronRows = [];
        for ($day = 14; $day >= 0; $day--) {
            $rDate = Carbon::today()->subDays($day)->format('Y-m-d');
            $seq = 1;
            foreach ($aocDefinitions as $code => $def) {
                $numForAoc = rand(3, 6);
                for ($k = 0; $k < $numForAoc; $k++) {
                    $regList = $aircraftByAoc[$code];
                    $reg = $regList[array_rand($regList)];
                    $sta = $def['defaultStations'][array_rand($def['defaultStations'])];
                    $ronRows[] = [
                        'ron_date' => $rDate,
                        'no_seq' => $seq++,
                        'reg_flt' => $reg,
                        'ex_flt' => $def['fltPrefix'].'-'.rand(100, 999),
                        'sta_ata' => str_pad(rand(19, 23), 2, '0', STR_PAD_LEFT).':'.str_pad(rand(0, 59), 2, '0', STR_PAD_LEFT),
                        'stand' => 'A'.rand(10, 55),
                        'flt_no' => $def['fltPrefix'].'-'.rand(100, 999),
                        'route' => $sta.'-CGK',
                        'std' => '0'.rand(5, 8).':'.str_pad(rand(0, 59), 2, '0', STR_PAD_LEFT),
                        'remarks' => "RON {$def['operator']} Standby & Routine Maintenance",
                        'note' => 'Cabin daily inspection done',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }
        }
        foreach (array_chunk($ronRows, 100) as $chunk) {
            DB::table('ac_rons')->insert($chunk);
        }

        // Standby aircraft for ALL AOCs
        $standbyRows = [];
        $sbSeq = 1;
        foreach ($aocDefinitions as $code => $def) {
            $regList = $aircraftByAoc[$code];
            for ($k = 0; $k < 3; $k++) {
                $reg = $regList[array_rand($regList)];
                $standbyRows[] = [
                    'airline_category' => $code,
                    'no_seq' => $sbSeq++,
                    'reg_flt' => $reg,
                    'parking' => 'B'.rand(1, 30),
                    'plan_rts' => Carbon::now()->addDays(rand(1, 5))->format('d/m/Y'),
                    'remarks' => collect([
                        "Scheduled A-Check & Cabin Deep Clean {$def['operator']}",
                        'Awaiting Spare Parts for Seat Track',
                        "Routine Overnight Standby {$code}",
                        'Avionics IFE Firmware Upgrade',
                    ])->random(),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }
        DB::table('ac_standbies')->insert($standbyRows);

        // ══════════════════════════════════════════════════════════
        // 2. ICT FINDINGS (120+ findings across ALL AOCs)
        // ══════════════════════════════════════════════════════════
        $this->command?->info('  -> Seeding ICT Findings across ALL AOCs...');
        $ictDescriptions = [
            'Seat recline mechanism jam di row 14A',
            'Tray table latch patah di seat 21C',
            'Armrest cover sobek di row 08F',
            'Seat belt buckle aus / sulit dikunci di 12B',
            'Reading light tidak menyala row 05D',
            'Overhead bin door latch kendur bin 18L',
            'Lavatory forward faucet sensor intermittent',
            'Carpet aisle kotor dan perlu deep cleaning / spot removal',
            'Life vest pouch robek di seat 19E',
            'Cabin window shade lepas jalur di 24F',
            'Passenger Service Unit (PSU) panel loose row 11',
            'Emergency exit row light indicator flickering',
            'Galley waste bin door spring broken',
            'Seat cushion bottom dirty / ink stain row 07B',
            'Aisle floor emergency lighting strip detached section 3',
        ];

        $ictRows = [];
        for ($day = 30; $day >= 0; $day--) {
            $date = Carbon::today()->subDays($day)->format('Y-m-d');
            $fIdx = 1;
            foreach ($aocDefinitions as $code => $def) {
                $regList = $aircraftByAoc[$code];
                $reg = $regList[array_rand($regList)];
                $status = ($day === 0 && rand(0, 1) === 0) || ($day <= 2 && rand(0, 2) === 0) ? 'Open' : 'Closed';
                $ictRows[] = [
                    'date' => $date,
                    'no_finding' => "ICT-{$code}-".Carbon::parse($date)->format('md').'-'.str_pad($fIdx++, 3, '0', STR_PAD_LEFT),
                    'operator' => $def['operator'],
                    'aircraft_registration' => $reg,
                    'defect_description' => $ictDescriptions[array_rand($ictDescriptions)],
                    'remarks' => $status === 'Open' ? "Dalam penanganan tim On-Duty {$code}" : 'Perbaikan tuntas, part diganti dan serviceable',
                    'status' => $status,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }
        foreach (array_chunk($ictRows, 100) as $chunk) {
            DB::table('ict_findings')->insert($chunk);
        }

        // ══════════════════════════════════════════════════════════
        // 3. CML LOGS (across ALL AOCs)
        // ══════════════════════════════════════════════════════════
        $this->command?->info('  -> Seeding CML Logs across ALL AOCs...');
        $cmlDescriptions = [
            'Transit Check inspection: Cabin visual check satisfactory',
            'DBI Beautification check completed: all seats cleaned & aligned',
            'CML item: Passenger seat bottom cushion replaced on row 12A',
            'Transit check: Lavatory water system and vacuum flush verified OK',
            'CML item: Reading light LED assembly replaced row 04C',
            'Transit check: Overhead bin latch lubrication and adjustment',
            'DBI: Window shades cleaned and aligned all rows',
            'CML item: Armrest cap re-attached and secured',
            'Transit check: Emergency equipment safety pins inspected',
            'CML item: Tray table latch replaced and re-tensioned',
        ];

        $cmlRows = [];
        for ($day = 30; $day >= 0; $day--) {
            $date = Carbon::today()->subDays($day)->format('Y-m-d');
            $cIdx = 1;
            foreach ($aocDefinitions as $code => $def) {
                $regList = $aircraftByAoc[$code];
                $reg = $regList[array_rand($regList)];
                $sta = $def['defaultStations'][array_rand($def['defaultStations'])];
                $status = ($day === 0 && rand(0, 2) === 0) || ($day <= 1 && rand(0, 3) === 0) ? 'Open' : 'Closed';
                $cmlRows[] = [
                    'date' => $date,
                    'operator' => $def['operator'],
                    'aircraft_registration' => $reg,
                    'ac_status' => rand(0, 15) === 0 ? 'AOG' : 'Serviceable',
                    'station' => $sta,
                    'doc_type' => 'CML',
                    'no_doc' => "CML-{$code}-".Carbon::parse($date)->format('md').'-'.str_pad($cIdx++, 3, '0', STR_PAD_LEFT),
                    'description' => $cmlDescriptions[array_rand($cmlDescriptions)],
                    'status' => $status,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }
        foreach (array_chunk($cmlRows, 100) as $chunk) {
            DB::table('cml_logs')->insert($chunk);
        }

        // ══════════════════════════════════════════════════════════
        // 4. DJA, WO, DMI, NSRDI (Balanced across ALL 6 AOCs)
        // ══════════════════════════════════════════════════════════
        $this->command?->info('  -> Seeding DJA, WO, DMI, NSRDI (Planned & Unplanned) for ALL AOCs...');
        $woPlanned = [];
        $woUnplanned = [];
        $dmiPlanned = [];
        $dmiUnplanned = [];
        $nsrdiPlanned = [];
        $nsrdiUnplanned = [];

        for ($day = 30; $day >= 0; $day--) {
            $date = Carbon::today()->subDays($day)->format('Y-m-d');
            $djaIdx = 1;

            foreach ($aocDefinitions as $code => $def) {
                $regList = $aircraftByAoc[$code];
                $tasksForAoc = rand(2, 4);

                for ($t = 0; $t < $tasksForAoc; $t++) {
                    $jobType = collect(['R01/WO', 'DMI', 'AOC/NSRDI'])->random();
                    $taskId = "DJA-{$code}-".Carbon::parse($date)->format('md').'-'.str_pad($djaIdx++, 3, '0', STR_PAD_LEFT);
                    $station = $def['defaultStations'][array_rand($def['defaultStations'])];
                    $reg = $regList[array_rand($regList)];
                    $op = $def['operator'];

                    $djaId = DB::table('daily_job_assignments')->insertGetId([
                        'aircraft_registration' => $reg,
                        'date' => $date,
                        'task_id' => $taskId,
                        'job_type' => $jobType,
                        'description' => "Planned task {$jobType} on {$reg} ({$code}) at {$station}",
                        'station' => $station,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);

                    $isClosed = ($day > 2) || ($day > 0 && rand(0, 4) !== 0) || ($day === 0 && rand(0, 2) === 0);
                    $status = $isClosed ? 'Closed' : 'Open';

                    if ($jobType === 'R01/WO') {
                        $woPlanned[] = [
                            'dja_id' => $djaId,
                            'aircraft_registration' => $reg,
                            'date' => $date,
                            'wo_number' => "WO-P-{$code}-".rand(10000, 99999),
                            'wo_category' => collect(['A-Check', 'C-Check', 'Routine', 'Defect'])->random(),
                            'description' => "Work order planned dari DJA {$taskId}",
                            'status' => $status,
                            'plan_station' => $station,
                            'act_station' => $station,
                            'operator' => $op,
                            'work_group' => collect(['Cabin', 'AIC', 'Painting'])->random(),
                            'man_hour' => rand(2, 8),
                            'start_at' => Carbon::parse($date)->setTime(8, 0),
                            'end_at' => $isClosed ? Carbon::parse($date)->setTime(14, 30) : null,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                    } elseif ($jobType === 'DMI') {
                        $dmiPlanned[] = [
                            'dja_id' => $djaId,
                            'aircraft_registration' => $reg,
                            'date' => $date,
                            'dmi_number' => "DMI-P-{$code}-".rand(10000, 99999),
                            'dmi_category' => collect(['Structural', 'System', 'Avionics', 'Interior'])->random(),
                            'description' => "DMI item rectification planned {$taskId}",
                            'status' => $status,
                            'plan_station' => $station,
                            'act_station' => $station,
                            'operator' => $op,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                    } else {
                        $nsrdiPlanned[] = [
                            'dja_id' => $djaId,
                            'aircraft_registration' => $reg,
                            'plan_date' => $date,
                            'report_date' => $date,
                            'nsrdi_number' => "NSRDI-P-{$code}-".rand(10000, 99999),
                            'category' => collect(['SB', 'AD', 'EO'])->random(),
                            'description' => "NSRDI modification task {$taskId}",
                            'status' => $status,
                            'plan_station' => $station,
                            'act_station' => $station,
                            'due_date' => Carbon::parse($date)->addDays(rand(5, 30))->format('Y-m-d'),
                            'aoc' => $op,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                    }
                }

                // Unplanned Tasks for this AOC (always closed or open if recorded today)
                $uRegList = $aircraftByAoc[$code];
                $uReg = $uRegList[array_rand($uRegList)];
                $uSta = $def['defaultStations'][array_rand($def['defaultStations'])];
                $isClosed = ($day > 1 && rand(0, 3) !== 0);

                // Unplanned WO
                $woUnplanned[] = [
                    'dja_id' => null,
                    'aircraft_registration' => $uReg,
                    'date' => $date,
                    'wo_number' => "WO-U-{$code}-".Carbon::parse($date)->format('md').rand(100, 999),
                    'wo_category' => 'Defect',
                    'description' => "Unplanned defect rectification {$code}",
                    'status' => $isClosed ? 'Closed' : 'Open',
                    'plan_station' => $uSta,
                    'act_station' => $uSta,
                    'operator' => $def['operator'],
                    'work_group' => collect(['Cabin', 'AIC', 'Painting'])->random(),
                    'man_hour' => rand(1, 4),
                    'start_at' => Carbon::parse($date)->setTime(10, 0),
                    'end_at' => $isClosed ? Carbon::parse($date)->setTime(12, 45) : null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];

                // Unplanned DMI
                $dmiUnplanned[] = [
                    'dja_id' => null,
                    'aircraft_registration' => $uReg,
                    'date' => $date,
                    'dmi_number' => "DMI-U-{$code}-".Carbon::parse($date)->format('md').rand(100, 999),
                    'dmi_category' => 'System',
                    'description' => "Unplanned DMI discovery {$code}",
                    'status' => $isClosed ? 'Closed' : 'Open',
                    'plan_station' => $uSta,
                    'act_station' => $uSta,
                    'operator' => $def['operator'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ];

                // Unplanned NSRDI (with realistic overdue status)
                $isOverdue = ($day >= 5 && rand(0, 2) === 0);
                $status = $isOverdue ? 'Open' : (($day > 1 && rand(0, 3) !== 0) ? 'Closed' : 'Open');
                $dueDate = $isOverdue
                    ? Carbon::parse($date)->subDays(rand(2, 20))->format('Y-m-d')
                    : Carbon::parse($date)->addDays(rand(2, 20))->format('Y-m-d');

                $nsrdiUnplanned[] = [
                    'dja_id' => null,
                    'aircraft_registration' => $uReg,
                    'plan_date' => null,
                    'report_date' => $date,
                    'nsrdi_number' => "NSRDI-U-{$code}-".Carbon::parse($date)->format('md').rand(100, 999),
                    'category' => collect(['SB', 'AD', 'EO'])->random(),
                    'description' => "Unplanned defect / NSRDI log {$code}",
                    'status' => $status,
                    'plan_station' => $uSta,
                    'act_station' => $uSta,
                    'due_date' => $dueDate,
                    'aoc' => $def['operator'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        // Chunk inserts
        foreach (array_chunk(array_merge($woPlanned, $woUnplanned), 100) as $c) {
            DB::table('wo_logs')->insert($c);
        }
        foreach (array_chunk(array_merge($dmiPlanned, $dmiUnplanned), 100) as $c) {
            DB::table('dmi_logs')->insert($c);
        }
        foreach (array_chunk(array_merge($nsrdiPlanned, $nsrdiUnplanned), 100) as $c) {
            DB::table('nsrdi_logs')->insert($c);
        }

        // ══════════════════════════════════════════════════════════
        // 5. AIRCRAFT CLEANING (Transit is strictly ALWAYS Closed!)
        // ══════════════════════════════════════════════════════════
        $this->command?->info('  -> Seeding Aircraft Cleanings across ALL AOCs (Transit strictly Closed)...');
        $shifts = ['Pagi', 'Siang', 'Malam'];
        $acTypes = ['Transit', 'DCI', 'DCE', 'General', 'GCI', 'GCE'];
        $cleaningRows = [];

        for ($day = 30; $day >= 0; $day--) {
            $date = Carbon::today()->subDays($day)->format('Y-m-d');
            foreach ($aocDefinitions as $code => $def) {
                $regList = $aircraftByAoc[$code];
                $reg = $regList[array_rand($regList)];
                $sta = $def['defaultStations'][array_rand($def['defaultStations'])];
                $type = $acTypes[array_rand($acTypes)];

                // VITAL RULE: Transit Cleaning has NO open status. Always 'Closed' / 'Sudah Dikerjakan'!
                $status = ($type === 'Transit')
                    ? 'Closed'
                    : (($day === 0 && rand(0, 1) === 0) ? 'Open' : 'Closed');

                $cleaningRows[] = [
                    'aircraft_registration' => $reg,
                    'date' => $date,
                    'shift' => $shifts[array_rand($shifts)],
                    'type' => $type,
                    'status' => $status,
                    'remarks' => "{$type} cleaning {$code} di {$sta} ({$status})",
                    'operator' => $def['operator'],
                    'station' => $sta,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }
        foreach (array_chunk($cleaningRows, 150) as $c) {
            DB::table('aircraft_cleanings')->insert($c);
        }

        // ══════════════════════════════════════════════════════════
        // 6. IMS (Master Data, Items, Stocks, Transactions)
        // ══════════════════════════════════════════════════════════
        $this->command?->info('  -> Seeding IMS Items, Stocks & Transactions...');
        $this->call(Ims\ImsMasterSeeder::class);

        $catAvionics = Category::where('code', 'CAT-01')->first() ?: Category::first();
        $catHydraulic = Category::where('code', 'CAT-02')->first() ?: Category::first();
        $catLandingGear = Category::where('code', 'CAT-03')->first() ?: Category::first();
        $catEngine = Category::where('code', 'CAT-04')->first() ?: Category::first();
        $catElectrical = Category::where('code', 'CAT-05')->first() ?: Category::first();
        $catConsumable = Category::where('code', 'CAT-07')->first() ?: Category::first();
        $catTools = Category::where('code', 'CAT-08')->first() ?: Category::first();

        $unitPcs = Unit::where('code', 'PCS')->first() ?: Unit::first();
        $unitSet = Unit::where('code', 'SET')->first() ?: Unit::first();
        $unitEa = Unit::where('code', 'EA')->first() ?: Unit::first();

        $locWhA = Location::where('code', 'WH-A')->first() ?: Location::first();
        $locWhB = Location::where('code', 'WH-B')->first() ?: $locWhA;
        $locShelf = Location::where('code', 'WH-A-R01-S01')->first() ?: $locWhA;
        $locRepair = Location::where('code', 'REPAIR-AREA')->first() ?: $locWhA;

        $imsCatalog = [
            ['part_number' => 'SB-B737-001', 'name' => 'Passenger Seat Belt (Economy)', 'category_id' => $catConsumable->id, 'unit_id' => $unitPcs->id, 'min_stock' => 50, 'max_stock' => 300, 'qty' => 180],
            ['part_number' => 'TT-A320-102', 'name' => 'Meal Tray Table Assembly', 'category_id' => $catAvionics->id, 'unit_id' => $unitEa->id, 'min_stock' => 20, 'max_stock' => 100, 'qty' => 45],
            ['part_number' => 'AR-B737-203', 'name' => 'Aisle Armrest Assembly', 'category_id' => $catAvionics->id, 'unit_id' => $unitPcs->id, 'min_stock' => 15, 'max_stock' => 60, 'qty' => 28],
            ['part_number' => 'LV-UNIV-004', 'name' => 'Adult Life Vest (Yellow)', 'category_id' => $catConsumable->id, 'unit_id' => $unitPcs->id, 'min_stock' => 100, 'max_stock' => 500, 'qty' => 320],
            ['part_number' => 'OM-DROP-005', 'name' => 'Passenger Oxygen Mask Assembly', 'category_id' => $catConsumable->id, 'unit_id' => $unitSet->id, 'min_stock' => 30, 'max_stock' => 150, 'qty' => 85],
            ['part_number' => 'RL-LED-006',  'name' => 'Reading Light Unit (LED)', 'category_id' => $catElectrical->id, 'unit_id' => $unitPcs->id, 'min_stock' => 25, 'max_stock' => 120, 'qty' => 60],
            ['part_number' => 'OH-LTCH-007', 'name' => 'Overhead Stowage Bin Latch Mechanism', 'category_id' => $catTools->id, 'unit_id' => $unitEa->id, 'min_stock' => 10, 'max_stock' => 50, 'qty' => 22],
            ['part_number' => 'LAV-FC-008',  'name' => 'Lavatory Automatic Water Faucet', 'category_id' => $catAvionics->id, 'unit_id' => $unitEa->id, 'min_stock' => 8, 'max_stock' => 30, 'qty' => 14],
            ['part_number' => 'SMK-DET-009', 'name' => 'Lavatory Smoke Detector Optical Sensor', 'category_id' => $catAvionics->id, 'unit_id' => $unitPcs->id, 'min_stock' => 10, 'max_stock' => 40, 'qty' => 19],
            ['part_number' => 'CPT-TILE-010', 'name' => 'Aircraft Cabin Carpet Tile 50x50', 'category_id' => $catConsumable->id, 'unit_id' => $unitPcs->id, 'min_stock' => 150, 'max_stock' => 800, 'qty' => 420],
            ['part_number' => 'WS-MECH-011', 'name' => 'Passenger Window Shade Assembly', 'category_id' => $catAvionics->id, 'unit_id' => $unitSet->id, 'min_stock' => 20, 'max_stock' => 80, 'qty' => 38],
            ['part_number' => 'PSU-PNL-012', 'name' => 'Passenger Service Unit (PSU) Panel', 'category_id' => $catElectrical->id, 'unit_id' => $unitEa->id, 'min_stock' => 12, 'max_stock' => 50, 'qty' => 25],
            ['part_number' => 'CUS-B737-013', 'name' => 'Fire-Block Foam Seat Cushion (Bottom)', 'category_id' => $catConsumable->id, 'unit_id' => $unitPcs->id, 'min_stock' => 30, 'max_stock' => 150, 'qty' => 74],
            ['part_number' => 'CUS-BACK-014', 'name' => 'Seat Back Dress Cover (Leather Blue)', 'category_id' => $catConsumable->id, 'unit_id' => $unitPcs->id, 'min_stock' => 40, 'max_stock' => 200, 'qty' => 110],
            ['part_number' => 'GAL-LCH-015', 'name' => 'Galley Standard Meal Cart Lock Latch', 'category_id' => $catTools->id, 'unit_id' => $unitEa->id, 'min_stock' => 15, 'max_stock' => 60, 'qty' => 33],
            ['part_number' => 'EMG-LGT-016', 'name' => 'Emergency Exit Floor Proximity Light Bar', 'category_id' => $catElectrical->id, 'unit_id' => $unitSet->id, 'min_stock' => 10, 'max_stock' => 40, 'qty' => 18],
            ['part_number' => 'LAV-MRR-017', 'name' => 'Lavatory Impact-Resistant Safety Mirror', 'category_id' => $catConsumable->id, 'unit_id' => $unitEa->id, 'min_stock' => 5, 'max_stock' => 20, 'qty' => 9],
            ['part_number' => 'HYD-SEAL-018', 'name' => 'Hydraulic Aileron Actuator O-Ring Seal', 'category_id' => $catHydraulic->id, 'unit_id' => $unitPcs->id, 'min_stock' => 25, 'max_stock' => 100, 'qty' => 52],
            ['part_number' => 'BRAKE-ASSY-019', 'name' => 'Main Landing Gear Carbon Brake Rotor', 'category_id' => $catLandingGear->id, 'unit_id' => $unitSet->id, 'min_stock' => 4, 'max_stock' => 16, 'qty' => 8],
            ['part_number' => 'ENG-IGN-020', 'name' => 'CFM56 Engine Spark Igniter Plug', 'category_id' => $catEngine->id, 'unit_id' => $unitEa->id, 'min_stock' => 6, 'max_stock' => 24, 'qty' => 12],
        ];

        foreach ($imsCatalog as $itemData) {
            $qty = $itemData['qty'];
            unset($itemData['qty']);

            $item = Item::updateOrCreate(
                ['part_number' => $itemData['part_number']],
                array_merge($itemData, [
                    'description' => $itemData['name'],
                    'tracking_type' => 'serialized',
                    'is_rotable' => true,
                    'is_active' => true,
                    'default_location_id' => $locShelf->id,
                ])
            );

            Stock::updateOrCreate(
                ['item_id' => $item->id, 'location_id' => $locShelf->id],
                ['qty_on_hand' => $qty, 'qty_reserved' => rand(0, 5), 'created_at' => $now, 'updated_at' => $now]
            );
            Stock::updateOrCreate(
                ['item_id' => $item->id, 'location_id' => $locWhB->id],
                ['qty_on_hand' => rand(10, 50), 'qty_reserved' => 0, 'created_at' => $now, 'updated_at' => $now]
            );
            Stock::updateOrCreate(
                ['item_id' => $item->id, 'location_id' => $locRepair->id],
                ['qty_on_hand' => rand(1, 4), 'qty_reserved' => 0, 'created_at' => $now, 'updated_at' => $now]
            );
        }

        // Transactions
        if (Schema::hasTable('ims_transactions')) {
            $firstItem = Item::first();
            $userId = DB::table('users')->value('id') ?: 1;
            $txCount = DB::table('ims_transactions')->count();
            for ($tx = 1; $tx <= 20; $tx++) {
                $code = 'TX-'.now()->format('Ym').'-'.str_pad($txCount + $tx, 5, '0', STR_PAD_LEFT);
                $txId = DB::table('ims_transactions')->insertGetId([
                    'code' => $code,
                    'type' => collect(['issue', 'receipt', 'transfer', 'return', 'repair'])->random(),
                    'status' => collect(['approved', 'completed', 'submitted'])->random(),
                    'usage_type' => 'routine',
                    'purpose_description' => 'Permintaan penggantian part kabin operasional',
                    'reference_no' => 'REQ-'.rand(1000, 9999),
                    'aircraft_registration' => $allRegistrations[array_rand($allRegistrations)],
                    'requested_by' => $userId,
                    'requested_at' => Carbon::now()->subDays(rand(0, 10)),
                    'submitted_at' => Carbon::now()->subDays(rand(0, 10)),
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                if (Schema::hasTable('ims_transaction_items') && $firstItem) {
                    DB::table('ims_transaction_items')->insert([
                        'transaction_id' => $txId,
                        'item_id' => $firstItem->id,
                        'location_id' => $locShelf->id,
                        'qty' => rand(1, 4),
                        'condition' => 'serviceable',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }
        }

        // ══════════════════════════════════════════════════════════
        // 7. ATTENDANCE RECORDS (across stations)
        // ══════════════════════════════════════════════════════════
        $this->command?->info('  -> Seeding Attendance Records across stations...');
        if ($employees->isNotEmpty()) {
            $attRows = [];
            for ($day = 20; $day >= 0; $day--) {
                $workDate = Carbon::today()->subDays($day)->format('Y-m-d');
                foreach ($employees as $emp) {
                    $statusCode = collect(['H', 'H', 'H', 'H', 'H', 'S', 'I', 'OFF'])->random();
                    $statusGroup = match ($statusCode) {
                        'H' => 'HADIR',
                        'S' => 'SAKIT',
                        'I' => 'IZIN',
                        'OFF' => 'OFF',
                        default => 'HADIR',
                    };

                    $clockIn = $statusCode === 'H' ? '07:'.str_pad(rand(40, 59), 2, '0', STR_PAD_LEFT) : null;
                    $clockOut = $statusCode === 'H' ? '16:'.str_pad(rand(0, 25), 2, '0', STR_PAD_LEFT) : null;

                    $attRows[] = [
                        'employee_nik' => $emp->nik,
                        'employee_name' => $emp->name,
                        'station' => $emp->station ?: 'CGK',
                        'work_date' => $workDate,
                        'status_code' => $statusCode,
                        'status_group' => $statusGroup,
                        'scheduled_start' => '08:00',
                        'clock_in' => $clockIn,
                        'clock_out' => $clockOut,
                        'late_minutes' => ($statusCode === 'H' && rand(0, 10) === 0) ? rand(5, 20) : 0,
                        'early_leave_minutes' => 0,
                        'source' => 'ROSTER',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }
            foreach (array_chunk($attRows, 200) as $chunk) {
                DB::table('attendance_records')->upsert(
                    $chunk,
                    ['employee_nik', 'work_date'],
                    ['employee_name', 'station', 'status_code', 'status_group', 'scheduled_start', 'clock_in', 'clock_out', 'late_minutes', 'early_leave_minutes', 'source', 'updated_at']
                );
            }
        }

        // ══════════════════════════════════════════════════════════
        // 8. STRETCHERS & TRANSACTIONS
        // ══════════════════════════════════════════════════════════
        $this->command?->info('  -> Seeding Stretcher Transactions...');
        $this->call(StretcherSeeder::class);

        $s1 = Stretcher::where('code', 'STR-01')->first();
        if ($s1) {
            StretcherTransaction::updateOrCreate(
                ['flight_number' => 'JT-710', 'date' => $today],
                [
                    'stretcher_id' => $s1->id,
                    'aircraft_registration' => $allRegistrations[array_rand($allRegistrations)],
                    'origin_station' => 'CGK',
                    'destination_station' => 'UPG',
                    'route' => 'CGK - UPG',
                    'passenger_name' => 'Ny. Ratna Dewi',
                    'medical_notes' => 'Pasien rujukan pasca operasi, didampingi tim medis.',
                    'status' => 'IN_USE',
                    'pic_name' => 'Tim CBM On-Duty CGK',
                    'notes' => 'Pemasangan di row 29-31 selesai 05:30 WIB.',
                ]
            );
        }

        // ══════════════════════════════════════════════════════════
        // 9. KPI TARGETS & SCORECARD VALUES
        // ══════════════════════════════════════════════════════════
        $this->command?->info('  -> Seeding KPI Targets & Monthly Manual Values...');
        $kpiConfig = config('kpi_scorecard.kpis', []);
        foreach ($kpiConfig as $key => $conf) {
            DB::table('kpi_targets')->updateOrInsert(
                ['kpi_key' => $key, 'year' => 2026],
                [
                    'target' => $conf['target'] ?? 90,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );

            for ($m = 1; $m <= 10; $m++) {
                $val = ($conf['unit'] ?? '') === 'percent' ? rand(88, 98) : rand(15, 65);
                DB::table('kpi_manual_values')->updateOrInsert(
                    ['kpi_key' => $key, 'year' => 2026, 'month' => $m],
                    [
                        'value' => $val,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]
                );
            }
        }

        $this->command?->info('✅ All modules successfully filled with abundant realistic dummy data across ALL AOCs!');
    }
}

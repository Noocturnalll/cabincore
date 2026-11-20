<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Closed capacity per day for each station x AOC x document type, as the TARGET sheet of the weekly
 * "SUMMARY DJA R01 CABIN ON-DUTY" meeting workbook keeps it. The first values are copied from that sheet.
 */
return new class extends Migration
{
    /** station => [JT, ID, IU, IW] per document type, from the TARGET sheet */
    private const TARGET = [
        'NSRDI' => [
            'CGK' => [2, 7, 7, 0], 'HLP' => [0, 2, 0, 0], 'SUB' => [1, 2, 2, 0], 'KNO' => [1, 1, 1, 3], 'UPG' => [1, 1, 1, 3],
            'MDC' => [0, 0, 1, 1], 'BPN' => [0, 0, 1, 0], 'AMQ' => [0, 0, 0, 2], 'SRG' => [1, 0, 1, 0], 'PLM' => [0, 1, 2, 0],
            'DPS' => [1, 0, 1, 0], 'KOE' => [1, 0, 0, 1], 'LOP' => [0, 0, 0, 2], 'SOC' => [1, 1, 0, 0], 'PDG' => [1, 0, 0, 0],
            'PKU' => [0, 0, 0, 0], 'BTH' => [0, 0, 1, 0], 'YIA' => [0, 0, 0, 0],
        ],
        'DMI' => [
            'CGK' => [2, 2, 2, 0], 'HLP' => [0, 1, 0, 0], 'SUB' => [1, 0, 1, 0], 'KNO' => [1, 1, 0, 0], 'UPG' => [1, 0, 0, 1],
            'MDC' => [1, 0, 0, 0], 'BPN' => [0, 0, 1, 0], 'AMQ' => [0, 0, 0, 1], 'SRG' => [0, 0, 1, 0], 'PLM' => [0, 1, 0, 0],
            'DPS' => [0, 1, 0, 0], 'KOE' => [0, 1, 0, 0], 'LOP' => [0, 0, 0, 1], 'SOC' => [0, 0, 1, 0], 'PDG' => [0, 1, 0, 0],
            'PKU' => [0, 0, 1, 0], 'BTH' => [1, 0, 0, 0], 'YIA' => [0, 0, 0, 0],
        ],
        'WO' => [
            'CGK' => [4, 4, 5, 0], 'HLP' => [0, 2, 0, 0], 'SUB' => [1, 1, 1, 0], 'KNO' => [1, 1, 1, 1], 'UPG' => [1, 1, 1, 1],
            'MDC' => [1, 0, 0, 1], 'BPN' => [1, 0, 0, 0], 'AMQ' => [0, 0, 0, 2], 'SRG' => [0, 0, 1, 0], 'PLM' => [0, 0, 1, 0],
            'DPS' => [0, 1, 0, 0], 'KOE' => [0, 0, 0, 1], 'LOP' => [0, 0, 0, 1], 'SOC' => [0, 1, 0, 0], 'PDG' => [0, 1, 0, 0],
            'PKU' => [0, 0, 1, 0], 'BTH' => [0, 1, 0, 0], 'YIA' => [0, 0, 0, 0],
        ],
    ];

    private const AOCS = ['JT', 'ID', 'IU', 'IW'];

    public function up(): void
    {
        Schema::create('aoc_station_capacities', function (Blueprint $table) {
            $table->id();
            $table->string('doc_type', 10);   // NSRDI | DMI | WO
            $table->string('station', 10);
            $table->string('aoc', 10);
            $table->unsignedSmallInteger('per_day')->default(0);
            $table->timestamps();
            $table->unique(['doc_type', 'station', 'aoc']);
        });

        $now = now();
        $rows = [];
        foreach (self::TARGET as $doc => $stations) {
            foreach ($stations as $station => $values) {
                foreach (self::AOCS as $i => $aoc) {
                    $rows[] = ['doc_type' => $doc, 'station' => $station, 'aoc' => $aoc, 'per_day' => $values[$i], 'created_at' => $now, 'updated_at' => $now];
                }
            }
        }
        DB::table('aoc_station_capacities')->insert($rows);
    }

    public function down(): void
    {
        Schema::dropIfExists('aoc_station_capacities');
    }
};

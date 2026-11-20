<?php

namespace App\Imports;

use App\Imports\Sheets\DailyReportSheetImport;
use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\Import;
use Maatwebsite\Excel\Concerns\SkipsUnknownSheets;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class DailyReportImport implements Import, SkipsUnknownSheets, WithMultipleSheets
{
    public function sheets(): array
    {
        return [
            // WO
            'WO' => new DailyReportSheetImport('WO'),
            'WO LOG' => new DailyReportSheetImport('WO'),
            'R01' => new DailyReportSheetImport('WO'),
            'R01/WO' => new DailyReportSheetImport('WO'),
            'WORK ORDER' => new DailyReportSheetImport('WO'),

            // DMI
            'DMI CBM' => new DailyReportSheetImport('DMI'),
            'DMI' => new DailyReportSheetImport('DMI'),
            'DMI LOG' => new DailyReportSheetImport('DMI'),

            // NSRDI
            'DJA AOC NSRDIL R01' => new DailyReportSheetImport('NSRDI'),
            'NSRDI' => new DailyReportSheetImport('NSRDI'),
            'DJA NSRDI' => new DailyReportSheetImport('NSRDI'),
            'NSRDI LOG' => new DailyReportSheetImport('NSRDI'),
            'AOC/NSRDI' => new DailyReportSheetImport('NSRDI'),

            // UNPLANNED
            'UNPLANNED' => new DailyReportSheetImport('UNPLANNED'),
            'UNPLAN' => new DailyReportSheetImport('UNPLANNED'),

            // CML
            'DAILY REPORT' => new DailyReportSheetImport('CML'),
            'CML' => new DailyReportSheetImport('CML'),
            'CML LOG' => new DailyReportSheetImport('CML'),
            'CABIN LOG' => new DailyReportSheetImport('CML'),

            // DBI
            'DBI' => new DailyReportSheetImport('DBI'),
            'DAILY BEAUTIFICATION' => new DailyReportSheetImport('DBI'),

            // Fallbacks for single sheet / generic names
            0 => new DailyReportSheetImport('AUTO'),
            'Sheet1' => new DailyReportSheetImport('AUTO'),
            'Sheet 1' => new DailyReportSheetImport('AUTO'),
            'DATABASE' => new DailyReportSheetImport('AUTO'),
        ];
    }

    public function onUnknownSheet(string|int $sheetName): void
    {
        Log::info('Unknown sheet: '.$sheetName);
    }
}

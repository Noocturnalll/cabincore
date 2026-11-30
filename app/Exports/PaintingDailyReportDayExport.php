<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

/** One workbook for the Aircraft Painting report: All Report, Schedule, and Unschedule, each with pivot and detail. */
class PaintingDailyReportDayExport implements Export, WithMultipleSheets
{
    public const TABS = [
        'all-painting' => 'All Report',
        'dja-painting' => 'Schedule DJA',
        'unplanned-painting' => 'Unschedule',
    ];

    public function __construct(
        protected string $date = '',
        protected string $search = '',
        protected string $monthFilter = '',
        protected string $korhubFilter = '',
        protected string $stationFilter = '',
    ) {}

    public function sheets(): array
    {
        $sheets = [];
        foreach (self::TABS as $tab => $prefix) {
            $export = new PaintingDailyReportExport(
                search: $this->search,
                dateFilter: $this->date,
                activeTab: $tab,
                monthFilter: $this->monthFilter,
                korhubFilter: $this->korhubFilter,
                stationFilter: $this->stationFilter,
            );
            foreach ($export->withSheetPrefix($prefix)->sheets() as $sheet) {
                $sheets[] = $sheet;
            }
        }

        return $sheets;
    }
}

<?php

namespace App\Exports;

use App\Exports\Sheets\DetailDataSheet;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

/** The KPI scorecard of one year: one row per KPI, grouped by the section that answers for it. */
class KpiScorecardExport implements Export, WithMultipleSheets
{
    private const MONTHS = ['JAN', 'FEB', 'MAR', 'APR', 'MAY', 'JUN', 'JUL', 'AUG', 'SEP', 'OCT', 'NOV', 'DEC'];

    public function __construct(private array $data, private int $year) {}

    public function sheets(): array
    {
        $rows = collect();
        foreach ($this->data as $section) {
            foreach ($section['kpis'] as $kpi) {
                $line = [$section['name'], $kpi['name'], $kpi['unit'] === 'percent' ? 'Percent' : 'Count', $kpi['target']];
                for ($m = 1; $m <= 12; $m++) {
                    $c = $kpi['months'][$m];
                    $line[] = $c['value'] === null ? '' : $c['value'];
                }
                $line[] = $kpi['ytd']['value'] ?? '';
                $rows->push($line);
            }
        }

        return [new DetailDataSheet($rows, ['SECTION', 'KPI', 'UNIT', 'TARGET', ...self::MONTHS, 'YTD'], "KPI Scorecard {$this->year}")];
    }
}

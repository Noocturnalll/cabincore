<?php

namespace App\Exports;

use App\Exports\Helpers\PivotBuilder;
use App\Exports\Sheets\DetailDataSheet;
use App\Exports\Sheets\PivotRekapSheet;
use App\Models\AircraftCleaning;
use App\Models\CbmStation;
use App\Services\Aiec\StationCapabilityService;
use App\Support\DocTypeNormalizer;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class AircraftCleaningExport implements Export, FromCollection, WithHeadings, WithMultipleSheets
{
    use Exportable;

    /** @var array<int, string> */
    public const SUMMARY_STA_HEADINGS = [
        'STA',
        'MP',
        'RON',
        'TRANSIT',
        'GENERAL',
        'GENERAL EXTERIOR',
        'DCI',
        'DCE',
        'TOTAL',
        'TARGET',
        'ACHIEVEMENT',
        'STATUS',
        'REMARKS',
    ];

    /** @var array<int, string> */
    public const HEADINGS = [
        'DATE',
        'OPERATOR',
        'A/C TYPE',
        'A/C REG',
        'A/C STATUS',
        'STA',
        'SHIFT',
        'TASK TYPE',
        'DOC TYPE',
        'STATUS',
        'NO. DOC',
        'CLEANING TYPE',
        'START PERFORM',
        'FINISH PERFORM',
        'MP 1',
        'MP 2',
        'MP 3',
        'MP 4',
        'MP 5',
        'MP 6',
        'MP 7',
        'MP 8',
        'MP 9',
        'MP 10',
        'MP 11',
        'MP 12',
        'MP 13',
        'MP 14',
        'MP 15',
        'TOTAL MP',
        'INDIVIDUAL MHRS',
        'ACTUAL MHRS',
    ];

    protected string $search;

    protected string $dateFilter;

    protected string $activeTab;

    protected string $monthFilter;

    protected string $stationFilter;

    protected string $shiftFilter;

    protected string $operatorFilter;

    protected string $statusFilter;

    protected string $dailyStaStartDate;

    protected string $dailyStaEndDate;

    protected bool $includeDailyAllStaSheet;

    public function __construct(
        string $search = '',
        string $dateFilter = '',
        string $activeTab = '',
        string $monthFilter = '',
        string $stationFilter = '',
        string $shiftFilter = '',
        string $operatorFilter = '',
        string $statusFilter = '',
        string $dailyStaStartDate = '',
        string $dailyStaEndDate = '',
        bool $includeDailyAllStaSheet = false,
    ) {
        $this->search = $search;
        $this->dateFilter = $dateFilter;
        $this->activeTab = $activeTab;
        $this->monthFilter = $monthFilter;
        $this->stationFilter = $stationFilter;
        $this->shiftFilter = $shiftFilter;
        $this->operatorFilter = $operatorFilter;
        $this->statusFilter = $statusFilter;
        $this->dailyStaStartDate = $dailyStaStartDate;
        $this->dailyStaEndDate = $dailyStaEndDate;
        $this->includeDailyAllStaSheet = $includeDailyAllStaSheet;
    }

    public function sheets(): array
    {
        $data = $this->collection();

        $metadata = [
            'Total Record' => number_format($data->count()).' cleaning logs',
            'Filter Periode Bulan' => $this->monthFilter ?: 'Semua Bulan',
            'Filter Tanggal' => $this->dateFilter ?: 'Semua Tanggal',
            'Filter Jenis Cleaning' => $this->activeTab ?: 'Semua Jenis',
            'Filter Station' => $this->stationFilter ?: 'Semua Station',
            'Filter Shift' => $this->shiftFilter ?: 'Semua Shift',
            'Filter Operator' => $this->operatorFilter ?: 'Semua Operator',
            'Pencarian' => $this->search ?: 'Semua Data',
            'Waktu Ekspor' => now()->translatedFormat('d F Y H:i:s'),
        ];

        // 1. Pivot Matrix: Station x Cleaning Type
        $matrixStationType = PivotBuilder::buildMatrix(
            $data,
            'station',
            'cleaning_type',
            ['DCI', 'DCE', 'GCI', 'GCE', 'Transit', 'General', 'LGT'],
            'Station / Bandara',
            '1. Matriks Rekapitulasi: Station vs Jenis Cleaning'
        );

        // 2. Pivot Matrix: Station x Shift
        $matrixStationShift = PivotBuilder::buildMatrix(
            $data,
            'station',
            'shift',
            ['Pagi', 'Siang', 'Malam'],
            'Station / Bandara',
            '2. Matriks Rekapitulasi: Station vs Shift Kerja'
        );

        // 3. Breakdown: Operator / Maskapai
        $breakdownOperator = PivotBuilder::buildBreakdown(
            $data,
            'operator',
            'Operator / Maskapai',
            '3. Rekapitulasi per Operator / Maskapai'
        );

        $tables = [$matrixStationType, $matrixStationShift, $breakdownOperator];

        $sheets = [];

        if ($this->includeDailyAllStaSheet || $this->dailyStaStartDate !== '' || $this->dailyStaEndDate !== '') {
            $sheets[] = $this->dailyAllStaSheet();
        }

        $sheets[] = new PivotRekapSheet('Pivot Rekapitulasi', 'REKAPITULASI & PIVOT AIRCRAFT CLEANING LOGS', $metadata, $tables);
        $sheets[] = new DetailDataSheet($data, $this->headings(), 'Data Detail Cleaning');

        return $sheets;
    }

    private function dailyAllStaSheet(): DetailDataSheet
    {
        $start = $this->dailyStaStartDate ?: ($this->dateFilter ?: now()->toDateString());
        $end = $this->dailyStaEndDate ?: ($this->dateFilter ?: $start);

        $report = StationCapabilityService::getDailyReportAllSta($start, $end);
        $rows = collect($report['rows'])->map(function (array $r): array {
            return [
                $r['sta'],
                $r['mp'],
                $r['ron'],
                $r['transit'],
                $r['general'],
                $r['general_exterior'],
                $r['dci'],
                $r['dce'],
                $r['total'],
                $r['target'],
                $r['achievement'] !== null ? $r['achievement'].'%' : '-',
                $r['status'],
                $r['remarks'],
            ];
        })->values();

        $gt = $report['grand_total'];
        $footerRow = [
            'GRAND TOTAL',
            $gt['mp'],
            $gt['ron'],
            $gt['transit'],
            $gt['general'],
            $gt['general_exterior'],
            $gt['dci'],
            $gt['dce'],
            $gt['total'],
            $gt['target'],
            $gt['achievement'] !== null ? $gt['achievement'].'%' : '-',
            $gt['status'],
            '',
        ];

        return new DetailDataSheet($rows, self::SUMMARY_STA_HEADINGS, 'Daily Report All STA', $footerRow);
    }

    public function collection(): Collection
    {
        $query = AircraftCleaning::aiec();

        if (auth()->check()) {
            CbmStation::applyOperationalStationScope($query, auth()->user(), 'station');
        }

        if ($this->search) {
            $query->where(function ($q) {
                $q->where('aircraft_registration', 'like', '%'.$this->search.'%')
                    ->orWhere('aircraft_type', 'like', '%'.$this->search.'%')
                    ->orWhere('station', 'like', '%'.$this->search.'%')
                    ->orWhere('operator', 'like', '%'.$this->search.'%')
                    ->orWhere('ref_no', 'like', '%'.$this->search.'%')
                    ->orWhere('remarks', 'like', '%'.$this->search.'%');
            });
        }

        if ($this->monthFilter) {
            $query->where('date', 'like', $this->monthFilter.'%');
        }

        if ($this->dateFilter) {
            $query->whereDate('date', $this->dateFilter);
        }

        if ($this->stationFilter) {
            $query->where('station', $this->stationFilter);
        }

        if ($this->shiftFilter) {
            $query->where('shift', $this->shiftFilter);
        }

        if ($this->operatorFilter) {
            $query->where('operator', $this->operatorFilter);
        }

        if ($this->statusFilter) {
            $query->where('status', $this->statusFilter);
        }

        if ($this->activeTab) {
            if (in_array($this->activeTab, ['GCI', 'General'], true)) {
                $query->whereIn('type', ['GCI', 'General']);
            } else {
                $query->where('type', $this->activeTab);
            }
        }

        return $query->orderBy('date', 'desc')->get()->map(function ($row) {
            $fallbackIds = array_values(array_filter(array_map('trim', explode(',', (string) ($row->mp_ids ?? '')))));

            $mapped = [
                'date' => $row->date ? (is_string($row->date) ? $row->date : $row->date->format('Y-m-d')) : '',
                'operator' => $row->operator ?: '',
                'aircraft_type' => $row->aircraft_type ?: '',
                'registration' => $row->aircraft_registration ?: '',
                'ac_status' => $row->ac_status ?: '',
                'station' => $row->station ?: '',
                'shift' => $row->shift ?: 'Pagi',
                'task_type' => $row->task_type ?: '',
                'doc_type' => DocTypeNormalizer::normalize($row->doc_type) ?: '',
                'status' => $row->status ?: 'Open',
                'ref_no' => $row->ref_no ?: '',
                'cleaning_type' => $row->type ?: 'General',
                'start_perform' => $row->start_at ? \Carbon\Carbon::parse($row->start_at)->format('H:i') : '',
                'finish_perform' => $row->end_at ? \Carbon\Carbon::parse($row->end_at)->format('H:i') : '',
            ];

            for ($i = 1; $i <= 15; $i++) {
                $colName = 'mp_'.$i;
                $mapped[$colName] = $row->{$colName} ?: ($fallbackIds[$i - 1] ?? '');
            }

            $mapped['man_power'] = $row->man_power ?? 0;
            $mapped['individual_mhrs'] = $row->individual_mhrs !== null ? round((float) $row->individual_mhrs, 2) : 0;
            $mapped['man_hour'] = $row->man_hour !== null ? round((float) $row->man_hour, 2) : 0;

            return $mapped;
        });
    }

    /** @return array<int, string> */
    public function headings(): array
    {
        return self::HEADINGS;
    }
}


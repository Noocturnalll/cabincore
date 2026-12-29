<?php

namespace App\Exports;

use App\Exports\Helpers\PivotBuilder;
use App\Exports\Sheets\DetailDataSheet;
use App\Exports\Sheets\PivotRekapSheet;
use App\Models\CbmStation;
use App\Models\WoLog;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class WoExport implements Export, FromCollection, WithHeadings, WithMultipleSheets
{
    protected $search;

    protected $dateFilter;

    protected $activeTab; // For planned/unplanned if applicable

    protected string $woCategory;

    /** @var array<int, string>|null */
    protected ?array $allowedStations;

    public function __construct($search = '', $dateFilter = '', $activeTab = '', string $woCategory = '', ?array $allowedStations = null)
    {
        $this->search = $search;
        $this->dateFilter = $dateFilter;
        $this->activeTab = $activeTab;
        $this->woCategory = trim($woCategory);
        $this->allowedStations = $allowedStations;
    }

    public function sheets(): array
    {
        $data = $this->collection();

        $metadata = [
            'Total Record' => number_format($data->count()).' Work Orders',
            'Filter Tanggal' => $this->dateFilter ?: 'Semua Periode',
            'Filter Tab' => $this->activeTab ? strtoupper($this->activeTab) : 'SEMUA',
            'Filter WO Category' => $this->woCategory !== '' ? ($this->woCategory === '__UNASSIGNED__' ? 'Belum Dikategorikan' : $this->woCategory) : 'Semua Kategori',
            'Pencarian' => $this->search ?: 'Semua Data',
            'Waktu Ekspor' => now()->translatedFormat('d F Y H:i:s'),
        ];

        // 1. Pivot Matrix: Station x Status
        $matrixStation = PivotBuilder::buildMatrix(
            $data,
            'plan_station',
            'status',
            ['Open', 'Closed'],
            'Station / STA',
            '1. Matriks Rekapitulasi: Station vs Status Work Order'
        );

        // 2. Breakdown: Operator / Maskapai
        $breakdownOperator = PivotBuilder::buildBreakdown(
            $data,
            'operator',
            'Operator / Maskapai',
            '2. Rekapitulasi per Operator'
        );

        // 3. Breakdown: Work Group
        $breakdownWorkGroup = PivotBuilder::buildBreakdown(
            $data,
            'work_group',
            'Work Group',
            '3. Rekapitulasi per Work Group'
        );

        // 4. Breakdown: WO Category
        $breakdownCategory = PivotBuilder::buildBreakdown(
            $data,
            'wo_category',
            'WO Category',
            '4. Rekapitulasi per WO Category'
        );

        $tables = [$matrixStation, $breakdownOperator, $breakdownWorkGroup, $breakdownCategory];

        return [
            new PivotRekapSheet('Pivot Rekapitulasi', 'REKAPITULASI DAN PIVOT WORK ORDER LOGS', $metadata, $tables),
            new DetailDataSheet($data, $this->headings(), 'Data Detail WO'),
        ];
    }

    public function collection(): Collection
    {
        $query = WoLog::query();

        if ($this->allowedStations !== null) {
            $allowed = $this->allowedStations;
            $query->where(function ($q) use ($allowed) {
                $q->whereIn('act_station', $allowed)->orWhereIn('plan_station', $allowed);
            });
        } elseif (auth()->check()) {
            CbmStation::applyOperationalStationScope($query, auth()->user(), ['act_station', 'plan_station'], true);
        }

        if ($this->search) {
            $query->where(function ($q) {
                $q->where('aircraft_registration', 'like', '%'.$this->search.'%')
                    ->orWhere('status', 'like', '%'.$this->search.'%')
                    ->orWhere('wo_number', 'like', '%'.$this->search.'%')
                    ->orWhere('description', 'like', '%'.$this->search.'%');
            });
        }

        if ($this->dateFilter) {
            $query->whereRaw('DATE(COALESCE(close_date, date)) = ?', [$this->dateFilter]);
        }

        if ($this->woCategory !== '') {
            if ($this->woCategory === '__UNASSIGNED__') {
                $query->where(function ($q) {
                    $q->whereNull('wo_category')->orWhere('wo_category', '');
                });
            } else {
                $query->whereRaw('UPPER(TRIM(wo_category)) = ?', [strtoupper($this->woCategory)]);
            }
        }

        if ($this->activeTab) {
            if ($this->activeTab === 'planned') {
                $query->whereNotNull('dja_id')->whereHas('dailyJobAssignment');
            } elseif ($this->activeTab === 'unplanned') {
                $query->whereNull('dja_id');
            }
        }

        return $query->orderByRaw('COALESCE(close_date, date, plan_date) DESC')->orderByDesc('id')->get()->map(function (WoLog $item): array {
            return [
                'date' => $item->date ? $item->date->format('Y-m-d') : '-',
                'plan_date' => $item->plan_date ? $item->plan_date->format('Y-m-d') : '-',
                'close_date' => $item->close_date ? $item->close_date->format('Y-m-d') : '-',
                'due_date_wo' => $item->due_date_wo ? $item->due_date_wo->format('Y-m-d') : '-',
                'work_group' => $item->work_group ?: '-',
                'operator' => $item->operator ?: '-',
                'aircraft_registration' => $item->aircraft_registration ?: '-',
                'type' => $item->type ?: '-',
                'wo_number' => $item->wo_number ?: '-',
                'wo_category' => $item->wo_category ?: '-',
                'class_wo' => $item->class_wo ?: '-',
                'ata' => $item->ata ?: '-',
                'task_card' => $item->task_card ?: '-',
                'task_card_description' => $item->task_card_description ?: '-',
                'description' => $item->description ?: '-',
                'pn_picklist' => $item->pn_picklist ?: '-',
                'materials' => $item->materials ?: '-',
                'tools' => $item->tools ?: '-',
                'plan_station' => $item->plan_station ?: '-',
                'act_station' => $item->act_station ?: '-',
                'man_power' => $item->man_power ?? '-',
                'man_hour' => $item->man_hour ?? '-',
                'status' => $item->status ?: '-',
                'code_open' => $item->code_open ?: '-',
                'reason_open' => $item->reason_open ?: '-',
                'remarks_ppc_to_lm' => $item->remarks_ppc_to_lm ?: '-',
            ];
        });
    }

    public function headings(): array
    {
        return [
            'TANGGAL',
            'PLAN DATE',
            'CLOSE DATE',
            'DUE DATE WO',
            'WORK GROUP',
            'OPERATOR',
            'REGISTRASI PESAWAT',
            'TIPE PESAWAT',
            'NOMOR WO',
            'KATEGORI WO',
            'CLASS WO',
            'ATA',
            'TASK CARD',
            'DESKRIPSI TASK CARD',
            'DESKRIPSI PEKERJAAN',
            'PN PICKLIST',
            'MATERIALS',
            'TOOLS',
            'PLAN STATION',
            'ACT STATION',
            'JUMLAH MP',
            'TOTAL MAN HOUR',
            'STATUS',
            'KODE OPEN',
            'ALASAN OPEN',
            'REMARKS PPC KE LM',
        ];
    }
}

<?php

namespace App\Exports;

use App\Exports\Helpers\PivotBuilder;
use App\Exports\Sheets\DetailDataSheet;
use App\Exports\Sheets\PivotRekapSheet;
use App\Models\CbmStation;
use App\Models\DmiLog;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class DmiExport implements Export, FromCollection, WithHeadings, WithMultipleSheets
{
    protected $search;

    protected $dateFilter;

    protected $activeTab; // For planned/unplanned if applicable

    /** @var array<int, string>|null */
    protected ?array $allowedStations;

    public function __construct($search = '', $dateFilter = '', $activeTab = '', ?array $allowedStations = null)
    {
        $this->search = $search;
        $this->dateFilter = $dateFilter;
        $this->activeTab = $activeTab;
        $this->allowedStations = $allowedStations;
    }

    public function sheets(): array
    {
        $data = $this->collection();

        $metadata = [
            'Total Record' => number_format($data->count()).' DMI items',
            'Filter Tanggal' => $this->dateFilter ?: 'Semua Periode',
            'Filter Tab' => $this->activeTab ? strtoupper($this->activeTab) : 'SEMUA',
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
            '1. Matriks Rekapitulasi: Station vs Status DMI'
        );

        // 2. Breakdown: Kategori DMI
        $breakdownCategory = PivotBuilder::buildBreakdown(
            $data,
            'category',
            'Kategori DMI',
            '2. Rekapitulasi per Kategori DMI'
        );

        // 3. Breakdown: Part Number Required / Hold
        $breakdownHold = PivotBuilder::buildBreakdown(
            $data,
            'hold_reason_category',
            'Alasan Hold / Kategori',
            '3. Rekapitulasi Alasan Hold'
        );

        $tables = [$matrixStation, $breakdownCategory, $breakdownHold];

        return [
            new PivotRekapSheet('Pivot Rekapitulasi', 'REKAPITULASI & PIVOT DMI LOGS', $metadata, $tables),
            new DetailDataSheet($data, $this->headings(), 'Data Detail DMI'),
        ];
    }

    public function collection(): Collection
    {
        $query = DmiLog::query();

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
                    ->orWhere('dmi_number', 'like', '%'.$this->search.'%')
                    ->orWhere('description', 'like', '%'.$this->search.'%');
            });
        }

        if ($this->dateFilter) {
            $query->whereDate('date', $this->dateFilter);
        }

        if ($this->activeTab) {
            if ($this->activeTab === 'planned') {
                $query->whereNotNull('dja_id')->whereHas('dailyJobAssignment');
            } elseif ($this->activeTab === 'unplanned') {
                $query->whereNull('dja_id');
            }
        }

        return $query->orderBy('id', 'desc')->get()->map(function (DmiLog $item): array {
            return [
                'date' => $item->date ? $item->date->format('Y-m-d') : '-',
                'plan_date' => $item->plan_date ? $item->plan_date->format('Y-m-d') : '-',
                'close_date' => $item->close_date ? $item->close_date->format('Y-m-d') : '-',
                'due_date_dmi' => $item->due_date_dmi ? $item->due_date_dmi->format('Y-m-d') : '-',
                'operator' => $item->operator ?: ($item->aoc ?: '-'),
                'aircraft_registration' => $item->aircraft_registration ?: '-',
                'type' => $item->type ?: '-',
                'dmi_number' => $item->dmi_number ?: '-',
                'wo_number' => $item->wo_number ?: '-',
                'category' => $item->category ?: ($item->dmi_category ?: '-'),
                'defer_type' => $item->defer_type ?: '-',
                'ata' => $item->ata ?: '-',
                'description' => $item->description ?: '-',
                'pn_required' => $item->pn_required ?: '-',
                'picklist_number' => $item->picklist_number ?: '-',
                'work_group' => $item->work_group ?: '-',
                'plan_station' => $item->plan_station ?: '-',
                'act_station' => $item->act_station ?: '-',
                'man_power' => $item->man_power ?? '-',
                'man_hour' => $item->man_hour ?? '-',
                'status' => $item->status ?: '-',
                'hold_reason_category' => $item->hold_reason_category ?: '-',
                'hold_remarks' => $item->hold_remarks ?: '-',
                'remarks' => $item->remarks ?: '-',
            ];
        });
    }

    public function headings(): array
    {
        return [
            'TANGGAL',
            'PLAN DATE',
            'CLOSE DATE',
            'DUE DATE DMI',
            'OPERATOR',
            'REGISTRASI PESAWAT',
            'TIPE PESAWAT',
            'NOMOR DMI',
            'NOMOR WO',
            'KATEGORI',
            'TIPE DEFER',
            'ATA',
            'DESKRIPSI PEKERJAAN',
            'PART NUMBER',
            'NOMOR PICKLIST',
            'WORK GROUP',
            'PLAN STATION',
            'ACT STATION',
            'JUMLAH MP',
            'TOTAL MAN HOUR',
            'STATUS',
            'KATEGORI HOLD',
            'CATATAN HOLD',
            'REMARKS',
        ];
    }
}

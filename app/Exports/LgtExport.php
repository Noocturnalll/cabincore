<?php

namespace App\Exports;

use App\Exports\Helpers\PivotBuilder;
use App\Exports\Sheets\DetailDataSheet;
use App\Exports\Sheets\PivotRekapSheet;
use App\Livewire\Modules\Lgt\Index as LgtIndex;
use App\Models\LgtRecord;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class LgtExport implements Export, WithMultipleSheets
{
    /** @var array<int, string> */
    public const HEADINGS = [
        'DATE',
        'STATION',
        'AC REG',
        'AOC',
        'STA',
        'STD',
        'GROUND TIME',
        'ACTION TAKEN / REASON CANCEL (CBM)',
        'MP INCH',
        'STATUS',
        'ACTION TAKEN (AIEC)',
        'MP INCH',
        'STATUS',
        'REASON (IF OPEN)',
    ];

    protected string $date;

    protected string $station;

    protected string $statusFilter;

    protected ?array $allowedStations;

    protected string $search;

    public function __construct(
        string $date = '',
        string $station = '',
        string $statusFilter = '',
        ?array $allowedStations = null,
        string $search = ''
    ) {
        $this->date = $date;
        $this->station = $station;
        $this->statusFilter = $statusFilter;
        $this->allowedStations = $allowedStations;
        $this->search = trim($search);
    }

    public function sheets(): array
    {
        $query = LgtRecord::query();

        if ($this->date !== '') {
            $query->whereDate('work_date', $this->date);
        }

        if ($this->allowedStations !== null) {
            $query->whereIn('station', $this->allowedStations);
        }

        if ($this->station !== '') {
            $query->where('station', strtoupper($this->station));
        }

        if ($this->statusFilter !== '') {
            $query->where(fn ($w) => $w->where('cbm_status', $this->statusFilter)->orWhere('aiec_status', $this->statusFilter));
        }

        if ($this->search !== '') {
            $term = '%'.$this->search.'%';
            $query->where(fn ($w) => $w->where('aircraft_registration', 'like', $term)
                ->orWhere('station', 'like', $term)
                ->orWhere('aoc', 'like', $term)
                ->orWhere('cbm_action', 'like', $term)
                ->orWhere('cbm_mp', 'like', $term)
                ->orWhere('aiec_action', 'like', $term)
                ->orWhere('aiec_mp', 'like', $term)
                ->orWhere('reason', 'like', $term));
        }

        $records = $query->orderBy('work_date', 'desc')->orderBy('station')->orderBy('sta_time')->orderBy('id')->get();

        $pivotMapped = $records->map(function (LgtRecord $r) {
            return [
                'station' => $r->station ?: '-',
                'aoc' => $r->aoc ?: '-',
                'cbm_status' => strtoupper($r->cbm_status ?: 'OPEN'),
                'aiec_status' => strtoupper($r->aiec_status ?: 'OPEN'),
            ];
        });

        // 1. Pivot Table: Station vs CBM Status
        $matrixStationCbm = PivotBuilder::matrix(
            $pivotMapped,
            'station',
            'cbm_status',
            null,
            'count'
        );

        // 2. Pivot Table: Station vs AIEC Status
        $matrixStationAiec = PivotBuilder::matrix(
            $pivotMapped,
            'station',
            'aiec_status',
            null,
            'count'
        );

        // 3. Breakdown: AOC
        $breakdownAoc = PivotBuilder::breakdown(
            $pivotMapped,
            'aoc',
            'AOC / Operator'
        );

        $tables = [
            [
                'title' => '1. Rekapitulasi Station vs Status Task CBM',
                'headers' => $matrixStationCbm['headers'],
                'rows' => $matrixStationCbm['rows'],
                'totalRow' => $matrixStationCbm['totalRow'],
            ],
            [
                'title' => '2. Rekapitulasi Station vs Status Task AIEC Cleaning',
                'headers' => $matrixStationAiec['headers'],
                'rows' => $matrixStationAiec['rows'],
                'totalRow' => $matrixStationAiec['totalRow'],
            ],
            [
                'title' => '3. Distribusi Pesawat LGT per Operator (AOC)',
                'headers' => $breakdownAoc['headers'],
                'rows' => $breakdownAoc['rows'],
                'totalRow' => $breakdownAoc['totalRow'],
            ],
        ];

        $metadata = [
            'Tanggal LGT' => $this->date ?: 'Semua Tanggal',
            'Filter Station' => $this->station ?: 'Semua Station',
            'Filter Status' => $this->statusFilter ?: 'Semua Status',
            'Filter Pencarian' => $this->search ?: 'Semua',
            'Total Pesawat LGT' => (string) $records->count(),
            'Tanggal Ekspor' => now()->translatedFormat('d F Y H:i'),
        ];

        $sheets = [
            new PivotRekapSheet('Pivot Rekapitulasi', 'LAPORAN REKAPITULASI LONG GROUND TIME (LGT)', $metadata, $tables),
        ];

        $detailRows = $records->map(function (LgtRecord $r) {
            $gt = LgtIndex::groundMinutes($r->sta_time, $r->std_time);

            return [
                $r->work_date ? $r->work_date->format('Y-m-d') : '',
                $r->station ?: '',
                $r->aircraft_registration ?: '',
                $r->aoc ?: '',
                $r->sta_time ?: '',
                $r->std_time ?: '',
                $gt !== null ? sprintf('%02d:%02d', intdiv($gt, 60), $gt % 60) : '',
                $r->cbm_action ?: '',
                $r->cbm_mp ?: '',
                $r->cbm_status ? strtoupper($r->cbm_status) : '',
                $r->aiec_action ?: '',
                $r->aiec_mp ?: '',
                $r->aiec_status ? strtoupper($r->aiec_status) : '',
                $r->reason ?: '',
            ];
        });

        $sheets[] = new DetailDataSheet('Detail Jadwal LGT', self::HEADINGS, $detailRows);

        return $sheets;
    }
}

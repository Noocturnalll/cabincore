<?php

namespace App\Exports;

use App\Exports\Helpers\PivotBuilder;
use App\Exports\Sheets\DetailDataSheet;
use App\Exports\Sheets\PivotRekapSheet;
use App\Models\IctFinding;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class IctFindingExport implements Export, WithMultipleSheets
{
    protected $search;

    protected $dateFilter;

    protected $status;

    /** null = semua kategori */
    protected ?string $category;

    public function __construct($search = '', $dateFilter = '', $status = '', ?string $category = null)
    {
        $this->status = $status;
        $this->search = $search;
        $this->dateFilter = $dateFilter;
        $this->category = $category;
    }

    public function sheets(): array
    {
        $query = IctFinding::query();

        if ($this->category !== null) {
            $query->where('category', $this->category);
        }

        if ($this->search) {
            $query->where(function ($q) {
                $q->where('no_finding', 'like', '%'.$this->search.'%')
                    ->orWhere('aircraft_registration', 'like', '%'.$this->search.'%')
                    ->orWhere('defect_description', 'like', '%'.$this->search.'%')
                    ->orWhere('operator', 'like', '%'.$this->search.'%')
                    ->orWhere('remarks', 'like', '%'.$this->search.'%');
            });
        }

        if ($this->dateFilter) {
            $query->whereDate('date', $this->dateFilter);
        }

        if (in_array($this->status, ['Open', 'Closed'], true)) {
            $query->where('status', $this->status);
        }

        $records = $query->with('ownFinding')->orderBy('date', 'desc')->get();

        $mapped = $records->map(function ($r) {
            return [
                'date' => $r->date ? (is_string($r->date) ? substr($r->date, 0, 10) : $r->date->format('Y-m-d')) : '-',
                'no_finding' => $r->no_finding ?: '-',
                'operator' => $r->operator ?: 'LION AIR',
                'aircraft_registration' => $r->aircraft_registration ?: '-',
                'defect_description' => $r->defect_description ?: '-',
                'remarks' => $r->remarks ?: '-',
                'status' => $r->status ?: 'Open',
            ];
        });

        // 1. Pivot Table: Operator vs Status
        $matrixOperatorStatus = PivotBuilder::matrix(
            $mapped,
            'operator',
            'status',
            null,
            'count'
        );

        // 2. Breakdown: Operator
        $breakdownOperator = PivotBuilder::breakdown(
            $mapped,
            'operator',
            'Operator Penerbangan'
        );

        // 3. Summary Status Finding
        $openCount = $records->filter(fn ($r) => strcasecmp($r->status, 'Open') === 0)->count();
        $closedCount = $records->filter(fn ($r) => strcasecmp($r->status, 'Closed') === 0)->count();

        $summaryRows = [
            ['Total Temuan (Findings)', (string) $records->count(), '100%'],
            ['Status Open (Menunggu Perbaikan)', (string) $openCount, $records->count() ? round(($openCount / $records->count()) * 100, 1).'%' : '0%'],
            ['Status Closed (Selesai)', (string) $closedCount, $records->count() ? round(($closedCount / $records->count()) * 100, 1).'%' : '0%'],
        ];

        $tables = [
            [
                'title' => '1. Rekapitulasi Operator vs Status Finding ICT',
                'headers' => $matrixOperatorStatus['headers'],
                'rows' => $matrixOperatorStatus['rows'],
                'totalRow' => $matrixOperatorStatus['totalRow'],
            ],
            [
                'title' => '2. Distribusi Temuan per Operator',
                'headers' => $breakdownOperator['headers'],
                'rows' => $breakdownOperator['rows'],
                'totalRow' => $breakdownOperator['totalRow'],
            ],
            [
                'title' => '3. Ringkasan Status Penyelesaian Finding',
                'headers' => ['Status Finding', 'Jumlah Temuan', 'Rasio (%)'],
                'rows' => $summaryRows,
            ],
        ];

        $metadata = [
            'Total Data' => (string) $records->count(),
            'Filter Pencarian' => $this->search ?: 'Semua',
            'Filter Tanggal' => $this->dateFilter ?: 'Semua Tanggal',
            'Filter Status' => $this->status ?: 'Semua Status',
            'Tanggal Ekspor' => now()->translatedFormat('d F Y H:i'),
        ];

        $sheets = [
            new PivotRekapSheet('Pivot Rekapitulasi', 'LAPORAN REKAPITULASI ICT FINDINGS'.($this->category ? ' '.$this->category : ''), $metadata, $tables),
        ];

        [$headings, $rowBuilder] = match ($this->category) {
            'PI' => [self::PI_HEADINGS, $this->piRow(...)],
            'QAA' => [self::QAA_HEADINGS, $this->qaaRow(...)],
            default => [self::DETAIL_HEADINGS, $this->detailRow(...)],
        };

        $sheets[] = new DetailDataSheet('Detail ICT Findings', $headings, $records->map(fn (IctFinding $r) => $rowBuilder($r))->values());

        return $sheets;
    }

    /** Urutan kolom sama dengan format inspeksi; REMARKS ditaruh paling akhir. */
    public const DETAIL_HEADINGS = [
        'NOMOR', 'PERIODE', 'PERFORM_DATE', 'SCHEDULE_TYPE', 'PROVIDER', 'AC', 'STATION', 'INSPECTOR_NAME', 'INSPECTOR_ID',
        'FINDING_NO', 'AREA_DEPT', 'RESPONSIBLE_DEPT', 'DATE_FINDING', 'SCOPE', 'FINDING_DESCRIPTION', 'DUE_DATE', 'STATUS',
        'CLOSED_DATE', 'DEFER', 'DOC STATUS', 'CLOSED_DATE_DOC', 'NO_DOC', 'CLOSED STA', 'REMARKS',
    ];

    /** Sama dengan Sheet1 file ICT PI, jadi hasil export bisa diimport lagi. */
    public const PI_HEADINGS = [
        'NO_REC', 'NOMOR', 'PERIODE', 'PERFORM_DATE', 'SCHEDULE_TYPE', 'PROVIDER', 'AC', 'STATION', 'INSPECTOR_NAME', 'INSPECTOR_ID',
        'SCOPE', 'REFERENCE', 'FINDING_DESCRIPTION', 'TYPE_OF_FINDING', 'FINDING_CLASS', 'DUE_DATE', 'STATUS', 'CLOSED_DATE',
        'QC_VERF_DATE', 'EXTEND', 'DEFER', 'NO_DOC', 'STATUS DOC', 'CLOSED DATE', 'STA',
    ];

    /** Sama dengan file ICT QAA, ditambah kolom dokumen dan perbandingan dengan temuan tim. */
    public const QAA_HEADINGS = [
        'SCHEDULE_TYPE', 'PROVIDER', 'A/C REG or STA', 'AREA_DEPT', 'MONTH SUBMITTED', 'NO_REC', 'FINDING_DESCRIPTION', 'CORRECTIVE_ACTION', 'STATUS',
        'DEFER', 'NO_DOC', 'STATUS DOC', 'CLOSED DATE', 'STA', 'ALSO FOUND BY OUR TEAM', 'OUR TEAM FOUND DATE',
    ];

    /**
     * @return array<int, string>
     */
    private function piRow(IctFinding $r): array
    {
        return [
            (string) $r->no_rec,
            (string) ($r->nomor ?: $r->no_finding),
            (string) $r->periode,
            $this->day($r->perform_date ?: $r->date),
            (string) $r->schedule_type,
            (string) ($r->provider ?: $r->operator),
            (string) $r->aircraft_registration,
            (string) $r->station,
            (string) $r->inspector_name,
            (string) $r->inspector_id,
            (string) ($r->scope ?: $r->area_dept),
            (string) $r->reference,
            (string) $r->defect_description,
            (string) $r->type_of_finding,
            (string) $r->finding_class,
            $this->day($r->due_date),
            (string) ($r->status ?: 'Open'),
            $this->day($r->closed_date),
            $this->day($r->qc_verf_date),
            (string) $r->extend,
            ...$this->documentColumns($r),
        ];
    }

    /**
     * @return array<int, string>
     */
    private function qaaRow(IctFinding $r): array
    {
        $own = $r->ownFinding;

        return [
            (string) $r->schedule_type,
            (string) ($r->provider ?: $r->operator),
            (string) $r->aircraft_registration,
            (string) $r->area_dept,
            (string) $r->month_submitted,
            (string) ($r->no_rec ?: $r->no_finding),
            (string) $r->defect_description,
            (string) $r->remarks,
            (string) ($r->status ?: 'Open'),
            ...$this->documentColumns($r),
            $own ? trim(($own->category === 'SELF_AUDIT' ? 'Self Audit' : 'PI').' '.($own->nomor ?: $own->no_finding)) : '',
            $own ? $this->day($own->date ?: $own->perform_date) : '',
        ];
    }

    /**
     * @return array<int, string>
     */
    private function documentColumns(IctFinding $r): array
    {
        if (! $r->hasPeakDocument()) {
            return ['', '', '', '', ''];
        }

        return [(string) $r->doc_source, (string) $r->no_doc, (string) ($r->doc_status ?: 'Open'), $this->day($r->closed_date_doc), (string) $r->closed_sta];
    }

    private function day(mixed $value): string
    {
        return $value ? substr((string) $value, 0, 10) : '';
    }

    /**
     * @return array<int, string>
     */
    private function detailRow(IctFinding $r): array
    {
        $day = fn ($value) => $value ? substr((string) $value, 0, 10) : '';

        return [
            (string) $r->nomor,
            (string) $r->periode,
            $day($r->perform_date),
            (string) $r->schedule_type,
            (string) ($r->provider ?: $r->operator),
            (string) $r->aircraft_registration,
            (string) $r->station,
            (string) $r->inspector_name,
            (string) $r->inspector_id,
            (string) $r->no_finding,
            (string) $r->area_dept,
            (string) $r->responsible_dept,
            $day($r->date),
            (string) $r->scope,
            (string) $r->defect_description,
            $day($r->due_date),
            (string) ($r->status ?: 'Open'),
            $day($r->closed_date),
            $r->hasPeakDocument() ? (string) $r->doc_source : '',
            (string) $r->doc_status,
            $day($r->closed_date_doc),
            (string) $r->no_doc,
            (string) $r->closed_sta,
            (string) $r->remarks,
        ];
    }
}

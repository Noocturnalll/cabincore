<?php

namespace App\Exports;

use App\Exports\Helpers\PivotBuilder;
use App\Exports\Sheets\DetailDataSheet;
use App\Exports\Sheets\PivotRekapSheet;
use App\Livewire\Modules\Painting\DailyReport;
use App\Models\CbmStation;
use App\Models\NsrdiLog;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class PaintingDailyReportExport implements Export, FromCollection, WithHeadings, WithMultipleSheets
{
    /**
     * Exact 22 operational headings matching "REPORT OF _    AIRCRAFT PAINTING 1.xlsx"
     * (excluding Microsoft Forms system columns Start time / Completion time / Email / Name).
     *
     * @var array<int, string>
     */
    public const HEADINGS = [
        'ID',
        'DATE',
        'OPERATOR',
        'AC TYPE',
        'AC REG',
        'AC STATUS',
        'STATION',
        'SHIFT',
        'TASK TYPE',
        'DOC TYPE',
        'DOC NUMBER',
        'STATUS',
        'DEFECT FINDING',
        'ACTION TAKEN',
        'START',
        'FINISH',
        'MP 1',
        'MP 2',
        'MP 3',
        'MP 4',
        'MP 5',
        'MP 6',
    ];

    protected string $sheetPrefix = '';

    public function __construct(
        protected string $search = '',
        protected string $dateFilter = '',
        protected string $activeTab = 'all-painting',
        protected string $monthFilter = '',
        protected string $korhubFilter = '',
        protected string $stationFilter = '',
        protected string $shiftFilter = '',
        protected string $taskTypeFilter = '',
        protected string $docTypeFilter = '',
        protected string $statusFilter = '',
    ) {
        $this->activeTab = $this->activeTab ?: 'all-painting';
    }

    public function withSheetPrefix(string $prefix): static
    {
        $this->sheetPrefix = $prefix;

        return $this;
    }

    protected function sheetTitle(string $base): string
    {
        $title = $this->sheetPrefix !== '' ? $this->sheetPrefix.' - '.$base : $base;
        $title = str_replace(['/', '\\', '?', '*', '[', ']', ':'], '-', $title);

        return mb_substr($title, 0, 31);
    }

    public function sheets(): array
    {
        $records = $this->baseQuery()->get();
        $data = $this->mapDetailRows($records);
        $pivotData = $this->mapPivotRows($records);

        $metadata = [
            'Modul' => 'Report of Aircraft Painting',
            'Total Record' => number_format($data->count()).' items',
            'Tab / Tipe' => strtoupper($this->activeTab),
            'Filter Tanggal / Bulan' => $this->dateFilter ?: ($this->monthFilter ?: 'Semua Periode'),
            'Filter Korhub / STA' => trim(($this->korhubFilter ?: 'Semua Korhub').' / '.($this->stationFilter ?: 'Semua STA')),
            'Pencarian' => $this->search ?: 'Semua Data',
            'Waktu Ekspor' => now()->translatedFormat('d F Y H:i:s'),
        ];

        $matrixKorhub = PivotBuilder::buildMatrix(
            $pivotData,
            'korhub',
            'status',
            ['OPEN', 'CLOSED'],
            'Wilayah Korhub',
            '1. Matriks Rekapitulasi: Korhub vs Status (Aircraft Painting)'
        );

        $matrixStation = PivotBuilder::buildMatrix(
            $pivotData,
            'station',
            'status',
            ['OPEN', 'CLOSED'],
            'Station / STA',
            '2. Matriks Rekapitulasi: Station vs Status (Aircraft Painting)'
        );

        $matrixDocType = PivotBuilder::buildMatrix(
            $pivotData,
            'doc_type',
            'status',
            ['OPEN', 'CLOSED'],
            'Doc Type',
            '3. Matriks Rekapitulasi: Doc Type vs Status (Aircraft Painting)'
        );

        $matrixOperator = PivotBuilder::buildMatrix(
            $pivotData,
            'operator',
            'status',
            ['OPEN', 'CLOSED'],
            'Operator / Maskapai',
            '4. Matriks Rekapitulasi: Operator vs Status (Aircraft Painting)'
        );

        $tables = [$matrixKorhub, $matrixStation, $matrixDocType, $matrixOperator];

        return [
            new PivotRekapSheet($this->sheetTitle('Pivot'), 'REKAPITULASI REPORT OF AIRCRAFT PAINTING', $metadata, $tables),
            new DetailDataSheet($data, $this->headings(), $this->sheetTitle('Sheet1')),
        ];
    }

    public function collection(): Collection
    {
        return $this->mapDetailRows($this->baseQuery()->get());
    }

    /** @return array<int, string> */
    public function headings(): array
    {
        return self::HEADINGS;
    }

    protected function baseQuery(): Builder
    {
        $activeDate = now()->hour >= 18 ? now()->format('Y-m-d') : now()->subDays(1)->format('Y-m-d');
        $query = NsrdiLog::query()
            ->where('category', 'PAINTING')
            ->where('is_submitted', true);

        if (auth()->check()) {
            CbmStation::applyOperationalStationScope($query, auth()->user(), ['act_station', 'plan_station'], true);
        }

        if ($this->activeTab === 'dja-painting') {
            $query->where(function (Builder $q) use ($activeDate): void {
                $q->where('task_type', 'SCHEDULE')
                    ->orWhere(function (Builder $x) use ($activeDate): void {
                        $x->whereNotNull('dja_id')->whereHas('dailyJobAssignment', fn (Builder $d) => $d->whereDate('date', '<=', $activeDate));
                    })
                    ->orWhere(function (Builder $x) use ($activeDate): void {
                        $x->whereNull('dja_id')->where('import_source', 'dja')->whereDate('plan_date', '<=', $activeDate);
                    });
            });
        } elseif ($this->activeTab === 'unplanned-painting') {
            $query->whereNull('dja_id')
                ->where(function (Builder $q): void {
                    $q->where('task_type', 'UNSCHEDULE')->orWhereNull('task_type');
                })
                ->where(function (Builder $q): void {
                    $q->whereNull('import_source')->orWhereIn('import_source', ['unplanned', 'reporting', 'painting_report', 'dja_unplanned', 'gss_unplanned', 'web_unplanned']);
                });
        } elseif ($this->activeTab === 'afml-painting') {
            $query->whereRaw("UPPER(TRIM(COALESCE(doc_type, ''))) = 'AFML'");
        }

        if ($this->dateFilter !== '') {
            $d = $this->dateFilter;
            $query->where(function (Builder $q) use ($d): void {
                $q->whereDate('plan_date', $d)
                    ->orWhereDate('report_date', $d)
                    ->orWhereHas('dailyJobAssignment', fn (Builder $dja) => $dja->whereDate('date', $d));
            });
        } elseif ($this->monthFilter !== '' && preg_match('/^\d{4}-\d{2}$/', $this->monthFilter)) {
            $query->whereRaw("COALESCE(plan_date, report_date, '') LIKE ?", [$this->monthFilter.'%']);
        }

        if ($this->korhubFilter !== '') {
            $khStations = CbmStation::stationsForAreaOrKorhub($this->korhubFilter);
            $query->where(function (Builder $q) use ($khStations): void {
                $q->whereIn('act_station', $khStations)->orWhereIn('plan_station', $khStations);
            });
        }

        if ($this->stationFilter !== '') {
            $sta = strtoupper(trim($this->stationFilter));
            $query->where(function (Builder $q) use ($sta): void {
                $q->where('act_station', $sta)->orWhere('plan_station', $sta);
            });
        }

        if ($this->shiftFilter !== '') {
            $query->whereRaw('UPPER(TRIM(COALESCE(shift, ""))) = ?', [strtoupper($this->shiftFilter)]);
        }

        if ($this->taskTypeFilter !== '') {
            $query->whereRaw('UPPER(TRIM(COALESCE(task_type, ""))) = ?', [strtoupper($this->taskTypeFilter)]);
        }

        if ($this->docTypeFilter !== '') {
            $query->whereRaw('UPPER(TRIM(COALESCE(doc_type, ""))) = ?', [strtoupper($this->docTypeFilter)]);
        }

        if ($this->statusFilter !== '') {
            $query->where('status', $this->statusFilter);
        }

        if ($this->search !== '') {
            $term = '%'.trim($this->search).'%';
            $query->where(function (Builder $q) use ($term): void {
                $q->where('aircraft_registration', 'like', $term)
                    ->orWhere('nsrdi_number', 'like', $term)
                    ->orWhere('plan_station', 'like', $term)
                    ->orWhere('act_station', 'like', $term)
                    ->orWhere('description', 'like', $term)
                    ->orWhere('action_taken', 'like', $term)
                    ->orWhere('aoc', 'like', $term)
                    ->orWhere('operator_name', 'like', $term)
                    ->orWhere('doc_type', 'like', $term);
            });
        }

        return $query
            ->orderByRaw('COALESCE(plan_date, report_date, created_at) DESC')
            ->orderByDesc('external_row_id')
            ->orderByDesc('id');
    }

    private function mapDetailRows(Collection $records): Collection
    {
        $seq = 0;

        return $records->map(function (NsrdiLog $item) use (&$seq): array {
            $seq++;
            $sta = strtoupper(trim((string) ($item->act_station ?: ($item->plan_station ?: ''))));

            return [
                'id' => $item->external_row_id ?: $seq,
                'date' => $item->plan_date ? $item->plan_date->format('Y-m-d') : ($item->report_date ? $item->report_date->format('Y-m-d') : ''),
                'operator' => (string) ($item->operator_name ?: ($item->aoc ?: '')),
                'ac_type' => (string) ($item->type ?: ''),
                'ac_reg' => (string) ($item->aircraft_registration ?: ''),
                'ac_status' => (string) ($item->ac_status ?: ''),
                'station' => $sta,
                'shift' => (string) ($item->shift ?: ''),
                'task_type' => (string) ($item->task_type ?: ($item->dja_id ? 'SCHEDULE' : 'UNSCHEDULE')),
                'doc_type' => (string) ($item->doc_type ?: 'NSRDIL'),
                'doc_number' => (string) ($item->nsrdi_number ?: ''),
                'status' => strtoupper((string) ($item->status ?: 'OPEN')),
                'defect_finding' => (string) ($item->description ?: ''),
                'action_taken' => (string) ($item->action_taken ?: ($item->remarks ?: '')),
                'start' => (string) ($item->start_time ?: ($item->start_at ? Carbon::parse($item->start_at)->format('H:i') : '')),
                'finish' => (string) ($item->finish_time ?: ($item->end_at ? Carbon::parse($item->end_at)->format('H:i') : '')),
                'mp_1' => (string) ($item->mp_1 ?: ''),
                'mp_2' => (string) ($item->mp_2 ?: ''),
                'mp_3' => (string) ($item->mp_3 ?: ''),
                'mp_4' => (string) ($item->mp_4 ?: ''),
                'mp_5' => (string) ($item->mp_5 ?: ''),
                'mp_6' => (string) ($item->mp_6 ?: ''),
            ];
        });
    }

    private function mapPivotRows(Collection $records): Collection
    {
        return $records->map(function (NsrdiLog $item): array {
            $sta = strtoupper(trim((string) ($item->act_station ?: ($item->plan_station ?: 'N/A'))));

            return [
                'korhub' => DailyReport::resolveOperationalKorhub($sta, true),
                'station' => $sta,
                'doc_type' => (string) ($item->doc_type ?: 'NSRDIL'),
                'operator' => (string) ($item->operator_name ?: ($item->aoc ?: 'N/A')),
                'status' => strtoupper((string) ($item->status ?: 'OPEN')),
            ];
        });
    }
}


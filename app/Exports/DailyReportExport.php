<?php

namespace App\Exports;

use App\Exports\Helpers\PivotBuilder;
use App\Exports\Sheets\DetailDataSheet;
use App\Exports\Sheets\PivotRekapSheet;
use App\Livewire\Modules\Painting\DailyReport;
use App\Models\CmlLog;
use App\Models\DmiLog;
use App\Models\NsrdiLog;
use App\Models\WoLog;
use App\Support\ManHours;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class DailyReportExport implements Export, FromCollection, WithHeadings, WithMultipleSheets
{
    protected $search;

    protected $dateFilter;

    protected $activeTab;

    public function __construct($search = '', $dateFilter = '', $activeTab = 'dja-wo')
    {
        $this->search = $search;
        $this->dateFilter = $dateFilter;
        $this->activeTab = $activeTab ?: 'dja-wo';
    }

    protected string $sheetPrefix = '';

    /** Titles every sheet with a prefix, so several tabs can live in one workbook. */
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
        $data = $this->collection();

        $metadata = [
            'Total Record' => number_format($data->count()).' logs',
            'Kategori / Tab' => strtoupper($this->activeTab),
            'Filter Tanggal' => $this->dateFilter ?: 'Default (Tanggal Aktif)',
            'Pencarian' => $this->search ?: 'Semua Data',
            'Waktu Ekspor' => now()->translatedFormat('d F Y H:i:s'),
        ];

        $first = $data->first();
        $stationKey = isset($first['plan_station']) ? 'plan_station' : (isset($first['station']) ? 'station' : 'act_station');
        $statusKey = isset($first['status']) ? 'status' : 'work_group';

        $matrixKorhub = PivotBuilder::buildMatrix(
            $data,
            'korhub',
            $statusKey,
            ['Open', 'Closed'],
            'Wilayah Korhub',
            '1. Matriks Rekapitulasi: Korhub vs '.strtoupper(str_replace('_', ' ', $statusKey))
        );

        $matrixStation = PivotBuilder::buildMatrix(
            $data,
            $stationKey,
            $statusKey,
            ['Open', 'Closed'],
            'Station / STA',
            '2. Matriks Rekapitulasi: Station vs '.strtoupper(str_replace('_', ' ', $statusKey))
        );

        $regKey = isset($first['registration']) ? 'registration' : (isset($first['operator']) ? 'operator' : 'aircraft_registration');
        $breakdownReg = PivotBuilder::buildBreakdown(
            $data,
            $regKey,
            strtoupper(str_replace('_', ' ', $regKey)),
            '3. Rekapitulasi per '.strtoupper(str_replace('_', ' ', $regKey))
        );

        $tables = [$matrixKorhub, $matrixStation, $breakdownReg];

        return [
            new PivotRekapSheet($this->sheetTitle('Pivot'), 'REKAPITULASI & PIVOT DAILY REPORT ('.strtoupper($this->activeTab).')', $metadata, $tables),
            new DetailDataSheet($data, $this->headings(), $this->sheetTitle('Detail')),
        ];
    }

    public function collection(): Collection
    {
        $activeDate = now()->hour >= 18 ? now()->format('Y-m-d') : now()->subDays(1)->format('Y-m-d');

        switch ($this->activeTab) {
            case 'dja-wo':
                $query = WoLog::whereNotNull('dja_id')->where('is_submitted', true)->whereHas('dailyJobAssignment', function ($q) use ($activeDate) {
                    $q->whereDate('date', '<', $activeDate);
                });
                if ($this->search) {
                    $query->where(function ($q) {
                        $q->where('aircraft_registration', 'like', '%'.$this->search.'%')
                            ->orWhere('wo_number', 'like', '%'.$this->search.'%')
                            ->orWhere('plan_station', 'like', '%'.$this->search.'%')
                            ->orWhere('act_station', 'like', '%'.$this->search.'%')
                            ->orWhere('operator', 'like', '%'.$this->search.'%')
                            ->orWhere('work_group', 'like', '%'.$this->search.'%');
                    });
                }
                if ($this->dateFilter) {
                    $query->whereHas('dailyJobAssignment', function ($q) {
                        $q->whereDate('date', $this->dateFilter);
                    });
                }

                return $query->latest()->get()->map(function ($item) {
                    $sta = (string) ($item->act_station ?: ($item->plan_station ?: ''));

                    return [
                        'date' => $item->date,
                        'registration' => $item->aircraft_registration,
                        'wo_number' => $item->wo_number,
                        'work_group' => $item->work_group,
                        'description' => $item->description,
                        'plan_station' => $item->plan_station,
                        'act_station' => $item->act_station,
                        'korhub' => DailyReport::resolveOperationalKorhub($sta),
                        'operator' => $item->operator,
                        'status' => $item->status,
                        'action_taken' => $item->hold_remarks ?: ($item->reason_open ?: ($item->remarks ?: '')),
                    ];
                });

            case 'unplanned-wo':
                $query = WoLog::whereNull('dja_id')->where('is_submitted', true)->whereDate('date', '<', $activeDate);
                if ($this->search) {
                    $query->where(function ($q) {
                        $q->where('aircraft_registration', 'like', '%'.$this->search.'%')
                            ->orWhere('wo_number', 'like', '%'.$this->search.'%')
                            ->orWhere('plan_station', 'like', '%'.$this->search.'%')
                            ->orWhere('act_station', 'like', '%'.$this->search.'%')
                            ->orWhere('operator', 'like', '%'.$this->search.'%')
                            ->orWhere('work_group', 'like', '%'.$this->search.'%');
                    });
                }
                if ($this->dateFilter) {
                    $query->whereDate('date', $this->dateFilter);
                }

                return $query->orderBy('date', 'desc')->get()->map(function ($item) {
                    $sta = (string) ($item->act_station ?: ($item->plan_station ?: ''));

                    return [
                        'date' => $item->date,
                        'registration' => $item->aircraft_registration,
                        'wo_number' => $item->wo_number,
                        'work_group' => $item->work_group,
                        'description' => $item->description,
                        'plan_station' => $item->plan_station,
                        'act_station' => $item->act_station,
                        'korhub' => DailyReport::resolveOperationalKorhub($sta),
                        'operator' => $item->operator,
                        'status' => $item->status,
                        'action_taken' => $item->hold_remarks ?: ($item->reason_open ?: ($item->remarks ?: '')),
                    ];
                });

            case 'dja-dmi':
                $query = DmiLog::whereNotNull('dja_id')->where('is_submitted', true)->whereHas('dailyJobAssignment', function ($q) use ($activeDate) {
                    $q->whereDate('date', '<', $activeDate);
                });
                if ($this->search) {
                    $query->where(function ($q) {
                        $q->where('aircraft_registration', 'like', '%'.$this->search.'%')
                            ->orWhere('dmi_number', 'like', '%'.$this->search.'%')
                            ->orWhere('plan_station', 'like', '%'.$this->search.'%')
                            ->orWhere('act_station', 'like', '%'.$this->search.'%')
                            ->orWhere('category', 'like', '%'.$this->search.'%');
                    });
                }
                if ($this->dateFilter) {
                    $query->whereHas('dailyJobAssignment', function ($q) {
                        $q->whereDate('date', $this->dateFilter);
                    });
                }

                return $query->latest()->get()->map(function ($item) {
                    $sta = (string) ($item->act_station ?: ($item->plan_station ?: ''));

                    return [
                        'date' => $item->date,
                        'registration' => $item->aircraft_registration,
                        'dmi_number' => $item->dmi_number,
                        'description' => $item->description,
                        'plan_station' => $item->plan_station,
                        'act_station' => $item->act_station,
                        'korhub' => DailyReport::resolveOperationalKorhub($sta),
                        'category' => $item->category,
                        'status' => $item->status,
                        'action_taken' => $item->hold_remarks ?: ($item->reason_open ?: ($item->remarks ?: '')),
                    ];
                });

            case 'unplanned-dmi':
                $query = DmiLog::whereNull('dja_id')->where('is_submitted', true)->whereDate('date', '<', $activeDate);
                if ($this->search) {
                    $query->where(function ($q) {
                        $q->where('aircraft_registration', 'like', '%'.$this->search.'%')
                            ->orWhere('dmi_number', 'like', '%'.$this->search.'%')
                            ->orWhere('plan_station', 'like', '%'.$this->search.'%')
                            ->orWhere('act_station', 'like', '%'.$this->search.'%')
                            ->orWhere('category', 'like', '%'.$this->search.'%');
                    });
                }
                if ($this->dateFilter) {
                    $query->whereDate('date', $this->dateFilter);
                }

                return $query->orderBy('date', 'desc')->get()->map(function ($item) {
                    $sta = (string) ($item->act_station ?: ($item->plan_station ?: ''));

                    return [
                        'date' => $item->date,
                        'registration' => $item->aircraft_registration,
                        'dmi_number' => $item->dmi_number,
                        'description' => $item->description,
                        'plan_station' => $item->plan_station,
                        'act_station' => $item->act_station,
                        'korhub' => DailyReport::resolveOperationalKorhub($sta),
                        'category' => $item->category,
                        'status' => $item->status,
                        'action_taken' => $item->hold_remarks ?: ($item->reason_open ?: ($item->remarks ?: '')),
                    ];
                });

            case 'dja-nsrdi':
                $query = NsrdiLog::where('is_submitted', true)
                    ->where(fn ($q) => $q->where('category', 'CBM')->orWhereNull('category'))
                    ->where(function ($q) use ($activeDate) {
                        $q->where(function ($x) use ($activeDate) {
                            $x->whereNotNull('dja_id')->whereHas('dailyJobAssignment', function ($d) use ($activeDate) {
                                $d->whereDate('date', '<', $activeDate);
                            });
                        })->orWhere(function ($x) use ($activeDate) {
                            $x->whereNull('dja_id')->where('import_source', 'dja')->whereDate('plan_date', '<', $activeDate);
                        });
                    });
                if ($this->search) {
                    $query->where(function ($q) {
                        $q->where('aircraft_registration', 'like', '%'.$this->search.'%')
                            ->orWhere('nsrdi_number', 'like', '%'.$this->search.'%')
                            ->orWhere('plan_station', 'like', '%'.$this->search.'%')
                            ->orWhere('act_station', 'like', '%'.$this->search.'%')
                            ->orWhere('category', 'like', '%'.$this->search.'%')
                            ->orWhere('aoc', 'like', '%'.$this->search.'%');
                    });
                }
                if ($this->dateFilter) {
                    $query->where(function ($q) {
                        $q->whereHas('dailyJobAssignment', function ($d) {
                            $d->whereDate('date', $this->dateFilter);
                        })->orWhere(function ($x) {
                            $x->whereNull('dja_id')->where('import_source', 'dja')->whereDate('plan_date', $this->dateFilter);
                        });
                    });
                }

                return $query->orderByRaw('COALESCE(plan_date, created_at) DESC')->orderBy('id')->get()->map(function ($item) {
                    $sta = (string) ($item->act_station ?: ($item->plan_station ?: ''));
                    $isPaint = strtoupper((string) $item->category) === 'PAINTING';

                    return [
                        'plan_date' => $item->plan_date,
                        'registration' => $item->aircraft_registration,
                        'nsrdi_number' => $item->nsrdi_number,
                        'description' => $item->description,
                        'plan_station' => $item->plan_station,
                        'act_station' => $item->act_station,
                        'korhub' => DailyReport::resolveOperationalKorhub($sta, $isPaint),
                        'category' => $item->category,
                        'aoc' => $item->aoc,
                        'status' => $item->status,
                        'action_taken' => $item->action_taken ?: ($item->hold_remarks ?: ($item->reason_open ?: ($item->remarks ?: ''))),
                    ];
                });

            case 'unplanned-nsrdi':
                $query = NsrdiLog::whereNull('dja_id')->where('is_submitted', true)
                    ->where(fn ($q) => $q->where('category', 'CBM')->orWhereNull('category'))
                    ->where(function ($q) {
                        $q->whereNull('import_source')->orWhere('import_source', 'unplanned');
                    })
                    ->whereRaw('DATE(COALESCE(plan_date, report_date)) < ?', [$activeDate]);
                if ($this->search) {
                    $query->where(function ($q) {
                        $q->where('aircraft_registration', 'like', '%'.$this->search.'%')
                            ->orWhere('nsrdi_number', 'like', '%'.$this->search.'%')
                            ->orWhere('plan_station', 'like', '%'.$this->search.'%')
                            ->orWhere('act_station', 'like', '%'.$this->search.'%')
                            ->orWhere('category', 'like', '%'.$this->search.'%')
                            ->orWhere('aoc', 'like', '%'.$this->search.'%');
                    });
                }
                if ($this->dateFilter) {
                    $query->whereRaw('DATE(COALESCE(plan_date, report_date)) = ?', [$this->dateFilter]);
                }

                return $query->orderByRaw('COALESCE(plan_date, report_date) DESC')->orderBy('id')->get()->map(function ($item) {
                    $sta = (string) ($item->act_station ?: ($item->plan_station ?: ''));
                    $isPaint = strtoupper((string) $item->category) === 'PAINTING';

                    return [
                        'date' => $item->plan_date ?? $item->report_date,
                        'registration' => $item->aircraft_registration,
                        'nsrdi_number' => $item->nsrdi_number,
                        'description' => $item->description,
                        'plan_station' => $item->plan_station,
                        'act_station' => $item->act_station,
                        'korhub' => DailyReport::resolveOperationalKorhub($sta, $isPaint),
                        'category' => $item->category,
                        'aoc' => $item->aoc,
                        'status' => $item->status,
                        'action_taken' => $item->action_taken ?: ($item->hold_remarks ?: ($item->reason_open ?: ($item->remarks ?: ''))),
                    ];
                });

            case 'dbi':
            case 'cml':
            default:
                $query = CmlLog::where('kind', $this->activeTab === 'dbi' ? 'DBI' : 'CML')->whereDate('date', '<', $activeDate);
                if ($this->search) {
                    $query->where(function ($q) {
                        $q->where('aircraft_registration', 'like', '%'.$this->search.'%')
                            ->orWhere('status', 'like', '%'.$this->search.'%')
                            ->orWhere('doc_type', 'like', '%'.$this->search.'%')
                            ->orWhere('no_doc', 'like', '%'.$this->search.'%')
                            ->orWhere('station', 'like', '%'.$this->search.'%')
                            ->orWhere('operator', 'like', '%'.$this->search.'%');
                    });
                }
                if ($this->dateFilter) {
                    $query->whereDate('date', $this->dateFilter);
                }

                return $query->orderBy('date', 'desc')->get()->map(function ($item) {
                    return [
                        'date' => $item->date,
                        'registration' => $item->aircraft_registration,
                        'doc_type' => $item->doc_type,
                        'no_doc' => $item->no_doc,
                        'station' => $item->station,
                        'korhub' => DailyReport::resolveOperationalKorhub((string) ($item->station ?? '')),
                        'operator' => $item->operator,
                        'status' => $item->status,
                        'action_taken' => $item->description,
                        'ac_type' => $item->ac_type,
                        'shift' => $item->shift,
                        'task_type' => $item->task_type,
                        'start' => ManHours::clockText($item->start_perform),
                        'finish' => ManHours::clockText($item->finish_perform),
                        'mp1' => $item->mp1, 'mp2' => $item->mp2, 'mp3' => $item->mp3, 'mp4' => $item->mp4, 'mp5' => $item->mp5,
                        'total_mp' => $item->man_power,
                        'individual_mhrs' => $item->individual_mhrs,
                        'actual_mhrs' => $item->man_hour,
                    ];
                });
        }
    }

    public function headings(): array
    {
        switch ($this->activeTab) {
            case 'dja-wo':
            case 'unplanned-wo':
                return ['Date', 'Aircraft Registration', 'WO Number', 'Work Group', 'Description', 'Plan Station', 'Act Station', 'Korhub', 'Operator', 'Status', 'Action Taken / Reason'];
            case 'dja-dmi':
            case 'unplanned-dmi':
                return ['Date', 'Aircraft Registration', 'DMI Number', 'Description', 'Plan Station', 'Act Station', 'Korhub', 'Category', 'Status', 'Action Taken / Reason'];
            case 'dja-nsrdi':
            case 'unplanned-nsrdi':
                return ['Date', 'Aircraft Registration', 'NSRDI Number', 'Description', 'Plan Station', 'Act Station', 'Korhub', 'Category', 'AOC', 'Status', 'Action Taken / Reason'];
            case 'cml':
            default:
                return ['Date', 'Aircraft Registration', 'Doc Type', 'No Doc', 'Station', 'Korhub', 'Operator', 'Status', 'Action Taken / Reason', 'A/C Type', 'Shift', 'Task Type', 'Start Perform', 'Finish Perform', 'MP 1', 'MP 2', 'MP 3', 'MP 4', 'MP 5', 'Total MP', 'Individual MHRS', 'Actual MHRS'];
        }
    }
}

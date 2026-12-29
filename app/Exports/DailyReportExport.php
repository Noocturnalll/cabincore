<?php

namespace App\Exports;

use App\Exports\Helpers\PivotBuilder;
use App\Exports\Sheets\DetailDataSheet;
use App\Exports\Sheets\PivotRekapSheet;
use App\Livewire\Modules\Painting\DailyReport;
use App\Models\CbmStation;
use App\Models\CmlLog;
use App\Models\DmiLog;
use App\Models\NsrdiLog;
use App\Models\WoLog;
use App\Support\ManHours;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class DailyReportExport implements Export, FromCollection, WithHeadings, WithMultipleSheets
{
    /** @var array<int, string> */
    public const WO_HEADINGS = [
        'REFRESH DATE', 'WG', 'AC REG', 'WO', 'WO CAT', 'WO DESCRIPTION', 'TASK CARD',
        'TASK CARD DESCRIPTION', 'RII / ETOPS / ERU / IERA', 'MAN HOURS', 'SITE', 'DUE DATE WO',
        'CLASS WO', 'MATERIALS', 'TOOLS', 'PN PICKLIST', 'OPERATOR', 'TYPE', 'PLAN STA',
        'PLAN DATE', 'REMARKS PPC WG TO LM', 'PLANNER', 'PPC ONDUTY', 'STATUS WO', 'CLOSE DATE',
        'ACT STA', 'REASON OPEN', 'CODE OPEN', 'HIGHLIGHT',
    ];

    /** @var array<int, string> */
    public const DMI_HEADINGS = [
        'DATE', 'REG', 'DMI DESCRIPTION', 'PN REQUIRED', 'DMI NO', 'DMI CAT', 'PLAN STA', 'CAT',
        'STATUS', 'REMARK', 'WG', 'ATA', 'DEFER TYPE', 'STATUS WO', 'WO', 'DUE DATE DMI',
        'PICKLIST NUMBER', 'AOC', 'TYPE', 'PLAN DATE', 'CLOSE DATE', 'HIGHLIGHT',
    ];

    /** @var array<int, string> */
    public const NSRDI_HEADINGS = [
        'DATE', 'WG', 'AC REG', 'NSRDI', 'FINDING DESCRIPTION', 'CATEGORY', 'REPORT DATE',
        'DUE DATE', 'PART NUMBER', 'PART DESCRIPTION', 'DEFER', 'AOC', 'TYPE', 'PLAN STA',
        'PLAN DATE', 'REMARKS', 'STATUS', 'CLOSE DATE', 'ACT STA', 'CODE REASON', 'REASON OPEN',
    ];

    /** @var array<int, string> */
    public const CML_DBI_HEADINGS = [
        'DATE', 'OPERATOR', 'A/C TYPE', 'A/C REG', 'A/C STATUS', 'STA', 'SHIFT', 'TASK TYPE',
        'DOC TYPE', 'STATUS', 'NO.DOC', 'ACTION TAKEN / REASON', 'START PERFORM', 'FINISH PERFORM',
        'MP 1', 'MP 2', 'MP 3', 'MP 4', 'MP 5', 'TOTAL MP', 'INDIVIDUAL MHRS', 'ACTUAL MHRS',
    ];

    protected $search;

    protected $dateFilter;

    protected $activeTab;

    protected string $sheetPrefix = '';

    public function __construct($search = '', $dateFilter = '', $activeTab = 'dja-wo')
    {
        $this->search = $search;
        $this->dateFilter = $dateFilter;
        $this->activeTab = $activeTab ?: 'dja-wo';
    }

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
        $records = $this->fetchRecords();
        $data = $this->mapDetailRows($records);
        $pivotData = $this->mapPivotRows($records);

        $metadata = [
            'Total Record' => number_format($data->count()).' logs',
            'Kategori / Tab' => strtoupper($this->activeTab),
            'Filter Tanggal' => $this->dateFilter ?: 'Default (Sebelum Tanggal Aktif)',
            'Pencarian' => $this->search ?: 'Semua Data',
            'Waktu Ekspor' => now()->translatedFormat('d F Y H:i:s'),
        ];

        $matrixKorhub = PivotBuilder::buildMatrix(
            $pivotData,
            'korhub',
            'status',
            ['Open', 'Closed'],
            'Wilayah Korhub',
            '1. Matriks Rekapitulasi: Korhub vs STATUS'
        );

        $matrixStation = PivotBuilder::buildMatrix(
            $pivotData,
            'station',
            'status',
            ['Open', 'Closed'],
            'Station / STA',
            '2. Matriks Rekapitulasi: Station vs STATUS'
        );

        $regLabel = match ($this->tabFamily()) {
            'cml' => 'OPERATOR',
            default => 'AIRCRAFT REGISTRATION',
        };
        $breakdownReg = PivotBuilder::buildBreakdown(
            $pivotData,
            'group_key',
            $regLabel,
            '3. Rekapitulasi per '.$regLabel
        );

        $tables = [$matrixKorhub, $matrixStation, $breakdownReg];

        return [
            new PivotRekapSheet($this->sheetTitle('Pivot'), 'REKAPITULASI & PIVOT DAILY REPORT ('.strtoupper($this->activeTab).')', $metadata, $tables),
            new DetailDataSheet($data, $this->headings(), $this->sheetTitle('Detail')),
        ];
    }

    public function collection(): Collection
    {
        return $this->mapDetailRows($this->fetchRecords());
    }

    /** @return array<int, string> */
    public function headings(): array
    {
        return match ($this->tabFamily()) {
            'wo' => self::WO_HEADINGS,
            'dmi' => self::DMI_HEADINGS,
            'nsrdi' => self::NSRDI_HEADINGS,
            default => self::CML_DBI_HEADINGS,
        };
    }

    private function tabFamily(): string
    {
        return match ($this->activeTab) {
            'wo', 'dja-wo', 'unplanned-wo' => 'wo',
            'dmi', 'dja-dmi', 'unplanned-dmi' => 'dmi',
            'nsrdi', 'dja-nsrdi', 'unplanned-nsrdi' => 'nsrdi',
            default => 'cml',
        };
    }

    private function fetchRecords(): Collection
    {
        $activeDate = now()->hour >= 18 ? now()->format('Y-m-d') : now()->subDays(1)->format('Y-m-d');
        $user = auth()->check() ? auth()->user() : null;

        switch ($this->activeTab) {
            case 'wo':
            case 'dja-wo':
            case 'unplanned-wo':
                $query = WoLog::with('dailyJobAssignment')->where('is_submitted', true);
                if ($user) {
                    CbmStation::applyOperationalStationScope($query, $user, ['act_station', 'plan_station'], true);
                }

                if ($this->activeTab === 'dja-wo') {
                    $query->whereNotNull('dja_id');
                    if ($this->dateFilter !== '') {
                        $query->whereHas('dailyJobAssignment', fn ($q) => $q->whereDate('date', $this->dateFilter));
                    } else {
                        $query->whereHas('dailyJobAssignment', fn ($q) => $q->whereDate('date', '<', $activeDate));
                    }
                } elseif ($this->activeTab === 'unplanned-wo') {
                    $query->whereNull('dja_id');
                    if ($this->dateFilter !== '') {
                        $query->whereDate('date', $this->dateFilter);
                    } else {
                        $query->whereDate('date', '<', $activeDate);
                    }
                } else {
                    if ($this->dateFilter !== '') {
                        $d = $this->dateFilter;
                        $query->where(function ($q) use ($d) {
                            $q->whereHas('dailyJobAssignment', fn ($dja) => $dja->whereDate('date', $d))
                                ->orWhereDate('date', $d);
                        });
                    } else {
                        $query->where(function ($q) use ($activeDate) {
                            $q->whereHas('dailyJobAssignment', fn ($dja) => $dja->whereDate('date', '<', $activeDate))
                                ->orWhere(function ($x) use ($activeDate) {
                                    $x->whereNull('dja_id')->whereDate('date', '<', $activeDate);
                                });
                        });
                    }
                }

                if ($this->search) {
                    $term = '%'.$this->search.'%';
                    $query->where(function ($q) use ($term) {
                        $q->where('aircraft_registration', 'like', $term)
                            ->orWhere('wo_number', 'like', $term)
                            ->orWhere('plan_station', 'like', $term)
                            ->orWhere('act_station', 'like', $term)
                            ->orWhere('operator', 'like', $term)
                            ->orWhere('work_group', 'like', $term)
                            ->orWhere('task_card', 'like', $term)
                            ->orWhere('task_card_description', 'like', $term);
                    });
                }

                return $query->orderByRaw('COALESCE(date, created_at) DESC')->orderByDesc('id')->get();

            case 'dmi':
            case 'dja-dmi':
            case 'unplanned-dmi':
                $query = DmiLog::with('dailyJobAssignment')->where('is_submitted', true);
                if ($user) {
                    CbmStation::applyOperationalStationScope($query, $user, ['act_station', 'plan_station'], true);
                }

                if ($this->activeTab === 'dja-dmi') {
                    $query->whereNotNull('dja_id');
                    if ($this->dateFilter !== '') {
                        $query->whereHas('dailyJobAssignment', fn ($q) => $q->whereDate('date', $this->dateFilter));
                    } else {
                        $query->whereHas('dailyJobAssignment', fn ($q) => $q->whereDate('date', '<', $activeDate));
                    }
                } elseif ($this->activeTab === 'unplanned-dmi') {
                    $query->whereNull('dja_id');
                    if ($this->dateFilter !== '') {
                        $query->whereDate('date', $this->dateFilter);
                    } else {
                        $query->whereDate('date', '<', $activeDate);
                    }
                } else {
                    if ($this->dateFilter !== '') {
                        $d = $this->dateFilter;
                        $query->where(function ($q) use ($d) {
                            $q->whereHas('dailyJobAssignment', fn ($dja) => $dja->whereDate('date', $d))
                                ->orWhereDate('date', $d);
                        });
                    } else {
                        $query->where(function ($q) use ($activeDate) {
                            $q->whereHas('dailyJobAssignment', fn ($dja) => $dja->whereDate('date', '<', $activeDate))
                                ->orWhere(function ($x) use ($activeDate) {
                                    $x->whereNull('dja_id')->whereDate('date', '<', $activeDate);
                                });
                        });
                    }
                }

                if ($this->search) {
                    $term = '%'.$this->search.'%';
                    $query->where(function ($q) use ($term) {
                        $q->where('aircraft_registration', 'like', $term)
                            ->orWhere('dmi_number', 'like', $term)
                            ->orWhere('plan_station', 'like', $term)
                            ->orWhere('act_station', 'like', $term)
                            ->orWhere('category', 'like', $term);
                    });
                }

                return $query->orderByRaw('COALESCE(date, created_at) DESC')->orderByDesc('id')->get();

            case 'nsrdi':
            case 'dja-nsrdi':
            case 'unplanned-nsrdi':
                $query = NsrdiLog::with('dailyJobAssignment')
                    ->where('is_submitted', true)
                    ->where(fn ($q) => $q->where('category', 'CBM')->orWhereNull('category'));
                if ($user) {
                    CbmStation::applyOperationalStationScope($query, $user, ['act_station', 'plan_station'], true);
                }

                if ($this->activeTab === 'dja-nsrdi') {
                    $query->where(function ($q) use ($activeDate) {
                        if ($this->dateFilter !== '') {
                            $d = $this->dateFilter;
                            $q->where(fn ($x) => $x->whereNotNull('dja_id')->whereHas('dailyJobAssignment', fn ($j) => $j->whereDate('date', $d)))
                                ->orWhere(fn ($x) => $x->whereNull('dja_id')->where('import_source', 'dja')->whereDate('plan_date', $d));
                        } else {
                            $q->where(fn ($x) => $x->whereNotNull('dja_id')->whereHas('dailyJobAssignment', fn ($j) => $j->whereDate('date', '<', $activeDate)))
                                ->orWhere(fn ($x) => $x->whereNull('dja_id')->where('import_source', 'dja')->whereDate('plan_date', '<', $activeDate));
                        }
                    });
                } elseif ($this->activeTab === 'unplanned-nsrdi') {
                    $query->whereNull('dja_id')
                        ->where(fn ($q) => $q->whereNull('import_source')->orWhereIn('import_source', ['unplanned', 'reporting', 'dja_unplanned', 'gss_unplanned', 'web_unplanned']));
                    if ($this->dateFilter !== '') {
                        $query->whereRaw('DATE(COALESCE(plan_date, report_date)) = ?', [$this->dateFilter]);
                    } else {
                        $query->whereRaw('DATE(COALESCE(plan_date, report_date)) < ?', [$activeDate]);
                    }
                } else {
                    if ($this->dateFilter !== '') {
                        $d = $this->dateFilter;
                        $query->where(function ($q) use ($d) {
                            $q->whereHas('dailyJobAssignment', fn ($j) => $j->whereDate('date', $d))
                                ->orWhereRaw('DATE(COALESCE(plan_date, report_date)) = ?', [$d]);
                        });
                    } else {
                        $query->where(function ($q) use ($activeDate) {
                            $q->whereHas('dailyJobAssignment', fn ($j) => $j->whereDate('date', '<', $activeDate))
                                ->orWhere(function ($x) use ($activeDate) {
                                    $x->whereNull('dja_id')->whereRaw('DATE(COALESCE(plan_date, report_date)) < ?', [$activeDate]);
                                });
                        });
                    }
                }

                if ($this->search) {
                    $term = '%'.$this->search.'%';
                    $query->where(function ($q) use ($term) {
                        $q->where('aircraft_registration', 'like', $term)
                            ->orWhere('nsrdi_number', 'like', $term)
                            ->orWhere('plan_station', 'like', $term)
                            ->orWhere('act_station', 'like', $term)
                            ->orWhere('category', 'like', $term)
                            ->orWhere('aoc', 'like', $term);
                    });
                }

                return $query->orderByRaw('COALESCE(plan_date, report_date, created_at) DESC')->orderBy('id')->get();

            case 'afml':
                $query = CmlLog::query()->afml();
                if ($user) {
                    CbmStation::applyOperationalStationScope($query, $user, 'station');
                }
                if ($this->dateFilter !== '') {
                    $query->whereDate('date', $this->dateFilter);
                } else {
                    $query->whereDate('date', '<', $activeDate);
                }
                if ($this->search) {
                    $term = '%'.$this->search.'%';
                    $query->where(function ($q) use ($term) {
                        $q->where('aircraft_registration', 'like', $term)
                            ->orWhere('status', 'like', $term)
                            ->orWhere('doc_type', 'like', $term)
                            ->orWhere('no_doc', 'like', $term)
                            ->orWhere('station', 'like', $term)
                            ->orWhere('operator', 'like', $term)
                            ->orWhere('description', 'like', $term);
                    });
                }

                return $query->orderBy('date', 'desc')->orderByDesc('id')->get();

            case 'dbi':
            case 'cml':
            default:
                $query = $this->activeTab === 'dbi'
                    ? CmlLog::query()->withoutAfml()->where('kind', 'DBI')
                    : CmlLog::query()->withoutAfml()->where(fn ($q) => $q->whereNull('kind')->orWhere('kind', '!=', 'DBI'));
                if ($user) {
                    CbmStation::applyOperationalStationScope($query, $user, 'station');
                }
                if ($this->dateFilter !== '') {
                    $query->whereDate('date', $this->dateFilter);
                } else {
                    $query->whereDate('date', '<', $activeDate);
                }
                if ($this->search) {
                    $term = '%'.$this->search.'%';
                    $query->where(function ($q) use ($term) {
                        $q->where('aircraft_registration', 'like', $term)
                            ->orWhere('status', 'like', $term)
                            ->orWhere('doc_type', 'like', $term)
                            ->orWhere('no_doc', 'like', $term)
                            ->orWhere('station', 'like', $term)
                            ->orWhere('operator', 'like', $term);
                    });
                }

                return $query->orderBy('date', 'desc')->orderByDesc('id')->get();
        }
    }

    private function mapDetailRows(Collection $records): Collection
    {
        return match ($this->tabFamily()) {
            'wo' => $records->map(function (WoLog $item): array {
                $displayDate = $item->dailyJobAssignment?->date ?? $item->date;
                $refreshDate = $item->refresh_date ?? $displayDate;
                $status = (empty($item->dja_id) || ($item->status ?? '') === 'Closed') ? 'Closed' : 'Open';
                $riiCombined = (string) ($item->rii ?: ($item->etops ?: ($item->eru ?: ($item->iera ?: ''))));

                return [
                    'refresh_date' => $this->formatDate($refreshDate),
                    'wg' => (string) ($item->work_group ?? ''),
                    'ac_reg' => (string) ($item->aircraft_registration ?? ''),
                    'wo' => (string) ($item->wo_number ?? ''),
                    'wo_cat' => (string) ($item->wo_category ?? ''),
                    'wo_description' => (string) ($item->description ?? ''),
                    'task_card' => (string) ($item->task_card ?? ''),
                    'task_card_description' => (string) ($item->task_card_description ?? ''),
                    'rii' => $riiCombined,
                    'man_hours' => $item->man_hour !== null ? (string) $item->man_hour : '',
                    'site' => (string) ($item->site ?? ''),
                    'due_date_wo' => $this->formatDate($item->due_date_wo),
                    'class_wo' => (string) ($item->class_wo ?? ''),
                    'materials' => (string) ($item->materials ?? ''),
                    'tools' => (string) ($item->tools ?? ''),
                    'pn_picklist' => (string) ($item->pn_picklist ?? ''),
                    'operator' => (string) ($item->operator ?? ''),
                    'type' => (string) ($item->type ?? ''),
                    'plan_sta' => (string) ($item->plan_station ?? ''),
                    'plan_date' => $this->formatDate($item->plan_date),
                    'remarks_ppc_wg_to_lm' => (string) ($item->remarks_ppc_to_lm ?? ''),
                    'planner' => (string) ($item->planner ?? ''),
                    'ppc_onduty' => (string) ($item->ppc_onduty ?? ''),
                    'status_wo' => $status,
                    'close_date' => $this->formatDate($item->close_date),
                    'act_sta' => (string) ($item->act_station ?? ''),
                    'reason_open' => empty($item->dja_id) ? '' : (string) ($item->hold_remarks ?: ($item->reason_open ?? '')),
                    'code_open' => empty($item->dja_id) ? '' : (string) ($item->hold_reason_category ?: ($item->code_open ?? '')),
                    'highlight' => (string) ($item->highlight ?? ''),
                ];
            }),

            'dmi' => $records->map(function (DmiLog $item): array {
                $displayDate = $item->dailyJobAssignment?->date ?? $item->date;
                $status = (empty($item->dja_id) || ($item->status ?? '') === 'Closed') ? 'Closed' : 'Open';

                return [
                    'date' => $this->formatDate($displayDate),
                    'reg' => (string) ($item->aircraft_registration ?? ''),
                    'dmi_description' => (string) ($item->description ?? ''),
                    'pn_required' => (string) ($item->pn_required ?? ''),
                    'dmi_no' => (string) ($item->dmi_number ?? ''),
                    'dmi_cat' => (string) ($item->dmi_category ?? ''),
                    'plan_sta' => (string) ($item->plan_station ?? ''),
                    'cat' => (string) ($item->category ?? ''),
                    'status' => $status,
                    'remark' => empty($item->dja_id) ? '' : (string) ($item->hold_remarks ?? $item->remarks ?? ''),
                    'wg' => (string) ($item->work_group ?? ''),
                    'ata' => (string) ($item->ata ?? ''),
                    'defer_type' => (string) ($item->defer_type ?? ''),
                    'status_wo' => (string) ($item->status_wo ?? ''),
                    'wo' => (string) ($item->wo_number ?? ''),
                    'due_date_dmi' => $this->formatDate($item->due_date_dmi),
                    'picklist_number' => (string) ($item->picklist_number ?? ''),
                    'aoc' => (string) ($item->aoc ?? ''),
                    'type' => (string) ($item->type ?? ''),
                    'plan_date' => $this->formatDate($item->plan_date),
                    'close_date' => $this->formatDate($item->close_date),
                    'highlight' => (string) ($item->highlight ?? ''),
                ];
            }),

            'nsrdi' => $records->map(function (NsrdiLog $item): array {
                $displayDate = $item->dailyJobAssignment?->date ?? ($item->plan_date ?? $item->report_date);
                $status = (empty($item->dja_id) || ($item->status ?? '') === 'Closed') ? 'Closed' : 'Open';

                return [
                    'date' => $this->formatDate($displayDate),
                    'wg' => (string) ($item->work_group ?? ''),
                    'ac_reg' => (string) ($item->aircraft_registration ?? ''),
                    'nsrdi' => (string) ($item->nsrdi_number ?? ''),
                    'finding_description' => (string) ($item->description ?? ''),
                    'category' => (string) ($item->category ?? ''),
                    'report_date' => $this->formatDate($item->report_date),
                    'due_date' => $this->formatDate($item->due_date),
                    'part_number' => (string) ($item->part_number ?? ''),
                    'part_description' => (string) ($item->part_description ?? ''),
                    'defer' => (string) ($item->defer ?? ''),
                    'aoc' => (string) ($item->aoc ?? ''),
                    'type' => (string) ($item->type ?? ''),
                    'plan_sta' => (string) ($item->plan_station ?? ''),
                    'plan_date' => $this->formatDate($item->plan_date),
                    'remarks' => (string) ($item->remarks ?? ''),
                    'status' => $status,
                    'close_date' => $this->formatDate($item->close_date),
                    'act_sta' => (string) ($item->act_station ?? ''),
                    'code_reason' => empty($item->dja_id) ? '' : (string) ($item->hold_reason_category ?? ''),
                    'reason_open' => empty($item->dja_id) ? '' : (string) ($item->hold_remarks ?? ''),
                ];
            }),

            default => $records->map(function (CmlLog $item): array {
                $status = strtolower((string) $item->status) === 'closed' ? 'Closed' : ($item->status ?: 'Open');

                return [
                    'date' => $this->formatDate($item->date),
                    'operator' => (string) ($item->operator ?? ''),
                    'ac_type' => (string) ($item->ac_type ?? ''),
                    'ac_reg' => (string) ($item->aircraft_registration ?? ''),
                    'ac_status' => (string) ($item->ac_status ?? ''),
                    'sta' => (string) ($item->station ?? ''),
                    'shift' => (string) ($item->shift ?? ''),
                    'task_type' => (string) ($item->task_type ?? ''),
                    'doc_type' => (string) ($item->doc_type ?? ''),
                    'status' => (string) $status,
                    'no_doc' => (string) ($item->no_doc ?? ''),
                    'action_taken' => (string) ($item->description ?? ''),
                    'start_perform' => (string) (ManHours::clockText($item->start_perform) ?? ''),
                    'finish_perform' => (string) (ManHours::clockText($item->finish_perform) ?? ''),
                    'mp1' => (string) ($item->mp1 ?? ''),
                    'mp2' => (string) ($item->mp2 ?? ''),
                    'mp3' => (string) ($item->mp3 ?? ''),
                    'mp4' => (string) ($item->mp4 ?? ''),
                    'mp5' => (string) ($item->mp5 ?? ''),
                    'total_mp' => $item->man_power ?? '',
                    'individual_mhrs' => $item->individual_mhrs !== null ? round((float) $item->individual_mhrs, 2) : '',
                    'actual_mhrs' => $item->man_hour !== null ? round((float) $item->man_hour, 2) : '',
                ];
            }),
        };
    }

    private function mapPivotRows(Collection $records): Collection
    {
        return match ($this->tabFamily()) {
            'cml' => $records->map(function (CmlLog $item): array {
                $sta = strtoupper(trim((string) ($item->station ?: 'N/A')));

                return [
                    'korhub' => DailyReport::resolveOperationalKorhub($sta),
                    'station' => $sta,
                    'status' => strtolower((string) $item->status) === 'closed' ? 'Closed' : ($item->status ?: 'Open'),
                    'group_key' => (string) ($item->operator ?: ($item->aircraft_registration ?: 'N/A')),
                ];
            }),
            default => $records->map(function ($item): array {
                $sta = strtoupper(trim((string) ($item->act_station ?: ($item->plan_station ?: 'N/A'))));
                $isPaint = strtoupper((string) ($item->category ?? '')) === 'PAINTING';
                $status = (empty($item->dja_id) || ($item->status ?? '') === 'Closed') ? 'Closed' : 'Open';

                return [
                    'korhub' => DailyReport::resolveOperationalKorhub($sta, $isPaint),
                    'station' => (string) ($item->plan_station ?: $sta),
                    'status' => $status,
                    'group_key' => (string) ($item->aircraft_registration ?: 'N/A'),
                ];
            }),
        };
    }

    private function formatDate(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        try {
            return Carbon::parse((string) $value)->format('Y-m-d');
        } catch (\Throwable) {
            return (string) $value;
        }
    }
}


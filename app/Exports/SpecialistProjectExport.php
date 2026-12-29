<?php

namespace App\Exports;

use App\Exports\Helpers\PivotBuilder;
use App\Exports\Sheets\DetailDataSheet;
use App\Exports\Sheets\PivotRekapSheet;
use App\Models\SpecialistProject;
use App\Models\SpecialistUsDailyCheck;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class SpecialistProjectExport implements Export, WithMultipleSheets
{
    /**
     * Exact column headers shared 1-to-1 between the UI table and exported Excel sheets.
     *
     * @var array<int, string>
     */
    public const HEADINGS = [
        'NO',
        'CODE',
        'WO NUMBER',
        'PART NAME',
        'PART NUMBER',
        'SERIAL NUMBER',
        'QTY',
        'DONOR / A/C REG',
        'RECIPIENT A/C',
        'STATION',
        'RACK LOCATION',
        'PRIORITY',
        'CONDITION',
        'STATUS',
        'PROGRESS',
        'START DATE',
        'TARGET / DONE',
        'PIC',
        'DAMAGE / FINDINGS',
        'REPAIR ACTION / NOTES',
    ];

    /**
     * Explicit XLSX download headers so Livewire and direct HTTP downloads always advertise the right MIME type.
     *
     * @var array<string, string>
     */
    public const XLSX_HEADERS = [
        'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'X-Content-Type-Options' => 'nosniff',
    ];

    /**
     * Column headers for the Daily Control Barang U/S export sheet.
     *
     * @var array<int, string>
     */
    public const DAILY_US_HEADINGS = [
        'NO',
        'RO NUMBER',
        'TAG U/S',
        'PART NAME',
        'PART NUMBER',
        'SERIAL NUMBER',
        'QTY',
        'ASAL A/C REG',
        'STATION',
        'ZONA PENYIMPANAN',
        'LOKASI RAK',
        'LABEL FISIK',
        'STATUS CEK',
        'SHIFT',
        'PETUGAS CEK',
        'CATATAN',
    ];

    /**
     * @var array<string, array{0: string, 1: string}>
     */
    public const TAB_META = [
        'incoming' => [SpecialistProject::CAT_INCOMING, 'Incoming Queue'],
        'in_repair' => [SpecialistProject::CAT_REPAIR, 'Workshop Repair'],
        'robbing' => [SpecialistProject::CAT_ROBBING, 'Part Robbing'],
        'ready' => [SpecialistProject::CAT_READY, 'Ready Stock'],
    ];

    public function __construct(
        private readonly string $scope = 'current',
        private readonly string $activeTab = 'in_repair',
        private readonly string $search = '',
        private readonly string $stationFilter = '',
        private readonly string $priorityFilter = '',
        private readonly string $dailyCheckDate = '',
        private readonly string $dailyCheckFilter = 'all',
        /** @var array<int, string>|null */
        private readonly ?array $allowedStations = null,
    ) {}

    /** @return array<int, DetailDataSheet|PivotRekapSheet> */
    public function sheets(): array
    {
        if ($this->scope === 'all') {
            $allRecords = $this->filteredQuery()->get();
            $pivotSheet = $this->buildPivotSheet($allRecords, 'Semua Tab Workshop');

            $sheets = [$pivotSheet];
            foreach (self::TAB_META as [$category, $sheetTitle]) {
                $tabRecords = $allRecords->where('category', $category)->values();
                $sheets[] = new DetailDataSheet(
                    $sheetTitle,
                    self::HEADINGS,
                    $this->mapCollection($tabRecords),
                    $this->buildFooterRow($tabRecords)
                );
            }

            return $sheets;
        }

        if ($this->activeTab === 'daily_us') {
            return $this->buildDailyUsSheets();
        }

        [$category, $sheetTitle] = self::TAB_META[$this->activeTab] ?? self::TAB_META['in_repair'];
        $records = $this->filteredQuery($category)->get();

        return [
            new DetailDataSheet(
                $sheetTitle,
                self::HEADINGS,
                $this->mapCollection($records),
                $this->buildFooterRow($records)
            ),
            $this->buildPivotSheet($records, $sheetTitle),
        ];
    }

    /**
     * Build one Excel row matching `HEADINGS` 1-to-1.
     *
     * @return array<int, mixed>
     */
    public static function mapRow(SpecialistProject $item, int $no): array
    {
        return [
            $no,
            $item->code ?: '-',
            $item->wo_number ?: '-',
            $item->part_name ?: ($item->title ?: '-'),
            $item->part_number ?: '-',
            $item->serial_number ?: '-',
            (int) ($item->quantity ?: 1),
            $item->donor_reg ?: ($item->reg ?: '-'),
            $item->recipient_reg ?: '-',
            $item->station ?: '-',
            $item->rack_location ?: '-',
            $item->priority ?: '-',
            $item->condition ?: '-',
            $item->status ?: '-',
            ((int) ($item->progress ?? 0)).'%',
            $item->start_date?->format('Y-m-d') ?? '-',
            $item->completed_at?->format('Y-m-d') ?? ($item->target_date?->format('Y-m-d') ?? '-'),
            $item->lead ?: '-',
            $item->damage_description ?: '-',
            self::displayNotes($item),
        ];
    }

    public static function displayNotes(SpecialistProject $item): string
    {
        $parts = [];
        $action = trim((string) ($item->repair_action ?? ''));
        $desc = trim((string) ($item->description ?? ''));
        $damage = trim((string) ($item->damage_description ?? ''));

        if ($action !== '') {
            $parts[] = $action;
        }
        if ($desc !== '' && $desc !== $action && $desc !== $damage) {
            $parts[] = $desc;
        }

        return $parts !== [] ? implode(' | ', $parts) : '-';
    }

    public static function categoryDisplay(string $category): string
    {
        return match ($category) {
            SpecialistProject::CAT_INCOMING => 'Incoming Queue',
            SpecialistProject::CAT_REPAIR => 'Workshop Repair',
            SpecialistProject::CAT_ROBBING => 'Part Robbing',
            SpecialistProject::CAT_READY => 'Ready Stock',
            default => $category,
        };
    }

    private function filteredQuery(?string $category = null): Builder
    {
        $search = trim($this->search);
        $station = trim($this->stationFilter);
        $priority = trim($this->priorityFilter);

        return SpecialistProject::query()
            ->when($category !== null, fn (Builder $q) => $q->where('category', $category))
            ->when($search !== '', function (Builder $q) use ($search): void {
                $term = '%'.$search.'%';
                $q->where(function (Builder $sq) use ($term): void {
                    $sq->where('title', 'like', $term)
                        ->orWhere('code', 'like', $term)
                        ->orWhere('wo_number', 'like', $term)
                        ->orWhere('part_name', 'like', $term)
                        ->orWhere('part_number', 'like', $term)
                        ->orWhere('serial_number', 'like', $term)
                        ->orWhere('donor_reg', 'like', $term)
                        ->orWhere('recipient_reg', 'like', $term)
                        ->orWhere('lead', 'like', $term)
                        ->orWhere('description', 'like', $term)
                        ->orWhere('damage_description', 'like', $term)
                        ->orWhere('repair_action', 'like', $term);
                });
            })
            ->when($this->allowedStations !== null, fn (Builder $q) => $q->whereIn('station', $this->allowedStations))
            ->when($station !== '', fn (Builder $q) => $q->where('station', 'like', '%'.$station.'%'))
            ->when($priority !== '', fn (Builder $q) => $q->where('priority', $priority))
            ->orderByDesc('id');
    }

    /**
     * @param  Collection<int, SpecialistProject>  $records
     * @return Collection<int, array<int, mixed>>
     */
    private function mapCollection(Collection $records): Collection
    {
        return $records->values()->map(
            fn (SpecialistProject $item, int $idx): array => self::mapRow($item, $idx + 1)
        );
    }

    /**
     * @param  Collection<int, SpecialistProject>  $records
     * @return array<int, mixed>|null
     */
    private function buildFooterRow(Collection $records): ?array
    {
        if ($records->isEmpty()) {
            return null;
        }

        $row = array_fill(0, count(self::HEADINGS), '');
        $row[0] = 'TOTAL';
        $row[3] = number_format($records->count()).' Items';
        $row[6] = (int) $records->sum(fn (SpecialistProject $item): int => (int) ($item->quantity ?: 1));

        return $row;
    }

    /** @param Collection<int, SpecialistProject> $records */
    private function buildPivotSheet(Collection $records, string $scopeLabel): PivotRekapSheet
    {
        $metadata = [
            'Cakupan Ekspor' => $scopeLabel,
            'Total Data' => number_format($records->count()).' item',
            'Total Qty Unit' => number_format((int) $records->sum(fn (SpecialistProject $i): int => (int) ($i->quantity ?: 1))).' unit',
            'Filter Station' => $this->stationFilter ?: 'Semua Station',
            'Filter Priority' => $this->priorityFilter ?: 'Semua Priority',
            'Pencarian' => $this->search ?: 'Semua Data',
            'Waktu Ekspor' => now()->translatedFormat('d F Y H:i:s'),
        ];

        $pivotRows = $records->map(fn (SpecialistProject $item): array => [
            'category' => self::categoryDisplay((string) $item->category),
            'status' => $item->status ?: '-',
            'priority' => $item->priority ?: 'NORMAL',
            'station' => $item->station ?: '-',
        ]);

        $matrixCategoryStatus = PivotBuilder::buildMatrix(
            $pivotRows,
            'category',
            'status',
            ['Queued', 'In Progress', 'Completed', 'Installed'],
            'Workshop Stage',
            '1. Matrix Stage Workshop vs Status'
        );

        $breakdownPriority = PivotBuilder::buildBreakdown(
            $pivotRows,
            'priority',
            'Priority Level',
            '2. Breakdown per Priority'
        );

        $breakdownStation = PivotBuilder::buildBreakdown(
            $pivotRows,
            'station',
            'Station / Hangar',
            '3. Breakdown per Station'
        );

        return new PivotRekapSheet(
            'Pivot Rekapitulasi',
            'REKAPITULASI SPECIALIST PROJECT WORKSHOP',
            $metadata,
            [$matrixCategoryStatus, $breakdownPriority, $breakdownStation]
        );
    }

    /** @return array<int, DetailDataSheet|PivotRekapSheet> */
    private function buildDailyUsSheets(): array
    {
        $checkDate = trim($this->dailyCheckDate) !== '' ? trim($this->dailyCheckDate) : now()->toDateString();
        $search = trim($this->search);
        $station = trim($this->stationFilter);
        $priority = trim($this->priorityFilter);
        $filter = trim($this->dailyCheckFilter) !== '' ? trim($this->dailyCheckFilter) : 'all';

        $records = SpecialistProject::query()
            ->whereIn('condition', [SpecialistProject::COND_UNSERVICEABLE, SpecialistProject::COND_IN_REPAIR])
            ->with(['dailyChecks' => fn ($q) => $q->whereDate('check_date', $checkDate)])
            ->when($search !== '', function (Builder $q) use ($search): void {
                $term = '%'.$search.'%';
                $q->where(function (Builder $sq) use ($term): void {
                    $sq->where('title', 'like', $term)
                        ->orWhere('code', 'like', $term)
                        ->orWhere('ro_number', 'like', $term)
                        ->orWhere('us_tag_number', 'like', $term)
                        ->orWhere('wo_number', 'like', $term)
                        ->orWhere('part_name', 'like', $term)
                        ->orWhere('part_number', 'like', $term)
                        ->orWhere('serial_number', 'like', $term)
                        ->orWhere('donor_reg', 'like', $term)
                        ->orWhere('rack_location', 'like', $term);
                });
            })
            ->when($this->allowedStations !== null, fn (Builder $q) => $q->whereIn('station', $this->allowedStations))
            ->when($station !== '', fn (Builder $q) => $q->where('station', 'like', '%'.$station.'%'))
            ->when($priority !== '', fn (Builder $q) => $q->where('priority', $priority))
            ->when($filter === 'unchecked', fn (Builder $q) => $q->whereDoesntHave('dailyChecks', fn (Builder $dq) => $dq->whereDate('check_date', $checkDate)))
            ->when($filter === 'ok', fn (Builder $q) => $q->whereHas('dailyChecks', fn (Builder $dq) => $dq->whereDate('check_date', $checkDate)->where('physical_status', SpecialistUsDailyCheck::STATUS_OK_TAGGED)))
            ->when($filter === 'issue', function (Builder $q) use ($checkDate): void {
                $q->where(function (Builder $sq) use ($checkDate): void {
                    $sq->where('has_physical_label', false)
                        ->orWhereHas('dailyChecks', fn (Builder $dq) => $dq->whereDate('check_date', $checkDate)->where('physical_status', '!=', SpecialistUsDailyCheck::STATUS_OK_TAGGED))
                        ->orWhereIn('last_daily_check_status', [
                            SpecialistUsDailyCheck::STATUS_MISSING_LABEL,
                            SpecialistUsDailyCheck::STATUS_MISPLACED,
                            SpecialistUsDailyCheck::STATUS_MISSING_PART,
                        ]);
                });
            })
            ->orderByRaw('CASE WHEN has_physical_label = 0 THEN 0 ELSE 1 END')
            ->orderByDesc('id')
            ->get();

        $rows = $records->values()->map(function (SpecialistProject $item, int $idx): array {
            $check = $item->dailyChecks->first();

            return [
                $idx + 1,
                $item->ro_number ?: '-',
                $item->us_tag_number ?: 'BELUM ADA TAG',
                $item->part_name ?: ($item->title ?: '-'),
                $item->part_number ?: '-',
                $item->serial_number ?: '-',
                (int) ($item->quantity ?: 1),
                $item->donor_reg ?: ($item->reg ?: '-'),
                $item->station ?: '-',
                $item->storage_zone ?: 'Quarantine U/S Rack',
                $item->rack_location ?: 'Belum ditentukan',
                $item->has_physical_label ? 'Label Terpasang' : 'TANPA LABEL',
                $check ? $check->statusLabel() : 'Belum Dicek',
                $check?->shift ?: '-',
                $check?->checked_by_name ?: '-',
                $check?->remarks ?: '-',
            ];
        });

        $footer = null;
        if ($records->isNotEmpty()) {
            $footer = array_fill(0, count(self::DAILY_US_HEADINGS), '');
            $footer[0] = 'TOTAL';
            $footer[3] = number_format($records->count()).' Items';
            $footer[6] = (int) $records->sum(fn (SpecialistProject $i): int => (int) ($i->quantity ?: 1));
        }

        $metadata = [
            'Cakupan Ekspor' => 'Daily Control Barang U/S',
            'Tanggal Cek' => $checkDate,
            'Filter Status Cek' => $filter,
            'Total Data' => number_format($records->count()).' item',
            'Total Qty Unit' => number_format((int) $records->sum(fn (SpecialistProject $i): int => (int) ($i->quantity ?: 1))).' unit',
            'Filter Station' => $station !== '' ? $station : 'Semua Station',
            'Filter Priority' => $priority !== '' ? $priority : 'Semua Priority',
            'Pencarian' => $search !== '' ? $search : 'Semua Data',
            'Waktu Ekspor' => now()->translatedFormat('d F Y H:i:s'),
        ];

        $pivotRows = $records->map(function (SpecialistProject $item): array {
            $check = $item->dailyChecks->first();

            return [
                'label' => $item->has_physical_label ? 'Label Terpasang' : 'TANPA LABEL',
                'status' => $check ? $check->statusLabel() : 'Belum Dicek',
                'station' => $item->station ?: '-',
            ];
        });

        $matrixLabelStatus = PivotBuilder::buildMatrix(
            $pivotRows,
            'label',
            'status',
            ['Terkontrol & Berlabel OK', 'Belum Dicek', 'Tanpa Label / Tag Lepas', 'Salah Rak / Penyimpanan', 'Part Tidak Ditemukan'],
            'Label Fisik',
            '1. Matrix Label Fisik vs Status Cek'
        );

        $breakdownStation = PivotBuilder::buildBreakdown(
            $pivotRows,
            'station',
            'Station / Hangar',
            '2. Breakdown per Station'
        );

        return [
            new DetailDataSheet(
                'Daily Control US',
                self::DAILY_US_HEADINGS,
                $rows,
                $footer
            ),
            new PivotRekapSheet(
                'Pivot Rekapitulasi',
                'REKAPITULASI DAILY CONTROL BARANG U/S',
                $metadata,
                [$matrixLabelStatus, $breakdownStation]
            ),
        ];
    }
}

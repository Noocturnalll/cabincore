<?php

namespace App\Exports;

use App\Exports\Helpers\PivotBuilder;
use App\Exports\Sheets\DetailDataSheet;
use App\Exports\Sheets\PivotRekapSheet;
use App\Models\SpecialistProject;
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
}

<?php

namespace App\Exports;

use App\Models\Asset;
use Illuminate\Support\Enumerable;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class AssetsExport implements FromCollection, ShouldAutoSize, WithHeadings, WithMapping, WithStyles
{
    use Exportable;

    public function __construct(
        protected string $search = '',
        protected string $categoryFilter = '',
        protected string $stationFilter = '',
        protected string $userTypeFilter = '',
        protected string $conditionFilter = '',
        protected string $itemStateFilter = ''
    ) {}

    public function collection(): Enumerable
    {
        $query = Asset::query()->orderBy('code');

        if ($this->search) {
            $s = trim($this->search);
            $query->where(function ($q) use ($s) {
                $q->where('code', 'like', "%{$s}%")
                    ->orWhere('barcode', 'like', "%{$s}%")
                    ->orWhere('name', 'like', "%{$s}%")
                    ->orWhere('type', 'like', "%{$s}%")
                    ->orWhere('brand', 'like', "%{$s}%")
                    ->orWhere('pic_name', 'like', "%{$s}%")
                    ->orWhere('pic_id_number', 'like', "%{$s}%")
                    ->orWhere('room_name', 'like', "%{$s}%")
                    ->orWhere('room_code', 'like', "%{$s}%");
            });
        }

        if ($this->categoryFilter) {
            $query->where('category', $this->categoryFilter);
        }

        if ($this->stationFilter) {
            $query->where('station', $this->stationFilter);
        }

        if ($this->userTypeFilter) {
            $query->where('user_type', $this->userTypeFilter);
        }

        if ($this->conditionFilter) {
            $query->where('condition', $this->conditionFilter);
        }

        if ($this->itemStateFilter) {
            $query->where('item_state', $this->itemStateFilter);
        }

        return $query->get();
    }

    public function headings(): array
    {
        return [
            'BARCODE',
            'ASSET NAME',
            'TYPE',
            'BRAND',
            'COLOR',
            'YEAR',
            'STATUS BARANG',
            'KONDISI',
            'USER TYPE',
            'NAME',
            'ID NUMBER',
            'ROOM NAME',
            'ROOM CODE',
            'STATION',
            'CATEGORY',
            'ACQUIRED AT',
        ];
    }

    /**
     * @param  Asset  $asset
     */
    public function map($asset): array
    {
        return [
            $asset->barcode ?: $asset->code,
            $asset->name,
            $asset->type ?: '-',
            $asset->brand ?: '-',
            $asset->color ?: '-',
            $asset->year ?: '-',
            $asset->item_state ?: 'NEW',
            $asset->condition ?: 'GOOD',
            $asset->user_type ?: 'PERSONAL',
            $asset->pic_name ?: '-',
            $asset->pic_id_number ?: '-',
            $asset->room_name ?: '-',
            $asset->room_code ?: '-',
            $asset->station ?: '-',
            $asset->category ?: '-',
            $asset->acquired_at ? $asset->acquired_at->format('Y-m-d') : '-',
        ];
    }

    public function styles(Worksheet $sheet): ?array
    {
        return [
            1 => [
                'font' => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF']],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['argb' => 'FF1E293B'],
                ],
            ],
        ];
    }
}

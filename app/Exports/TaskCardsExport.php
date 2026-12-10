<?php

namespace App\Exports;

use App\Exports\Sheets\DetailDataSheet;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class TaskCardsExport implements Export, WithMultipleSheets
{
    /**
     * @param  Collection<int, \App\Models\TaskCard>  $records
     * @param  array<string, int>  $woCounts
     */
    public function __construct(
        private readonly Collection $records,
        private readonly array $woCounts = [],
    ) {}

    /**
     * @return array<int, DetailDataSheet>
     */
    public function sheets(): array
    {
        $headings = [
            'NO',
            'TASK CARD',
            'A/C TYPE',
            'TASK CARD DESCRIPTION',
            'WO DESCRIPTION',
            'ATA',
            'WO CATEGORY',
            'OPERATOR',
            'MAN HOURS',
            'RII',
            'ETOPS',
            'ERU',
            'IERA',
            'MATERIALS',
            'TOOLS',
            'SUMBER',
            'FIRST WO',
            'FIRST A/C REG',
            'JUMLAH WO',
            'FILE DOKUMEN',
            'CATATAN',
        ];

        $rows = [];
        $no = 1;
        foreach ($this->records as $card) {
            $key = $card->task_card_key.'|'.$card->aircraft_type_key;
            $woCount = $this->woCounts[$key] ?? 0;

            $rows[] = [
                $no++,
                (string) $card->task_card,
                $card->aircraftTypeLabel(),
                (string) ($card->task_card_description ?: '-'),
                (string) ($card->wo_description ?: '-'),
                (string) ($card->ata ?: '-'),
                (string) ($card->wo_category ?: '-'),
                (string) ($card->operator ?: '-'),
                $card->man_hour !== null ? round((float) $card->man_hour, 2) : '-',
                (string) ($card->rii ?: '-'),
                (string) ($card->etops ?: '-'),
                (string) ($card->eru ?: '-'),
                (string) ($card->iera ?: '-'),
                (string) ($card->materials ?: '-'),
                (string) ($card->tools ?: '-'),
                $card->source === 'manual' ? 'Manual' : 'WO',
                (string) ($card->first_wo_number ?: '-'),
                (string) ($card->first_aircraft_registration ?: '-'),
                $woCount,
                $card->fileExists() ? $card->downloadFilename() : '-',
                (string) ($card->notes ?: '-'),
            ];
        }

        return [
            new DetailDataSheet('Task Cards', $headings, $rows),
        ];
    }
}

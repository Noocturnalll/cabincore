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
            'TASK CARD',
            'A/C TYPE',
            'TASK CARD DESCRIPTION',
            'SCOPE',
            'EST MAN HOURS',
            'SKILL',
        ];

        $rows = [];
        foreach ($this->records as $card) {
            $rows[] = [
                (string) $card->task_card,
                (string) ($card->aircraft_type ?? ''),
                (string) ($card->task_card_description ?: ($card->wo_description ?: '')),
                (string) ($card->scope ?? ''),
                $card->man_hour !== null ? round((float) $card->man_hour, 2) : '',
                (string) ($card->skill ?? ''),
            ];
        }

        return [
            new DetailDataSheet('Task Cards', $headings, $rows),
        ];
    }
}

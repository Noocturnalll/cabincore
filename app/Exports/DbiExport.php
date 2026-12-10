<?php

namespace App\Exports;

use App\Exports\Sheets\DetailDataSheet;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class DbiExport implements Export, WithMultipleSheets
{
    /**
     * @param  Collection<int, object>  $records
     */
    public function __construct(
        private readonly Collection $records,
    ) {}

    /**
     * @return array<int, DetailDataSheet>
     */
    public function sheets(): array
    {
        $headings = [
            'NO',
            'TANGGAL',
            'SUMBER',
            'A/C REG',
            'OPERATOR',
            'STATION',
            'SHIFT',
            'DOC TYPE',
            'NO. DOC',
            'STATUS',
            'START',
            'FINISH',
            'MAN POWER',
            'MAN HOUR',
            'TEKNISI / PELAKSANA',
            'DESKRIPSI / REMARKS',
        ];

        $rows = [];
        $no = 1;
        foreach ($this->records as $rec) {
            $rows[] = [
                $no++,
                (string) ($rec->date_display ?? '-'),
                (string) ($rec->source_label ?? '-'),
                (string) ($rec->aircraft_registration ?? '-'),
                (string) ($rec->operator ?? '-'),
                (string) ($rec->station ?? '-'),
                (string) ($rec->shift ?? '-'),
                (string) ($rec->doc_type ?? '-'),
                (string) ($rec->ref_no ?? '-'),
                (string) ($rec->status ?? '-'),
                (string) ($rec->start_display ?? '-'),
                (string) ($rec->finish_display ?? '-'),
                $rec->man_power !== null ? (int) $rec->man_power : '-',
                $rec->man_hour !== null ? round((float) $rec->man_hour, 2) : '-',
                (string) ($rec->technicians_display ?? '-'),
                (string) ($rec->remarks ?? '-'),
            ];
        }

        return [
            new DetailDataSheet('DBI Logs', $headings, $rows),
        ];
    }
}

<?php

namespace App\Exports;

use App\Models\ShiftCode;
use App\Services\Roster\RosterImporter;
use App\Services\Roster\RosterManpowerService;
use Carbon\Carbon;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;

/**
 * Exports a multi-sheet monthly roster workbook compatible with RosterImporter::import()
 * so users can export, edit schedules (Training, SPD, Assessment, Shifts) in Excel, and re-import round-trip.
 */
class RosterWorkbookExport implements Export, WithMultipleSheets
{
    /** @param string|array<int, string>|null $station */
    public function __construct(
        private readonly string $monthYm,
        private readonly string|array|null $station = null,
        private readonly ?string $team = null,
        private readonly ?string $aoc = null
    ) {}

    /** @return array<int, object> */
    public function sheets(): array
    {
        $service = app(RosterManpowerService::class);
        $matrix = $service->monthlyMatrix($this->monthYm, $this->station, $this->team, null, '', null, $this->aoc);

        $sheets = [
            new RosterCodeSheetExport,
            new RosterDailyMpSheetExport($this->monthYm, $matrix),
        ];

        $byStation = collect($matrix['rows'])->groupBy('station');
        if ($byStation->isEmpty() && $this->station) {
            $fallbackList = is_array($this->station) ? $this->station : [$this->station];
            $byStation = collect($fallbackList)->mapWithKeys(static fn ($s) => [strtoupper((string) $s) => collect()]);
        }

        foreach ($byStation as $sta => $stationRows) {
            $sheets[] = new RosterStationSheetExport(
                strtoupper((string) $sta),
                $matrix['days'],
                $stationRows->values()->all()
            );
        }

        return $sheets;
    }
}

class RosterCodeSheetExport implements Export, FromArray, ShouldAutoSize, WithEvents, WithTitle
{
    public function title(): string
    {
        return 'Code';
    }

    /** @return array<int, array<int, ?string>> */
    public function array(): array
    {
        $codes = ShiftCode::query()->orderBy('code')->get(['code', 'shift', 'time_range', 'label']);
        $pagi = [];
        $siang = [];
        $malam = [];
        $other = [];

        foreach ($codes as $sc) {
            $c = strtoupper(trim((string) $sc->code));
            if ($c === '') {
                continue;
            }
            if ($sc->shift === 'PAGI' && ! in_array($c, ['C', 'S'], true)) {
                $pagi[] = [$c, $sc->time_range ?: $sc->label];
            } elseif ($sc->shift === 'SIANG') {
                $siang[] = [$c, $sc->time_range ?: $sc->label];
            } elseif ($sc->shift === 'MALAM') {
                $malam[] = [$c, $sc->time_range ?: $sc->label];
            } else {
                $other[$c] = [$c, $sc->label ?: $sc->time_range];
            }
        }

        foreach (RosterImporter::DEFAULT_STATUS_CODES as $defCode => $defMeta) {
            if (! isset($other[$defCode])) {
                $other[$defCode] = [$defCode, $defMeta['label']];
            }
        }
        $otherList = array_values($other);

        $rows = [['MORNING', 'HOURS', 'AFTERNOON', 'HOURS', 'NIGHT', 'HOURS', 'NON-WORKING / STATUS', 'DESCRIPTION']];
        $max = max(count($pagi), count($siang), count($malam), count($otherList), 1);

        for ($i = 0; $i < $max; $i++) {
            $rows[] = [
                $pagi[$i][0] ?? null,
                $pagi[$i][1] ?? null,
                $siang[$i][0] ?? null,
                $siang[$i][1] ?? null,
                $malam[$i][0] ?? null,
                $malam[$i][1] ?? null,
                $otherList[$i][0] ?? null,
                $otherList[$i][1] ?? null,
            ];
        }

        return $rows;
    }

    /** @return array<class-string, callable> */
    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event): void {
                $event->sheet->getDelegate()->getStyle('A1:H1')->applyFromArray([
                    'font' => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF']],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF1E3A8A']],
                ]);
            },
        ];
    }
}

class RosterDailyMpSheetExport implements Export, FromArray, ShouldAutoSize, WithEvents, WithTitle
{
    /** @param array<string, mixed> $matrix */
    public function __construct(
        private readonly string $monthYm,
        private readonly array $matrix
    ) {}

    public function title(): string
    {
        return 'MP DAILY';
    }

    /** @return array<int, array<int, mixed>> */
    public function array(): array
    {
        $rows = [
            ['ROSTER & MANPOWER DAILY SUMMARY - '.$this->monthYm],
            ['DATE', 'DAY', 'WORKING MP', 'MORNING', 'AFTERNOON', 'NIGHT', 'TRAINING', 'SPD', 'ASSESSMENT', 'OFF', 'LEAVE (C)', 'SICK (S)', 'ACTIVE DAILY REPORT', 'MISMATCH'],
        ];

        foreach ($this->matrix['days'] as $day) {
            $ds = $day['date'];
            $t = $this->matrix['daily_totals'][$ds] ?? [];
            $rows[] = [
                $ds,
                $day['weekday'],
                $t['working'] ?? 0,
                $t['pagi'] ?? 0,
                $t['siang'] ?? 0,
                $t['malam'] ?? 0,
                $t['training'] ?? 0,
                $t['spd'] ?? 0,
                $t['assessment'] ?? 0,
                $t['off'] ?? 0,
                $t['cuti'] ?? 0,
                $t['sakit'] ?? 0,
                $t['linked_dr'] ?? 0,
                $t['mismatch'] ?? 0,
            ];
        }

        return $rows;
    }

    /** @return array<class-string, callable> */
    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event): void {
                $sheet = $event->sheet->getDelegate();
                $sheet->mergeCells('A1:N1');
                $sheet->getStyle('A1:N2')->applyFromArray([
                    'font' => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF']],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF1E3A8A']],
                ]);
            },
        ];
    }
}

class RosterStationSheetExport implements Export, FromArray, ShouldAutoSize, WithEvents, WithTitle
{
    /**
     * @param  array<int, array{date: string, day: int, weekday: string}>  $days
     * @param  array<int, array<string, mixed>>  $employees
     */
    public function __construct(
        private readonly string $station,
        private readonly array $days,
        private readonly array $employees
    ) {}

    public function title(): string
    {
        return substr(preg_replace('/[\\\\\/\?\*\[\]:]/', '-', $this->station) ?: 'STA', 0, 31);
    }

    /** @return array<int, array<int, mixed>> */
    public function array(): array
    {
        $row1 = ['ROSTER STATION '.$this->station];

        // Row 2 MUST keep NO, EMPLOYEE, ID NO, POSITION then Excel serial dates (matches RosterImporter::readStation)
        $row2 = ['NO', 'EMPLOYEE', 'ID NO', 'POSITION'];
        $row3 = ['', '', '', ''];

        foreach ($this->days as $d) {
            $row2[] = ExcelDate::PHPToExcel(Carbon::parse($d['date'])->startOfDay());
            $row3[] = $d['weekday'];
        }
        $row2[] = 'DIV';
        $row3[] = 'DIV';
        $row2[] = 'AOC';
        $row3[] = 'AIEC CGK';
        $row2[] = 'WORK';
        $row3[] = 'DAYS';
        $row2[] = 'TRN';
        $row3[] = 'DAYS';
        $row2[] = 'SPD';
        $row3[] = 'DAYS';
        $row2[] = 'ASM';
        $row3[] = 'DAYS';
        $row2[] = 'DR CBM';
        $row3[] = 'JOBS';
        $row2[] = 'DR PAINT';
        $row3[] = 'JOBS';
        $row2[] = 'DR AIEC';
        $row3[] = 'JOBS';

        $rows = [$row1, $row2, $row3];

        $no = 1;
        foreach ($this->employees as $emp) {
            $line = [
                $no++,
                $emp['employee_name'],
                $emp['employee_id'],
                $emp['position'],
            ];
            foreach ($this->days as $d) {
                $cell = $emp['cells'][$d['date']] ?? null;
                $line[] = $cell ? $cell['code'] : '';
            }
            $line[] = $emp['team'] === '-' ? '' : $emp['team'];
            $line[] = $emp['aoc'] ?: '';
            $line[] = $emp['counts']['WORKING'] ?? 0;
            $line[] = $emp['counts']['TRAINING'] ?? 0;
            $line[] = $emp['counts']['SPD'] ?? 0;
            $line[] = $emp['counts']['ASSESSMENT'] ?? 0;
            $line[] = $emp['dr']['cbm_jobs'] ?? 0;
            $line[] = $emp['dr']['painting_jobs'] ?? 0;
            $line[] = $emp['dr']['aiec_jobs'] ?? 0;

            $rows[] = $line;
        }

        return $rows;
    }

    /** @return array<class-string, callable> */
    public function registerEvents(): array
    {
        $dayCount = count($this->days);

        return [
            AfterSheet::class => function (AfterSheet $event) use ($dayCount): void {
                $sheet = $event->sheet->getDelegate();
                $lastCol = Coordinate::stringFromColumnIndex(4 + $dayCount + 9);
                $lastDateCol = Coordinate::stringFromColumnIndex(4 + $dayCount);

                $sheet->mergeCells("A1:{$lastCol}1");
                $sheet->getStyle("A1:{$lastCol}3")->applyFromArray([
                    'font' => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF']],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF0F172A']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
                ]);
                if ($dayCount > 0) {
                    $sheet->getStyle("E2:{$lastDateCol}2")->getNumberFormat()->setFormatCode('dd-mmm');
                }
            },
        ];
    }
}

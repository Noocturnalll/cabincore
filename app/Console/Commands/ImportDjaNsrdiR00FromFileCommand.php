<?php

namespace App\Console\Commands;

use App\Models\DjaNsrdiR00;
use App\Models\NsrdiLog;
use App\Models\SheetSyncLog;
use App\Services\Audit\AocResolver;
use Carbon\Carbon;
use Illuminate\Console\Command;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

class ImportDjaNsrdiR00FromFileCommand extends Command
{
    protected $signature = 'dja:import-nsrdi-r00 {file? : Path to Excel file} {--fresh : Truncate table before import}';

    protected $description = 'Import DJA NSRDI R00 records from an Excel workbook file into dja_nsrdi_r00s table';

    public function handle(AocResolver $aocResolver): int
    {
        ini_set('memory_limit', '1024M');

        if ($this->option('fresh')) {
            DjaNsrdiR00::truncate();
            $this->info('Truncated dja_nsrdi_r00s table.');
        }

        $path = $this->argument('file') ?: 'C:/Users/achai/Downloads/R00 DJA 28 OKTOBER 2026.xlsx';

        if (! file_exists($path)) {
            $this->error("File not found: {$path}");

            return self::FAILURE;
        }

        $this->info("Loading workbook from: {$path}");

        $reader = IOFactory::createReaderForFile($path);
        $reader->setReadDataOnly(true);
        $reader->setLoadSheetsOnly(['DJA NSRD', 'DJA NSRDI', 'DJA NSRDI R00', 'NSRDI R00']);

        $spreadsheet = $reader->load($path);
        $sheet = $spreadsheet->getActiveSheet();
        $sheetTitle = $sheet->getTitle();
        $this->info("Using worksheet: {$sheetTitle}");

        $highestRow = $sheet->getHighestRow();
        $this->info("Total rows detected in sheet: {$highestRow}");

        // Preload closed NSRDI from Daily Report for match checking
        $closedLogs = NsrdiLog::query()
            ->whereNotNull('nsrdi_number')
            ->whereRaw('LOWER(status) = ?', ['closed'])
            ->get(['nsrdi_number', 'close_date', 'date'])
            ->keyBy(fn ($log) => strtoupper(preg_replace('/[^A-Z0-9]/', '', (string) $log->nsrdi_number)));

        $created = 0;
        $updated = 0;
        $skipped = 0;

        for ($r = 3; $r <= $highestRow; $r++) {
            $reg = strtoupper(trim((string) $sheet->getCell('C'.$r)->getValue()));
            $nsrdiNo = trim((string) $sheet->getCell('D'.$r)->getValue());

            if ($nsrdiNo === '' || $nsrdiNo === '-' || $reg === '' || $reg === '-') {
                $skipped++;

                continue;
            }

            $desc = trim((string) $sheet->getCell('E'.$r)->getValue());
            $catRaw = strtoupper(trim((string) $sheet->getCell('F'.$r)->getValue()));
            $category = str_contains($catRaw, 'PAINT') ? 'PAINTING' : (str_contains($catRaw, 'LM') ? 'LM' : 'CBM');

            // Parse Dates
            $reportDate = $this->parseCellDate($sheet->getCell('G'.$r)->getValue());
            $dueDate = $this->parseCellDate($sheet->getCell('H'.$r)->getValue());

            $partNumber = trim((string) $sheet->getCell('I'.$r)->getValue());
            $partDesc = trim((string) $sheet->getCell('J'.$r)->getValue());
            $rawAoc = trim((string) $sheet->getCell('L'.$r)->getValue());
            $planStation = strtoupper(trim((string) $sheet->getCell('N'.$r)->getValue()));
            $planDate = $this->parseCellDate($sheet->getCell('O'.$r)->getValue()) ?: Carbon::parse('2026-10-28');

            $remarks = trim((string) $sheet->getCell('P'.$r)->getValue());
            $decision = strtoupper(trim((string) $sheet->getCell('Q'.$r)->getValue()));
            $remarksDecision = trim((string) $sheet->getCell('R'.$r)->getValue());
            $feedbackPpc = trim((string) $sheet->getCell('S'.$r)->getValue());

            $readinessRemarks = trim(implode(' | ', array_filter([$remarks, $remarksDecision, $feedbackPpc])));

            $readinessStatus = DjaNsrdiR00::STATUS_PENDING;
            if ($decision === 'OK' || str_contains($decision, 'READY')) {
                $readinessStatus = DjaNsrdiR00::STATUS_OK;
            } elseif ($decision === 'NOT OK' || str_contains($decision, 'HOLD') || str_contains($decision, 'NO SPARE')) {
                $readinessStatus = DjaNsrdiR00::STATUS_NOT_OK;
            }

            // Check match with closed Daily Report
            $cleanKey = strtoupper(preg_replace('/[^A-Z0-9]/', '', $nsrdiNo));
            $isMatched = false;
            $closedDate = null;
            if (isset($closedLogs[$cleanKey])) {
                $isMatched = true;
                $closedDate = $closedLogs[$cleanKey]->close_date ?: $closedLogs[$cleanKey]->date;
            }

            $aoc = $aocResolver->resolve($reg, $rawAoc)?->code ?? ($rawAoc ?: 'JT');

            $attributes = [
                'plan_date' => $planDate->format('Y-m-d'),
                'nsrdi_number' => $nsrdiNo,
                'aircraft_registration' => $reg,
            ];

            $values = [
                'aoc' => $aoc,
                'description' => $desc,
                'category' => $category,
                'part_number' => $partNumber ?: null,
                'part_description' => $partDesc ?: null,
                'plan_station' => $planStation ?: 'CGK',
                'report_date' => $reportDate?->format('Y-m-d'),
                'due_date' => $dueDate?->format('Y-m-d'),
                'readiness_status' => $readinessStatus,
                'readiness_remarks' => $readinessRemarks ?: null,
                'is_matched_daily_report' => $isMatched,
                'daily_report_closed_date' => $closedDate,
                'gss_row_index' => $r,
                'spreadsheet_id' => 'EXCEL_IMPORT_R00',
            ];

            $model = DjaNsrdiR00::query()
                ->whereDate('plan_date', $planDate->format('Y-m-d'))
                ->where('nsrdi_number', $nsrdiNo)
                ->where('aircraft_registration', $reg)
                ->first();

            if ($model) {
                // Keep manual edits if user already edited
                if (! $model->is_manual_edited) {
                    $model->update($values);
                }
                $updated++;
            } else {
                DjaNsrdiR00::create([
                    'plan_date' => $planDate->format('Y-m-d 00:00:00'),
                    'nsrdi_number' => $nsrdiNo,
                    'aircraft_registration' => $reg,
                ] + $values);
                $created++;
            }
        }

        $this->info("Import finished: {$created} created, {$updated} updated, {$skipped} skipped.");

        // Record into SheetSyncLog
        SheetSyncLog::note(
            'inbound',
            'import_completed',
            'DJA_NSRDI_R00',
            'EXCEL_R00',
            "Imported {$created} records, updated {$updated} records from {$path}",
            ['total_rows' => $highestRow, 'created' => $created, 'updated' => $updated]
        );

        return self::SUCCESS;
    }

    private function parseCellDate(mixed $val): ?Carbon
    {
        if ($val === null || $val === '' || $val === '-') {
            return null;
        }

        if (is_numeric($val) && (float) $val > 1000) {
            try {
                return Carbon::instance(ExcelDate::excelToDateTimeObject((float) $val));
            } catch (\Throwable) {
                return null;
            }
        }

        try {
            return Carbon::parse((string) $val);
        } catch (\Throwable) {
            return null;
        }
    }
}

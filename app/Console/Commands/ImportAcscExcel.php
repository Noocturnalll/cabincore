<?php

namespace App\Console\Commands;

use App\Services\Acsc\AcscExcelImporter;
use Illuminate\Console\Command;

class ImportAcscExcel extends Command
{
    protected $signature = 'acsc:import-excel {file : Path to ACSC Excel workbook (.xlsx)} {--dry-run : Validate and report stats without writing to the database}';

    protected $description = 'Imports ACSC Inspections and Findings from a 2-sheet Excel workbook. Re-runnable and preserves existing item ratings.';

    public function handle(AcscExcelImporter $importer): int
    {
        @ini_set('memory_limit', '1G');

        $file = (string) $this->argument('file');
        if (! is_file($file)) {
            $this->error("File tidak ditemukan: {$file}");

            return self::FAILURE;
        }

        try {
            $stats = $importer->import($file, (bool) $this->option('dry-run'));
        } catch (\Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info(($this->option('dry-run') ? '[DRY RUN] ' : '').'Selesai.');
        foreach (['inspections_created', 'inspections_updated', 'defects_imported', 'skipped', 'from', 'to'] as $k) {
            $this->line("{$k}: ".($stats[$k] ?? '-'));
        }

        return self::SUCCESS;
    }
}

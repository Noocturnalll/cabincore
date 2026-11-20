<?php

namespace App\Console\Commands;

use App\Services\Assessment\AssessmentMasterImporter;
use Illuminate\Console\Command;

class SyncAssessmentMasterCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'hr:sync-assessment-master 
                            {--file= : Path to MASTER HASIL ASSESMENT SUMMARY.xlsx}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Ingest assessment evaluation results, IQ scores, competence aspects, and expiry dates from master Excel into Assessment Registry';

    /**
     * Execute the console command.
     */
    public function handle(AssessmentMasterImporter $importer): int
    {
        $this->info('Starting Assessment Master Sync...');

        $filePath = $this->option('file') ?: AssessmentMasterImporter::DEFAULT_FILE_PATH;

        if (! file_exists($filePath)) {
            $this->error("Assessment master file does not exist at: {$filePath}");

            return self::FAILURE;
        }

        $this->line("Reading assessment file: {$filePath}");

        try {
            $report = $importer->import($filePath);

            $this->info('Assessment Sync Completed Successfully:');
            $this->table(
                ['Metric', 'Count'],
                [
                    ['Total Rows Processed', $report['processed']],
                    ['New Records Created', $report['created']],
                    ['Records Updated', $report['updated']],
                ]
            );

            return self::SUCCESS;
        } catch (\Throwable $e) {
            $this->error('Assessment sync failed: '.$e->getMessage());

            return self::FAILURE;
        }
    }
}

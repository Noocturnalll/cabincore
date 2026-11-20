<?php

namespace App\Console\Commands;

use App\Services\Training\AiecCbmMasterTrainingSync;
use Illuminate\Console\Command;

class SyncAiecCbmMasterTrainingCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'hr:sync-aiec-cbm-training 
                            {--file= : Path to SUMMARY_TRAINING_ALL_AIEC_CBM_2026_MASTER_UPDATE_FIXED.xlsx}
                            {--plan= : Path to CBM_Training_Plan_2027.xlsx}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Ingest all course types, categories, employee qualifications, and predictive renewal forecasts from master Excel';

    /**
     * Execute the console command.
     */
    public function handle(AiecCbmMasterTrainingSync $syncService): int
    {
        $this->info('Starting AIEC & CBM Master Training Sync...');

        $filePath = $this->option('file') ?: AiecCbmMasterTrainingSync::MASTER_EXCEL_PATH;
        $planPath = $this->option('plan') ?: AiecCbmMasterTrainingSync::PLAN_2027_PATH;

        if (! file_exists($filePath)) {
            $this->error("Master file does not exist at: {$filePath}");

            return self::FAILURE;
        }

        $this->line("Reading master file: {$filePath}");
        $report = $syncService->syncAll($filePath, $planPath);

        $this->info('Catalog Sync Completed:');
        $this->table(
            ['Metric', 'Value'],
            [
                ['Courses Synced', $report['catalog']['synced']],
                ['Courses Created', $report['catalog']['created']],
                ['Courses Updated', $report['catalog']['updated']],
            ]
        );

        $this->info('Employee Matrix Ingestion Completed:');
        $this->table(
            ['Metric', 'Value'],
            [
                ['Sheets Processed', $report['matrix']['sheets_processed']],
                ['Employees Processed', $report['matrix']['employees_processed']],
                ['Training Records Upserted', $report['matrix']['records_upserted']],
                ['Histories Seeded', $report['matrix']['histories_seeded']],
            ]
        );

        $this->info('Annual Expiry Forecast (2024-2030):');
        $forecastHeaders = ['Course', '2024 (CBM/BAT/AAS)', '2025', '2026', '2027', '2028', '2029', '2030'];
        $forecastRows = [];
        foreach ($report['annual_forecast']['courses'] as $name => $cData) {
            $row = [$name];
            foreach ($report['annual_forecast']['years'] as $yr) {
                $f = $cData['forecast'][$yr] ?? ['CBM' => 0, 'AIEC_BAT' => 0, 'AIEC' => 0, 'TOTAL' => 0];
                $row[] = "{$f['TOTAL']} ({$f['CBM']}/{$f['AIEC_BAT']}/{$f['AIEC']})";
            }
            $forecastRows[] = $row;
        }
        $this->table($forecastHeaders, $forecastRows);

        if (! empty($report['plan_2027'])) {
            $this->info('CBM 2027 Training Plan Recap (Sample 5 courses):');
            $planHeaders = ['Course', 'Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec', 'Total Plan', 'Target'];
            $planRows = [];
            foreach (array_slice($report['plan_2027'], 0, 5) as $p) {
                $row = [$p['course']];
                foreach ($p['monthly'] as $m => $val) {
                    $row[] = $val;
                }
                $row[] = $p['total_plan'];
                $row[] = $p['target'];
                $planRows[] = $row;
            }
            $this->table($planHeaders, $planRows);
        }

        $this->info('All operations completed successfully.');

        return self::SUCCESS;
    }
}

<?php

namespace App\Console\Commands;

use App\Services\Dashboard\DashboardSummarySyncService;
use Illuminate\Console\Command;

class SyncDashboardSummaries extends Command
{
    protected $signature = 'dashboard:sync-summaries';

    protected $description = 'Synchronize per-module summary snapshots used by the main Dashboard Hub';

    public function handle(DashboardSummarySyncService $syncService): int
    {
        $result = $syncService->syncAllModules();

        $this->info(sprintf(
            'Sinkronisasi %d ringkasan modul dashboard selesai dalam %d ms (%s).',
            $result['synced'],
            $result['duration_ms'],
            implode(', ', $result['modules'])
        ));

        return self::SUCCESS;
    }
}

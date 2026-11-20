<?php

namespace App\Console\Commands;

use App\Services\Acsc\AcscInspectionService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('acsc:sync-defect-status')]
#[Description('Samakan status defect AC Surveillance dengan CBM dan hitung ulang skor yang berubah')]
class SyncAcscDefectStatus extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(AcscInspectionService $inspectionService): int
    {
        $stats = $inspectionService->syncDefectStatuses();

        $this->info("Defect berubah status: {$stats['defects']}, inspeksi dihitung ulang: {$stats['inspections']}");

        return self::SUCCESS;
    }
}

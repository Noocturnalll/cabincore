<?php

namespace App\Console\Commands;

use App\Services\Ict\IctFindingMatcher;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('ict:match-findings')]
#[Description('Cocokkan temuan ICT PI dengan dokumen CML / NSRDI dari Daily Report')]
class MatchIctFindings extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(IctFindingMatcher $matcher): int
    {
        $stats = $matcher->run();

        $this->info("Cocok baru: {$stats['matched']}, diperbarui: {$stats['refreshed']}, mirip (petunjuk): {$stats['hinted']}");

        return self::SUCCESS;
    }
}

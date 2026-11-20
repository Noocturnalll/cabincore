<?php

namespace App\Livewire\Modules\IctFindingQaa;

use App\Livewire\Modules\IctFinding\Index as IctFindingIndex;

/**
 * Halaman ICT QAA: sama dengan ICT PI (import, pencocokan dokumen, export), tapi datanya terpisah.
 */
class Index extends IctFindingIndex
{
    protected string $category = 'QAA';

    protected string $pageLabel = 'ICT Findings (QAA)';

    protected string $pageTitle = 'Findings ICT QAA';
}

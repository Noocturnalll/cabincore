<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StandardDefectCode extends Model
{
    use HasFactory;

    public const SEVERITY_NORMAL = 'NORMAL';

    public const SEVERITY_URGENT = 'URGENT';

    public const SEVERITY_NO_GO = 'NO_GO';

    protected $table = 'standard_defect_codes';

    protected $fillable = [
        'code',
        'ata_chapter',
        'item_group',
        'defect_title',
        'severity',
        'suggested_action',
    ];
}

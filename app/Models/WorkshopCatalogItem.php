<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WorkshopCatalogItem extends Model
{
    use HasFactory;

    protected $table = 'workshop_catalog_items';

    protected $fillable = [
        'part_name',
        'part_number',
        'category',
        'ata_chapter',
        'standard_lead_time_days',
        'description',
    ];
}

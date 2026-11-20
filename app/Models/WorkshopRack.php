<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WorkshopRack extends Model
{
    use HasFactory;

    public const ZONE_INFLOW_STAGING = 'INFLOW_STAGING';

    public const ZONE_WORKSHOP_ACTIVE = 'WORKSHOP_ACTIVE';

    public const ZONE_READY_SERVICEABLE = 'READY_SERVICEABLE';

    public const ZONE_MAIN_WAREHOUSE = 'MAIN_WAREHOUSE';

    protected $table = 'workshop_racks';

    protected $fillable = [
        'rack_code',
        'rack_name',
        'station',
        'zone',
        'notes',
    ];
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AiecStationCapacity extends Model
{
    use HasFactory;

    protected $table = 'aiec_station_capacities';

    protected $fillable = [
        'station',
        'dci_capacity',
        'dce_capacity',
        'gc_capacity',
        'remarks',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'dci_capacity' => 'integer',
            'dce_capacity' => 'integer',
            'gc_capacity' => 'integer',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function totalDcieCapacity(): int
    {
        return (int) $this->dci_capacity + (int) $this->dce_capacity;
    }
}

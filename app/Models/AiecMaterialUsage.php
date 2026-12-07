<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiecMaterialUsage extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'usage_date' => 'date',
            'qty' => 'float',
        ];
    }

    public function material(): BelongsTo
    {
        return $this->belongsTo(AiecMaterial::class, 'aiec_material_id');
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiecDailyStockLog extends Model
{
    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'log_date' => 'date',
            'opening_qty' => 'float',
            'stock_in_qty' => 'float',
            'closing_qty' => 'float',
            'usage_qty' => 'float',
            'stock_in_at' => 'datetime',
            'closing_at' => 'datetime',
        ];
    }

    public function material(): BelongsTo
    {
        return $this->belongsTo(AiecMaterial::class, 'aiec_material_id');
    }

    public function stockInUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'stock_in_by');
    }

    public function closingUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closing_by');
    }
}

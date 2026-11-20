<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class AssetRequest extends Model
{
    use SoftDeletes;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'request_date' => 'datetime',
        ];
    }

    public function convertedAsset(): BelongsTo
    {
        return $this->belongsTo(Asset::class, 'converted_asset_id');
    }
}

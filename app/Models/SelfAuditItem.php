<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class SelfAuditItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'self_audit_id',
        'category_code',
        'category_name',
        'item_no',
        'detail_activity',
        'implementation',
        'remarks',
    ];

    public function selfAudit(): BelongsTo
    {
        return $this->belongsTo(SelfAudit::class, 'self_audit_id');
    }

    public function defect(): HasOne
    {
        return $this->hasOne(SelfAuditDefect::class, 'self_audit_item_id');
    }
}

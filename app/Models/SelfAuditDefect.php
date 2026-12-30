<?php

namespace App\Models;

use App\Support\DocNoNormalizer;
use App\Support\SelfAuditChecklistResponseParser;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SelfAuditDefect extends Model
{
    use HasFactory;

    protected $fillable = [
        'self_audit_id',
        'self_audit_item_id',
        'ict_finding_id',
        'no_finding',
        'category_code',
        'item_no',
        'checkpoint_title',
        'part_category',
        'defect_description',
        'severity',
        'photo_path',
        'closed_photo_path',
        'corrective_action',
        'closing_remarks',
        'status',
        'closed_at',
        'closed_by',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $model): void {
            if ($model->no_finding !== null) {
                $model->no_finding = DocNoNormalizer::normalize($model->no_finding);
            }
            if (SelfAuditChecklistResponseParser::isSerialized($model->defect_description)) {
                $refs = SelfAuditChecklistResponseParser::extractRefs($model->defect_description);
                if (trim((string) ($model->corrective_action ?? '')) === '' && $refs !== []) {
                    $model->corrective_action = 'Ref: '.implode(', ', $refs);
                }
                $model->defect_description = SelfAuditChecklistResponseParser::extractReadableDescription($model->defect_description);
            }
        });
    }

    public function getDefectDescriptionAttribute(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        if (SelfAuditChecklistResponseParser::isSerialized($value)) {
            return SelfAuditChecklistResponseParser::extractReadableDescription($value);
        }

        return $value;
    }

    protected function casts(): array
    {
        return [
            'closed_at' => 'datetime',
            'item_no' => 'integer',
        ];
    }

    /**
     * A finding counts as closed once either the defect or its linked ICT finding is Closed.
     */
    public function getIsClosedAttribute(): bool
    {
        return $this->status === 'Closed' || $this->ictFinding?->status === 'Closed';
    }

    public function selfAudit(): BelongsTo
    {
        return $this->belongsTo(SelfAudit::class, 'self_audit_id');
    }

    public function selfAuditItem(): BelongsTo
    {
        return $this->belongsTo(SelfAuditItem::class, 'self_audit_item_id');
    }

    public function ictFinding(): BelongsTo
    {
        return $this->belongsTo(IctFinding::class, 'ict_finding_id');
    }
}

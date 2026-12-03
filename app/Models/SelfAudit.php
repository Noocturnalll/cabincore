<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SelfAudit extends Model
{
    use HasFactory;

    public const TYPE_AIRCRAFT = 'aircraft';

    public const TYPE_ROOM = 'room';

    /** @var array<int, string> */
    public const AUDIT_TYPES = [self::TYPE_AIRCRAFT, self::TYPE_ROOM];

    protected $fillable = [
        'no_rec',
        'audit_type',
        'schedule_type',
        'objectivity',
        'insp_svr_no',
        'plan_date',
        'shift',
        'periode',
        'provider',
        'ac_reg',
        'room_name',
        'room_location',
        'station',
        'inspector_name',
        'inspector_id',
        'auditee_contact',
        'checklist_no',
        'total_sat',
        'total_un',
        'total_na',
        'total_np',
        'score',
        'total_published_findings',
        'status',
        'owner',
        'remarks',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'plan_date' => 'date',
            'score' => 'decimal:2',
            'total_sat' => 'integer',
            'total_un' => 'integer',
            'total_na' => 'integer',
            'total_np' => 'integer',
            'total_published_findings' => 'integer',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(SelfAuditItem::class, 'self_audit_id')->orderBy('category_code')->orderBy('item_no');
    }

    public function defects(): HasMany
    {
        return $this->hasMany(SelfAuditDefect::class, 'self_audit_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isRoomAudit(): bool
    {
        return ($this->audit_type ?? self::TYPE_AIRCRAFT) === self::TYPE_ROOM;
    }

    public function getAuditTargetLabelAttribute(): string
    {
        return $this->isRoomAudit()
            ? ($this->room_name ?: 'Room')
            : ($this->ac_reg ?: '-');
    }

    /**
     * Audit pass/fail label based on Score Rate.
     */
    public function getResultLabelAttribute(): string
    {
        return $this->score >= 90 ? 'SATISFIED' : 'UNSATISFIED';
    }

    /**
     * Compute category summary A - E dynamically from audit items or checklist defaults.
     * Room audits are form-based without checklist items, so they return an empty array.
     *
     * @return array<string, array{code: string, name: string, sat: int, un: int, na: int, np: int, total: int, passed: bool}>
     */
    public function getCategorySummaryAttribute(): array
    {
        if ($this->isRoomAudit()) {
            return [];
        }

        $items = $this->relationLoaded('items') ? $this->items : $this->items()->get();
        $categories = [
            'A' => 'A. GENERAL EXTERIOR AREA',
            'B' => 'B. COCKPIT AREA',
            'C' => 'C. GALLEY AREA',
            'D' => 'D. LAVATORY AREA',
            'E' => 'E. CABIN AREA',
        ];

        $summary = [];

        foreach ($categories as $code => $title) {
            $catItems = $items->where('category_code', $code);
            $sat = $catItems->where('implementation', 'SAT')->count();
            $un = $catItems->where('implementation', 'UN')->count();
            $na = $catItems->where('implementation', 'N/A')->count();
            $np = $catItems->where('implementation', 'NP')->count();

            $summary[$code] = [
                'code' => $code,
                'name' => $title,
                'sat' => $sat,
                'un' => $un,
                'na' => $na,
                'np' => $np,
                'total' => $catItems->count(),
                'passed' => $un === 0 && $sat > 0,
            ];
        }

        return $summary;
    }
}

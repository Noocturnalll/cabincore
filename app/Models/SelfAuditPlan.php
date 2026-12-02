<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SelfAuditPlan extends Model
{
    use HasFactory;

    public const DIVISIONS = ['CBM', 'PAINTING', 'AIEC', 'PI'];

    public const STATUS_PLANNED = 'Planned';

    public const STATUS_DONE = 'Done';

    public const STATUS_CANCELLED = 'Cancelled';

    protected $fillable = [
        'plan_date',
        'division',
        'aircraft_registration',
        'operator',
        'station',
        'assigned_inspector',
        'status',
        'self_audit_id',
        'notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'plan_date' => 'date',
        ];
    }

    public function selfAudit(): BelongsTo
    {
        return $this->belongsTo(SelfAudit::class, 'self_audit_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public static function normalizeRegistration(?string $registration): string
    {
        $raw = strtoupper(trim((string) $registration));
        if ($raw === '') {
            return '';
        }

        $clean = preg_replace('/\s+/', '', $raw) ?? $raw;
        if (! str_starts_with($clean, 'PK-') && preg_match('/^PK([A-Z0-9]{2,5})$/', $clean, $m)) {
            return 'PK-'.$m[1];
        }

        return $clean;
    }
}

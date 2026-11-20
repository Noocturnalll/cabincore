<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ToolPicAssignment extends Model
{
    use HasFactory;

    public const ROLE_KORHUB = 'KORHUB';

    public const ROLE_PIC = 'PIC';

    protected $table = 'tool_pic_assignments';

    protected $fillable = [
        'user_id',
        'role_type',
        'hub_name',
        'division',
        'airport_id',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function airport(): BelongsTo
    {
        return $this->belongsTo(Airport::class);
    }

    public function isKorhub(): bool
    {
        return $this->role_type === self::ROLE_KORHUB;
    }

    public function isPic(): bool
    {
        return $this->role_type === self::ROLE_PIC;
    }
}

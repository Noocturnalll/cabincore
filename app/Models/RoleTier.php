<?php

namespace App\Models;

use App\Services\Auth\RbacTierService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Permission\Models\Role;

class RoleTier extends Model
{
    public const SCOPE_ASSIGNED_STA = 'assigned_sta';

    public const SCOPE_CUSTOM_STAS = 'custom_stas';

    public const SCOPE_ALL = 'all';

    protected static function booted(): void
    {
        static::saved(static fn () => RbacTierService::flushCache());
        static::deleted(static fn () => RbacTierService::flushCache());
    }

    protected $fillable = [
        'role_id',
        'tier_level',
        'tier_name',
        'description',
        'is_view_only',
        'sta_scope_mode',
        'allowed_stations',
        'module_permissions',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'tier_level' => 'integer',
            'is_view_only' => 'boolean',
            'allowed_stations' => 'array',
            'module_permissions' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'role_id');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DashboardModuleSnapshot extends Model
{
    protected $fillable = [
        'module_key',
        'scope_hash',
        'scope_meta',
        'payload',
        'synced_at',
        'expires_at',
        'invalidated_at',
    ];

    protected function casts(): array
    {
        return [
            'scope_meta' => 'array',
            'payload' => 'array',
            'synced_at' => 'datetime',
            'expires_at' => 'datetime',
            'invalidated_at' => 'datetime',
        ];
    }
}

<?php

namespace App\Models;

use App\Support\ExpiryStatus;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class RegistryRecord extends Model
{
    use SoftDeletes;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'data' => 'array',
            'due_date' => 'date',
        ];
    }

    public function division(): BelongsTo
    {
        return $this->belongsTo(Division::class);
    }

    public function expiryStatus(): string
    {
        $cfg = config("registry.modules.{$this->module}");
        if (! $cfg || empty($cfg['due'])) {
            return ExpiryStatus::NONE;
        }

        return ExpiryStatus::for($this->due_date, (int) $cfg['yellow'], (int) $cfg['red']);
    }

    public function expiryTier(?CarbonInterface $today = null): string
    {
        $cfg = config("registry.modules.{$this->module}");
        if (! $cfg || empty($cfg['due'])) {
            return ExpiryStatus::TIER_NONE;
        }

        return ExpiryStatus::tier(
            $this->due_date,
            (int) ($cfg['early'] ?? 3),
            (int) ($cfg['yellow'] ?? 2),
            (int) ($cfg['red'] ?? 1),
            $today,
            treatNullAsMissing: $this->module === 'pas'
        );
    }
}

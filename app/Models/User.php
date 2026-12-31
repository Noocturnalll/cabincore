<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Helpers\RoleHelper;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['nik', 'name', 'division_id', 'position_id', 'station', 'aiec_aoc', 'korhub', 'sta_scope_mode', 'allowed_stations', 'work_sta_scope_mode', 'work_allowed_stations', 'attendance_all_shifts', 'supervisor_id', 'email', 'password', 'status', 'is_default_password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable, SoftDeletes;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'allowed_stations' => 'array',
            'work_allowed_stations' => 'array',
            'attendance_all_shifts' => 'boolean',
        ];
    }

    public function division(): BelongsTo
    {
        return $this->belongsTo(Division::class);
    }

    public function position(): BelongsTo
    {
        return $this->belongsTo(Position::class);
    }

    public function supervisor(): BelongsTo
    {
        return $this->belongsTo(self::class, 'supervisor_id');
    }

    public function subordinates(): HasMany
    {
        return $this->hasMany(self::class, 'supervisor_id');
    }

    /**
     * Normalize CGK AIEC AOC scope (JT, ID, IU) or return null when unrestricted.
     */
    public function normalizedAiecAoc(): ?string
    {
        $aoc = strtoupper(trim((string) ($this->aiec_aoc ?? '')));

        return in_array($aoc, RoleHelper::AIEC_CGK_AOCS, true) ? $aoc : null;
    }

    /**
     * Resolve effective Korhub assignment from direct field, Korhub role, supervisor chain, or station.
     */
    public function resolvedKorhub(): ?string
    {
        $direct = trim((string) ($this->korhub ?? ''));
        if ($direct !== '') {
            return $direct;
        }

        $roleKorhub = collect($this->getRoleNames())
            ->first(static fn (string $role): bool => in_array($role, RoleHelper::KORHUB_ROLES, true));
        if (is_string($roleKorhub) && $roleKorhub !== '') {
            return $roleKorhub;
        }

        $current = $this;
        for ($depth = 0; $depth < 2; $depth++) {
            $sup = $current->supervisor;
            if (! $sup) {
                break;
            }
            $supDirect = trim((string) ($sup->korhub ?? ''));
            if ($supDirect !== '') {
                return $supDirect;
            }
            $supRole = collect($sup->getRoleNames())
                ->first(static fn (string $role): bool => in_array($role, RoleHelper::KORHUB_ROLES, true));
            if (is_string($supRole) && $supRole !== '') {
                return $supRole;
            }
            $current = $sup;
        }

        if (! empty($this->station)) {
            return CbmStation::korhubForStation($this->station);
        }

        return null;
    }
}

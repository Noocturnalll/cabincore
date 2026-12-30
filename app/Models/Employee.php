<?php

namespace App\Models;

use App\Support\ExpiryStatus;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Employee extends Model
{
    use SoftDeletes;

    /** @var array<int, string> */
    public const AIEC_CGK_AOCS = ['JT', 'ID', 'IU', 'DCE'];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'join_date' => 'date',
            'resign_date' => 'date',
            'contract_start' => 'date',
            'contract_end' => 'date',
            'passport_expiry' => 'date',
            'id_card_expiry' => 'date',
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

    public function trainings(): HasMany
    {
        return $this->hasMany(EmployeeTraining::class, 'employee_nik', 'nik');
    }

    public function trainingHistories(): HasMany
    {
        return $this->hasMany(EmployeeTrainingHistory::class, 'employee_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query
            ->whereNull('resign_date')
            ->where(function (Builder $q): void {
                $q->whereNull('status')
                    ->orWhereRaw("LOWER(TRIM(status)) NOT IN ('resign', 'nonaktif')");
            });
    }

    public function scopeSeparated(Builder $query): Builder
    {
        return $query->where(function (Builder $q): void {
            $q->whereNotNull('resign_date')
                ->orWhereRaw("LOWER(TRIM(COALESCE(status, ''))) IN ('resign', 'nonaktif')");
        });
    }

    public function resolvedCompany(): ?string
    {
        return TrainingCourse::normalizeCompanyCode($this->company ?: $this->directorate);
    }

    /** Permanent staff (PKWTT) have no contract end date to watch. */
    public function contractStatus(): string
    {
        if ($this->contract_type === 'PKWTT') {
            return ExpiryStatus::NONE;
        }

        return ExpiryStatus::for($this->contract_end, config('hr.contract.yellow'), config('hr.contract.red'));
    }

    public function passportStatus(): string
    {
        return ExpiryStatus::for($this->passport_expiry, config('hr.passport.yellow'), config('hr.passport.red'));
    }

    public function idCardStatus(): string
    {
        return ExpiryStatus::for($this->id_card_expiry, config('hr.id_card.yellow'), config('hr.id_card.red'));
    }

    public function contractTier(?CarbonInterface $today = null): string
    {
        if ($this->contract_type === 'PKWTT') {
            return ExpiryStatus::TIER_NONE;
        }

        return ExpiryStatus::tier(
            $this->contract_end,
            (int) config('hr.contract.early', 3),
            (int) config('hr.contract.yellow', 2),
            (int) config('hr.contract.red', 1),
            $today,
            treatNullAsMissing: true
        );
    }

    public function idCardTier(?CarbonInterface $today = null): string
    {
        return ExpiryStatus::tier(
            $this->id_card_expiry,
            (int) config('hr.id_card.early', 3),
            (int) config('hr.id_card.yellow', 2),
            (int) config('hr.id_card.red', 1),
            $today,
            treatNullAsMissing: true
        );
    }

    public function passportTier(?CarbonInterface $today = null): string
    {
        return ExpiryStatus::tier(
            $this->passport_expiry,
            (int) config('hr.passport.early', 6),
            (int) config('hr.passport.yellow', 6),
            (int) config('hr.passport.red', 3),
            $today,
            treatNullAsMissing: false
        );
    }

    /**
     * Computes composite urgency across the 4 mandatory domains:
     * PAS Bandara, Contract, ID Card, and Training (optional Passport as extra).
     * Pure computation using pre-loaded domain states (no implicit N+1 queries).
     *
     * @return array{
     *   tier: string,
     *   meta: array<string, mixed>,
     *   score: int,
     *   soonest_days: ?int,
     *   urgent_domains: int
     * }
     */
    public function overallAttentionMeta(
        ?CarbonInterface $pasDueDate = null,
        ?CarbonInterface $nearestTrainingExpiry = null,
        ?CarbonInterface $today = null,
        ?CarbonInterface $assessmentDueDate = null
    ): array {
        $ref = ($today ?? now())->copy()->startOfDay();

        $pasTier = ExpiryStatus::tier(
            $pasDueDate,
            (int) config('registry.modules.pas.early', 3),
            (int) config('registry.modules.pas.yellow', 2),
            (int) config('registry.modules.pas.red', 1),
            $ref,
            treatNullAsMissing: false
        );

        $contractTier = $this->contractTier($ref);
        $idCardTier = $this->idCardTier($ref);
        $trainingTier = ExpiryStatus::tier(
            $nearestTrainingExpiry,
            (int) config('hr.training.early', 3),
            (int) config('hr.training.yellow', 2),
            (int) config('hr.training.red', 1),
            $ref,
            treatNullAsMissing: false
        );
        $assessmentTier = ExpiryStatus::tier(
            $assessmentDueDate,
            (int) config('hr.assessment.early', 3),
            (int) config('hr.assessment.yellow', 2),
            (int) config('hr.assessment.red', 1),
            $ref,
            treatNullAsMissing: false
        );

        $tiers = [
            ['tier' => $pasTier, 'date' => $pasDueDate],
            ['tier' => $contractTier, 'date' => $this->contract_type === 'PKWTT' ? null : $this->contract_end],
            ['tier' => $idCardTier, 'date' => $this->id_card_expiry],
            ['tier' => $trainingTier, 'date' => $nearestTrainingExpiry],
            ['tier' => $assessmentTier, 'date' => $assessmentDueDate],
        ];

        $worstTier = ExpiryStatus::TIER_SAFE;
        $maxWeight = -1;
        $urgentDomains = 0;
        $soonestDays = null;

        foreach ($tiers as $entry) {
            $t = $entry['tier'];
            $w = ExpiryStatus::tierWeight($t);

            if (ExpiryStatus::isUrgentTier($t)) {
                $urgentDomains++;
            }

            if ($entry['date'] !== null) {
                $days = ExpiryStatus::daysRemaining($entry['date'], $ref);
                if ($soonestDays === null || ($days !== null && $days < $soonestDays)) {
                    $soonestDays = $days;
                }
            }

            if ($w > $maxWeight) {
                $maxWeight = $w;
                $worstTier = $t;
            }
        }

        // Tie-breaker bonus when multiple urgent domains stack simultaneously
        $compositeScore = max(0, $maxWeight) + max(0, ($urgentDomains - 1) * 3);

        return [
            'tier' => $worstTier,
            'meta' => ExpiryStatus::tierMeta($worstTier, $soonestDays),
            'score' => $compositeScore,
            'soonest_days' => $soonestDays,
            'urgent_domains' => $urgentDomains,
        ];
    }

    public function isResigned(): bool
    {
        $st = strtolower(trim((string) $this->status));

        return $st === 'resign' || $this->resign_date !== null;
    }

    public function isSeparated(): bool
    {
        $st = strtolower(trim((string) $this->status));

        return in_array($st, ['resign', 'nonaktif'], true) || $this->resign_date !== null;
    }

    public function isSeparatedOn(string $dateStr): bool
    {
        $statusLower = strtolower(trim((string) ($this->status ?? '')));
        $isSepStatus = in_array($statusLower, ['resign', 'nonaktif'], true);
        if (! $isSepStatus && $this->resign_date === null) {
            return false;
        }
        if ($this->resign_date === null) {
            return true;
        }

        return substr($dateStr, 0, 10) >= $this->resign_date->toDateString();
    }

    public static function canonicalTeamFor(?string $divisionName, ?string $jobTitle = null): ?string
    {
        $div = strtoupper(trim((string) $divisionName));
        $pos = strtoupper(trim((string) $jobTitle));

        if ($div !== '') {
            if (in_array($div, ['AIEC', 'AIC'], true)) {
                return 'AIEC';
            }
            if (str_contains($div, 'PAINT')) {
                return 'PAINTING';
            }
            if ($div === 'SUPPORTING') {
                return 'SUPPORTING';
            }
            if ($div === 'FINISHING') {
                return 'FINISHING';
            }
            if (str_contains($div, 'IRREG')) {
                return 'IRREG';
            }
            if (in_array($div, ['CABIN', 'CBM'], true)) {
                if ($pos !== '' && (str_contains($pos, 'SURVEYOR') || str_contains($pos, '( PI )') || preg_match('/\bPI\b/', $pos) === 1)) {
                    return 'PI';
                }
                if ($pos !== '' && str_contains($pos, 'IRREG')) {
                    return 'IRREG';
                }
                if ($pos !== '' && (str_contains($pos, 'ON-DUTY') || preg_match('/\bCOD\b/', $pos) === 1)) {
                    return 'COD';
                }

                return 'CBM';
            }
        }

        if ($pos !== '') {
            return match (true) {
                str_contains($pos, 'AIRCRAFT CLEANING'), str_contains($pos, 'AIEC') => 'AIEC',
                str_contains($pos, 'PAINTING') => 'PAINTING',
                str_contains($pos, 'SURVEYOR'), str_contains($pos, '( PI )'), preg_match('/\bPI\b/', $pos) === 1 => 'PI',
                str_contains($pos, 'IRREG') => 'IRREG',
                str_contains($pos, 'ON-DUTY'), preg_match('/\bCOD\b/', $pos) === 1 => 'COD',
                str_contains($pos, 'SUPPORTING') => 'SUPPORTING',
                str_contains($pos, 'CBM'), str_contains($pos, 'CABIN') => 'CBM',
                default => null,
            };
        }

        return null;
    }

    public function canonicalTeam(): ?string
    {
        $divisionName = $this->relationLoaded('division')
            ? $this->division?->name
            : $this->division()->value('name');
        $positionName = $this->relationLoaded('position')
            ? $this->position?->name
            : null;

        return self::canonicalTeamFor($divisionName, $positionName ?: $this->job_title);
    }

    public static function canonicalUnitFor(?string $divisionName, ?string $fallbackTeam = null): string
    {
        $div = strtoupper(trim((string) $divisionName));
        if ($div !== '') {
            if (in_array($div, ['AIEC', 'AIC'], true)) {
                return 'aiec';
            }
            if (str_contains($div, 'PAINT')) {
                return 'painting';
            }
            if (in_array($div, ['CABIN', 'CBM', 'SUPPORTING', 'FINISHING', 'TEAM IRREG', 'IRREG', 'PI', 'COD'], true)) {
                return 'cbm';
            }
        }

        $team = strtoupper(trim((string) $fallbackTeam));
        if (in_array($team, ['AIEC', 'AIC'], true)) {
            return 'aiec';
        }
        if (str_contains($team, 'PAINT')) {
            return 'painting';
        }

        return 'cbm';
    }

    public static function isAiecCgk(?string $station, ?string $divisionName): bool
    {
        $sta = strtoupper(trim((string) $station));
        $div = strtoupper(trim((string) $divisionName));

        return $sta === 'CGK' && in_array($div, ['AIEC', 'AIC'], true);
    }

    public static function normalizeAiecCgkAoc(?string $raw, ?string $station, ?string $divisionName): ?string
    {
        if (! self::isAiecCgk($station, $divisionName)) {
            return null;
        }

        $value = strtoupper(trim((string) $raw));
        if ($value === '') {
            return null;
        }

        return match ($value) {
            'JT', 'LION', 'LION AIR' => 'JT',
            'ID', 'BATIK', 'BATIK AIR' => 'ID',
            'IU', 'SUPER AIR JET', 'SUPERAIRJET', 'SAJ' => 'IU',
            'DCE' => 'DCE',
            default => null,
        };
    }

    public function isAiecCgkProfile(): bool
    {
        $divisionName = $this->relationLoaded('division')
            ? $this->division?->name
            : $this->division()->value('name');

        return self::isAiecCgk($this->station, $divisionName);
    }
}

<?php

namespace App\Models;

use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TrainingCourse extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_mandatory' => 'boolean',
            'is_recurrent' => 'boolean',
            'is_active' => 'boolean',
            'validity_months' => 'integer',
            'aas_validity_months' => 'integer',
            'renewal_lead_months' => 'integer',
            'typical_duration_days' => 'integer',
            'typical_cadence_months' => 'integer',
            'default_batch_capacity' => 'integer',
            'max_concurrent_per_station' => 'integer',
            'min_station_active_pct' => 'integer',
            'incompatible_course_codes' => 'array',
        ];
    }

    public function employeeTrainings(): HasMany
    {
        return $this->hasMany(EmployeeTraining::class, 'training_course_id');
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(TrainingSession::class, 'training_course_id');
    }

    public static function normalizeCompanyCode(?string $raw): ?string
    {
        $val = strtoupper(trim((string) $raw));
        if ($val === '' || $val === '-') {
            return null;
        }
        if ($val === 'BAT' || str_contains($val, 'BATAM AERO')) {
            return 'BAT';
        }
        if (in_array($val, ['AAS', 'AIEC'], true) || str_contains($val, 'ANGKASA AVIATION')) {
            return 'AAS';
        }

        return $val;
    }

    public static function isHfOrSmsName(?string $courseName): bool
    {
        $upper = strtoupper(trim((string) $courseName));
        if ($upper === '') {
            return false;
        }

        return str_contains($upper, 'HUMAN FACTOR')
            || (str_contains($upper, 'SAFETY MANAGEMENT') && ! str_contains($upper, 'FIRE'));
    }

    public static function isDgOrRampSafety(?string $courseName): bool
    {
        $upper = strtoupper(trim((string) $courseName));
        if ($upper === '') {
            return false;
        }

        return str_contains($upper, 'DANGEROUS GOODS')
            || str_contains($upper, 'RAMP SAFE')
            || str_contains($upper, 'RAMP SAFET')
            || preg_match('/\b(DG|RSA)\b/', $upper) === 1;
    }

    public static function isAvsec(?string $courseName): bool
    {
        $upper = strtoupper(trim((string) $courseName));
        if ($upper === '') {
            return false;
        }

        return str_contains($upper, 'AVSEC')
            || str_contains($upper, 'AVIATION SECURITY');
    }

    public static function isDst(?string $courseName): bool
    {
        $upper = strtoupper(trim((string) $courseName));
        if ($upper === '') {
            return false;
        }

        return str_contains($upper, 'DUTY SCURITY')
            || str_contains($upper, 'DUTY SECURITY')
            || str_contains($upper, 'DAILY SECURITY')
            || preg_match('/\bDST\b/', $upper) === 1;
    }

    public static function isBatEmployeeExemptFromDst(string $nik): bool
    {
        $cleanNik = strtoupper(trim($nik));
        if ($cleanNik === '') {
            return false;
        }

        $emp = Employee::whereRaw('UPPER(TRIM(nik)) = ?', [$cleanNik])->first();
        if ($emp && $emp->resolvedCompany() !== 'BAT') {
            return false;
        }

        return EmployeeTraining::query()
            ->whereRaw('UPPER(TRIM(employee_nik)) = ?', [$cleanNik])
            ->where(function ($q) {
                $q->whereRaw("UPPER(course_name) LIKE '%AVSEC%'")
                    ->orWhereRaw("UPPER(course_name) LIKE '%AVIATION SECURITY%'");
            })
            ->where(function ($q) {
                $q->whereNotNull('course_date')
                    ->orWhereNotNull('last_recurrent_date');
            })
            ->exists();
    }

    public static function defaultValidityForName(?string $courseName, ?string $company = null): ?int
    {
        $comp = self::normalizeCompanyCode($company);
        $upper = strtoupper(trim((string) $courseName));

        if ($comp === 'BAT') {
            // BAT: DG dan Ramp Safety tidak ada expirednya
            if (self::isDgOrRampSafety($upper)) {
                return null;
            }
            if (self::isHfOrSmsName($upper)) {
                return 24;
            }
            if (self::isDst($upper)) {
                return 24;
            }

            return 24;
        }

        if ($comp === 'AAS') {
            // AAS: HF & SMS itu 3 tahun, semua initial mandatory wajib recurrent (2 tahun)
            if (self::isHfOrSmsName($upper)) {
                return 36;
            }

            return 24;
        }

        if (self::isDgOrRampSafety($upper)) {
            return null;
        }

        if (self::isHfOrSmsName($upper)) {
            return 24;
        }

        return 24;
    }

    public function validityMonthsForCompany(?string $company = null): ?int
    {
        $comp = self::normalizeCompanyCode($company);
        $upper = strtoupper(trim((string) $this->name));

        if ($comp === 'BAT') {
            // untuk BAT training DG dan ramp safety tidak ada expirednya
            if (self::isDgOrRampSafety($upper)) {
                return null;
            }

            // jikda di daftarkan DST maka wajib recurent karna masuk nya ke initial (2 tahun)
            if (self::isDst($upper)) {
                return 24;
            }

            // BAT kebanyakan training masa expirednya 2 tahun
            if ($this->validity_months !== null) {
                return (int) $this->validity_months;
            }

            return 24;
        }

        if ($comp === 'AAS') {
            // untuk yang company AAS semua initial mandatory wajib recurent HF sms itu 3 tahun
            if (self::isHfOrSmsName($upper)) {
                return 36;
            }

            if ($this->aas_validity_months !== null) {
                return (int) $this->aas_validity_months;
            }

            if ($this->validity_months !== null) {
                return (int) $this->validity_months;
            }

            // AAS initial mandatory wajib recurrent
            return 24;
        }

        if (self::isDgOrRampSafety($upper)) {
            return null;
        }

        return $this->validity_months !== null ? (int) $this->validity_months : 24;
    }

    public function computeExpiryDate(CarbonInterface|string $referenceDate, ?string $company = null): ?Carbon
    {
        $months = $this->validityMonthsForCompany($company);
        if (! $months || $months <= 0) {
            return null;
        }

        return Carbon::parse($referenceDate)->copy()->addMonthsNoOverflow($months);
    }

    public function validitySummaryLabel(): string
    {
        $upper = strtoupper(trim((string) $this->name));

        if (self::isDgOrRampSafety($upper)) {
            return 'BAT Permanent (No Exp) · AAS 24 Mo';
        }

        if (self::isHfOrSmsName($upper)) {
            return 'BAT 24 Mo · AAS 36 Mo (Lead 3m)';
        }

        if (self::isDst($upper)) {
            return 'BAT 24 Mo (Exempt if AVSEC) · AAS 24 Mo';
        }

        if (! $this->is_recurrent && ! $this->validity_months) {
            return 'One-Time / Permanent';
        }

        $bat = $this->validity_months ? "{$this->validity_months} Mo" : '24 Mo';
        if ($this->aas_validity_months !== null && $this->aas_validity_months !== $this->validity_months) {
            return "BAT {$bat} · AAS {$this->aas_validity_months} Mo (Lead {$this->renewal_lead_months}m)";
        }

        return "Recurrent · {$bat} (Lead {$this->renewal_lead_months}m)";
    }
}

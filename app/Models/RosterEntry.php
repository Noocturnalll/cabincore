<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RosterEntry extends Model
{
    public const CATEGORY_WORKING = 'WORKING';

    public const CATEGORY_TRAINING = 'TRAINING';

    public const CATEGORY_SPD = 'SPD';

    public const CATEGORY_ASSESSMENT = 'ASSESSMENT';

    public const CATEGORY_OFF = 'OFF';

    public const CATEGORY_CUTI = 'CUTI';

    public const CATEGORY_SAKIT = 'SAKIT';

    /** @var array<int, string> */
    public const CATEGORIES = [
        self::CATEGORY_WORKING,
        self::CATEGORY_TRAINING,
        self::CATEGORY_SPD,
        self::CATEGORY_ASSESSMENT,
        self::CATEGORY_OFF,
        self::CATEGORY_CUTI,
        self::CATEGORY_SAKIT,
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return ['work_date' => 'date:Y-m-d'];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_id', 'nik');
    }

    public function scheduleCategory(?string $label = null): string
    {
        return self::categoryFor($this->shift, $this->shift_code, $label);
    }

    public static function categoryFor(?string $shift, ?string $shiftCode, ?string $label = null): string
    {
        if ($shift !== null && trim($shift) !== '') {
            return self::CATEGORY_WORKING;
        }

        $code = strtoupper(trim((string) $shiftCode));
        $lbl = strtoupper(trim((string) $label));

        if (
            $code === 'P00'
            || $code === 'TR'
            || str_starts_with($code, 'TRN')
            || str_starts_with($code, 'TR_')
            || str_starts_with($code, 'TR-')
            || str_contains($code, 'TRAIN')
            || str_contains($lbl, 'TRAIN')
        ) {
            return self::CATEGORY_TRAINING;
        }

        if (str_starts_with($code, 'SPD') || str_contains($lbl, 'SPD') || str_contains($lbl, 'DINAS')) {
            return self::CATEGORY_SPD;
        }

        if (str_starts_with($code, 'ASM') || str_contains($code, 'ASSES') || str_contains($lbl, 'ASSES')) {
            return self::CATEGORY_ASSESSMENT;
        }

        if (in_array($code, ['C', 'CT', 'CUTI', 'AL', 'LEAVE'], true) || str_contains($lbl, 'CUTI') || str_contains($lbl, 'LEAVE')) {
            return self::CATEGORY_CUTI;
        }

        if (in_array($code, ['S', 'SK', 'SKT', 'SAKIT', 'SICK'], true) || str_contains($lbl, 'SAKIT') || str_contains($lbl, 'SICK')) {
            return self::CATEGORY_SAKIT;
        }

        return self::CATEGORY_OFF;
    }
}

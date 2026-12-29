<?php

namespace App\Models;

use App\Services\Master\MasterSettings;
use App\Support\DocNoNormalizer;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PnInvestigation extends Model
{
    use HasFactory;

    protected $fillable = [
        'ticket_no',
        'request_date',
        'nsrdi_log_id',
        'nsrdi_number',
        'aircraft_registration',
        'aoc',
        'ac_type',
        'station',
        'issue_type',
        'reported_pn',
        'defect_description',
        'photo_path',
        'requested_by',
        'requester_id',
        'valid_pn',
        'part_name',
        'ipc_ref',
        'cmm_ref',
        'amm_ref',
        'alternate_pn',
        'investigation_remarks',
        'investigated_by',
        'investigator_id',
        'answered_at',
        'status',
        'store_status',
    ];

    public const STATUS_OPEN = 'Open';

    public const STATUS_IN_PROGRESS = 'In Progress';

    public const STATUS_SOLVED = 'Solved';

    public const ISSUE_MISSING_EMRO_PN = 'Missing P/N on EMRO';

    public const ISSUE_NOT_IN_EMRO_INVENTORY = 'P/N Not in EMRO Inventory Query';

    public const ISSUE_PN_MISMATCH = 'P/N Mismatch with Required Part';

    public const ISSUE_NSRDI_INVESTIGATE = 'NSRDI Status Investigate';

    public const ISSUE_ALTERNATIVE_PN = 'Alternative / Interchangeable P/N Validation';

    /**
     * @return array<string, string>
     */
    public static function getIssueTypes(): array
    {
        $labels = app(MasterSettings::class)->labels('pn_issue_category');
        if ($labels !== []) {
            $map = [];
            foreach ($labels as $label) {
                $map[$label] = $label;
            }

            return $map;
        }

        return [
            self::ISSUE_MISSING_EMRO_PN => 'Defect NSRDI di EMRO tidak ada P/N (Missing P/N on EMRO)',
            self::ISSUE_NOT_IN_EMRO_INVENTORY => 'P/N tidak tersedia di Inventory Query EMRO',
            self::ISSUE_PN_MISMATCH => 'P/N berbeda dengan barang yang dibutuhkan (P/N Mismatch)',
            self::ISSUE_NSRDI_INVESTIGATE => 'NSRDI dengan status Investigate di sistem',
            self::ISSUE_ALTERNATIVE_PN => 'Barang P/N berbeda tapi dapat digunakan (Alternative P/N)',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $model): void {
            if ($model->nsrdi_number !== null) {
                $model->nsrdi_number = DocNoNormalizer::normalize($model->nsrdi_number);
            }
        });
    }

    protected function casts(): array
    {
        return [
            'request_date' => 'date',
            'answered_at' => 'datetime',
        ];
    }

    public function nsrdiLog(): BelongsTo
    {
        return $this->belongsTo(NsrdiLog::class, 'nsrdi_log_id');
    }
}

<?php

namespace App\Models;

use App\Support\DocNoNormalizer;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class SpecialistProject extends Model
{
    use HasFactory;

    // Categories
    public const CAT_INCOMING = 'INCOMING_REPAIR';

    public const CAT_REPAIR = 'WORKSHOP_REPAIR';

    public const CAT_ROBBING = 'ROBBING';

    public const CAT_READY = 'READY_STOCK';

    // Statuses
    public const STATUS_QUEUED = 'Queued';

    public const STATUS_IN_PROGRESS = 'In Progress';

    public const STATUS_AWAITING_PARTS = 'Awaiting Parts';

    public const STATUS_QC_INSPECTION = 'QC Inspection';

    public const STATUS_COMPLETED = 'Completed';

    public const STATUS_INSTALLED = 'Installed';

    // Conditions
    public const COND_UNSERVICEABLE = 'UNSERVICEABLE';

    public const COND_IN_REPAIR = 'IN_REPAIR';

    public const COND_SERVICEABLE = 'SERVICEABLE';

    public const COND_INSTALLED = 'INSTALLED';

    // Priorities
    public const PRIORITY_NORMAL = 'NORMAL';

    public const PRIORITY_URGENT = 'URGENT';

    public const PRIORITY_AOG = 'AOG';

    // Repair Order (RO) portal lifecycle stages (non-eMRO internal tracking)
    public const RO_US_TAGGED = 'US_TAGGED';

    public const RO_ISSUED = 'RO_ISSUED';

    public const RO_INSPECTION = 'INSPECTION';

    public const RO_IN_REPAIR = 'IN_REPAIR';

    public const RO_QC_RELEASE = 'QC_RELEASE';

    public const RO_CLOSED = 'CLOSED';

    public const RO_BER_SCRAP = 'BER_SCRAP';

    /** @var array<int, string> */
    public const STORAGE_ZONES = [
        'Quarantine U/S Rack',
        'Workshop Inflow Staging',
        'Active Repair Bench',
        'Waiting Material Rack',
        'Serviceable Ready Rack',
        'BER / Scrap Cage',
    ];

    /** @var array<int, string> */
    public const REMOVAL_REASONS = [
        'Defect / Unserviceable',
        'CML / NSRDI Finding',
        'Scheduled Removal',
        'AOG Replacement',
        'Robbing Donor',
    ];

    protected $table = 'specialist_projects';

    protected $fillable = [
        'code',
        'wo_number',
        'ro_number',
        'ims_repair_code',
        'ro_stage',
        'us_tag_number',
        'has_physical_label',
        'title',
        'part_name',
        'part_number',
        'serial_number',
        'quantity',
        'reg',
        'donor_reg',
        'recipient_reg',
        'type',
        'category',
        'station',
        'rack_location',
        'storage_zone',
        'asset_id',
        'start_date',
        'removed_date',
        'removal_reason',
        'source_doc_ref',
        'target_date',
        'completed_at',
        'progress',
        'lead',
        'handed_over_by',
        'received_by',
        'qc_inspector',
        'release_cert_no',
        'last_daily_check_at',
        'last_daily_check_by',
        'last_daily_check_status',
        'created_by',
        'status',
        'condition',
        'priority',
        'description',
        'damage_description',
        'repair_action',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $project): void {
            if ($project->wo_number !== null) {
                $project->wo_number = DocNoNormalizer::normalize($project->wo_number);
            }
            if ($project->source_doc_ref !== null) {
                $project->source_doc_ref = DocNoNormalizer::normalize($project->source_doc_ref);
            }
        });

        static::creating(function (self $project): void {
            if (empty($project->ro_number) && $project->category !== self::CAT_ROBBING) {
                $project->ro_number = self::generateRoNumber();
            }

            if (empty($project->us_tag_number) && $project->condition === self::COND_UNSERVICEABLE) {
                $project->us_tag_number = self::generateUsTagNumber();
            }
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'removed_date' => 'date',
            'target_date' => 'date',
            'completed_at' => 'datetime',
            'last_daily_check_at' => 'datetime',
            'has_physical_label' => 'boolean',
            'progress' => 'integer',
            'quantity' => 'integer',
        ];
    }

    public function dailyChecks(): HasMany
    {
        return $this->hasMany(SpecialistUsDailyCheck::class, 'specialist_project_id');
    }

    public function latestDailyCheck(): HasOne
    {
        return $this->hasOne(SpecialistUsDailyCheck::class, 'specialist_project_id')->latestOfMany('check_date');
    }

    public static function generateRoNumber(): string
    {
        $prefix = 'RO-CBM-'.now()->format('Ym').'-';
        $seq = ((int) self::query()->where('ro_number', 'like', $prefix.'%')->count()) + 1;

        do {
            $candidate = $prefix.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
            $seq++;
        } while (self::query()->where('ro_number', $candidate)->exists());

        return $candidate;
    }

    public static function generateUsTagNumber(): string
    {
        $prefix = 'US-CBM-'.now()->format('Ymd').'-';
        $seq = ((int) self::query()->where('us_tag_number', 'like', $prefix.'%')->count()) + 1;

        do {
            $candidate = $prefix.str_pad((string) $seq, 3, '0', STR_PAD_LEFT);
            $seq++;
        } while (self::query()->where('us_tag_number', $candidate)->exists());

        return $candidate;
    }

    public static function generateReleaseCertNo(): string
    {
        $prefix = 'SRV-CBM-'.now()->format('Ym').'-';
        $seq = ((int) self::query()->where('release_cert_no', 'like', $prefix.'%')->count()) + 1;

        do {
            $candidate = $prefix.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
            $seq++;
        } while (self::query()->where('release_cert_no', $candidate)->exists());

        return $candidate;
    }

    public function roStageLabel(): string
    {
        return match ($this->ro_stage) {
            self::RO_US_TAGGED => 'U/S Tagged',
            self::RO_ISSUED => 'RO Issued',
            self::RO_INSPECTION => 'Inspection',
            self::RO_IN_REPAIR => 'In Repair',
            self::RO_QC_RELEASE => 'QC Release',
            self::RO_CLOSED => 'RO Closed',
            self::RO_BER_SCRAP => 'BER / Scrap',
            default => (string) ($this->ro_stage ?: 'RO Issued'),
        };
    }

    /**
     * @return array{label: string, style: string}
     */
    public function dailyCheckBadge(): array
    {
        return match ($this->last_daily_check_status) {
            SpecialistUsDailyCheck::STATUS_OK_TAGGED => [
                'label' => 'OK & Berlabel',
                'style' => 'background: var(--cbm-status-success-bg); color: var(--cbm-status-success-text); border: 1px solid var(--cbm-card-border);',
            ],
            SpecialistUsDailyCheck::STATUS_MISSING_LABEL => [
                'label' => 'Tanpa Label',
                'style' => 'background: var(--cbm-status-danger-bg); color: var(--cbm-status-danger-text); border: 1px solid var(--cbm-card-border); font-weight: 800;',
            ],
            SpecialistUsDailyCheck::STATUS_MISPLACED => [
                'label' => 'Salah Rak',
                'style' => 'background: var(--cbm-status-warning-bg); color: var(--cbm-status-warning-text); border: 1px solid var(--cbm-card-border); font-weight: 800;',
            ],
            SpecialistUsDailyCheck::STATUS_MISSING_PART => [
                'label' => 'Part Hilang',
                'style' => 'background: var(--cbm-status-danger-bg); color: var(--cbm-status-danger-text); border: 1px solid var(--cbm-status-danger); font-weight: 800;',
            ],
            default => [
                'label' => 'Belum Dicek',
                'style' => 'background: var(--cbm-status-neutral-bg); color: var(--cbm-status-neutral-text); border: 1px solid var(--cbm-card-border);',
            ],
        };
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class, 'asset_id');
    }

    public function donorAircraft(): BelongsTo
    {
        return $this->belongsTo(Aircraft::class, 'donor_reg', 'registration');
    }

    public function recipientAircraft(): BelongsTo
    {
        return $this->belongsTo(Aircraft::class, 'recipient_reg', 'registration');
    }

    public function categoryLabel(): string
    {
        return match ($this->category) {
            self::CAT_INCOMING => 'Barang Masuk (Antrean)',
            self::CAT_REPAIR => 'Sedang di-Repair',
            self::CAT_ROBBING => 'Project Robbing (Kanibal)',
            self::CAT_READY => 'Hasil Produksi (Ready)',
            default => $this->category,
        };
    }

    public function priorityBadge(): array
    {
        return match ($this->priority) {
            self::PRIORITY_AOG => [
                'label' => 'AOG (High Priority)',
                'style' => 'background: var(--cbm-status-danger-bg); color: var(--cbm-status-danger-text); border: 1px solid var(--cbm-card-border); font-weight: 800;',
            ],
            self::PRIORITY_URGENT => [
                'label' => 'Urgent',
                'style' => 'background: var(--cbm-status-warning-bg); color: var(--cbm-status-warning-text); border: 1px solid var(--cbm-card-border); font-weight: 700;',
            ],
            default => [
                'label' => 'Normal',
                'style' => 'background: var(--cbm-status-neutral-bg); color: var(--cbm-status-neutral-text); border: 1px solid var(--cbm-card-border);',
            ],
        };
    }

    public function conditionBadge(): array
    {
        return match ($this->condition) {
            self::COND_SERVICEABLE => [
                'label' => 'Serviceable (Siap Pakai)',
                'style' => 'background: var(--cbm-status-success-bg); color: var(--cbm-status-success-text); border: 1px solid var(--cbm-card-border); font-weight: 700;',
            ],
            self::COND_IN_REPAIR => [
                'label' => 'Sedang Perbaikan',
                'style' => 'background: var(--cbm-status-info-bg); color: var(--cbm-status-info-text); border: 1px solid var(--cbm-card-border); font-weight: 700;',
            ],
            self::COND_INSTALLED => [
                'label' => 'Terpasang di Pesawat',
                'style' => 'background: var(--cbm-status-neutral-bg); color: var(--cbm-status-neutral-text); border: 1px solid var(--cbm-card-border);',
            ],
            default => [
                'label' => 'Unserviceable (Rusak)',
                'style' => 'background: var(--cbm-status-danger-bg); color: var(--cbm-status-danger-text); border: 1px solid var(--cbm-card-border); font-weight: 600;',
            ],
        };
    }
}

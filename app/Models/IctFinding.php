<?php

namespace App\Models;

use App\Support\DocNoNormalizer;
use App\Support\SelfAuditChecklistResponseParser;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class IctFinding extends Model
{
    use HasFactory;

    /** Dokumen Daily Report yang menutup temuan. */
    public const PEAK_DOC_SOURCES = ['CML', 'NSRDI', 'WO'];

    protected $fillable = [
        'category',
        'date',
        'no_finding',
        'operator',
        'aircraft_registration',
        'defect_description',
        'remarks',
        'status',
        'nomor',
        'periode',
        'perform_date',
        'schedule_type',
        'provider',
        'station',
        'inspector_name',
        'inspector_id',
        'area_dept',
        'part_category',
        'responsible_dept',
        'scope',
        'due_date',
        'closed_date',
        'defer',
        'doc_status',
        'closed_date_doc',
        'no_doc',
        'doc_source',
        'closed_sta',
        'match_score',
        'match_hint',
        'matched_at',
        'photo_path',
        'photos',
        'no_rec',
        'reference',
        'type_of_finding',
        'finding_class',
        'qc_verf_date',
        'extend',
        'source_status',
        'month_submitted',
        'source_sheet',
        'own_finding_id',
        'own_finding_score',
        'own_finding_lead_days',
        'deployed_to_job_at',
        'deployed_to_job_by',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $model): void {
            if ($model->no_doc !== null) {
                $model->no_doc = DocNoNormalizer::normalize($model->no_doc);
            }
            if ($model->no_finding !== null) {
                $model->no_finding = DocNoNormalizer::normalize($model->no_finding);
            }
            if ($model->no_rec !== null) {
                $model->no_rec = DocNoNormalizer::normalize($model->no_rec);
            }
            if (SelfAuditChecklistResponseParser::isSerialized($model->defect_description)) {
                $refs = SelfAuditChecklistResponseParser::extractRefs($model->defect_description);
                if (trim((string) ($model->remarks ?? '')) === '' && $refs !== []) {
                    $model->remarks = 'Ref: '.implode(', ', $refs);
                }
                $model->defect_description = SelfAuditChecklistResponseParser::extractReadableDescription($model->defect_description);
            }
        });
    }

    public function getDefectDescriptionAttribute(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        if (SelfAuditChecklistResponseParser::isSerialized($value)) {
            return SelfAuditChecklistResponseParser::extractReadableDescription($value);
        }

        return $value;
    }

    protected function casts(): array
    {
        return [
            'perform_date' => 'date',
            'due_date' => 'date',
            'qc_verf_date' => 'date',
            'closed_date' => 'date',
            'closed_date_doc' => 'date',
            'matched_at' => 'datetime',
            'deployed_to_job_at' => 'datetime',
            'photos' => 'array',
        ];
    }

    public function isDeployedToJob(): bool
    {
        return $this->deployed_to_job_at !== null;
    }

    /**
     * Temuan PI / Self Audit yang sama dengan temuan QAA ini.
     */
    public function ownFinding(): BelongsTo
    {
        return $this->belongsTo(self::class, 'own_finding_id');
    }

    public function hasPeakDocument(): bool
    {
        return $this->no_doc !== null && $this->no_doc !== '' && in_array($this->doc_source, self::PEAK_DOC_SOURCES, true);
    }

    public function selfAuditDefect(): HasOne
    {
        return $this->hasOne(SelfAuditDefect::class, 'ict_finding_id');
    }

    /**
     * Apakah finding ini masih membebani (Open) secara fisik di pesawat?
     *
     * Sesuai aturan AC Surveillance:
     * - Begitu nomor dokumen (CML / NSRDI) keluar, status ICT menjadi Closed (inspeksi selesai).
     * - Namun secara fisik di pesawat, defect masih Open apabila:
     *   1. Belum punya nomor dokumen CML/NSRDI dan status ICT masih Open, ATAU
     *   2. Sudah punya nomor dokumen CML/NSRDI tetapi doc_status dokumen puncak tersebut masih Open.
     */
    public function isPhysicallyOpenOnAircraft(): bool
    {
        if ($this->hasPeakDocument()) {
            return strcasecmp((string) $this->doc_status, 'closed') !== 0;
        }

        return strcasecmp((string) $this->status, 'closed') !== 0;
    }

    /**
     * Petakan area/departemen temuan ICT atau Self Audit ke salah satu dari 7 Area standar ACSC.
     */
    public function resolveAcscArea(): string
    {
        $raw = strtoupper(trim((string) ($this->area_dept ?: $this->scope ?: 'CABIN')));

        // Nama area didahulukan dari huruf depan: file PI memakai "D. CABIN AREA" dan "E. LAVATORY AREA"
        $areasByName = [
            'EXTERIOR' => 'EXTERIOR',
            'COCKPIT' => 'COCKPIT',
            'GALLEY' => 'GALLEYS',
            'LAVATOR' => 'LAVATORIES',
            'CABIN' => 'CABIN',
            'DOOR' => 'DOORS',
            'OTHER' => 'OTHERS',
            'IFE' => 'OTHERS',
            'EMER' => 'OTHERS',
        ];
        foreach ($areasByName as $name => $area) {
            if (str_contains($raw, $name)) {
                return $area;
            }
        }

        return match (substr($raw, 0, 2)) {
            'A.' => 'EXTERIOR',
            'B.' => 'COCKPIT',
            'C.' => 'GALLEYS',
            'D.' => 'LAVATORIES',
            default => 'CABIN',
        };
    }
}

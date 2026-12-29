<?php

namespace App\Models;

use App\Models\Concerns\NormalizesStations;
use App\Services\Nsrdi\NsrdiOverdueSync;
use App\Support\DocNoNormalizer;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DmiLog extends Model
{
    use HasFactory, NormalizesStations;

    protected $fillable = [
        'man_power', 'start_at', 'end_at', 'man_hour', 'leader_import_id',
        'dja_id',
        'hold_reason_category',
        'hold_remarks',
        'evidence_path',
        'date',
        'aircraft_registration',
        'description',
        'pn_required',
        'dmi_number',
        'dmi_category',
        'plan_station',
        'category',
        'act_station',
        'status',
        'remarks',
        'photo_evidence_path',
        'is_submitted',
        'import_source',
        'work_group', 'defer_type', 'status_wo', 'wo_number', 'ata', 'due_date_dmi', 'picklist_number', 'aoc',
        'type', 'plan_date', 'close_date', 'highlight', 'operator', 'refresh_date',
    ];

    public function dailyJobAssignment()
    {
        return $this->belongsTo(DailyJobAssignment::class, 'dja_id');
    }

    protected static function booted(): void
    {
        static::saving(function (self $log) {
            if ($log->dmi_number !== null) {
                $log->dmi_number = DocNoNormalizer::normalize($log->dmi_number);
            }
            if ($log->wo_number !== null) {
                $log->wo_number = DocNoNormalizer::normalize($log->wo_number);
            }
            $isReportingDirect = (string) $log->import_source === 'reporting';
            if (empty($log->dja_id) && ! $isReportingDirect) {
                $log->status = 'Closed';
                $log->is_submitted = true;
                $log->hold_reason_category = null;
                $log->hold_remarks = null;
            } elseif ($isReportingDirect) {
                $log->status = strcasecmp(trim((string) $log->status), 'open') === 0 ? 'Open' : 'Closed';
                $log->is_submitted = true;
            }
        });

        static::saved(function (self $log): void {
            if (strtolower(trim((string) $log->status)) === 'closed') {
                $candidates = array_values(array_filter([
                    trim((string) $log->dmi_number),
                    trim((string) $log->wo_number),
                ], static fn (string $v): bool => $v !== ''));

                if ($candidates !== []) {
                    NsrdiOverdueSync::closeMatchingCandidates(
                        $candidates,
                        $log->close_date ?? $log->plan_date ?? $log->date,
                        $log->remarks,
                        $log->is_submitted ? 'daily_report' : 'bank'
                    );
                }
            }
        });
    }

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'refresh_date' => 'date',
            'due_date_dmi' => 'date',
            'plan_date' => 'date',
            'close_date' => 'date',
            'is_submitted' => 'boolean',
        ];
    }

    public function getCodeOpenAttribute(): ?string
    {
        return $this->attributes['code_open'] ?? $this->hold_reason_category;
    }

    public function setCodeOpenAttribute(?string $value): void
    {
        $this->attributes['hold_reason_category'] = $value;
    }

    public function getReasonOpenAttribute(): ?string
    {
        return $this->attributes['reason_open'] ?? $this->hold_remarks;
    }

    public function setReasonOpenAttribute(?string $value): void
    {
        $this->attributes['hold_remarks'] = $value;
    }
}

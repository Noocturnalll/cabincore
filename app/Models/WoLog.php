<?php

namespace App\Models;

use App\Models\Concerns\NormalizesStations;
use App\Services\Fumigation\FumigationWoSyncService;
use App\Services\Nsrdi\NsrdiOverdueSync;
use App\Services\TaskCard\TaskCardSyncService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WoLog extends Model
{
    use HasFactory, NormalizesStations;

    protected $fillable = [
        'man_power', 'start_at', 'end_at', 'man_hour', 'leader_import_id',
        'dja_id',
        'hold_reason_category',
        'hold_remarks',
        'evidence_path',
        'date',
        'work_group',
        'aircraft_registration',
        'wo_number',
        'wo_category',
        'description',
        'pn_picklist',
        'man_hour',
        'operator',
        'type',
        'plan_station',
        'remarks_ppc_to_lm',
        'act_station',
        'status',
        'reason_open',
        'code_open',
        'photo_evidence_path',
        'is_submitted',
        'import_source',
        'ata', 'task_card', 'task_card_description', 'rii', 'etops', 'eru', 'iera', 'site', 'due_date_wo',
        'class_wo', 'materials', 'tools', 'plan_date', 'planner', 'ppc_onduty', 'close_date', 'highlight',
        'refresh_date',
    ];

    public function dailyJobAssignment()
    {
        return $this->belongsTo(DailyJobAssignment::class, 'dja_id');
    }

    protected static function booted(): void
    {
        static::saving(function (self $log) {
            if ($log->wo_number !== null && trim((string) $log->wo_number) !== '') {
                $log->wo_number = FumigationWo::normalizeWoNumber($log->wo_number) ?? $log->wo_number;
            }

            $isReportingDirect = (string) $log->import_source === 'reporting';
            if (empty($log->dja_id) && ! $isReportingDirect) {
                $log->status = 'Closed';
                $log->is_submitted = true;
                $log->hold_reason_category = null;
                $log->hold_remarks = null;
                $log->code_open = null;
                $log->reason_open = null;
            } elseif ($isReportingDirect) {
                $log->status = strcasecmp(trim((string) $log->status), 'open') === 0 ? 'Open' : 'Closed';
                $log->is_submitted = true;
            }
        });

        static::saved(function (self $log): void {
            if (strtolower(trim((string) $log->status)) === 'closed' && trim((string) $log->wo_number) !== '') {
                NsrdiOverdueSync::closeMatchingCandidates(
                    [$log->wo_number],
                    $log->close_date ?? $log->plan_date ?? $log->date,
                    null,
                    $log->is_submitted ? 'daily_report' : 'bank'
                );
            }

            if (trim((string) $log->task_card) !== '') {
                app(TaskCardSyncService::class)->captureFromWoLog($log);
            }

            app(FumigationWoSyncService::class)->syncFromWoLog($log);
        });

        static::deleted(function (self $log): void {
            app(FumigationWoSyncService::class)->removeSyncedForWoLog($log);
        });
    }

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'refresh_date' => 'date',
            'due_date_wo' => 'date',
            'plan_date' => 'date',
            'close_date' => 'date',
            'is_submitted' => 'boolean',
            'man_hour' => 'decimal:2',
        ];
    }

    public function getCodeOpenAttribute(): ?string
    {
        return $this->attributes['code_open'] ?? $this->hold_reason_category;
    }

    public function setCodeOpenAttribute(?string $value): void
    {
        $this->attributes['code_open'] = $value;
        $this->attributes['hold_reason_category'] = $value;
    }

    public function getReasonOpenAttribute(): ?string
    {
        return $this->attributes['reason_open'] ?? $this->hold_remarks;
    }

    public function setReasonOpenAttribute(?string $value): void
    {
        $this->attributes['reason_open'] = $value;
        $this->attributes['hold_remarks'] = $value;
    }
}

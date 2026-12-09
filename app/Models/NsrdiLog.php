<?php

namespace App\Models;

use App\Models\Concerns\NormalizesStations;
use App\Services\Acsc\AcscInspectionService;
use App\Services\Ict\IctFindingMatcher;
use App\Support\ManHours;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NsrdiLog extends Model
{
    use HasFactory, NormalizesStations;

    protected $fillable = [
        'external_row_id',
        'man_power', 'start_at', 'end_at', 'man_hour', 'leader_import_id',
        'dja_id',
        'hold_reason_category',
        'hold_remarks',
        'evidence_path',
        'refresh_date',
        'work_group',
        'aircraft_registration',
        'nsrdi_number',
        'description',
        'action_taken',
        'start_time',
        'finish_time',
        'mp_1',
        'mp_2',
        'mp_3',
        'mp_4',
        'mp_5',
        'mp_6',
        'category',
        'report_date',
        'due_date',
        'part_number',
        'part_description',
        'defer',
        'aoc',
        'operator_name',
        'type',
        'ac_status',
        'plan_station',
        'plan_date',
        'remarks',
        'status',
        'close_date',
        'act_station',
        'shift',
        'task_type',
        'doc_type',
        'reason_open',
        'code_open',
        'photo_evidence_path',
        'is_submitted',
        'import_source',
    ];

    protected static function booted(): void
    {
        static::saving(function (NsrdiLog $log) {
            $isPaintingDirectReport = strtoupper((string) $log->category) === 'PAINTING'
                && in_array((string) $log->import_source, ['painting_report', 'reporting'], true);

            if (empty($log->dja_id) && ! $isPaintingDirectReport) {
                $log->status = 'Closed';
                $log->is_submitted = true;
                $log->hold_reason_category = null;
                $log->hold_remarks = null;
                $log->code_open = null;
                $log->reason_open = null;
            } elseif ($isPaintingDirectReport) {
                $log->status = strcasecmp(trim((string) $log->status), 'open') === 0 ? 'Open' : 'Closed';
                $log->is_submitted = true;
            }

            $log->category = static::determineCategory(
                $log->category,
                $log->description,
                $log->work_group
            );

            $namedMp = collect([$log->mp_1, $log->mp_2, $log->mp_3, $log->mp_4, $log->mp_5, $log->mp_6])
                ->filter(fn (mixed $name): bool => trim((string) $name) !== '')
                ->count();

            if ($namedMp > 0 && ! $log->man_power) {
                $log->man_power = $namedMp;
            }

            if ($log->man_hour === null) {
                $startRaw = $log->start_time ?: $log->start_at;
                $finishRaw = $log->finish_time ?: $log->end_at;
                $hours = ManHours::duration($startRaw, $finishRaw);

                if ($hours !== null) {
                    $mpCount = max(1, (int) ($log->man_power ?: 1));
                    $log->man_hour = round($hours * $mpCount, 2);
                }
            }
        });

        static::saved(function (NsrdiLog $log) {
            if (strtolower((string) $log->status) === 'closed') {
                $num = strtoupper(trim((string) $log->nsrdi_number));
                if ($num !== '') {
                    NsrdiOverdue::where(function ($q) use ($num) {
                        $q->whereRaw('UPPER(TRIM(nsrdi_number)) = ?', [$num])
                            ->orWhereRaw('UPPER(TRIM(mddr)) = ?', [$num]);
                    })
                        ->whereRaw('LOWER(status) != ?', ['closed'])
                        ->update([
                            'status' => 'Closed',
                            'closed_at' => $log->close_date ? Carbon::parse($log->close_date)->startOfDay() : now(),
                            'closed_via' => $log->is_submitted ? 'daily_report' : 'bank',
                            'bank_ref' => $num,
                        ]);
                }
            }

            if ($log->aircraft_registration) {
                $regNorm = IctFindingMatcher::normalizeRegistration($log->aircraft_registration);
                if ($regNorm !== '') {
                    $findings = IctFinding::whereNotNull('aircraft_registration')
                        ->get()
                        ->filter(fn (IctFinding $f) => IctFindingMatcher::normalizeRegistration($f->aircraft_registration) === $regNorm);

                    if ($findings->isNotEmpty()) {
                        app(IctFindingMatcher::class)->run($findings);
                    } else {
                        app(AcscInspectionService::class)->recalculateAircraftFromIct($log->aircraft_registration);
                    }
                }
            }

            // Sync with P/N Investigation support tickets: when NSRDI is closed in daily report, mark the ticket as Solved
            if (strcasecmp((string) $log->status, 'Closed') === 0 && ! empty($log->nsrdi_number)) {
                PnInvestigation::where('nsrdi_number', $log->nsrdi_number)
                    ->where('status', '!=', PnInvestigation::STATUS_SOLVED)
                    ->get()
                    ->each(function (PnInvestigation $ticket) {
                        $ticket->update([
                            'status' => PnInvestigation::STATUS_SOLVED,
                            'investigation_remarks' => trim(($ticket->investigation_remarks ?? '').' [Solved following NSRDI completion in Daily Report]'),
                        ]);
                    });
            }
        });
    }

    /**
     * Determines whether an NSRDI record belongs to Aircraft Painting or Cabin Maintenance (CBM).
     */
    public static function determineCategory(?string $category, ?string $description = null, ?string $workGroup = null): string
    {
        $cat = strtoupper(trim((string) $category));

        if (
            in_array($cat, ['PAINTING', 'AIRCRAFT PAINTING', 'PAINT', 'PPO', 'PENGECATAN', 'CAT PAINTING'], true) ||
            str_contains($cat, 'PAINT') ||
            str_contains($cat, 'PENGECATAN')
        ) {
            return 'PAINTING';
        }

        $text = strtolower(trim(($category ?? '').' '.($description ?? '').' '.($workGroup ?? '')));

        if (
            str_contains($text, 'paint') ||
            str_contains($text, 'pengecatan') ||
            str_contains($text, 'ppo') ||
            str_contains($text, 'repaint') ||
            preg_match('/\bcat\s+painting\b/i', $text) ||
            preg_match('/\baircraft\s+painting\b/i', $text)
        ) {
            return 'PAINTING';
        }

        return 'CBM';
    }

    public function dailyJobAssignment()
    {
        return $this->belongsTo(DailyJobAssignment::class, 'dja_id');
    }

    protected function casts(): array
    {
        return [
            'refresh_date' => 'date',
            'report_date' => 'date',
            'due_date' => 'date',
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

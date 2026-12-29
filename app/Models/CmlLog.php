<?php

namespace App\Models;

use App\Services\Acsc\AcscInspectionService;
use App\Services\Ict\IctFindingMatcher;
use App\Services\Nsrdi\NsrdiOverdueSync;
use App\Support\CmlKind;
use App\Support\DocNoNormalizer;
use App\Support\ManHours;
use App\Support\StationNormalizer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CmlLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'man_power', 'start_at', 'end_at', 'man_hour', 'leader_import_id',
        'dja_id',
        'hold_reason_category',
        'hold_remarks',
        'evidence_path',
        'aircraft_registration',
        'station',
        'description',
        'status',
        'date',
        'operator',
        'ac_status',
        'doc_type',
        'kind',
        'no_doc',
        'ac_type', 'shift', 'task_type', 'start_perform', 'finish_perform',
        'mp1', 'mp2', 'mp3', 'mp4', 'mp5', 'individual_mhrs',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $log) {
            if ($log->no_doc !== null) {
                $log->no_doc = DocNoNormalizer::normalize($log->no_doc);
            }
            if (strtoupper(trim((string) $log->kind)) === CmlKind::AFML && trim((string) $log->doc_type) === '') {
                $log->doc_type = CmlKind::AFML;
            }

            // a DBI or AFML is Cabin Maintenance with its own tab; "DBI" in the station cell is a label, not a station
            $log->kind = CmlKind::detect($log->description, $log->task_type, $log->doc_type);
            if ($log->kind === CmlKind::AFML && trim((string) $log->doc_type) === '') {
                $log->doc_type = CmlKind::AFML;
            }

            // total MP from the named technicians; man hours from the perform times (one person's hours x total MP)
            $named = collect([$log->mp1, $log->mp2, $log->mp3, $log->mp4, $log->mp5])->filter(fn ($n) => trim((string) $n) !== '')->count();
            if ($named > 0 && ! $log->man_power) {
                $log->man_power = $named;
            }
            $hours = ManHours::duration($log->start_perform, $log->finish_perform);
            if ($hours !== null) {
                $log->individual_mhrs = $hours;
                if ($log->man_power) {
                    $log->man_hour = round($hours * $log->man_power, 2);
                }
            }
            $log->station = strtoupper(trim((string) $log->station)) === 'DBI' ? null : StationNormalizer::normalize($log->station);
        });

        static::saved(function (self $log) {
            if (strtolower((string) ($log->status ?? 'closed')) === 'closed') {
                $noDoc = trim((string) $log->no_doc);
                if ($noDoc !== '') {
                    NsrdiOverdueSync::closeMatchingNumber(
                        $noDoc,
                        $log->date,
                        null,
                        'daily_report'
                    );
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
        });
    }

    public function dailyJobAssignment()
    {
        return $this->belongsTo(DailyJobAssignment::class, 'dja_id');
    }

    public function isAfml(): bool
    {
        $kind = strtoupper(trim((string) $this->kind));
        $docType = strtoupper(trim((string) $this->doc_type));

        return $kind === CmlKind::AFML
            || $docType === CmlKind::AFML
            || $docType === 'AIRCRAFT FLIGHT MAINTENANCE LOG';
    }

    public function scopeAfml(Builder $query): Builder
    {
        return $query->where(function (Builder $q): void {
            $q->where('kind', CmlKind::AFML)
                ->orWhereRaw("UPPER(TRIM(COALESCE(doc_type, ''))) IN ('AFML', 'AIRCRAFT FLIGHT MAINTENANCE LOG')");
        });
    }

    public function scopeWithoutAfml(Builder $query): Builder
    {
        return $query
            ->where(function (Builder $q): void {
                $q->whereNull('kind')->orWhere('kind', '!=', CmlKind::AFML);
            })
            ->whereRaw("UPPER(TRIM(COALESCE(doc_type, ''))) NOT IN ('AFML', 'AIRCRAFT FLIGHT MAINTENANCE LOG')");
    }

    protected function casts(): array
    {
        return [
            'date' => 'date',
        ];
    }
}

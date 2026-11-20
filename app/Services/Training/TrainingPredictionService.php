<?php

namespace App\Services\Training;

use App\Models\Employee;
use App\Models\EmployeeTraining;
use App\Models\RosterEntry;
use App\Models\RosterScheduleRequest;
use App\Models\ShiftCode;
use App\Models\TrainingCourse;
use App\Models\TrainingSession;
use App\Support\ExpiryStatus;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Predictive training forecast engine & All-Station catalog aggregator.
 * Computes 5-tier (3-2-1 month) renewal clusters, matches available training sessions,
 * and partitions multi-station cohorts into conflict-free waves.
 */
class TrainingPredictionService
{
    public function __construct(
        private TrainingConflictService $conflictService
    ) {}

    /**
     * Dynamically discovers every station across Employees, Trainings, Roster, PAS, and Sessions
     * so no domestic or international outstation (e.g. KUL, YIA, LOC) is ever dropped.
     *
     * @return array<int, string>
     */
    public function allStations(): array
    {
        $empSta = Employee::query()->active()->whereNotNull('station')->where('station', '!=', '')->distinct()->pluck('station');
        $trnSta = EmployeeTraining::query()->whereNotNull('station')->where('station', '!=', '')->distinct()->pluck('station');
        $rosSta = RosterEntry::query()->whereNotNull('station')->where('station', '!=', '')->distinct()->pluck('station');
        $sesSta = TrainingSession::query()->whereNotNull('host_station')->whereNotIn('host_station', ['', 'ALL'])->distinct()->pluck('host_station');

        $pasSta = DB::table('registry_records')
            ->where('module', 'pas')
            ->whereNull('deleted_at')
            ->pluck('data')
            ->map(static function ($raw): string {
                $decoded = is_string($raw) ? json_decode($raw, true) : (is_array($raw) ? $raw : []);

                return strtoupper(trim((string) ($decoded['airport'] ?? '')));
            })
            ->filter(static fn (string $s): bool => $s !== '' && strlen($s) <= 8);

        return collect()
            ->merge($empSta)
            ->merge($trnSta)
            ->merge($rosSta)
            ->merge($sesSta)
            ->merge($pasSta)
            ->map(static fn ($s): string => strtoupper(trim((string) $s)))
            ->filter(static fn (string $s): bool => $s !== '' && $s !== 'ALL')
            ->unique()
            ->sort()
            ->values()
            ->all();
    }

    /**
     * Ensures every distinct course in `employee_trainings` is represented in `training_courses`
     * and backfills missing `training_course_id` pointers safely.
     */
    public function ensureCatalogSynced(): void
    {
        $distinctCourses = DB::table('employee_trainings')
            ->select(['course_name', DB::raw('MAX(category) as category')])
            ->groupBy('course_name')
            ->get();

        if ($distinctCourses->isEmpty()) {
            return;
        }

        $existingByName = TrainingCourse::query()->pluck('id', 'name')->all();
        $usedCodes = TrainingCourse::query()->whereNotNull('code')->pluck('code')->all();

        foreach ($distinctCourses as $row) {
            $name = trim((string) $row->course_name);
            if ($name === '') {
                continue;
            }

            if (isset($existingByName[$name])) {
                continue;
            }

            $upper = strtoupper($name);
            $category = trim((string) ($row->category ?: 'Mandatory Training')) ?: 'Mandatory Training';

            $isHfOrSms = TrainingCourse::isHfOrSmsName($name);
            $isRecurrent = $isHfOrSms;
            $isSuggestedRecurrent = $isRecurrent
                || str_contains($upper, 'DANGEROUS GOODS')
                || str_contains($upper, 'RAMP')
                || str_contains($upper, 'SECURITY')
                || str_contains($upper, 'SCURITY')
                || str_contains($upper, 'DST')
                || str_contains($upper, 'FIRE SAFETY')
                || str_contains($upper, 'EWIS');

            $preferredCode = match (true) {
                str_contains($upper, 'FIRE SAFETY') => 'FIRE',
                str_contains($upper, 'SAFETY MANAGEMENT') => 'SMS',
                str_contains($upper, 'HUMAN FACTOR') => 'HF',
                str_contains($upper, 'DANGEROUS GOODS') => 'DG',
                str_contains($upper, 'RAMP') => 'RAMP',
                str_contains($upper, 'DST') || str_contains($upper, 'SCURITY') || str_contains($upper, 'SECURITY') => 'DST',
                str_contains($upper, 'EWIS') => 'EWIS',
                default => strtoupper(Str::limit((string) preg_replace('/[^A-Z0-9]+/', '-', $upper), 24, '')),
            };

            $preferredCode = trim($preferredCode, '-') ?: 'TRG';
            $code = $preferredCode;
            $seq = 2;
            while (in_array($code, $usedCodes, true)) {
                $code = Str::limit($preferredCode, 28, '').'-'.$seq;
                $seq++;
            }
            $usedCodes[] = $code;

            $course = TrainingCourse::create([
                'code' => $code,
                'name' => $name,
                'category' => $category,
                'is_mandatory' => $isSuggestedRecurrent || str_contains(strtoupper($category), 'MANDATORY'),
                'is_recurrent' => $isRecurrent,
                'validity_months' => $isSuggestedRecurrent ? 24 : null,
                'aas_validity_months' => $isHfOrSms ? 36 : null,
                'renewal_lead_months' => 3,
                'typical_duration_days' => $isSuggestedRecurrent ? 2 : 3,
                'typical_cadence_months' => $isRecurrent ? 3 : null,
                'default_batch_capacity' => 20,
                'max_concurrent_per_station' => 2,
                'min_station_active_pct' => 75,
                'is_active' => true,
            ]);

            $existingByName[$name] = $course->id;
        }

        $missingLinks = DB::table('employee_trainings')
            ->whereNull('training_course_id')
            ->select(['course_name'])
            ->distinct()
            ->pluck('course_name');

        foreach ($missingLinks as $cName) {
            if (isset($existingByName[$cName])) {
                DB::table('employee_trainings')
                    ->where('course_name', $cName)
                    ->whereNull('training_course_id')
                    ->update(['training_course_id' => $existingByName[$cName]]);
            }
        }
    }

    /**
     * Builds the Training Types Catalog ("Jenis Training") dataset with 5-tier counts,
     * predicted renewal batch windows, and next open batch availability.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function courseCatalogSummary(string $stationFilter = '', string $search = '', string $categoryFilter = '', string $divisionFilter = ''): Collection
    {
        $this->ensureCatalogSynced();

        $today = today()->startOfDay();
        $todayStr = $today->toDateString();
        $d30Str = $today->copy()->addMonthsNoOverflow(1)->toDateString();
        $d60Str = $today->copy()->addMonthsNoOverflow(2)->toDateString();
        $d90Str = $today->copy()->addMonthsNoOverflow(3)->toDateString();

        $courses = TrainingCourse::query()
            ->when($search !== '', function ($q) use ($search): void {
                $needle = '%'.trim($search).'%';
                $q->where(function ($sub) use ($needle): void {
                    $sub->where('name', 'like', $needle)
                        ->orWhere('code', 'like', $needle)
                        ->orWhere('category', 'like', $needle);
                });
            })
            ->when($categoryFilter !== '', fn ($q) => $q->where('category', $categoryFilter))
            ->orderByDesc('is_recurrent')
            ->orderByDesc('is_mandatory')
            ->orderBy('name')
            ->get();

        $hasUnlinked = DB::table('employee_trainings')->whereNull('employee_id')->exists();

        $aggQuery = DB::table('employee_trainings as et')
            ->leftJoin('employees as emp', function ($join): void {
                $join->on('emp.id', '=', 'et.employee_id')
                    ->whereNull('emp.deleted_at');
            })
            ->where(function ($q): void {
                $q->whereNull('emp.id')
                    ->orWhere(function ($active): void {
                        $active->whereNull('emp.resign_date')
                            ->whereRaw("LOWER(TRIM(COALESCE(emp.status, 'Aktif'))) NOT IN ('resign', 'nonaktif')");
                    });
            })
            ->when($stationFilter !== '', fn ($q) => $q->whereRaw('UPPER(et.station) = ?', [strtoupper(trim($stationFilter))]));

        if ($hasUnlinked) {
            $sepNiks = Employee::query()->separated()->pluck('nik')
                ->map(static fn ($n): string => strtoupper(trim((string) $n)))
                ->filter()->unique()->values()->all();
            if ($sepNiks !== []) {
                $aggQuery->where(function ($sub) use ($sepNiks): void {
                    $sub->whereNotNull('et.employee_id')
                        ->orWhereNotIn(DB::raw('UPPER(TRIM(et.employee_nik))'), $sepNiks);
                });
            }
        }

        if ($divisionFilter !== '') {
            if (! $hasUnlinked) {
                $aggQuery->where('emp.division_id', $divisionFilter);
            } else {
                $divNiks = Employee::query()->where('division_id', $divisionFilter)->pluck('nik')
                    ->map(static fn ($n): string => strtoupper(trim((string) $n)))
                    ->filter()->unique()->values()->all();
                $aggQuery->where(function ($sub) use ($divisionFilter, $divNiks): void {
                    $sub->where('emp.division_id', $divisionFilter);
                    if ($divNiks !== []) {
                        $sub->orWhere(function ($u) use ($divNiks): void {
                            $u->whereNull('et.employee_id')
                                ->whereIn(DB::raw('UPPER(TRIM(et.employee_nik))'), $divNiks);
                        });
                    }
                });
            }
        }

        $statsByCourse = $aggQuery->selectRaw('
                et.course_name,
                COUNT(*) as total_holders,
                SUM(CASE WHEN et.status = ? THEN 1 ELSE 0 END) as scheduled_cnt,
                SUM(CASE WHEN et.status = ? THEN 1 ELSE 0 END) as unscheduled_cnt,
                SUM(CASE WHEN et.expiry_date IS NOT NULL AND DATE(et.expiry_date) < ? THEN 1 ELSE 0 END) as expired_cnt,
                SUM(CASE WHEN et.expiry_date IS NOT NULL AND DATE(et.expiry_date) >= ? AND DATE(et.expiry_date) <= ? THEN 1 ELSE 0 END) as critical_cnt,
                SUM(CASE WHEN et.expiry_date IS NOT NULL AND DATE(et.expiry_date) > ? AND DATE(et.expiry_date) <= ? THEN 1 ELSE 0 END) as attention_cnt,
                SUM(CASE WHEN et.expiry_date IS NOT NULL AND DATE(et.expiry_date) > ? AND DATE(et.expiry_date) <= ? THEN 1 ELSE 0 END) as early_cnt,
                SUM(CASE WHEN et.expiry_date IS NOT NULL AND DATE(et.expiry_date) > ? THEN 1 ELSE 0 END) as safe_exp_cnt,
                SUM(CASE WHEN et.expiry_date IS NULL AND et.status = ? THEN 1 ELSE 0 END) as permanent_valid_cnt,
                MIN(CASE WHEN et.expiry_date IS NOT NULL AND DATE(et.expiry_date) >= ? THEN DATE(et.expiry_date) ELSE NULL END) as next_upcoming_exp,
                MAX(CASE WHEN et.expiry_date IS NOT NULL AND DATE(et.expiry_date) <= ? THEN DATE(et.expiry_date) ELSE NULL END) as due_cluster_end
            ', [
            'scheduled',
            'unscheduled',
            $todayStr,
            $todayStr,
            $d30Str,
            $d30Str,
            $d60Str,
            $d60Str,
            $d90Str,
            $d90Str,
            'valid',
            $todayStr,
            $d90Str,
        ])
            ->groupBy('et.course_name')
            ->get()
            ->keyBy('course_name');

        // Group upcoming expiries over next 6 months to predict exact monthly attendee volume
        $monthlyExpRows = (clone $aggQuery)
            ->whereNotNull('et.expiry_date')
            ->whereDate('et.expiry_date', '>=', $todayStr)
            ->whereDate('et.expiry_date', '<=', $today->copy()->addMonthsNoOverflow(6)->toDateString())
            ->get(['et.course_name', 'et.expiry_date']);

        $monthlyByCourse = [];
        foreach ($monthlyExpRows as $mRow) {
            $cName = (string) $mRow->course_name;
            try {
                $mKey = Carbon::parse($mRow->expiry_date)->format('M Y');
                $monthlyByCourse[$cName][$mKey] = ($monthlyByCourse[$cName][$mKey] ?? 0) + 1;
            } catch (\Throwable) {
                // ignore unparseable dates
            }
        }

        // Load upcoming bookable sessions across all courses once
        $sessions = TrainingSession::query()
            ->whereDate('end_date', '>=', $todayStr)
            ->whereIn('status', TrainingSession::BOOKABLE_STATUSES)
            ->orderBy('start_date')
            ->get();

        $occupiedCounts = RosterScheduleRequest::query()
            ->whereNotNull('training_session_id')
            ->whereIn('training_session_id', $sessions->pluck('id')->all())
            ->whereIn('status', [RosterScheduleRequest::STATUS_PENDING, RosterScheduleRequest::STATUS_APPROVED])
            ->selectRaw('training_session_id, COUNT(*) as cnt')
            ->groupBy('training_session_id')
            ->pluck('cnt', 'training_session_id');

        $sessionsByCourse = [];
        foreach ($sessions as $s) {
            $occ = (int) ($occupiedCounts[$s->id] ?? 0);
            $rem = max(0, (int) $s->capacity - $occ);
            $sessionsByCourse[$s->training_course_id][] = [
                'id' => $s->id,
                'session_code' => $s->session_code,
                'title' => $s->title,
                'host_station' => $s->host_station,
                'delivery_mode' => $s->delivery_mode,
                'location' => $s->location,
                'start_date' => $s->start_date->toDateString(),
                'end_date' => $s->end_date->toDateString(),
                'date_label' => $s->start_date->format('d M').'–'.$s->end_date->format('d M Y'),
                'capacity' => (int) $s->capacity,
                'occupied' => $occ,
                'remaining_seats' => $rem,
                'status' => $s->status,
            ];
        }

        // Precompute clean near-term batch date suggestion once
        $defaultHoldDate = $today->copy()->addDays(7);
        if ($defaultHoldDate->isSunday()) {
            $defaultHoldDate->addDay();
        }

        return $courses->map(function (TrainingCourse $course) use ($statsByCourse, $sessionsByCourse, $defaultHoldDate, $monthlyByCourse): array {
            $st = $statsByCourse->get($course->name);
            $mBreakdown = $monthlyByCourse[$course->name] ?? [];
            $mForecastLabel = ! empty($mBreakdown)
                ? collect($mBreakdown)->map(static fn (int $cnt, string $m): string => "{$m} ({$cnt} org)")->implode(', ')
                : null;

            $total = (int) ($st?->total_holders ?? 0);
            $expired = (int) ($st?->expired_cnt ?? 0);
            $critical = (int) ($st?->critical_cnt ?? 0);
            $attention = (int) ($st?->attention_cnt ?? 0);
            $early = (int) ($st?->early_cnt ?? 0);
            $safeExp = (int) ($st?->safe_exp_cnt ?? 0);
            $permValid = (int) ($st?->permanent_valid_cnt ?? 0);
            $scheduled = (int) ($st?->scheduled_cnt ?? 0);
            $unscheduled = (int) ($st?->unscheduled_cnt ?? 0);
            $validTotal = $safeExp + $permValid;
            $dueTotal = $expired + $critical + $attention + $early;
            $compliancePct = $total > 0 ? round(($validTotal / $total) * 100, 1) : 100.0;

            $leadMonths = max(1, (int) ($course->renewal_lead_months ?: 3));
            $durDays = max(1, (int) ($course->typical_duration_days ?: 2));

            $nextUpcomingExp = $st?->next_upcoming_exp ? Carbon::parse($st->next_upcoming_exp) : null;
            $dueClusterEnd = $st?->due_cluster_end ? Carbon::parse($st->due_cluster_end) : null;

            $predictedStart = null;
            $predictedEnd = null;
            $predictedReason = 'No urgent renewal requirement.';
            $predictionUrgency = 'none';

            if ($expired + $critical > 0) {
                $predictedStart = $defaultHoldDate->copy();
                $predictedEnd = $predictedStart->copy()->addDays($durDays - 1);
                $predictionUrgency = 'immediate';
                $predictedReason = ($expired > 0 ? "{$expired} expired" : '')
                    .($expired > 0 && $critical > 0 ? ' + ' : '')
                    .($critical > 0 ? "{$critical} critical (<= 1 mo)" : '')
                    .' — recommend opening Wave 1 immediately.';
            } elseif ($attention + $early > 0) {
                $anchor = $nextUpcomingExp ? $nextUpcomingExp->copy()->subMonthsNoOverflow(min(2, $leadMonths)) : $defaultHoldDate->copy();
                if ($anchor->lt($defaultHoldDate)) {
                    $anchor = $defaultHoldDate->copy();
                }
                if ($anchor->isSunday()) {
                    $anchor->addDay();
                }
                $predictedStart = $anchor;
                $predictedEnd = $anchor->copy()->addDays($durDays - 1);
                $predictionUrgency = 'upcoming';
                $windowStr = $dueClusterEnd ? 'through '.$dueClusterEnd->format('d M Y') : '';
                $predictedReason = "{$dueTotal} personnel entering 3–2 month renewal window {$windowStr}.";
            } elseif ($nextUpcomingExp !== null) {
                $anchor = $nextUpcomingExp->copy()->subMonthsNoOverflow($leadMonths);
                if ($anchor->lt($defaultHoldDate)) {
                    $anchor = $defaultHoldDate->copy();
                }
                if ($anchor->isSunday()) {
                    $anchor->addDay();
                }
                $predictedStart = $anchor;
                $predictedEnd = $anchor->copy()->addDays($durDays - 1);
                $predictionUrgency = 'forecast';
                $predictedReason = 'Next cycle starts '.$predictedStart->format('M Y').' (based on earliest expiry '.$nextUpcomingExp->format('d M Y').').';
            } elseif ($unscheduled > 0) {
                $predictedStart = $defaultHoldDate->copy();
                $predictedEnd = $predictedStart->copy()->addDays($durDays - 1);
                $predictionUrgency = 'queue';
                $predictedReason = "{$unscheduled} personnel currently unscheduled (initial / catch-up queue).";
            }

            $courseSessions = $sessionsByCourse[$course->id] ?? [];
            $nextOpen = collect($courseSessions)->firstWhere('remaining_seats', '>', 0) ?? ($courseSessions[0] ?? null);

            return [
                'course' => $course,
                'id' => $course->id,
                'code' => $course->code,
                'name' => $course->name,
                'category' => $course->category,
                'is_mandatory' => (bool) $course->is_mandatory,
                'is_recurrent' => (bool) $course->is_recurrent,
                'validity_months' => $course->validity_months,
                'aas_validity_months' => $course->aas_validity_months,
                'validity_summary' => $course->validitySummaryLabel(),
                'renewal_lead_months' => $leadMonths,
                'typical_duration_days' => $durDays,
                'max_concurrent_per_station' => $course->max_concurrent_per_station,
                'min_station_active_pct' => $course->min_station_active_pct,
                'total_holders' => $total,
                'valid_count' => $validTotal,
                'expired_count' => $expired,
                'critical_count' => $critical,
                'attention_count' => $attention,
                'early_notice_count' => $early,
                'due_total' => $dueTotal,
                'scheduled_count' => $scheduled,
                'unscheduled_count' => $unscheduled,
                'compliance_pct' => $compliancePct,
                'predicted_start' => $predictedStart?->toDateString(),
                'predicted_end' => $predictedEnd?->toDateString(),
                'predicted_window_label' => $predictedStart && $predictedEnd
                    ? ($predictedStart->equalTo($predictedEnd) ? $predictedStart->format('d M Y') : $predictedStart->format('d M').' – '.$predictedEnd->format('d M Y'))
                    : 'On Demand',
                'prediction_urgency' => $predictionUrgency,
                'predicted_reason' => $predictedReason,
                'monthly_forecast_label' => $mForecastLabel,
                'monthly_breakdown' => $mBreakdown,
                'open_sessions' => $courseSessions,
                'next_open_session' => $nextOpen,
                'score' => ($expired * 100) + ($critical * 40) + ($attention * 15) + ($early * 5),
            ];
        })->sortByDesc('score')->values();
    }

    /**
     * Builds the By-Employee grouped directory ("Nama Karyawan") across all stations.
     * Each employee appears once with coverage meter, 5-tier badges, nearest expiry, and 1-click slot match.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function employeeDirectorySummary(
        string $stationFilter = '',
        string $divisionFilter = '',
        string $search = '',
        string $urgencyFilter = '',
        string $companyFilter = '',
        string $categoryFilter = '',
        string $courseFilter = '',
        string $statusFilter = '',
        string $phaseFilter = ''
    ): Collection {
        $today = today()->startOfDay();
        $todayStr = $today->toDateString();
        $d30Str = $today->copy()->addMonthsNoOverflow(1)->toDateString();
        $d60Str = $today->copy()->addMonthsNoOverflow(2)->toDateString();
        $d90Str = $today->copy()->addMonthsNoOverflow(3)->toDateString();

        $hasUnlinked = DB::table('employee_trainings')->whereNull('employee_id')->exists();

        $query = DB::table('employee_trainings as et')
            ->leftJoin('employees as emp', function ($join): void {
                $join->on('emp.id', '=', 'et.employee_id')
                    ->whereNull('emp.deleted_at');
            })
            ->leftJoin('divisions as div', 'div.id', '=', 'emp.division_id')
            ->where(function ($q): void {
                $q->whereNull('emp.id')
                    ->orWhere(function ($active): void {
                        $active->whereNull('emp.resign_date')
                            ->whereRaw("LOWER(TRIM(COALESCE(emp.status, 'Aktif'))) NOT IN ('resign', 'nonaktif')");
                    });
            })
            ->when($stationFilter !== '', fn ($q) => $q->whereRaw('UPPER(et.station) = ?', [strtoupper(trim($stationFilter))]));

        if ($hasUnlinked) {
            $sepNiks = Employee::query()->separated()->pluck('nik')
                ->map(static fn ($n): string => strtoupper(trim((string) $n)))
                ->filter()->unique()->values()->all();
            if ($sepNiks !== []) {
                $query->where(function ($sub) use ($sepNiks): void {
                    $sub->whereNotNull('et.employee_id')
                        ->orWhereNotIn(DB::raw('UPPER(TRIM(et.employee_nik))'), $sepNiks);
                });
            }
        }

        if ($divisionFilter !== '') {
            if (! $hasUnlinked) {
                $query->where('emp.division_id', $divisionFilter);
            } else {
                $divNiks = Employee::query()->where('division_id', $divisionFilter)->pluck('nik')
                    ->map(static fn ($n): string => strtoupper(trim((string) $n)))
                    ->filter()->unique()->values()->all();
                $query->where(function ($sub) use ($divisionFilter, $divNiks): void {
                    $sub->where('emp.division_id', $divisionFilter);
                    if ($divNiks !== []) {
                        $sub->orWhere(function ($u) use ($divNiks): void {
                            $u->whereNull('et.employee_id')
                                ->whereIn(DB::raw('UPPER(TRIM(et.employee_nik))'), $divNiks);
                        });
                    }
                });
            }
        }

        $query->when($companyFilter !== '', function ($q) use ($companyFilter): void {
            $cmp = TrainingCourse::normalizeCompanyCode($companyFilter) ?? strtoupper(trim($companyFilter));
            $q->where(function ($sub) use ($cmp): void {
                $sub->whereRaw('UPPER(TRIM(COALESCE(et.company, \'\'))) = ?', [$cmp])
                    ->orWhere(function ($fallback) use ($cmp): void {
                        $fallback->where(function ($blank): void {
                            $blank->whereNull('et.company')->orWhere('et.company', '');
                        })->whereRaw('UPPER(TRIM(COALESCE(emp.company, emp.directorate, \'\'))) = ?', [$cmp]);
                    });
            });
        })
            ->when($categoryFilter !== '', fn ($q) => $q->where('et.category', $categoryFilter))
            ->when($courseFilter !== '', fn ($q) => $q->where('et.course_name', $courseFilter))
            ->when($statusFilter !== '', fn ($q) => $q->where('et.status', $statusFilter));

        if ($phaseFilter !== '') {
            if (strcasecmp($phaseFilter, EmployeeTraining::PHASE_RECURRENT) === 0) {
                $query->where(function ($q): void {
                    $q->where('et.phase', EmployeeTraining::PHASE_RECURRENT)
                        ->orWhere('et.completion_count', '>=', 2);
                });
            } elseif (strcasecmp($phaseFilter, EmployeeTraining::PHASE_INITIAL) === 0) {
                $query->where(function ($q): void {
                    $q->whereNull('et.phase')
                        ->orWhere('et.phase', EmployeeTraining::PHASE_INITIAL);
                })->where('et.completion_count', '<', 2);
            }
        }

        $query->when($search !== '', function ($q) use ($search): void {
            $needle = '%'.trim($search).'%';
            $q->where(function ($sub) use ($needle): void {
                $sub->where('et.employee_name', 'like', $needle)
                    ->orWhere('et.employee_nik', 'like', $needle)
                    ->orWhere('et.job_title', 'like', $needle)
                    ->orWhere('et.course_name', 'like', $needle);
            });
        })
            ->groupBy('et.employee_nik')
            ->selectRaw('
                et.employee_nik,
                MAX(et.employee_id) as employee_id,
                MAX(et.employee_name) as employee_name,
                MAX(et.station) as station,
                MAX(et.job_title) as job_title,
                COALESCE(NULLIF(MAX(et.company), \'\'), NULLIF(MAX(emp.company), \'\'), MAX(emp.directorate)) as company,
                MAX(div.name) as division_name,
                MAX(CASE WHEN et.phase = ? OR et.completion_count >= 2 THEN 1 ELSE 0 END) as has_recurrent,
                COUNT(*) as total_courses,
                SUM(CASE WHEN et.status = ? AND (et.expiry_date IS NULL OR DATE(et.expiry_date) > ?) THEN 1 ELSE 0 END) as valid_count,
                SUM(CASE WHEN et.expiry_date IS NOT NULL AND DATE(et.expiry_date) < ? THEN 1 ELSE 0 END) as expired_count,
                SUM(CASE WHEN et.expiry_date IS NOT NULL AND DATE(et.expiry_date) >= ? AND DATE(et.expiry_date) <= ? THEN 1 ELSE 0 END) as critical_count,
                SUM(CASE WHEN et.expiry_date IS NOT NULL AND DATE(et.expiry_date) > ? AND DATE(et.expiry_date) <= ? THEN 1 ELSE 0 END) as attention_count,
                SUM(CASE WHEN et.expiry_date IS NOT NULL AND DATE(et.expiry_date) > ? AND DATE(et.expiry_date) <= ? THEN 1 ELSE 0 END) as early_notice_count,
                SUM(CASE WHEN et.status = ? THEN 1 ELSE 0 END) as scheduled_count,
                SUM(CASE WHEN et.status = ? THEN 1 ELSE 0 END) as unscheduled_count,
                MIN(et.expiry_date) as min_expiry_date
            ', [
                EmployeeTraining::PHASE_RECURRENT,
                'valid',
                $d90Str,
                $todayStr,
                $todayStr,
                $d30Str,
                $d30Str,
                $d60Str,
                $d60Str,
                $d90Str,
                'scheduled',
                'unscheduled',
            ]);

        if ($urgencyFilter === 'expired') {
            $query->havingRaw('SUM(CASE WHEN et.expiry_date IS NOT NULL AND DATE(et.expiry_date) < ? THEN 1 ELSE 0 END) > 0', [$todayStr]);
        } elseif ($urgencyFilter === 'critical') {
            $query->havingRaw('SUM(CASE WHEN et.expiry_date IS NOT NULL AND DATE(et.expiry_date) >= ? AND DATE(et.expiry_date) <= ? THEN 1 ELSE 0 END) > 0', [$todayStr, $d30Str]);
        } elseif ($urgencyFilter === 'attention') {
            $query->havingRaw('SUM(CASE WHEN et.expiry_date IS NOT NULL AND DATE(et.expiry_date) > ? AND DATE(et.expiry_date) <= ? THEN 1 ELSE 0 END) > 0', [$d30Str, $d60Str]);
        } elseif ($urgencyFilter === 'early_notice') {
            $query->havingRaw('SUM(CASE WHEN et.expiry_date IS NOT NULL AND DATE(et.expiry_date) > ? AND DATE(et.expiry_date) <= ? THEN 1 ELSE 0 END) > 0', [$d60Str, $d90Str]);
        } elseif ($urgencyFilter === 'urgent') {
            $query->havingRaw('SUM(CASE WHEN et.expiry_date IS NOT NULL AND DATE(et.expiry_date) <= ? THEN 1 ELSE 0 END) > 0', [$d90Str]);
        }

        $rows = $query->get();
        if ($rows->isEmpty()) {
            return collect();
        }

        $niks = $rows->pluck('employee_nik')->map(static fn ($v): string => strtoupper(trim((string) $v)))->all();
        $empIds = $rows->pluck('employee_id')->filter()->map(static fn ($v): int => (int) $v)->unique()->values()->all();

        // Batch load nearest expiring course per employee
        $nearestByNik = [];
        if ($empIds !== [] && ! $hasUnlinked) {
            foreach (array_chunk($empIds, 450) as $chunk) {
                DB::table('employee_trainings')
                    ->whereIn('employee_id', $chunk)
                    ->when($categoryFilter !== '', fn ($q) => $q->where('category', $categoryFilter))
                    ->when($courseFilter !== '', fn ($q) => $q->where('course_name', $courseFilter))
                    ->when($statusFilter !== '', fn ($q) => $q->where('status', $statusFilter))
                    ->orderByRaw('CASE WHEN expiry_date IS NOT NULL AND expiry_date < ? THEN 0 WHEN expiry_date IS NOT NULL THEN 1 ELSE 2 END', [$todayStr])
                    ->orderBy('expiry_date')
                    ->orderBy('id')
                    ->get(['employee_nik', 'training_course_id', 'course_name', 'expiry_date', 'schedule_status'])
                    ->each(function (object $r) use (&$nearestByNik): void {
                        $n = strtoupper(trim((string) $r->employee_nik));
                        if (! isset($nearestByNik[$n])) {
                            $nearestByNik[$n] = $r;
                        }
                    });
            }
        } else {
            foreach (array_chunk($niks, 450) as $chunk) {
                DB::table('employee_trainings')
                    ->whereIn(DB::raw('UPPER(employee_nik)'), $chunk)
                    ->when($categoryFilter !== '', fn ($q) => $q->where('category', $categoryFilter))
                    ->when($courseFilter !== '', fn ($q) => $q->where('course_name', $courseFilter))
                    ->when($statusFilter !== '', fn ($q) => $q->where('status', $statusFilter))
                    ->orderByRaw('CASE WHEN expiry_date IS NOT NULL AND expiry_date < ? THEN 0 WHEN expiry_date IS NOT NULL THEN 1 ELSE 2 END', [$todayStr])
                    ->orderBy('expiry_date')
                    ->orderBy('id')
                    ->get(['employee_nik', 'training_course_id', 'course_name', 'expiry_date', 'schedule_status'])
                    ->each(function (object $r) use (&$nearestByNik): void {
                        $n = strtoupper(trim((string) $r->employee_nik));
                        if (! isset($nearestByNik[$n])) {
                            $nearestByNik[$n] = $r;
                        }
                    });
            }
        }

        // Batch load active/upcoming TR requests
        $activeTrByNik = [];
        foreach (array_chunk($niks, 450) as $chunk) {
            RosterScheduleRequest::query()
                ->where('module_type', RosterScheduleRequest::MODULE_TRAINING)
                ->whereIn('status', [RosterScheduleRequest::STATUS_PENDING, RosterScheduleRequest::STATUS_APPROVED])
                ->where('end_date', '>=', $todayStr)
                ->whereIn(DB::raw('UPPER(employee_nik)'), $chunk)
                ->orderBy('start_date')
                ->get(['request_no', 'employee_nik', 'training_course_id', 'training_session_id', 'title', 'start_date', 'end_date', 'status'])
                ->each(function (RosterScheduleRequest $r) use (&$activeTrByNik): void {
                    $n = strtoupper(trim((string) $r->employee_nik));
                    if (! isset($activeTrByNik[$n])) {
                        $activeTrByNik[$n] = $r;
                    }
                });
        }

        // Batch load next open session per course (with single occupied count query)
        $openSessionsByCourse = [];
        $upcomingSessions = TrainingSession::query()
            ->where('end_date', '>=', $todayStr)
            ->whereIn('status', TrainingSession::BOOKABLE_STATUSES)
            ->orderBy('start_date')
            ->get();

        $sessionOccupied = $upcomingSessions->isEmpty()
            ? []
            : RosterScheduleRequest::query()
                ->whereIn('training_session_id', $upcomingSessions->pluck('id')->all())
                ->whereIn('status', [RosterScheduleRequest::STATUS_PENDING, RosterScheduleRequest::STATUS_APPROVED])
                ->selectRaw('training_session_id, COUNT(*) as cnt')
                ->groupBy('training_session_id')
                ->pluck('cnt', 'training_session_id')
                ->all();

        foreach ($upcomingSessions as $s) {
            $occ = (int) ($sessionOccupied[$s->id] ?? 0);
            if (! isset($openSessionsByCourse[$s->training_course_id]) && ((int) $s->capacity - $occ) > 0) {
                $openSessionsByCourse[$s->training_course_id] = $s;
            }
        }

        return $rows->map(function (object $r) use ($nearestByNik, $activeTrByNik, $openSessionsByCourse, $today): array {
            $nik = strtoupper(trim((string) $r->employee_nik));
            $expired = (int) $r->expired_count;
            $critical = (int) $r->critical_count;
            $attention = (int) $r->attention_count;
            $early = (int) $r->early_notice_count;
            $nearest = $nearestByNik[$nik] ?? null;

            $nearestExp = $nearest?->expiry_date ? Carbon::parse($nearest->expiry_date) : null;
            $daysRem = $nearestExp ? ExpiryStatus::daysRemaining($nearestExp, $today) : null;

            $worstTier = match (true) {
                $expired > 0 => ExpiryStatus::TIER_EXPIRED,
                $critical > 0 => ExpiryStatus::TIER_CRITICAL,
                $attention > 0 => ExpiryStatus::TIER_ATTENTION,
                $early > 0 => ExpiryStatus::TIER_EARLY,
                default => ExpiryStatus::TIER_SAFE,
            };

            $score = ($expired * 1000) + ($critical * 200) + ($attention * 50) + ($early * 10)
                + ($daysRem !== null && $daysRem <= 90 ? max(0, 100 - $daysRem) : 0);

            $openSession = $nearest?->training_course_id
                ? ($openSessionsByCourse[$nearest->training_course_id] ?? null)
                : null;

            $activeTr = $activeTrByNik[$nik] ?? null;

            return [
                'nik' => $nik,
                'name' => $r->employee_name ?: $nik,
                'station' => strtoupper(trim((string) ($r->station ?: '-'))),
                'job_title' => $r->job_title ?: '-',
                'company' => $r->company ?: '-',
                'division_name' => $r->division_name ?: '-',
                'has_recurrent' => (bool) $r->has_recurrent,
                'total_courses' => (int) $r->total_courses,
                'valid_count' => (int) $r->valid_count,
                'expired_count' => $expired,
                'critical_count' => $critical,
                'attention_count' => $attention,
                'early_notice_count' => $early,
                'urgent_count' => $expired + $critical + $attention + $early,
                'scheduled_count' => (int) $r->scheduled_count,
                'unscheduled_count' => (int) $r->unscheduled_count,
                'worst_tier' => $worstTier,
                'worst_meta' => ExpiryStatus::tierMeta($worstTier, $daysRem),
                'nearest_course_id' => $nearest?->training_course_id ? (int) $nearest->training_course_id : null,
                'nearest_course_name' => $nearest?->course_name,
                'nearest_expiry' => $nearestExp?->toDateString(),
                'nearest_expiry_label' => $nearestExp?->format('d M Y'),
                'nearest_days' => $daysRem,
                'active_tr' => $activeTr ? [
                    'request_no' => $activeTr->request_no,
                    'title' => $activeTr->title,
                    'status' => $activeTr->status,
                    'status_label' => $activeTr->statusLabel(),
                    'date_label' => $activeTr->start_date->format('d M').'–'.$activeTr->end_date->format('d M Y'),
                ] : null,
                'recommended_session' => $openSession ? [
                    'id' => $openSession->id,
                    'session_code' => $openSession->session_code,
                    'title' => $openSession->title,
                    'host_station' => $openSession->host_station,
                    'start_date' => $openSession->start_date->toDateString(),
                    'end_date' => $openSession->end_date->toDateString(),
                    'date_label' => $openSession->start_date->format('d M').'–'.$openSession->end_date->format('d M Y'),
                    'remaining_seats' => $openSession->remainingSeats(),
                ] : null,
                'sort_score' => $score,
            ];
        })->sortBy([
            ['sort_score', 'desc'],
            ['name', 'asc'],
        ])->values();
    }

    /**
     * Ranks open sessions and fallback conflict-free date windows for a single employee.
     *
     * @return array{
     *   open_sessions: array<int, array<string, mixed>>,
     *   suggested_windows: array<int, array<string, mixed>>,
     *   course: ?TrainingCourse
     * }
     */
    public function recommendedSessionsForEmployee(string $nik, ?int $courseId = null, int $limit = 5): array
    {
        $cleanNik = strtoupper(trim($nik));
        $empStation = strtoupper(trim((string) (Employee::whereRaw('UPPER(nik) = ?', [$cleanNik])->value('station')
            ?: EmployeeTraining::whereRaw('UPPER(employee_nik) = ?', [$cleanNik])->value('station')
            ?: 'CGK')));

        $course = $courseId ? TrainingCourse::find($courseId) : null;
        $todayStr = today()->toDateString();

        $sessions = TrainingSession::query()
            ->with('course')
            ->whereDate('end_date', '>=', $todayStr)
            ->whereIn('status', TrainingSession::BOOKABLE_STATUSES)
            ->when($courseId, fn ($q) => $q->where('training_course_id', $courseId))
            ->orderBy('start_date')
            ->get();

        $evaluated = [];
        foreach ($sessions as $s) {
            $rem = $s->remainingSeats();
            $check = $this->conflictService->assessCandidates(
                [$cleanNik],
                $s->start_date->toDateString(),
                $s->end_date->toDateString(),
                $s->training_course_id,
                $s->id
            );

            $sameStationScore = in_array(strtoupper((string) $s->host_station), ['ALL', $empStation], true) || $s->delivery_mode === 'online' ? 0 : 1;

            $evaluated[] = [
                'id' => $s->id,
                'session_code' => $s->session_code,
                'course_id' => $s->training_course_id,
                'course_name' => $s->course?->name,
                'title' => $s->title,
                'provider' => $s->provider,
                'delivery_mode' => $s->delivery_mode,
                'host_station' => $s->host_station,
                'location' => $s->location,
                'start_date' => $s->start_date->toDateString(),
                'end_date' => $s->end_date->toDateString(),
                'date_label' => $s->start_date->format('d M').'–'.$s->end_date->format('d M Y'),
                'capacity' => $s->capacity,
                'remaining_seats' => $rem,
                'conflict_free' => $check['ok'] && $rem > 0,
                'has_hard_block' => $check['has_hard_block'],
                'has_station_block' => $check['has_station_block'],
                'conflict_reason' => $check['summary_message'],
                'rank' => ($check['ok'] && $rem > 0 ? 0 : ($check['has_hard_block'] ? 200 : 100)) + ($sameStationScore * 10),
            ];
        }

        usort($evaluated, fn (array $a, array $b): int => [$a['rank'], $a['start_date']] <=> [$b['rank'], $b['start_date']]);
        $evaluated = array_slice($evaluated, 0, $limit);

        $dur = max(1, (int) ($course?->typical_duration_days ?? 2));
        $suggestedWindows = $this->conflictService->suggestConflictFreeWindows(
            [$cleanNik],
            $dur,
            $courseId,
            today()->addDays(2),
            90,
            3
        );

        return [
            'open_sessions' => $evaluated,
            'suggested_windows' => $suggestedWindows,
            'course' => $course,
        ];
    }

    /**
     * Automatically splits a list of employees (e.g. from one course's Due Queue across stations)
     * into consecutive conflict-free waves so no station exceeds operational absence caps.
     *
     * @param  array<int, string>  $employeeNiks
     * @return array<int, array{wave: int, start_date: string, end_date: string, date_label: string, niks: array<int, string>, stations: array<string, int>}>
     */
    public function planBalancedWaves(int $courseId, array $employeeNiks, ?Carbon $preferredStart = null): array
    {
        $course = TrainingCourse::findOrFail($courseId);
        $durationDays = max(1, (int) $course->typical_duration_days);
        $batchCap = max(2, (int) $course->default_batch_capacity);

        $remaining = array_values(array_unique(array_filter(array_map(
            static fn ($v): string => strtoupper(trim((string) $v)),
            $employeeNiks
        ))));

        if ($remaining !== []) {
            $separatedNiks = Employee::query()
                ->separated()
                ->whereIn(DB::raw('UPPER(nik)'), $remaining)
                ->pluck('nik')
                ->map(static fn ($v): string => strtoupper(trim((string) $v)))
                ->flip()
                ->all();
            if ($separatedNiks !== []) {
                $remaining = array_values(array_filter(
                    $remaining,
                    static fn (string $n): bool => ! isset($separatedNiks[$n])
                ));
            }
        }

        $waves = [];
        $cursor = ($preferredStart ?? today()->addDays(3))->copy()->startOfDay();
        if ($cursor->lt(today())) {
            $cursor = today()->copy();
        }

        $empStations = Employee::query()
            ->whereIn(DB::raw('UPPER(nik)'), $remaining)
            ->pluck('station', 'nik')
            ->mapWithKeys(static fn ($s, $k): array => [strtoupper($k) => strtoupper(trim((string) ($s ?: 'CGK')))])
            ->all();

        $safetyLoop = 0;
        while ($remaining !== [] && $safetyLoop < 24) {
            $safetyLoop++;
            if ($cursor->isSunday()) {
                $cursor->addDay();
            }

            $end = $cursor->copy()->addDays($durationDays - 1);
            $waveNiks = [];
            $waveStations = [];
            $nextRemaining = [];

            foreach ($remaining as $nik) {
                if (count($waveNiks) >= $batchCap) {
                    $nextRemaining[] = $nik;

                    continue;
                }

                $candidateSet = array_merge($waveNiks, [$nik]);
                $check = $this->conflictService->assessCandidates(
                    $candidateSet,
                    $cursor->toDateString(),
                    $end->toDateString(),
                    $course->id
                );

                if ($check['ok']) {
                    $waveNiks[] = $nik;
                    $sta = $empStations[$nik] ?? 'CGK';
                    $waveStations[$sta] = ($waveStations[$sta] ?? 0) + 1;
                } else {
                    $nextRemaining[] = $nik;
                }
            }

            if ($waveNiks !== []) {
                ksort($waveStations);
                $waves[] = [
                    'wave' => count($waves) + 1,
                    'start_date' => $cursor->toDateString(),
                    'end_date' => $end->toDateString(),
                    'date_label' => $cursor->format('d M').'–'.$end->format('d M Y'),
                    'niks' => $waveNiks,
                    'stations' => $waveStations,
                ];
            }

            $remaining = $nextRemaining;
            $cursor = $end->copy()->addDay();
        }

        return $waves;
    }

    /**
     * Recomputes expiry dates, 3-month target dates, and statuses for a training course after its rule is updated.
     *
     * @return array{updated: int}
     */
    public function recalculateCourseExpiries(int $courseId, bool $forceFromCourseDate = false): array
    {
        $course = TrainingCourse::findOrFail($courseId);
        $todayStr = today()->toDateString();
        $leadMonths = max(1, (int) ($course->renewal_lead_months ?: 3));
        $soonStr = today()->addMonthsNoOverflow(max(3, $leadMonths))->toDateString();

        $updated = 0;

        EmployeeTraining::query()
            ->where(function ($q) use ($course): void {
                $q->where('training_course_id', $course->id)
                    ->orWhere('course_name', $course->name);
            })
            ->chunkById(500, function ($rows) use ($course, $forceFromCourseDate, $leadMonths, $todayStr, $soonStr, &$updated): void {
                $niks = $rows->pluck('employee_nik')
                    ->map(static fn ($v): string => strtoupper(trim((string) $v)))
                    ->filter()
                    ->unique()
                    ->values()
                    ->all();

                $empCompanyByNik = $niks !== []
                    ? Employee::query()
                        ->whereIn(DB::raw('UPPER(nik)'), $niks)
                        ->get(['nik', 'company', 'directorate'])
                        ->mapWithKeys(static fn (Employee $e): array => [
                            strtoupper(trim((string) $e->nik)) => $e->resolvedCompany(),
                        ])
                        ->all()
                    : [];

                foreach ($rows as $row) {
                    $row->training_course_id = $course->id;
                    $nikKey = strtoupper(trim((string) $row->employee_nik));
                    $company = TrainingCourse::normalizeCompanyCode($row->company) ?? ($empCompanyByNik[$nikKey] ?? null);
                    $validityMonths = $course->validityMonthsForCompany($company);

                    if (! $course->is_recurrent || ! $validityMonths) {
                        $row->target_next_date = null;
                        $row->save();
                        $updated++;

                        continue;
                    }

                    $baseDate = $row->last_recurrent_date ?? ($forceFromCourseDate ? $row->course_date : null);
                    if ($baseDate) {
                        $exp = $course->computeExpiryDate($baseDate, $company);
                        $row->expiry_date = $exp;
                        $row->target_next_date = $exp?->copy()->subMonthsNoOverflow($leadMonths);
                    } elseif ($row->expiry_date) {
                        $row->target_next_date = $row->expiry_date->copy()->subMonthsNoOverflow($leadMonths);
                    }

                    if ($row->last_recurrent_date && $row->course_date && $row->last_recurrent_date->gt($row->course_date)) {
                        $row->phase = EmployeeTraining::PHASE_RECURRENT;
                        $row->completion_count = max(2, (int) $row->completion_count);
                    }

                    if ($row->expiry_date && in_array($row->status, ['valid', 'expiring_soon', 'expired'], true)) {
                        $expStr = $row->expiry_date->toDateString();
                        $row->status = match (true) {
                            $expStr < $todayStr => 'expired',
                            $expStr <= $soonStr => 'expiring_soon',
                            default => 'valid',
                        };
                    }

                    $row->save();
                    $updated++;
                }
            });

        return ['updated' => $updated];
    }

    /**
     * Multi-station daily occupancy timeline showing booked TR/SPD/ASM/C/S vs station cap.
     *
     * @return array{dates: array<int, array<string, string>>, rows: array<int, array<string, mixed>>}
     */
    public function dailyConflictsTimeline(string $startDate, int $days = 14, ?string $stationFilter = null): array
    {
        $start = Carbon::parse($startDate)->startOfDay();
        $end = $start->copy()->addDays(max(1, $days) - 1);
        $startStr = $start->toDateString();
        $endStr = $end->toDateString();

        $stations = $stationFilter !== null && $stationFilter !== ''
            ? [strtoupper(trim($stationFilter))]
            : $this->allStations();

        if ($stations === []) {
            return ['dates' => [], 'rows' => []];
        }

        $empCounts = $this->conflictService->stationHeadcounts($stations);

        $dates = [];
        foreach (CarbonPeriod::create($start, $end) as $dt) {
            $dates[] = [
                'date' => $dt->toDateString(),
                'day' => $dt->format('D'),
                'short' => $dt->format('d/m'),
            ];
        }

        $awayMap = []; // [sta][date][nik] = code
        RosterScheduleRequest::query()
            ->whereIn(DB::raw('UPPER(station)'), $stations)
            ->whereIn('status', [RosterScheduleRequest::STATUS_PENDING, RosterScheduleRequest::STATUS_APPROVED])
            ->whereDate('start_date', '<=', $endStr)
            ->whereDate('end_date', '>=', $startStr)
            ->get(['station', 'employee_nik', 'target_code', 'start_date', 'end_date'])
            ->each(function (RosterScheduleRequest $r) use (&$awayMap, $startStr, $endStr): void {
                $sta = strtoupper(trim((string) $r->station));
                $nik = strtoupper(trim((string) $r->employee_nik));
                $s = max($startStr, $r->start_date->toDateString());
                $e = min($endStr, $r->end_date->toDateString());
                foreach (CarbonPeriod::create($s, $e) as $dt) {
                    $awayMap[$sta][$dt->toDateString()][$nik] = $r->target_code;
                }
            });

        $shiftLabels = ShiftCode::pluck('label', 'code')
            ->mapWithKeys(static fn ($lbl, $code): array => [strtoupper(trim((string) $code)) => (string) $lbl])
            ->all();

        $blockingCategories = [
            RosterEntry::CATEGORY_TRAINING,
            RosterEntry::CATEGORY_SPD,
            RosterEntry::CATEGORY_ASSESSMENT,
            RosterEntry::CATEGORY_CUTI,
            RosterEntry::CATEGORY_SAKIT,
        ];

        RosterEntry::query()
            ->whereIn(DB::raw('UPPER(station)'), $stations)
            ->whereDate('work_date', '>=', $startStr)
            ->whereDate('work_date', '<=', $endStr)
            ->whereNull('shift')
            ->get(['employee_id', 'station', 'work_date', 'shift_code', 'shift'])
            ->each(function (RosterEntry $re) use (&$awayMap, $shiftLabels, $blockingCategories): void {
                $code = strtoupper(trim((string) $re->shift_code));
                $cat = RosterEntry::categoryFor($re->shift, $re->shift_code, $shiftLabels[$code] ?? null);
                if (! in_array($cat, $blockingCategories, true)) {
                    return;
                }
                $sta = strtoupper(trim((string) $re->station));
                $nik = strtoupper(trim((string) $re->employee_id));
                $ds = $re->work_date->toDateString();
                if (! isset($awayMap[$sta][$ds][$nik])) {
                    $awayMap[$sta][$ds][$nik] = $code ?: $cat;
                }
            });

        $rows = [];
        foreach ($stations as $sta) {
            $hc = max(1, (int) ($empCounts[$sta] ?? 1));
            $cap = $this->conflictService->stationDailyCap($hc, null);
            $cells = [];
            $totalConflicts = 0;

            foreach ($dates as $d) {
                $occ = $awayMap[$sta][$d['date']] ?? [];
                $cnt = count($occ);
                $state = $cnt > $cap ? 'over' : ($cnt === $cap ? 'full' : ($cnt > 0 ? 'busy' : 'free'));
                if ($cnt >= $cap) {
                    $totalConflicts++;
                }
                $cells[$d['date']] = [
                    'count' => $cnt,
                    'cap' => $cap,
                    'state' => $state,
                    'codes' => array_count_values(array_values($occ)),
                ];
            }

            $rows[] = [
                'station' => $sta,
                'headcount' => $hc,
                'cap' => $cap,
                'busy_days' => $totalConflicts,
                'cells' => $cells,
            ];
        }

        return [
            'dates' => $dates,
            'rows' => $rows,
        ];
    }
}

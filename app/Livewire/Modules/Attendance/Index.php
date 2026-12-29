<?php

namespace App\Livewire\Modules\Attendance;

use App\Exports\AttendanceExport;
use App\Models\AssetAssignment;
use App\Models\AttendanceRecord;
use App\Models\CbmStation;
use App\Models\Division;
use App\Models\Employee;
use App\Models\JobCrew;
use App\Models\RosterEntry;
use App\Services\Attendance\AttendanceImporter;
use App\Services\Attendance\AttendanceScorer;
use App\Services\Master\MasterSettings;
use App\Support\ScrollPaginator;
use Carbon\Carbon;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Collection;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Attendance & Discipline: who is diligent, punctual, often sick, on leave too much or late - per week, month, quarter or year.
 * Everyone with attendance.view sees their own scope (station and team); registry.view_all sees all.
 * Clicking a person opens their profile: attendance days, man hours worked (from the job crew) and assets held.
 */
class Index extends Component
{
    use WithFileUploads, WithPagination;

    #[Url(as: 'p')]
    public string $kind = 'month';        // week | month | quarter | year

    #[Url(as: 'tab')]
    public string $tab = 'overview';      // overview | sakit | cuti | alpa | resign

    #[Url(as: 'd')]
    public string $date = '';

    #[Url(as: 'sta')]
    public string $station = '';

    #[Url(as: 'div')]
    public string $divisionFilter = '';

    #[Url(as: 'spv')]
    public string $supervisorFilter = '';

    #[Url(as: 'f')]
    public string $flag = '';

    #[Url(as: 'q')]
    public string $search = '';

    #[Url]
    public int $perPage = 25;

    public string $sort = 'on_time';

    public string $dir = 'asc';

    public ?string $selected = null;

    public $file = null;

    public bool $isImportModalOpen = false;

    // Quick Record Attendance Modal
    public bool $showRecordModal = false;

    public string $recordNik = '';

    public string $recordDateFrom = '';

    public string $recordDateTo = '';

    public string $recordStatus = 'sakit';

    public string $recordNotes = '';

    // Resign Modal
    public bool $showResignModal = false;

    public ?int $resignEmployeeId = null;

    public string $resignNik = '';

    public string $resignDate = '';

    public string $resignReason = '';

    public string $resignNotes = '';

    public function mount(): void
    {
        abort_unless(auth()->user()?->can('attendance.view'), 403);
        $this->date = $this->date ?: now()->startOfMonth()->toDateString();
        $this->recordDateFrom = now()->toDateString();
        $this->recordDateTo = now()->toDateString();
        $this->resignDate = now()->toDateString();
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingStation(): void
    {
        $this->resetPage();
    }

    public function updatingDivisionFilter(): void
    {
        $this->resetPage();
    }

    public function updatingSupervisorFilter(): void
    {
        $this->resetPage();
    }

    public function updatingFlag(): void
    {
        $this->resetPage();
    }

    public function updatedPerPage(): void
    {
        $perPage = (int) $this->perPage;
        $this->perPage = in_array($perPage, [15, 25, 50, 100, 1000], true) ? $perPage : 25;
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        if ($this->seesAll()) {
            $this->station = '';
        }
        $this->divisionFilter = '';
        $this->supervisorFilter = '';
        $this->flag = '';
        $this->search = '';
        $this->selected = null;
        $this->resetPage();
    }

    private function seesAll(): bool
    {
        $user = auth()->user();

        return $user !== null && CbmStation::hrStationsForUser($user) === null;
    }

    /** @return array{0: ?array<int, string>, 1: ?string} */
    private function scope(): array
    {
        $user = auth()->user();
        $hrStations = CbmStation::hrStationsForUser($user);
        if ($hrStations === null) {
            return [$this->station !== '' ? [strtoupper($this->station)] : null, null];
        }

        return [$hrStations, app(MasterSettings::class)->teamForDivision($user->division_id)];
    }

    private function range(): array
    {
        $d = Carbon::parse($this->date ?: now());

        return match ($this->kind) {
            'week' => [$d->copy()->startOfWeek(Carbon::MONDAY), $d->copy()->endOfWeek(Carbon::SUNDAY)->startOfDay()],
            'year' => [$d->copy()->startOfYear(), $d->copy()->endOfYear()->startOfDay()],
            'quarter' => [$d->copy()->firstOfQuarter(), $d->copy()->lastOfQuarter()->startOfDay()],
            default => [$d->copy()->startOfMonth(), $d->copy()->endOfMonth()->startOfDay()],
        };
    }

    public function setKind(string $kind): void
    {
        $this->kind = in_array($kind, ['week', 'month', 'quarter', 'year'], true) ? $kind : 'month';
        $this->selected = null;
        $this->resetPage();
    }

    public function setTab(string $tab): void
    {
        $this->tab = in_array($tab, ['overview', 'summary', 'sakit', 'cuti', 'alpa', 'resign'], true) ? $tab : 'overview';
        $this->selected = null;
        $this->resetPage();
    }

    public function move(int $steps): void
    {
        $d = Carbon::parse($this->date);
        $next = match ($this->kind) {
            'week' => $d->addWeeks($steps),
            'year' => $d->addYears($steps),
            'quarter' => $d->addMonthsNoOverflow(3 * $steps),
            default => $d->addMonthsNoOverflow($steps),
        };
        $this->date = $next->toDateString();
        $this->selected = null;
        $this->resetPage();
    }

    public function sortBy(string $key): void
    {
        $this->dir = $this->sort === $key && $this->dir === 'asc' ? 'desc' : 'asc';
        $this->sort = $key;
        $this->resetPage();
    }

    public function pick(?string $nik): void
    {
        $this->selected = $this->selected === $nik ? null : $nik;
    }

    public function openRecordModal(?string $nik = null, string $status = 'sakit'): void
    {
        abort_unless(auth()->user()->can('attendance.manage') || auth()->user()->can('hr.manage'), 403);
        $this->recordNik = $nik ?? '';
        $this->recordStatus = in_array($status, ['sakit', 'cuti', 'izin', 'alpa', 'hadir'], true) ? $status : 'sakit';
        $this->recordDateFrom = $this->recordDateFrom ?: now()->toDateString();
        $this->recordDateTo = $this->recordDateTo ?: now()->toDateString();
        $this->recordNotes = '';
        $this->showRecordModal = true;
    }

    public function closeRecordModal(): void
    {
        $this->showRecordModal = false;
        $this->resetValidation();
    }

    public function saveRecord(): void
    {
        abort_unless(auth()->user()->can('attendance.manage') || auth()->user()->can('hr.manage'), 403);
        $this->validate([
            'recordNik' => ['required', 'exists:employees,nik'],
            'recordDateFrom' => ['required', 'date'],
            'recordDateTo' => ['required', 'date', 'after_or_equal:recordDateFrom'],
            'recordStatus' => ['required', 'in:sakit,cuti,izin,alpa,hadir'],
            'recordNotes' => ['nullable', 'string', 'max:500'],
        ], [], [
            'recordNik' => 'Employee',
            'recordDateFrom' => 'Start date',
            'recordDateTo' => 'End date',
            'recordStatus' => 'Attendance status',
            'recordNotes' => 'Notes',
        ]);

        $employee = Employee::where('nik', $this->recordNik)->firstOrFail();
        $cur = Carbon::parse($this->recordDateFrom);
        $end = Carbon::parse($this->recordDateTo);
        $saved = 0;

        $code = match ($this->recordStatus) {
            'sakit' => 'S',
            'cuti' => 'C',
            'izin' => 'I',
            'alpa' => 'A',
            'hadir' => 'H',
            default => 'H',
        };

        while ($cur->lte($end)) {
            AttendanceRecord::updateOrCreate(
                [
                    'employee_nik' => $employee->nik,
                    'work_date' => $cur->toDateString(),
                ],
                [
                    'employee_name' => $employee->name,
                    'station' => $employee->station ?? 'CGK',
                    'status_code' => $code,
                    'status_group' => $this->recordStatus,
                    'late_minutes' => 0,
                    'source' => 'manual',
                    'notes' => $this->recordNotes ?: null,
                ]
            );
            $saved++;
            $cur->addDay();
        }

        $statusLabel = match ($this->recordStatus) {
            'sakit' => 'sick leave',
            'cuti' => 'leave',
            'izin' => 'permit',
            'alpa' => 'absent',
            default => 'present',
        };

        $this->showRecordModal = false;
        $this->dispatch('notify', [
            'icon' => 'success',
            'message' => "Saved {$saved} day(s) of {$statusLabel} for {$employee->name}.",
        ]);
    }

    public function openResignModal(?int $id = null, ?string $nik = null): void
    {
        abort_unless(auth()->user()->can('attendance.manage') || auth()->user()->can('hr.manage'), 403);
        $this->resignEmployeeId = $id;
        $this->resignNik = $nik ?? '';
        if ($id) {
            $e = Employee::find($id);
            if ($e) {
                $this->resignNik = $e->nik;
                $this->resignDate = $e->resign_date ? $e->resign_date->toDateString() : now()->toDateString();
                $this->resignReason = $e->resign_reason ?? '';
                $this->resignNotes = $e->notes ?? '';
            }
        } else {
            $this->resignDate = now()->toDateString();
            $this->resignReason = '';
            $this->resignNotes = '';
        }
        $this->showResignModal = true;
    }

    public function closeResignModal(): void
    {
        $this->showResignModal = false;
        $this->resetValidation();
    }

    public function saveResign(): void
    {
        abort_unless(auth()->user()->can('attendance.manage') || auth()->user()->can('hr.manage'), 403);
        $this->validate([
            'resignNik' => ['required_without:resignEmployeeId', 'nullable', 'exists:employees,nik'],
            'resignDate' => ['required', 'date'],
            'resignReason' => ['required', 'string', 'max:255'],
            'resignNotes' => ['nullable', 'string', 'max:1000'],
        ], [], [
            'resignNik' => 'Employee',
            'resignDate' => 'Resign date',
            'resignReason' => 'Resign reason',
            'resignNotes' => 'Notes',
        ]);

        $employee = $this->resignEmployeeId
            ? Employee::findOrFail($this->resignEmployeeId)
            : Employee::where('nik', $this->resignNik)->firstOrFail();

        $employee->update([
            'status' => 'Resign',
            'resign_date' => $this->resignDate,
            'resign_reason' => $this->resignReason,
            'notes' => $this->resignNotes ?: $employee->notes,
        ]);

        $this->showResignModal = false;
        $this->dispatch('notify', [
            'icon' => 'success',
            'message' => "{$employee->name} has been marked as Resigned.",
        ]);
    }

    public function revertResign(int $id): void
    {
        abort_unless(auth()->user()->can('attendance.manage') || auth()->user()->can('hr.manage'), 403);
        $employee = Employee::findOrFail($id);
        $employee->update([
            'status' => 'Aktif',
            'resign_date' => null,
            'resign_reason' => null,
        ]);

        $this->dispatch('notify', [
            'icon' => 'success',
            'message' => "Restored {$employee->name} status to Active.",
        ]);
    }

    public function exportExcel()
    {
        [$from, $to] = $this->range();
        [$stations, $team] = $this->scope();
        $divId = $this->divisionFilter !== '' ? (int) $this->divisionFilter : null;
        $spv = $this->supervisorFilter !== '' ? $this->supervisorFilter : null;
        $filename = sprintf('Attendance Pivot %s %s %s.xlsx', str_replace('_', ' ', $this->tab), $from->format('Ymd'), $to->format('Ymd'));

        return Excel::download(new AttendanceExport($from, $to, $stations, $team, $this->tab, $divId, $spv), $filename);
    }

    public function exportCsv(AttendanceScorer $scorer)
    {
        [$from, $to] = $this->range();
        [$stations, $team] = $this->scope();
        $result = $scorer->build($from, $to, $stations, $team);
        $divId = $this->divisionFilter !== '' ? (int) $this->divisionFilter : null;
        $spv = $this->supervisorFilter !== '' ? $this->supervisorFilter : null;

        $filterDiv = function (Collection $col) use ($divId, $spv): Collection {
            if ($divId !== null) {
                $col = $col->filter(fn ($r): bool => (int) ($r['division_id'] ?? 0) === $divId);
            }
            if ($spv !== null && $spv !== '') {
                $supFilter = strtoupper(trim($spv));
                $col = $col->filter(function ($r) use ($supFilter): bool {
                    $empSpv = strtoupper(trim((string) ($r['supervisor'] ?? '')));

                    return $empSpv === $supFilter;
                });
            }

            return $col->values();
        };

        $filename = sprintf('Presensi %s %s %s.csv', str_replace('_', ' ', $this->tab), $from->format('Ymd'), $to->format('Ymd'));

        return response()->streamDownload(function () use ($result, $filterDiv) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");

            if ($this->tab === 'sakit') {
                fputcsv($handle, ['ID', 'Name', 'Atasan Langsung', 'Division', 'Station', 'Position', 'Team', 'Sick Days', 'Sick Dates', 'Notes', 'Limit Status']);
                foreach ($filterDiv($result['sakit_list']) as $s) {
                    fputcsv($handle, [
                        $s['nik'],
                        $s['name'],
                        $s['supervisor'] ?? '-',
                        $s['division'] ?? '-',
                        $s['station'],
                        $s['position'] ?? '-',
                        $s['team'],
                        $s['count'],
                        implode(', ', $s['dates']),
                        implode('; ', $s['notes']),
                        $s['exceeded_limit'] ? 'Exceeded Limit' : 'Within Limit',
                    ]);
                }
            } elseif ($this->tab === 'cuti') {
                fputcsv($handle, ['ID', 'Name', 'Atasan Langsung', 'Division', 'Station', 'Position', 'Team', 'Leave Days', 'Leave Dates', 'Notes', 'Limit Status']);
                foreach ($filterDiv($result['cuti_list']) as $c) {
                    fputcsv($handle, [
                        $c['nik'],
                        $c['name'],
                        $c['supervisor'] ?? '-',
                        $c['division'] ?? '-',
                        $c['station'],
                        $c['position'] ?? '-',
                        $c['team'],
                        $c['count'],
                        implode(', ', $c['dates']),
                        implode('; ', $c['notes']),
                        $c['exceeded_limit'] ? 'Exceeded Limit' : 'Within Limit',
                    ]);
                }
            } elseif ($this->tab === 'alpa') {
                fputcsv($handle, ['ID', 'Name', 'Atasan Langsung', 'Division', 'Station', 'Position', 'Team', 'Absent Days', 'Absent Dates', 'Notes']);
                foreach ($filterDiv($result['alpa_list']) as $a) {
                    fputcsv($handle, [
                        $a['nik'],
                        $a['name'],
                        $a['supervisor'] ?? '-',
                        $a['division'] ?? '-',
                        $a['station'],
                        $a['position'] ?? '-',
                        $a['team'],
                        $a['count'],
                        implode(', ', $a['dates']),
                        implode('; ', $a['notes']),
                    ]);
                }
            } elseif ($this->tab === 'resign') {
                fputcsv($handle, ['ID', 'Name', 'Division', 'Station', 'Position', 'Join Date', 'Resign Date', 'Tenure', 'Reason', 'Notes']);
                foreach ($filterDiv($result['resign_list']) as $r) {
                    fputcsv($handle, [
                        $r['nik'],
                        $r['name'],
                        $r['division'] ?? $r['department'],
                        $r['station'],
                        $r['job_title'],
                        $r['join_date'] ?? '–',
                        $r['resign_date'] ?? '–',
                        $r['tenure'],
                        $r['resign_reason'],
                        $r['notes'] ?? '',
                    ]);
                }
            } else {
                fputcsv($handle, ['ID', 'Name', 'Atasan Langsung', 'Division', 'Station', 'Position', 'Team', 'Work Days', 'Present', 'On Time (%)', 'Late', 'Late (min)', 'Sick', 'Leave', 'Absent', 'Man Hours', 'Discipline Flags']);
                foreach ($filterDiv($result['rows']) as $r) {
                    $flagNames = array_map(fn ($f) => AttendanceScorer::FLAGS[$f] ?? $f, $r['flags']);
                    fputcsv($handle, [
                        $r['nik'],
                        $r['name'],
                        $r['supervisor'] ?? '-',
                        $r['division'] ?? '-',
                        $r['station'],
                        $r['position'] ?? '-',
                        $r['team'],
                        $r['working'],
                        $r['present'],
                        $r['on_time'] !== null ? $r['on_time'].'%' : '–',
                        $r['late'],
                        $r['late_minutes'],
                        $r['sick'],
                        $r['leave'],
                        $r['absent'],
                        $r['man_hours'],
                        implode(', ', $flagNames),
                    ]);
                }
            }

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function openImportModal(): void
    {
        $this->file = null;
        $this->resetErrorBag();
        $this->isImportModalOpen = true;
    }

    public function closeImportModal(): void
    {
        $this->file = null;
        $this->resetErrorBag();
        $this->isImportModalOpen = false;
    }

    public function importFile(AttendanceImporter $importer): void
    {
        abort_unless(auth()->user()->can('attendance.manage'), 403);
        $this->validate(['file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:20480']], [], ['file' => 'attendance file']);

        try {
            $stats = $importer->import($this->file->getRealPath());
        } catch (\Throwable $e) {
            $this->addError('file', $e->getMessage());

            return;
        }
        $this->file = null;
        $this->isImportModalOpen = false;
        $msg = "{$stats['saved']} attendance day(s) imported".($stats['late'] ? ", {$stats['late']} late arrival(s)" : '').'.';
        if ($stats['unknown_status']) {
            $msg .= ' Unrecognized status codes: '.collect($stats['unknown_status'])->take(4)->map(fn ($n, $k) => "$k ($n)")->implode(', ').'.';
        }
        $this->dispatch('notify', ['icon' => $stats['saved'] ? 'success' : 'warning', 'message' => $msg, 'timer' => 8000]);
    }

    public function render(AttendanceScorer $scorer)
    {
        [$from, $to] = $this->range();
        [$stations, $team] = $this->scope();
        $result = $scorer->build($from, $to, $stations, $team);

        $divFilter = $this->divisionFilter !== '' ? (int) $this->divisionFilter : null;
        $spvFilter = trim($this->supervisorFilter);
        $search = trim($this->search);

        $matchesDiv = fn (array $r): bool => $divFilter === null || (int) ($r['division_id'] ?? 0) === $divFilter;
        $matchesSpv = fn (array $r): bool => $spvFilter === '' || strtoupper(trim((string) ($r['supervisor'] ?? ''))) === strtoupper($spvFilter);
        $matchesSearch = fn (array $r): bool => $search === ''
            || stripos(($r['name'] ?? '').' '.($r['nik'] ?? '').' '.($r['division'] ?? '').' '.($r['position'] ?? '').' '.($r['supervisor'] ?? '').' '.($r['resign_reason'] ?? ''), $search) !== false;

        $rows = $result['rows']
            ->filter($matchesDiv)
            ->filter($matchesSpv)
            ->when($this->flag !== '', fn ($c) => $c->filter(fn ($r) => in_array($this->flag, $r['flags'], true)))
            ->filter($matchesSearch);
        $key = in_array($this->sort, ['nik', 'name', 'division', 'station', 'position', 'on_time', 'working', 'late', 'sick', 'leave', 'absent', 'man_hours'], true) ? $this->sort : 'on_time';
        $rows = $rows->sortBy(fn ($r) => $r[$key] ?? -1, SORT_NATURAL | SORT_FLAG_CASE, $this->dir === 'desc')->values();

        $sakitList = $result['sakit_list']->filter($matchesDiv)->filter($matchesSpv)->filter($matchesSearch)->values();
        $cutiList = $result['cuti_list']->filter($matchesDiv)->filter($matchesSpv)->filter($matchesSearch)->values();
        $alpaList = $result['alpa_list']->filter($matchesDiv)->filter($matchesSpv)->filter($matchesSearch)->values();
        $resignList = $result['resign_list']->filter($matchesDiv)->filter($matchesSearch)->values();

        $perPage = in_array((int) $this->perPage, [15, 25, 50, 100, 1000], true) ? (int) $this->perPage : 25;
        $pagedRows = $this->paginateCollection($rows, $perPage);
        $pagedSakit = $this->paginateCollection($sakitList, $perPage);
        $pagedCuti = $this->paginateCollection($cutiList, $perPage);
        $pagedAlpa = $this->paginateCollection($alpaList, $perPage);
        $pagedResign = $this->paginateCollection($resignList, $perPage);

        // Summary breakdowns over all staff in active division scope
        $scopedRows = $result['rows']->filter($matchesDiv);

        $buildGroupSummary = function (Collection $items, string $groupKey, string $labelField): Collection {
            return $items
                ->groupBy($groupKey)
                ->map(function ($g, $val) use ($labelField) {
                    return [
                        $labelField => $val ?: '-',
                        'people' => $g->count(),
                        'working' => $g->sum('working'),
                        'present' => $g->sum('present'),
                        'on_time' => ($k = $g->where('assumed', false)->whereNotNull('on_time'))->isEmpty() ? null : round($k->avg('on_time'), 1),
                        'late' => $g->sum('late'),
                        'sick' => $g->sum('sick'),
                        'leave' => $g->sum('leave'),
                        'permit' => $g->sum('permit'),
                        'absent' => $g->sum('absent'),
                        'training' => $g->sum('training'),
                        'assessment' => $g->sum('assessment'),
                        'not_present' => $g->sum('sick') + $g->sum('leave') + $g->sum('permit') + $g->sum('absent'),
                        'total_not_present' => $g->sum('sick') + $g->sum('leave') + $g->sum('permit') + $g->sum('absent') + $g->sum('training') + $g->sum('assessment'),
                        'flagged' => $g->filter(fn ($r) => array_diff($r['flags'], ['rajin']))->count(),
                        'diligent' => $g->filter(fn ($r) => in_array('rajin', $r['flags'], true))->count(),
                    ];
                })
                ->sortByDesc('people')
                ->values();
        };

        $bySupervisor = $buildGroupSummary($scopedRows, 'supervisor', 'supervisor');
        $byStation = $buildGroupSummary($scopedRows, 'station', 'station');

        $bySupervisorStation = $scopedRows
            ->groupBy(fn ($r) => ($r['supervisor'] ?: 'TANPA ATASAN').'|||'.($r['station'] ?: 'Unassigned'))
            ->map(function ($g, $key) {
                [$spv, $sta] = explode('|||', $key, 2);

                return [
                    'supervisor' => $spv,
                    'station' => $sta,
                    'people' => $g->count(),
                    'working' => $g->sum('working'),
                    'present' => $g->sum('present'),
                    'on_time' => ($k = $g->where('assumed', false)->whereNotNull('on_time'))->isEmpty() ? null : round($k->avg('on_time'), 1),
                    'late' => $g->sum('late'),
                    'sick' => $g->sum('sick'),
                    'leave' => $g->sum('leave'),
                    'permit' => $g->sum('permit'),
                    'absent' => $g->sum('absent'),
                    'training' => $g->sum('training'),
                    'assessment' => $g->sum('assessment'),
                    'not_present' => $g->sum('sick') + $g->sum('leave') + $g->sum('permit') + $g->sum('absent'),
                    'total_not_present' => $g->sum('sick') + $g->sum('leave') + $g->sum('permit') + $g->sum('absent') + $g->sum('training') + $g->sum('assessment'),
                ];
            })
            ->sortBy(fn ($r) => $r['supervisor'].' '.$r['station'])
            ->values();

        $supervisorOptions = Employee::query()
            ->whereNotNull('supervisor_name')
            ->where('supervisor_name', '!=', '')
            ->distinct()
            ->orderBy('supervisor_name')
            ->pluck('supervisor_name')
            ->map(fn (string $s): string => strtoupper(trim($s)))
            ->unique()
            ->values()
            ->all();

        $employeesList = Employee::query()
            ->orderBy('name')
            ->get(['id', 'nik', 'name', 'station', 'status']);

        $divisions = Division::where('status', 'Aktif')->orderBy('name')->get(['id', 'name']);

        $currentUser = auth()->user();
        $dailyCompliance = $currentUser && LeaderDailyCheckin::canAccess($currentUser)
            ? LeaderDailyCheckin::complianceSummaryForUser($currentUser, now()->toDateString())
            : null;

        return view('livewire.modules.attendance.index', [
            'dailyCompliance' => $dailyCompliance,
            'byStation' => $byStation,
            'bySupervisor' => $bySupervisor,
            'bySupervisorStation' => $bySupervisorStation,
            'supervisorOptions' => $supervisorOptions,
            'from' => $from,
            'to' => $to,
            'rows' => $rows,
            'pagedRows' => $pagedRows,
            'pagedSakit' => $pagedSakit,
            'pagedCuti' => $pagedCuti,
            'pagedAlpa' => $pagedAlpa,
            'pagedResign' => $pagedResign,
            'summary' => $result['summary'],
            'months' => $result['months'],
            'flags' => AttendanceScorer::FLAGS,
            'sakitList' => $sakitList,
            'cutiList' => $cutiList,
            'alpaList' => $alpaList,
            'resignList' => $resignList,
            'weeklyBreakdown' => $result['weekly_breakdown'],
            'limits' => $result['limits'],
            'stationOptions' => RosterEntry::query()->distinct()->orderBy('station')->pluck('station'),
            'divisions' => $divisions,
            'seesAll' => $this->seesAll(),
            'canManage' => auth()->user()->can('attendance.manage') || auth()->user()->can('hr.manage'),
            'canImport' => auth()->user()->can('attendance.manage'),
            'profile' => $this->selected ? $this->profile($this->selected, $from, $to) : null,
            'employeesList' => $employeesList,
        ])->layout('components.layouts.app', ['title' => 'Attendance & Discipline']);
    }

    private function paginateCollection(Collection $items, int $perPage): LengthAwarePaginator
    {
        return ScrollPaginator::fromCollection($items, $perPage);
    }

    /** Attendance days, hours worked on jobs and assets held for one person. */
    private function profile(string $nik, Carbon $from, Carbon $to): array
    {
        $fromStr = $from->toDateString();
        $toNextStr = $to->copy()->addDay()->toDateString();
        $employee = Employee::with(['division:id,name', 'position:id,name'])->where('nik', $nik)->first();
        $records = AttendanceRecord::where('employee_nik', $nik)
            ->where('work_date', '>=', $fromStr)->where('work_date', '<', $toNextStr)
            ->orderBy('work_date')->get();

        $crew = JobCrew::where('employee_ref', $nik)
            ->where('work_date', '>=', $fromStr)->where('work_date', '<', $toNextStr);

        return [
            'nik' => $nik,
            'name' => $employee?->name ?? $records->first()?->employee_name ?? $nik,
            'division' => $employee?->division?->name,
            'job_title' => $employee?->job_title ?: ($employee?->position?->name),
            'records' => $records,
            'hours' => round((float) (clone $crew)->sum('man_hour'), 1),
            'jobs' => (clone $crew)->count(),
            'assets' => $employee
                ? AssetAssignment::with('asset')->where('employee_id', $employee->id)->whereNull('returned_at')->get()
                : collect(),
        ];
    }
}

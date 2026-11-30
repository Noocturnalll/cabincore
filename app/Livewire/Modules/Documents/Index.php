<?php

namespace App\Livewire\Modules\Documents;

use App\Exports\EmployeeDocumentExport;
use App\Exports\IdCardPasTemplateExport;
use App\Models\Division;
use App\Models\Employee;
use App\Models\RegistryRecord;
use App\Models\TrainingCourse;
use App\Services\Hr\HrExcelImporter;
use App\Support\ExpiryStatus;
use Carbon\Carbon;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Dokumen & Pas: unified sub-module combining Airport Pass, ID Card, and Passport
 * into 3 tabs synchronized with Employee Database and excluded for separated staff.
 */
class Index extends Component
{
    use WithFileUploads, WithPagination;

    #[Url]
    public string $tab = 'pas'; // pas | id_card | passport

    #[Url(as: 'q')]
    public string $search = '';

    #[Url(as: 'company')]
    public string $companyFilter = '';

    #[Url(as: 'division')]
    public string $divisionFilter = '';

    #[Url(as: 'station')]
    public string $stationFilter = '';

    #[Url(as: 'status')]
    public string $urgencyFilter = ''; // '' | urgent | expired | expiring | missing | safe

    #[Url]
    public int $perPage = 1000;

    // PAS Create / Edit Modal
    public bool $isPasModalOpen = false;

    public ?int $pasRecordId = null;

    public ?int $pasDivisionId = null;

    public string $pasNik = '';

    public string $pasHolder = '';

    public string $pasAirport = '';

    public string $pasNo = '';

    public string $pasCodes = '';

    public string $pasType = 'Tetap';

    public ?string $pasValidUntil = null;

    public ?string $pasNotes = null;

    // Employee Document (ID Card / Passport) Edit Modal
    public bool $isEmpDocModalOpen = false;

    public ?int $docEmpId = null;

    public string $docMode = 'id_card'; // id_card | passport

    public string $docEmpNik = '';

    public string $docEmpName = '';

    public ?string $docNumber = null;

    public ?string $docExpiry = null;

    // Import Modal
    public bool $isImportOpen = false;

    public $importFile = null;

    public function mount(): void
    {
        abort_unless($this->canView(), 403);
        if (! in_array($this->tab, ['pas', 'id_card', 'passport'], true)) {
            $this->tab = 'pas';
        }
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingCompanyFilter(): void
    {
        $this->resetPage();
    }

    public function updatingDivisionFilter(): void
    {
        $this->resetPage();
    }

    public function updatingStationFilter(): void
    {
        $this->resetPage();
    }

    public function updatingUrgencyFilter(): void
    {
        $this->resetPage();
    }

    public function updatedPerPage(): void
    {
        $perPage = (int) $this->perPage;
        $this->perPage = in_array($perPage, [15, 25, 50, 100, 1000], true) ? $perPage : 1000;
        $this->resetPage();
    }

    public function setTab(string $tab): void
    {
        $this->tab = in_array($tab, ['pas', 'id_card', 'passport'], true) ? $tab : 'pas';
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->companyFilter = '';
        $this->divisionFilter = '';
        $this->stationFilter = '';
        $this->urgencyFilter = '';
        $this->resetPage();
    }

    public function updatedPasNik(mixed $value): void
    {
        $clean = strtoupper(trim((string) $value));
        if ($clean === '') {
            return;
        }

        $emp = Employee::query()
            ->active()
            ->whereRaw('UPPER(TRIM(nik)) = ?', [$clean])
            ->first();

        if (! $emp) {
            return;
        }

        if (trim($this->pasHolder) === '') {
            $this->pasHolder = $emp->name;
        }
        if (trim($this->pasAirport) === '' && $emp->station) {
            $this->pasAirport = strtoupper(trim((string) $emp->station));
        }
        if ($this->pasDivisionId === null && $this->seesAll() && $emp->division_id) {
            $this->pasDivisionId = $emp->division_id;
        }
    }

    public function openCreatePasModal(): void
    {
        abort_unless($this->canManage(), 403);
        $this->resetPasForm();
        $this->pasDivisionId = $this->seesAll() ? null : auth()->user()?->division_id;
        $this->pasValidUntil = now()->addYear()->toDateString();
        $this->isPasModalOpen = true;
    }

    public function openEditPasModal(int $recordId): void
    {
        abort_unless($this->canManage(), 403);

        $rec = RegistryRecord::where('module', 'pas')->findOrFail($recordId);
        $allowed = $this->allowedDivisionIds();
        if ($allowed !== null && ! in_array((int) $rec->division_id, $allowed, true)) {
            abort(403);
        }

        $this->pasRecordId = $rec->id;
        $this->pasDivisionId = $rec->division_id;
        $this->pasNik = (string) ($rec->data['nik'] ?? '');
        $this->pasHolder = (string) ($rec->data['holder'] ?? $rec->title ?? '');
        $this->pasAirport = (string) ($rec->data['airport'] ?? '');
        $this->pasNo = (string) ($rec->data['pas_no'] ?? '');
        $this->pasCodes = (string) ($rec->data['codes'] ?? '');
        $this->pasType = (string) ($rec->data['pas_type'] ?? 'Tetap');
        $this->pasValidUntil = $rec->due_date?->format('Y-m-d') ?? ($rec->data['valid_until'] ?? null);
        $this->pasNotes = $rec->data['notes'] ?? null;
        $this->resetErrorBag();
        $this->isPasModalOpen = true;
    }

    public function savePasRecord(HrExcelImporter $importer): void
    {
        abort_unless($this->canManage(), 403);

        $allowed = $this->allowedDivisionIds();
        $this->validate([
            'pasDivisionId' => ['nullable', 'integer', 'exists:divisions,id', $allowed === null ? 'nullable' : Rule::in($allowed)],
            'pasNik' => ['nullable', 'string', 'max:50'],
            'pasHolder' => ['required', 'string', 'max:255'],
            'pasAirport' => ['required', 'string', 'max:12'],
            'pasNo' => ['nullable', 'string', 'max:50'],
            'pasCodes' => ['nullable', 'string', 'max:50'],
            'pasType' => ['nullable', Rule::in(['Tetap', 'Sementara'])],
            'pasValidUntil' => ['required', 'date'],
            'pasNotes' => ['nullable', 'string', 'max:1000'],
        ]);

        $cleanNik = strtoupper(trim($this->pasNik));
        $emp = $cleanNik !== '' ? Employee::whereRaw('UPPER(TRIM(nik)) = ?', [$cleanNik])->first() : null;
        $resolvedDivId = $this->pasDivisionId ?: ($emp?->division_id ?? ($allowed[0] ?? auth()->user()?->division_id));
        $cleanAirport = strtoupper(trim($this->pasAirport));
        $cleanCodes = trim($this->pasCodes) !== '' ? $importer->pasCodes($this->pasCodes) : null;
        $dueStr = Carbon::parse((string) $this->pasValidUntil)->toDateString();

        $existing = $this->pasRecordId
            ? RegistryRecord::where('module', 'pas')->findOrFail($this->pasRecordId)
            : ($cleanNik !== ''
                ? RegistryRecord::where('module', 'pas')
                    ->whereIn('data->nik', array_values(array_unique([$cleanNik, strtolower($cleanNik), trim($this->pasNik)])))
                    ->first()
                : null);

        $oldData = is_array($existing?->data) ? $existing->data : [];
        $mergedData = array_merge($oldData, [
            'nik' => $cleanNik !== '' ? ($emp?->nik ?: $cleanNik) : ($oldData['nik'] ?? null),
            'holder' => trim($this->pasHolder),
            'airport' => $cleanAirport,
            'codes' => $cleanCodes ?: ($oldData['codes'] ?? null),
            'pas_no' => trim($this->pasNo) !== '' ? trim($this->pasNo) : null,
            'pas_type' => $this->pasType ?: 'Tetap',
            'valid_until' => $dueStr,
            'notes' => $this->pasNotes !== null && trim($this->pasNotes) !== '' ? trim($this->pasNotes) : null,
        ]);

        $payload = [
            'module' => 'pas',
            'division_id' => $resolvedDivId,
            'title' => trim($this->pasHolder),
            'due_date' => $dueStr,
            'data' => array_filter($mergedData, static fn ($v): bool => $v !== null && $v !== ''),
        ];

        if ($existing) {
            $existing->update($payload);
            $msg = 'Airport Pass record updated.';
        } else {
            RegistryRecord::create($payload + ['created_by' => auth()->id()]);
            $msg = 'Airport Pass record created.';
        }

        $this->closePasModal();
        $this->dispatch('notify', ['icon' => 'success', 'message' => $msg]);
    }

    public function deletePasRecord(int $recordId): void
    {
        abort_unless($this->canManage(), 403);
        $rec = RegistryRecord::where('module', 'pas')->findOrFail($recordId);
        $allowed = $this->allowedDivisionIds();
        if ($allowed !== null && ! in_array((int) $rec->division_id, $allowed, true)) {
            abort(403);
        }

        $rec->delete();
        $this->dispatch('notify', ['icon' => 'success', 'message' => 'Airport Pass record deleted.']);
    }

    public function closePasModal(): void
    {
        $this->isPasModalOpen = false;
        $this->resetPasForm();
    }

    private function resetPasForm(): void
    {
        $this->reset([
            'pasRecordId', 'pasDivisionId', 'pasNik', 'pasHolder', 'pasAirport',
            'pasNo', 'pasCodes', 'pasValidUntil', 'pasNotes',
        ]);
        $this->pasType = 'Tetap';
        $this->resetErrorBag();
    }

    public function openEditEmployeeDocModal(int $employeeId, string $mode): void
    {
        abort_unless($this->canManage(), 403);
        $mode = $mode === 'passport' ? 'passport' : 'id_card';

        $emp = Employee::query()
            ->active()
            ->when($this->allowedDivisionIds() !== null, fn ($q) => $q->whereIn('division_id', $this->allowedDivisionIds()))
            ->findOrFail($employeeId);

        $this->docEmpId = $emp->id;
        $this->docMode = $mode;
        $this->docEmpNik = $emp->nik;
        $this->docEmpName = $emp->name;
        $this->docNumber = $mode === 'passport' ? $emp->passport_no : $emp->id_card_no;
        $this->docExpiry = ($mode === 'passport' ? $emp->passport_expiry : $emp->id_card_expiry)?->format('Y-m-d');
        $this->resetErrorBag();
        $this->isEmpDocModalOpen = true;
    }

    public function saveEmployeeDocModal(): void
    {
        abort_unless($this->canManage(), 403);
        $emp = Employee::query()
            ->active()
            ->when($this->allowedDivisionIds() !== null, fn ($q) => $q->whereIn('division_id', $this->allowedDivisionIds()))
            ->findOrFail((int) $this->docEmpId);

        $this->validate([
            'docNumber' => ['nullable', 'string', 'max:50'],
            'docExpiry' => $this->docMode === 'passport'
                ? ['nullable', 'required_with:docNumber', 'date']
                : ['nullable', 'date'],
        ], [
            'docExpiry.required_with' => 'Passport expiry date is required when a passport number is entered.',
        ]);

        if ($this->docMode === 'passport') {
            $emp->update([
                'passport_no' => $this->docNumber !== null && trim($this->docNumber) !== '' ? trim($this->docNumber) : null,
                'passport_expiry' => ($this->docNumber !== null && trim($this->docNumber) !== '') || $this->docExpiry ? ($this->docExpiry ?: null) : null,
            ]);
            $msg = "Passport updated for {$emp->name}.";
        } else {
            $emp->update([
                'id_card_no' => $this->docNumber !== null && trim($this->docNumber) !== '' ? trim($this->docNumber) : null,
                'id_card_expiry' => $this->docExpiry ?: null,
            ]);
            $msg = "ID Card updated for {$emp->name}.";
        }

        $this->closeEmpDocModal();
        $this->dispatch('notify', ['icon' => 'success', 'message' => $msg]);
    }

    public function closeEmpDocModal(): void
    {
        $this->isEmpDocModalOpen = false;
        $this->reset(['docEmpId', 'docEmpNik', 'docEmpName', 'docNumber', 'docExpiry']);
        $this->docMode = 'id_card';
        $this->resetErrorBag();
    }

    public function quickExtendPas(int $recordId, int $months = 12): void
    {
        abort_unless($this->canManage(), 403);
        $months = in_array($months, [6, 12, 24], true) ? $months : 12;

        $rec = RegistryRecord::where('module', 'pas')->findOrFail($recordId);
        $allowed = $this->allowedDivisionIds();
        if ($allowed !== null && ! in_array((int) $rec->division_id, $allowed, true)) {
            abort(403);
        }

        $today = today()->startOfDay();
        $currentDue = $rec->due_date?->copy()->startOfDay()
            ?? (! empty($rec->data['valid_until']) ? Carbon::parse((string) $rec->data['valid_until'])->startOfDay() : null);
        $base = ($currentDue && $currentDue->gt($today)) ? $currentDue : $today;
        $newDate = $base->addMonthsNoOverflow($months)->toDateString();

        $data = is_array($rec->data) ? $rec->data : [];
        $data['valid_until'] = $newDate;

        $rec->update([
            'due_date' => $newDate,
            'data' => $data,
        ]);

        $this->dispatch('notify', ['icon' => 'success', 'message' => "{$rec->title} Airport Pass extended until {$newDate}."]);
    }

    public function quickExtendEmployeeDoc(int $employeeId, string $mode, int $months = 12): void
    {
        abort_unless($this->canManage(), 403);
        $months = in_array($months, [6, 12, 24], true) ? $months : 12;
        $mode = $mode === 'passport' ? 'passport' : 'id_card';

        $emp = Employee::query()
            ->active()
            ->when($this->allowedDivisionIds() !== null, fn ($q) => $q->whereIn('division_id', $this->allowedDivisionIds()))
            ->findOrFail($employeeId);

        $today = today()->startOfDay();
        $current = ($mode === 'passport' ? $emp->passport_expiry : $emp->id_card_expiry)?->copy()->startOfDay();
        $base = ($current && $current->gt($today)) ? $current : $today;
        $newDate = $base->addMonthsNoOverflow($months)->toDateString();

        if ($mode === 'passport') {
            $emp->update(['passport_expiry' => $newDate]);
        } else {
            $emp->update(['id_card_expiry' => $newDate]);
        }

        $label = $mode === 'passport' ? 'Passport' : 'ID Card';
        $this->dispatch('notify', ['icon' => 'success', 'message' => "{$emp->name} {$label} extended until {$newDate}."]);
    }

    public function openImport(): void
    {
        abort_unless($this->canManage(), 403);
        $this->importFile = null;
        $this->resetErrorBag();
        $this->isImportOpen = true;
    }

    public function closeImport(): void
    {
        $this->importFile = null;
        $this->isImportOpen = false;
        $this->resetErrorBag();
    }

    public function importExcel(HrExcelImporter $importer): void
    {
        abort_unless($this->canManage(), 403);
        $this->validate([
            'importFile' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:20480'],
        ]);

        try {
            $stats = $importer->autoImport($this->importFile->getRealPath(), false, false);
            $this->closeImport();
            $this->resetPage();

            if (($stats['type'] ?? '') === 'id_card_pas') {
                $message = "Import completed: {$stats['updated']} ID Card / Passport row(s) and {$stats['pas_updated']} Airport Pass record(s) synced.";
            } elseif (($stats['type'] ?? '') === 'pasban') {
                $message = "Import completed: {$stats['pas']} Airport Pass and {$stats['passports']} Passport record(s) processed.";
            } else {
                $message = 'Document Excel import completed.';
            }

            $this->dispatch('notify', ['icon' => 'success', 'message' => $message]);
        } catch (\Throwable $e) {
            $this->dispatch('notify', ['icon' => 'error', 'message' => 'Import failed: '.$e->getMessage()]);
        }
    }

    public function downloadTemplate(): BinaryFileResponse
    {
        abort_unless($this->canView(), 403);

        return Excel::download(
            new IdCardPasTemplateExport(
                $this->allowedDivisionIds(),
                $this->divisionFilter,
                $this->stationFilter
            ),
            'id_card_and_pas_template_'.date('Y-m-d').'.xlsx'
        );
    }

    public function exportExcel(): BinaryFileResponse
    {
        abort_unless($this->canView(), 403);

        return Excel::download(
            new EmployeeDocumentExport(
                $this->tab,
                $this->search,
                $this->divisionFilter,
                $this->stationFilter,
                $this->companyFilter,
                $this->urgencyFilter,
                $this->allowedDivisionIds()
            ),
            "dokumen_pas_{$this->tab}_".date('Y-m-d').'.xlsx'
        );
    }

    private function canView(): bool
    {
        return (bool) auth()->user()?->canAny(['registry.pas.view', 'hr.view', 'hr.view_all', 'hr.manage']);
    }

    private function canManage(): bool
    {
        return (bool) auth()->user()?->canAny(['registry.pas.manage', 'hr.manage']);
    }

    private function seesAll(): bool
    {
        return (bool) auth()->user()?->canAny(['registry.view_all', 'hr.view_all']);
    }

    /** @return array<int, int>|null */
    private function allowedDivisionIds(): ?array
    {
        if ($this->seesAll()) {
            return null;
        }

        $divId = auth()->user()?->division_id;

        return $divId ? [(int) $divId] : [];
    }

    public function render()
    {
        $today = today()->startOfDay();
        $allowed = $this->allowedDivisionIds();

        $allEmployees = Employee::query()
            ->with(['division:id,name', 'position:id,name'])
            ->get(['id', 'nik', 'name', 'division_id', 'position_id', 'station', 'job_title', 'company', 'directorate', 'status', 'resign_date', 'id_card_no', 'id_card_expiry', 'passport_no', 'passport_expiry']);

        $empByNik = [];
        $empByName = [];
        foreach ($allEmployees as $e) {
            $nk = strtoupper(trim((string) $e->nik));
            if ($nk !== '') {
                $empByNik[$nk] = $e;
            }
            $nm = strtoupper(trim((string) $e->name));
            if ($nm !== '' && ! isset($empByName[$nm])) {
                $empByName[$nm] = $e;
            }
        }

        $activeEmployees = $allEmployees->reject(fn (Employee $e): bool => $e->isSeparated())
            ->when($allowed !== null, fn (Collection $c) => $c->filter(fn (Employee $e): bool => in_array((int) $e->division_id, $allowed, true)))
            ->values();

        // Build Tab 1: Airport Pass rows (active employees only)
        $pasEarly = (int) config('registry.modules.pas.early', 3);
        $pasYellow = (int) config('registry.modules.pas.yellow', 2);
        $pasRed = (int) config('registry.modules.pas.red', 1);

        $pasRows = RegistryRecord::query()
            ->where('module', 'pas')
            ->with('division:id,name')
            ->latest('id')
            ->get()
            ->map(function (RegistryRecord $r) use ($empByNik, $empByName, $allowed, $today, $pasEarly, $pasYellow, $pasRed): ?array {
                $nk = strtoupper(trim((string) ($r->data['nik'] ?? '')));
                $nm = strtoupper(trim((string) ($r->data['holder'] ?? $r->title ?? '')));
                /** @var Employee|null $emp */
                $emp = ($nk !== '' ? ($empByNik[$nk] ?? null) : null) ?? ($nm !== '' ? ($empByName[$nm] ?? null) : null);

                if ($emp && $emp->isSeparated()) {
                    return null;
                }

                $divId = $emp?->division_id ?? $r->division_id;
                if ($allowed !== null && ($divId === null || ! in_array((int) $divId, $allowed, true))) {
                    return null;
                }

                $due = $r->due_date?->copy()->startOfDay()
                    ?? (! empty($r->data['valid_until']) ? Carbon::parse((string) $r->data['valid_until'])->startOfDay() : null);
                $tier = ExpiryStatus::tier($due, $pasEarly, $pasYellow, $pasRed, $today, treatNullAsMissing: true);
                $days = ExpiryStatus::daysRemaining($due, $today);

                return [
                    'record_id' => $r->id,
                    'employee_id' => $emp?->id,
                    'nik' => $nk !== '' ? $nk : ($emp?->nik ?: '-'),
                    'name' => trim((string) ($emp?->name ?? $r->data['holder'] ?? $r->title ?? '-')),
                    'company' => $emp?->resolvedCompany() ?: '',
                    'division_id' => $divId,
                    'division_name' => $emp?->division?->name ?? $r->division?->name ?? 'Unassigned',
                    'station' => strtoupper(trim((string) ($r->data['airport'] ?? $emp?->station ?? '-'))) ?: '-',
                    'position' => trim((string) ($emp?->job_title ?: ($emp?->position?->name ?? '-'))) ?: '-',
                    'doc_no' => (string) ($r->data['pas_no'] ?? '-'),
                    'airport' => strtoupper(trim((string) ($r->data['airport'] ?? $emp?->station ?? '-'))) ?: '-',
                    'codes' => (string) ($r->data['codes'] ?? '-'),
                    'pas_type' => (string) ($r->data['pas_type'] ?? 'Tetap'),
                    'expiry_date' => $due,
                    'expiry_label' => $due?->format('d M Y') ?? '-',
                    'tier' => $tier,
                    'days' => $days,
                    'meta' => ExpiryStatus::tierMeta($tier, $days),
                    'notes' => (string) ($r->data['notes'] ?? ''),
                ];
            })
            ->filter()
            ->sortBy(static fn (array $r): array => [
                $r['tier'] === ExpiryStatus::TIER_MISSING ? 2 : (ExpiryStatus::isUrgentTier($r['tier']) ? 0 : 1),
                $r['days'] ?? 999999,
                strtolower($r['name']),
            ])
            ->values();

        // Build Tab 2: ID Card rows (active employees)
        $idEarly = (int) config('hr.id_card.early', 3);
        $idYellow = (int) config('hr.id_card.yellow', 2);
        $idRed = (int) config('hr.id_card.red', 1);

        $idCardRows = $activeEmployees->map(function (Employee $e) use ($today, $idEarly, $idYellow, $idRed): array {
            $due = $e->id_card_expiry?->copy()->startOfDay();
            $tier = ExpiryStatus::tier($due, $idEarly, $idYellow, $idRed, $today, treatNullAsMissing: true);
            $days = ExpiryStatus::daysRemaining($due, $today);

            return [
                'employee_id' => $e->id,
                'nik' => $e->nik ?: '-',
                'name' => $e->name ?: '-',
                'company' => $e->resolvedCompany() ?: '',
                'division_id' => $e->division_id,
                'division_name' => $e->division?->name ?? 'Unassigned',
                'station' => strtoupper(trim((string) ($e->station ?: '-'))) ?: '-',
                'position' => trim((string) ($e->job_title ?: ($e->position?->name ?? '-'))) ?: '-',
                'doc_no' => $e->id_card_no ?: '-',
                'expiry_date' => $due,
                'expiry_label' => $due?->format('d M Y') ?? '-',
                'tier' => $tier,
                'days' => $days,
                'meta' => ExpiryStatus::tierMeta($tier, $days),
            ];
        })->sortBy(static fn (array $r): array => [
            ExpiryStatus::isUrgentTier($r['tier']) ? 0 : ($r['tier'] === ExpiryStatus::TIER_SAFE ? 1 : 2),
            $r['days'] ?? 999999,
            strtolower($r['name']),
        ])->values();

        // Build Tab 3: Passport rows (active employees)
        $ppEarly = (int) config('hr.passport.early', 6);
        $ppYellow = (int) config('hr.passport.yellow', 6);
        $ppRed = (int) config('hr.passport.red', 3);

        $passportRows = $activeEmployees->map(function (Employee $e) use ($today, $ppEarly, $ppYellow, $ppRed): array {
            $due = $e->passport_expiry?->copy()->startOfDay();
            $tier = ExpiryStatus::tier($due, $ppEarly, $ppYellow, $ppRed, $today, treatNullAsMissing: true);
            $days = ExpiryStatus::daysRemaining($due, $today);

            return [
                'employee_id' => $e->id,
                'nik' => $e->nik ?: '-',
                'name' => $e->name ?: '-',
                'company' => $e->resolvedCompany() ?: '',
                'division_id' => $e->division_id,
                'division_name' => $e->division?->name ?? 'Unassigned',
                'station' => strtoupper(trim((string) ($e->station ?: '-'))) ?: '-',
                'position' => trim((string) ($e->job_title ?: ($e->position?->name ?? '-'))) ?: '-',
                'doc_no' => $e->passport_no ?: '-',
                'expiry_date' => $due,
                'expiry_label' => $due?->format('d M Y') ?? '-',
                'tier' => $tier,
                'days' => $days,
                'meta' => ExpiryStatus::tierMeta($tier, $days),
            ];
        })->sortBy(static fn (array $r): array => [
            ExpiryStatus::isUrgentTier($r['tier']) ? 0 : ($r['tier'] === ExpiryStatus::TIER_SAFE ? 1 : 2),
            $r['days'] ?? 999999,
            strtolower($r['name']),
        ])->values();

        $activeDataset = match ($this->tab) {
            'id_card' => $idCardRows,
            'passport' => $passportRows,
            default => $pasRows,
        };

        $stationOptions = $activeEmployees
            ->pluck('station')
            ->merge($pasRows->pluck('station'))
            ->filter(static fn ($s): bool => $s !== null && trim((string) $s) !== '' && trim((string) $s) !== '-')
            ->map(static fn ($s): string => strtoupper(trim((string) $s)))
            ->unique()
            ->sort()
            ->values();

        $filtered = $activeDataset->filter(function (array $r): bool {
            if ($this->search !== '') {
                $needle = mb_strtolower(trim($this->search));
                $hay = mb_strtolower(implode(' ', array_filter([
                    $r['nik'],
                    $r['name'],
                    $r['division_name'],
                    $r['station'],
                    $r['position'],
                    $r['doc_no'],
                    $r['codes'] ?? '',
                    $r['airport'] ?? '',
                ])));
                if (! str_contains($hay, $needle)) {
                    return false;
                }
            }

            if ($this->companyFilter !== '') {
                $want = TrainingCourse::normalizeCompanyCode($this->companyFilter) ?? strtoupper(trim($this->companyFilter));
                if (strtoupper((string) $r['company']) !== $want) {
                    return false;
                }
            }

            if ($this->divisionFilter !== '' && (string) ($r['division_id'] ?? '') !== (string) $this->divisionFilter) {
                return false;
            }

            if ($this->stationFilter !== '' && strcasecmp((string) $r['station'], $this->stationFilter) !== 0) {
                return false;
            }

            if ($this->urgencyFilter !== '') {
                $t = $r['tier'];
                $match = match ($this->urgencyFilter) {
                    'urgent' => ExpiryStatus::isUrgentTier($t),
                    'expired' => $t === ExpiryStatus::TIER_EXPIRED,
                    'expiring' => in_array($t, [ExpiryStatus::TIER_CRITICAL, ExpiryStatus::TIER_ATTENTION, ExpiryStatus::TIER_EARLY], true),
                    'missing' => $t === ExpiryStatus::TIER_MISSING,
                    'safe' => $t === ExpiryStatus::TIER_SAFE,
                    default => true,
                };
                if (! $match) {
                    return false;
                }
            }

            return true;
        })->values();

        $perPage = in_array($this->perPage, [15, 25, 50, 100, 1000], true) ? $this->perPage : 1000;
        $page = max(1, (int) $this->getPage());
        $rows = new LengthAwarePaginator(
            $filtered->forPage($page, $perPage)->values(),
            $filtered->count(),
            $perPage,
            $page,
            ['path' => request()->url(), 'pageName' => 'page']
        );

        $summary = [
            'pas_total' => $pasRows->count(),
            'pas_urgent' => $pasRows->filter(fn (array $r): bool => ExpiryStatus::isUrgentTier($r['tier']))->count(),
            'id_card_filled' => $idCardRows->filter(fn (array $r): bool => $r['expiry_date'] !== null)->count(),
            'id_card_urgent' => $idCardRows->filter(fn (array $r): bool => ExpiryStatus::isUrgentTier($r['tier']))->count(),
            'id_card_missing' => $idCardRows->where('tier', ExpiryStatus::TIER_MISSING)->count(),
            'passport_filled' => $passportRows->filter(fn (array $r): bool => $r['expiry_date'] !== null || ($r['doc_no'] !== '-' && $r['doc_no'] !== ''))->count(),
            'passport_urgent' => $passportRows->filter(fn (array $r): bool => ExpiryStatus::isUrgentTier($r['tier']))->count(),
            'active_staff' => $activeEmployees->count(),
        ];

        return view('livewire.modules.documents.index', [
            'rows' => $rows,
            'summary' => $summary,
            'stations' => $stationOptions,
            'divisions' => Division::where('status', 'Aktif')->orderBy('name')->get(),
            'canManage' => $this->canManage(),
            'seesAll' => $this->seesAll(),
        ])->layout('components.layouts.app', ['title' => 'ID & Pas']);
    }
}

<?php

namespace App\Livewire\Modules\Registry;

use App\Exports\RegistryExport;
use App\Models\Division;
use App\Models\Employee;
use App\Models\RegistryRecord;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * One page for every module in config/registry.php. Access is per module (registry.<key>.view / .manage) and
 * per division: only roles with registry.view_all (Manager, Super Admin) see or write other divisions' records.
 */
class Index extends Component
{
    use WithFileUploads, WithPagination;

    #[Locked]
    public string $module = '';

    #[Url(as: 'q')]
    public string $search = '';

    #[Url(as: 'div')]
    public string $divisionFilter = '';

    #[Url(as: 'sta')]
    public string $stationFilter = '';

    #[Url(as: 'due')]
    public bool $onlyDue = false;

    #[Url(as: 'pp')]
    public int $perPage = 25;

    public bool $isOpen = false;

    #[Locked]
    public ?int $recordId = null;

    public $division_id = null;

    /** @var array<string, mixed> */
    public array $form = [];

    public $attachmentFile = null;

    #[Locked]
    public ?string $existingFilePath = null;

    #[Locked]
    public ?string $existingFileName = null;

    public $importFile = null;

    public bool $isImportModalOpen = false;

    public function mount(string $module): void
    {
        abort_unless(array_key_exists($module, config('registry.modules')), 404);
        abort_unless(auth()->user()?->can("registry.$module.view"), 403);

        $this->module = $module;
        if (! in_array($this->perPage, [15, 25, 50, 100, 1000], true)) {
            $this->perPage = 25;
        }
    }

    public function hydrate(): void
    {
        abort_unless(array_key_exists($this->module, config('registry.modules')), 404);
        abort_unless(auth()->user()?->can("registry.{$this->module}.view"), 403);
    }

    private function cfg(): array
    {
        return config("registry.modules.{$this->module}");
    }

    private function canManage(): bool
    {
        return (bool) auth()->user()?->can("registry.{$this->module}.manage");
    }

    private function seesAll(): bool
    {
        return (bool) auth()->user()?->can('registry.view_all');
    }

    private function scoped()
    {
        return RegistryRecord::query()
            ->where('module', $this->module)
            ->when(! $this->seesAll(), fn ($q) => $q->where('division_id', auth()->user()->division_id));
    }

    public function updatingSearch(): void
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

    public function updatingOnlyDue(): void
    {
        $this->resetPage();
    }

    public function updatedPerPage(): void
    {
        if (! in_array($this->perPage, [15, 25, 50, 100, 1000], true)) {
            $this->perPage = 25;
        }
        $this->resetPage();
    }

    public function updatedFormNik($value): void
    {
        $nik = strtoupper(trim((string) $value));
        if ($nik === '' || ! in_array($this->module, ['pas', 'assess_internal', 'assess_hc'], true)) {
            return;
        }

        $emp = Employee::whereRaw('UPPER(TRIM(nik)) = ?', [$nik])->first(['name', 'station', 'division_id']);
        if (! $emp) {
            return;
        }

        if ($this->module === 'pas') {
            if (empty($this->form['holder'])) {
                $this->form['holder'] = $emp->name;
            }
            if (empty($this->form['airport']) && $emp->station) {
                $this->form['airport'] = $emp->station;
            }
        } else {
            if (empty($this->form['employee'])) {
                $this->form['employee'] = $emp->name;
            }
            if (empty($this->form['station']) && $emp->station) {
                $this->form['station'] = $emp->station;
            }
        }

        if ($this->seesAll() && empty($this->division_id) && $emp->division_id) {
            $this->division_id = $emp->division_id;
        }
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->divisionFilter = '';
        $this->stationFilter = '';
        $this->onlyDue = false;
        $this->resetPage();
    }

    public function create(): void
    {
        abort_unless($this->canManage(), 403);
        $this->resetForm();
        $this->division_id = $this->seesAll() ? null : auth()->user()->division_id;
        $this->isOpen = true;
    }

    public function edit(int $id): void
    {
        abort_unless($this->canManage(), 403);
        $record = $this->scoped()->findOrFail($id);

        $this->resetForm();
        $this->recordId = $record->id;
        $this->division_id = $record->division_id;
        foreach ($this->cfg()['fields'] as $key => $def) {
            $this->form[$key] = $record->data[$key] ?? null;
        }
        $this->existingFilePath = $record->data['file_path'] ?? null;
        $this->existingFileName = $record->data['file_name'] ?? null;
        $this->isOpen = true;
    }

    public function removeAttachment(): void
    {
        abort_unless($this->canManage(), 403);
        $this->attachmentFile = null;
        $this->existingFilePath = null;
        $this->existingFileName = null;
    }

    public function downloadFormFile(int $id)
    {
        abort_unless($this->module === 'form', 404);
        $record = $this->scoped()->findOrFail($id);
        $path = (string) ($record->data['file_path'] ?? '');
        abort_if($path === '', 404, 'Attached form file not found.');

        $downloadName = basename((string) ($record->data['file_name'] ?? basename($path)));
        $media = app(\App\Services\Cloud\ModuleMediaDriveService::class);
        if ($media->isDrivePath($path)) {
            $driveId = $media->extractDriveId($path);
            abort_if($driveId === null, 404, 'Attached form file not found.');
            $resolved = $media->resolveMedia($driveId);
            abort_if($resolved === null, 404, 'Attached form file not found.');

            return response()->streamDownload(static function () use ($resolved): void {
                echo $resolved['bytes'];
            }, $downloadName, [
                'Content-Type' => $resolved['mime'],
                'X-Content-Type-Options' => 'nosniff',
            ]);
        }

        abort_if(
            ! str_starts_with($path, 'registry-forms/')
            || str_contains($path, '..')
            || ! Storage::disk('public')->exists($path),
            404,
            'Attached form file not found.'
        );

        return Storage::disk('public')->download($path, $downloadName, [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function rules_(): array
    {
        $rules = [];
        foreach ($this->cfg()['fields'] as $key => $def) {
            [, $type, $required] = $def;
            $r = [$required ? 'required' : 'nullable'];
            $r = array_merge($r, match ($type) {
                'date' => ['date'],
                'number' => ['numeric', 'min:0', 'max:1000000'],
                'select' => [Rule::in($def[3] ?? [])],
                'textarea' => ['string', 'max:2000'],
                default => ['string', 'max:255'],
            });
            $rules["form.$key"] = $r;
        }

        if ($this->module === 'form') {
            $rules['attachmentFile'] = [
                'nullable',
                'file',
                'mimes:pdf,doc,docx,xls,xlsx,csv,ppt,pptx,png,jpg,jpeg',
                'extensions:pdf,doc,docx,xls,xlsx,csv,ppt,pptx,png,jpg,jpeg',
                'max:10240',
            ];
        }

        return $rules;
    }

    public function save(): void
    {
        abort_unless($this->canManage(), 403);

        $messages = [];
        $attributes = [];
        foreach ($this->cfg()['fields'] as $key => $def) {
            $attributes["form.$key"] = strtolower($def[0]);
        }

        $divisionRule = $this->seesAll()
            ? ['required', 'integer', 'exists:divisions,id']
            : ['required', 'integer', Rule::in([auth()->user()->division_id])];

        $this->validate(['division_id' => $divisionRule] + $this->rules_(), $messages, $attributes + ['division_id' => 'division']);

        $cfg = $this->cfg();
        $data = [];
        foreach ($cfg['fields'] as $key => $def) {
            $value = $this->form[$key] ?? null;
            $data[$key] = $value === '' ? null : $value;
        }

        if (isset($data['station']) && is_string($data['station'])) {
            $data['station'] = strtoupper(trim($data['station']));
        }
        if (isset($data['airport']) && is_string($data['airport'])) {
            $data['airport'] = strtoupper(trim($data['airport']));
        }
        if (isset($data['nik']) && is_string($data['nik'])) {
            $data['nik'] = strtoupper(trim($data['nik']));
        }

        if ($this->module === 'form') {
            if ($this->attachmentFile !== null) {
                $media = app(\App\Services\Cloud\ModuleMediaDriveService::class);
                if ($this->existingFilePath) {
                    $media->delete($this->existingFilePath);
                }
                $storedPath = $media->store($this->attachmentFile, 'registry-forms', 'registry-forms', false);
                $data['file_path'] = $storedPath;
                $data['file_name'] = $this->attachmentFile->getClientOriginalName();
            } else {
                $data['file_path'] = $this->existingFilePath;
                $data['file_name'] = $this->existingFileName;
            }
        }

        $payload = [
            'module' => $this->module,
            'division_id' => $this->division_id,
            'title' => $data[$cfg['title']] ?? null,
            'due_date' => ! empty($cfg['due']) ? ($data[$cfg['due']] ?? null) : null,
            'data' => $data,
        ];

        if ($this->recordId) {
            $this->scoped()->findOrFail($this->recordId)->update($payload);
            $msg = 'Record updated.';
        } else {
            RegistryRecord::create($payload + ['created_by' => auth()->id()]);
            $msg = 'Record added.';
        }

        $this->close();
        $this->dispatch('notify', ['icon' => 'success', 'message' => $msg]);
    }

    public function delete(int $id): void
    {
        abort_unless($this->canManage(), 403);
        $rec = $this->scoped()->findOrFail($id);
        if ($this->module === 'form' && ! empty($rec->data['file_path'])) {
            app(\App\Services\Cloud\ModuleMediaDriveService::class)->delete((string) $rec->data['file_path']);
        }
        $rec->delete();
        $this->dispatch('notify', ['icon' => 'success', 'message' => 'Record deleted.']);
    }

    public function close(): void
    {
        $this->isOpen = false;
        $this->resetForm();
    }

    public function exportExcel()
    {
        return Excel::download(
            new RegistryExport($this->module, $this->search, $this->divisionFilter, $this->onlyDue, $this->stationFilter),
            'Registry '.str_replace(['_', '-'], ' ', $this->module).' '.date('Y-m-d').'.xlsx'
        );
    }

    public function openImportModal(): void
    {
        abort_unless($this->canManage(), 403);
        $this->importFile = null;
        $this->isImportModalOpen = true;
    }

    public function closeImportModal(): void
    {
        $this->isImportModalOpen = false;
        $this->importFile = null;
    }

    public function importExcel(): void
    {
        abort_unless($this->canManage(), 403);
        $this->validate([
            'importFile' => 'required|file|extensions:xlsx,xls,xlsm,csv|max:51200',
        ]);

        try {
            $spreadsheet = IOFactory::load($this->importFile->getRealPath());
            $worksheet = $spreadsheet->getActiveSheet();
            $rows = $worksheet->toArray();

            if (count($rows) < 2) {
                throw new \Exception('The spreadsheet contains no data rows.');
            }

            $headers = array_map(fn ($h) => strtolower(trim((string) $h)), $rows[0]);
            $cfg = $this->cfg();
            $fields = $cfg['fields'];
            $defaultDivisionId = $this->seesAll() ? (Division::first()?->id ?? 1) : auth()->user()->division_id;

            $imported = 0;
            for ($i = 1; $i < count($rows); $i++) {
                $row = $rows[$i];
                if (empty(array_filter($row, fn ($v) => $v !== null && $v !== ''))) {
                    continue;
                }

                $data = [];
                foreach ($fields as $key => $def) {
                    $headerLabel = strtolower(trim($def[0]));
                    $idx = array_search($headerLabel, $headers, true);
                    if ($idx === false && $key === 'nik') {
                        foreach (['id', 'id / nik', 'nik'] as $alias) {
                            $idx = array_search($alias, $headers, true);
                            if ($idx !== false) {
                                break;
                            }
                        }
                    }
                    if ($idx === false) {
                        $idx = array_search(strtolower($key), $headers, true);
                    }
                    $data[$key] = ($idx !== false && isset($row[$idx])) ? trim((string) $row[$idx]) : null;
                }

                // Division mapping: check if "division" or "divisi" column exists
                $divIdx = array_search('division', $headers, true);
                if ($divIdx === false) {
                    $divIdx = array_search('divisi', $headers, true);
                }
                $rowDivisionId = $defaultDivisionId;
                if ($divIdx !== false && ! empty($row[$divIdx]) && $this->seesAll()) {
                    $divName = trim((string) $row[$divIdx]);
                    $matchedDiv = Division::where('name', 'like', "%{$divName}%")->first();
                    if ($matchedDiv) {
                        $rowDivisionId = $matchedDiv->id;
                    }
                }

                $title = $data[$cfg['title']] ?? 'Record '.($i);
                $dueDate = null;
                if (! empty($cfg['due']) && ! empty($data[$cfg['due']])) {
                    try {
                        $dueDate = Carbon::parse($data[$cfg['due']])->toDateString();
                    } catch (\Throwable $e) {
                        $dueDate = null;
                    }
                }

                RegistryRecord::create([
                    'module' => $this->module,
                    'division_id' => $rowDivisionId,
                    'title' => $title,
                    'due_date' => $dueDate,
                    'data' => $data,
                    'created_by' => auth()->id(),
                ]);

                $imported++;
            }

            $this->isImportModalOpen = false;
            $this->importFile = null;
            $this->dispatch('notify', ['icon' => 'success', 'message' => "Successfully imported {$imported} records."]);
            session()->flash('success', "Successfully imported {$imported} records into {$cfg['label']}.");
        } catch (\Throwable $e) {
            $this->addError('importFile', 'Failed to process file: '.$e->getMessage());
        }
    }

    private function resetForm(): void
    {
        $this->recordId = null;
        $this->division_id = null;
        $this->attachmentFile = null;
        $this->existingFilePath = null;
        $this->existingFileName = null;
        $this->form = [];
        foreach ($this->cfg()['fields'] as $key => $def) {
            $this->form[$key] = null;
        }
        $this->resetErrorBag();
    }

    public function render()
    {
        $cfg = $this->cfg();
        $hasDue = ! empty($cfg['due']);

        $query = $this->scoped()->with('division')
            ->when($this->search !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('title', 'like', "%{$this->search}%")
                ->orWhere('data', 'like', "%{$this->search}%")))
            ->when($this->divisionFilter !== '' && $this->seesAll(), fn ($q) => $q->where('division_id', $this->divisionFilter))
            ->when($this->stationFilter !== '', function ($q): void {
                $st = strtoupper(trim($this->stationFilter));
                $q->where(function ($sub) use ($st): void {
                    $sub->where('data', 'like', '%"station":"'.$st.'"%')
                        ->orWhere('data', 'like', '%"station": "'.$st.'"%')
                        ->orWhere('data', 'like', '%"airport":"'.$st.'"%')
                        ->orWhere('data', 'like', '%"airport": "'.$st.'"%')
                        ->orWhereIn(
                            DB::raw('UPPER(TRIM(title))'),
                            Employee::whereRaw('UPPER(TRIM(station)) = ?', [$st])->selectRaw('UPPER(TRIM(name))')
                        )
                        ->orWhereIn(
                            'data->nik',
                            Employee::whereRaw('UPPER(TRIM(station)) = ?', [$st])->selectRaw('UPPER(TRIM(nik))')
                        )
                        ->orWhereIn(
                            'data->nik',
                            Employee::whereRaw('UPPER(TRIM(station)) = ?', [$st])->select('nik')
                        );
                });
            });

        if ($hasDue && $this->onlyDue) {
            $dDueLimit = now()->startOfDay()->addMonthsNoOverflow((int) $cfg['yellow'])->addDay()->toDateString();
            $query->whereNotNull('due_date')
                ->where('due_date', '<', $dDueLimit);
        }

        $query = $hasDue ? $query->orderByRaw('due_date is null')->orderBy('due_date') : $query->latest('id');

        $summary = null;
        $scopedSlim = null;
        if ($hasDue) {
            $scopedSlim = $this->module === 'pas'
                ? $this->scoped()->get(['id', 'due_date', 'data'])
                : null;
            $todayStart = now()->startOfDay();
            $yellowCutoff = $todayStart->copy()->addMonthsNoOverflow((int) $cfg['yellow']);
            $redCutoff = $todayStart->copy()->addMonthsNoOverflow((int) $cfg['red']);
            $dueRows = $scopedSlim ?? $this->scoped()->whereNotNull('due_date')->get(['id', 'due_date']);

            $yellowCount = 0;
            $redCount = 0;
            foreach ($dueRows as $sr) {
                $d = $sr->due_date;
                if (! $d) {
                    continue;
                }
                if ($d->lt($todayStart) || $d->lte($redCutoff)) {
                    $redCount++;
                } elseif ($d->lte($yellowCutoff)) {
                    $yellowCount++;
                }
            }
            $summary = [
                'yellow' => $yellowCount,
                'red' => $redCount,
            ];
        }

        $records = $query->scrollPaginate($this->perPage);

        $stationOptions = Employee::whereNotNull('station')
            ->where('station', '!=', '')
            ->selectRaw('DISTINCT UPPER(TRIM(station)) as stn')
            ->orderBy('stn')
            ->pluck('stn')
            ->all();

        $showEmployeeMeta = in_array($this->module, ['pas', 'assess_internal', 'assess_hc'], true);
        $recordMeta = [];
        if ($showEmployeeMeta && $records->getCollection()->isNotEmpty()) {
            $nikKeys = $records->getCollection()->map(fn ($r) => strtoupper(trim((string) ($r->data['nik'] ?? ''))))->filter()->unique()->values()->all();
            $nameKeys = $records->getCollection()->map(fn ($r) => strtoupper(trim((string) ($r->data['employee'] ?? $r->data['holder'] ?? $r->title ?? ''))))->filter()->unique()->values()->all();

            $byNik = $nikKeys !== []
                ? Employee::with(['division:id,name', 'position:id,name'])
                    ->whereIn(DB::raw('UPPER(TRIM(nik))'), $nikKeys)
                    ->get(['id', 'nik', 'name', 'station', 'division_id', 'position_id', 'job_title'])
                    ->keyBy(fn ($e) => strtoupper(trim((string) $e->nik)))
                : collect();
            $byName = $nameKeys !== []
                ? Employee::with(['division:id,name', 'position:id,name'])
                    ->whereIn(DB::raw('UPPER(TRIM(name))'), $nameKeys)
                    ->get(['id', 'nik', 'name', 'station', 'division_id', 'position_id', 'job_title'])
                    ->keyBy(fn ($e) => strtoupper(trim((string) $e->name)))
                : collect();

            foreach ($records->getCollection() as $r) {
                $nk = strtoupper(trim((string) ($r->data['nik'] ?? '')));
                $nm = strtoupper(trim((string) ($r->data['employee'] ?? $r->data['holder'] ?? $r->title ?? '')));
                $empMatch = ($nk !== '' ? $byNik->get($nk) : null) ?? ($nm !== '' ? $byName->get($nm) : null);
                $stationVal = strtoupper(trim((string) ($r->data['station'] ?? $r->data['airport'] ?? ($empMatch?->station ?? ''))));
                $nikVal = $nk !== '' ? $nk : ($empMatch?->nik ? strtoupper(trim((string) $empMatch->nik)) : '-');
                $nameVal = trim((string) ($r->data['employee'] ?? $r->data['holder'] ?? $r->title ?? ($empMatch?->name ?? '')));
                $divisionVal = trim((string) ($r->division?->name ?? ($empMatch?->division?->name ?? '')));
                $positionVal = trim((string) ($r->data['position'] ?? ($empMatch?->job_title ?: ($empMatch?->position?->name ?? ''))));

                $recordMeta[$r->id] = [
                    'nik' => $nikVal,
                    'name' => $nameVal !== '' ? $nameVal : '-',
                    'division' => $divisionVal !== '' ? $divisionVal : '-',
                    'station' => $stationVal !== '' ? $stationVal : '-',
                    'position' => $positionVal !== '' ? $positionVal : '-',
                ];
            }
        }

        // Airport pass: the holder's contract and passport come from the employee master, matched by ID
        $employees = null;
        $hrSummary = null;
        if ($this->module === 'pas') {
            $key = fn ($v) => strtoupper(trim((string) $v));
            $pageNiks = $records->getCollection()->map(fn ($r) => $key($r->data['nik'] ?? ''))->filter()->unique()->values()->all();
            $employees = $pageNiks !== []
                ? Employee::query()
                    ->whereIn(DB::raw('UPPER(TRIM(nik))'), $pageNiks)
                    ->get(['id', 'nik', 'contract_type', 'contract_end', 'passport_expiry', 'id_card_expiry'])
                    ->keyBy(fn ($e) => $key($e->nik))
                : collect();

            $holderSet = array_flip(
                ($scopedSlim ?? $this->scoped()->get(['id', 'data']))
                    ->map(fn ($r) => $key($r->data['nik'] ?? ''))
                    ->filter()
                    ->unique()
                    ->values()
                    ->all()
            );

            $todayHr = now()->startOfDay();
            $cYellow = $todayHr->copy()->addMonthsNoOverflow((int) config('hr.contract.yellow', 2));
            $cRed = $todayHr->copy()->addMonthsNoOverflow((int) config('hr.contract.red', 1));
            $pYellow = $todayHr->copy()->addMonthsNoOverflow((int) config('hr.passport.yellow', 6));
            $pRed = $todayHr->copy()->addMonthsNoOverflow((int) config('hr.passport.red', 3));
            $iYellow = $todayHr->copy()->addMonthsNoOverflow((int) config('hr.id_card.yellow', 2));
            $iRed = $todayHr->copy()->addMonthsNoOverflow((int) config('hr.id_card.red', 1));

            $hrSummary = [
                'contract_yellow' => 0,
                'contract_red' => 0,
                'passport_yellow' => 0,
                'passport_red' => 0,
                'id_card_yellow' => 0,
                'id_card_red' => 0,
                'id_card_missing' => 0,
            ];

            if ($holderSet !== []) {
                Employee::query()
                    ->get(['id', 'nik', 'contract_type', 'contract_end', 'passport_expiry', 'id_card_expiry'])
                    ->each(function (Employee $emp) use ($holderSet, $key, $todayHr, $cYellow, $cRed, $pYellow, $pRed, $iYellow, $iRed, &$hrSummary): void {
                        if (! isset($holderSet[$key($emp->nik)])) {
                            return;
                        }
                        if ($emp->contract_type !== 'PKWTT' && $emp->contract_end) {
                            if ($emp->contract_end->lt($todayHr) || $emp->contract_end->lte($cRed)) {
                                $hrSummary['contract_red']++;
                            } elseif ($emp->contract_end->lte($cYellow)) {
                                $hrSummary['contract_yellow']++;
                            }
                        }
                        if ($emp->passport_expiry) {
                            if ($emp->passport_expiry->lt($todayHr) || $emp->passport_expiry->lte($pRed)) {
                                $hrSummary['passport_red']++;
                            } elseif ($emp->passport_expiry->lte($pYellow)) {
                                $hrSummary['passport_yellow']++;
                            }
                        }
                        if ($emp->id_card_expiry === null) {
                            $hrSummary['id_card_missing']++;
                        } elseif ($emp->id_card_expiry->lt($todayHr) || $emp->id_card_expiry->lte($iRed)) {
                            $hrSummary['id_card_red']++;
                        } elseif ($emp->id_card_expiry->lte($iYellow)) {
                            $hrSummary['id_card_yellow']++;
                        }
                    });
            }
        }

        return view('livewire.modules.registry.index', [
            'cfg' => $cfg,
            'records' => $records,
            'employees' => $employees,
            'hrSummary' => $hrSummary,
            'divisions' => Division::where('status', 'Aktif')->orderBy('name')->get(),
            'stationOptions' => $stationOptions,
            'showEmployeeMeta' => $showEmployeeMeta,
            'recordMeta' => $recordMeta,
            'canManage' => $this->canManage(),
            'seesAll' => $this->seesAll(),
            'hasDue' => $hasDue,
            'summary' => $summary,
            'groupLabel' => config('registry.groups.'.$cfg['group']),
        ])->layout('components.layouts.app', ['title' => $cfg['label']]);
    }
}

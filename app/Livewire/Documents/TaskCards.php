<?php

namespace App\Livewire\Documents;

use App\Exports\TaskCardsExport;
use App\Livewire\Traits\WithLogTable;
use App\Models\Document;
use App\Models\TaskCard;
use App\Models\WoLog;
use App\Services\Auth\ModulePermissionService;
use App\Services\Auth\RbacTierService;
use App\Services\TaskCard\TaskCardSyncService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use Maatwebsite\Excel\Facades\Excel;

class TaskCards extends Component
{
    use WithFileUploads, WithLogTable, WithPagination;

    public string $search = '';

    public string $aircraftTypeFilter = 'all';

    public string $operatorFilter = '';

    public string $woCategoryFilter = '';

    public string $ataFilter = '';

    public string $scopeFilter = '';

    public string $skillFilter = '';

    public string $docFilter = 'all'; // 'all' | 'with_file' | 'without_file'

    public bool $isModalOpen = false;

    #[Locked]
    public ?int $editingId = null;

    public string $taskCard = '';

    public string $aircraftType = '';

    public string $taskCardDescription = '';

    public string $scope = '';

    public string $woDescription = '';

    public string $woCategory = '';

    public string $ata = '';

    public string $operator = '';

    public string $manHour = '';

    public string $skill = '';

    public string $rii = '';

    public string $etops = '';

    public string $eru = '';

    public string $iera = '';

    public string $materials = '';

    public string $tools = '';

    public string $notes = '';

    public $file = null;

    public bool $removeExistingFile = false;

    public ?string $existingFileName = null;

    public bool $isDetailModalOpen = false;

    #[Locked]
    public ?int $detailId = null;

    public function mount(): void
    {
        ModulePermissionService::authorizeView(auth()->user(), 'task_cards');

        if (Schema::hasTable('task_cards')
            && Schema::hasTable('wo_logs')
            && TaskCard::query()->doesntExist()
            && WoLog::query()->whereNotNull('task_card')->where('task_card', '!=', '')->exists()) {
            app(TaskCardSyncService::class)->syncAllFromWoLogs();
        }
    }

    public function setAircraftTypeFilter(string $typeKey): void
    {
        $this->aircraftTypeFilter = $typeKey === 'all' ? 'all' : $typeKey;
        $this->resetPage();
    }

    public function updatingOperatorFilter(): void
    {
        $this->resetPage();
    }

    public function updatingWoCategoryFilter(): void
    {
        $this->resetPage();
    }

    public function updatingAtaFilter(): void
    {
        $this->resetPage();
    }

    public function updatingScopeFilter(): void
    {
        $this->resetPage();
    }

    public function updatingSkillFilter(): void
    {
        $this->resetPage();
    }

    public function updatingDocFilter(): void
    {
        $this->resetPage();
    }

    public function resetTaskCardFilters(): void
    {
        $this->search = '';
        $this->aircraftTypeFilter = 'all';
        $this->operatorFilter = '';
        $this->woCategoryFilter = '';
        $this->ataFilter = '';
        $this->scopeFilter = '';
        $this->skillFilter = '';
        $this->docFilter = 'all';
        $this->resetPage();
    }

    public function syncFromWo(): void
    {
        RbacTierService::authorizeWrite();
        ModulePermissionService::authorizeManage(auth()->user(), 'task_cards');

        $stats = app(TaskCardSyncService::class)->syncAllFromWoLogs();
        $this->resetPage();

        $msg = "Sync Task Card dari WO selesai: {$stats['created']} baru disimpan, {$stats['kept_unchanged']} sudah tersimpan (tetap/tidak diubah).";
        $this->dispatch('notify', ['icon' => 'success', 'message' => $msg]);
    }

    public function create(): void
    {
        RbacTierService::authorizeWrite();
        ModulePermissionService::authorizeManage(auth()->user(), 'task_cards');
        $this->resetForm();
        $this->isModalOpen = true;
    }

    public function edit(int $id): void
    {
        RbacTierService::authorizeWrite();
        ModulePermissionService::authorizeManage(auth()->user(), 'task_cards');
        $this->resetForm();

        $card = TaskCard::findOrFail($id);
        $this->editingId = $card->id;
        $this->taskCard = (string) $card->task_card;
        $this->aircraftType = (string) ($card->aircraft_type ?? '');
        $this->taskCardDescription = (string) ($card->task_card_description ?? '');
        $this->scope = (string) ($card->scope ?? '');
        $this->woDescription = (string) ($card->wo_description ?? '');
        $this->woCategory = (string) ($card->wo_category ?? '');
        $this->ata = (string) ($card->ata ?? '');
        $this->operator = (string) ($card->operator ?? '');
        $this->manHour = $card->man_hour !== null ? (string) $card->man_hour : '';
        $this->skill = (string) ($card->skill ?? '');
        $this->rii = (string) ($card->rii ?? '');
        $this->etops = (string) ($card->etops ?? '');
        $this->eru = (string) ($card->eru ?? '');
        $this->iera = (string) ($card->iera ?? '');
        $this->materials = (string) ($card->materials ?? '');
        $this->tools = (string) ($card->tools ?? '');
        $this->notes = (string) ($card->notes ?? '');
        $this->existingFileName = $card->fileExists() ? $card->downloadFilename() : null;

        $this->isModalOpen = true;
    }

    public function openDetail(int $id): void
    {
        $this->detailId = $id;
        $this->isDetailModalOpen = true;
    }

    public function closeDetail(): void
    {
        $this->isDetailModalOpen = false;
        $this->detailId = null;
    }

    protected function rules(): array
    {
        return [
            'taskCard' => ['required', 'string', 'max:120'],
            'aircraftType' => ['nullable', 'string', 'max:64'],
            'taskCardDescription' => ['nullable', 'string', 'max:5000'],
            'scope' => ['nullable', 'string', 'max:100'],
            'woDescription' => ['nullable', 'string', 'max:5000'],
            'woCategory' => ['nullable', 'string', 'max:32'],
            'ata' => ['nullable', 'string', 'max:32'],
            'operator' => ['nullable', 'string', 'max:32'],
            'manHour' => ['nullable', 'numeric', 'min:0', 'max:9999.99'],
            'skill' => ['nullable', 'string', 'max:64'],
            'rii' => ['nullable', 'string', 'max:32'],
            'etops' => ['nullable', 'string', 'max:32'],
            'eru' => ['nullable', 'string', 'max:32'],
            'iera' => ['nullable', 'string', 'max:32'],
            'materials' => ['nullable', 'string', 'max:5000'],
            'tools' => ['nullable', 'string', 'max:5000'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'file' => [
                'nullable',
                'file',
                'max:'.Document::MAX_KB,
                'extensions:'.implode(',', Document::ALLOWED_EXTENSIONS),
                'mimes:'.implode(',', Document::ALLOWED_EXTENSIONS),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return [
            'taskCard' => 'Task Card',
            'aircraftType' => 'A/C Type',
            'scope' => 'Scope',
            'manHour' => 'Est Man Hours',
            'skill' => 'Skill',
            'file' => 'File Dokumen',
        ];
    }

    public function save(): void
    {
        RbacTierService::authorizeWrite();
        ModulePermissionService::authorizeManage(auth()->user(), 'task_cards');
        $this->validate();

        $tcKey = TaskCard::normalizeTaskCard($this->taskCard);
        if ($tcKey === '') {
            $this->addError('taskCard', 'Kode Task Card tidak valid.');

            return;
        }

        $typeKey = TaskCard::normalizeAircraftType($this->aircraftType);

        $duplicate = TaskCard::findDuplicateForAircraft(
            $tcKey,
            $typeKey,
            TaskCard::cleanString($this->taskCardDescription) ?: TaskCard::cleanString($this->woDescription),
            $this->editingId
        );

        if ($duplicate !== null) {
            $typeLabel = $typeKey !== '' ? $typeKey : 'GENERAL / NO TYPE';
            if ($duplicate->task_card_key === $tcKey) {
                $this->addError('taskCard', "Task Card {$tcKey} for aircraft type {$typeLabel} is already saved.");
            } else {
                $this->addError('taskCard', "A Task Card for this task on {$typeLabel} is already saved ({$duplicate->task_card}). Only 1 Task Card per aircraft type is allowed.");
            }

            return;
        }

        $card = $this->editingId ? TaskCard::findOrFail($this->editingId) : new TaskCard;
        $oldPath = $card->file_path;

        $card->task_card = trim($this->taskCard);
        $card->aircraft_type = $typeKey !== '' ? $typeKey : null;
        $card->task_card_description = TaskCard::cleanString($this->taskCardDescription);
        $card->scope = TaskCard::cleanString($this->scope);
        $card->wo_description = TaskCard::cleanString($this->woDescription);
        $card->wo_category = trim($this->woCategory) !== '' ? strtoupper(trim($this->woCategory)) : null;
        $card->ata = trim($this->ata) !== '' ? trim($this->ata) : null;
        $card->operator = trim($this->operator) !== '' ? strtoupper(trim($this->operator)) : null;
        $card->man_hour = trim((string) $this->manHour) !== '' ? round((float) $this->manHour, 2) : null;
        $card->skill = TaskCard::normalizeSkill($this->skill);
        $card->rii = trim($this->rii) !== '' ? trim($this->rii) : null;
        $card->etops = trim($this->etops) !== '' ? trim($this->etops) : null;
        $card->eru = trim($this->eru) !== '' ? trim($this->eru) : null;
        $card->iera = trim($this->iera) !== '' ? trim($this->iera) : null;
        $card->materials = trim($this->materials) !== '' ? trim($this->materials) : null;
        $card->tools = trim($this->tools) !== '' ? trim($this->tools) : null;
        $card->notes = trim($this->notes) !== '' ? trim($this->notes) : null;

        if (! $card->exists) {
            $card->source = 'manual';
            $card->captured_at = now();
            $card->created_by = auth()->id();
        }
        $card->updated_by = auth()->id();

        if ($this->file) {
            $card->file_path = $this->file->store('task-cards', 'public');
            $size = $this->file->getSize();
            $card->file_size = $size < 1024 * 1024
                ? round($size / 1024, 1).' KB'
                : round($size / (1024 * 1024), 1).' MB';
            $card->file_extension = strtolower($this->file->getClientOriginalExtension());
        } elseif ($this->removeExistingFile) {
            $card->file_path = null;
            $card->file_size = null;
            $card->file_extension = null;
        }

        $card->save();

        if (($this->file || $this->removeExistingFile) && $oldPath && $oldPath !== $card->file_path) {
            Storage::disk('public')->delete($oldPath);
        }

        $this->closeModal();
        $this->dispatch('notify', ['icon' => 'success', 'message' => 'Task Card berhasil disimpan.']);
    }

    public function delete(int $id): void
    {
        RbacTierService::authorizeWrite();
        ModulePermissionService::authorizeManage(auth()->user(), 'task_cards');

        $card = TaskCard::findOrFail($id);
        if ($card->file_path) {
            Storage::disk('public')->delete($card->file_path);
        }
        if ($this->detailId === $card->id) {
            $this->closeDetail();
        }
        $card->delete();

        $this->dispatch('notify', ['icon' => 'success', 'message' => 'Task Card berhasil dihapus.']);
    }

    public function exportExcel()
    {
        $records = $this->filteredQuery(true)->get();
        $woCounts = app(TaskCardSyncService::class)->woCountsByKey();

        return Excel::download(
            new TaskCardsExport($records, $woCounts),
            'Task Cards '.date('Y-m-d').'.xlsx'
        );
    }

    public function closeModal(): void
    {
        $this->isModalOpen = false;
        $this->resetForm();
    }

    public function resetForm(): void
    {
        $this->editingId = null;
        $this->taskCard = '';
        $this->aircraftType = '';
        $this->taskCardDescription = '';
        $this->scope = '';
        $this->woDescription = '';
        $this->woCategory = '';
        $this->ata = '';
        $this->operator = '';
        $this->manHour = '';
        $this->skill = '';
        $this->rii = '';
        $this->etops = '';
        $this->eru = '';
        $this->iera = '';
        $this->materials = '';
        $this->tools = '';
        $this->notes = '';
        $this->file = null;
        $this->removeExistingFile = false;
        $this->existingFileName = null;
        $this->resetValidation();
    }

    public function render()
    {
        $searchOnlyQuery = $this->filteredQuery(false);
        $typeCountsRaw = (clone $searchOnlyQuery)
            ->selectRaw('aircraft_type_key, COUNT(*) as total')
            ->groupBy('aircraft_type_key')
            ->pluck('total', 'aircraft_type_key')
            ->all();

        ksort($typeCountsRaw);
        $totalAcrossTypes = array_sum($typeCountsRaw);

        $cards = $this->filteredQuery(true)->scrollPaginate(max(1, $this->perPage ?: 25));

        $scopes = TaskCard::query()
            ->whereNotNull('scope')
            ->where('scope', '!=', '')
            ->distinct()
            ->orderBy('scope')
            ->pluck('scope')
            ->all();

        $existingSkills = TaskCard::query()
            ->whereNotNull('skill')
            ->where('skill', '!=', '')
            ->distinct()
            ->orderBy('skill')
            ->pluck('skill')
            ->all();

        $skills = array_values(array_unique(array_merge(TaskCard::SKILL_OPTIONS, $existingSkills)));

        $detailCard = null;
        $detailWos = collect();
        if ($this->isDetailModalOpen && $this->detailId !== null) {
            $detailCard = TaskCard::find($this->detailId);
            if ($detailCard) {
                $acTypeMap = \App\Models\Aircraft::query()
                    ->whereNotNull('registration')
                    ->whereNotNull('tipe')
                    ->get(['registration', 'tipe'])
                    ->mapWithKeys(static fn (\App\Models\Aircraft $ac): array => [
                        strtoupper(trim((string) $ac->registration)) => TaskCard::normalizeAircraftType((string) $ac->tipe),
                    ])
                    ->all();

                $detailWos = WoLog::query()
                    ->whereRaw("UPPER(TRIM(COALESCE(task_card, ''))) = ?", [$detailCard->task_card_key])
                    ->orderByDesc('date')
                    ->orderByDesc('id')
                    ->limit(100)
                    ->get(['id', 'date', 'wo_number', 'aircraft_registration', 'type', 'operator', 'plan_station', 'act_station', 'status', 'description'])
                    ->filter(static function (WoLog $wo) use ($detailCard, $acTypeMap): bool {
                        if ($detailCard->aircraft_type_key === '') {
                            return true;
                        }
                        $woType = TaskCard::normalizeAircraftType($wo->type);
                        if ($woType === '') {
                            $reg = strtoupper(trim((string) ($wo->aircraft_registration ?? '')));
                            $woType = $acTypeMap[$reg] ?? '';
                        }

                        return $woType === $detailCard->aircraft_type_key;
                    })
                    ->take(15)
                    ->values();
            }
        }

        return view('livewire.documents.task-cards', [
            'cards' => $cards,
            'typeCounts' => $typeCountsRaw,
            'totalAcrossTypes' => $totalAcrossTypes,
            'scopes' => $scopes,
            'skills' => $skills,
            'skillOptions' => TaskCard::SKILL_OPTIONS,
            'detailCard' => $detailCard,
            'detailWos' => $detailWos,
            'allowed' => strtoupper(implode(', ', Document::ALLOWED_EXTENSIONS)),
            'maxMb' => Document::MAX_KB / 1024,
        ])->layout('components.layouts.app', ['title' => 'Task Card Library']);
    }

    private function filteredQuery(bool $includeTypeTab): Builder
    {
        $query = TaskCard::query();

        if (trim($this->search) !== '') {
            $term = '%'.trim($this->search).'%';
            $query->where(function (Builder $q) use ($term): void {
                $q->where('task_card', 'like', $term)
                    ->orWhere('task_card_description', 'like', $term)
                    ->orWhere('wo_description', 'like', $term)
                    ->orWhere('aircraft_type', 'like', $term)
                    ->orWhere('scope', 'like', $term)
                    ->orWhere('skill', 'like', $term)
                    ->orWhere('ata', 'like', $term)
                    ->orWhere('wo_category', 'like', $term)
                    ->orWhere('operator', 'like', $term)
                    ->orWhere('materials', 'like', $term)
                    ->orWhere('tools', 'like', $term)
                    ->orWhere('first_wo_number', 'like', $term);
            });
        }

        if ($this->operatorFilter !== '') {
            $query->where('operator', $this->operatorFilter);
        }

        if ($this->woCategoryFilter !== '') {
            $query->where('wo_category', $this->woCategoryFilter);
        }

        if ($this->ataFilter !== '') {
            $query->where('ata', $this->ataFilter);
        }

        if ($this->scopeFilter === '__EMPTY__') {
            $query->where(function (Builder $q): void {
                $q->whereNull('scope')->orWhere('scope', '');
            });
        } elseif ($this->scopeFilter !== '') {
            $query->where('scope', $this->scopeFilter);
        }

        if ($this->skillFilter === '__EMPTY__') {
            $query->where(function (Builder $q): void {
                $q->whereNull('skill')->orWhere('skill', '');
            });
        } elseif ($this->skillFilter !== '') {
            $query->where('skill', $this->skillFilter);
        }

        if ($this->docFilter === 'with_file') {
            $query->whereNotNull('file_path')->where('file_path', '!=', '');
        } elseif ($this->docFilter === 'without_file') {
            $query->where(function (Builder $q): void {
                $q->whereNull('file_path')->orWhere('file_path', '');
            });
        }

        if ($includeTypeTab && $this->aircraftTypeFilter !== 'all') {
            $query->where('aircraft_type_key', $this->aircraftTypeFilter);
        }

        return $query
            ->orderBy('aircraft_type_key')
            ->orderBy('task_card_key');
    }
}

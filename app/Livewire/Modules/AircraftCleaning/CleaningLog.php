<?php

namespace App\Livewire\Modules\AircraftCleaning;

use App\Exports\AircraftCleaningExport;
use App\Exports\SpecialistProjectExport;
use App\Livewire\Traits\WithLogTable;
use App\Models\AircraftCleaning;
use App\Models\Airport;
use App\Models\CbmStation;
use App\Notifications\SystemNotification;
use App\Services\Auth\RbacTierService;
use App\Services\Dashboard\DashboardSummarySyncService;
use App\Support\DashboardScope;
use App\Support\DocNoNormalizer;
use App\Support\DocTypeNormalizer;
use Carbon\Carbon;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Shared CRUD for the General / Interior (DCI) / Exterior (DCE) cleaning logs.
 * Subclasses only describe which cleaning type they manage.
 */
abstract class CleaningLog extends Component
{
    use WithLogTable, WithPagination;

    public const STATUSES = ['Open', 'Closed'];

    public const SHIFTS = ['Morning', 'Afternoon', 'Night'];

    public $search = '';

    public $dateFilter = '';

    /** '' = semua, 'Open', 'Closed' */
    public $statusFilter = '';

    // dipakai oleh WithLogTable::setTab()
    public $activeTab = '';

    public $isModalOpen = false;

    #[Locked]
    public $deleteId = null;

    #[Locked]
    public $cleaningId;

    public $aircraft_registration = '';

    public $station = '';

    public $date = '';

    public $shift = '';

    public $status = 'Open';

    public $remarks = '';

    public $operator = '';

    public $doc_type = '';

    public $ref_no = '';

    /** Work start / finish as HH:MM; combined with the date into start_at / end_at (finish after midnight rolls to next day). */
    public $start_time = '';

    public $end_time = '';

    /** DB value of aircraft_cleanings.type, e.g. General, DCI, DCE */
    abstract protected function type(): string;

    /** @return array<int, string> */
    protected function types(): array
    {
        return [$this->type()];
    }

    /** Human title, e.g. "General Cleaning" */
    abstract protected function title(): string;

    abstract protected function subtitle(): string;

    /** Label of the "shift / team" column */
    protected function teamLabel(): string
    {
        return 'Shift / Regu';
    }

    protected function accent(): string
    {
        return 'green';
    }

    protected function section(): string
    {
        return 'Aircraft Cleaning';
    }

    /** Stations the current user may see/edit; null = all stations. */
    protected function allowedStations(): ?array
    {
        $user = auth()->user();

        return CbmStation::operationalStationsForUser($user) ?? DashboardScope::for($user)->stations;
    }

    protected function scopedQuery()
    {
        return AircraftCleaning::query()
            ->whereIn('type', $this->types())
            ->when($this->allowedStations(), fn ($q, $stations) => $q->whereIn('station', $stations));
    }

    protected function rules(): array
    {
        $stations = $this->allowedStations() ?? Airport::pluck('kode')->all();

        return [
            'aircraft_registration' => ['required', 'string', 'max:255'],
            'station' => ['required', 'string', Rule::in($stations)],
            'date' => ['required', 'date'],
            'shift' => ['required', Rule::in(self::SHIFTS)],
            'status' => $this->type() === 'Transit' ? ['nullable'] : ['required', Rule::in(self::STATUSES)],
            'doc_type' => ['nullable', 'string', 'max:60'],
            'ref_no' => ['nullable', 'string', 'max:100'],
            'remarks' => ['nullable', 'string', 'max:2000'],
            'operator' => ['nullable', 'string', 'max:255'],
            'start_time' => ['nullable', 'date_format:H:i', 'required_with:end_time'],
            'end_time' => ['nullable', 'date_format:H:i', 'required_with:start_time'],
        ];
    }

    protected function validationAttributes(): array
    {
        return [
            'aircraft_registration' => 'registrasi pesawat',
            'station' => 'station',
            'date' => 'tanggal',
            'shift' => 'shift',
            'status' => 'status',
            'start_time' => 'jam mulai',
            'end_time' => 'jam selesai',
        ];
    }

    public function create(): void
    {
        $this->resetInputFields();
        $stations = $this->allowedStations();
        $this->station = $stations && count($stations) === 1 ? $stations[0] : '';
        $this->date = now()->format('Y-m-d');
        $this->status = $this->type() === 'Transit' ? 'Closed' : 'Open';
        $this->isModalOpen = true;
    }

    public function edit($id): void
    {
        $this->resetInputFields();
        $record = $this->scopedQuery()->find($id);
        if (! $record) {
            $this->recordMissing();

            return;
        }

        $this->cleaningId = $record->id;
        $this->aircraft_registration = $record->aircraft_registration;
        $this->station = (string) $record->station;
        $this->date = Carbon::parse($record->date)->format('Y-m-d');
        $this->shift = (string) $record->shift;
        $this->status = $this->type() === 'Transit' ? 'Closed' : (in_array($record->status, ['Closed', 'Selesai'], true) ? 'Closed' : 'Open');
        $this->doc_type = (string) $record->doc_type;
        $this->ref_no = (string) $record->ref_no;
        $this->remarks = (string) $record->remarks;
        $this->operator = (string) $record->operator;
        $this->start_time = $record->start_at ? Carbon::parse($record->start_at)->format('H:i') : '';
        $this->end_time = $record->end_at ? Carbon::parse($record->end_at)->format('H:i') : '';
        $this->isModalOpen = true;
    }

    public function save(): void
    {
        RbacTierService::authorizeWrite(auth()->user());
        $this->aircraft_registration = strtoupper(trim($this->aircraft_registration));
        $this->station = strtoupper(trim((string) $this->station));
        $allowed = $this->allowedStations();
        if ($allowed !== null && $this->station !== '') {
            abort_unless(in_array($this->station, $allowed, true), 403, 'Station berada di luar kewenangan operasional Anda.');
        }
        $this->ref_no = DocNoNormalizer::normalizeOrEmpty($this->ref_no);
        $this->validate();

        // Same key the Excel import uses (registration + date + type) must stay unique
        $duplicate = AircraftCleaning::whereIn('type', $this->types())
            ->where('aircraft_registration', $this->aircraft_registration)
            ->whereDate('date', $this->date)
            ->when($this->cleaningId, fn ($q) => $q->where('id', '!=', $this->cleaningId))
            ->exists();

        if ($duplicate) {
            $this->addError('aircraft_registration', 'Data untuk pesawat dan tanggal ini sudah ada.');

            return;
        }

        [$start, $end] = $this->workWindow();

        $record = $this->cleaningId
            ? $this->scopedQuery()->find($this->cleaningId)
            : new AircraftCleaning(['type' => $this->type()]);
        if (! $record) {
            $this->recordMissing();
            $this->closeModal();

            return;
        }

        [$cleanDocType, $cleanRefNo] = DocTypeNormalizer::normalizePair($this->doc_type, $this->ref_no, $this->type());

        $payload = [
            'aircraft_registration' => $this->aircraft_registration,
            'station' => $this->station,
            'date' => $this->date,
            'shift' => $this->shift,
            'status' => $this->type() === 'Transit' ? 'Closed' : $this->status,
            'doc_type' => $cleanDocType,
            'ref_no' => $cleanRefNo,
            'remarks' => $this->remarks ?: null,
            'operator' => $this->operator ?: null,
            'start_at' => $start,
            'end_at' => $end,
        ];

        if ($start && $end) {
            $hours = round(Carbon::parse($start)->diffInMinutes(Carbon::parse($end)) / 60, 2);
            $mpCount = max(1, (int) ($record->man_power ?: 1));
            $payload['man_hour'] = round($hours * $mpCount, 2);
        }

        $record->fill($payload)->save();
        app(DashboardSummarySyncService::class)->invalidateAll();

        $this->notifyUser('success', 'Data '.$this->title().' berhasil disimpan!');
        $this->closeModal();
    }

    /** @return array{0: ?string, 1: ?string} start / end datetimes, or nulls when no times were entered */
    private function workWindow(): array
    {
        if (! $this->start_time || ! $this->end_time) {
            return [null, null];
        }
        $start = Carbon::parse($this->date.' '.$this->start_time);
        $end = Carbon::parse($this->date.' '.$this->end_time);
        if ($end->lte($start)) {
            $end->addDay();
        }

        return [$start->toDateTimeString(), $end->toDateTimeString()];
    }

    public function deleteConfirm($id): void
    {
        $record = $this->scopedQuery()->find($id);
        if (! $record) {
            $this->recordMissing();

            return;
        }
        $this->deleteId = $record->id;
    }

    public function cancelDelete(): void
    {
        $this->deleteId = null;
    }

    public function delete(): void
    {
        RbacTierService::authorizeWrite(auth()->user());
        if ($this->deleteId) {
            $this->scopedQuery()->whereKey($this->deleteId)->delete();
            $this->deleteId = null;
            app(DashboardSummarySyncService::class)->invalidateAll();
            $this->notifyUser('success', 'Data berhasil dihapus!');
        }
    }

    public function closeModal(): void
    {
        $this->isModalOpen = false;
        $this->resetInputFields();
    }

    /** The row is gone: it was replaced by an import, deleted by someone else, or is not in the user's stations. */
    private function recordMissing(): void
    {
        $this->dispatch('notify', ['icon' => 'warning', 'message' => 'Data tidak ditemukan. Mungkin sudah diperbarui oleh impor atau pengguna lain; muat ulang halaman.']);
    }

    protected function notifyUser(string $type, string $message): void
    {
        $this->dispatch('notify', ['icon' => $type, 'message' => $message]);
        auth()->user()->notify(new SystemNotification(['type' => $type, 'title' => 'Sistem', 'message' => $message]));
    }

    private function resetInputFields(): void
    {
        $this->cleaningId = null;
        $this->aircraft_registration = '';
        $this->station = '';
        $this->date = '';
        $this->shift = '';
        $this->status = 'Open';
        $this->doc_type = '';
        $this->ref_no = '';
        $this->remarks = '';
        $this->operator = '';
        $this->start_time = '';
        $this->end_time = '';
        $this->resetValidation();
    }

    public function exportExcel()
    {
        return Excel::download(
            new AircraftCleaningExport($this->search, $this->dateFilter, $this->type()),
            $this->type().' Cleaning Export '.date('Y-m-d').'.xlsx',
            \Maatwebsite\Excel\Excel::XLSX,
            SpecialistProjectExport::XLSX_HEADERS
        );
    }

    public function render()
    {
        $base = $this->scopedQuery();

        $isTransit = $this->type() === 'Transit';

        $counts = [
            '' => (clone $base)->count(),
            'Open' => $isTransit ? 0 : (clone $base)->whereIn('status', ['Open', 'Aktif'])->count(),
            'Closed' => $isTransit ? (clone $base)->count() : (clone $base)->whereIn('status', ['Closed', 'Selesai'])->count(),
        ];

        $query = (clone $base)
            ->when($this->search !== '', function ($q) {
                $term = '%'.$this->search.'%';
                $q->where(fn ($w) => $w->where('aircraft_registration', 'like', $term)
                    ->orWhere('doc_type', 'like', $term)
                    ->orWhere('ref_no', 'like', $term)
                    ->orWhere('operator', 'like', $term)
                    ->orWhere('station', 'like', $term)
                    ->orWhere('shift', 'like', $term)
                    ->orWhere('remarks', 'like', $term));
            })
            ->when($this->dateFilter, fn ($q) => $q->whereDate('date', $this->dateFilter))
            ->when($this->statusFilter === 'Open', fn ($q) => $q->whereIn('status', ['Open', 'Aktif']))
            ->when($this->statusFilter === 'Closed', fn ($q) => $q->whereIn('status', ['Closed', 'Selesai']))
            ->orderByDesc('date')
            ->orderByDesc('id');

        return view('livewire.modules.aircraft-cleaning.log', [
            'cleanings' => $query->scrollPaginate($this->perPage),
            'counts' => $counts,
            'stationOptions' => $this->allowedStations() ?? Airport::orderBy('kode')->pluck('kode')->all(),
            'meta' => [
                'title' => $this->title(),
                'subtitle' => $this->subtitle(),
                'teamLabel' => $this->teamLabel(),
                'accent' => $this->accent(),
                'section' => $this->section(),
            ],
            'shifts' => self::SHIFTS,
        ])->layout('components.layouts.app', ['title' => $this->title()]);
    }
}

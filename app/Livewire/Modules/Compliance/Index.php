<?php

namespace App\Livewire\Modules\Compliance;

use App\Helpers\RoleHelper;
use App\Models\Airport;
use App\Models\ComplianceEntry;
use App\Models\ComplianceShiftOff;
use App\Models\ComplianceStationConfig;
use App\Models\SyncSetting;
use App\Services\Auth\StationScopeService;
use App\Services\Compliance\ComplianceReport;
use App\Services\Compliance\ComplianceSyncService;
use App\Services\Master\MasterSettings;
use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Daily briefing, attendant list and 5R evidence per unit (AIEC, Cabin Maintenance, Aircraft Painting, Tambahan),
 * station and shift. Migrated from Google Apps Script Briefing Report as a 1-pintu module inside CBM web.
 *
 * Tabs:
 *   input     Monthly matrix grid (Tanggal x Station/Shift) + Upload / OFF-ON toggle + Export CSV (or Tambahan list)
 *   dashboard Executive Compliance Report (6 KPI cards, Top 3 / Needs Attention / Per-Shift, Executive Summary, Station table)
 *   log       Searchable history log with Lihat / Hapus actions
 *
 * compliance.view   read (every station for roles that follow a division, otherwise the user's own station)
 * compliance.upload upload / replace / delete / OFF-ON toggle for the unit the role belongs to
 */
class Index extends Component
{
    use WithFileUploads;

    #[Url(as: 'unit')]
    public string $unit = 'AIEC';

    #[Url(as: 'tab')]
    public string $activeTab = 'input'; // 'input' | 'dashboard' | 'log'

    public int $year;

    public int $month;

    public string $range = '7'; // kept for compatibility

    public string $reportFrom = '';

    public string $reportTo = '';

    public ?string $station = null; // kept for legacy pick() compatibility

    public string $logSearch = '';

    public string $logStation = '';

    public string $logShift = '';

    // Legacy inline upload hook (used by EXTRA / slot partial)
    /** @var array<string, mixed> */
    public array $files = [];

    // Tambahan: inline create form
    public ?string $extraStation = null;

    public ?string $extraDate = null;

    public string $extraShift = 'Pagi';

    public ?string $extraNote = null;

    // Upload Foto Modal
    public bool $showUploadModal = false;

    public string $upStation = '';

    public string $upDate = '';

    public string $upShift = '';

    public string $upNote = '';

    public $upFile5r = null;

    public $upFileAtt = null;

    public $upFileBrf = null;

    // Viewer / Edit Entry Modal
    public bool $showViewerModal = false;

    #[Locked]
    public ?int $viewerEntryId = null;

    /** @var array<string, mixed> */
    public array $viewerFiles = [];

    public function mount(): void
    {
        abort_unless(auth()->user()?->can('compliance.view'), 403);

        if (! array_key_exists($this->unit, config('compliance.units'))) {
            $this->unit = 'AIEC';
        }
        if (! in_array($this->activeTab, ['input', 'dashboard', 'log'], true)) {
            $this->activeTab = 'input';
        }

        $now = now();
        $minYear = (int) config('compliance.min_year', 2026);
        $minMonth = (int) config('compliance.min_month', 4);
        $this->year = max($minYear, $now->year);
        $this->month = ($this->year === $minYear) ? max($minMonth, $now->month) : $now->month;

        $this->resetReportRangeToMonth();
        $this->extraDate = $now->toDateString();
    }

    // ── scope & permission ───────────────────────────────────────────────

    /** @return array<int, string>|null null = every station */
    private function allowedStations(): ?array
    {
        $user = auth()->user();
        if (! $user) {
            return null;
        }

        $explicit = StationScopeService::resolveExplicitScope($user);
        if ($explicit['explicit']) {
            return $explicit['stations'];
        }

        $follows = $user->hasAnyRole([
            ...RoleHelper::GENERAL_SCOPE_ROLES,
            ...RoleHelper::NATIONAL_ADMIN_ROLES,
            ...RoleHelper::ALL_PIC,
            ...RoleHelper::COD_DESK,
            RoleHelper::ADMIN_CGK,
        ]);
        if ($user->can('registry.view_all') || $follows || ! $user->station) {
            return null;
        }

        return [strtoupper($user->station)];
    }

    private function canUpload(string $unit): bool
    {
        $user = auth()->user();
        if (! $user || ! $user->can('compliance.upload')) {
            return false;
        }

        return $user->hasAnyRole(config('compliance.upload_all_roles'))
            || $user->hasAnyRole(config("compliance.units.$unit.roles", []));
    }

    private function stationAllowed(string $station): bool
    {
        $allowed = $this->allowedStations();

        return $allowed === null || in_array(strtoupper($station), $allowed, true);
    }

    private function resetReportRangeToMonth(): void
    {
        $start = Carbon::create($this->year, $this->month, 1)->startOfDay();
        $endOfMonth = $start->copy()->endOfMonth()->startOfDay();
        $today = now()->startOfDay();

        $this->reportFrom = $start->toDateString();
        $this->reportTo = ($today->between($start, $endOfMonth) ? $today : $endOfMonth)->toDateString();
    }

    // ── navigation ───────────────────────────────────────────────────────

    public function setUnit(string $unit): void
    {
        $this->unit = array_key_exists($unit, config('compliance.units')) ? $unit : 'AIEC';
        $this->station = null;
        $this->logStation = '';
        $this->logShift = '';
        $this->logSearch = '';
        $this->files = [];
        $this->closeModal();
    }

    public function setTab(string $tab): void
    {
        $this->activeTab = in_array($tab, ['input', 'dashboard', 'log'], true) ? $tab : 'input';
    }

    public function setRange(string $range): void
    {
        $this->range = in_array($range, ['7', '30', '90', 'all'], true) ? $range : '7';
    }

    public function pick(?string $station): void
    {
        $this->station = $this->station === $station ? null : $station;
        $this->files = [];
    }

    public function prevMonth(): void
    {
        $minYear = (int) config('compliance.min_year', 2026);
        $minMonth = (int) config('compliance.min_month', 4);
        $y = $this->year;
        $m = $this->month - 1;
        if ($m < 1) {
            $m = 12;
            $y--;
        }
        if ($y < $minYear || ($y === $minYear && $m < $minMonth)) {
            return;
        }
        $this->year = $y;
        $this->month = $m;
        $this->resetReportRangeToMonth();
    }

    public function nextMonth(): void
    {
        $y = $this->year;
        $m = $this->month + 1;
        if ($m > 12) {
            $m = 1;
            $y++;
        }
        $this->year = $y;
        $this->month = $m;
        $this->resetReportRangeToMonth();
    }

    public function jumpToStationLog(string $station): void
    {
        $this->logStation = strtoupper(trim($station));
        $this->activeTab = 'log';
    }

    // ── sync from Google Sheet (AIEC & CBM) ──────────────────────────────

    public function syncNow(ComplianceSyncService $service): void
    {
        abort_unless(auth()->user()->can('registry.view_all'), 403);

        $targetUnit = in_array($this->unit, ['AIEC', 'CBM'], true) ? $this->unit : 'AIEC';
        $stats = $service->sync($targetUnit);
        $this->dispatch('notify', $stats === null
            ? ['icon' => 'error', 'message' => $service->lastError() ?? 'Sinkronisasi gagal.', 'timer' => 7000]
            : ['icon' => 'success', 'message' => "[{$targetUnit}] {$stats['read']} entri dibaca, {$stats['created']} baru, {$stats['updated']} diperbarui."]);
    }

    // ── Upload Foto Modal ────────────────────────────────────────────────

    public function openUploadModal(string $station = '', string $date = '', string $shift = ''): void
    {
        abort_unless($this->canUpload($this->unit), 403, 'Anda tidak dapat mengunggah bukti untuk unit ini.');

        $station = strtoupper(trim($station));
        if ($station !== '') {
            abort_unless($this->stationAllowed($station), 403);
        }

        $this->resetValidation();
        $this->upFile5r = null;
        $this->upFileAtt = null;
        $this->upFileBrf = null;
        $this->upNote = '';
        $this->upStation = $station;

        if ($date !== '') {
            $this->upDate = $date;
        } else {
            $today = now();
            $this->upDate = ($today->year === $this->year && $today->month === $this->month)
                ? $today->toDateString()
                : Carbon::create($this->year, $this->month, 1)->toDateString();
        }

        $allowedShifts = $station !== '' ? $this->availableShiftsForStation($station) : [];
        if ($shift !== '' && (empty($allowedShifts) || in_array($shift, $allowedShifts, true))) {
            $this->upShift = $shift;
        } elseif (count($allowedShifts) === 1) {
            $this->upShift = $allowedShifts[0];
        } else {
            $this->upShift = '';
        }

        $this->showUploadModal = true;
    }

    public function updatedUpStation(string $value): void
    {
        $station = strtoupper(trim($value));
        $this->upStation = $station;
        if ($station === '') {
            $this->upShift = '';

            return;
        }
        $shifts = $this->availableShiftsForStation($station);
        if (count($shifts) === 1) {
            $this->upShift = $shifts[0];
        } elseif (! in_array($this->upShift, $shifts, true)) {
            $this->upShift = '';
        }
    }

    public function clearUploadSlot(string $doc): void
    {
        match ($doc) {
            '5r' => $this->upFile5r = null,
            'att' => $this->upFileAtt = null,
            'brf' => $this->upFileBrf = null,
            default => null,
        };
    }

    public function saveUpload(): void
    {
        abort_unless($this->canUpload($this->unit), 403, 'Anda tidak dapat mengunggah bukti untuk unit ini.');

        $this->upStation = strtoupper(trim($this->upStation));
        $this->validate([
            'upStation' => ['required', 'string', 'regex:/^[A-Za-z0-9]{2,10}$/'],
            'upDate' => ['required', 'date', 'before_or_equal:today'],
            'upShift' => ['required', 'string', 'max:15'],
            'upNote' => ['nullable', 'string', 'max:200'],
        ], [
            'upStation.required' => 'Pilih stasiun terlebih dahulu.',
            'upDate.before_or_equal' => 'Tanggal tidak boleh di masa depan.',
            'upShift.required' => 'Pilih shift terlebih dahulu.',
        ]);

        abort_unless($this->stationAllowed($this->upStation), 403);

        $chosen = array_filter([
            '5r' => $this->upFile5r,
            'att' => $this->upFileAtt,
            'brf' => $this->upFileBrf,
        ]);

        if ($chosen === []) {
            $this->addError('upFile5r', 'Pilih minimal 1 foto/dokumen untuk diunggah.');

            return;
        }

        $maxKb = (int) config('compliance.upload.max_mb', 8) * 1024;
        $mimes = implode(',', (array) config('compliance.upload.mimes', ['jpg', 'jpeg', 'png', 'webp', 'pdf']));
        foreach ($chosen as $doc => $file) {
            $v = Validator::make(['file' => $file], ['file' => ['required', 'file', "mimes:{$mimes}", "max:{$maxKb}"]], [
                'file.mimes' => 'Bukti harus berupa foto (JPG, PNG, WEBP) atau PDF.',
                'file.max' => 'Ukuran bukti maksimal '.config('compliance.upload.max_mb', 8).' MB.',
            ]);
            if ($v->fails()) {
                $this->addError('upFile'.ucfirst($doc), $v->errors()->first('file'));

                return;
            }
        }

        $shift = ucfirst(strtolower(trim($this->upShift)));
        if ($this->unit !== 'EXTRA') {
            $validShifts = $this->availableShiftsForStation($this->upStation);
            if ($validShifts !== [] && ! in_array($shift, $validShifts, true)) {
                $this->addError('upShift', "Shift {$shift} tidak tersedia untuk station {$this->upStation}.");

                return;
            }
        }

        $entry = $this->findOrCreateEntry($this->unit, $this->upStation, $this->upDate, $shift, $this->upNote ?: null);

        foreach ($chosen as $doc => $file) {
            $this->storeEvidenceFile($entry, $doc, $file);
        }

        $entry->uploaded_by = auth()->id();
        $entry->submitted_at = now();
        $entry->save();

        // Automatically clear any manual OFF flag on this slot when evidence is submitted
        if ($this->unit !== 'EXTRA') {
            ComplianceShiftOff::where('unit', $this->unit)
                ->where('station', $this->upStation)
                ->whereDate('work_date', $this->upDate)
                ->where('shift', $shift)
                ->delete();
        }

        $this->closeModal();
        $this->dispatch('notify', ['icon' => 'success', 'message' => "Foto {$this->upStation} ({$this->upDate} {$shift}) tersimpan."]);
    }

    // ── Viewer / Edit Entry Modal ────────────────────────────────────────

    public function openViewModal(int $entryId): void
    {
        $entry = ComplianceEntry::where('unit', $this->unit)->findOrFail($entryId);
        abort_unless($this->stationAllowed($entry->station), 403);

        $this->viewerEntryId = $entry->id;
        $this->viewerFiles = [];
        $this->showViewerModal = true;
    }

    public function openViewModalBySlot(string $station, string $date, string $shift): void
    {
        $station = strtoupper(trim($station));
        abort_unless($this->stationAllowed($station), 403);

        $entry = ComplianceEntry::where('unit', $this->unit)
            ->where('station', $station)
            ->whereDate('work_date', $date)
            ->where('shift', $shift)
            ->orderBy('id')
            ->first();

        if ($entry) {
            $this->openViewModal($entry->id);
        } elseif ($this->canUpload($this->unit)) {
            $this->openUploadModal($station, $date, $shift);
        }
    }

    public function updatedViewerFiles(mixed $value, string $doc): void
    {
        unset($this->viewerFiles[$doc]);
        if (! $value || ! is_object($value) || ! $this->viewerEntryId) {
            return;
        }
        abort_unless(array_key_exists($doc, config('compliance.documents')), 422);

        $entry = ComplianceEntry::where('unit', $this->unit)->findOrFail($this->viewerEntryId);
        abort_unless($this->canUpload($entry->unit) && $this->stationAllowed($entry->station), 403);

        if (! $this->validateUploadedEvidence($value)) {
            return;
        }

        $this->storeEvidenceFile($entry, $doc, $value);
        $entry->uploaded_by = auth()->id();
        $entry->submitted_at = now();
        $entry->save();

        $this->dispatch('notify', ['icon' => 'success', 'message' => config('compliance.documents.'.$doc).' diperbarui.']);
    }

    public function removeDoc(int $entryId, string $doc): void
    {
        $entry = ComplianceEntry::where('unit', $this->unit)->findOrFail($entryId);
        abort_unless($this->canUpload($entry->unit) && $this->stationAllowed($entry->station), 403);
        abort_unless(array_key_exists($doc, config('compliance.documents')), 422);

        $column = 'url_'.$doc;
        $idColumn = 'id_'.$doc;
        $this->deleteFileOf($entry->{$column});
        $entry->update([$column => null, $idColumn => null]);
        $this->dispatch('notify', ['icon' => 'success', 'message' => 'Bukti dihapus.']);
    }

    public function deleteEntry(int $entryId): void
    {
        $entry = ComplianceEntry::where('unit', $this->unit)->findOrFail($entryId);
        abort_unless($this->canUpload($entry->unit) && $this->stationAllowed($entry->station), 403);

        foreach (['5r', 'att', 'brf'] as $doc) {
            $this->deleteFileOf($entry->{'url_'.$doc});
        }

        $entry->delete();

        if ($this->viewerEntryId === $entryId) {
            $this->closeModal();
        }

        $this->dispatch('notify', ['icon' => 'success', 'message' => 'Entry dihapus.']);
    }

    // ── Manual OFF / ON toggle (persisted in DB) ─────────────────────────

    public function toggleCellOff(string $station, string $date, string $shift): void
    {
        abort_unless($this->unit !== 'EXTRA', 422);
        abort_unless($this->canUpload($this->unit), 403, 'Anda tidak berwenang mengubah status OFF/ON unit ini.');

        $station = strtoupper(trim($station));
        $shift = ucfirst(strtolower(trim($shift)));
        abort_unless($this->stationAllowed($station), 403);

        $existing = ComplianceShiftOff::where('unit', $this->unit)
            ->where('station', $station)
            ->whereDate('work_date', $date)
            ->where('shift', $shift)
            ->first();

        if ($existing) {
            $existing->delete();
            $statusLabel = 'ON';
        } else {
            ComplianceShiftOff::create([
                'unit' => $this->unit,
                'station' => $station,
                'work_date' => $date,
                'shift' => $shift,
                'marked_by' => auth()->id(),
            ]);
            $statusLabel = 'OFF';
        }

        if ($this->showUploadModal) {
            $this->closeModal();
        }

        $this->dispatch('notify', ['icon' => 'success', 'message' => "{$station} {$date} {$shift} -> {$statusLabel}"]);
    }

    public function closeModal(): void
    {
        $this->showUploadModal = false;
        $this->showViewerModal = false;
        $this->viewerEntryId = null;
        $this->upFile5r = null;
        $this->upFileAtt = null;
        $this->upFileBrf = null;
        $this->viewerFiles = [];
        $this->resetValidation();
    }

    // ── Export CSV ───────────────────────────────────────────────────────

    public function exportCsv(ComplianceReport $report)
    {
        $allowed = $this->allowedStations();
        $matrix = $report->buildMonthlyMatrix($this->year, $this->month, $allowed, $this->unit);
        $monthLabel = Carbon::create($this->year, $this->month, 1)->translatedFormat('F');
        $filename = "{$this->unit} Monitoring {$monthLabel} {$this->year}.csv";

        return response()->streamDownload(function () use ($matrix): void {
            $out = fopen('php://output', 'w');
            $header = ['Tanggal'];
            foreach ($matrix['stations'] as $code => $cfg) {
                foreach ($cfg['shifts'] as $shift) {
                    $header[] = "{$code} {$shift}";
                }
            }
            fputcsv($out, $header);

            foreach ($matrix['days'] as $day) {
                $row = [$day['date']];
                foreach ($matrix['stations'] as $code => $cfg) {
                    foreach ($cfg['shifts'] as $shift) {
                        $cell = $day['cells'][$code.'|'.$shift] ?? null;
                        $val = match ($cell['status'] ?? 'empty') {
                            'auto_off', 'manual_off' => 'OFF',
                            'complete' => '3/3',
                            'partial' => ($cell['photo_count'] ?? 0).'/3',
                            default => '0',
                        };
                        $row[] = $val;
                    }
                }
                fputcsv($out, $row);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    // ── Legacy inline upload hook & EXTRA form ───────────────────────────

    /**
     * Livewire hook: a file was chosen in $files[$key].
     * $key is "{date}_{shift}_{doc}" or, for Tambahan, "e{entryId}_{doc}".
     */
    public function updatedFiles(mixed $value, string $key): void
    {
        $file = $value;
        unset($this->files[$key]);
        if (! $file || ! is_object($file)) {
            return;
        }

        if (! $this->validateUploadedEvidence($file)) {
            return;
        }

        abort_unless($this->canUpload($this->unit), 403, 'Anda tidak dapat mengunggah bukti untuk unit ini.');

        if (preg_match('/^e(\d+)_(brf|att|5r)$/', $key, $m)) {
            abort_unless($this->unit === 'EXTRA', 422);
            $entry = ComplianceEntry::where('unit', 'EXTRA')->findOrFail((int) $m[1]);
            abort_unless($this->stationAllowed($entry->station), 403);
            $doc = $m[2];
        } elseif (preg_match('/^(\d{4}-\d{2}-\d{2})_([A-Za-z]+)_(brf|att|5r)$/', $key, $m)) {
            abort_unless($this->station && $this->stationAllowed($this->station), 403);
            [$date, $shift, $doc] = [$m[1], ucfirst(strtolower($m[2])), $m[3]];
            $slots = app(ComplianceReport::class)->slots($this->unit, $this->station, Carbon::parse($date), Carbon::parse($date));
            abort_unless($slots !== [] && in_array([$date, $shift], $slots, true), 422, 'Shift ini tidak ada pada jadwal.');
            abort_unless(Carbon::parse($date)->lte(now()->endOfDay()), 422);

            $entry = $this->findOrCreateEntry($this->unit, $this->station, $date, $shift);
        } else {
            abort(422, 'Kunci unggahan tidak dikenal.');
        }

        $this->storeEvidenceFile($entry, $doc, $file);
        $entry->uploaded_by = auth()->id();
        $entry->submitted_at = $entry->submitted_at ?: now();
        $entry->save();

        $this->dispatch('notify', ['icon' => 'success', 'message' => config('compliance.documents.'.$doc).' tersimpan.']);
    }

    public function addExtra(): void
    {
        abort_unless($this->canUpload('EXTRA') && $this->unit === 'EXTRA', 403);

        $shifts = app(MasterSettings::class)->shiftLabels();
        $data = $this->validate([
            'extraStation' => ['required', 'string', 'regex:/^[A-Za-z]{3,4}$/'],
            'extraDate' => ['required', 'date', 'before_or_equal:today', 'after_or_equal:'.now()->subDays(60)->toDateString()],
            'extraShift' => ['required', 'in:'.implode(',', $shifts)],
            'extraNote' => ['nullable', 'string', 'max:200'],
        ], [
            'extraStation.regex' => 'Kode station 3-4 huruf (contoh: CGK).',
            'extraDate.before_or_equal' => 'Tanggal tidak boleh di masa depan.',
            'extraDate.after_or_equal' => 'Tanggal maksimal 60 hari ke belakang.',
        ], ['extraStation' => 'station', 'extraDate' => 'tanggal', 'extraShift' => 'shift']);

        $station = strtoupper($data['extraStation']);
        abort_unless($this->stationAllowed($station), 403);

        ComplianceEntry::create([
            'entry_id' => 'WEB|EXTRA|'.$station.'|'.$data['extraDate'].'|'.$data['extraShift'].'|'.now()->format('His').'|'.Str::lower(Str::random(4)),
            'unit' => 'EXTRA',
            'station' => $station,
            'work_date' => $data['extraDate'],
            'shift' => $data['extraShift'],
            'uploaded_by' => auth()->id(),
            'submitted_at' => now(),
            'note' => $data['extraNote'] ?: null,
        ]);

        $this->reset(['extraNote']);
        $this->station = $station;
        $this->dispatch('notify', ['icon' => 'success', 'message' => 'Baris tambahan dibuat. Unggah buktinya di bawah.']);
    }

    // ── helpers ──────────────────────────────────────────────────────────

    private function findOrCreateEntry(string $unit, string $station, string $date, string $shift, ?string $note = null): ComplianceEntry
    {
        if ($unit === 'EXTRA') {
            return ComplianceEntry::create([
                'entry_id' => 'WEB|EXTRA|'.$station.'|'.$date.'|'.$shift.'|'.now()->format('His').'|'.Str::lower(Str::random(4)),
                'unit' => 'EXTRA',
                'station' => $station,
                'work_date' => $date,
                'shift' => $shift,
                'note' => $note,
                'uploaded_by' => auth()->id(),
                'submitted_at' => now(),
            ]);
        }

        $entry = ComplianceEntry::where('unit', $unit)
            ->where('station', $station)
            ->whereDate('work_date', $date)
            ->where('shift', $shift)
            ->orderBy('id')
            ->first();

        if (! $entry) {
            $entry = new ComplianceEntry([
                'entry_id' => 'WEB|'.$unit.'|'.$station.'|'.$date.'|'.$shift,
                'unit' => $unit,
                'station' => $station,
                'work_date' => $date,
                'shift' => $shift,
            ]);
        }

        return $entry;
    }

    private function validateUploadedEvidence(mixed $file): bool
    {
        $max = (int) config('compliance.upload.max_mb', 8) * 1024;
        $validator = Validator::make(['file' => $file], ['file' => ['required', 'file', 'mimes:'.implode(',', config('compliance.upload.mimes')), "max:$max"]], [
            'file.mimes' => 'Bukti harus berupa foto (JPG, PNG, WEBP) atau PDF.',
            'file.max' => 'Ukuran bukti maksimal '.config('compliance.upload.max_mb', 8).' MB.',
            'file.file' => 'Berkas tidak valid.',
            'file.uploaded' => 'Unggahan gagal. Coba lagi.',
        ]);

        if ($validator->fails()) {
            $this->dispatch('notify', ['icon' => 'error', 'message' => $validator->errors()->first('file'), 'timer' => 6000]);

            return false;
        }

        return true;
    }

    private function storeEvidenceFile(ComplianceEntry $entry, string $doc, mixed $file): void
    {
        $disk = (string) config('compliance.upload.disk', 'public');
        $dateObj = Carbon::parse($entry->work_date);
        $dir = config('compliance.upload.dir', 'compliance').'/'.$entry->unit.'/'.$dateObj->format('Y-m');
        $name = strtolower($entry->station.'_'.$dateObj->format('Ymd').'_'.$entry->shift.'_'.$doc.'_'.now()->format('His').'_'.Str::lower(Str::random(5))).'.'.$file->extension();
        $path = $file->storeAs($dir, $name, $disk);

        $column = 'url_'.$doc;
        $idColumn = 'id_'.$doc;
        $this->deleteFileOf($entry->{$column});
        $entry->{$column} = Storage::disk($disk)->url($path);
        $entry->{$idColumn} = null;
    }

    private function deleteFileOf(?string $url): void
    {
        $disk = config('compliance.upload.disk', 'public');
        $prefix = rtrim(Storage::disk($disk)->url(''), '/').'/';
        if ($url && str_starts_with($url, $prefix)) {
            Storage::disk($disk)->delete(substr($url, strlen($prefix)));
        }
    }

    /** @return array<int, string> */
    private function availableShiftsForStation(string $station): array
    {
        $station = strtoupper(trim($station));
        if ($this->unit === 'AIEC' || $this->unit === 'CBM') {
            $map = ComplianceStationConfig::activeStationsMap($this->unit);

            return array_values((array) ($map[$station]['shifts'] ?? []));
        }

        return app(MasterSettings::class)->shiftLabels();
    }

    // ── render ───────────────────────────────────────────────────────────

    public function render(ComplianceReport $report)
    {
        $allowed = $this->allowedStations();
        $monthStart = Carbon::create($this->year, $this->month, 1)->startOfDay();
        $monthEnd = $monthStart->copy()->endOfMonth()->startOfDay();
        $monthLabel = $monthStart->locale('id')->translatedFormat('F Y');
        $minYear = (int) config('compliance.min_year', 2026);
        $minMonth = (int) config('compliance.min_month', 4);
        $canPrevMonth = ! ($this->year === $minYear && $this->month === $minMonth);

        // Lazy-load Matrix grid (only needed on Input Laporan tab)
        $needMatrix = $this->unit !== 'EXTRA' && $this->activeTab === 'input';
        $matrix = $needMatrix
            ? $report->buildMonthlyMatrix($this->year, $this->month, $allowed, $this->unit)
            : ['stations' => [], 'days' => [], 'footer' => [], 'entries_count' => 0];

        // Station options for Upload Modal & Log filter
        $extraEntries = collect();
        if ($this->unit === 'EXTRA') {
            $extraEntries = ComplianceEntry::query()
                ->with('uploader:id,name')
                ->where('unit', 'EXTRA')
                ->whereDate('work_date', '>=', $monthStart->toDateString())
                ->whereDate('work_date', '<=', $monthEnd->toDateString())
                ->when($allowed !== null, fn ($q) => $q->whereIn('station', $allowed))
                ->orderByDesc('work_date')
                ->orderByDesc('id')
                ->get();

            $stationOptions = Airport::where('status', 'Aktif')
                ->orderBy('kode')
                ->pluck('kode')
                ->when($allowed !== null, fn ($c) => $c->intersect($allowed))
                ->values();
        } elseif ($needMatrix) {
            $stationOptions = collect(array_keys($matrix['stations']));
        } else {
            $stationOptions = collect(array_keys($report->matrixStations($this->unit, $monthStart, $monthEnd, $allowed)));
        }

        // Lazy-load Dashboard data (only needed on Dashboard tab)
        $fromDate = $this->reportFrom !== '' ? Carbon::parse($this->reportFrom) : $monthStart;
        $toDate = $this->reportTo !== '' ? Carbon::parse($this->reportTo) : $monthEnd;
        if ($fromDate->gt($toDate)) {
            [$fromDate, $toDate] = [$toDate, $fromDate];
        }
        $dashboard = $this->activeTab === 'dashboard'
            ? $report->buildDashboard($fromDate, $toDate, $allowed, $this->unit)
            : [
                'report' => ['stations' => [], 'total' => ['expected' => 0, 'submitted' => 0, 'complete' => 0, 'percent' => null], 'unit' => $this->unit],
                'avg_compliance' => null,
                'total_missing' => 0,
                'total_incomplete' => 0,
                'full_photo_pct' => null,
                'last_day' => ['expected' => 0, 'submitted' => 0, 'complete' => 0, 'percent' => null],
                'last_day_label' => '',
                'top_stations' => [],
                'low_stations' => [],
                'shift_stats' => [],
                'station_rows' => [],
            ];

        // Lazy-load Log entries (only needed on Log tab)
        $logEntries = $this->activeTab === 'log'
            ? ComplianceEntry::query()
                ->with('uploader:id,name')
                ->where('unit', $this->unit)
                ->whereDate('work_date', '>=', $monthStart->toDateString())
                ->whereDate('work_date', '<=', $monthEnd->toDateString())
                ->when($allowed !== null, fn ($q) => $q->whereIn('station', $allowed))
                ->when($this->logStation !== '', fn ($q) => $q->where('station', strtoupper($this->logStation)))
                ->when($this->logShift !== '', fn ($q) => $q->where('shift', $this->logShift))
                ->when(trim($this->logSearch) !== '', function ($q): void {
                    $term = trim($this->logSearch);
                    $q->where(function ($sub) use ($term): void {
                        $sub->where('station', 'like', "%{$term}%")
                            ->orWhere('work_date', 'like', "%{$term}%")
                            ->orWhere('shift', 'like', "%{$term}%")
                            ->orWhere('note', 'like', "%{$term}%");
                    });
                })
                ->orderByDesc('work_date')
                ->orderBy('shift')
                ->orderByDesc('id')
                ->get()
            : collect();

        $totalMonthEntries = $needMatrix
            ? (int) ($matrix['entries_count'] ?? 0)
            : ($this->unit === 'EXTRA'
                ? $extraEntries->count()
                : ComplianceEntry::query()
                    ->where('unit', $this->unit)
                    ->whereDate('work_date', '>=', $monthStart->toDateString())
                    ->whereDate('work_date', '<=', $monthEnd->toDateString())
                    ->when($allowed !== null, fn ($q) => $q->whereIn('station', $allowed))
                    ->count());

        // Viewer modal entry
        $viewerEntry = null;
        if ($this->showViewerModal && $this->viewerEntryId) {
            $candidate = ComplianceEntry::with('uploader:id,name')->where('unit', $this->unit)->find($this->viewerEntryId);
            if ($candidate && $this->stationAllowed($candidate->station)) {
                $viewerEntry = $candidate;
            }
        }

        $upShiftOptions = $this->upStation !== ''
            ? $this->availableShiftsForStation($this->upStation)
            : app(MasterSettings::class)->shiftLabels();
        if ($upShiftOptions === []) {
            $upShiftOptions = app(MasterSettings::class)->shiftLabels();
        }

        $setting = SyncSetting::for(ComplianceSyncService::Key);

        return view('livewire.modules.compliance.index', [
            'matrix' => $matrix,
            'dashboard' => $dashboard,
            'fromDate' => $fromDate,
            'toDate' => $toDate,
            'monthLabel' => $monthLabel,
            'canPrevMonth' => $canPrevMonth,
            'logEntries' => $logEntries,
            'totalMonthEntries' => $totalMonthEntries,
            'extraEntries' => $extraEntries,
            'viewerEntry' => $viewerEntry,
            'units' => config('compliance.units'),
            'setting' => $setting,
            'canSync' => auth()->user()->can('registry.view_all') && in_array($this->unit, ['AIEC', 'CBM'], true),
            'canUpload' => $this->canUpload($this->unit),
            'documents' => config('compliance.documents'),
            'shifts' => app(MasterSettings::class)->shiftLabels(),
            'upShiftOptions' => $upShiftOptions,
            'stationOptions' => $stationOptions,
            'logStationOptions' => $this->unit === 'EXTRA'
                ? $extraEntries->pluck('station')->unique()->sort()->values()
                : $stationOptions,
        ])->layout('components.layouts.app', ['title' => 'Briefing & 5R Compliance']);
    }
}

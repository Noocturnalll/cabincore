<?php

namespace App\Livewire\Modules\Inspection;

use App\Exports\AcscExport;
use App\Helpers\RoleHelper;
use App\Models\AcscCalendarOverride;
use App\Models\AcscDefect;
use App\Models\AcscInspection;
use App\Models\Aircraft;
use App\Models\AuditLog;
use App\Models\CbmStation;
use App\Models\IctFinding;
use App\Models\InspectionChecklistItem;
use App\Services\Acsc\AcscCalendarPlanner;
use App\Services\Acsc\AcscDefectAttachmentService;
use App\Services\Acsc\AcscDefectPhotoService;
use App\Services\Acsc\AcscDefectStatusResolver;
use App\Services\Acsc\AcscFindingAnalyticsService;
use App\Services\Acsc\AcscFleetService;
use App\Services\Acsc\AcscIctReconciliationService;
use App\Services\Acsc\AcscInspectionService;
use App\Services\Acsc\AcscPersonnelKpiService;
use App\Services\Acsc\AcscScoreCalculator;
use App\Services\Acsc\AcscSummaryService;
use App\Services\Auth\RbacTierService;
use App\Services\Ict\IctFindingMatcher;
use App\Services\Master\MasterSettings;
use App\Support\DocNoNormalizer;
use Carbon\Carbon;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use InvalidArgumentException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use Maatwebsite\Excel\Facades\Excel;
use Spatie\Permission\Models\Role;

class AcSurveillance extends Component
{
    use WithFileUploads;
    use WithPagination;

    public string $activeTab = 'ringkasan';

    // Filters for Ringkasan & Dashboard
    public int $year;

    public ?int $quarter;

    public string $leaderboardAoc = 'BATIK AIR';

    public string $leaderboardMode = 'latest';

    // Filters for Calendar
    public int $calYear;

    public int $calMonth;

    public bool $editManual = false;

    public string $statusSearch = '';

    // Filters for Riwayat
    public string $historySearch = '';

    public string $historyAoc = '';

    public string $historyDateFrom = '';

    public string $historyDateTo = '';

    // Filters for ICT Tab
    public string $ictSubTab = 'database'; // database | reconcile

    public string $ictSearch = '';

    public string $ictCategory = '';

    public string $ictOperator = '';

    public string $ictPhysicalStatus = '';

    // Filters for ICT Cross-Check (Reconciliation) Sub-Tab
    public string $recPreset = 'a'; // m | q | y | a

    public string $recDateFrom = '';

    public string $recDateTo = '';

    public string $recStatusFilter = ''; // '' | done | similar | missing | out

    public string $recIctStatusFilter = ''; // '' | OPEN | CLOSED

    public string $recSearch = '';

    public int $recPage = 1;

    public int $recOnlyPage = 1;

    public $ictUploadFile = null;

    // Filters for Findings Tab (A/C Finding & Item Findings)
    public string $findingsSubTab = 'ac'; // ac | item

    public string $findingAoc = '';

    public string $findingArea = '';

    public string $findingStatus = '';

    public string $findingSearch = '';

    public int $findingPage = 1;

    public string $itemPreset = 'a'; // a | m | w

    public string $itemDateFrom = '';

    public string $itemDateTo = '';

    public string $itemAoc = '';

    public string $itemStatus = '';

    public string $itemSurveyor = '';

    public string $itemCategory = '';

    public string $itemSearch = '';

    public int $itemPage = 1;

    // Filters & Modal for KPI Personel Tab
    public string $kpiPreset = 'q'; // m | q | y | a

    public string $kpiDateFrom = '';

    public string $kpiDateTo = '';

    public bool $showKpiPersonModal = false;

    public ?string $selectedKpiPerson = null;

    // Filters for Non-Rotasi Tab (aircraft in Master DB not present in latest AC Rotation)
    public string $nonRotSearch = '';

    public string $nonRotAoc = '';

    // Input Form state
    public string $f_acreg = '';

    public string $f_operator = '';

    public string $f_actype = '';

    public string $f_sta = 'CGK';

    public string $f_date = '';

    public string $f_surveyor = '';

    public string $f_remarks = '';

    public bool $f_has_biz = false;

    /** @var array<string, array{area: string, group: ?string, item: string, func: ?int, appearance: ?int}> */
    public array $ratingState = [];

    /** @var array<int, array{id: int, area: string, docType: string, noDoc: string, status: string, description: string, photos: array}> */
    public array $defects = [];

    public int $defectIdSeq = 0;

    /** @var array<int, mixed> */
    public array $photoUploads = [];

    #[Locked]
    public ?int $editingInspectionId = null;

    // Detail Modal state
    public bool $showDetailModal = false;

    public ?int $selectedInspectionId = null;

    // Add Aircraft to Plan Modal state
    public bool $showAddPlanModal = false;

    public ?string $addPlanDate = null;

    public string $addPlanReg = '';

    // Fleet Status Modal state (Aktif / AOG / Maintenance)
    public bool $showFleetStatusModal = false;

    public ?string $fleetStatusReg = null;

    public string $fleetStatusVal = 'Aktif';

    public ?string $fleetStatusOperator = null;

    public ?string $fleetStatusType = null;

    /**
     * @var array<string, mixed>|null
     */
    public ?array $fleetStatusLiveInfo = null;

    public function mount(): void
    {
        $now = now();
        $this->year = $now->year;
        $this->quarter = (int) ceil($now->month / 3);

        $this->calYear = $now->year;
        $this->calMonth = $now->month;

        $this->f_date = $now->toDateString();
        $this->f_surveyor = 'Deni';

        $this->kpiDateFrom = $now->copy()->startOfQuarter()->toDateString();
        $this->kpiDateTo = $now->toDateString();
    }

    public static function ratingKey(string $area, ?string $group, string $item): string
    {
        $normalizedGroup = ($group !== null && trim($group) !== '') ? trim($group) : '__NULL__';

        return "{$area}|{$normalizedGroup}|{$item}";
    }

    public function updatedFACreg(string $val): void
    {
        $val = strtoupper(trim($val));
        $ac = Aircraft::where('registration', $val)->first();
        $bizPrefix = strtoupper((string) config('acsc.business_class_operator_prefix', 'BATIK'));
        if ($ac) {
            $this->f_operator = $ac->maskapai ?? '';
            $this->f_actype = $ac->tipe ?? $ac->type_raw ?? '';
            $this->f_has_biz = str_starts_with(strtoupper($this->f_operator), $bizPrefix);
        } else {
            $this->f_operator = '';
            $this->f_actype = '';
            $this->f_has_biz = false;
        }

        if (! $this->f_has_biz) {
            $bizGroup = (string) config('acsc.business_class_group', 'C CLASS SEAT');
            $this->ratingState = array_filter(
                $this->ratingState,
                static fn (array $entry): bool => ($entry['group'] ?? null) !== $bizGroup
            );
        }
    }

    public function setRating(string $area, string $item, string $dim, int $val, ?string $group = null): void
    {
        if (! in_array($dim, ['func', 'appearance'], true) || $val < 1 || $val > 5) {
            return;
        }

        $groupLabel = ($group !== null && trim($group) !== '') ? trim($group) : null;
        $key = self::ratingKey($area, $groupLabel, $item);
        if (! isset($this->ratingState[$key])) {
            $this->ratingState[$key] = [
                'area' => $area,
                'group' => $groupLabel,
                'item' => $item,
                'func' => null,
                'appearance' => null,
            ];
        }

        if (($this->ratingState[$key][$dim] ?? null) === $val) {
            $this->ratingState[$key][$dim] = null;
        } else {
            $this->ratingState[$key][$dim] = $val;
        }

        if (($this->ratingState[$key]['func'] ?? null) === null && ($this->ratingState[$key]['appearance'] ?? null) === null) {
            unset($this->ratingState[$key]);
        }
    }

    public function setAreaAllGood(string $areaName): void
    {
        $checklist = InspectionChecklistItem::acscStructure();
        $bizGroup = (string) config('acsc.business_class_group', 'C CLASS SEAT');
        foreach ($checklist as $area) {
            if ($area['name'] !== $areaName) {
                continue;
            }
            foreach ($area['groups'] as $group) {
                $rawGroup = $group['label'] ?? null;
                if ($rawGroup === $bizGroup && ! $this->f_has_biz) {
                    continue;
                }
                $groupLabel = ($rawGroup !== null && trim((string) $rawGroup) !== '') ? trim((string) $rawGroup) : null;
                foreach ($group['items'] as $item) {
                    $key = self::ratingKey($areaName, $groupLabel, $item);
                    $this->ratingState[$key] = [
                        'area' => $areaName,
                        'group' => $groupLabel,
                        'item' => $item,
                        'func' => 5,
                        'appearance' => 5,
                    ];
                }
            }
        }
    }

    public function resetAreaRating(string $areaName): void
    {
        foreach ($this->ratingState as $key => $entry) {
            if (($entry['area'] ?? null) === $areaName) {
                unset($this->ratingState[$key]);
            }
        }
    }

    public function addDefect(?string $area = null): void
    {
        foreach ($this->defects as $existing) {
            if (trim((string) ($existing['area'] ?? '')) === '') {
                $this->dispatch('swal:modal', [
                    'title' => 'Area Belum Dipilih',
                    'text' => 'Pilih Area pada finding sebelumnya terlebih dahulu sebelum menambah finding baru.',
                    'icon' => 'warning',
                ]);

                return;
            }
        }

        $resolvedArea = 'CABIN';
        if ($area !== null && trim($area) !== '') {
            $candidate = trim($area);
            $validAreas = array_column(InspectionChecklistItem::acscStructure(), 'name');
            if (in_array($candidate, $validAreas, true)) {
                $resolvedArea = $candidate;
            }
        }

        $this->defectIdSeq++;
        $this->defects[] = [
            'id' => $this->defectIdSeq,
            'area' => $resolvedArea,
            'docType' => 'NSRDI',
            'noDoc' => '',
            'status' => AcscDefect::STATUS_OPEN,
            'description' => '',
            'photos' => [],
        ];

        $this->dispatch('acsc-defect-added', id: $this->defectIdSeq);
    }

    public function removeDefect(int $id): void
    {
        $this->defects = array_values(array_filter($this->defects, fn ($d) => $d['id'] !== $id));
    }

    /**
     * Livewire hook: shrink and keep the photos as soon as they are picked in the form.
     */
    public function updatedPhotoUploads(mixed $value, string $key): void
    {
        $defectId = (int) strtok($key, '.');
        $files = Arr::wrap($this->photoUploads[$defectId] ?? []);
        unset($this->photoUploads[$defectId]);

        $index = array_search($defectId, array_column($this->defects, 'id'), true);
        if ($index === false) {
            return;
        }

        $maxPhotos = (int) app(MasterSettings::class)->operationalRule('ACSC_MAX_PHOTOS', (int) config('acsc.max_photos_per_defect', 3));
        $photoService = app(AcscDefectPhotoService::class);

        foreach ($files as $file) {
            if (count($this->defects[$index]['photos']) >= $maxPhotos) {
                $this->warnAboutPhoto("Maksimal {$maxPhotos} foto per defect.");
                break;
            }

            $isValid = Validator::make(['photo' => $file], ['photo' => 'required|image|mimes:jpeg,jpg,png,webp|max:10240'])->passes();
            if (! $isValid) {
                $this->warnAboutPhoto('Foto harus JPG, PNG, atau WEBP, maksimal 10 MB.');

                continue;
            }

            try {
                $this->defects[$index]['photos'][] = $photoService->store($file);
            } catch (InvalidArgumentException $e) {
                $this->warnAboutPhoto($e->getMessage());
            }
        }
    }

    public function removeDefectPhoto(int $defectId, string $photoId): void
    {
        foreach ($this->defects as $index => $defect) {
            if ($defect['id'] === $defectId) {
                $this->defects[$index]['photos'] = array_values(array_filter($defect['photos'], fn ($p) => ($p['id'] ?? null) !== $photoId));
            }
        }
    }

    private function warnAboutPhoto(string $message): void
    {
        $this->dispatch('swal:modal', [
            'title' => 'Foto tidak disimpan',
            'text' => $message,
            'icon' => 'warning',
        ]);
    }

    public function submitInspection(AcscInspectionService $inspectionService): void
    {
        if (empty(trim($this->f_acreg))) {
            $this->dispatch('swal:modal', [
                'title' => 'Validation Error',
                'text' => 'Please enter an Aircraft Registration first.',
                'icon' => 'warning',
            ]);

            return;
        }

        $items = array_values(array_filter(
            $this->ratingState,
            static fn (array $it): bool => (int) ($it['func'] ?? 0) > 0 && (int) ($it['appearance'] ?? 0) > 0
        ));

        if (empty($items)) {
            $this->dispatch('swal:modal', [
                'title' => 'Validation Error',
                'text' => 'At least 1 checklist item must have both Function and Appearance rated.',
                'icon' => 'warning',
            ]);

            return;
        }

        $normalizedDefects = array_map(static function (array $df): array {
            $df['noDoc'] = DocNoNormalizer::normalizeOrEmpty($df['noDoc'] ?? '');

            return $df;
        }, $this->defects);

        $payload = [
            'acReg' => $this->f_acreg,
            'operator' => $this->f_operator,
            'type' => $this->f_actype,
            'staSector' => $this->f_sta,
            'date' => $this->f_date,
            'surveyor' => $this->f_surveyor,
            'remarks' => $this->f_remarks,
            'items' => $items,
            'defects' => $normalizedDefects,
        ];

        $saved = $inspectionService->saveInspection($payload, $this->editingInspectionId);

        $this->resetInputForm();
        $this->activeTab = 'riwayat';

        $this->dispatch('swal:modal', [
            'title' => 'Successfully Saved!',
            'text' => "Inspection {$saved->ac_reg} saved with Score: {$saved->score_total} (Grade {$saved->grade}).",
            'icon' => 'success',
        ]);
    }

    public function editInspection(int $id): void
    {
        $insp = AcscInspection::with(['items', 'defects'])->find($id);
        if (! $insp) {
            return;
        }

        $this->editingInspectionId = $insp->id;
        $this->f_acreg = $insp->ac_reg;
        $this->f_operator = $insp->operator ?? '';
        $this->f_actype = $insp->type ?? '';
        $this->f_sta = $insp->sta_sector ?? 'CGK';
        $this->f_date = $insp->date->toDateString();
        $this->f_surveyor = $insp->surveyor ?? 'Deni';
        $this->f_remarks = $insp->remarks ?? '';
        $bizPrefix = strtoupper((string) config('acsc.business_class_operator_prefix', 'BATIK'));
        $bizGroup = (string) config('acsc.business_class_group', 'C CLASS SEAT');
        $this->f_has_biz = str_starts_with(strtoupper($this->f_operator), $bizPrefix);

        $groupQueues = [];
        foreach (InspectionChecklistItem::acscStructure() as $area) {
            $areaName = $area['name'];
            foreach ($area['groups'] as $group) {
                $rawGroup = $group['label'] ?? null;
                if ($rawGroup === $bizGroup && ! $this->f_has_biz) {
                    continue;
                }
                $groupLabel = ($rawGroup !== null && trim((string) $rawGroup) !== '') ? trim((string) $rawGroup) : null;
                foreach ($group['items'] as $itemLabel) {
                    $groupQueues["{$areaName}|{$itemLabel}"][] = $groupLabel;
                }
            }
        }

        $this->ratingState = [];
        foreach ($insp->items->sortBy('id') as $it) {
            $pairKey = "{$it->area}|{$it->item}";
            if ($it->group_label !== null && trim((string) $it->group_label) !== '') {
                $resolvedGroup = trim((string) $it->group_label);
                if (isset($groupQueues[$pairKey])) {
                    $matchedIdx = array_search($resolvedGroup, $groupQueues[$pairKey], true);
                    if ($matchedIdx !== false) {
                        array_splice($groupQueues[$pairKey], (int) $matchedIdx, 1);
                    }
                }
            } else {
                $resolvedGroup = (! empty($groupQueues[$pairKey])) ? array_shift($groupQueues[$pairKey]) : null;
            }

            $key = self::ratingKey($it->area, $resolvedGroup, $it->item);
            $this->ratingState[$key] = [
                'area' => $it->area,
                'group' => $resolvedGroup,
                'item' => $it->item,
                'func' => $it->func,
                'appearance' => $it->appearance,
            ];
        }

        $this->defects = [];
        $seq = 0;
        foreach ($insp->defects as $df) {
            $seq++;
            $this->defects[] = [
                'id' => $seq,
                'area' => $df->area,
                'docType' => $df->doc_type,
                'noDoc' => $df->no_doc ?? '',
                'status' => $df->status,
                'description' => $df->description ?? '',
                'photos' => $df->photos ?? [],
            ];
        }
        $this->defectIdSeq = $seq;

        $this->showDetailModal = false;
        $this->activeTab = 'input';
    }

    public function openNewInspection(): void
    {
        $this->resetInputForm();
        $this->activeTab = 'input';
    }

    public function resetInputForm(): void
    {
        $this->editingInspectionId = null;
        $this->f_acreg = '';
        $this->f_operator = '';
        $this->f_actype = '';
        $this->f_sta = 'CGK';
        $this->f_date = now()->toDateString();
        $this->f_surveyor = 'Deni';
        $this->f_remarks = '';
        $this->f_has_biz = false;
        $this->ratingState = [];
        $this->defects = [];
        $this->defectIdSeq = 0;
    }

    public function openDetail(int $id): void
    {
        $this->selectedInspectionId = $id;
        $this->showDetailModal = true;
    }

    public function openDetailByReg(string $reg): void
    {
        $reg = trim($reg);
        $insp = AcscInspection::where('ac_reg', $reg)
            ->when($this->quarter, function ($q) {
                $range = app(AcscSummaryService::class)->getQuarterRange($this->year, $this->quarter);
                $q->whereBetween('date', [$range['from'], $range['to']]);
            })
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->first();

        if (! $insp) {
            $insp = AcscInspection::where('ac_reg', $reg)
                ->orderByDesc('date')
                ->orderByDesc('id')
                ->first();
        }

        if ($insp) {
            $this->openDetail($insp->id);
        } else {
            $this->openFleetStatusModal($reg);
        }
    }

    public function closeDetail(): void
    {
        $this->showDetailModal = false;
        $this->selectedInspectionId = null;
    }

    public function openAddPlanModal(string $date): void
    {
        $this->addPlanDate = $date;
        $this->addPlanReg = '';
        $this->showAddPlanModal = true;
    }

    public function closeAddPlanModal(): void
    {
        $this->showAddPlanModal = false;
        $this->addPlanDate = null;
        $this->addPlanReg = '';
    }

    private function authorizeAcscAdmin(): void
    {
        $user = auth()->user();
        RbacTierService::authorizeWrite($user);
        if (Role::count() === 0) {
            return;
        }
        abort_unless(
            $user !== null && $user->hasAnyRole([
                RoleHelper::SUPER_ADMIN,
                RoleHelper::MANAGER,
                RoleHelper::DEPUTY,
                RoleHelper::PEMBINA,
                RoleHelper::ADMIN_CGK,
                RoleHelper::ADMIN_ICT,
                RoleHelper::PIC_CBM,
                RoleHelper::PIC_CBM_PRODUCTION,
                RoleHelper::PIC_CBM_DEVELOPMENT,
                ...RoleHelper::COD_DESK,
            ]),
            403,
            'Hanya Admin / PIC yang berwenang melakukan tindakan manajemen jadwal, status armada, atau penghapusan inspeksi.'
        );
    }

    public function saveAddPlan(): void
    {
        $this->authorizeAcscAdmin();
        $reg = strtoupper(trim($this->addPlanReg));
        if (! $reg || ! $this->addPlanDate) {
            $this->dispatch('swal:modal', [
                'title' => 'Pilih Pesawat',
                'text' => 'Silakan pilih atau masukkan registrasi pesawat terlebih dahulu.',
                'icon' => 'warning',
            ]);

            return;
        }

        $date = Carbon::parse($this->addPlanDate);
        $year = $date->year;
        $quarter = (int) ceil($date->month / 3);

        AcscCalendarOverride::updateOrCreate(
            ['year' => $year, 'quarter' => $quarter, 'reg' => $reg],
            ['date' => $this->addPlanDate]
        );

        $this->closeAddPlanModal();
        $this->dispatch('swal:modal', [
            'title' => 'Pesawat Ditambahkan',
            'text' => "Pesawat {$reg} berhasil ditambahkan ke jadwal {$date->format('D, d-M-Y')}.",
            'icon' => 'success',
        ]);
    }

    public function removeAircraftFromDate(string $reg, string $date): void
    {
        $this->authorizeAcscAdmin();
        $reg = strtoupper(trim($reg));
        $d = Carbon::parse($date);
        $year = $d->year;
        $quarter = (int) ceil($d->month / 3);

        AcscCalendarOverride::where('year', $year)
            ->where('quarter', $quarter)
            ->where('reg', $reg)
            ->delete();

        $this->dispatch('swal:modal', [
            'title' => 'Jadwal Dihapus',
            'text' => "Pengaturan jadwal manual untuk pesawat {$reg} telah dihapus.",
            'icon' => 'info',
        ]);
    }

    public function openFleetStatusModal(string $reg): void
    {
        $reg = strtoupper(trim($reg));
        $ac = Aircraft::where('registration', $reg)->first();
        $this->fleetStatusReg = $reg;
        $this->fleetStatusVal = $ac?->status ?? 'Aktif';
        $this->fleetStatusOperator = $ac?->maskapai ?? 'Unknown';
        $this->fleetStatusType = $ac?->tipe ?? $ac?->type_raw ?? '-';
        $this->fleetStatusLiveInfo = app(AcscFleetService::class)->resolveAircraftStatus($reg, $ac?->status ?? 'Aktif');
        $this->showFleetStatusModal = true;
    }

    public function closeFleetStatusModal(): void
    {
        $this->showFleetStatusModal = false;
        $this->fleetStatusReg = null;
        $this->fleetStatusLiveInfo = null;
    }

    public function saveFleetStatus(): void
    {
        $this->authorizeAcscAdmin();
        if (! $this->fleetStatusReg) {
            return;
        }

        $this->validate([
            'fleetStatusVal' => ['required', 'string', Rule::in(['Aktif', 'Non-Aktif', 'Grounded', 'Maintenance', 'AOG', 'Parked', 'Stored'])],
        ]);

        $ac = Aircraft::where('registration', $this->fleetStatusReg)->first();
        if ($ac) {
            $ac->status = $this->fleetStatusVal;
            $ac->save();
        }

        $reg = $this->fleetStatusReg;
        $st = $this->fleetStatusVal;
        $this->closeFleetStatusModal();

        $this->dispatch('swal:modal', [
            'title' => 'Status Pesawat Diperbarui',
            'text' => "Status operasional pesawat {$reg} berhasil diubah menjadi {$st}.",
            'icon' => 'success',
        ]);
    }

    public function deleteNonRotationAircraft(int $aircraftId, AcscFleetService $fleetService): void
    {
        $this->authorizeAcscAdmin();
        $ac = Aircraft::findOrFail($aircraftId);

        if ($fleetService->isTrackedInRotation((string) $ac->registration)) {
            $this->dispatch('swal:modal', [
                'title' => 'Tidak Dapat Dihapus',
                'text' => "Pesawat {$ac->registration} masih aktif terdaftar pada AC Rotation terbaru.",
                'icon' => 'warning',
            ]);

            return;
        }

        $reg = (string) $ac->registration;
        $operator = (string) ($ac->maskapai ?? '-');
        $ac->delete();
        $fleetService->clearMemoryCache();

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'Hapus Pesawat Non-Rotasi',
            'description' => "Menghapus {$reg} ({$operator}) dari Database Pesawat (tidak ada di AC Rotation)",
            'ip_address' => request()->ip(),
        ]);

        $this->dispatch('swal:modal', [
            'title' => 'Berhasil Dihapus',
            'text' => "Pesawat {$reg} berhasil dihapus dari Database Pesawat. Riwayat inspeksi & log lama tetap tersimpan.",
            'icon' => 'success',
        ]);
    }

    public function deleteInspection(int $id, AcscInspectionService $inspectionService): void
    {
        $this->authorizeAcscAdmin();
        $insp = AcscInspection::findOrFail($id);
        $allowedStations = CbmStation::writableStationsForUser(auth()->user());
        if ($allowedStations !== null) {
            $sta = strtoupper(trim((string) $insp->sta_sector));
            abort_unless($sta !== '' && in_array($sta, $allowedStations, true), 403);
        }

        $inspectionService->deleteInspection($id);
        $this->closeDetail();
        $this->dispatch('swal:modal', [
            'title' => 'Deleted',
            'text' => 'Inspection record deleted successfully.',
            'icon' => 'info',
        ]);
    }

    public function resetCalendarOverrides(): void
    {
        $this->authorizeAcscAdmin();
        $quarter = (int) ceil($this->calMonth / 3);
        AcscCalendarOverride::where('year', $this->calYear)
            ->where('quarter', $quarter)
            ->delete();

        $this->dispatch('swal:modal', [
            'title' => 'Reset Berhasil',
            'text' => "Semua pengaturan manual kuartal Q{$quarter} {$this->calYear} telah dihapus dan dikembalikan ke pembagian rata.",
            'icon' => 'success',
        ]);
    }

    public function toggleEditManual(): void
    {
        $this->editManual = ! $this->editManual;
    }

    public function moveAircraftSchedule(string $reg, string $targetDate): void
    {
        $reg = strtoupper(trim($reg));
        $targetDate = trim($targetDate);
        if (! $reg || ! $targetDate) {
            return;
        }

        $date = Carbon::parse($targetDate);
        $year = $date->year;
        $quarter = (int) ceil($date->month / 3);

        AcscCalendarOverride::updateOrCreate(
            ['year' => $year, 'quarter' => $quarter, 'reg' => $reg],
            ['date' => $targetDate]
        );

        $this->dispatch('swal:modal', [
            'title' => 'Jadwal Diperbarui',
            'text' => "Pesawat {$reg} dipindahkan ke {$date->format('D, d-M-Y')}.",
            'icon' => 'success',
        ]);
    }

    public function swapAircraftSchedule(string $regA, string $regB, string $dateA, string $dateB): void
    {
        $regA = strtoupper(trim($regA));
        $regB = strtoupper(trim($regB));
        if (! $regA || ! $regB || $regA === $regB) {
            return;
        }

        $dA = Carbon::parse($dateA);
        $dB = Carbon::parse($dateB);

        AcscCalendarOverride::updateOrCreate(
            ['year' => $dB->year, 'quarter' => (int) ceil($dB->month / 3), 'reg' => $regA],
            ['date' => $dateB]
        );

        AcscCalendarOverride::updateOrCreate(
            ['year' => $dA->year, 'quarter' => (int) ceil($dA->month / 3), 'reg' => $regB],
            ['date' => $dateA]
        );

        $this->dispatch('swal:modal', [
            'title' => 'Jadwal Ditukar',
            'text' => "Jadwal {$regA} ({$dB->format('d-M')}) dan {$regB} ({$dA->format('d-M')}) berhasil ditukar.",
            'icon' => 'success',
        ]);
    }

    public function updatedIctSearch(): void
    {
        $this->resetPage('ictPage');
    }

    public function updatedIctCategory(): void
    {
        $this->resetPage('ictPage');
    }

    public function updatedIctOperator(): void
    {
        $this->resetPage('ictPage');
    }

    public function updatedIctPhysicalStatus(): void
    {
        $this->resetPage('ictPage');
    }

    public function resetIctFilters(): void
    {
        $this->reset(['ictSearch', 'ictCategory', 'ictOperator', 'ictPhysicalStatus']);
        $this->resetPage('ictPage');
    }

    public function updatedHistorySearch(): void
    {
        $this->resetPage();
    }

    public function updatedHistoryAoc(): void
    {
        $this->resetPage();
    }

    public function updatedHistoryDateFrom(): void
    {
        $this->resetPage();
    }

    public function updatedHistoryDateTo(): void
    {
        $this->resetPage();
    }

    public function exportExcel()
    {
        $allowedStations = CbmStation::operationalStationsForUser(auth()->user());
        $from = trim($this->historyDateFrom);
        $to = trim($this->historyDateTo);

        $fromLabel = $from !== '' ? Carbon::parse($from)->format('d-M-y') : '';
        $toLabel = $to !== '' ? Carbon::parse($to)->format('d-M-y') : '';

        if ($fromLabel === '' || $toLabel === '') {
            $minDate = AcscInspection::min('date');
            $maxDate = AcscInspection::max('date');
            $fromLabel = $fromLabel !== '' ? $fromLabel : ($minDate ? Carbon::parse($minDate)->format('d-M-y') : now()->startOfMonth()->format('d-M-y'));
            $toLabel = $toLabel !== '' ? $toLabel : ($maxDate ? Carbon::parse($maxDate)->format('d-M-y') : now()->format('d-M-y'));
        }

        $filename = "ACSC Export {$fromLabel} to {$toLabel}.xlsx";

        return Excel::download(
            new AcscExport(
                search: $this->historySearch,
                aoc: $this->historyAoc,
                dateFrom: $from !== '' ? $from : null,
                dateTo: $to !== '' ? $to : null,
                allowedStations: $allowedStations
            ),
            $filename
        );
    }

    public function setFindingsSubTab(string $tab): void
    {
        $this->findingsSubTab = $tab === 'item' ? 'item' : 'ac';
        $this->findingPage = 1;
        $this->itemPage = 1;
    }

    public function selectFindingArea(string $area): void
    {
        $this->findingArea = ($this->findingArea === $area) ? '' : $area;
        $this->findingPage = 1;
    }

    public function selectItemCategory(string $category): void
    {
        $this->itemCategory = ($this->itemCategory === $category) ? '' : $category;
        $this->itemPage = 1;
    }

    public function setItemPreset(string $preset): void
    {
        $this->itemPreset = $preset;
        $now = now();
        if ($preset === 'w') {
            $this->itemDateFrom = $now->copy()->startOfWeek()->toDateString();
            $this->itemDateTo = $now->toDateString();
        } elseif ($preset === 'm') {
            $this->itemDateFrom = $now->copy()->startOfMonth()->toDateString();
            $this->itemDateTo = $now->toDateString();
        } else {
            $this->itemDateFrom = '';
            $this->itemDateTo = '';
        }
        $this->itemPage = 1;
    }

    public function updatedFindingAoc(): void
    {
        $this->findingPage = 1;
    }

    public function updatedFindingStatus(): void
    {
        $this->findingPage = 1;
    }

    public function updatedFindingSearch(): void
    {
        $this->findingPage = 1;
    }

    public function updatedItemDateFrom(): void
    {
        $this->itemPreset = '';
        $this->itemPage = 1;
    }

    public function updatedItemDateTo(): void
    {
        $this->itemPreset = '';
        $this->itemPage = 1;
    }

    public function updatedItemAoc(): void
    {
        $this->itemPage = 1;
    }

    public function updatedItemStatus(): void
    {
        $this->itemPage = 1;
    }

    public function updatedItemSurveyor(): void
    {
        $this->itemPage = 1;
    }

    public function updatedItemSearch(): void
    {
        $this->itemPage = 1;
    }

    public function toggleDefectStatus(int $defectId, AcscInspectionService $inspectionService): void
    {
        $user = auth()->user();
        RbacTierService::authorizeWrite($user);

        $defect = AcscDefect::with('inspection:id,ac_reg,sta_sector')->findOrFail($defectId);
        $allowedStations = CbmStation::writableStationsForUser($user);
        if ($allowedStations !== null && $defect->inspection !== null) {
            $sta = strtoupper(trim((string) $defect->inspection->sta_sector));
            abort_unless($sta !== '' && in_array($sta, $allowedStations, true), 403);
        }

        $updated = $inspectionService->toggleDefectStatus($defectId);
        $reg = $defect->inspection?->ac_reg ?? '';
        $this->dispatch('notify', [
            'icon' => 'success',
            'message' => trim("{$reg} -> ".strtoupper($updated->status)),
        ]);
    }

    public function setKpiPreset(string $preset): void
    {
        $this->kpiPreset = $preset;
        $now = now();
        $this->kpiDateFrom = match ($preset) {
            'm' => $now->copy()->startOfMonth()->toDateString(),
            'q' => $now->copy()->startOfQuarter()->toDateString(),
            'y' => $now->copy()->startOfYear()->toDateString(),
            default => '2020-01-01',
        };
        $this->kpiDateTo = $now->toDateString();
    }

    public function updatedKpiDateFrom(): void
    {
        $this->kpiPreset = '';
    }

    public function updatedKpiDateTo(): void
    {
        $this->kpiPreset = '';
    }

    public function openKpiPersonDetail(string $name): void
    {
        $this->selectedKpiPerson = $name;
        $this->showKpiPersonModal = true;
    }

    public function closeKpiPersonDetail(): void
    {
        $this->showKpiPersonModal = false;
        $this->selectedKpiPerson = null;
    }

    public function setIctSubTab(string $tab): void
    {
        $this->ictSubTab = $tab === 'reconcile' ? 'reconcile' : 'database';
        $this->recPage = 1;
        $this->recOnlyPage = 1;
    }

    public function setRecPreset(string $preset): void
    {
        $this->recPreset = $preset;
        $now = now();
        if ($preset === 'm') {
            $this->recDateFrom = $now->copy()->startOfMonth()->toDateString();
            $this->recDateTo = $now->toDateString();
        } elseif ($preset === 'q') {
            $this->recDateFrom = $now->copy()->startOfQuarter()->toDateString();
            $this->recDateTo = $now->toDateString();
        } elseif ($preset === 'y') {
            $this->recDateFrom = $now->copy()->startOfYear()->toDateString();
            $this->recDateTo = $now->toDateString();
        } else {
            $this->recDateFrom = '';
            $this->recDateTo = '';
        }
        $this->recPage = 1;
        $this->recOnlyPage = 1;
    }

    public function selectRecStatus(string $status): void
    {
        $this->recStatusFilter = ($this->recStatusFilter === $status) ? '' : $status;
        $this->recPage = 1;
    }

    public function updatedRecDateFrom(): void
    {
        $this->recPreset = '';
        $this->recPage = 1;
        $this->recOnlyPage = 1;
    }

    public function updatedRecDateTo(): void
    {
        $this->recPreset = '';
        $this->recPage = 1;
        $this->recOnlyPage = 1;
    }

    public function updatedRecIctStatusFilter(): void
    {
        $this->recPage = 1;
        $this->recOnlyPage = 1;
    }

    public function updatedRecSearch(): void
    {
        $this->recPage = 1;
    }

    public function batchCloseFromIct(AcscIctReconciliationService $reconciler): void
    {
        $user = auth()->user();
        RbacTierService::authorizeWrite($user);

        $allowedStations = CbmStation::writableStationsForUser($user);
        $result = $reconciler->batchCloseMatchedDefects($allowedStations);

        $this->dispatch('swal:modal', [
            'title' => 'Sinkronisasi Selesai',
            'text' => "{$result['closed_count']} finding ACSC otomatis diubah menjadi CLOSED ({$result['inspections_updated']} inspeksi dihitung ulang).",
            'icon' => 'success',
        ]);
    }

    public function uploadIctMonitorExcel(AcscIctReconciliationService $reconciler): void
    {
        $user = auth()->user();
        RbacTierService::authorizeWrite($user);

        $this->validate([
            'ictUploadFile' => ['required', 'file', 'mimes:xlsx,xls', 'max:20480'],
        ]);

        $path = $this->ictUploadFile->getRealPath();
        try {
            $importStats = $reconciler->importIctMonitorExcel($path);
            $allowedStations = CbmStation::writableStationsForUser($user);
            $closeStats = $reconciler->batchCloseMatchedDefects($allowedStations);
            $this->ictUploadFile = null;
            $this->ictSubTab = 'reconcile';
            $this->recPage = 1;
            $this->recOnlyPage = 1;

            $this->dispatch('swal:modal', [
                'title' => 'ICT Monitor Berhasil Diproses',
                'text' => "Baris dipindai: {$importStats['total_rows']} | Baru: {$importStats['added']}, Diperbarui: {$importStats['updated']}, Tetap: {$importStats['unchanged']}. Auto-closed ACSC: {$closeStats['closed_count']} finding.",
                'icon' => 'success',
            ]);
        } catch (\Throwable $e) {
            $this->dispatch('swal:modal', [
                'title' => 'Gagal Membaca File ICT',
                'text' => $e->getMessage(),
                'icon' => 'error',
            ]);
        }
    }

    public function syncIctDocs(): void
    {
        $matcher = app(IctFindingMatcher::class);
        $stats = $matcher->run();

        $this->dispatch('notify', [
            'icon' => 'success',
            'message' => "ICT Sync completed: {$stats['matched']} matched, {$stats['refreshed']} refreshed, {$stats['promoted']} promoted to NSRDI.",
        ]);
        session()->flash('message', "ICT Document Sync finished: {$stats['matched']} matched, {$stats['refreshed']} refreshed, {$stats['promoted']} promoted to NSRDI peak document.");
    }

    public function render(
        AcscSummaryService $summaryService,
        AcscCalendarPlanner $calendarPlanner,
        AcscFleetService $fleetService
    ) {
        $checklistStructure = InspectionChecklistItem::acscStructure();
        $surveyorsList = app(MasterSettings::class)->labels('surveyor', (array) config('acsc.surveyors', []));

        $rotationSnapshot = $fleetService->getRotationStatusSnapshot();

        $inspectionsTotalCount = AcscInspection::count();

        // Lazy-load Overview / Ringkasan tab
        $dashboardData = [];
        $leaderboardData = ['top' => [], 'bottom' => [], 'total' => 0];
        $yearlyOverview = [
            'year' => $this->year,
            'yearProgress' => ['target' => 0, 'done' => 0, 'pct' => 0.0],
            'targetsByAoc' => [],
            'quarters' => [],
            'months' => [],
        ];
        $insights = [
            'total_defects' => 0,
            'nsrdi_defects_count' => 0,
            'cbm_matched_nsrdi' => 0,
            'cbm_open_nsrdi' => 0,
            'cbm_closed_nsrdi' => 0,
            'defects_by_area' => [],
            'surveyor_stats' => collect(),
            'area_averages' => collect(),
        ];
        if ($this->activeTab === 'ringkasan' || $this->activeTab === 'overview') {
            $dashboardData = $summaryService->getDashboardData($this->year, $this->quarter);
            $leaderboardData = $summaryService->getLeaderboard($this->leaderboardMode, $this->leaderboardAoc, $this->year, $this->quarter);
            $yearlyOverview = $summaryService->getYearlyOverview($this->year);
            $insights = $summaryService->getInsights($this->year, $this->quarter);
        }

        // Lazy-load Calendar tab
        $calendarPlan = ['quarter' => (int) ceil($this->calMonth / 3), 'summary' => ['target' => 0, 'done' => 0, 'pending' => 0], 'days' => [], 'overrideCount' => 0];
        $fleetSurveillanceStatus = [];
        $aircraftStatus = [];
        if ($this->activeTab === 'calendar') {
            $calendarPlan = $calendarPlanner->getCalendarPlan($this->calYear, $this->calMonth);
            $fleetSurveillanceStatus = $calendarPlanner->getFleetSurveillanceStatus($this->calYear, (int) ceil($this->calMonth / 3));
            $aircraftStatus = $summaryService->getSummarySource($this->calYear, null);
        }

        // Lazy-load Riwayat tab
        $aircraftStatusMap = [];
        if ($this->activeTab === 'riwayat') {
            $aircraftStatusMap = $fleetService->getResolvedStatusMap();
            $historyQuery = AcscInspection::query()
                ->with(['defects'])
                ->when($this->historySearch !== '', function ($q) {
                    $s = $this->historySearch;
                    $q->where(fn ($sub) => $sub->where('ac_reg', 'like', "%{$s}%")
                        ->orWhere('surveyor', 'like', "%{$s}%")
                        ->orWhere('sta_sector', 'like', "%{$s}%"));
                })
                ->when($this->historyAoc !== '', fn ($q) => $q->where('aoc', $this->historyAoc))
                ->when($this->historyDateFrom !== '', fn ($q) => $q->whereDate('date', '>=', $this->historyDateFrom))
                ->when($this->historyDateTo !== '', fn ($q) => $q->whereDate('date', '<=', $this->historyDateTo))
                ->orderByDesc('date')
                ->orderByDesc('id');

            $inspectionsList = $historyQuery->scrollPaginate(25);
        } else {
            $inspectionsList = new \Illuminate\Pagination\LengthAwarePaginator([], $inspectionsTotalCount, 25);
        }

        // Detail Inspection Data if open
        $detailData = null;
        if ($this->showDetailModal && $this->selectedInspectionId) {
            $insp = AcscInspection::with(['items', 'defects'])->find($this->selectedInspectionId);
            if ($insp) {
                $acscService = app(AcscInspectionService::class);

                // Keep status and score current with CBM & ICT before showing them
                $acscService->refreshDefectStatuses($insp, null, true);
                $insp->refresh();

                $defectsWithStatus = [];
                $knownDocKeys = [];
                $attachments = app(AcscDefectAttachmentService::class)->forInspection($insp);
                foreach ($insp->defects->values() as $index => $df) {
                    $docKey = AcscDefectStatusResolver::canonicalDocNo($df->no_doc);
                    if ($docKey !== '') {
                        $knownDocKeys[$docKey] = true;
                    }
                    $defectsWithStatus[] = [
                        'defect_id' => $df->id,
                        'area' => $df->area,
                        'doc_type' => $df->doc_type,
                        'no_doc' => $df->no_doc,
                        'description' => $df->description,
                        'photos' => $attachments[$index] ?? [],
                        'status' => $df->status,
                        'closed_at' => $df->closed_at?->format('d M Y'),
                        'is_ict' => false,
                    ];
                }

                // Include ICT Findings (Self Audit, PI, QAA) related to this registration only
                $ictFindings = $acscService->getIctFindingsForRegistration($insp->ac_reg);
                foreach ($ictFindings as $ict) {
                    $docKey = AcscDefectStatusResolver::canonicalDocNo($ict->no_doc);
                    if ($docKey !== '' && isset($knownDocKeys[$docKey])) {
                        continue;
                    }

                    $hasPeakDoc = $ict->hasPeakDocument();
                    $docLabel = $hasPeakDoc
                        ? e($ict->doc_source).' &mdash; '.e($ict->no_doc).($ict->defer ? ' (Defer: '.e($ict->defer).')' : '')
                        : 'ICT ('.e($ict->category).') &mdash; '.e($ict->no_finding);

                    $physicalStatus = $ict->isPhysicallyOpenOnAircraft() ? 'Open' : 'Closed';

                    $defectsWithStatus[] = [
                        'area' => $ict->resolveAcscArea(),
                        'doc_type' => $hasPeakDoc ? $ict->doc_source : "ICT {$ict->category}",
                        'no_doc' => $hasPeakDoc ? $ict->no_doc : $ict->no_finding,
                        'doc_label' => $docLabel,
                        'ict_no_finding' => $ict->no_finding,
                        'ict_status' => $ict->status,
                        'defer' => $ict->defer,
                        'description' => $ict->defect_description,
                        'photos' => [],
                        'status' => $physicalStatus,
                        'is_ict' => true,
                    ];
                }

                $aircraftRecord = Aircraft::where('registration', $insp->ac_reg)->first(['status']);
                $liveStatus = $fleetService->resolveAircraftStatus($insp->ac_reg, $aircraftRecord?->status ?? 'Aktif');
                $detailData = [
                    'inspection' => $insp,
                    'defects' => $defectsWithStatus,
                    'aircraft_status' => $liveStatus['status'],
                    'aircraft_status_info' => $liveStatus,
                ];
            }
        }

        // Live estimate score for Input Tab
        $currentEstimateScore = null;
        if ($this->activeTab === 'input' && ! empty($this->ratingState)) {
            $completedItems = array_values(array_filter(
                $this->ratingState,
                static fn (array $it): bool => (int) ($it['func'] ?? 0) > 0 && (int) ($it['appearance'] ?? 0) > 0
            ));
            if ($completedItems !== []) {
                $calc = app(AcscScoreCalculator::class);
                $currentEstimateScore = $calc->computeScore(
                    $completedItems,
                    app(AcscDefectStatusResolver::class)->applyToPayload($this->defects)
                );
            }
        }

        // Data for ICT Findings Tab
        $ictList = null;
        $ictStats = [
            'total' => 0,
            'open_ict' => 0,
            'physically_open' => 0,
            'closed_resolved' => 0,
        ];

        if ($this->activeTab === 'ict') {
            $ictQuery = IctFinding::query();

            if ($this->ictCategory) {
                $ictQuery->where('category', $this->ictCategory);
            }

            if ($this->ictOperator) {
                $ictQuery->where('operator', $this->ictOperator);
            }

            if ($this->ictSearch) {
                $s = trim($this->ictSearch);
                $ictQuery->where(function ($q) use ($s) {
                    $q->where('no_finding', 'like', "%{$s}%")
                        ->orWhere('aircraft_registration', 'like', "%{$s}%")
                        ->orWhere('defect_description', 'like', "%{$s}%")
                        ->orWhere('no_doc', 'like', "%{$s}%")
                        ->orWhere('defer', 'like', "%{$s}%")
                        ->orWhere('station', 'like', "%{$s}%");
                });
            }

            if ($this->ictPhysicalStatus === 'Open') {
                $ictQuery->where(function ($q) {
                    $q->where(function ($sq) {
                        $sq->whereNull('no_doc')->where('status', 'Open');
                    })->orWhere(function ($sq) {
                        $sq->whereNotNull('no_doc')->where('doc_status', 'Open');
                    });
                });
            } elseif ($this->ictPhysicalStatus === 'Closed') {
                $ictQuery->where(function ($q) {
                    $q->where(function ($sq) {
                        $sq->whereNull('no_doc')->where('status', 'Closed');
                    })->orWhere(function ($sq) {
                        $sq->whereNotNull('no_doc')->where('doc_status', 'Closed');
                    });
                });
            }

            $allIct = IctFinding::get(['status', 'no_doc', 'doc_status']);
            $ictStats['total'] = $allIct->count();
            $ictStats['open_ict'] = $allIct->where('status', 'Open')->count();
            $ictStats['physically_open'] = $allIct->filter(fn ($r) => ($r->no_doc === null && $r->status === 'Open') || ($r->no_doc !== null && $r->doc_status === 'Open'))->count();
            $ictStats['closed_resolved'] = $ictStats['total'] - $ictStats['physically_open'];

            $ictList = $ictQuery
                ->orderByRaw("CASE WHEN status = 'Open' THEN 0 ELSE 1 END")
                ->orderBy('date', 'desc')
                ->orderByDesc('id')
                ->scrollPaginate(25, ['*'], 'ictPage');
        }

        $allowedStations = CbmStation::operationalStationsForUser(auth()->user());
        $canWrite = ! RbacTierService::isViewOnly(auth()->user());

        // Lazy-load Findings tab datasets (A/C Finding & Item Findings)
        $acFindingData = null;
        $itemFindingData = null;
        $findingTotalCount = AcscDefect::count();

        if ($this->activeTab === 'findings') {
            $analytics = app(AcscFindingAnalyticsService::class);
            $allFindings = $analytics->getFindings($allowedStations);

            $acFindingData = $analytics->buildAcFindingData(
                $allFindings,
                $this->findingAoc,
                $this->findingArea,
                $this->findingStatus,
                $this->findingSearch
            );

            $itemFindingData = $analytics->buildItemFindingData(
                $allFindings,
                $this->itemDateFrom,
                $this->itemDateTo,
                $this->itemAoc,
                $this->itemStatus,
                $this->itemSurveyor,
                $this->itemCategory,
                $this->itemSearch
            );
        }

        // Lazy-load KPI Personel tab dataset
        $kpiData = null;
        $selectedKpiPersonData = null;
        if ($this->activeTab === 'kpi') {
            $kpiData = app(AcscPersonnelKpiService::class)->getPersonnelKpi(
                $this->kpiDateFrom,
                $this->kpiDateTo,
                $allowedStations
            );

            if ($this->showKpiPersonModal && $this->selectedKpiPerson !== null) {
                foreach ($kpiData['people'] as $personRow) {
                    if ($personRow['name'] === $this->selectedKpiPerson) {
                        $selectedKpiPersonData = $personRow;
                        break;
                    }
                }
            }
        }

        // Lazy-load ICT Reconciliation sub-tab dataset
        $reconcileData = null;
        if ($this->activeTab === 'ict' && $this->ictSubTab === 'reconcile') {
            $reconcileData = app(AcscIctReconciliationService::class)->reconcile(
                $this->recDateFrom,
                $this->recDateTo,
                $allowedStations
            );
        }

        $selectedInputAircraftStatus = null;
        if ($this->activeTab === 'input' && trim($this->f_acreg) !== '') {
            $inputReg = strtoupper(trim($this->f_acreg));
            $selectedInputAircraftStatus = $aircraftStatusMap[$inputReg]
                ?? $fleetService->resolveAircraftStatus($inputReg, Aircraft::where('registration', $inputReg)->value('status') ?? 'Aktif');
        }

        $lastDataUpdate = AcscInspection::max('updated_at');

        $nonRotationCount = $fleetService->countNonRotationFleet();
        $nonRotationFleet = $this->activeTab === 'non_rotation'
            ? $fleetService->getNonRotationFleet($this->nonRotSearch, $this->nonRotAoc)
            : [];

        $aircraftOptions = ($this->activeTab === 'input' || $this->showAddPlanModal)
            ? $fleetService->getRotationRegistrations()
            : [];

        return view('livewire.modules.inspection.ac-surveillance', [
            'checklistStructure' => $checklistStructure,
            'surveyorsList' => $surveyorsList,
            'dashboardData' => $dashboardData,
            'leaderboardData' => $leaderboardData,
            'yearlyOverview' => $yearlyOverview,
            'insights' => $insights,
            'calendarPlan' => $calendarPlan,
            'fleetSurveillanceStatus' => $fleetSurveillanceStatus,
            'aircraftStatus' => $aircraftStatus,
            'rotationSnapshot' => $rotationSnapshot,
            'aircraftStatusMap' => $aircraftStatusMap,
            'selectedInputAircraftStatus' => $selectedInputAircraftStatus,
            'inspectionsList' => $inspectionsList,
            'detailData' => $detailData,
            'currentEstimateScore' => $currentEstimateScore,
            'aircraftOptions' => $aircraftOptions,
            'nonRotationCount' => $nonRotationCount,
            'nonRotationFleet' => $nonRotationFleet,
            'ictList' => $ictList,
            'ictStats' => $ictStats,
            'canWrite' => $canWrite,
            'findingTotalCount' => $findingTotalCount,
            'acFindingData' => $acFindingData,
            'itemFindingData' => $itemFindingData,
            'kpiData' => $kpiData,
            'selectedKpiPersonData' => $selectedKpiPersonData,
            'reconcileData' => $reconcileData,
            'lastDataUpdate' => $lastDataUpdate ? Carbon::parse($lastDataUpdate)->timezone('Asia/Jakarta')->format('d-M-y H:i') : null,
        ])->layout('components.layouts.app', ['title' => 'AC Surveillance']);
    }
}

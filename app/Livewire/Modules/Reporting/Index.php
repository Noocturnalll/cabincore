<?php

namespace App\Livewire\Modules\Reporting;

use App\Imports\DailyReportImport;
use App\Models\Aircraft;
use App\Models\AircraftCleaning;
use App\Models\Airport;
use App\Models\CbmStation;
use App\Models\CmlLog;
use App\Models\DmiLog;
use App\Models\JobCategory;
use App\Models\NsrdiLog;
use App\Models\WoLog;
use App\Notifications\SystemNotification;
use App\Services\Aiec\AiecReportImporter;
use App\Services\Audit\AocResolver;
use App\Services\Auth\RbacTierService;
use App\Services\Dashboard\DashboardSummarySyncService;
use App\Services\Painting\PaintingReportImporter;
use App\Services\Reporting\ReportingStationStatusService;
use App\Support\ChunkUploadResolver;
use App\Support\CmlKind;
use App\Support\DocNoNormalizer;
use App\Support\DocTypeNormalizer;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class Index extends Component
{
    use WithFileUploads;

    /** Active division tab: cbm | painting | aiec */
    #[Url(as: 'division')]
    public string $activeDivision = ReportingStationStatusService::DIVISION_CBM;

    /** Filter for STA checklist: all | reported | missing */
    public string $stationStatusFilter = 'all';

    // ── Shared Report Date ─────────────────────────────────────────────
    public string $reportDate = '';

    // ── CBM Manual Entry State (backward-compatible with R6/R9) ───────
    public string $reportType = 'wo'; // wo | dmi | nsrdi | cml | afml

    public string $aircraftRegistration = '';

    public string $docNumber = '';

    public string $station = '';

    public string $category = '';

    public string $status = 'Closed';

    public string $description = '';

    public string $remarks = '';

    public string $partNumber = '';

    public ?float $manHour = null;

    public ?int $manPower = 1;

    public string $cmlDocType = 'CML';

    public string $nsrdiCategory = 'CBM';

    // ── Painting Manual Entry State ────────────────────────────────────
    public string $paintingAircraftRegistration = '';

    public string $paintingOperator = '';

    public string $paintingAcType = '';

    public string $paintingAcStatus = 'RON';

    public string $paintingShift = 'NIGHT';

    public string $paintingTaskType = 'UNSCHEDULE';

    public string $paintingDocType = 'CML';

    public string $paintingDocNumber = '';

    public string $paintingStation = '';

    public string $paintingJobType = 'Paint Peel Off (PPO)';

    public string $paintingStatus = 'Closed';

    public ?int $paintingManPower = 2;

    public ?float $paintingManHour = null;

    public string $paintingDescription = '';

    public string $paintingActionTaken = '';

    public string $paintingStartTime = '';

    public string $paintingFinishTime = '';

    public string $paintingMp1 = '';

    public string $paintingMp2 = '';

    public string $paintingMp3 = '';

    public string $paintingMp4 = '';

    public string $paintingMp5 = '';

    public string $paintingMp6 = '';

    public string $paintingRemarks = '';

    // ── AIEC Manual Entry State ────────────────────────────────────────
    public string $aiecAircraftRegistration = '';

    public string $aiecAircraftType = '';

    public string $aiecOperator = '';

    public string $aiecStation = '';

    public string $aiecShift = 'Malam';

    public string $aiecCleaningType = 'DCI';

    public string $aiecAcStatus = 'RON';

    public string $aiecRefNo = '';

    public string $aiecStatus = 'Closed';

    public ?int $aiecManPower = 4;

    public ?float $aiecManHour = null;

    public string $aiecRemarks = '';

    // ── Per-Division Excel Imports ─────────────────────────────────────
    public $cbmImportFile = null;

    public string $cbmChunkToken = '';

    public string $cbmChunkFilename = '';

    public $paintingImportFile = null;

    public string $paintingChunkToken = '';

    public string $paintingChunkFilename = '';

    public $aiecImportFile = null;

    public string $aiecChunkToken = '';

    public string $aiecChunkFilename = '';

    public string $successMessage = '';

    public string $errorMessage = '';

    public function mount(): void
    {
        if (! in_array($this->activeDivision, ReportingStationStatusService::DIVISIONS, true)) {
            $this->activeDivision = ReportingStationStatusService::DIVISION_CBM;
        }

        $this->reportDate = now()->format('Y-m-d');
        $userStation = strtoupper(trim((string) (Auth::user()?->station ?? '')));
        if ($userStation !== '') {
            $this->station = $userStation;
            $this->paintingStation = $userStation;
            $this->aiecStation = $userStation;
        }
    }

    public function setDivision(string $division): void
    {
        $userId = (int) auth()->id();
        foreach ([$this->cbmChunkToken, $this->paintingChunkToken, $this->aiecChunkToken] as $token) {
            $trimmedToken = trim((string) $token);
            if ($trimmedToken !== '') {
                $resolved = ChunkUploadResolver::resolveForUser($trimmedToken, $userId);
                if ($resolved !== null && is_file($resolved['path'])) {
                    @unlink($resolved['path']);
                }
            }
        }

        $this->activeDivision = in_array($division, ReportingStationStatusService::DIVISIONS, true)
            ? $division
            : ReportingStationStatusService::DIVISION_CBM;
        $this->stationStatusFilter = 'all';
        $this->resetValidation();
        $this->cbmChunkToken = '';
        $this->cbmChunkFilename = '';
        $this->paintingChunkToken = '';
        $this->paintingChunkFilename = '';
        $this->aiecChunkToken = '';
        $this->aiecChunkFilename = '';
        $this->successMessage = '';
        $this->errorMessage = '';
    }

    public function setStationStatusFilter(string $filter): void
    {
        $this->stationStatusFilter = in_array($filter, ['all', 'reported', 'missing'], true) ? $filter : 'all';
    }

    public function selectStation(string $code): void
    {
        $sta = strtoupper(trim($code));
        if ($sta === '') {
            return;
        }

        match ($this->activeDivision) {
            ReportingStationStatusService::DIVISION_PAINTING => $this->paintingStation = $sta,
            ReportingStationStatusService::DIVISION_AIEC => $this->aiecStation = $sta,
            default => $this->station = $sta,
        };
    }

    public function updatedReportType(): void
    {
        $this->resetValidation();
        $this->successMessage = '';
        $this->errorMessage = '';
    }

    public function submitReport(): void
    {
        RbacTierService::authorizeWrite();
        $this->errorMessage = '';
        $this->docNumber = DocNoNormalizer::normalizeOrEmpty($this->docNumber);

        $this->validate([
            'reportType' => 'required|in:wo,dmi,nsrdi,cml,afml',
            'reportDate' => 'required|date',
            'aircraftRegistration' => 'required|string|max:30',
            'docNumber' => 'required|string|max:80',
            'station' => 'required|string|max:20',
            'status' => 'required|in:Closed,Open',
            'description' => 'required|string|max:1000',
            'remarks' => 'nullable|string|max:1000',
            'category' => 'nullable|string|max:100',
            'partNumber' => 'nullable|string|max:100',
            'manHour' => 'nullable|numeric|min:0|max:500',
            'manPower' => 'nullable|integer|min:1|max:50',
        ]);

        $reg = strtoupper(trim($this->aircraftRegistration));
        $doc = strtoupper(trim($this->docNumber));
        $sta = strtoupper(trim($this->station));
        $this->assertStationInScope($sta, 'station');
        $ac = Aircraft::where('registration', $reg)->first();
        $aoc = app(AocResolver::class)->resolve($reg, null)?->code;
        $date = $this->reportDate;

        match ($this->reportType) {
            'wo' => WoLog::create([
                'dja_id' => null,
                'date' => $date,
                'refresh_date' => $date,
                'close_date' => $this->status === 'Closed' ? $date : null,
                'aircraft_registration' => $reg,
                'wo_number' => $doc,
                'wo_category' => trim($this->category) !== '' ? strtoupper(trim($this->category)) : null,
                'description' => trim($this->description),
                'plan_station' => $sta,
                'act_station' => $sta,
                'operator' => $aoc ?? $ac?->maskapai,
                'type' => $ac?->fleet ?? $ac?->tipe,
                'work_group' => $ac?->wg ?? 'CBM',
                'man_hour' => $this->manHour,
                'status' => $this->status,
                'remarks_ppc_to_lm' => trim($this->remarks) !== '' ? trim($this->remarks) : null,
                'import_source' => 'reporting',
                'is_submitted' => true,
            ]),
            'dmi' => DmiLog::create([
                'dja_id' => null,
                'date' => $date,
                'close_date' => $this->status === 'Closed' ? $date : null,
                'aircraft_registration' => $reg,
                'dmi_number' => $doc,
                'category' => trim($this->category) !== '' ? strtoupper(trim($this->category)) : null,
                'dmi_category' => trim($this->category) !== '' ? strtoupper(trim($this->category)) : null,
                'description' => trim($this->description),
                'pn_required' => trim($this->partNumber) !== '' ? strtoupper(trim($this->partNumber)) : null,
                'plan_station' => $sta,
                'act_station' => $sta,
                'work_group' => $ac?->wg ?? 'CBM',
                'remarks' => trim($this->remarks) !== '' ? trim($this->remarks) : null,
                'status' => $this->status,
                'import_source' => 'reporting',
                'is_submitted' => true,
            ]),
            'nsrdi' => NsrdiLog::create([
                'dja_id' => null,
                'report_date' => $date,
                'plan_date' => $date,
                'refresh_date' => $date,
                'close_date' => $this->status === 'Closed' ? $date : null,
                'aircraft_registration' => $reg,
                'nsrdi_number' => $doc,
                'category' => strtoupper($this->nsrdiCategory) === 'PAINTING' ? 'PAINTING' : 'CBM',
                'description' => trim($this->description),
                'part_number' => trim($this->partNumber) !== '' ? strtoupper(trim($this->partNumber)) : null,
                'plan_station' => $sta,
                'act_station' => $sta,
                'aoc' => $aoc ?? $ac?->maskapai,
                'type' => $ac?->fleet ?? $ac?->tipe,
                'work_group' => $ac?->wg ?? 'CBM',
                'man_hour' => $this->manHour,
                'man_power' => $this->manPower,
                'remarks' => trim($this->remarks) !== '' ? trim($this->remarks) : null,
                'status' => $this->status,
                'import_source' => 'reporting',
                'is_submitted' => true,
            ]),
            'cml' => CmlLog::create([
                'date' => $date,
                'aircraft_registration' => $reg,
                'doc_type' => DocTypeNormalizer::normalize($this->cmlDocType) ?? strtoupper($this->cmlDocType),
                'task_type' => strtoupper($this->cmlDocType) === 'DBI' ? 'DBI' : 'CML DEFECT',
                'no_doc' => $doc,
                'kind' => strtoupper($this->cmlDocType) === 'DBI' ? CmlKind::DBI : CmlKind::CML,
                'station' => $sta,
                'operator' => $aoc ?? $ac?->maskapai,
                'ac_type' => $ac?->fleet ?? $ac?->tipe,
                'description' => trim($this->description),
                'hold_remarks' => trim($this->remarks) !== '' ? trim($this->remarks) : null,
                'man_hour' => $this->manHour,
                'man_power' => $this->manPower,
                'status' => $this->status,
            ]),
            'afml' => CmlLog::create([
                'date' => $date,
                'aircraft_registration' => $reg,
                'doc_type' => 'AFML',
                'task_type' => trim($this->category) !== '' ? strtoupper(trim($this->category)) : 'AFML',
                'no_doc' => $doc,
                'kind' => CmlKind::AFML,
                'station' => $sta,
                'operator' => $aoc ?? $ac?->maskapai,
                'ac_type' => $ac?->fleet ?? $ac?->tipe,
                'description' => trim($this->description),
                'hold_remarks' => trim($this->remarks) !== '' ? trim($this->remarks) : null,
                'man_hour' => $this->manHour,
                'man_power' => $this->manPower,
                'status' => $this->status,
            ]),
        };

        app(DashboardSummarySyncService::class)->invalidateAll();

        $typeLabel = strtoupper($this->reportType);
        $this->successMessage = "Laporan CBM {$typeLabel} ({$doc} • {$reg} • {$sta}) berhasil dikirim ke Daily Report.";
        $this->dispatch('notify', ['icon' => 'success', 'message' => $this->successMessage]);

        $this->reset(['aircraftRegistration', 'docNumber', 'category', 'description', 'remarks', 'partNumber', 'manHour']);
        $this->manPower = 1;
        $this->status = 'Closed';
    }

    public function submitPaintingReport(): void
    {
        RbacTierService::authorizeWrite();
        $this->errorMessage = '';
        $this->paintingDocNumber = DocNoNormalizer::normalizeOrEmpty($this->paintingDocNumber);

        $this->validate([
            'reportDate' => 'required|date',
            'paintingAircraftRegistration' => 'required|string|max:30',
            'paintingOperator' => 'nullable|string|max:80',
            'paintingAcType' => 'nullable|string|max:40',
            'paintingAcStatus' => 'nullable|string|max:30',
            'paintingShift' => 'nullable|string|max:20',
            'paintingTaskType' => 'nullable|string|max:30',
            'paintingDocType' => 'nullable|string|max:30',
            'paintingDocNumber' => 'required|string|max:80',
            'paintingStation' => 'required|string|max:20',
            'paintingJobType' => 'nullable|string|max:80',
            'paintingStatus' => 'required|in:Closed,Open,CLOSED,OPEN',
            'paintingDescription' => 'required|string|max:2000',
            'paintingActionTaken' => 'nullable|string|max:2000',
            'paintingStartTime' => 'nullable|string|max:16',
            'paintingFinishTime' => 'nullable|string|max:16',
            'paintingMp1' => 'nullable|string|max:40',
            'paintingMp2' => 'nullable|string|max:40',
            'paintingMp3' => 'nullable|string|max:40',
            'paintingMp4' => 'nullable|string|max:40',
            'paintingMp5' => 'nullable|string|max:40',
            'paintingMp6' => 'nullable|string|max:40',
            'paintingRemarks' => 'nullable|string|max:1000',
            'paintingManPower' => 'nullable|integer|min:1|max:50',
            'paintingManHour' => 'nullable|numeric|min:0|max:500',
        ]);

        $reg = strtoupper(trim($this->paintingAircraftRegistration));
        $doc = strtoupper(trim($this->paintingDocNumber));
        $sta = PaintingReportImporter::normalizeStation($this->paintingStation) ?: strtoupper(trim($this->paintingStation));
        $this->assertStationInScope($sta, 'paintingStation');
        $ac = Aircraft::where('registration', $reg)->first();
        $opResolved = PaintingReportImporter::resolveOperator(
            $this->paintingOperator !== '' ? $this->paintingOperator : ($ac?->maskapai ?? app(AocResolver::class)->resolve($reg, null)?->code),
            $reg
        );
        $date = $this->reportDate;
        $statusNormalized = strcasecmp($this->paintingStatus, 'open') === 0 ? 'Open' : 'Closed';

        $mps = [
            1 => trim($this->paintingMp1) !== '' ? trim($this->paintingMp1) : null,
            2 => trim($this->paintingMp2) !== '' ? trim($this->paintingMp2) : null,
            3 => trim($this->paintingMp3) !== '' ? trim($this->paintingMp3) : null,
            4 => trim($this->paintingMp4) !== '' ? trim($this->paintingMp4) : null,
            5 => trim($this->paintingMp5) !== '' ? trim($this->paintingMp5) : null,
            6 => trim($this->paintingMp6) !== '' ? trim($this->paintingMp6) : null,
        ];
        $filledMpCount = count(array_filter($mps));
        $effectiveMp = $filledMpCount > 0 ? $filledMpCount : ($this->paintingManPower ?: 1);

        NsrdiLog::create([
            'dja_id' => null,
            'report_date' => $date,
            'plan_date' => $date,
            'refresh_date' => $date,
            'close_date' => $statusNormalized === 'Closed' ? $date : null,
            'aircraft_registration' => $reg,
            'nsrdi_number' => $doc,
            'category' => 'PAINTING',
            'description' => trim($this->paintingDescription),
            'action_taken' => trim($this->paintingActionTaken) !== '' ? trim($this->paintingActionTaken) : null,
            'start_time' => trim($this->paintingStartTime) !== '' ? trim($this->paintingStartTime) : null,
            'finish_time' => trim($this->paintingFinishTime) !== '' ? trim($this->paintingFinishTime) : null,
            'mp_1' => $mps[1],
            'mp_2' => $mps[2],
            'mp_3' => $mps[3],
            'mp_4' => $mps[4],
            'mp_5' => $mps[5],
            'mp_6' => $mps[6],
            'plan_station' => $sta,
            'act_station' => $sta,
            'aoc' => $opResolved['aoc'],
            'operator_name' => $opResolved['operator_name'],
            'type' => trim($this->paintingAcType) !== '' ? strtoupper(trim($this->paintingAcType)) : ($ac?->fleet ?? $ac?->tipe),
            'ac_status' => trim($this->paintingAcStatus) !== '' ? strtoupper(trim($this->paintingAcStatus)) : null,
            'shift' => trim($this->paintingShift) !== '' ? strtoupper(trim($this->paintingShift)) : null,
            'task_type' => trim($this->paintingTaskType) !== '' ? strtoupper(trim($this->paintingTaskType)) : 'UNSCHEDULE',
            'doc_type' => DocTypeNormalizer::normalize($this->paintingDocType) ?? 'CML',
            'work_group' => 'PAINTING',
            'man_hour' => $this->paintingManHour,
            'man_power' => $effectiveMp,
            'remarks' => trim($this->paintingRemarks) !== '' ? trim($this->paintingRemarks) : null,
            'status' => $statusNormalized,
            'import_source' => 'reporting',
            'is_submitted' => true,
        ]);

        app(DashboardSummarySyncService::class)->invalidateAll();

        $this->successMessage = "Laporan Painting ({$doc} • {$reg} • {$sta}) berhasil dikirim ke Report Aircraft Painting.";
        $this->dispatch('notify', ['icon' => 'success', 'message' => $this->successMessage]);

        $this->reset([
            'paintingAircraftRegistration',
            'paintingOperator',
            'paintingAcType',
            'paintingDocNumber',
            'paintingDescription',
            'paintingActionTaken',
            'paintingStartTime',
            'paintingFinishTime',
            'paintingMp1',
            'paintingMp2',
            'paintingMp3',
            'paintingMp4',
            'paintingMp5',
            'paintingMp6',
            'paintingRemarks',
            'paintingManHour',
        ]);
        $this->paintingManPower = 2;
        $this->paintingStatus = 'Closed';
    }

    public function submitAiecReport(): void
    {
        RbacTierService::authorizeWrite();
        $this->errorMessage = '';
        $this->aiecRefNo = DocNoNormalizer::normalizeOrEmpty($this->aiecRefNo);

        $this->validate([
            'reportDate' => 'required|date',
            'aiecAircraftRegistration' => 'required|string|max:30',
            'aiecAircraftType' => 'nullable|string|max:50',
            'aiecOperator' => 'nullable|string|max:80',
            'aiecStation' => 'required|string|max:20',
            'aiecShift' => 'required|in:Pagi,Siang,Malam',
            'aiecCleaningType' => 'required|in:Transit,General,GCI,GCE,DCI,DCE',
            'aiecAcStatus' => 'nullable|string|max:30',
            'aiecRefNo' => 'nullable|string|max:80',
            'aiecStatus' => 'required|in:Closed,Open',
            'aiecManPower' => 'nullable|integer|min:1|max:50',
            'aiecManHour' => 'nullable|numeric|min:0|max:500',
            'aiecRemarks' => 'nullable|string|max:1000',
        ]);

        $reg = strtoupper(trim($this->aiecAircraftRegistration));
        $sta = strtoupper(trim($this->aiecStation));
        $this->assertStationInScope($sta, 'aiecStation');
        $ac = Aircraft::where('registration', $reg)->first();
        $aoc = app(AocResolver::class)->resolve($reg, null)?->code;

        $acType = trim($this->aiecAircraftType) !== '' ? strtoupper(trim($this->aiecAircraftType)) : ($ac?->fleet ?? $ac?->tipe);
        $operator = trim($this->aiecOperator) !== '' ? trim($this->aiecOperator) : ($aoc ?? $ac?->maskapai);
        [$aiecDocType, $aiecRefNo] = DocTypeNormalizer::normalizePair(null, $this->aiecRefNo, $this->aiecCleaningType);

        AircraftCleaning::create([
            'date' => $this->reportDate,
            'aircraft_registration' => $reg,
            'aircraft_type' => $acType,
            'operator' => $operator,
            'station' => $sta,
            'shift' => $this->aiecShift,
            'type' => $this->aiecCleaningType,
            'task_type' => strtoupper($this->aiecCleaningType),
            'ac_status' => trim($this->aiecAcStatus) !== '' ? strtoupper(trim($this->aiecAcStatus)) : null,
            'doc_type' => $aiecDocType,
            'ref_no' => $aiecRefNo !== null ? strtoupper($aiecRefNo) : null,
            'status' => $this->aiecStatus,
            'man_power' => $this->aiecManPower,
            'man_hour' => $this->aiecManHour,
            'remarks' => trim($this->aiecRemarks) !== '' ? trim($this->aiecRemarks) : null,
            'import_source' => 'reporting',
        ]);

        app(DashboardSummarySyncService::class)->invalidateAll();

        $this->successMessage = "Laporan AIEC ({$this->aiecCleaningType} • {$reg} • {$sta}) berhasil dikirim ke Daily Report AIEC.";
        $this->dispatch('notify', ['icon' => 'success', 'message' => $this->successMessage]);

        $this->reset(['aiecAircraftRegistration', 'aiecAircraftType', 'aiecOperator', 'aiecRefNo', 'aiecManHour', 'aiecRemarks']);
        $this->aiecManPower = 4;
        $this->aiecStatus = 'Closed';
    }

    private function assertStationInScope(string $station, string $field): void
    {
        $allowed = CbmStation::writableStationsForUser(auth()->user());
        if ($allowed !== null && ! in_array(strtoupper(trim($station)), $allowed, true)) {
            $this->addError($field, 'Station berada di luar kewenangan operasional Anda.');
            abort(403, 'Station berada di luar kewenangan operasional Anda.');
        }
    }

    /**
     * Resolve an uploaded TemporaryUploadedFile to a local readable filesystem path.
     *
     * @return array{path: string, cleanup: bool}
     */
    private function resolveUploadedLocalPath(mixed $uploadedFile): array
    {
        $realPath = method_exists($uploadedFile, 'getRealPath') ? $uploadedFile->getRealPath() : false;
        if (is_string($realPath) && $realPath !== '' && is_file($realPath) && is_readable($realPath)) {
            return ['path' => $realPath, 'cleanup' => false];
        }

        $ext = method_exists($uploadedFile, 'getClientOriginalExtension')
            ? trim((string) $uploadedFile->getClientOriginalExtension())
            : '';
        $tmpBase = tempnam(sys_get_temp_dir(), 'cbm_imp_');
        if ($tmpBase === false) {
            throw new \RuntimeException('Tidak dapat membuat file sementara di server.');
        }

        $tmpPath = $ext !== '' ? $tmpBase.'.'.$ext : $tmpBase;
        if ($tmpPath !== $tmpBase) {
            @unlink($tmpBase);
        }

        $stream = method_exists($uploadedFile, 'readStream') ? $uploadedFile->readStream() : null;
        if (is_resource($stream)) {
            $out = fopen($tmpPath, 'wb');
            if ($out === false) {
                fclose($stream);
                @unlink($tmpPath);
                throw new \RuntimeException('Gagal menulis stream file sementara.');
            }
            stream_copy_to_stream($stream, $out);
            fclose($out);
            fclose($stream);

            return ['path' => $tmpPath, 'cleanup' => true];
        }

        if (method_exists($uploadedFile, 'get')) {
            file_put_contents($tmpPath, (string) $uploadedFile->get());

            return ['path' => $tmpPath, 'cleanup' => true];
        }

        @unlink($tmpPath);
        throw new \RuntimeException('File upload sementara tidak dapat dibaca.');
    }

    /** @return array<int, string> */
    private function staDailyReportHeaders(): array
    {
        return [
            'DATE', 'OPERATOR', 'A/C TYPE', 'REG A/C', 'A/C Status', 'STA', 'SHIFT',
            'TASK TYPE', 'DOC TYPE', 'STATUS', 'NO. DOC', 'ACTION TAKEN / REASON',
            'START PERFORM', 'FINISH PERFORM', 'MP 1', 'MP 2', 'MP 3', 'MP 4', 'MP 5',
            'ACTUAL MP', 'Individual MHRS', 'ACTUAL MH',
        ];
    }

    /**
     * @param  array<int, string>  $headers
     * @param  array<int, array<int, mixed>>  $sampleRows
     */
    private function streamSpreadsheet(
        string $sheetTitle,
        array $headers,
        array $sampleRows,
        string $filename,
        int $blueEndColIndex = 19
    ): StreamedResponse {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle($sheetTitle);

        $sheet->fromArray($headers, null, 'A1');
        $sheet->fromArray($sampleRows, null, 'A2');

        $blueEndLetter = Coordinate::stringFromColumnIndex($blueEndColIndex);
        $sheet->getStyle("A1:{$blueEndLetter}1")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1E4E79']],
        ]);

        if ($blueEndColIndex < count($headers)) {
            $yellowStart = Coordinate::stringFromColumnIndex($blueEndColIndex + 1);
            $lastLetter = Coordinate::stringFromColumnIndex(count($headers));
            $sheet->getStyle("{$yellowStart}1:{$lastLetter}1")->applyFromArray([
                'font' => ['bold' => true, 'color' => ['rgb' => '17161B']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FFFF00']],
            ]);
        }

        for ($colIdx = 1; $colIdx <= count($headers); $colIdx++) {
            $colLetter = Coordinate::stringFromColumnIndex($colIdx);
            $sheet->getColumnDimension($colLetter)->setAutoSize(true);
        }

        return response()->streamDownload(function () use ($spreadsheet): void {
            (new Xlsx($spreadsheet))->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function downloadCbmTemplate(): StreamedResponse
    {
        $headers = $this->staDailyReportHeaders();

        $sampleRows = [
            [
                now()->toDateString(), 'Super Air Jet', 'A320', 'PK-SJV', 'RON', 'LOP', 'MALAM',
                'ROUTINE', 'CML', 'CLOSE', '566863', 'PERFORMED DAILY CHECK/BEAUTIFICATION INSPECTION CARRIED OUT',
                '23:40', '00:10', '23100101', '', '', '', '',
                1, 0.50, 0.50,
            ],
            [
                now()->toDateString(), 'Lion Air', 'B739ER', 'PK-LGP', 'TRANSIT', 'CGK', 'PAGI',
                'UNROUTINE', 'WO', 'CLOSE', 'WO-2026-001', 'REPLACED SEAT COVER 12A AND TESTED SEAT BELT',
                '08:00', '09:00', '23100101', '23100102', '', '', '',
                2, 1.00, 2.00,
            ],
            [
                now()->toDateString(), 'Batik Air', 'A320', 'PK-BKF', 'RON', 'SUB', 'MALAM',
                'UNROUTINE', 'DMI', 'CLOSE', 'DMI-2026-014', 'FIXED TRAY TABLE LATCH 14C LOCKING PIN',
                '22:00', '22:45', '23100103', '', '', '', '',
                1, 0.75, 0.75,
            ],
            [
                now()->toDateString(), 'Batik Air', 'B737-800', 'PK-LZM', 'RON', 'LOP', 'SIANG',
                'UNROUTINE', 'NSRDI', 'CLOSE', 'NSRDI-2026-088', 'REPLACED READING LIGHT COVER 08F',
                '13:30', '14:15', '23100104', '', '', '', '',
                1, 0.75, 0.75,
            ],
            [
                now()->toDateString(), 'Wings Air', 'ATR72', 'PK-WFG', 'RON', 'MDC', 'MALAM',
                'UNROUTINE', 'AFML', 'CLOSE', 'AFML-2026-019', 'SECURED OVERHEAD COMPARTMENT HINGE 04A',
                '21:00', '21:30', '23100105', '', '', '', '',
                1, 0.50, 0.50,
            ],
        ];

        return $this->streamSpreadsheet('DAILY REPORT', $headers, $sampleRows, 'Template Daily Report CBM.xlsx');
    }

    public function downloadAiecTemplate(): StreamedResponse
    {
        $mpHeaders = [];
        for ($i = 1; $i <= 15; $i++) {
            $mpHeaders[] = 'MP '.$i;
        }

        $headers = [
            'DATE', 'OPERATOR', 'A/C TYPE', 'A/C REG', 'A/C STATUS', 'STA', 'SHIFT',
            'TASK TYPE', 'DOC TYPE', 'STATUS', 'NO. DOC', 'CLEANING TYPE',
            'START PERFORM', 'FINISH PERFORM', ...$mpHeaders,
            'TOTAL MP', 'INDIVIDUAL MHRS', 'ACTUAL MHRS',
        ];

        $emptyMpTrailing13 = array_fill(0, 13, '');
        $emptyMpTrailing12 = array_fill(0, 12, '');

        $sampleRows = [
            [
                now()->toDateString(), 'Super Air Jet', 'A320', 'PK-SJV', 'TRANSIT', 'LOP', 'PAGI',
                'CLEANING', 'AIEC', 'CLOSE', 'AIEC-001', 'Transit',
                '07:00', '07:30', '23100201', '23100202', ...$emptyMpTrailing13,
                2, 0.50, 1.00,
            ],
            [
                now()->toDateString(), 'Lion Air', 'B739ER', 'PK-LGP', 'RON', 'CGK', 'MALAM',
                'CLEANING', 'AIEC', 'CLOSE', 'AIEC-002', 'DCI',
                '22:00', '23:30', '23100203', '23100204', '23100205', ...$emptyMpTrailing12,
                3, 1.50, 4.50,
            ],
            [
                now()->toDateString(), 'Batik Air', 'A320', 'PK-BKF', 'RON', 'SUB', 'MALAM',
                'CLEANING', 'AIEC', 'CLOSE', 'AIEC-003', 'GCI',
                '23:00', '00:00', '23100206', '23100207', ...$emptyMpTrailing13,
                2, 1.00, 2.00,
            ],
            [
                now()->toDateString(), 'Batik Air', 'B737-800', 'PK-LZM', 'RON', 'LOP', 'MALAM',
                'CLEANING', 'AIEC', 'CLOSE', 'AIEC-004', 'GCE',
                '21:00', '22:00', '23100208', '23100209', ...$emptyMpTrailing13,
                2, 1.00, 2.00,
            ],
        ];

        return $this->streamSpreadsheet('DAILY REPORT', $headers, $sampleRows, 'Template Daily Report AIEC.xlsx', 29);
    }

    public function downloadPaintingTemplate(): StreamedResponse
    {
        $headers = [
            'Date', 'OPERATOR', 'AC TYPE', 'AC REG', 'AC Status', 'STATION', 'SHIFT',
            'TASK TYPE', 'DOC TYPE', 'DOC NUMBER', 'STATUS', 'DEFECT FINDING',
            'ACTION TAKEN', 'START', 'FINISH', 'MP 1', 'MP 2', 'MP 3', 'MP 4', 'MP 5', 'MP 6',
        ];

        $sampleRows = [
            [
                now()->toDateString(), 'LION AIR', 'B739ER', 'PK-LGP', 'RON', 'CGK', 'MALAM',
                'REPAINT', 'PPO', 'P137469', 'CLOSED', 'LH LOWER WING PAINT PEEL OFF',
                'PERFORM REPAINT LH LOWER WING', '22:00', '01:00', '23100301', '23100302', '', '', '', '',
            ],
            [
                now()->toDateString(), 'BATIK AIR', 'A320', 'PK-LAM', 'RON', 'SUB', 'MALAM',
                'UNSCHEDULE', 'AFML', 'AFML-PNT-001', 'CLOSED', 'NOSE CONE RADOME PAINT PEEL OFF',
                'TOUCH UP & SEAL RADOME PAINT PER AMM', '23:00', '00:30', '23100303', '23100304', '', '', '', '',
            ],
        ];

        return $this->streamSpreadsheet('PAINTING REPORT', $headers, $sampleRows, 'Template Daily Report Painting.xlsx', 21);
    }

    /**
     * Resolves an uploaded import source from either chunked upload token or direct Livewire file property.
     *
     * @return array{path: string, extension: string, cleanup: bool}
     */
    private function resolveDivisionImportSource(
        string $chunkToken,
        string $fileProp,
        mixed $uploadedFile,
        string $fieldLabel
    ): array {
        if ($chunkToken !== '') {
            $chunkResolved = ChunkUploadResolver::resolveForUser($chunkToken, (int) Auth::id());
            if ($chunkResolved === null) {
                throw new \RuntimeException('File unggahan sementara tidak ditemukan atau sudah kedaluwarsa. Silakan pilih ulang file Excel.');
            }

            return $chunkResolved;
        }

        $this->validate([
            $fileProp => 'required|file|extensions:xlsx,xls,xlsm,csv|max:51200',
        ], [], [$fileProp => $fieldLabel]);

        $resolved = $this->resolveUploadedLocalPath($uploadedFile);

        return [
            'path' => $resolved['path'],
            'extension' => (string) $uploadedFile->getClientOriginalExtension(),
            'cleanup' => $resolved['cleanup'],
        ];
    }

    public function importCbmExcel(?string $chunkToken = null, ?string $chunkFilename = null): void
    {
        RbacTierService::authorizeWrite();
        $this->errorMessage = '';
        $this->successMessage = '';

        if (is_string($chunkToken) && trim($chunkToken) !== '') {
            $this->cbmChunkToken = trim($chunkToken);
            $this->cbmChunkFilename = trim((string) $chunkFilename);
        }

        $resolved = null;

        try {
            ini_set('memory_limit', '1024M');
            ini_set('max_execution_time', '600');
            @set_time_limit(600);

            $resolved = $this->resolveDivisionImportSource(
                $this->cbmChunkToken,
                'cbmImportFile',
                $this->cbmImportFile,
                'file Excel CBM'
            );
            $summary = DailyReportImport::importFile(
                $resolved['path'],
                $resolved['extension']
            );
            app(DashboardSummarySyncService::class)->invalidateAll();
            $this->applyCbmImportSummary($summary);
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            $this->errorMessage = 'Gagal mengimport file CBM: '.$e->getMessage();
            $this->dispatch('notify', ['icon' => 'error', 'message' => $this->errorMessage]);
        } finally {
            if (is_array($resolved) && ! empty($resolved['cleanup']) && is_string($resolved['path'] ?? null)) {
                @unlink($resolved['path']);
            }
        }
    }

    /**
     * Step 1 of sheet-by-sheet CBM chunked import: inspect workbook structure without hitting reverse-proxy timeouts.
     *
     * @return array{ok: bool, sheets?: array<int, string>, total?: int, error?: string}
     */
    public function prepareCbmImport(string $chunkToken, string $chunkFilename = ''): array
    {
        RbacTierService::authorizeWrite();
        $this->errorMessage = '';
        $this->successMessage = '';

        $cleanToken = trim($chunkToken);
        $this->cbmChunkToken = $cleanToken;
        $this->cbmChunkFilename = trim($chunkFilename);

        $resolved = null;

        try {
            ini_set('memory_limit', '1024M');
            ini_set('max_execution_time', '600');
            @set_time_limit(600);

            $resolved = ChunkUploadResolver::resolveForUser($cleanToken, (int) Auth::id());
            if ($resolved === null) {
                throw new \RuntimeException('File unggahan sementara tidak ditemukan atau sudah kedaluwarsa. Silakan pilih ulang file Excel.');
            }

            $meta = DailyReportImport::inspectWorkbook($resolved['path'], $resolved['extension']);

            Cache::put($this->cbmImportCacheKey($cleanToken), [
                'path' => $resolved['path'],
                'extension' => $resolved['extension'],
                'cleanup' => ! empty($resolved['cleanup']),
                'targets' => $meta['targets'],
                'batch_dates' => $meta['batch_dates'],
                'summary' => [
                    'saved' => 0,
                    'skipped' => 0,
                    'unchanged' => 0,
                    'open_held' => 0,
                    'duplicate' => 0,
                    'sheets' => [],
                    'dates' => [],
                ],
            ], now()->addMinutes(30));

            return [
                'ok' => true,
                'sheets' => array_values(array_map(static fn (array $target): string => (string) $target[0], $meta['targets'])),
                'total' => count($meta['targets']),
            ];
        } catch (\Throwable $e) {
            if (is_array($resolved) && ! empty($resolved['cleanup']) && is_string($resolved['path'] ?? null)) {
                @unlink($resolved['path']);
            }
            if ($cleanToken !== '') {
                Cache::forget($this->cbmImportCacheKey($cleanToken));
            }
            $this->errorMessage = 'Gagal mengimport file CBM: '.$e->getMessage();
            $this->dispatch('notify', ['icon' => 'error', 'message' => $this->errorMessage]);

            return [
                'ok' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Step 2 of sheet-by-sheet CBM chunked import: process a single worksheet inside its own fast HTTP request.
     *
     * @return array{ok: bool, sheet?: string, saved?: int, error?: string}
     */
    public function processCbmImportSheet(string $chunkToken, int $sheetIndex): array
    {
        RbacTierService::authorizeWrite();
        $cleanToken = trim($chunkToken);
        $cacheKey = $this->cbmImportCacheKey($cleanToken);
        $state = Cache::get($cacheKey);

        try {
            ini_set('memory_limit', '1024M');
            ini_set('max_execution_time', '600');
            @set_time_limit(600);

            if (! is_array($state) || ! is_string($state['path'] ?? null) || ! is_file($state['path'])) {
                throw new \RuntimeException('Sesi import CBM telah kedaluwarsa atau file sementara hilang. Silakan upload ulang.');
            }

            $target = $state['targets'][$sheetIndex] ?? null;
            if (! is_array($target)) {
                return [
                    'ok' => true,
                    'sheet' => '',
                    'saved' => 0,
                ];
            }

            $sheetName = (string) $target[0];
            $sheetType = (string) $target[1];
            $sheetStats = DailyReportImport::importSingleSheet(
                $state['path'],
                $sheetName,
                $sheetType,
                is_array($state['batch_dates'] ?? null) ? $state['batch_dates'] : [],
                is_string($state['extension'] ?? null) ? $state['extension'] : null
            );

            $summary = $state['summary'];
            DailyReportImport::mergeSummary($summary, $sheetName, $sheetStats);
            $state['summary'] = $summary;

            Cache::put($cacheKey, $state, now()->addMinutes(30));

            return [
                'ok' => true,
                'sheet' => $sheetName,
                'saved' => (int) ($sheetStats['saved'] ?? 0),
            ];
        } catch (\Throwable $e) {
            if (is_array($state) && ! empty($state['cleanup']) && is_string($state['path'] ?? null)) {
                @unlink($state['path']);
            }
            if ($cleanToken !== '') {
                Cache::forget($cacheKey);
            }
            $this->errorMessage = 'Gagal mengimport file CBM: '.$e->getMessage();
            $this->dispatch('notify', ['icon' => 'error', 'message' => $this->errorMessage]);

            return [
                'ok' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Step 3 of sheet-by-sheet CBM chunked import: invalidate dashboard caches, display final summary, and clean temp file.
     */
    public function finishCbmImport(string $chunkToken): void
    {
        RbacTierService::authorizeWrite();
        $cleanToken = trim($chunkToken);
        $cacheKey = $this->cbmImportCacheKey($cleanToken);
        $state = Cache::pull($cacheKey);

        try {
            if (! is_array($state) || ! is_array($state['summary'] ?? null)) {
                throw new \RuntimeException('Sesi import CBM telah kedaluwarsa. Silakan upload ulang file Excel.');
            }

            app(DashboardSummarySyncService::class)->invalidateAll();
            $summary = $state['summary'];
            sort($summary['dates']);
            $this->applyCbmImportSummary($summary);
        } catch (\Throwable $e) {
            $this->errorMessage = 'Gagal mengimport file CBM: '.$e->getMessage();
            $this->dispatch('notify', ['icon' => 'error', 'message' => $this->errorMessage]);
        } finally {
            if (is_array($state) && ! empty($state['cleanup']) && is_string($state['path'] ?? null)) {
                @unlink($state['path']);
            }
        }
    }

    private function cbmImportCacheKey(string $chunkToken): string
    {
        return 'cbm_import_session:'.(int) Auth::id().':'.$chunkToken;
    }

    /**
     * @param  array{saved: int, skipped: int, unchanged: int, open_held: int, duplicate: int, sheets: array<string, int>, dates: array<int, string>}  $summary
     */
    private function applyCbmImportSummary(array $summary): void
    {
        if ($summary['saved'] === 0) {
            $unchanged = (int) ($summary['unchanged'] ?? 0);
            if ($unchanged > 0 && $summary['duplicate'] === 0 && $summary['open_held'] === 0) {
                $this->cbmImportFile = null;
                $this->cbmChunkToken = '';
                $this->cbmChunkFilename = '';
                $this->successMessage = "Semua {$unchanged} data dari file sudah tersimpan sebelumnya (tidak ada data baru, bukan duplikat).";
                $this->dispatch('notify', ['icon' => 'info', 'message' => $this->successMessage]);

                return;
            }

            $notes = [];
            if ($unchanged > 0) {
                $notes[] = "{$unchanged} data sudah ada sebelumnya";
            }
            if ($summary['open_held'] > 0) {
                $notes[] = "{$summary['open_held']} berstatus Open non-DJA ditahan";
            }
            if ($summary['duplicate'] > 0) {
                $notes[] = "{$summary['duplicate']} data double";
            }
            $reason = $notes !== []
                ? 'Baris dilewati: '.implode(', ', $notes).'.'
                : 'Header kolom wajib DATE / PLAN DATE dan AC REG tidak ditemukan atau tidak ada baris Closed yang valid.';
            $this->errorMessage = 'Tidak ada data CBM baru yang masuk ke database. '.$reason;
            $this->dispatch('notify', ['icon' => 'error', 'message' => $this->errorMessage]);

            return;
        }

        $this->cbmImportFile = null;
        $this->cbmChunkToken = '';
        $this->cbmChunkFilename = '';
        $sheetList = implode(', ', array_keys($summary['sheets']));
        $dateNote = $summary['dates'] !== []
            ? ' Tanggal data: '.min($summary['dates']).(count($summary['dates']) > 1 ? ' s/d '.max($summary['dates']) : '').'.'
            : '';
        $unchanged = (int) ($summary['unchanged'] ?? 0);
        $unchangedNote = $unchanged > 0 ? " {$unchanged} data lama sudah ada (dilewati, bukan duplikat)." : '';
        $dupNote = $summary['duplicate'] > 0 ? " {$summary['duplicate']} data double terdeteksi (cek Review Duplikasi)." : '';
        $this->successMessage = "{$summary['saved']} data CBM baru berhasil diimport"
            .($sheetList !== '' ? " dari sheet {$sheetList}" : '')
            .'.'.$dateNote.$unchangedNote.$dupNote.' Indikator STA diperbarui otomatis.';
        $this->dispatch('notify', ['icon' => 'success', 'message' => $this->successMessage]);
    }

    public function importPaintingExcel(?string $chunkToken = null, ?string $chunkFilename = null): void
    {
        RbacTierService::authorizeWrite();
        $importer = app(PaintingReportImporter::class);
        $this->errorMessage = '';
        $this->successMessage = '';

        if (is_string($chunkToken) && trim($chunkToken) !== '') {
            $this->paintingChunkToken = trim($chunkToken);
            $this->paintingChunkFilename = trim((string) $chunkFilename);
        }

        $resolved = null;

        try {
            ini_set('memory_limit', '1024M');
            ini_set('max_execution_time', '600');
            @set_time_limit(600);

            $resolved = $this->resolveDivisionImportSource(
                $this->paintingChunkToken,
                'paintingImportFile',
                $this->paintingImportFile,
                'file Excel Painting'
            );
            $stats = $importer->import(
                $resolved['path'],
                $resolved['extension']
            );
            app(DashboardSummarySyncService::class)->invalidateAll();

            $totalSaved = $stats['imported'] + $stats['updated'];
            if ($totalSaved === 0) {
                $this->errorMessage = "Tidak ada data Painting yang berhasil diimport, {$stats['skipped']} baris dilewati. Pastikan file berisi header DATE dan AC REG atau A/C REG.";
                $this->dispatch('notify', ['icon' => 'error', 'message' => $this->errorMessage]);

                return;
            }

            $this->paintingImportFile = null;
            $this->paintingChunkToken = '';
            $this->paintingChunkFilename = '';
            $dateNote = $stats['dates'] !== []
                ? ' Tanggal data: '.min($stats['dates']).(count($stats['dates']) > 1 ? ' s/d '.max($stats['dates']) : '').'.'
                : '';
            $this->successMessage = "File Excel Report Aircraft Painting: {$stats['imported']} baru, {$stats['updated']} diperbarui berhasil diimport.{$dateNote} Indikator STA diperbarui otomatis.";
            $this->dispatch('notify', ['icon' => 'success', 'message' => $this->successMessage]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            $this->errorMessage = 'Gagal mengimport file Painting: '.$e->getMessage();
            $this->dispatch('notify', ['icon' => 'error', 'message' => $this->errorMessage]);
        } finally {
            if (is_array($resolved) && ! empty($resolved['cleanup']) && is_string($resolved['path'] ?? null)) {
                @unlink($resolved['path']);
            }
        }
    }

    public function importAiecExcel(?string $chunkToken = null, ?string $chunkFilename = null): void
    {
        RbacTierService::authorizeWrite();
        $importer = app(AiecReportImporter::class);
        $this->errorMessage = '';
        $this->successMessage = '';

        if (is_string($chunkToken) && trim($chunkToken) !== '') {
            $this->aiecChunkToken = trim($chunkToken);
            $this->aiecChunkFilename = trim((string) $chunkFilename);
        }

        $resolved = null;

        try {
            ini_set('memory_limit', '1536M');
            ini_set('max_execution_time', '600');
            @set_time_limit(600);

            $resolved = $this->resolveDivisionImportSource(
                $this->aiecChunkToken,
                'aiecImportFile',
                $this->aiecImportFile,
                'file Excel AIEC'
            );
            $stats = $importer->import(
                $resolved['path'],
                false,
                $resolved['extension']
            );
            app(DashboardSummarySyncService::class)->invalidateAll();

            if ($stats['saved'] === 0) {
                $skippedSummary = '';
                if (! empty($stats['skipped'])) {
                    $topSkipped = array_slice(array_keys($stats['skipped']), 0, 5);
                    $skippedSummary = ' Contoh nilai dilewati: '.implode(', ', $topSkipped).'.';
                }
                $this->errorMessage = 'Tidak ada data AIEC yang berhasil diimport. Pastikan file memiliki kolom DATE, A/C REG atau REG A/C, serta CLEANING TYPE atau DOC TYPE AIEC.'.$skippedSummary;
                $this->dispatch('notify', ['icon' => 'error', 'message' => $this->errorMessage]);

                Auth::user()?->notify(new SystemNotification([
                    'type' => 'error',
                    'title' => 'Import AIEC Gagal',
                    'message' => $this->errorMessage,
                ]));

                return;
            }

            $this->aiecImportFile = null;
            $this->aiecChunkToken = '';
            $this->aiecChunkFilename = '';
            $sheetList = implode(', ', array_keys($stats['sheets']));
            $rangeNote = $stats['from'] ? " Periode {$stats['from']} s/d {$stats['to']}." : '';
            $this->successMessage = "{$stats['saved']} data AIEC berhasil diimport"
                .($sheetList !== '' ? " dari sheet {$sheetList}" : '')
                .".{$rangeNote} Indikator STA diperbarui otomatis.";
            $this->dispatch('notify', ['icon' => 'success', 'message' => $this->successMessage]);

            Auth::user()?->notify(new SystemNotification([
                'type' => 'success',
                'title' => 'Import AIEC Selesai',
                'message' => $this->successMessage,
            ]));
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            $this->errorMessage = 'Gagal mengimport file AIEC: '.$e->getMessage();
            $this->dispatch('notify', ['icon' => 'error', 'message' => $this->errorMessage]);

            Auth::user()?->notify(new SystemNotification([
                'type' => 'error',
                'title' => 'Import AIEC Gagal',
                'message' => $this->errorMessage,
            ]));
        } finally {
            if (is_array($resolved) && ! empty($resolved['cleanup']) && is_string($resolved['path'] ?? null)) {
                @unlink($resolved['path']);
            }
        }
    }

    public function render()
    {
        $user = Auth::user();
        $allowedStations = CbmStation::operationalStationsForUser($user);
        $targetDate = $this->reportDate ?: now()->format('Y-m-d');

        $statusService = app(ReportingStationStatusService::class);
        $divisionStatus = $statusService->statusForDivision($this->activeDivision, $targetDate, $allowedStations);
        $divisionSummaries = $statusService->summaryCountsForAllDivisions($targetDate, $allowedStations);

        $filteredStations = array_values(array_filter(
            $divisionStatus['stations'],
            function (array $row): bool {
                if ($this->stationStatusFilter === 'reported') {
                    return $row['has_data'];
                }
                if ($this->stationStatusFilter === 'missing') {
                    return ! $row['has_data'];
                }

                return true;
            }
        ));

        // Division station codes (stations with MP for the active division, fallback to airports if empty)
        $divisionStationCodes = collect($divisionStatus['stations'])->pluck('code');
        if ($divisionStationCodes->isEmpty()) {
            $stationsQuery = Airport::query()->orderBy('kode');
            if ($allowedStations !== null) {
                $stationsQuery->whereIn('kode', $allowedStations);
            }
            $divisionStationCodes = $stationsQuery->pluck('kode');
        }

        $recentWo = collect();
        $recentDmi = collect();
        $recentNsrdi = collect();
        $recentCml = collect();
        $recentAfml = collect();
        $recentPainting = collect();
        $recentAiec = collect();

        if ($this->activeDivision === ReportingStationStatusService::DIVISION_CBM) {
            $recentWo = WoLog::where('is_submitted', true)
                ->whereNull('dja_id')
                ->latest('id')
                ->limit(5)
                ->get();

            $recentDmi = DmiLog::where('is_submitted', true)
                ->whereNull('dja_id')
                ->latest('id')
                ->limit(5)
                ->get();

            $recentNsrdi = NsrdiLog::where('is_submitted', true)
                ->whereNull('dja_id')
                ->where(function ($q): void {
                    $q->whereNull('category')->orWhereRaw("UPPER(TRIM(category)) != 'PAINTING'");
                })
                ->latest('id')
                ->limit(5)
                ->get();

            $recentCml = CmlLog::query()
                ->withoutAfml()
                ->latest('id')
                ->limit(5)
                ->get();

            $recentAfml = CmlLog::query()
                ->afml()
                ->latest('id')
                ->limit(5)
                ->get();
        } elseif ($this->activeDivision === ReportingStationStatusService::DIVISION_PAINTING) {
            $recentPainting = NsrdiLog::where('is_submitted', true)
                ->whereRaw("UPPER(TRIM(COALESCE(category, ''))) = 'PAINTING'")
                ->latest('id')
                ->limit(15)
                ->get();
        } else {
            $recentAiec = AircraftCleaning::aiec()
                ->latest('id')
                ->limit(15)
                ->get();
        }

        return view('livewire.modules.reporting.index', [
            'divisionStatus' => $divisionStatus,
            'filteredStations' => $filteredStations,
            'divisionSummaries' => $divisionSummaries,
            'stations' => $divisionStationCodes,
            'woCategories' => JobCategory::where('aktif', true)->orderBy('kode')->get(['kode', 'nama']),
            'recentWo' => $recentWo,
            'recentDmi' => $recentDmi,
            'recentNsrdi' => $recentNsrdi,
            'recentCml' => $recentCml,
            'recentAfml' => $recentAfml,
            'recentPainting' => $recentPainting,
            'recentAiec' => $recentAiec,
        ])->layout('components.layouts.app', ['title' => 'Reporting — Pintu Utama Daily Report']);
    }
}

<?php

namespace App\Services\JobDesk;

use App\Helpers\RoleHelper;
use App\Models\Aircraft;
use App\Models\CbmStation;
use App\Models\DailyJobAssignment;
use App\Models\DjaNsrdiR00;
use App\Models\DmiLog;
use App\Models\NsrdiLog;
use App\Models\SheetSyncLog;
use App\Models\User;
use App\Models\WoLog;
use App\Services\Audit\AocResolver;
use App\Services\Auth\ModulePermissionService;
use App\Services\Auth\RbacTierService;
use App\Services\Dja\DailyReportArchiver;
use App\Services\Dja\DjaPersister;
use App\Services\Dja\UnplannedSheetPusher;
use App\Services\GoogleSheetsSyncService;
use App\Services\Leader\LeaderReportParser;
use App\Support\DocNoNormalizer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Handles closing WO, DMI, and NSRDI jobs with photo evidence from Modul Job.
 *
 * Write-back rules:
 *  - WO & DMI: update CBM database only (never mutates DJA assignment or pushes to Google Sheet DJA R01).
 *  - DJA NSRDI (dja_id set): updates CBM database and writes Closed status back to Google Sheet DJA R01 ('DJA NSRD').
 *  - Unplanned NSRDI (dja_id null): updates/creates closed NSRDI in CBM database and pushes to Unplanned NSRDI sheet.
 */
class StationJobEvidenceService
{
    public const SUPPORTED_SOURCES = ['wo', 'dmi', 'nsrdi'];

    /** @var array<int, string> */
    public const REASON_CODES = ['AUTHOR', 'DEFFECT', 'GSE', 'IRR', 'LT', 'MP', 'NS', 'NT', 'OCT', 'TC', 'WT'];

    public static function resolvePhotoUrl(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        $trimmed = trim($path);
        if ($trimmed === '' || in_array(strtoupper($trimmed), ['-', 'N/A', 'NONE', 'NULL', 'NIL'], true)) {
            return null;
        }

        if (str_starts_with($trimmed, 'http://') || str_starts_with($trimmed, 'https://')) {
            return $trimmed;
        }

        if (str_starts_with($trimmed, 'gdrive:')) {
            return \App\Services\Cloud\ModuleMediaDriveService::url($trimmed);
        }

        if (str_starts_with($trimmed, '/storage/') || str_starts_with($trimmed, 'storage/')) {
            return asset(ltrim($trimmed, '/'));
        }

        return asset('storage/'.ltrim($trimmed, '/'));
    }

    public function findAuthorizedLog(User $user, string $sourceKey, int $logId): Model
    {
        $model = match (strtolower(trim($sourceKey))) {
            'wo' => WoLog::class,
            'dmi' => DmiLog::class,
            'nsrdi' => NsrdiLog::class,
            default => abort(404, 'Sumber job tidak mendukung penutupan dengan evidence.'),
        };

        $log = $model::findOrFail($logId);
        $this->authorizeMutation($user, $log);

        return $log;
    }

    public function closeWithEvidence(
        User $user,
        string $sourceKey,
        int $logId,
        UploadedFile $photo,
        ?string $remarks = null,
    ): array {
        $source = strtolower(trim($sourceKey));
        $log = $this->findAuthorizedLog($user, $source, $logId);
        $closeDate = DjaPersister::activeDate();
        $cleanRemarks = trim((string) $remarks);
        $oldPath = $log->evidence_path ?: $log->photo_evidence_path;

        $storedPath = app(\App\Services\Cloud\ModuleMediaDriveService::class)->store($photo, "job-evidence/{$source}", "evidence/jobs/{$source}", true);

        $payload = [
            'status' => 'Closed',
            'close_date' => $closeDate,
            'hold_reason_category' => null,
            'hold_remarks' => null,
            'evidence_path' => $storedPath,
            'photo_evidence_path' => $storedPath,
        ];

        if (empty($log->act_station) && ! empty($log->plan_station)) {
            $payload['act_station'] = strtoupper(trim((string) $log->plan_station));
        }

        if ($log instanceof WoLog) {
            $payload['date'] = $closeDate;
            $payload['code_open'] = null;
            $payload['reason_open'] = null;
            if ($cleanRemarks !== '') {
                $payload['remarks_ppc_to_lm'] = $cleanRemarks;
            }
        } elseif ($log instanceof DmiLog) {
            $payload['date'] = $closeDate;
            if ($cleanRemarks !== '') {
                $payload['remarks'] = $cleanRemarks;
            }
        } elseif ($log instanceof NsrdiLog) {
            $payload['code_open'] = null;
            $payload['reason_open'] = null;
            $payload['plan_date'] = $closeDate;
            $payload['close_date'] = $closeDate;
            if ($cleanRemarks !== '') {
                $payload['action_taken'] = $cleanRemarks;
                $payload['remarks'] = $cleanRemarks;
            }
        }

        $log->forceFill($payload)->save();
        if (! empty($log->dja_id)) {
            DailyJobAssignment::whereKey($log->dja_id)->update([
                'date' => $closeDate,
                'last_dja_date' => $closeDate,
                'reappeared_note' => null,
            ]);
        }
        $this->deleteSupersededLocalPhoto($oldPath, $storedPath);

        app(DailyReportArchiver::class)->run();

        $syncTarget = 'local_only';
        if ($log instanceof NsrdiLog) {
            if (! empty($log->dja_id)) {
                $syncTarget = 'dja_nsrdi';
                $this->syncDjaNsrdi($log, $cleanRemarks ?: null, $closeDate);
            } else {
                $syncTarget = 'unplanned_nsrdi';
                app(UnplannedSheetPusher::class)->push($log);
            }
        }

        return [
            'log' => $log->fresh(),
            'evidence_path' => $storedPath,
            'sync_target' => $syncTarget,
        ];
    }

    /**
     * Mark a WO, DMI, or NSRDI item as Open with mandatory reason code and remarks.
     *
     * @return array{log: Model, sync_target: string}
     */
    public function markOpenWithReason(
        User $user,
        string $sourceKey,
        int $logId,
        string $reasonCode,
        string $reasonRemarks,
    ): array {
        $source = strtolower(trim($sourceKey));
        $log = $this->findAuthorizedLog($user, $source, $logId);
        $cleanCode = strtoupper(trim($reasonCode));
        $cleanRemarks = trim($reasonRemarks);

        $payload = [
            'status' => 'Open',
            'hold_reason_category' => $cleanCode,
            'hold_remarks' => $cleanRemarks,
        ];

        $opDate = DjaPersister::activeDate();
        $dja = ! empty($log->dja_id) ? DailyJobAssignment::find($log->dja_id) : null;
        $hadReappearedNote = $dja && ! empty($dja->reappeared_note);

        if ($log instanceof WoLog) {
            $payload['code_open'] = $cleanCode;
            $payload['reason_open'] = $cleanRemarks;
            if ($hadReappearedNote) {
                $payload['date'] = $opDate;
            }
        } elseif ($log instanceof DmiLog) {
            if ($hadReappearedNote) {
                $payload['date'] = $opDate;
            }
        } elseif ($log instanceof NsrdiLog) {
            $payload['code_open'] = $cleanCode;
            $payload['reason_open'] = $cleanRemarks;
            $payload['close_date'] = null;
            if ($hadReappearedNote) {
                $payload['plan_date'] = $opDate;
            }
        }

        $log->forceFill($payload)->save();
        if ($dja) {
            if ($hadReappearedNote) {
                $dja->update([
                    'date' => $opDate,
                    'last_dja_date' => $opDate,
                    'reappeared_note' => null,
                ]);
            } elseif ($dja->reappeared_note !== null) {
                $dja->update(['reappeared_note' => null]);
            }
        }
        app(DailyReportArchiver::class)->run();

        $syncTarget = 'local_only';
        if ($log instanceof NsrdiLog) {
            if (! empty($log->dja_id)) {
                $syncTarget = 'dja_nsrdi';
                $dja = DailyJobAssignment::find($log->dja_id);
                if ($dja && $dja->source_spreadsheet_id) {
                    $ok = app(GoogleSheetsSyncService::class)->pushSync(
                        $dja->source_spreadsheet_id,
                        'DJA NSRD',
                        $dja->task_id,
                        'Open',
                        $cleanRemarks,
                        $cleanCode
                    );

                    if (! $ok) {
                        SheetSyncLog::note(
                            'push',
                            'failed',
                            null,
                            (string) ($log->nsrdi_number ?: $log->id),
                            'Status Open NSRDI tidak tertulis ke GSS DJA (akses tutup / koneksi).',
                            ['status' => 'Open', 'code' => $cleanCode, 'remarks' => $cleanRemarks]
                        );
                    }
                }
            } else {
                $syncTarget = 'unplanned_nsrdi';
            }
        }

        return [
            'log' => $log->fresh(),
            'sync_target' => $syncTarget,
        ];
    }

    /**
     * Create or close an Unplanned NSRDI item with mandatory photo evidence directly from Modul Job.
     *
     * @param  array{
     *     aircraft_registration: string,
     *     nsrdi_number: string,
     *     station: string,
     *     category?: ?string,
     *     description: string,
     *     action_taken?: ?string
     * }  $data
     * @return array{log: NsrdiLog, evidence_path: string, sync_target: string}
     */
    public function createAndCloseUnplannedNsrdi(User $user, array $data, UploadedFile $photo): array
    {
        RbacTierService::authorizeWrite($user);
        $canCreate = ModulePermissionService::canManage($user, 'jobs')
            || ModulePermissionService::canManage($user, 'nsrdi')
            || ModulePermissionService::canManage($user, 'painting_nsrdi');
        abort_unless($canCreate, 403, 'Anda tidak memiliki akses untuk membuat Unplanned NSRDI.');

        $station = strtoupper(trim($data['station']));
        $allowedStations = CbmStation::writableStationsForUser($user);
        if ($allowedStations !== null) {
            abort_unless($station !== '' && in_array($station, $allowedStations, true), 403, 'Station berada di luar kewenangan station Anda.');
        }

        $reg = strtoupper(trim($data['aircraft_registration']));
        $docNo = DocNoNormalizer::normalize($data['nsrdi_number']) ?? '';
        $category = strtoupper(trim((string) ($data['category'] ?? 'CBM'))) === 'PAINTING' ? 'PAINTING' : 'CBM';
        $requiredDiv = $category === 'PAINTING' ? 'painting' : 'cbm';
        abort_unless(
            in_array($requiredDiv, StationJobAggregator::allowedDivisionsForUser($user), true),
            403,
            'Anda tidak memiliki akses ke divisi NSRDI '.$category.'.'
        );
        $description = trim($data['description']);
        $actionTaken = trim((string) ($data['action_taken'] ?? ''));
        $activeDate = DjaPersister::activeDate();

        $storedPath = app(\App\Services\Cloud\ModuleMediaDriveService::class)->store($photo, 'job-evidence/nsrdi', 'evidence/jobs/nsrdi', true);
        $aircraft = Aircraft::where('registration', $reg)->first();
        $aoc = app(AocResolver::class)->resolve($reg, null)?->code;

        $existing = NsrdiLog::query()
            ->whereNull('dja_id')
            ->whereRaw('UPPER(TRIM(nsrdi_number)) = ?', [strtoupper(trim($docNo))])
            ->latest('id')
            ->first();

        if ($existing) {
            $oldPath = $existing->evidence_path ?: $existing->photo_evidence_path;
            $existing->forceFill([
                'aircraft_registration' => $reg,
                'act_station' => $station,
                'plan_station' => $existing->plan_station ?: $station,
                'category' => $category,
                'description' => $description !== '' ? $description : $existing->description,
                'action_taken' => $actionTaken !== '' ? $actionTaken : $existing->action_taken,
                'remarks' => $actionTaken !== '' ? $actionTaken : $existing->remarks,
                'status' => 'Closed',
                'close_date' => $activeDate,
                'hold_reason_category' => null,
                'hold_remarks' => null,
                'code_open' => null,
                'reason_open' => null,
                'evidence_path' => $storedPath,
                'photo_evidence_path' => $storedPath,
                'is_submitted' => true,
            ])->save();
            $this->deleteSupersededLocalPhoto($oldPath, $storedPath);
            $log = $existing->fresh();
        } else {
            $log = NsrdiLog::create([
                'dja_id' => null,
                'aircraft_registration' => $reg,
                'nsrdi_number' => $docNo,
                'description' => $description,
                'action_taken' => $actionTaken !== '' ? $actionTaken : null,
                'remarks' => $actionTaken !== '' ? $actionTaken : null,
                'category' => $category,
                'work_group' => $aircraft?->wg,
                'type' => $aircraft?->fleet,
                'aoc' => $aoc,
                'operator_name' => $aoc,
                'act_station' => $station,
                'plan_station' => $station,
                'plan_date' => $activeDate,
                'report_date' => $activeDate,
                'refresh_date' => $activeDate,
                'close_date' => $activeDate,
                'status' => 'Closed',
                'evidence_path' => $storedPath,
                'photo_evidence_path' => $storedPath,
                'import_source' => 'job_desk',
                'is_submitted' => true,
            ]);
        }

        app(DailyReportArchiver::class)->run();
        app(UnplannedSheetPusher::class)->push($log);

        return [
            'log' => $log,
            'evidence_path' => $storedPath,
            'sync_target' => 'unplanned_nsrdi',
        ];
    }

    public function authorizeMutation(User $user, Model $log): void
    {
        RbacTierService::authorizeWrite($user);

        $allowedDivisions = StationJobAggregator::allowedDivisionsForUser($user);
        $woDivision = $log instanceof WoLog
            ? StationJobAggregator::divisionForWoCategory($log->wo_category, $log->work_group)
            : null;
        if ($log instanceof WoLog) {
            abort_unless(in_array($woDivision, $allowedDivisions, true), 403, 'You do not have access to this Work Order division.');
        } elseif ($log instanceof DmiLog) {
            abort_unless(in_array('cbm', $allowedDivisions, true), 403, 'Job WO/DMI hanya dapat diubah oleh divisi CBM.');
        } elseif ($log instanceof NsrdiLog) {
            $requiredDiv = strtoupper(trim((string) $log->category)) === 'PAINTING' ? 'painting' : 'cbm';
            abort_unless(in_array($requiredDiv, $allowedDivisions, true), 403, 'Anda tidak memiliki akses ke divisi NSRDI ini.');
        }

        $canManageJobDesk = ModulePermissionService::canManage($user, 'jobs');
        $permOk = $canManageJobDesk || match (true) {
            $log instanceof NsrdiLog => ModulePermissionService::canManage($user, 'nsrdi') || ModulePermissionService::canManage($user, 'painting_nsrdi'),
            $log instanceof WoLog => ModulePermissionService::canManage($user, 'wo')
                || ($woDivision === 'aiec' && ModulePermissionService::canManage($user, 'cleaning'))
                || ($woDivision === 'painting' && ModulePermissionService::canManage($user, 'ppo')),
            $log instanceof DmiLog => ModulePermissionService::canManage($user, 'dmi'),
            default => false,
        };
        abort_unless($permOk, 403, 'Anda tidak memiliki izin untuk mengubah item ini.');

        $allowedStations = CbmStation::writableStationsForUser($user);
        if ($allowedStations !== null) {
            $djaSta = $log->dja_id
                ? (string) DailyJobAssignment::whereKey($log->dja_id)->value('station')
                : '';
            $stationTokens = [];
            foreach ([$log->plan_station ?? null, $djaSta, $log->act_station ?? null] as $candidate) {
                $clean = strtoupper(trim((string) $candidate));
                if ($clean === '') {
                    continue;
                }
                $normalized = preg_replace('/\s*-\s*/', ' ', $clean) ?? '';
                $parts = preg_split('/[\s\/,;|&+]+/', $normalized, -1, PREG_SPLIT_NO_EMPTY) ?: [];
                $stationTokens = array_merge($stationTokens, $parts);
                break;
            }
            $stationTokens = array_values(array_unique(array_filter(array_map('trim', $stationTokens))));
            abort_unless($stationTokens !== [] && array_intersect($stationTokens, $allowedStations) !== [], 403, 'Anda tidak memiliki akses untuk mengubah log station lain.');
        }

        if ((bool) ($log->is_submitted ?? false) && ! $user->hasAnyRole([
            RoleHelper::SUPER_ADMIN,
            RoleHelper::MANAGER,
            RoleHelper::DEPUTY,
            RoleHelper::PEMBINA,
            RoleHelper::PIC_CBM_PRODUCTION,
            ...RoleHelper::COD_DESK,
        ])) {
            abort(403, 'Log ini sudah terkunci pada Daily Report yang telah disubmit.');
        }
    }

    private function syncDjaNsrdi(NsrdiLog $log, ?string $remarks, string $closeDate): void
    {
        $dja = DailyJobAssignment::find($log->dja_id);
        if ($dja && $dja->source_spreadsheet_id) {
            $ok = app(GoogleSheetsSyncService::class)->pushSync(
                $dja->source_spreadsheet_id,
                'DJA NSRD',
                $dja->task_id,
                'Closed',
                $remarks,
                null
            );

            if (! $ok) {
                SheetSyncLog::note(
                    'push',
                    'failed',
                    null,
                    (string) ($log->nsrdi_number ?: $log->id),
                    'Status Closed NSRDI tidak tertulis ke GSS DJA (akses tutup / koneksi).',
                    ['status' => 'Closed', 'remarks' => $remarks]
                );
            }
        }

        $norm = strtoupper((string) preg_replace('/[^A-Z0-9]/', '', (string) $log->nsrdi_number));
        if ($norm !== '') {
            DjaNsrdiR00::query()
                ->where('is_matched_daily_report', false)
                ->get()
                ->filter(fn (DjaNsrdiR00 $r00): bool => strtoupper((string) preg_replace('/[^A-Z0-9]/', '', (string) $r00->nsrdi_number)) === $norm)
                ->each(function (DjaNsrdiR00 $r00) use ($closeDate): void {
                    $r00->update([
                        'is_matched_daily_report' => true,
                        'daily_report_closed_date' => $closeDate,
                    ]);
                });
        }
    }

    private function deleteSupersededLocalPhoto(?string $oldPath, string $newPath): void
    {
        if (! $oldPath || $oldPath === $newPath) {
            return;
        }

        $media = app(\App\Services\Cloud\ModuleMediaDriveService::class);
        if ($media->isDrivePath($oldPath) || str_starts_with($oldPath, 'evidence/jobs/')) {
            $media->delete($oldPath);
        }
    }
}

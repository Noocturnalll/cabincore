<?php

namespace App\Services\Inspection;

use App\Helpers\RoleHelper;
use App\Models\CbmStation;
use App\Models\IctFinding;
use App\Models\InspectionChecklistItem;
use App\Models\SelfAudit;
use App\Models\SelfAuditDefect;
use App\Models\SelfAuditItem;
use App\Models\User;
use App\Notifications\SystemNotification;
use App\Services\Acsc\AcscInspectionService;
use App\Services\Ict\IctFindingMatcher;
use App\Services\Ict\QaaOverlapService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class SelfAuditService
{
    /**
     * Master Checkpoint Checklist Self Audit loaded dynamically from Master Data,
     * falling back to default LG-CL-CBM-01.
     *
     * @return array<int, array{category_code: string, category_name: string, item_no: int, detail_activity: string}>
     */
    public static function getMasterChecklist(): array
    {
        return InspectionChecklistItem::selfAuditChecklist();
    }

    /**
     * Default bawaan 23 Checkpoint Checklist resmi form LG-CL-CBM-01.
     *
     * @return array<int, array{category_code: string, category_name: string, item_no: int, detail_activity: string}>
     */
    public static function defaultMasterChecklist(): array
    {
        return [
            // A. GENERAL EXTERIOR AREA
            [
                'category_code' => 'A',
                'category_name' => 'A. GENERAL EXTERIOR AREA',
                'item_no' => 1,
                'detail_activity' => 'Ensure the Placard and Marking are readable.',
            ],
            [
                'category_code' => 'A',
                'category_name' => 'A. GENERAL EXTERIOR AREA',
                'item_no' => 2,
                'detail_activity' => 'Ensure the Aircraft Fuselage Area is clean and satisfied.',
            ],
            [
                'category_code' => 'A',
                'category_name' => 'A. GENERAL EXTERIOR AREA',
                'item_no' => 3,
                'detail_activity' => 'Ensure the Nose Landing Gear Door and Main Landing Gear Door are clean and satisfied.',
            ],

            // B. COCKPIT AREA
            [
                'category_code' => 'B',
                'category_name' => 'B. COCKPIT AREA',
                'item_no' => 1,
                'detail_activity' => 'Ensure the cockpit area is clean and satisfied.',
            ],
            [
                'category_code' => 'B',
                'category_name' => 'B. COCKPIT AREA',
                'item_no' => 2,
                'detail_activity' => 'Ensure the Placard and Marking are readable.',
            ],
            [
                'category_code' => 'B',
                'category_name' => 'B. COCKPIT AREA',
                'item_no' => 3,
                'detail_activity' => 'Ensure the seat belt, seat cover, cockpit sun shade and table (if any) are clean and satisfied.',
            ],
            [
                'category_code' => 'B',
                'category_name' => 'B. COCKPIT AREA',
                'item_no' => 4,
                'detail_activity' => 'Ensure that Cockpit Emergency Equipment are Available and valid such as: oxygen, axe, fire extinguisher, live vest, flashlight, gloves, cockpit medical kit.',
            ],

            // C. GALLEY AREA
            [
                'category_code' => 'C',
                'category_name' => 'C. GALLEY AREA',
                'item_no' => 1,
                'detail_activity' => 'Ensure the galley area is clean and satisfied.',
            ],
            [
                'category_code' => 'C',
                'category_name' => 'C. GALLEY AREA',
                'item_no' => 2,
                'detail_activity' => 'Ensure the Placard and Marking are readable.',
            ],
            [
                'category_code' => 'C',
                'category_name' => 'C. GALLEY AREA',
                'item_no' => 3,
                'detail_activity' => 'Ensure all cabinet galley can latch properly.',
            ],
            [
                'category_code' => 'C',
                'category_name' => 'C. GALLEY AREA',
                'item_no' => 4,
                'detail_activity' => 'Ensure all trolley can movement satisfy.',
            ],

            // D. LAVATORY AREA
            [
                'category_code' => 'D',
                'category_name' => 'D. LAVATORY AREA',
                'item_no' => 1,
                'detail_activity' => 'Ensure the lavatory area is clean, has a good smell and is satisfied.',
            ],
            [
                'category_code' => 'D',
                'category_name' => 'D. LAVATORY AREA',
                'item_no' => 2,
                'detail_activity' => 'Ensure the Placard and Marking are readable.',
            ],
            [
                'category_code' => 'D',
                'category_name' => 'D. LAVATORY AREA',
                'item_no' => 3,
                'detail_activity' => 'Ensure the Wastafel is clean and not clog.',
            ],
            [
                'category_code' => 'D',
                'category_name' => 'D. LAVATORY AREA',
                'item_no' => 4,
                'detail_activity' => 'Ensure the toilet including the flapper is clean and satisfied.',
            ],

            // E. CABIN AREA
            [
                'category_code' => 'E',
                'category_name' => 'E. CABIN AREA',
                'item_no' => 1,
                'detail_activity' => 'Ensure the cabin area are clean and satisfied.',
            ],
            [
                'category_code' => 'E',
                'category_name' => 'E. CABIN AREA',
                'item_no' => 2,
                'detail_activity' => 'Ensure the All Safety Instruction, Placard and Marking are readable.',
            ],
            [
                'category_code' => 'E',
                'category_name' => 'E. CABIN AREA',
                'item_no' => 3,
                'detail_activity' => 'Ensure the lighting cabin area is satisfied.',
            ],
            [
                'category_code' => 'E',
                'category_name' => 'E. CABIN AREA',
                'item_no' => 4,
                'detail_activity' => "Ensure of Flight Attendant's Seat, and seat belt are clean and can work properly.",
            ],
            [
                'category_code' => 'E',
                'category_name' => 'E. CABIN AREA',
                'item_no' => 5,
                'detail_activity' => 'Ensure the cabin floor, carpet, and emergency line are clean and satisfied.',
            ],
            [
                'category_code' => 'E',
                'category_name' => 'E. CABIN AREA',
                'item_no' => 6,
                'detail_activity' => 'Ensure Passenger seats for conditions such as seat belt harness, armrest, table, fasten seat belt sign & light, cabin lighting, and window screen shade are clean and work properly.',
            ],
            [
                'category_code' => 'E',
                'category_name' => 'E. CABIN AREA',
                'item_no' => 7,
                'detail_activity' => 'Ensure the passenger overhead baggage compartment has a readable Weight Limitation Placard (if any) and door can proper Latching.',
            ],
            [
                'category_code' => 'E',
                'category_name' => 'E. CABIN AREA',
                'item_no' => 8,
                'detail_activity' => 'Do check of Cabin emergency Equipment such as flashlight, first aid kit, portable oxygen bottle, megaphone (VUT & Ops), fire extinguisher, safety briefing card, emergency exit sign & light, adult life vest, infant life vest, spare life vest, spare seat belt, Portable Breathing Equipment (PBE), Portable ELT, and Emergency Escape Slide Pressure Bottle.',
            ],
        ];
    }

    /**
     * Generate auto-number No Rec (e.g. 20955 atau SA-YYYYMM-XXXX)
     */
    public function generateNoRec(): string
    {
        $last = SelfAudit::orderBy('id', 'desc')->first();
        if ($last && is_numeric($last->no_rec)) {
            return (string) ((int) $last->no_rec + 1);
        }

        $count = SelfAudit::count();

        return (string) (20900 + $count + 1);
    }

    /**
     * Generate format nomor temuan Finding ICT
     * Contoh: ICT-SA-202611-0001
     */
    public function generateNoFinding(string $periode): string
    {
        $prefix = "ICT-SA-{$periode}-";
        $lastFinding = SelfAuditDefect::where('no_finding', 'like', "{$prefix}%")
            ->orderBy('id', 'desc')
            ->first();

        if ($lastFinding) {
            $num = (int) substr($lastFinding->no_finding, strlen($prefix));
            $next = str_pad((string) ($num + 1), 4, '0', STR_PAD_LEFT);
        } else {
            $next = '0001';
        }

        return $prefix.$next;
    }

    /**
     * Data defect satu item bisa berupa satu defect (format lama) atau daftar defect.
     * Defect tanpa uraian dilewati; bila semuanya kosong tetap dibuat satu defect.
     *
     * @param  array<int|string, mixed>  $defectData
     * @return array<int, array<string, mixed>>
     */
    private function defectRowsFor(array $defectData): array
    {
        $rows = array_is_list($defectData) ? $defectData : [$defectData];
        $filled = array_values(array_filter($rows, fn ($row) => is_array($row) && filled($row['defect_description'] ?? null)));

        return $filled !== [] ? $filled : [$rows[0] ?? []];
    }

    /**
     * PERIODE mengikuti aplikasi ICT: PROVIDER-SCHEDULE-STATION-YYMM + urutan 2 digit per bulan,
     * contoh ID-CBM-CGK-261072. Urutan melanjutkan PERIODE yang sudah ada di Self Audit maupun file ICT PI.
     */
    public function generatePeriode(string $provider, string $scheduleType, string $station, string $planDate): string
    {
        $prefix = strtoupper(trim($provider).'-'.trim($scheduleType).'-'.trim($station).'-').Carbon::parse($planDate)->format('ym');

        $used = SelfAudit::where('periode', 'like', "{$prefix}%")->pluck('periode')
            ->merge(IctFinding::where('periode', 'like', "{$prefix}%")->distinct()->pluck('periode'));

        $lastSequence = $used
            ->map(fn (?string $periode) => (int) substr((string) $periode, strlen($prefix)))
            ->max() ?? 0;

        return $prefix.str_pad((string) ($lastSequence + 1), 2, '0', STR_PAD_LEFT);
    }

    private static function isPeriodeCode(?string $value): bool
    {
        return (bool) preg_match('/^[A-Z0-9]+-[A-Z0-9_]+-[A-Z0-9]+-\d{6,}$/i', (string) $value);
    }

    /**
     * Pakai nomor yang diberikan bila belum terpakai, lalu nomor format ICT (PERIODE-area-item-urutan),
     * dan nomor ICT-SA sebagai cadangan terakhir.
     */
    private function uniqueNoFinding(?string $requested, string $preferred, string $fallbackMonth): string
    {
        foreach ([$requested, $preferred] as $candidate) {
            if (filled($candidate) && ! SelfAuditDefect::where('no_finding', $candidate)->exists()) {
                return $candidate;
            }
        }

        return $this->generateNoFinding($fallbackMonth);
    }

    /**
     * Store a complete Aircraft Self Audit session with checklist items and synchronize ICT Findings.
     */
    public function storeAudit(array $headerData, array $evaluatedItems, array $defectsData = [], bool $deferPostProcessing = false): SelfAudit
    {
        return DB::transaction(function () use ($headerData, $evaluatedItems, $defectsData, $deferPostProcessing) {
            $planDate = $headerData['plan_date'] ?? now()->toDateString();
            $headerData['provider'] = $headerData['provider'] ?? 'JT';
            $headerData['schedule_type'] = $headerData['schedule_type'] ?? 'CBM';
            $headerData['station'] = strtoupper(trim($headerData['station'] ?? 'CGK'));
            $acReg = strtoupper(trim((string) ($headerData['ac_reg'] ?? '')));

            $periode = self::isPeriodeCode($headerData['periode'] ?? null)
                ? strtoupper($headerData['periode'])
                : $this->generatePeriode($headerData['provider'], $headerData['schedule_type'], $headerData['station'], $planDate);
            $findingMonth = Carbon::parse($planDate)->format('Ym');

            if (empty($headerData['no_rec'])) {
                $headerData['no_rec'] = $this->generateNoRec();
            }

            // Compute SAT, UN, N/A, NP totals
            $totalSat = 0;
            $totalUn = 0;
            $totalNa = 0;
            $totalNp = 0;

            foreach ($evaluatedItems as $item) {
                $impl = strtoupper($item['implementation'] ?? 'SAT');
                if ($impl === 'SAT') {
                    $totalSat++;
                } elseif ($impl === 'UN') {
                    $totalUn++;
                } elseif ($impl === 'N/A' || $impl === 'NA') {
                    $totalNa++;
                } else {
                    $totalNp++;
                }
            }

            $activeCount = $totalSat + $totalUn;
            $score = $activeCount > 0 ? round(($totalSat / $activeCount) * 100, 2) : 100.00;
            $status = $totalUn > 0 ? 'Defect Found' : 'Passed';

            $audit = SelfAudit::create([
                'no_rec' => $headerData['no_rec'],
                'audit_type' => SelfAudit::TYPE_AIRCRAFT,
                'schedule_type' => $headerData['schedule_type'] ?? 'CBM',
                'objectivity' => $headerData['objectivity'] ?? 'BEAUTIFICATION_INSP',
                'insp_svr_no' => $headerData['insp_svr_no'] ?? null,
                'plan_date' => $headerData['plan_date'] ?? now()->toDateString(),
                'shift' => null,
                'periode' => $periode,
                'provider' => $headerData['provider'],
                'ac_reg' => $acReg,
                'room_name' => null,
                'room_location' => null,
                'station' => strtoupper(trim($headerData['station'] ?? 'CGK')),
                'inspector_name' => $headerData['inspector_name'] ?? auth()->user()?->name ?? 'Auditor',
                'inspector_id' => $headerData['inspector_id'] ?? null,
                'auditee_contact' => $headerData['auditee_contact'] ?? null,
                'checklist_no' => $headerData['checklist_no'] ?? 'SELF-AUDIT',
                'total_sat' => $totalSat,
                'total_un' => $totalUn,
                'total_na' => $totalNa,
                'total_np' => $totalNp,
                'score' => $score,
                'total_published_findings' => $totalUn,
                'status' => $status,
                'owner' => $headerData['owner'] ?? auth()->user()?->username ?? auth()->user()?->name ?? 'system',
                'remarks' => $headerData['remarks'] ?? null,
                'created_by' => auth()->id(),
            ]);

            // Bulk-insert non-UN checklist items in one query; create UN items individually for defect linkage
            $now = now();
            $nonUnRows = [];
            $totalDefects = 0;
            $openDefects = 0;
            $createdIctIds = [];

            foreach ($evaluatedItems as $idx => $item) {
                $impl = strtoupper($item['implementation'] ?? 'SAT');

                if ($impl !== 'UN') {
                    $nonUnRows[] = [
                        'self_audit_id' => $audit->id,
                        'category_code' => $item['category_code'],
                        'category_name' => $item['category_name'],
                        'item_no' => $item['item_no'],
                        'detail_activity' => $item['detail_activity'],
                        'implementation' => $impl,
                        'remarks' => $item['remarks'] ?? null,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];

                    continue;
                }

                $auditItem = SelfAuditItem::create([
                    'self_audit_id' => $audit->id,
                    'category_code' => $item['category_code'],
                    'category_name' => $item['category_name'],
                    'item_no' => $item['item_no'],
                    'detail_activity' => $item['detail_activity'],
                    'implementation' => 'UN',
                    'remarks' => $item['remarks'] ?? null,
                ]);

                $itemKey = "{$item['category_code']}_{$item['item_no']}";
                $areaIndex = ord(strtoupper($item['category_code'])) - 64;
                foreach ($this->defectRowsFor($defectsData[$itemKey] ?? $defectsData[$idx] ?? []) as $defectIndex => $defectInfo) {
                    $noFinding = $this->uniqueNoFinding($defectInfo['no_finding'] ?? null, "{$periode}-{$areaIndex}-{$item['item_no']}-{$defectIndex}", $findingMonth);

                    $description = ! empty($defectInfo['defect_description'])
                        ? $defectInfo['defect_description']
                        : (($item['remarks'] ?? null) ?: "Defect in {$item['category_name']} - Item {$item['item_no']}");

                    $severity = $defectInfo['severity'] ?? 'Minor';
                    $correctiveAction = $defectInfo['corrective_action'] ?? null;
                    $photoPath = $defectInfo['photo_path'] ?? null;
                    $isClosed = ! empty($defectInfo['is_closed']);
                    $partCategory = app(SelfAuditFindingSummaryService::class)->classifyDescriptionPart(
                        $description,
                        $item['category_name'],
                        $defectInfo['part_category'] ?? null
                    );

                    // 1. Synchronize into ict_findings table
                    $ictFinding = IctFinding::create([
                        'category' => 'SELF_AUDIT',
                        'date' => $audit->plan_date,
                        'no_finding' => $noFinding,
                        'operator' => $audit->provider,
                        'aircraft_registration' => $audit->ac_reg ?: '',
                        'defect_description' => $description,
                        'remarks' => $correctiveAction,
                        'status' => $isClosed ? 'Closed' : 'Open',
                        'closed_date' => $isClosed ? $now->toDateString() : null,
                        'station' => $audit->station,
                        'inspector_name' => $audit->inspector_name,
                        'inspector_id' => $audit->inspector_id,
                        'area_dept' => $item['category_name'],
                        'part_category' => $partCategory,
                        'no_rec' => $audit->no_rec,
                        'periode' => $audit->periode,
                        'perform_date' => $audit->plan_date,
                        'schedule_type' => $audit->schedule_type,
                        'provider' => $audit->provider,
                        'no_doc' => null,
                        'doc_source' => 'Self Audit',
                        'scope' => $item['category_name'],
                    ]);

                    // 2. Store SelfAuditDefect record
                    SelfAuditDefect::create([
                        'self_audit_id' => $audit->id,
                        'self_audit_item_id' => $auditItem->id,
                        'ict_finding_id' => $ictFinding->id,
                        'no_finding' => $noFinding,
                        'category_code' => $item['category_code'],
                        'item_no' => $item['item_no'],
                        'checkpoint_title' => $item['detail_activity'],
                        'part_category' => $partCategory,
                        'defect_description' => $description,
                        'severity' => $severity,
                        'photo_path' => $photoPath,
                        'corrective_action' => $correctiveAction,
                        'status' => $isClosed ? 'Closed' : 'Open',
                        'closed_at' => $isClosed ? $now : null,
                        'closed_by' => $isClosed ? $audit->inspector_name : null,
                    ]);

                    $createdIctIds[] = $ictFinding->id;
                    $totalDefects++;
                    if (! $isClosed) {
                        $openDefects++;
                    }
                }
            }

            if ($nonUnRows !== []) {
                SelfAuditItem::insert($nonUnRows);
            }

            $resolvedStatus = ($totalDefects > 0 && $openDefects === 0) ? 'Resolved' : $status;
            $audit->update([
                'total_published_findings' => $totalDefects,
                'status' => $resolvedStatus,
            ]);

            // 3. Match findings with Daily Report CML / NSRDI and recalculate AC Surveillance score
            if (! $deferPostProcessing) {
                $this->finalizeBatchImport(
                    $createdIctIds,
                    ! empty($audit->ac_reg) ? [$audit->ac_reg] : []
                );
            }

            // 4. Mark matching Self Audit Plan entries as Done
            app(SelfAuditPlanService::class)->completeMatchingPlans($audit);

            return $audit->fresh(['items', 'defects.ictFinding']);
        });
    }

    /**
     * Run ICT document matching, QAA overlap scan, and ACSC aircraft recalculation once per batch.
     *
     * @param  array<int, int>  $ictFindingIds
     * @param  array<int, string>  $aircraftRegistrations
     */
    public function finalizeBatchImport(array $ictFindingIds, array $aircraftRegistrations): void
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ictFindingIds))));
        $regs = array_values(array_unique(array_filter(array_map(
            static fn ($r): string => strtoupper(trim((string) $r)),
            $aircraftRegistrations
        ))));

        if ($ids !== []) {
            app(IctFindingMatcher::class)->run(IctFinding::whereIn('id', $ids)->get());
            app(QaaOverlapService::class)->run();
        }

        if ($regs !== []) {
            $acscService = app(AcscInspectionService::class);
            foreach ($regs as $reg) {
                $acscService->recalculateAircraftFromIct($reg);
            }
        }
    }

    /**
     * Store a form-based Room Self Audit session without checklist items and synchronize findings.
     *
     * @param  array<string, mixed>  $headerData
     * @param  array<int, array<string, mixed>>  $findings
     */
    public function storeRoomAudit(array $headerData, array $findings = []): SelfAudit
    {
        $saved = DB::transaction(function () use ($headerData, $findings) {
            $planDate = $headerData['plan_date'] ?? now()->toDateString();
            $scheduleType = $headerData['schedule_type'] ?? 'CBM';
            $station = strtoupper(trim((string) ($headerData['station'] ?? 'CGK')));
            $provider = 'ROOM';
            $roomName = trim((string) ($headerData['room_name'] ?? ''));
            $roomLocation = trim((string) ($headerData['room_location'] ?? '')) ?: null;

            $periode = self::isPeriodeCode($headerData['periode'] ?? null)
                ? strtoupper((string) $headerData['periode'])
                : $this->generatePeriode($provider, $scheduleType, $station, $planDate);
            $findingMonth = Carbon::parse($planDate)->format('Ym');

            if (empty($headerData['no_rec'])) {
                $headerData['no_rec'] = $this->generateNoRec();
            }

            $validFindings = array_values(array_filter(
                $findings,
                fn (mixed $row): bool => is_array($row) && filled($row['defect_description'] ?? null)
            ));
            $findingCount = count($validFindings);

            $audit = SelfAudit::create([
                'no_rec' => $headerData['no_rec'],
                'audit_type' => SelfAudit::TYPE_ROOM,
                'schedule_type' => $scheduleType,
                'objectivity' => $headerData['objectivity'] ?? 'SELF_AUDIT',
                'insp_svr_no' => $headerData['insp_svr_no'] ?? null,
                'plan_date' => $planDate,
                'shift' => null,
                'periode' => $periode,
                'provider' => $provider,
                'ac_reg' => null,
                'room_name' => $roomName !== '' ? $roomName : null,
                'room_location' => $roomLocation,
                'station' => $station,
                'inspector_name' => $headerData['inspector_name'] ?? auth()->user()?->name ?? 'Auditor',
                'inspector_id' => $headerData['inspector_id'] ?? null,
                'checklist_no' => 'ROOM-FORM',
                'total_sat' => 0,
                'total_un' => $findingCount,
                'total_na' => 0,
                'total_np' => 0,
                'score' => $findingCount === 0 ? 100.00 : 0.00,
                'total_published_findings' => $findingCount,
                'status' => $findingCount > 0 ? 'Defect Found' : 'Passed',
                'owner' => auth()->user()?->username ?? auth()->user()?->name ?? 'system',
                'remarks' => $headerData['remarks'] ?? null,
                'created_by' => auth()->id(),
            ]);

            foreach ($validFindings as $idx => $finding) {
                $area = trim((string) ($finding['area'] ?? '')) ?: 'General Room Area';
                $description = trim((string) $finding['defect_description']);
                $severity = in_array($finding['severity'] ?? '', ['Minor', 'Major', 'Critical'], true)
                    ? $finding['severity']
                    : 'Minor';
                $correctiveAction = trim((string) ($finding['corrective_action'] ?? '')) ?: null;
                $photoPath = $finding['photo_path'] ?? null;
                $itemNo = $idx + 1;

                $noFinding = $this->uniqueNoFinding(
                    $finding['no_finding'] ?? null,
                    "{$periode}-RM-{$itemNo}",
                    $findingMonth
                );

                // Room audits track their own facility findings and do not push into ICT Findings
                SelfAuditDefect::create([
                    'self_audit_id' => $audit->id,
                    'self_audit_item_id' => null,
                    'ict_finding_id' => null,
                    'no_finding' => $noFinding,
                    'category_code' => 'RM',
                    'item_no' => $itemNo,
                    'checkpoint_title' => $area,
                    'part_category' => 'ROOM FACILITY',
                    'defect_description' => $description,
                    'severity' => $severity,
                    'photo_path' => $photoPath,
                    'corrective_action' => $correctiveAction,
                    'status' => 'Open',
                ]);
            }

            return $audit->fresh(['items', 'defects.ictFinding']);
        });

        $this->notifyRoomAuditSuperiors($saved);

        return $saved;
    }

    /**
     * Notify direct supervisors, Korhub division PICs, and Korhub leads when a Room Self Audit is saved.
     */
    protected function notifyRoomAuditSuperiors(SelfAudit $audit): void
    {
        $authUser = auth()->user();
        $actor = $authUser instanceof User
            ? $authUser
            : ($audit->created_by ? User::find($audit->created_by) : null);

        $station = strtoupper(trim((string) ($audit->station ?? '')));
        $korhub = $station !== '' ? CbmStation::korhubForStation($station) : null;
        $division = strtoupper(trim((string) ($audit->schedule_type ?? 'CBM')));

        $isUserActive = static function (User $user): bool {
            $status = strtolower(trim((string) ($user->status ?? '')));

            return ! in_array($status, ['inactive', 'nonaktif', 'disabled', 'suspended'], true);
        };

        /** @var array<int, User> $recipients */
        $recipients = [];

        $addRecipient = static function (?User $user) use (&$recipients, $actor, $isUserActive): void {
            if (! $user instanceof User) {
                return;
            }

            if ($actor instanceof User && $user->id === $actor->id) {
                return;
            }

            if (! $isUserActive($user)) {
                return;
            }

            $recipients[$user->id] = $user;
        };

        if ($actor instanceof User) {
            $supervisorLevel1 = $actor->supervisor()->first();
            $addRecipient($supervisorLevel1);

            if ($supervisorLevel1 instanceof User) {
                $addRecipient($supervisorLevel1->supervisor()->first());
            }
        }

        $picRoles = match ($division) {
            'CBM' => [RoleHelper::PIC_CBM, RoleHelper::PIC_CBM_PRODUCTION],
            'AIEC' => [RoleHelper::PIC_AIEC],
            'PAINTING' => [RoleHelper::PIC_PAINTING],
            default => RoleHelper::ALL_PIC,
        };

        $picCandidates = User::query()
            ->whereHas('roles', fn ($q) => $q->whereIn('name', $picRoles))
            ->get();

        foreach ($picCandidates as $picUser) {
            $picKorhub = $picUser->resolvedKorhub();
            if ($picKorhub !== null && $korhub !== null) {
                if ($picKorhub === $korhub) {
                    $addRecipient($picUser);
                }

                continue;
            }

            if ($station !== '' && strtoupper(trim((string) ($picUser->station ?? ''))) === $station) {
                $addRecipient($picUser);
            }
        }

        $korhubCandidates = User::query()
            ->whereHas('roles', fn ($q) => $q->whereIn('name', RoleHelper::KORHUB_ROLES))
            ->get();

        foreach ($korhubCandidates as $korhubUser) {
            $userKorhub = $korhubUser->resolvedKorhub();
            if ($userKorhub !== null && $korhub !== null) {
                if ($userKorhub === $korhub) {
                    $addRecipient($korhubUser);
                }

                continue;
            }

            if ($korhub !== null && in_array($korhub, CbmStation::korhubsForUser($korhubUser), true)) {
                $addRecipient($korhubUser);

                continue;
            }

            if ($station !== '') {
                $allowedStations = CbmStation::stationsForUser($korhubUser);
                if (is_array($allowedStations) && in_array($station, $allowedStations, true)) {
                    $addRecipient($korhubUser);
                }
            }
        }

        if ($recipients === []) {
            return;
        }

        $findingCount = (int) $audit->total_published_findings;
        $roomLabel = trim((string) ($audit->room_name ?? 'Ruangan')) ?: 'Ruangan';
        $inspector = trim((string) ($audit->inspector_name ?? 'Auditor')) ?: 'Auditor';
        $stationLabel = $station !== '' ? $station : 'N/A';

        $notification = new SystemNotification([
            'title' => $findingCount > 0
                ? "Temuan Room Self Audit {$stationLabel}"
                : "Room Self Audit {$stationLabel}",
            'message' => $findingCount > 0
                ? "{$roomLabel} di STA {$stationLabel} divisi {$division} tercatat {$findingCount} temuan oleh {$inspector}"
                : "{$roomLabel} di STA {$stationLabel} divisi {$division} dinyatakan Passed oleh {$inspector}",
            'type' => $findingCount > 0 ? 'warning' : 'info',
            'domain' => 'inspection',
            'route' => 'modules.inspection.self-audit',
            'url' => route('modules.inspection.self-audit'),
        ]);

        foreach ($recipients as $recipient) {
            $recipient->notify($notification);
        }
    }

    /**
     * Update status finding defect (Open -> Closed / In Progress) along with optional Open/Closed evidence photos.
     */
    public function updateDefectStatus(
        int $defectId,
        string $status,
        ?string $closedBy = null,
        ?string $closedPhotoPath = null,
        ?string $closingRemarks = null,
        ?string $openPhotoPath = null
    ): bool {
        $defect = SelfAuditDefect::with('selfAudit')->find($defectId);
        if (! $defect) {
            return false;
        }

        $payload = [
            'status' => $status,
            'closed_at' => $status === 'Closed' ? now() : null,
            'closed_by' => $status === 'Closed' ? ($closedBy ?? auth()->user()?->name) : null,
        ];

        if ($openPhotoPath !== null) {
            $payload['photo_path'] = $openPhotoPath;
        }
        if ($closedPhotoPath !== null) {
            $payload['closed_photo_path'] = $closedPhotoPath;
        }
        if ($closingRemarks !== null) {
            $payload['closing_remarks'] = trim($closingRemarks) !== '' ? trim($closingRemarks) : null;
        }

        $defect->update($payload);

        if ($defect->ict_finding_id) {
            IctFinding::where('id', $defect->ict_finding_id)->update([
                'status' => $status,
                'closed_date' => $status === 'Closed' ? now()->toDateString() : null,
            ]);
        }

        // Cek jika seluruh defect pada audit ini sudah closed
        $openCount = SelfAuditDefect::where('self_audit_id', $defect->self_audit_id)
            ->where('status', '!=', 'Closed')
            ->count();

        if ($openCount === 0) {
            SelfAudit::where('id', $defect->self_audit_id)->update(['status' => 'Resolved']);
        } else {
            SelfAudit::where('id', $defect->self_audit_id)->update(['status' => 'Defect Found']);
        }

        if ($defect->selfAudit && ! $defect->selfAudit->isRoomAudit() && ! empty($defect->selfAudit->ac_reg)) {
            app(AcscInspectionService::class)->recalculateAircraftFromIct($defect->selfAudit->ac_reg);
        }

        return true;
    }

    /**
     * Attach or update Open and Closed evidence photos/remarks without changing current status.
     */
    public function updateDefectEvidence(
        int $defectId,
        ?string $openPhotoPath = null,
        ?string $closedPhotoPath = null,
        ?string $closingRemarks = null
    ): bool {
        $defect = SelfAuditDefect::find($defectId);
        if (! $defect) {
            return false;
        }

        $payload = [];
        if ($openPhotoPath !== null) {
            $payload['photo_path'] = $openPhotoPath;
        }
        if ($closedPhotoPath !== null) {
            $payload['closed_photo_path'] = $closedPhotoPath;
        }
        if ($closingRemarks !== null) {
            $payload['closing_remarks'] = trim($closingRemarks) !== '' ? trim($closingRemarks) : null;
        }

        if ($payload !== []) {
            $defect->update($payload);
        }

        return true;
    }

    /**
     * Hapus record Self Audit beserta seluruh item, defect, dan ICT Finding terkait
     */
    public function deleteAudit(int $auditId): bool
    {
        return DB::transaction(function () use ($auditId) {
            $audit = SelfAudit::with('defects')->find($auditId);
            if (! $audit) {
                return false;
            }

            $isRoom = $audit->isRoomAudit();
            $acReg = $audit->ac_reg;

            // Delete related ICT Findings
            $ictIds = $audit->defects()->whereNotNull('ict_finding_id')->pluck('ict_finding_id')->filter()->all();
            if (! empty($ictIds)) {
                IctFinding::whereIn('id', $ictIds)->delete();
            }

            // Delete defects, items, and audit
            $audit->defects()->delete();
            $audit->items()->delete();
            $audit->delete();

            if (! $isRoom) {
                app(QaaOverlapService::class)->run();

                if (! empty($acReg)) {
                    app(AcscInspectionService::class)->recalculateAircraftFromIct($acReg);
                }
            }

            return true;
        });
    }
}

<?php

namespace App\Services\Inspection;

use App\Models\Aircraft;
use App\Models\SelfAudit;
use App\Models\SelfAuditPlan;
use App\Support\SelfAuditChecklistResponseParser;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

/**
 * Imports Self Audit records (Excel or CSV) using the standard 27-column Self Audit header layout
 * as well as legacy manual / Google Form sheets for CBM, PAINTING, AIEC, and PI.
 * Rows sharing the same NO_REC (or date, division, aircraft registration, station for legacy files)
 * are grouped into one Self Audit session and synchronized into ICT Findings and QAA overlap matching.
 */
class SelfAuditManualImporter
{
    /**
     * Standard 27-column Self Audit import header layout.
     *
     * @var array<int, string>
     */
    public const STANDARD_HEADERS = [
        'NO',
        'NO_REC',
        'SCHEDULE_TYPE',
        'OBJECTIVITY',
        'INSP_SVR_NO',
        'PLAN_DATE',
        'PERIODE',
        'PROVIDER',
        'AC',
        'STATION',
        'GROUP_NAME',
        'INSPECTOR_NAME',
        'INSPECTOR_ID',
        'AUDITEE_CONTACT',
        'KORHUB',
        'PEMBINA',
        'CHECK_LIST_NO',
        'CHECK_LIST',
        'CHECK_LIST_RESPONS',
        'STATUS',
        'REMARKS',
        'ATTACHMENT',
        'KEY_INDEX',
        'CREATED_DATE',
        'CREATED_BY',
        'UPDATE_TIME',
        'UPDATE_USER',
    ];

    /**
     * Placeholder strings that mean "no defect / empty remark".
     *
     * @var array<int, string>
     */
    private const EMPTY_PLACEHOLDERS = ['-', 'NIL', 'NONE', 'N/A', 'NA', 'SAT', 'SATISFIED', 'NO DEFECT', 'TIDAK ADA', 'OK', 'GOOD'];

    public function __construct(
        private SelfAuditService $selfAuditService,
        private SelfAuditPlanService $planService
    ) {}

    /**
     * @return array{audits_created: int, findings_created: int, skipped_rows: int, skipped_duplicates: int}
     */
    public function import(string $filePath, string $defaultDivision = 'CBM'): array
    {
        $reader = IOFactory::createReaderForFile($filePath);
        if (method_exists($reader, 'setReadDataOnly')) {
            $reader->setReadDataOnly(true);
        }
        $spreadsheet = $reader->load($filePath);
        $sheet = $spreadsheet->getActiveSheet();
        $rows = $sheet->toArray(null, true, true, false);

        if (count($rows) < 2) {
            throw new \RuntimeException('The uploaded file is empty or contains only headers. Include at least 1 data row.');
        }

        $headerIndex = $this->findHeaderRowIndex($rows);
        $headerRow = $rows[$headerIndex] ?? [];
        $dataRows = array_slice($rows, $headerIndex + 1);
        $colMap = $this->mapHeaders($headerRow);

        if ($colMap['ac_reg'] === null) {
            throw new \RuntimeException('Aircraft registration column (AC / Registrasi) was not found in the file header.');
        }

        $isStandardChecklistMode = $colMap['checklist_response'] !== null;
        $masterChecklist = SelfAuditService::getMasterChecklist();

        $aircraftProviderMap = Aircraft::query()
            ->pluck('maskapai', 'registration')
            ->mapWithKeys(fn ($maskapai, $reg) => [
                SelfAuditPlan::normalizeRegistration((string) $reg) => $this->maskapaiToAoc((string) $maskapai),
            ])
            ->all();

        $groups = [];
        $skipped = 0;

        foreach ($dataRows as $row) {
            if (! is_array($row)) {
                continue;
            }

            $rawReg = $this->cell($row, $colMap['ac_reg']);
            $acReg = SelfAuditPlan::normalizeRegistration($rawReg);
            if ($acReg === '') {
                $skipped++;

                continue;
            }

            $noRec = trim($this->cell($row, $colMap['no_rec']));
            $rawPlanDate = $this->cell($row, $colMap['date']);
            $rawCreatedDate = $this->cell($row, $colMap['created_date']);
            $planDate = $this->parseDate($rawPlanDate !== '' ? $rawPlanDate : $rawCreatedDate);

            $rawDivision = $this->cell($row, $colMap['division']);
            $division = $this->resolveDivision($rawDivision, $defaultDivision);

            $objectivity = trim($this->cell($row, $colMap['objectivity']));
            $inspSvrNo = trim($this->cell($row, $colMap['insp_svr_no']));
            $periode = strtoupper(trim($this->cell($row, $colMap['periode'])));
            $station = strtoupper(trim($this->cell($row, $colMap['station']))) ?: 'CGK';

            $rawProvider = strtoupper(trim($this->cell($row, $colMap['provider'])));
            $provider = $rawProvider !== ''
                ? $this->maskapaiToAoc($rawProvider)
                : ($aircraftProviderMap[$acReg] ?? 'JT');

            $createdBy = trim($this->cell($row, $colMap['created_by']));
            $inspector = trim($this->cell($row, $colMap['inspector']))
                ?: ($createdBy !== '' ? $createdBy : (auth()->user()?->name ?? 'GForm Auditor'));
            $inspectorId = trim($this->cell($row, $colMap['inspector_id']));
            $auditeeContact = trim($this->cell($row, $colMap['auditee_contact']));
            $checklistNoRaw = trim($this->cell($row, $colMap['checklist_no']));
            $checklistNo = ($checklistNoRaw !== '' && ! ctype_digit($checklistNoRaw))
                ? $checklistNoRaw
                : '';

            $rawArea = trim($this->cell($row, $colMap['area']));
            $rawChecklistItem = trim($this->cell($row, $colMap['checklist_item']));
            $rawResponse = trim($this->cell($row, $colMap['checklist_response']));
            $rawStatus = trim($this->cell($row, $colMap['status']));
            $remarks = trim($this->cell($row, $colMap['remarks']));
            $keyIndex = trim($this->cell($row, $colMap['key_index']));
            $defectCol = trim($this->cell($row, $colMap['defect']));
            $partCategory = trim($this->cell($row, $colMap['part_category']));
            $severity = $this->normalizeSeverity($this->cell($row, $colMap['severity']));
            $corrective = trim($this->cell($row, $colMap['corrective']));

            $groupKey = $noRec !== ''
                ? "rec|{$noRec}"
                : "{$planDate}|{$division}|{$acReg}|{$station}";

            if (! isset($groups[$groupKey])) {
                $groups[$groupKey] = [
                    'no_rec' => $noRec,
                    'plan_date' => $planDate,
                    'division' => $division,
                    'objectivity' => $objectivity !== ''
                        ? $objectivity
                        : ($isStandardChecklistMode ? 'BEAUTIFICATION_INSP' : 'SELF_AUDIT'),
                    'insp_svr_no' => $inspSvrNo !== '' ? $inspSvrNo : null,
                    'periode' => $periode !== '' ? $periode : null,
                    'ac_reg' => $acReg,
                    'provider' => $provider,
                    'station' => $station,
                    'inspector' => $inspector,
                    'inspector_id' => $inspectorId !== '' ? $inspectorId : null,
                    'auditee_contact' => $auditeeContact !== '' ? $auditeeContact : null,
                    'checklist_no' => $checklistNo !== ''
                        ? $checklistNo
                        : ($isStandardChecklistMode ? 'LG-CL-CBM-01' : 'GFORM-SELF-AUDIT'),
                    'owner' => $createdBy !== '' ? $createdBy : null,
                    'remarks' => $remarks,
                    'item_responses' => [],
                    'defects_by_item' => [],
                    'defects_by_area' => [],
                ];
            } elseif ($groups[$groupKey]['checklist_no'] === 'LG-CL-CBM-01' && $checklistNo !== '') {
                $groups[$groupKey]['checklist_no'] = $checklistNo;
            }

            $matchedItem = $this->matchMasterChecklistItem(
                $masterChecklist,
                $rawArea,
                $rawChecklistItem,
                $checklistNoRaw
            );
            $areaCode = $matchedItem['category_code'] ?? $this->resolveCategoryCode($rawArea !== '' ? $rawArea : $rawChecklistItem);
            $itemKey = $matchedItem !== null ? "{$matchedItem['category_code']}_{$matchedItem['item_no']}" : null;

            $isClosedStatus = in_array(strtoupper($rawStatus), ['CLOSED', 'CLOSE', 'RESOLVED'], true);
            $isOpenStatus = in_array(strtoupper($rawStatus), ['OPEN', 'FINDING', 'DEFECT', 'UNSAT', 'UNSATISFIED', 'IN PROGRESS'], true);

            if ($isStandardChecklistMode) {
                if (SelfAuditChecklistResponseParser::isSerialized($rawResponse)) {
                    $parsed = SelfAuditChecklistResponseParser::parse($rawResponse);

                    foreach ($parsed['items'] as $parsedKey => $parsedStatus) {
                        if (($groups[$groupKey]['item_responses'][$parsedKey] ?? null) !== 'UN') {
                            $groups[$groupKey]['item_responses'][$parsedKey] = $parsedStatus;
                        }
                    }

                    $defectTotal = count($parsed['defects']);
                    foreach ($parsed['defects'] as $dIdx => $defect) {
                        $desc = $defect['description'] !== ''
                            ? $defect['description']
                            : "Defect in area {$defect['category_code']}";

                        $refNote = $defect['ref'] !== '' ? "Ref: {$defect['ref']}" : '';
                        $entryCorrective = trim($corrective !== '' && $refNote !== ''
                            ? "{$corrective} ({$refNote})"
                            : ($corrective !== '' ? $corrective : $refNote));

                        $entryNoFinding = null;
                        if ($keyIndex !== '') {
                            if ($defectTotal === 1 && strlen($keyIndex) <= 50) {
                                $entryNoFinding = $keyIndex;
                            } elseif ($defectTotal > 1) {
                                $suffix = '-'.($dIdx + 1);
                                $entryNoFinding = substr($keyIndex, 0, 50 - strlen($suffix)).$suffix;
                            }
                        }

                        $groups[$groupKey]['item_responses'][$defect['item_key']] = 'UN';
                        $groups[$groupKey]['defects_by_item'][$defect['item_key']][] = [
                            'defect_description' => $desc,
                            'severity' => $severity,
                            'corrective_action' => $entryCorrective,
                            'part_category' => $partCategory,
                            'no_finding' => $entryNoFinding,
                            'is_closed' => $isClosedStatus,
                        ];
                    }

                    continue;
                }

                $respUpper = strtoupper($rawResponse);
                $isSatResp = in_array($respUpper, ['SAT', 'SATISFIED', 'OK', 'PASS', 'PASSED', 'YES', 'COMPLY'], true);
                $isNaResp = in_array($respUpper, ['N/A', 'NA', 'NOT APPLICABLE'], true);
                $isNpResp = in_array($respUpper, ['NP', 'NOT PERFORMED'], true);
                $isUnResp = in_array($respUpper, ['UN', 'UNSAT', 'UNSATISFIED', 'FAIL', 'FAILED', 'NO', 'DEFECT', 'FINDING', 'OPEN'], true);

                if ($isNaResp) {
                    if ($itemKey !== null && ! isset($groups[$groupKey]['defects_by_item'][$itemKey])) {
                        $groups[$groupKey]['item_responses'][$itemKey] = 'N/A';
                    }

                    continue;
                }

                if ($isNpResp) {
                    if ($itemKey !== null && ! isset($groups[$groupKey]['defects_by_item'][$itemKey])) {
                        $groups[$groupKey]['item_responses'][$itemKey] = 'NP';
                    }

                    continue;
                }

                if ($isSatResp) {
                    if ($itemKey !== null && ! isset($groups[$groupKey]['defects_by_item'][$itemKey])) {
                        $groups[$groupKey]['item_responses'][$itemKey] = 'SAT';
                    }

                    continue;
                }

                $defectDesc = '';
                $hasFreeTextResp = $rawResponse !== '' && ! $this->isEmptyPlaceholder($rawResponse);

                if ($isUnResp) {
                    $defectDesc = $defectCol !== '' && ! $this->isEmptyPlaceholder($defectCol)
                        ? $defectCol
                        : ($remarks !== '' && ! $this->isEmptyPlaceholder($remarks)
                            ? $remarks
                            : ($rawChecklistItem !== '' ? $rawChecklistItem : "Defect in area {$areaCode}"));
                } elseif ($hasFreeTextResp) {
                    $defectDesc = $rawResponse;
                    if ($remarks !== '' && ! $this->isEmptyPlaceholder($remarks) && strcasecmp($remarks, $rawResponse) !== 0) {
                        $defectDesc .= ' - '.$remarks;
                    }
                } elseif ($defectCol !== '' && ! $this->isEmptyPlaceholder($defectCol)) {
                    $defectDesc = $defectCol;
                } elseif ($isOpenStatus && $remarks !== '' && ! $this->isEmptyPlaceholder($remarks)) {
                    $defectDesc = $remarks;
                }

                if ($defectDesc !== '') {
                    $defectEntry = [
                        'defect_description' => $defectDesc,
                        'severity' => $severity,
                        'corrective_action' => $corrective,
                        'part_category' => $partCategory,
                        'no_finding' => ($keyIndex !== '' && strlen($keyIndex) <= 50) ? $keyIndex : null,
                        'is_closed' => $isClosedStatus,
                    ];

                    if ($itemKey !== null) {
                        $groups[$groupKey]['item_responses'][$itemKey] = 'UN';
                        $groups[$groupKey]['defects_by_item'][$itemKey][] = $defectEntry;
                    } else {
                        $groups[$groupKey]['defects_by_area'][$areaCode][] = $defectEntry;
                    }
                }

                continue;
            }

            // Legacy manual / Google Form CSV mode
            if ($defectCol !== '' && ! $this->isEmptyPlaceholder($defectCol)) {
                $groups[$groupKey]['defects_by_area'][$areaCode][] = [
                    'defect_description' => $defectCol,
                    'severity' => $severity,
                    'corrective_action' => $corrective,
                    'part_category' => $partCategory,
                    'no_finding' => ($keyIndex !== '' && strlen($keyIndex) <= 50) ? $keyIndex : null,
                    'is_closed' => $isClosedStatus,
                ];
            }
        }

        if ($groups === []) {
            throw new \RuntimeException('No rows with a valid aircraft registration were found to import.');
        }

        $noRecs = array_values(array_unique(array_filter(array_column($groups, 'no_rec'))));
        $existingNoRecs = $noRecs !== []
            ? SelfAudit::whereIn('no_rec', $noRecs)->pluck('no_rec')->flip()->all()
            : [];

        $auditsCreated = 0;
        $findingsCreated = 0;
        $skippedDuplicates = 0;
        $allCreatedIctIds = [];
        $affectedAircraftRegs = [];

        DB::transaction(function () use (
            $groups,
            $existingNoRecs,
            $masterChecklist,
            &$auditsCreated,
            &$findingsCreated,
            &$skippedDuplicates,
            &$allCreatedIctIds,
            &$affectedAircraftRegs
        ): void {
            foreach ($groups as $group) {
                if ($group['no_rec'] !== '' && isset($existingNoRecs[$group['no_rec']])) {
                    $skippedDuplicates++;

                    continue;
                }

                $evaluatedItems = [];
                $defectsData = [];
                $usedAreaItem = [];

                foreach ($masterChecklist as $m) {
                    $catCode = strtoupper((string) $m['category_code']);
                    $key = "{$catCode}_{$m['item_no']}";
                    $impl = $group['item_responses'][$key] ?? 'SAT';

                    if (! empty($group['defects_by_item'][$key])) {
                        $impl = 'UN';
                        $defectsData[$key] = $group['defects_by_item'][$key];
                        $usedAreaItem[$catCode] = true;
                    } elseif (! isset($usedAreaItem[$catCode]) && ! empty($group['defects_by_area'][$catCode])) {
                        $impl = 'UN';
                        $defectsData[$key] = $group['defects_by_area'][$catCode];
                        $usedAreaItem[$catCode] = true;
                    }

                    $evaluatedItems[] = [
                        'key' => $key,
                        'category_code' => $catCode,
                        'category_name' => $m['category_name'],
                        'item_no' => $m['item_no'],
                        'detail_activity' => $m['detail_activity'],
                        'implementation' => $impl,
                        'remarks' => '',
                    ];
                }

                $headerPayload = [
                    'schedule_type' => $group['division'],
                    'objectivity' => $group['objectivity'],
                    'insp_svr_no' => $group['insp_svr_no'],
                    'plan_date' => $group['plan_date'],
                    'periode' => $group['periode'],
                    'provider' => $group['provider'],
                    'ac_reg' => $group['ac_reg'],
                    'station' => $group['station'],
                    'inspector_name' => $group['inspector'],
                    'inspector_id' => $group['inspector_id'],
                    'auditee_contact' => $group['auditee_contact'],
                    'checklist_no' => $group['checklist_no'],
                    'owner' => $group['owner'],
                    'remarks' => $group['remarks'] ?: 'Imported from Self Audit sheet',
                ];

                if ($group['no_rec'] !== '') {
                    $headerPayload['no_rec'] = $group['no_rec'];
                }

                $audit = $this->selfAuditService->storeAudit($headerPayload, $evaluatedItems, $defectsData, deferPostProcessing: true);

                foreach ($audit->defects as $savedDefect) {
                    if ($savedDefect->ict_finding_id) {
                        $allCreatedIctIds[] = (int) $savedDefect->ict_finding_id;
                    }
                }
                if (! empty($audit->ac_reg)) {
                    $affectedAircraftRegs[strtoupper(trim((string) $audit->ac_reg))] = true;
                }

                $auditsCreated++;
                $findingsCreated += (int) $audit->total_published_findings;
            }
        });

        // Execute ICT matching, QAA overlap scan, and ACSC aircraft recalculation once for the entire batch
        $this->selfAuditService->finalizeBatchImport($allCreatedIctIds, array_keys($affectedAircraftRegs));

        return [
            'audits_created' => $auditsCreated,
            'findings_created' => $findingsCreated,
            'skipped_rows' => $skipped,
            'skipped_duplicates' => $skippedDuplicates,
        ];
    }

    public static function templateCsvContent(): string
    {
        $today = now()->toDateString();
        $nowTs = now()->format('Y-m-d H:i:s');
        $ym = now()->format('ym');

        $lines = [
            self::STANDARD_HEADERS,
            ['1', '20955', 'CBM', 'BEAUTIFICATION_INSP', '', $today, "JT-CBM-CGK-{$ym}01", 'JT', 'PK-LQP', 'CGK', 'E. CABIN AREA', 'Nama Auditor', '240188', '08123456789', 'CGK', 'Nama Pembina', 'LG-CL-CBM-01', 'Ensure Passenger seats for conditions', 'UN', 'Open', 'Seat cover 12A sobek', '', '', $nowTs, 'Nama Auditor', $nowTs, 'Nama Auditor'],
            ['2', '20956', 'PAINTING', 'BEAUTIFICATION_INSP', '', $today, "ID-PAINTING-CGK-{$ym}01", 'ID', 'PK-BKM', 'CGK', 'A. GENERAL EXTERIOR AREA', 'Nama Auditor', '240188', '08123456789', 'CGK', 'Nama Pembina', 'LG-CL-CBM-01', 'Ensure the Aircraft Fuselage Area is clean and satisfied.', 'UN', 'Open', 'Paint peel off di fuselage kiri', '', '', $nowTs, 'Nama Auditor', $nowTs, 'Nama Auditor'],
            ['3', '20957', 'AIEC', 'BEAUTIFICATION_INSP', '', $today, "IU-AIEC-SUB-{$ym}01", 'IU', 'PK-SAW', 'SUB', 'D. LAVATORY AREA', 'Nama Auditor', '241924', '08123456789', 'SUB', 'Nama Pembina', 'LG-CL-CBM-01', 'Ensure the Wastafel is clean and not clog.', 'SAT', 'Closed', '', '', '', $nowTs, 'Nama Auditor', $nowTs, 'Nama Auditor'],
        ];

        $out = '';
        foreach ($lines as $row) {
            $out .= implode(',', array_map(fn (string $v) => '"'.str_replace('"', '""', $v).'"', $row))."\r\n";
        }

        return $out;
    }

    /**
     * Find the header row index within the first 10 rows of a sheet.
     *
     * @param  array<int, mixed>  $rows
     */
    private function findHeaderRowIndex(array $rows): int
    {
        $limit = min(10, count($rows));
        for ($i = 0; $i < $limit; $i++) {
            if (! is_array($rows[$i])) {
                continue;
            }
            $map = $this->mapHeaders($rows[$i]);
            if ($map['ac_reg'] !== null) {
                return $i;
            }
        }

        return 0;
    }

    /**
     * @param  array<int, mixed>  $headers
     * @return array<string, int|null>
     */
    private function mapHeaders(array $headers): array
    {
        $map = [
            'no' => null,
            'no_rec' => null,
            'division' => null,
            'objectivity' => null,
            'insp_svr_no' => null,
            'date' => null,
            'periode' => null,
            'provider' => null,
            'ac_reg' => null,
            'station' => null,
            'area' => null,
            'inspector' => null,
            'inspector_id' => null,
            'auditee_contact' => null,
            'korhub' => null,
            'pembina' => null,
            'checklist_no' => null,
            'checklist_item' => null,
            'checklist_response' => null,
            'status' => null,
            'remarks' => null,
            'attachment' => null,
            'key_index' => null,
            'created_date' => null,
            'created_by' => null,
            'update_time' => null,
            'update_user' => null,
            // Legacy GForm optional fields
            'defect' => null,
            'part_category' => null,
            'severity' => null,
            'corrective' => null,
        ];

        // Pass 1: Exact matches for the standard 27-column header format (prevents regex collisions)
        foreach ($headers as $idx => $raw) {
            $h = $this->normalizeHeader($raw);
            if ($h === '') {
                continue;
            }

            $exactKey = match ($h) {
                'no' => 'no',
                'no rec', 'norec' => 'no_rec',
                'schedule type' => 'division',
                'objectivity' => 'objectivity',
                'insp svr no', 'inspsvrno' => 'insp_svr_no',
                'plan date' => 'date',
                'periode', 'period' => 'periode',
                'provider' => 'provider',
                'ac', 'ac reg', 'a c reg' => 'ac_reg',
                'station' => 'station',
                'group name' => 'area',
                'inspector name' => 'inspector',
                'inspector id', 'auditor id' => 'inspector_id',
                'auditee contact' => 'auditee_contact',
                'korhub' => 'korhub',
                'pembina' => 'pembina',
                'check list no', 'checklist no' => 'checklist_no',
                'check list respons', 'check list response', 'checklist respons', 'checklist response' => 'checklist_response',
                'check list', 'checklist' => 'checklist_item',
                'status' => 'status',
                'remarks', 'remark' => 'remarks',
                'attachment', 'lampiran', 'photo' => 'attachment',
                'key index' => 'key_index',
                'created date' => 'created_date',
                'created by' => 'created_by',
                'update time' => 'update_time',
                'update user' => 'update_user',
                default => null,
            };

            if ($exactKey !== null && $map[$exactKey] === null) {
                $map[$exactKey] = (int) $idx;
            }
        }

        // Pass 2: Fuzzy matches for legacy Google Form / manual sheets
        $claimed = array_flip(array_filter($map, fn (?int $v): bool => $v !== null));

        foreach ($headers as $idx => $raw) {
            if (isset($claimed[(int) $idx])) {
                continue;
            }

            $h = $this->normalizeHeader($raw);
            if ($h === '') {
                continue;
            }

            if ($map['date'] === null && preg_match('/^(tanggal|date|plan date|timestamp|tgl|audit date)/', $h)) {
                $map['date'] = (int) $idx;
            } elseif ($map['division'] === null && preg_match('/(divisi|division|unit|schedule type|tim|team)/', $h)) {
                $map['division'] = (int) $idx;
            } elseif ($map['ac_reg'] === null && preg_match('/^(reg|registrasi|ac reg|a c reg|aircraft|pk)/', $h)) {
                $map['ac_reg'] = (int) $idx;
            } elseif ($map['provider'] === null && preg_match('/(aoc|maskapai|airline|provider|operator)/', $h)) {
                $map['provider'] = (int) $idx;
            } elseif ($map['station'] === null && preg_match('/^(sta|station|base|bandara)/', $h)) {
                $map['station'] = (int) $idx;
            } elseif ($map['inspector'] === null && preg_match('/(inspector|auditor|pic|nama|teknisi|pelapor)/', $h)) {
                $map['inspector'] = (int) $idx;
            } elseif ($map['area'] === null && preg_match('/^(area|kategori|category|zona|zone|group name)/', $h)) {
                $map['area'] = (int) $idx;
            } elseif ($map['defect'] === null && preg_match('/(defect|finding|temuan|deskripsi|description|masalah|kerusakan)/', $h)) {
                $map['defect'] = (int) $idx;
            } elseif ($map['part_category'] === null && preg_match('/(part|komponen|component|item)/', $h)) {
                $map['part_category'] = (int) $idx;
            } elseif ($map['severity'] === null && preg_match('/(severity|prioritas|level|tingkat)/', $h)) {
                $map['severity'] = (int) $idx;
            } elseif ($map['corrective'] === null && preg_match('/(corrective|action|tindakan|perbaikan|follow up)/', $h)) {
                $map['corrective'] = (int) $idx;
            } elseif ($map['remarks'] === null && preg_match('/(remark|catatan|note|keterangan)/', $h)) {
                $map['remarks'] = (int) $idx;
            }
        }

        return $map;
    }

    private function normalizeHeader(mixed $raw): string
    {
        $h = strtolower(trim((string) $raw));
        $h = preg_replace('/[^a-z0-9]+/', ' ', $h) ?? $h;

        return trim($h);
    }

    /**
     * @param  array<int, array{category_code: string, category_name: string, item_no: int, detail_activity: string}>  $masterChecklist
     * @return array{category_code: string, category_name: string, item_no: int, detail_activity: string}|null
     */
    private function matchMasterChecklistItem(
        array $masterChecklist,
        string $rawArea,
        string $rawChecklistItem,
        string $checklistNoRaw
    ): ?array {
        $catCode = $rawArea !== '' ? $this->resolveCategoryCode($rawArea) : null;
        $needle = strtolower(trim((string) preg_replace('/\s+/', ' ', $rawChecklistItem)));

        if ($needle !== '') {
            // Prefer match inside the resolved category first
            foreach ($masterChecklist as $m) {
                if ($catCode !== null && strtoupper($m['category_code']) !== $catCode) {
                    continue;
                }
                $activity = strtolower(trim((string) preg_replace('/\s+/', ' ', $m['detail_activity'])));
                if ($activity !== '' && (str_contains($activity, $needle) || str_contains($needle, $activity))) {
                    return $m;
                }
            }

            // Fallback match across all categories
            foreach ($masterChecklist as $m) {
                $activity = strtolower(trim((string) preg_replace('/\s+/', ' ', $m['detail_activity'])));
                if ($activity !== '' && (str_contains($activity, $needle) || str_contains($needle, $activity))) {
                    return $m;
                }
            }
        }

        if ($checklistNoRaw !== '' && ctype_digit($checklistNoRaw)) {
            $itemNo = (int) $checklistNoRaw;
            foreach ($masterChecklist as $m) {
                if (($catCode === null || strtoupper($m['category_code']) === $catCode) && (int) $m['item_no'] === $itemNo) {
                    return $m;
                }
            }
        }

        return null;
    }

    private function resolveDivision(string $rawDivision, string $defaultDivision): string
    {
        $u = strtoupper(trim($rawDivision));
        if ($u === '') {
            return $this->planService->normalizeDivision($defaultDivision);
        }

        if (
            in_array($u, SelfAuditPlan::DIVISIONS, true)
            || str_contains($u, 'PAINT')
            || str_contains($u, 'AIEC')
            || str_contains($u, 'CLEAN')
            || str_contains($u, 'PRODUCT')
            || str_contains($u, 'CBM')
        ) {
            return $this->planService->normalizeDivision($u);
        }

        return $this->planService->normalizeDivision($defaultDivision);
    }

    private function isEmptyPlaceholder(string $value): bool
    {
        return in_array(strtoupper(trim($value)), self::EMPTY_PLACEHOLDERS, true);
    }

    /**
     * @param  array<int, mixed>  $row
     */
    private function cell(array $row, ?int $index): string
    {
        if ($index === null || ! array_key_exists($index, $row) || $row[$index] === null) {
            return '';
        }

        $val = $row[$index];
        if (is_float($val) && floor($val) === $val) {
            return (string) (int) $val;
        }

        return trim((string) $val);
    }

    private function parseDate(string $value): string
    {
        if ($value === '') {
            return now()->toDateString();
        }

        if (is_numeric($value) && (float) $value > 25000 && (float) $value < 70000) {
            try {
                return Carbon::instance(ExcelDate::excelToDateTimeObject((float) $value))->toDateString();
            } catch (\Throwable) {
                return now()->toDateString();
            }
        }

        try {
            return Carbon::parse($value)->toDateString();
        } catch (\Throwable) {
            return now()->toDateString();
        }
    }

    private function resolveCategoryCode(string $area): string
    {
        $u = strtoupper(trim($area));
        if ($u === '') {
            return 'E';
        }
        if (preg_match('/^([A-E])\b/', $u, $m)) {
            return $m[1];
        }
        if (str_contains($u, 'EXTERIOR') || str_contains($u, 'FUSELAGE') || str_contains($u, 'PAINT')) {
            return 'A';
        }
        if (str_contains($u, 'COCKPIT')) {
            return 'B';
        }
        if (str_contains($u, 'GALLEY')) {
            return 'C';
        }
        if (str_contains($u, 'LAVATORY') || str_contains($u, 'TOILET')) {
            return 'D';
        }

        return 'E';
    }

    private function normalizeSeverity(string $severity): string
    {
        $u = strtoupper(trim($severity));
        if (str_contains($u, 'CRIT')) {
            return 'Critical';
        }
        if (str_contains($u, 'MAJ')) {
            return 'Major';
        }

        return 'Minor';
    }

    private function maskapaiToAoc(string $value): string
    {
        $u = strtoupper(trim($value));
        if (in_array($u, ['JT', 'ID', 'IU', 'IW', 'SL', 'OD'], true)) {
            return $u;
        }
        if (str_contains($u, 'BATIK')) {
            return 'ID';
        }
        if (str_contains($u, 'SUPER')) {
            return 'IU';
        }
        if (str_contains($u, 'WINGS')) {
            return 'IW';
        }
        if (str_contains($u, 'THAI')) {
            return 'SL';
        }
        if (str_contains($u, 'MALAYSIA') || str_contains($u, 'MALINDO')) {
            return 'OD';
        }

        return 'JT';
    }
}

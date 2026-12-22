<?php

namespace App\Services\Dja;

use App\Models\Aircraft;
use App\Models\DjaDescriptionFilter;
use App\Models\DjaFilterIgnore;
use App\Models\DjaSyncReview;
use App\Models\DmiLog;
use App\Models\NsrdiLog;
use App\Models\SheetSyncLog;
use App\Models\WoLog;
use App\Services\GoogleSheetsReader;
use App\Services\Leader\LeaderReportParser;
use App\Services\Leader\UnplannedSheetWriter;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

/**
 * Reads the planner workbook's Unplanned tabs (WO / DMI / NSRDI) into the logs, so unplanned work typed into the
 * Google Sheet appears in the web app. Read-only on the sheet.
 *
 * Rules: a document is one record. New documents are created as unplanned (no dja_id); an existing record only gets
 * blanks filled and is closed when the sheet says Closed, so edits made in the web are never overwritten. A document
 * that also exists as a planned (DJA) job is not duplicated; differing statuses are written to the sync log.
 */
class UnplannedSheetPuller
{
    private const MODEL = ['WO' => WoLog::class, 'DMI' => DmiLog::class, 'NSRDI' => NsrdiLog::class];

    private const NUMBER_COLUMN = ['WO' => 'wo_number', 'DMI' => 'dmi_number', 'NSRDI' => 'nsrdi_number'];

    /** extra headers (not known by the writer) per field */
    private const EXTRA = [
        'pn_required' => ['PN REQUIRED', 'PN'],
        'remarks' => ['REMARK', 'REMARKS', 'REMARKS FOR 1. RESOLUTION DMI 2. PROGRESS TS AOG OR RESOLUTION AOG'],
        'dmi_category' => ['DMI CAT', 'DMI CATEGORY', 'CAT FOR DMI / TS FOR AOG', 'CAT FOR DMI/TS FOR AOG'],
        'status_wo' => ['STATUS WO'],
        'part_number' => ['PART NUMBER'],
        'part_description' => ['PART DESCRIPTION'],
        'task_card' => ['TASK CARD'],
        'task_card_description' => ['TASK CARD DESCRIPTION'],
        'plan_date' => ['PLAN DATE'],
        'due_date' => ['DUE DATE', 'DUE DATE WO', 'DUE DATE DMI'],
        'report_date' => ['REPORT DATE'],
        'defer_type' => ['DEFER TYPE', 'DEFER'],
        'wo_number' => ['WO'],
        'picklist_number' => ['PICKLIST NUMBER', 'PN PICKLIST (NO. PICKLIST)', 'PN PICKLIST'],
        'site' => ['SITE'],
        'class_wo' => ['CLASS WO'],
        'materials' => ['MATERIALS'],
        'tools' => ['TOOLS'],
        'planner' => ['PLANNER'],
        'ppc_onduty' => ['PPC ONDUTY'],
    ];

    public function __construct(private ?GoogleSheetsReader $reader = null, private ?UnplannedSheetWriter $writer = null)
    {
        $this->reader ??= app(GoogleSheetsReader::class);
        $this->writer ??= new UnplannedSheetWriter($this->reader);
    }

    /**
     * @param  array<int, string>|null  $onlyTypes  optional filter e.g. ['NSRDI']
     * @return array{created: int, updated: int, skipped: int, conflicts: int}
     */
    public function pull(string $spreadsheetId, ?array $onlyTypes = null): array
    {
        $stats = ['created' => 0, 'updated' => 0, 'skipped' => 0, 'conflicts' => 0];
        if (! $this->reader->isReady()) {
            return $stats;
        }

        $titles = $this->reader->tabTitles($spreadsheetId);
        foreach (UnplannedSheetWriter::TABS as $type => $names) {
            if ($onlyTypes !== null && ! in_array($type, $onlyTypes, true)) {
                continue;
            }
            // the reader matches tab names loosely; only a tab really named Unplanned/Unplaned may be read here
            $tab = collect($this->reader->resolveTabs($names, $titles))->first(fn ($t) => str_contains(strtoupper((string) $t), 'UNPLAN'));
            if (! $tab) {
                continue;
            }
            try {
                $this->pullTab($spreadsheetId, $tab, $type, $stats);
            } catch (\Throwable $e) {
                Log::warning("Unplanned pull {$type} gagal: ".$e->getMessage());
                SheetSyncLog::note('pull', 'failed', strtolower($type), null, mb_substr($e->getMessage(), 0, 300));
            }
        }

        return $stats;
    }

    /**
     * Ingest rows from an Unplanned worksheet array (used by both Google Sheets sync and Excel DJA import).
     *
     * @param  array<int, array<int, mixed>>  $values
     * @return array{created: int, updated: int, skipped: int, conflicts: int, processed: int, review: int, rejected: int}
     */
    public function ingestSheetRows(
        string $type,
        array $values,
        ?string $fallbackDate = null,
        string $importSource = 'unplanned',
        bool $applyCbmFilter = false,
        ?string $spreadsheetId = null,
        ?string $sheetName = null
    ): array {
        $stats = ['created' => 0, 'updated' => 0, 'skipped' => 0, 'conflicts' => 0, 'processed' => 0, 'review' => 0, 'rejected' => 0];
        if (! isset(self::MODEL[$type]) || $values === []) {
            return $stats;
        }

        $known = array_merge($this->writer->knownHeaders(), ...array_values(self::EXTRA));
        $header = $this->reader->locateHeader($values, $known, 2, 20);
        if (! $header) {
            return $stats;
        }

        $preHeaderDate = $this->detectPreHeaderDate($values, (int) $header['index']);
        $authoritativeDate = $preHeaderDate ?? $fallbackDate;

        $headerRow = $values[$header['index']] ?? [];
        $cols = $this->writer->columns($header['map'], $type, $headerRow);
        if (! isset($cols['doc_no'])) {
            return $stats;
        }

        $byClean = [];
        foreach ($header['map'] as $name => $index) {
            $cleaned = $this->cleanHeaderName((string) $name);
            if ($cleaned !== '' && ! isset($byClean[$cleaned])) {
                $byClean[$cleaned] = $index;
            }
        }

        foreach (self::EXTRA as $field => $aliases) {
            foreach ($aliases as $alias) {
                $cleanedAlias = $this->cleanHeaderName($alias);
                if ($cleanedAlias !== '' && isset($byClean[$cleanedAlias])) {
                    $cols[$field] = $byClean[$cleanedAlias];
                    break;
                }
            }
        }

        $dataRows = [];
        foreach ($values as $rowIdx => $sheetRow) {
            if ($rowIdx > $header['index']) {
                $dataRows[] = $sheetRow;
            }
        }

        $filtersByKind = ['wo' => [], 'dmi' => []];
        $decisions = [];
        $ignoredHashes = [];
        if ($applyCbmFilter && in_array($type, ['WO', 'DMI'], true)) {
            if (Schema::hasTable('dja_description_filters')) {
                $filters = DjaDescriptionFilter::query()
                    ->where('is_active', true)
                    ->get(['kind', 'normalized_key']);

                foreach ($filters as $filter) {
                    $fKind = strtolower(trim((string) $filter->kind));
                    $normKey = (string) $filter->normalized_key;
                    if ($normKey !== '' && isset($filtersByKind[$fKind])) {
                        $filtersByKind[$fKind][$normKey] = true;
                    }
                }
            }

            if (Schema::hasTable('dja_sync_reviews')) {
                $decisions = DjaSyncReview::whereNotNull('decision')->pluck('decision', 'row_key')->all();
            }

            if (Schema::hasTable('dja_filter_ignores')) {
                $ignoredHashes = DjaFilterIgnore::query()->pluck('content_hash', 'row_key')->all();
            }
        }

        $model = self::MODEL[$type];
        $numberCol = self::NUMBER_COLUMN[$type];
        $kind = strtolower($type);
        $tabName = $sheetName ?: match ($type) {
            'WO' => 'Unplanned WO',
            'DMI' => 'Unplaned DMI',
            default => 'Unplaned NSRD',
        };

        $seen = [];
        foreach ($dataRows as $sheetRow) {
            $get = fn (string $f) => isset($cols[$f]) ? $this->clean($sheetRow[$cols[$f]] ?? null) : null;
            $getRaw = fn (string $f) => isset($cols[$f]) ? ($sheetRow[$cols[$f]] ?? null) : null;
            $doc = LeaderReportParser::normalizeDocNo($get('doc_no'));
            if ($doc === null || isset($seen[$doc])) {
                continue; // blank helper row, or the same document twice in the tab: one record only
            }
            $seen[$doc] = true;

            $data = [
                'date' => $this->date($getRaw('date')),
                'plan_date' => $this->date($getRaw('plan_date')),
                'due_date' => $this->date($getRaw('due_date')),
                'report_date' => $this->date($getRaw('report_date')),
                'wg' => $get('wg'),
                'reg' => $get('reg'),
                'station' => $get('station') ?? $get('plan_station'),
                'plan_station' => $get('plan_station'),
                'operator' => $get('operator'),
                'type' => $get('type'),
                'description' => $get('description'),
                'task_card' => $get('task_card'),
                'task_card_description' => $get('task_card_description'),
                'ata' => $get('ata'),
                'category' => $get('category'),
                'man_power' => $get('man_power'),
                'man_hour' => $get('man_hour'),
                'close_date' => $this->date($getRaw('close_date')),
                'status' => ($get('status') !== null) ? DjaRowMapper::normalizeStatus($get('status'), $get('close_date')) : 'Closed',
                'reason_open' => $get('reason_open'),
                'code_open' => $get('code_open'),
                'pn_required' => $get('pn_required'),
                'remarks' => $get('remarks'),
                'dmi_category' => $get('dmi_category'),
                'defer_type' => $get('defer_type'),
                'status_wo' => $get('status_wo'),
                'wo_number' => LeaderReportParser::normalizeDocNo($get('wo_number')),
                'picklist_number' => $get('picklist_number'),
                'part_number' => $get('part_number'),
                'part_description' => $get('part_description'),
                'site' => $get('site'),
                'class_wo' => $get('class_wo'),
                'materials' => $get('materials'),
                'tools' => $get('tools'),
                'planner' => $get('planner'),
                'ppc_onduty' => $get('ppc_onduty'),
                'fallback_date' => $fallbackDate,
                'authoritative_date' => $authoritativeDate,
                'import_source' => $importSource,
                'spreadsheet_id' => $spreadsheetId,
            ];
            if ($data['reg'] === null && $data['description'] === null) {
                continue;
            }

            $stats['processed']++;

            if (! $applyCbmFilter) {
                $this->store($type, $doc, $data, $stats);

                continue;
            }

            // Existing records (Planned or previously imported Unplanned) are never re-parked into review
            if ($model::whereRaw("UPPER(TRIM({$numberCol})) = ?", [$doc])->exists()) {
                $this->store($type, $doc, $data, $stats);

                continue;
            }

            if ($type === 'NSRDI') {
                if (strtoupper(trim((string) ($data['category'] ?? ''))) !== 'CBM') {
                    $stats['rejected']++;

                    continue;
                }

                $this->store($type, $doc, $data, $stats);

                continue;
            }

            // WO / DMI Unplanned Excel import: filter through Quick Filter / Decisions / ClassificationMemory / Review Queue
            $opDate = $authoritativeDate ?? $data['close_date'] ?? $data['plan_date'] ?? $data['date'] ?? $data['report_date'] ?? DjaPersister::activeDate();
            $sta = $data['station'] ? strtoupper($data['station']) : null;
            $plan = $data['plan_station'] ? strtoupper($data['plan_station']) : null;
            $reg = $data['reg'] ?: '-';
            $mapped = [
                'is_unplanned' => true,
                'kind' => $kind,
                'tab' => $tabName,
                'task_id' => $doc,
                'ac_reg' => $reg,
                'description' => $data['description'],
                'task_card' => $data['task_card'],
                'task_card_description' => $data['task_card_description'],
                'classify_text' => trim((string) $data['description'].' '.($data['task_card_description'] !== $data['description'] ? (string) $data['task_card_description'] : '')),
                'ata' => $data['ata'],
                'category' => $data['category'],
                'date' => $opDate,
                'plan_date' => $opDate,
                'station' => $sta ?: $plan,
                'log' => [
                    'date' => $opDate,
                    'plan_date' => $opDate,
                    'aircraft_registration' => $reg,
                    'task_card' => $data['task_card'],
                    'task_card_description' => $data['task_card_description'],
                    'plan_station' => $plan,
                    'act_station' => $sta ?: $plan,
                ],
                'unplanned_type' => $type,
                'unplanned_data' => $data,
            ];

            $key = DjaSyncReview::keyFor($tabName, $doc, $reg, $data['description']);
            $decision = $decisions[$key] ?? null;

            if ($decision === 'accepted') {
                $this->store($type, $doc, $data, $stats);
                DjaSyncReview::where('row_key', $key)->whereNull('decision')->delete();
                if (isset($ignoredHashes[$key]) && Schema::hasTable('dja_filter_ignores')) {
                    DjaFilterIgnore::where('row_key', $key)->delete();
                }

                continue;
            }

            if ($decision === 'rejected') {
                $stats['rejected']++;
                DjaSyncReview::where('row_key', $key)->update(['last_seen_at' => now()]);

                continue;
            }

            if ($this->matchesQuickFilter($kind, $mapped, $filtersByKind)) {
                $this->store($type, $doc, $data, $stats);
                DjaSyncReview::where('row_key', $key)->whereNull('decision')->delete();
                if (isset($ignoredHashes[$key]) && Schema::hasTable('dja_filter_ignores')) {
                    DjaFilterIgnore::where('row_key', $key)->delete();
                }

                continue;
            }

            $contentHash = DjaFilterIgnore::contentHashFor($mapped);
            if (isset($ignoredHashes[$key]) && $ignoredHashes[$key] === $contentHash) {
                $stats['skipped']++;

                continue;
            }

            $memory = Schema::hasTable('classification_memories')
                ? app(ClassificationMemory::class)->lookup($kind, $data['task_card'], $mapped['classify_text'] ?: $data['description'])
                : null;

            if ($memory && ($memory['category'] ?? null) === ClassificationMemory::CBM) {
                $this->store($type, $doc, $data, $stats);

                continue;
            }

            if ($memory && ($memory['category'] ?? null) === ClassificationMemory::LINE) {
                $this->parkReview($key, $mapped, [
                    'action' => DjaClassifier::REJECT,
                    'rule' => 'memory.line',
                    'reason' => 'Unplanned — task serupa sebelumnya diputuskan line maintenance.',
                ], $spreadsheetId);
                $stats['rejected']++;

                continue;
            }

            $this->parkReview($key, $mapped, [
                'action' => DjaClassifier::REVIEW,
                'rule' => 'unplanned.unfiltered',
                'reason' => 'Unplanned — deskripsi belum masuk daftar Quick Filter CBM.',
            ], $spreadsheetId);
            $stats['review']++;
        }

        return $stats;
    }

    /**
     * Store an Unplanned WO/DMI row accepted from the Quick Filter or Review Queue without creating a Planned DJA.
     *
     * @param  array<string, mixed>  $mapped
     * @return array{task_id: string, result: 'created'|'updated'|'unchanged'}
     */
    public function storeMappedUnplanned(array $mapped, ?string $targetDate = null): array
    {
        $type = strtoupper(trim((string) ($mapped['unplanned_type'] ?? ($mapped['kind'] ?? 'WO'))));
        $doc = LeaderReportParser::normalizeDocNo($mapped['task_id'] ?? null) ?? '';
        $data = (array) ($mapped['unplanned_data'] ?? []);
        $data['authoritative_date'] = $data['authoritative_date'] ?? ($mapped['date'] ?? $targetDate);

        $stats = ['created' => 0, 'updated' => 0, 'skipped' => 0, 'conflicts' => 0];
        if ($doc !== '' && isset(self::MODEL[$type])) {
            $this->store($type, $doc, $data, $stats);
        }

        return [
            'task_id' => $doc,
            'result' => $stats['created'] > 0 ? 'created' : ($stats['updated'] > 0 ? 'updated' : 'unchanged'),
        ];
    }

    private function pullTab(string $spreadsheetId, string $tab, string $type, array &$stats): void
    {
        $values = $this->reader->values($spreadsheetId, $tab);
        $res = $this->ingestSheetRows($type, $values, null, 'unplanned', false);
        $stats['created'] += $res['created'];
        $stats['updated'] += $res['updated'];
        $stats['skipped'] += $res['skipped'];
        $stats['conflicts'] += $res['conflicts'];
    }

    private function store(string $type, string $doc, array $d, array &$stats): void
    {
        $model = self::MODEL[$type];
        $col = self::NUMBER_COLUMN[$type];
        $existing = $model::whereRaw("UPPER(TRIM({$col})) = ?", [$doc])->orderByDesc('id')->get();

        if ($existing->isNotEmpty()) {
            $log = $existing->first();
            if ($existing->count() > 1) {
                $statuses = $existing->pluck('status')->unique();
                if ($statuses->count() > 1) {
                    $stats['conflicts']++;
                    SheetSyncLog::note('pull', 'conflict', strtolower($type), $doc, 'Dokumen sama muncul lebih dari satu kali dengan status berbeda: '.$statuses->implode(' / '));
                }
            }
            if ($log->dja_id) {
                // planned job with the same number: never duplicate it; flag when the sheets disagree
                if ($d['status'] === 'Closed' && strtolower((string) $log->status) !== 'closed') {
                    $stats['conflicts']++;
                    SheetSyncLog::note('pull', 'conflict', strtolower($type), $doc, 'Ada di DJA (Open) dan di Unplanned (Closed).');
                }
                $stats['skipped']++;

                return;
            }
            if ($log->is_submitted) {
                $stats['skipped']++;

                return;
            }
            $this->fillBlanks($log, $type, $d);
            if ($d['status'] === 'Closed' && strtolower((string) $log->status) !== 'closed') {
                $log->status = 'Closed';
            }
            $changed = $log->isDirty();
            $log->save();
            $changed ? $stats['updated']++ : $stats['skipped']++;

            return;
        }

        $model::create($this->attributes($type, $doc, $d));
        $stats['created']++;
    }

    private function fillBlanks($log, string $type, array $d): void
    {
        foreach ($this->attributes($type, '', $d) as $k => $v) {
            if ($k === 'status' || $v === null || $v === '' || $k === self::NUMBER_COLUMN[$type]) {
                continue;
            }
            if ($log->{$k} === null || $log->{$k} === '') {
                $log->{$k} = $v;
            }
        }
    }

    private function attributes(string $type, string $doc, array $d): array
    {
        $wg = $d['wg'] ?: ($d['reg'] ? Aircraft::where('registration', $d['reg'])->value('wg') : null);
        $sta = $d['station'] ? strtoupper($d['station']) : null;
        $plan = $d['plan_station'] ? strtoupper($d['plan_station']) : null;
        if (! empty($d['authoritative_date'])) {
            $date = $d['authoritative_date'];
            $refreshDate = $d['date'] ?? $date;
            $planDate = $date;
            $closeDate = $date;
        } else {
            $date = $d['close_date'] ?? $d['plan_date'] ?? $d['date'] ?? $d['fallback_date'] ?? $d['report_date'] ?? DjaPersister::activeDate();
            $refreshDate = $d['date'] ?? $date;
            $planDate = $d['plan_date'] ?? $date;
            $closeDate = $d['close_date'] ?? $date;
        }
        $importSource = (string) ($d['import_source'] ?? 'unplanned');
        $spreadsheetId = (string) ($d['spreadsheet_id'] ?? '');
        $isExcel = str_starts_with($spreadsheetId, 'excel:');
        $mh = is_numeric($d['man_hour']) ? (float) $d['man_hour'] : null;
        $mp = is_numeric($d['man_power']) ? (int) $d['man_power'] : null;

        return match ($type) {
            'WO' => [
                'date' => $date, 'refresh_date' => $refreshDate, 'plan_date' => $planDate, 'due_date_wo' => $d['due_date'] ?? null,
                'work_group' => $wg, 'aircraft_registration' => $d['reg'] ?: '-', 'wo_number' => $doc,
                'wo_category' => $d['category'], 'description' => $d['description'],
                'task_card' => $d['task_card'] ?? null, 'task_card_description' => $d['task_card_description'] ?? null,
                'pn_picklist' => $d['picklist_number'] ?? null, 'site' => $d['site'] ?? null,
                'class_wo' => $d['class_wo'] ?? null, 'materials' => $d['materials'] ?? null,
                'tools' => $d['tools'] ?? null, 'planner' => $d['planner'] ?? null, 'ppc_onduty' => $d['ppc_onduty'] ?? null,
                'operator' => $d['operator'], 'type' => $d['type'], 'plan_station' => $plan, 'act_station' => $sta ?: $plan,
                'status' => $d['status'], 'man_hour' => $mh, 'man_power' => $mp, 'ata' => $d['ata'],
                'close_date' => $closeDate, 'reason_open' => $d['reason_open'], 'code_open' => $d['code_open'],
                'hold_reason_category' => $d['code_open'], 'hold_remarks' => $d['reason_open'] ?: $d['remarks'],
                'import_source' => $isExcel ? 'excel_unplanned' : $importSource,
            ],
            'DMI' => [
                'date' => $date, 'refresh_date' => $refreshDate, 'plan_date' => $planDate, 'due_date_dmi' => $d['due_date'] ?? null,
                'work_group' => $wg, 'aircraft_registration' => $d['reg'] ?: '-', 'dmi_number' => $doc,
                'wo_number' => $d['wo_number'] ?? null, 'picklist_number' => $d['picklist_number'] ?? null,
                'description' => $d['description'], 'pn_required' => $d['pn_required'], 'dmi_category' => $d['dmi_category'],
                'defer_type' => $d['defer_type'] ?? null, 'category' => $d['category'], 'plan_station' => $plan,
                'act_station' => $sta ?: $plan, 'status' => $d['status'], 'status_wo' => $d['status_wo'],
                'remarks' => $d['remarks'], 'aoc' => $d['operator'], 'type' => $d['type'],
                'ata' => $d['ata'], 'close_date' => $closeDate, 'man_hour' => $mh, 'man_power' => $mp,
                'hold_reason_category' => $d['code_open'], 'hold_remarks' => $d['reason_open'] ?: $d['remarks'],
                'import_source' => $isExcel ? 'excel_unplanned' : $importSource,
            ],
            'NSRDI' => [
                'refresh_date' => $refreshDate, 'plan_date' => $planDate, 'report_date' => $d['report_date'] ?? $date,
                'due_date' => $d['due_date'] ?? null, 'defer' => $d['defer_type'] ?? null,
                'work_group' => $wg, 'aircraft_registration' => $d['reg'] ?: '-', 'nsrdi_number' => $doc,
                'description' => $d['description'], 'category' => $d['category'],
                'part_number' => $d['part_number'], 'part_description' => $d['part_description'],
                'aoc' => $d['operator'], 'type' => $d['type'], 'plan_station' => $plan, 'act_station' => $sta ?: $plan,
                'remarks' => $d['remarks'], 'status' => $d['status'], 'close_date' => $closeDate,
                'man_hour' => $mh, 'man_power' => $mp, 'import_source' => $importSource,
                'external_row_id' => $isExcel ? $spreadsheetId : null,
                'code_open' => $d['code_open'], 'reason_open' => $d['reason_open'],
                'hold_reason_category' => $d['code_open'], 'hold_remarks' => $d['reason_open'] ?: $d['remarks'],
            ],
        };
    }

    private function date(mixed $v): ?string
    {
        if ($v === null || $v === '') {
            return null;
        }
        if (is_numeric($v)) {
            $num = (float) $v;
            if ($num >= 25000 && $num <= 70000) {
                try {
                    return Carbon::instance(ExcelDate::excelToDateTimeObject($num))->toDateString();
                } catch (\Throwable) {
                }
            }
        }
        $str = trim((string) $v);
        if ($str === '' || $str === '-') {
            return null;
        }
        $d = GoogleSheetsReader::parseDate($str);
        if ($d) {
            return $d;
        }
        foreach (['d-M-y', 'd-M-Y', 'j-M-y', 'd/M/Y'] as $f) {
            try {
                $c = Carbon::createFromFormat('!'.$f, $str);
                if ($c) {
                    return $c->format('Y-m-d');
                }
            } catch (\Throwable) {
            }
        }

        return null;
    }

    /**
     * @param  array<int, array<int, mixed>>  $values
     */
    private function detectPreHeaderDate(array $values, int $beforeIndex): ?string
    {
        foreach ($values as $idx => $row) {
            if ($idx >= $beforeIndex || ! is_array($row)) {
                continue;
            }
            foreach ($row as $cell) {
                $parsed = $this->date($cell);
                if ($parsed !== null) {
                    return $parsed;
                }
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $mapped
     * @param  array<string, array<string, true>>  $filtersByKind
     */
    private function matchesQuickFilter(string $kind, array $mapped, array $filtersByKind): bool
    {
        $normKind = strtolower(trim($kind));
        if (! in_array($normKind, ['wo', 'dmi'], true) || empty($filtersByKind[$normKind])) {
            return false;
        }

        $candidates = [];
        if ($normKind === 'wo') {
            $candidates[] = DjaDescriptionFilter::normalizeKey($mapped['task_card'] ?? null);
            $candidates[] = DjaDescriptionFilter::normalizeKey($mapped['task_card_description'] ?? null);
        }
        $candidates[] = DjaDescriptionFilter::normalizeKey($mapped['description'] ?? null);

        foreach ($candidates as $candidate) {
            if ($candidate !== '' && isset($filtersByKind[$normKind][$candidate])) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<string, mixed>  $mapped
     * @param  array{action: string, rule: string, reason: string}  $verdict
     */
    private function parkReview(string $key, array $mapped, array $verdict, ?string $spreadsheetId): void
    {
        if (! Schema::hasTable('dja_sync_reviews')) {
            return;
        }

        $review = DjaSyncReview::firstOrNew(['row_key' => $key]);
        if (! $review->exists) {
            $review->first_seen_at = now();
        }

        $review->fill([
            'spreadsheet_id' => $spreadsheetId,
            'tab' => $mapped['tab'],
            'kind' => $mapped['kind'],
            'task_id' => $mapped['task_id'],
            'aircraft_registration' => $mapped['ac_reg'],
            'description' => $mapped['description'],
            'ata' => $mapped['ata'],
            'category' => $mapped['category'],
            'bucket' => $verdict['action'],
            'rule' => $verdict['rule'],
            'reason' => $verdict['reason'],
            'payload' => $mapped,
            'last_seen_at' => now(),
        ])->save();
    }

    private function cleanHeaderName(string $name): string
    {
        return (string) preg_replace('/[^A-Z0-9]+/', '', strtoupper($name));
    }

    private function clean(mixed $v): ?string
    {
        $v = trim((string) $v);

        return $v === '' || $v === '-' || in_array(strtoupper($v), ['NIL', 'N/A', 'NA'], true) ? null : $v;
    }
}

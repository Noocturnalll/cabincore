<?php

namespace App\Services\Acsc;

use App\Models\AcscDefect;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Classifies ACSC defect findings into the 24 standardized Apps Script item categories
 * and builds A/C Finding and Item Findings analytics datasets.
 */
class AcscFindingAnalyticsService
{
    /**
     * Exact 24 standardized item categories from Apps Script Index.html.
     *
     * @var array<int, string>
     */
    public const ITEM_PARTS = [
        'PPO & MARKING',
        'DIRTY',
        'PASSANGER SEAT AREA',
        'PLACARD EXTERIOR',
        'PLACARD INTERIOR -VALIDITY STAMP',
        'CARPET-FLOOR',
        'LAVATORY',
        'FA AREA',
        'ROLLER BLIND - SUN VISOR - WINDOW SHADE',
        'LAMP/ BULB/LIGHT',
        'CURTAIN',
        'TRAY TABLE',
        'SEAT CAPT-FO',
        'GALLEY',
        'SIDE WALL -CEILLING',
        'DOOR AREA',
        'DOCUMENT/DOCUMENT COVER',
        'COVER - LENS',
        'COCKPIT AREA',
        'WINDOW SHUTTER PASSANGER',
        'OHSC/HEADRACK AREA',
        'CARD /SEAT POCKET',
        'DEMO KIT',
        'OTHER',
    ];

    /**
     * AOC code => standard AOC name map matching the Item Findings matrix.
     *
     * @var array<string, string>
     */
    public const AOC_CODES = [
        'JT' => 'LION AIR',
        'ID' => 'BATIK AIR',
        'IU' => 'SUPER AIR JET',
        'IW' => 'WINGS AIR',
    ];

    /**
     * Exact 22 classification rules ported from Apps Script Code.gs (ITEM_RULES).
     *
     * @var array<int, array{0: string, 1: string}>
     */
    public const ITEM_RULES = [
        ['PPO & MARKING', '/\bPPO\b|PHOTO ?LUMIN|MARKING|MARKER|PATH ?MARK|EXIT ?SIGN/'],
        ['PLACARD', '/PLACARD|DECAL|STICKER|VALIDITY|STAMP|LABEL|LABLE/'],
        ['DIRTY', '/DIRT|KOTOR|NODA|STAIN|DEBU|DUST|CLEAN|BERSIH|GREASE|STICKY|LENGKET|REMAH|CRUMB|SAMPAH|TRASH|JAMUR|MOLD|MOULD|\bBAU\b|SMELL|ODOU?R/'],
        ['DEMO KIT', '/DEMO/'],
        ['DOCUMENT/DOCUMENT COVER', '/DOCUMENT|DOKUMEN|LOGBOOK|\bDOC\b ?COVER|MANUAL|FOLDER/'],
        ['CARD /SEAT POCKET', '/SAFETY ?CARD|\bCARD\b|POCKET|POUCH|KANTONG/'],
        ['TRAY TABLE', '/TRAY|MEAL ?TABLE|\bTABLE\b|MEJA/'],
        ['CURTAIN', '/CURTAIN|TIRAI|GORDEN/'],
        ['ROLLER BLIND - SUN VISOR - WINDOW SHADE', '/ROLLER|BLIND|SUN ?VISOR|SUN ?SHADE|WINDOW ?SHADE|SHADE/'],
        ['COVER - LENS', '/LENS|(LIGHT|LAMP|LAMPU) ?COVER|COVER ?(LIGHT|LAMP|LAMPU)/'],
        ['LAMP/ BULB/LIGHT', '/LAMP|BULB|LIGHT|\bLED\b|LAMPU/'],
        ['WINDOW SHUTTER PASSANGER', '/SHUTTER|WINDOW|JENDELA/'],
        ['SEAT CAPT-FO', '/(CAPT|CAPTAIN|F\/O|\bFO\b|PILOT|OBSERVER|\bOBS\b)[\s\S]*(SEAT|KURSI)|(SEAT|KURSI)[\s\S]*(CAPT|CAPTAIN|F\/O|\bFO\b|PILOT|OBSERVER|\bOBS\b)|@COCKPIT[\s\S]*(SEAT|COVER|CUSHION|HARNESS)|(SEAT|COVER|CUSHION|HARNESS)[\s\S]*@COCKPIT/'],
        ['LAVATORY', '/\bLAV|LAVATOR|TOILET|WASH ?BASIN|FAUCET|MIRROR|TISSUE|FLUSH|\bWC\b|@LAVATORIES/'],
        ['GALLEY', '/GALLEY|OVEN|COFFEE|BOILER|TROLLEY|DRAWER|@GALLEYS/'],
        ['DOOR AREA', '/DOOR|PINTU|RED ?STRAP|GIRT|RUBBER ?SEAL|@DOORS/'],
        ['FA AREA', '/ATTENDANT|\bFA\b|JUMP ?SEAT|\bFAP\b|CREW/'],
        ['PASSANGER SEAT AREA', '/SEAT|KURSI|ARM ?REST|ARM ?CAP|HEAD ?REST|CUSHION|RECLIN|LEG ?REST|FOOT ?REST|DIAPHRAGM|FAIRING|CONSOLE/'],
        ['CARPET-FLOOR', '/CARPET|KARPET|FLOOR|LANTAI|TRACK ?COVER|\bMAT\b/'],
        ['OHSC/HEADRACK AREA', '/OHSC|HEAD ?RACK|HAT ?RACK|OVERHEAD|LUGGAGE|STOWAGE|\bBIN\b/'],
        ['SIDE WALL -CEILLING', '/SIDE ?WALL|CEIL|PSU|DADO|PANEL|\bWALL\b/'],
        ['COCKPIT AREA', '/COCKPIT|FLIGHT ?DECK|PEDESTAL|@COCKPIT/'],
    ];

    public function __construct(
        protected AcscDefectPhotoService $photoService,
        protected AcscSummaryService $summaryService
    ) {}

    /**
     * Classify a defect finding into one of the standardized ITEM_PARTS categories.
     */
    public function classifyItem(string $area, ?string $description): string
    {
        $areaUpper = strtoupper(trim($area));
        $text = strtoupper((string) ($description ?? '')).' @'.$areaUpper;

        foreach (self::ITEM_RULES as [$label, $pattern]) {
            if (preg_match($pattern, $text) === 1) {
                if ($label === 'PLACARD') {
                    return $areaUpper === 'EXTERIOR'
                        ? 'PLACARD EXTERIOR'
                        : 'PLACARD INTERIOR -VALIDITY STAMP';
                }

                return $label;
            }
        }

        return 'OTHER';
    }

    /**
     * Resolve AOC short code (JT/ID/IU/IW) from AOC name.
     */
    public function aocCode(?string $aoc): string
    {
        $normalized = $this->summaryService->normalizeAoc($aoc);
        if ($normalized === null) {
            return '';
        }

        $found = array_search($normalized, self::AOC_CODES, true);

        return $found !== false ? (string) $found : '';
    }

    /**
     * Load all ACSC defect findings with parent inspection metadata, optionally scoped by station.
     *
     * @param  array<int, string>|null  $allowedStations
     * @return array<int, array<string, mixed>>
     */
    public function getFindings(?array $allowedStations = null): array
    {
        $query = AcscDefect::query()
            ->with(['inspection:id,ac_reg,operator,aoc,type,sta_sector,date,surveyor,created_at'])
            ->whereHas('inspection', function ($q) use ($allowedStations): void {
                if ($allowedStations !== null) {
                    $upper = array_values(array_filter(array_map(
                        static fn (string $s): string => strtoupper(trim($s)),
                        $allowedStations
                    )));
                    if ($upper === []) {
                        $q->whereRaw('1 = 0');
                    } else {
                        $q->whereIn(DB::raw('UPPER(sta_sector)'), $upper);
                    }
                }
            });

        $rows = $query->get()->map(function (AcscDefect $defect): array {
            $insp = $defect->inspection;
            $area = strtoupper(trim((string) ($defect->area ?? '')));
            $aoc = $this->summaryService->normalizeAoc($insp?->aoc)
                ?? $this->summaryService->normalizeAoc($insp?->operator)
                ?? strtoupper(trim((string) ($insp?->aoc ?? '')));

            $photos = [];
            foreach ($defect->photos ?? [] as $photo) {
                if (! is_array($photo)) {
                    continue;
                }
                $id = (string) ($photo['id'] ?? '');
                if ($id !== '' && $this->photoService->hasPrintCopy($id)) {
                    $photos[] = [
                        'id' => $id,
                        'url' => route('modules.inspection.acsc.photo', $id),
                        'drive_url' => ! empty($photo['drive_id'])
                            ? 'https://drive.google.com/file/d/'.rawurlencode((string) $photo['drive_id']).'/view'
                            : null,
                    ];

                    continue;
                }

                $driveId = ! empty($photo['drive_id'])
                    ? (string) $photo['drive_id']
                    : (! Str::isUuid($id) && preg_match('/^[A-Za-z0-9_-]{10,}$/', $id) ? $id : '');

                if ($driveId !== '') {
                    $photos[] = [
                        'id' => $driveId,
                        'url' => 'https://drive.google.com/thumbnail?id='.rawurlencode($driveId).'&sz=w1200',
                        'drive_url' => 'https://drive.google.com/file/d/'.rawurlencode($driveId).'/view',
                    ];
                }
            }

            $status = AcscDefectStatusResolver::normalizeStatus($defect->status);

            return [
                'defect_id' => $defect->id,
                'inspection_id' => $defect->inspection_id,
                'date' => $insp?->date ? $insp->date->toDateString() : '',
                'created_at' => $insp?->created_at ? $insp->created_at->timezone('Asia/Jakarta')->format('d-M-y H:i') : '',
                'ac_reg' => (string) ($insp?->ac_reg ?? ''),
                'aoc' => $aoc,
                'aoc_code' => $this->aocCode($aoc),
                'surveyor' => trim((string) ($insp?->surveyor ?? '')),
                'area' => $area,
                'doc_type' => (string) ($defect->doc_type ?? 'CML'),
                'no_doc' => (string) ($defect->no_doc ?? ''),
                'description' => (string) ($defect->description ?? ''),
                'status' => $status,
                'closed_at' => $defect->closed_at ? $defect->closed_at->format('d M Y') : '',
                'photos' => $photos,
                'item_category' => $this->classifyItem($area, $defect->description),
            ];
        })->all();

        usort($rows, static function (array $a, array $b): int {
            $cmpDate = strcmp((string) $b['date'], (string) $a['date']);

            return $cmpDate !== 0 ? $cmpDate : ((int) $b['defect_id'] <=> (int) $a['defect_id']);
        });

        return $rows;
    }

    /**
     * Build A/C Finding sub-tab summary, area cards, and filtered rows.
     *
     * @param  array<int, array<string, mixed>>  $allFindings
     * @return array{summary: array<string, int>, area_boxes: array<int, array<string, mixed>>, items: array<int, array<string, mixed>>}
     */
    public function buildAcFindingData(
        array $allFindings,
        string $aoc = '',
        string $area = '',
        string $status = '',
        string $search = ''
    ): array {
        $aocFilter = strtoupper(trim($aoc));
        $areaFilter = strtoupper(trim($area));
        $statusFilter = trim($status) !== '' ? AcscDefectStatusResolver::normalizeStatus($status) : '';
        $q = strtoupper(trim($search));

        $base = array_values(array_filter($allFindings, static function (array $f) use ($aocFilter): bool {
            return $aocFilter === '' || strtoupper((string) $f['aoc']) === $aocFilter;
        }));

        $summary = $this->computeSummary($base);

        $byStatus = array_values(array_filter($base, static function (array $f) use ($statusFilter): bool {
            return $statusFilter === '' || $f['status'] === $statusFilter;
        }));

        $areaOrder = ['COCKPIT', 'CABIN', 'LAVATORIES', 'GALLEYS', 'DOORS', 'OTHERS', 'EXTERIOR'];
        foreach ($byStatus as $f) {
            if ($f['area'] !== '' && ! in_array($f['area'], $areaOrder, true)) {
                $areaOrder[] = $f['area'];
            }
        }

        $areaBoxes = [$this->makeAreaBox('TOTAL FINDING', '', $byStatus, true)];
        foreach ($areaOrder as $aName) {
            $subset = array_filter($byStatus, static fn (array $f): bool => $f['area'] === $aName);
            $areaBoxes[] = $this->makeAreaBox($aName, $aName, $subset, false);
        }

        $items = array_values(array_filter($byStatus, static function (array $f) use ($areaFilter, $q): bool {
            if ($areaFilter !== '' && $f['area'] !== $areaFilter) {
                return false;
            }
            if ($q === '') {
                return true;
            }
            $haystack = strtoupper(implode(' ', [
                $f['ac_reg'],
                $f['no_doc'],
                $f['description'],
                $f['area'],
                $f['surveyor'],
                $f['doc_type'],
            ]));

            return str_contains($haystack, $q);
        }));

        return [
            'summary' => $summary,
            'area_boxes' => $areaBoxes,
            'items' => $items,
        ];
    }

    /**
     * Build Item Findings sub-tab summary, 24-category boxes, AOC pivot matrix, and filtered rows.
     *
     * @param  array<int, array<string, mixed>>  $allFindings
     * @return array<string, mixed>
     */
    public function buildItemFindingData(
        array $allFindings,
        string $dateFrom = '',
        string $dateTo = '',
        string $aoc = '',
        string $status = '',
        string $surveyor = '',
        string $selectedCategory = '',
        string $search = ''
    ): array {
        $aocFilter = strtoupper(trim($aoc));
        $statusFilter = trim($status) !== '' ? AcscDefectStatusResolver::normalizeStatus($status) : '';
        $surveyorFilter = trim($surveyor);
        $catFilter = trim($selectedCategory);
        $q = strtoupper(trim($search));

        $surveyorSet = [];
        foreach ($allFindings as $f) {
            if ($f['surveyor'] !== '') {
                $surveyorSet[$f['surveyor']] = true;
            }
        }
        $surveyors = array_keys($surveyorSet);
        sort($surveyors);

        $inPeriod = array_values(array_filter($allFindings, static function (array $f) use ($aocFilter, $dateFrom, $dateTo, $surveyorFilter): bool {
            if ($f['aoc_code'] === '') {
                return false;
            }
            if ($aocFilter !== '' && strtoupper((string) $f['aoc']) !== $aocFilter) {
                return false;
            }
            if ($dateFrom !== '' && $f['date'] < $dateFrom) {
                return false;
            }
            if ($dateTo !== '' && $f['date'] > $dateTo) {
                return false;
            }
            if ($surveyorFilter !== '' && strcasecmp((string) $f['surveyor'], $surveyorFilter) !== 0) {
                return false;
            }

            return true;
        }));

        $summary = $this->computeSummary($inPeriod);

        $filteredByStatus = array_values(array_filter($inPeriod, static function (array $f) use ($statusFilter): bool {
            return $statusFilter === '' || $f['status'] === $statusFilter;
        }));

        $catStats = [];
        $colTotals = ['JT' => 0, 'ID' => 0, 'IU' => 0, 'IW' => 0];
        $rowOrder = self::ITEM_PARTS;

        foreach ($filteredByStatus as $f) {
            $cat = (string) ($f['item_category'] ?: 'OTHER');
            if (! in_array($cat, $rowOrder, true)) {
                $rowOrder[] = $cat;
            }
            if (! isset($catStats[$cat])) {
                $catStats[$cat] = ['name' => $cat, 'JT' => 0, 'ID' => 0, 'IU' => 0, 'IW' => 0, 'total' => 0, 'open' => 0, 'closed' => 0];
            }
            $code = (string) $f['aoc_code'];
            if (isset($catStats[$cat][$code])) {
                $catStats[$cat][$code]++;
                $colTotals[$code]++;
            }
            $catStats[$cat]['total']++;
            if ($f['status'] === AcscDefect::STATUS_CLOSED) {
                $catStats[$cat]['closed']++;
            } else {
                $catStats[$cat]['open']++;
            }
        }

        usort($rowOrder, static function (string $a, string $b) use ($catStats): int {
            $ta = $catStats[$a]['total'] ?? 0;
            $tb = $catStats[$b]['total'] ?? 0;

            return $tb <=> $ta;
        });

        $rank = array_flip($rowOrder);
        $matrix = [];
        $categoryBoxes = [];
        $totalOpen = 0;
        $totalClosed = 0;

        foreach ($rowOrder as $catName) {
            $row = $catStats[$catName] ?? ['name' => $catName, 'JT' => 0, 'ID' => 0, 'IU' => 0, 'IW' => 0, 'total' => 0, 'open' => 0, 'closed' => 0];
            $matrix[] = $row;
            if ($row['total'] > 0 || $catFilter === $catName) {
                $categoryBoxes[] = $row;
            }
            $totalOpen += $row['open'];
            $totalClosed += $row['closed'];
        }

        $items = array_values(array_filter($filteredByStatus, static function (array $f) use ($catFilter, $q): bool {
            if ($catFilter !== '' && $f['item_category'] !== $catFilter) {
                return false;
            }
            if ($q === '') {
                return true;
            }
            $haystack = strtoupper(implode(' ', [
                $f['ac_reg'],
                $f['no_doc'],
                $f['description'],
                $f['item_category'],
                $f['surveyor'],
            ]));

            return str_contains($haystack, $q);
        }));

        usort($items, static function (array $a, array $b) use ($rank): int {
            $ra = $rank[$a['item_category']] ?? 999;
            $rb = $rank[$b['item_category']] ?? 999;
            if ($ra !== $rb) {
                return $ra <=> $rb;
            }

            return strcmp((string) $b['date'], (string) $a['date']);
        });

        return [
            'summary' => $summary,
            'surveyors' => $surveyors,
            'category_boxes' => $categoryBoxes,
            'matrix' => $matrix,
            'col_totals' => $colTotals,
            'grand_total' => array_sum($colTotals),
            'total_open' => $totalOpen,
            'total_closed' => $totalClosed,
            'items' => $items,
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @return array{total: int, open: int, closed: int, closed_pct: int}
     */
    private function computeSummary(array $rows): array
    {
        $total = count($rows);
        $closed = 0;
        foreach ($rows as $r) {
            if (($r['status'] ?? '') === AcscDefect::STATUS_CLOSED) {
                $closed++;
            }
        }
        $open = $total - $closed;

        return [
            'total' => $total,
            'open' => $open,
            'closed' => $closed,
            'closed_pct' => $total > 0 ? (int) round(($closed / $total) * 100) : 0,
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @return array{label: string, key: string, count: int, cml: int, nsrdi: int, additional: int, is_total: bool}
     */
    private function makeAreaBox(string $label, string $key, array $rows, bool $isTotal): array
    {
        $cml = 0;
        $nsrdi = 0;
        $additional = 0;

        foreach ($rows as $r) {
            $dt = strtoupper(trim((string) ($r['doc_type'] ?? '')));
            if ($dt === 'CML') {
                $cml++;
            } elseif ($dt === 'NSRDI') {
                $nsrdi++;
            } else {
                $additional++;
            }
        }

        return [
            'label' => $label,
            'key' => $key,
            'count' => count($rows),
            'cml' => $cml,
            'nsrdi' => $nsrdi,
            'additional' => $additional,
            'is_total' => $isTotal,
        ];
    }
}

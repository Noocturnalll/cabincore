<?php

declare(strict_types=1);

namespace App\Services\Inspection;

use App\Models\IctFinding;
use App\Models\SelfAuditDefect;
use App\Support\AircraftLiverySchema;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;

class SelfAuditFindingSummaryService
{
    /**
     * 24 official Cluster DE DESCRIPTION PART categories in standard presentation order.
     *
     * @var array<int, string>
     */
    public const PART_CATEGORIES = [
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

    /** @var array<int, string> */
    public const AOC_COLUMNS = ['JT', 'ID', 'IU', 'IW', 'OD', 'SL'];

    /**
     * Classify a finding's defect description (and optional area/scope) into one of the 24 Cluster DE PART_CATEGORIES.
     */
    public function classifyDescriptionPart(?string $description, ?string $areaOrScope = null, ?string $explicitCategory = null): string
    {
        $explicit = trim((string) $explicitCategory);
        if ($explicit !== '') {
            foreach (self::PART_CATEGORIES as $validPart) {
                if (strcasecmp($explicit, $validPart) === 0) {
                    return $validPart;
                }
            }
        }

        $desc = strtoupper(trim((string) $description));
        $area = strtoupper(trim((string) $areaOrScope));
        $text = trim($desc.' '.$area);

        if ($text === '') {
            return 'OTHER';
        }

        // 1. DEMO KIT
        if ($this->hasAny($text, ['DEMO KIT', 'SAFETY DEMO', 'DEMO BELT', 'DEMO VEST', 'DEMO MASK'])) {
            return 'DEMO KIT';
        }

        // 2. CARD /SEAT POCKET
        if ($this->hasAny($text, ['SAFETY CARD', 'BRIEFING CARD', 'SEAT POCKET', 'LITERATURE POCKET'])) {
            return 'CARD /SEAT POCKET';
        }

        // 3. WINDOW SHUTTER PASSANGER
        if (
            $this->hasAny($text, ['WINDOW SHUTTER', 'SHUTTER PASS', 'CABIN WINDOW SHADE', 'SHADE WINDOW'])
            || ($this->hasAny($text, ['WINDOW BLIND']) && ! str_contains($text, 'COCKPIT'))
        ) {
            return 'WINDOW SHUTTER PASSANGER';
        }

        // 4. ROLLER BLIND - SUN VISOR - WINDOW SHADE
        if ($this->hasAny($text, ['ROLLER BLIND', 'SUN VISOR', 'SUNVISOR', 'SUN SHADE', 'WINDOW SHADE'])) {
            return 'ROLLER BLIND - SUN VISOR - WINDOW SHADE';
        }

        // 5. OHSC/HEADRACK AREA
        if ($this->hasAny($text, ['OHSC', 'HEADRACK', 'HATRACK', 'OVERHEAD BIN', 'STOWAGE BIN', 'BAGGAGE COMPARTMENT', 'BIN DOOR', 'BIN LATCH'])) {
            return 'OHSC/HEADRACK AREA';
        }

        // 6. DOCUMENT/DOCUMENT COVER
        if ($this->hasAny($text, ['DOCUMENT COVER', 'DOC COVER', 'LOGBOOK COVER', 'MANUAL COVER', 'QRH', 'DOCUMENT'])) {
            return 'DOCUMENT/DOCUMENT COVER';
        }

        // 7. PLACARD EXTERIOR
        $hasPlacardOrStencil = $this->hasAny($text, ['PLACARD', 'STENCIL']);
        $hasExteriorContext = $this->hasAny($text, ['EXTERIOR', 'FUSELAGE', 'A. GENERAL EXTERIOR', 'NLG', 'MLG', 'CARGO DOOR', 'EXTERNAL', 'CUT HERE']);
        if ($hasPlacardOrStencil && $hasExteriorContext) {
            return 'PLACARD EXTERIOR';
        }

        // 8. PLACARD INTERIOR -VALIDITY STAMP
        if (
            $this->hasAny($text, ['VALIDITY STAMP', 'PLACARD', 'SIGNAGE', 'NO SMOKING SIGN', 'EXIT SIGN', 'WEIGHT LIMITATION', 'STOWAGE PROVISION'])
            || (str_contains($text, 'MARKING') && $this->hasAny($text, ['INTERIOR', 'VALIDITY', 'CABIN', 'GALLEY', 'LAV']))
        ) {
            return 'PLACARD INTERIOR -VALIDITY STAMP';
        }

        // 9. PPO & MARKING
        if ($this->hasAny($text, ['PPO', 'PEEL OFF', 'PAINT', 'LIVERY', 'MARKING', 'EROSION', 'FADED PAINT', 'CHIPPING'])) {
            return 'PPO & MARKING';
        }

        // 10. CARPET-FLOOR
        if (
            $this->hasAny($text, ['CARPET', 'KARPET', 'FLOOR', 'LANTAI', 'AISLE RUNNER', 'SEAT TRACK COVER'])
            || (bool) preg_match('/\b(NTF|MAT)\b/', $desc)
        ) {
            return 'CARPET-FLOOR';
        }

        // 11. TRAY TABLE
        if ($this->hasAny($text, ['TRAY TABLE', 'MEAL TABLE', 'IN-ARM TABLE', 'SLIDING TABLE', 'TABLE LATCH'])) {
            return 'TRAY TABLE';
        }

        // 12. CURTAIN
        if ($this->hasAny($text, ['CURTAIN', 'TIRAI', 'DIVIDER CURTAIN', 'GALLEY CURTAIN'])) {
            return 'CURTAIN';
        }

        // 13. COVER - LENS
        if ($this->hasAny($text, ['LENS COVER', 'COVER LENS', 'LIGHT LENS', 'PSU LENS', 'READING LIGHT COVER', 'SIGN LENS'])) {
            return 'COVER - LENS';
        }

        // 14. LAMP/ BULB/LIGHT
        if ($this->hasAny($text, ['LAMP', 'BULB', 'LIGHT', 'ILLUMINAT', 'BALLAST', 'TUBE LAMP']) || (bool) preg_match('/\bLED\b/', $desc)) {
            return 'LAMP/ BULB/LIGHT';
        }

        // 15. SEAT CAPT-FO
        if (
            $this->hasAny($text, ['CAPT', 'PILOT', 'F/O', 'FIRST OFFICER', 'OBSERVER', 'COCKPIT'])
            && $this->hasAny($desc, ['SEAT', 'HARNESS', 'ARMREST', 'BELT'])
        ) {
            return 'SEAT CAPT-FO';
        }

        // 16. FA AREA
        if ($this->hasAny($text, ['FA SEAT', 'ATTENDANT SEAT', 'JUMPSEAT', 'JUMP SEAT', 'FA AREA', 'CABIN ATTENDANT', 'CREW SEAT', 'INTERPHONE', 'PA HANDSET'])) {
            return 'FA AREA';
        }

        // 17. PASSANGER SEAT AREA
        if (
            $this->hasAny($text, ['PASSENGER SEAT', 'PASSANGER SEAT', 'PAX SEAT', 'SEAT COVER', 'SEAT CUSHION', 'ARMREST', 'RECLINE', 'HYDROLOCK', 'SEAT BELT', 'LIFE VEST POUCH', 'SEAT ROW'])
            || (bool) preg_match('/\b(?:SEAT|ROW)\s*\d{1,2}[A-K]?\b/', $desc)
        ) {
            return 'PASSANGER SEAT AREA';
        }

        // 18. SIDE WALL -CEILLING
        if ($this->hasAny($text, ['SIDEWALL', 'SIDE WALL', 'CEILING', 'CEILLING', 'DADO PANEL', 'PSU PANEL', 'COVE LIGHT PANEL', 'DECORATIVE PANEL'])) {
            return 'SIDE WALL -CEILLING';
        }

        // 19. DOOR AREA
        if ($this->hasAny($text, ['DOOR', 'PINTU', 'GIRT BAR', 'VIEWER', 'ASSIST HANDLE', 'GUST LOCK', 'ESCAPE SLIDE'])) {
            return 'DOOR AREA';
        }

        // 20. LAVATORY
        if (
            $this->hasAny($text, ['LAVATORY', 'TOILET', 'WASTAFEL', 'FAUCET', 'FLUSH', 'FLAPPER', 'MIRROR', 'SOAP', 'TRASH CHUTE'])
            || (bool) preg_match('/\bLAV\b/', $text)
            || (str_contains($text, 'ASHTRAY') && $this->hasAny($text, ['LAV', 'TOILET']))
        ) {
            return 'LAVATORY';
        }

        // 21. GALLEY
        if ($this->hasAny($text, ['GALLEY', 'TROLLEY', 'CART', 'OVEN', 'BOILER', 'COFFEE MAKER', 'LATCH GALLEY', 'WORK TABLE', 'CONTAINER'])) {
            return 'GALLEY';
        }

        // 22. COCKPIT AREA
        if ($this->hasAny($text, ['COCKPIT', 'FLIGHT DECK', 'GLARESHIELD', 'WINDSHIELD'])) {
            return 'COCKPIT AREA';
        }

        // 23. DIRTY
        if ($this->hasAny($text, ['DIRTY', 'KOTOR', 'STAIN', 'DUST', 'SMELL', 'ODOR', 'CLEAN', 'DEBRIS', 'GUM', 'TRASH'])) {
            return 'DIRTY';
        }

        return 'OTHER';
    }

    /**
     * Build the Cluster DE Summary Matrix (24 Description Parts × 6 AOCs) plus normalized drill-down items.
     *
     * @return array{
     *     year: int,
     *     month: int,
     *     week: int,
     *     date_from: string,
     *     date_to: string,
     *     period_label: string,
     *     source: string,
     *     station: string,
     *     sort_by: string,
     *     aocs: array<int, string>,
     *     rows: array<int, array{part: string, counts: array<string, int>, total: int}>,
     *     col_totals: array<string, int>,
     *     grand_total: int,
     *     source_counts: array{self_audit: int, pi: int, total: int},
     *     items: array<int, array<string, mixed>>
     * }
     */
    public function buildSummary(
        int $year,
        int $month,
        int $week = 0,
        string $source = 'all',
        string $station = '',
        string $sortBy = 'total_desc',
    ): array {
        $year = max(2020, min(2100, $year));
        $month = max(1, min(12, $month));
        $week = max(0, min(5, $week));
        $source = in_array($source, ['all', 'self_audit', 'pi'], true) ? $source : 'all';
        $stationFilter = strtoupper(trim($station));
        $sortBy = in_array($sortBy, ['total_desc', 'standard'], true) ? $sortBy : 'total_desc';

        [$startDate, $endDate, $periodLabel] = $this->resolvePeriodBounds($year, $month, $week);

        $items = $this->collectFindings($startDate, $endDate, $source, $stationFilter);

        $matrix = [];
        foreach (self::PART_CATEGORIES as $orderIdx => $partName) {
            $matrix[$partName] = [
                'part' => $partName,
                'order' => $orderIdx,
                'counts' => array_fill_keys(self::AOC_COLUMNS, 0),
                'total' => 0,
            ];
        }

        $colTotals = array_fill_keys(self::AOC_COLUMNS, 0);
        $grandTotal = 0;

        foreach ($items as $item) {
            $part = $item['part'];
            $aoc = $item['aoc'];

            if (! isset($matrix[$part])) {
                $part = 'OTHER';
            }
            if (! in_array($aoc, self::AOC_COLUMNS, true)) {
                continue;
            }

            $matrix[$part]['counts'][$aoc]++;
            $matrix[$part]['total']++;
            $colTotals[$aoc]++;
            $grandTotal++;
        }

        $rows = array_values($matrix);
        if ($sortBy === 'total_desc') {
            usort($rows, function (array $a, array $b): int {
                // Keep OTHER at bottom unless only total_desc; in Cluster DE slide OTHER sits at bottom
                if ($a['part'] === 'OTHER' && $b['part'] !== 'OTHER') {
                    return 1;
                }
                if ($b['part'] === 'OTHER' && $a['part'] !== 'OTHER') {
                    return -1;
                }

                $cmp = $b['total'] <=> $a['total'];

                return $cmp !== 0 ? $cmp : ($a['order'] <=> $b['order']);
            });
        }

        $rows = array_map(fn (array $r): array => [
            'part' => $r['part'],
            'counts' => $r['counts'],
            'total' => $r['total'],
        ], $rows);

        $selfAuditCount = count(array_filter($items, fn (array $i): bool => $i['source_key'] === 'self_audit'));
        $piCount = count(array_filter($items, fn (array $i): bool => $i['source_key'] === 'pi'));

        return [
            'year' => $year,
            'month' => $month,
            'week' => $week,
            'date_from' => $startDate->toDateString(),
            'date_to' => $endDate->toDateString(),
            'period_label' => $periodLabel,
            'source' => $source,
            'station' => $stationFilter,
            'sort_by' => $sortBy,
            'aocs' => self::AOC_COLUMNS,
            'rows' => $rows,
            'col_totals' => $colTotals,
            'grand_total' => $grandTotal,
            'source_counts' => [
                'self_audit' => $selfAuditCount,
                'pi' => $piCount,
                'total' => count($items),
            ],
            'items' => $items,
        ];
    }

    /**
     * Collect normalized finding rows from Self Audit Defects and/or ICT PI Findings without double-counting.
     *
     * @return array<int, array<string, mixed>>
     */
    private function collectFindings(Carbon $startDate, Carbon $endDate, string $source, string $stationFilter): array
    {
        $items = [];
        $seenIctIds = [];
        $seenFindingNos = [];
        $fromStr = $startDate->toDateString();
        $toStr = $endDate->toDateString();

        if (in_array($source, ['all', 'self_audit'], true) && Schema::hasTable('self_audit_defects') && Schema::hasTable('self_audits')) {
            $hasAuditType = Schema::hasColumn('self_audits', 'audit_type');
            $defects = SelfAuditDefect::query()
                ->with(['selfAudit', 'ictFinding'])
                ->whereHas('selfAudit', function ($q) use ($fromStr, $toStr, $stationFilter, $hasAuditType): void {
                    $q->whereDate('plan_date', '>=', $fromStr)
                        ->whereDate('plan_date', '<=', $toStr);
                    if ($hasAuditType) {
                        $q->where(fn ($sub) => $sub->whereNull('audit_type')->orWhere('audit_type', '!=', \App\Models\SelfAudit::TYPE_ROOM));
                    }
                    if ($stationFilter !== '') {
                        $q->whereRaw('UPPER(TRIM(station)) = ?', [$stationFilter]);
                    }
                })
                ->orderByDesc('id')
                ->get();

            foreach ($defects as $def) {
                $audit = $def->selfAudit;
                if (! $audit) {
                    continue;
                }

                $ict = $def->ictFinding;
                if ($def->ict_finding_id) {
                    $seenIctIds[(int) $def->ict_finding_id] = true;
                }
                $noFinding = trim((string) $def->no_finding);
                if ($noFinding !== '') {
                    $seenFindingNos[strtoupper($noFinding)] = true;
                }

                $areaOrScope = (string) ($ict?->scope ?: ($ict?->area_dept ?: ('Area '.$def->category_code)));
                $part = $this->classifyDescriptionPart(
                    $def->defect_description,
                    $areaOrScope,
                    $def->part_category ?: $ict?->part_category
                );
                $aoc = $this->normalizeAoc($audit->provider, $audit->ac_reg);
                $dateStr = $audit->plan_date ? Carbon::parse($audit->plan_date)->toDateString() : $fromStr;

                $items[] = [
                    'source_key' => 'self_audit',
                    'source_label' => 'Self Audit Form',
                    'part' => $part,
                    'aoc' => $aoc,
                    'date' => $dateStr,
                    'no_finding' => $noFinding !== '' ? $noFinding : ('SA-DEF-'.$def->id),
                    'ac_reg' => strtoupper(trim((string) ($audit->ac_reg ?? '-'))),
                    'station' => strtoupper(trim((string) ($audit->station ?? '-'))),
                    'description' => trim((string) ($def->defect_description ?? '')),
                    'status' => $def->is_closed ? 'Closed' : ($def->status ?: 'Open'),
                    'inspector' => trim((string) ($audit->inspector_name ?? '-')),
                    'no_doc' => (string) ($ict?->no_doc ?? ''),
                ];
            }
        }

        if (Schema::hasTable('ict_findings')) {
            $categories = match ($source) {
                'pi' => ['PI'],
                'self_audit' => ['SELF_AUDIT'],
                default => ['PI', 'SELF_AUDIT'],
            };

            $ictRows = IctFinding::query()
                ->whereIn('category', $categories)
                ->where(function ($q): void {
                    $q->whereNull('provider')->orWhere('provider', '!=', 'ROOM');
                })
                ->where(function ($q): void {
                    $q->whereNull('doc_source')->orWhere('doc_source', '!=', 'Room Self Audit');
                })
                ->where(function ($q) use ($fromStr, $toStr): void {
                    $q->where(function ($sub) use ($fromStr, $toStr): void {
                        $sub->whereNotNull('perform_date')
                            ->whereDate('perform_date', '>=', $fromStr)
                            ->whereDate('perform_date', '<=', $toStr);
                    })->orWhere(function ($sub) use ($fromStr, $toStr): void {
                        $sub->whereNull('perform_date')
                            ->whereNotNull('date')
                            ->whereDate('date', '>=', $fromStr)
                            ->whereDate('date', '<=', $toStr);
                    });
                })
                ->when($stationFilter !== '', fn ($q) => $q->whereRaw('UPPER(TRIM(station)) = ?', [$stationFilter]))
                ->orderByDesc('id')
                ->get();

            foreach ($ictRows as $row) {
                if (isset($seenIctIds[(int) $row->id])) {
                    continue;
                }

                $noFinding = trim((string) ($row->no_finding ?: ($row->nomor ?: '')));
                if ($noFinding !== '' && isset($seenFindingNos[strtoupper($noFinding)])) {
                    continue;
                }
                if ($noFinding !== '') {
                    $seenFindingNos[strtoupper($noFinding)] = true;
                }

                $part = $this->classifyDescriptionPart(
                    $row->defect_description,
                    $row->scope ?: $row->area_dept,
                    $row->part_category
                );
                $aoc = $this->normalizeAoc($row->provider ?: $row->operator, $row->aircraft_registration);
                $effDate = $row->perform_date ?: ($row->date ? Carbon::parse($row->date) : $startDate);

                $items[] = [
                    'source_key' => $row->category === 'PI' ? 'pi' : 'self_audit',
                    'source_label' => $row->category === 'PI' ? 'ICT PI Import' : 'Self Audit Form',
                    'part' => $part,
                    'aoc' => $aoc,
                    'date' => $effDate->toDateString(),
                    'no_finding' => $noFinding !== '' ? $noFinding : ('ICT-'.$row->id),
                    'ac_reg' => strtoupper(trim((string) ($row->aircraft_registration ?? '-'))),
                    'station' => strtoupper(trim((string) ($row->station ?? '-'))),
                    'description' => trim((string) ($row->defect_description ?? '')),
                    'status' => $row->status ?: 'Open',
                    'inspector' => trim((string) ($row->inspector_name ?? '-')),
                    'no_doc' => (string) ($row->no_doc ?? ''),
                ];
            }
        }

        usort($items, fn (array $a, array $b): int => strcmp($b['date'], $a['date']));

        return $items;
    }

    /**
     * @return array{0: Carbon, 1: Carbon, 2: string}
     */
    private function resolvePeriodBounds(int $year, int $month, int $week): array
    {
        $monthStart = Carbon::createFromDate($year, $month, 1)->startOfDay();
        $monthEnd = $monthStart->copy()->endOfMonth()->endOfDay();
        $monthUpper = strtoupper($monthStart->format('F'));

        if ($week === 0) {
            return [$monthStart, $monthEnd, "{$monthUpper} {$year} — ALL WEEKS"];
        }

        $startDay = (($week - 1) * 7) + 1;
        $daysInMonth = $monthStart->daysInMonth;
        if ($startDay > $daysInMonth) {
            $startDay = $daysInMonth;
        }
        $endDay = min($daysInMonth, $week * 7);

        $start = Carbon::createFromDate($year, $month, $startDay)->startOfDay();
        $end = Carbon::createFromDate($year, $month, $endDay)->endOfDay();

        return [$start, $end, "{$monthUpper} {$year} — WEEK {$week}"];
    }

    private function normalizeAoc(?string $rawAoc, ?string $acReg): string
    {
        $clean = strtoupper(trim((string) $rawAoc));
        if (in_array($clean, self::AOC_COLUMNS, true)) {
            return $clean;
        }

        return AircraftLiverySchema::resolveAoc($clean !== '' ? $clean : null, $acReg);
    }

    /**
     * @param  array<int, string>  $needles
     */
    private function hasAny(string $haystack, array $needles): bool
    {
        foreach ($needles as $needle) {
            if ($needle !== '' && str_contains($haystack, $needle)) {
                return true;
            }
        }

        return false;
    }
}

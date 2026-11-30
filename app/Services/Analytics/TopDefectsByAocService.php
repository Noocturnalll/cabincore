<?php

namespace App\Services\Analytics;

use App\Services\Master\MasterSettings;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Aggregates Top N (default 15) specific cabin & exterior defects broken down by Lion Air Group AOC
 * (JT, ID, IU, IW, OD, SL) and top stations across NSRDI, WO, CML, DMI, and ACSC findings.
 */
class TopDefectsByAocService
{
    /** @var array<int, string> */
    public const CANONICAL_AOCS = ['JT', 'ID', 'IU', 'IW', 'OD', 'SL'];

    /** @var array<string, array{label: string, bg: string, fg: string, border: string}> */
    public const AOC_BADGES = [
        'JT' => ['label' => 'Lion Air', 'bg' => 'rgba(220, 38, 38, 0.12)', 'fg' => '#dc2626', 'border' => 'rgba(220, 38, 38, 0.30)'],
        'ID' => ['label' => 'Batik Air', 'bg' => 'rgba(147, 51, 234, 0.12)', 'fg' => '#7e22ce', 'border' => 'rgba(147, 51, 234, 0.30)'],
        'IU' => ['label' => 'Super Air Jet', 'bg' => 'rgba(217, 119, 6, 0.12)', 'fg' => '#b45309', 'border' => 'rgba(217, 119, 6, 0.30)'],
        'IW' => ['label' => 'Wings Air', 'bg' => 'rgba(234, 88, 12, 0.12)', 'fg' => '#c2410c', 'border' => 'rgba(234, 88, 12, 0.30)'],
        'OD' => ['label' => 'Batik Air Malaysia', 'bg' => 'rgba(2, 132, 199, 0.12)', 'fg' => '#0369a1', 'border' => 'rgba(2, 132, 199, 0.30)'],
        'SL' => ['label' => 'Thai Lion Air', 'bg' => 'rgba(13, 148, 136, 0.12)', 'fg' => '#0f766e', 'border' => 'rgba(13, 148, 136, 0.30)'],
        'OTHER' => ['label' => 'Other AOC', 'bg' => 'rgba(100, 116, 139, 0.12)', 'fg' => '#475569', 'border' => 'rgba(100, 116, 139, 0.28)'],
    ];

    /**
     * Build Top N (default 15) defect ranking with per-AOC and per-station breakdown.
     *
     * @param  array<int, string>|null  $stations  Upper-cased allowed station codes, or null for all stations.
     * @return array{
     *     items: array<int, array{
     *         rank: int,
     *         defect: string,
     *         category: string,
     *         name: string,
     *         count: int,
     *         total: int,
     *         pct: float,
     *         percentage: float,
     *         open_count: int,
     *         closed_count: int,
     *         dominant_aoc: string,
     *         aoc_breakdown: array<string, int>,
     *         aoc_matrix: array<string, int>,
     *         top_stations: array<string, int>,
     *         sources: array<string, int>
     *     }>,
     *     areas: array<int, array{
     *         rank: int,
     *         area: string,
     *         count: int,
     *         pct: float,
     *         open_count: int,
     *         closed_count: int,
     *         dominant_aoc: string,
     *         aoc_breakdown: array<string, int>,
     *         aoc_matrix: array<string, int>,
     *         top_defects: array<string, int>,
     *         top_stations: array<string, int>
     *     }>,
     *     total_defects: int,
     *     unclassified_count: int,
     *     aoc_totals: array<string, int>,
     *     limit: int
     * }
     */
    public function build(string $fromDate, string $toDate, ?array $stations = null, int $limit = 15): array
    {
        $limit = max(5, min(25, $limit));
        $normalizedStations = $stations === null
            ? null
            : array_values(array_unique(array_filter(array_map(
                static fn (string $s): string => strtoupper(trim($s)),
                $stations
            ))));

        if ($normalizedStations !== null && $normalizedStations === []) {
            return [
                'items' => [],
                'areas' => [],
                'total_defects' => 0,
                'unclassified_count' => 0,
                'aoc_totals' => array_fill_keys(self::CANONICAL_AOCS, 0),
                'limit' => $limit,
            ];
        }

        $regToAoc = $this->loadRegistrationAocMap();
        $buckets = [];
        $areaBuckets = [];
        $aocTotals = array_fill_keys(self::CANONICAL_AOCS, 0);
        $totalDefects = 0;
        $unclassifiedCount = 0;

        $ingest = function (?string $description, ?string $rawAoc, ?string $reg, ?string $station, ?string $status, string $source, ?string $rawArea = null) use (
            &$buckets,
            &$areaBuckets,
            &$aocTotals,
            &$totalDefects,
            &$unclassifiedCount,
            $regToAoc
        ): void {
            $component = self::classifyDefect((string) $description);
            if ($component === null) {
                return;
            }
            if ($component === 'Other Cabin Defect') {
                $unclassifiedCount++;

                return;
            }

            $aoc = self::resolveAoc($rawAoc, $reg, $regToAoc);
            $sta = strtoupper(trim((string) $station));
            $isClosed = strcasecmp(trim((string) $status), 'Closed') === 0
                || strcasecmp(trim((string) $status), 'Done') === 0;

            if (! isset($buckets[$component])) {
                $buckets[$component] = [
                    'count' => 0,
                    'open' => 0,
                    'closed' => 0,
                    'aocs' => [],
                    'stations' => [],
                    'sources' => [],
                ];
            }

            $buckets[$component]['count']++;
            if ($isClosed) {
                $buckets[$component]['closed']++;
            } else {
                $buckets[$component]['open']++;
            }

            $buckets[$component]['aocs'][$aoc] = ($buckets[$component]['aocs'][$aoc] ?? 0) + 1;
            if ($sta !== '' && $sta !== '-' && $sta !== '–') {
                $buckets[$component]['stations'][$sta] = ($buckets[$component]['stations'][$sta] ?? 0) + 1;
            }
            $buckets[$component]['sources'][$source] = ($buckets[$component]['sources'][$source] ?? 0) + 1;

            // Group by aircraft section / area (Lavatory, Seat, Ceiling, Window, Overhead Bin, Floor, etc.)
            $area = self::classifyArea((string) $description, $component, $rawArea);
            if (! isset($areaBuckets[$area])) {
                $areaBuckets[$area] = [
                    'count' => 0,
                    'open' => 0,
                    'closed' => 0,
                    'aocs' => [],
                    'defects' => [],
                    'stations' => [],
                ];
            }
            $areaBuckets[$area]['count']++;
            if ($isClosed) {
                $areaBuckets[$area]['closed']++;
            } else {
                $areaBuckets[$area]['open']++;
            }
            $areaBuckets[$area]['aocs'][$aoc] = ($areaBuckets[$area]['aocs'][$aoc] ?? 0) + 1;
            $areaBuckets[$area]['defects'][$component] = ($areaBuckets[$area]['defects'][$component] ?? 0) + 1;
            if ($sta !== '' && $sta !== '-' && $sta !== '–') {
                $areaBuckets[$area]['stations'][$sta] = ($areaBuckets[$area]['stations'][$sta] ?? 0) + 1;
            }

            $aocTotals[$aoc] = ($aocTotals[$aoc] ?? 0) + 1;
            $totalDefects++;
        };

        // 1. NSRDI Logs
        if (Schema::hasTable('nsrdi_logs')) {
            $q = DB::table('nsrdi_logs')
                ->select(['aircraft_registration', 'aoc', 'description', 'act_station', 'plan_station', 'status'])
                ->whereRaw('DATE(COALESCE(plan_date, report_date, created_at)) BETWEEN ? AND ?', [$fromDate, $toDate]);
            $this->applyStationCondition($q, $normalizedStations, ['act_station', 'plan_station']);

            foreach ($q->cursor() as $row) {
                $sta = trim((string) ($row->act_station ?: $row->plan_station));
                $ingest($row->description, $row->aoc, $row->aircraft_registration, $sta, $row->status, 'NSRDI');
            }
        }

        // 2. WO Logs
        if (Schema::hasTable('wo_logs')) {
            $hasAoc = Schema::hasColumn('wo_logs', 'aoc');
            $cols = ['aircraft_registration', 'description', 'act_station', 'plan_station', 'status'];
            if ($hasAoc) {
                $cols[] = 'aoc';
            }

            $q = DB::table('wo_logs')
                ->select($cols)
                ->whereRaw('DATE(COALESCE(plan_date, date, created_at)) BETWEEN ? AND ?', [$fromDate, $toDate]);
            $this->applyStationCondition($q, $normalizedStations, ['act_station', 'plan_station']);

            foreach ($q->cursor() as $row) {
                $sta = trim((string) ($row->act_station ?: $row->plan_station));
                $ingest($row->description, $hasAoc ? ($row->aoc ?? null) : null, $row->aircraft_registration, $sta, $row->status, 'WO');
            }
        }

        // 3. CML Logs (exclude routine DBI / non-defect housekeeping notes)
        if (Schema::hasTable('cml_logs')) {
            $hasAoc = Schema::hasColumn('cml_logs', 'aoc');
            $hasAct = Schema::hasColumn('cml_logs', 'act_station');
            $hasSta = Schema::hasColumn('cml_logs', 'station');
            $cols = ['aircraft_registration', 'description', 'status'];
            if ($hasAoc) {
                $cols[] = 'aoc';
            }
            if ($hasAct) {
                $cols[] = 'act_station';
            }
            if ($hasSta) {
                $cols[] = 'station';
            }

            $q = DB::table('cml_logs')
                ->select($cols)
                ->whereRaw('DATE(COALESCE(date, created_at)) BETWEEN ? AND ?', [$fromDate, $toDate]);
            $staCols = array_values(array_filter([$hasAct ? 'act_station' : null, $hasSta ? 'station' : null]));
            if ($staCols !== []) {
                $this->applyStationCondition($q, $normalizedStations, $staCols);
            }

            foreach ($q->cursor() as $row) {
                $sta = trim((string) (($hasAct ? ($row->act_station ?? '') : '') ?: ($hasSta ? ($row->station ?? '') : '')));
                $ingest($row->description, $hasAoc ? ($row->aoc ?? null) : null, $row->aircraft_registration, $sta, $row->status, 'CML');
            }
        }

        // 4. DMI Logs
        if (Schema::hasTable('dmi_logs')) {
            $hasAoc = Schema::hasColumn('dmi_logs', 'aoc');
            $cols = ['aircraft_registration', 'description', 'act_station', 'plan_station', 'status'];
            if ($hasAoc) {
                $cols[] = 'aoc';
            }

            $q = DB::table('dmi_logs')
                ->select($cols)
                ->whereRaw('DATE(COALESCE(plan_date, date, created_at)) BETWEEN ? AND ?', [$fromDate, $toDate]);
            $this->applyStationCondition($q, $normalizedStations, ['act_station', 'plan_station']);

            foreach ($q->cursor() as $row) {
                $sta = trim((string) ($row->act_station ?: $row->plan_station));
                $ingest($row->description, $hasAoc ? ($row->aoc ?? null) : null, $row->aircraft_registration, $sta, $row->status, 'DMI');
            }
        }

        // 5. ACSC Surveillance Defects
        if (Schema::hasTable('acsc_defects') && Schema::hasTable('acsc_inspections')) {
            $q = DB::table('acsc_defects')
                ->join('acsc_inspections', 'acsc_inspections.id', '=', 'acsc_defects.inspection_id')
                ->select([
                    'acsc_defects.description',
                    'acsc_defects.area',
                    'acsc_defects.status',
                    'acsc_inspections.ac_reg',
                    'acsc_inspections.aoc',
                    'acsc_inspections.sta_sector',
                ])
                ->whereBetween('acsc_inspections.date', [$fromDate, $toDate]);

            if ($normalizedStations !== null) {
                $placeholders = implode(', ', array_fill(0, count($normalizedStations), '?'));
                $q->whereRaw("UPPER(TRIM(COALESCE(acsc_inspections.sta_sector, ''))) IN ({$placeholders})", $normalizedStations);
            }

            foreach ($q->cursor() as $row) {
                $desc = trim((string) $row->description);
                if ($desc === '') {
                    $desc = (string) ($row->area ?? '');
                }
                $ingest($desc, $row->aoc, $row->ac_reg, $row->sta_sector, $row->status, 'ACSC', $row->area ?? null);
            }
        }

        // Sort descending by total defect count
        uasort($buckets, static fn (array $a, array $b): int => $b['count'] <=> $a['count']);

        $items = [];
        $rank = 1;
        foreach (array_slice($buckets, 0, $limit, true) as $defectName => $data) {
            $aocs = $data['aocs'];
            arsort($aocs);

            $aocMatrix = [];
            foreach (self::CANONICAL_AOCS as $code) {
                $aocMatrix[$code] = (int) ($aocs[$code] ?? 0);
            }
            if (($aocs['OTHER'] ?? 0) > 0) {
                $aocMatrix['OTHER'] = (int) $aocs['OTHER'];
            }

            $stationsMap = $data['stations'];
            arsort($stationsMap);

            $sourcesMap = $data['sources'];
            arsort($sourcesMap);

            $pct = $totalDefects > 0 ? round(($data['count'] / $totalDefects) * 100, 1) : 0.0;
            $dominantAoc = array_key_first($aocs) ?: 'OTHER';

            $items[] = [
                'rank' => $rank++,
                'defect' => $defectName,
                'category' => $defectName,
                'name' => $defectName,
                'count' => $data['count'],
                'total' => $data['count'],
                'pct' => $pct,
                'percentage' => $pct,
                'open_count' => $data['open'],
                'closed_count' => $data['closed'],
                'dominant_aoc' => $dominantAoc,
                'aoc_breakdown' => $aocs,
                'aoc_matrix' => $aocMatrix,
                'top_stations' => array_slice($stationsMap, 0, 4, true),
                'sources' => $sourcesMap,
            ];
        }

        // Build ranked Defects per Aircraft Section / Area
        uasort($areaBuckets, static fn (array $a, array $b): int => $b['count'] <=> $a['count']);

        $areas = [];
        $areaRank = 1;
        foreach ($areaBuckets as $areaName => $aData) {
            $aAocs = $aData['aocs'];
            arsort($aAocs);

            $aMatrix = [];
            foreach (self::CANONICAL_AOCS as $code) {
                $aMatrix[$code] = (int) ($aAocs[$code] ?? 0);
            }
            if (($aAocs['OTHER'] ?? 0) > 0) {
                $aMatrix['OTHER'] = (int) $aAocs['OTHER'];
            }

            $aDefs = $aData['defects'];
            arsort($aDefs);

            $aStas = $aData['stations'];
            arsort($aStas);

            $areas[] = [
                'rank' => $areaRank++,
                'area' => $areaName,
                'count' => $aData['count'],
                'pct' => $totalDefects > 0 ? round(($aData['count'] / $totalDefects) * 100, 1) : 0.0,
                'open_count' => $aData['open'],
                'closed_count' => $aData['closed'],
                'dominant_aoc' => array_key_first($aAocs) ?: 'OTHER',
                'aoc_breakdown' => $aAocs,
                'aoc_matrix' => $aMatrix,
                'top_defects' => array_slice($aDefs, 0, 3, true),
                'top_stations' => array_slice($aStas, 0, 4, true),
            ];
        }

        return [
            'items' => $items,
            'areas' => $areas,
            'total_defects' => $totalDefects,
            'unclassified_count' => $unclassifiedCount,
            'aoc_totals' => $aocTotals,
            'limit' => $limit,
        ];
    }

    /**
     * Map a defect finding into its aircraft physical section / area
     * (Seat, Lavatory, Window, Ceiling & PSU, Overhead Bin, Floor & Carpet, Sidewall, Galley, Door, Exterior, etc.).
     */
    public static function classifyArea(string $description, string $component, ?string $rawArea = null): string
    {
        $d = strtoupper(trim($description));
        $ra = strtoupper(trim((string) $rawArea));

        // Direct component-to-section mapping for high precision
        $byComponent = [
            'Tray Table & Latch' => 'Seat & Passenger Area',
            'Armrest / Armcap & Escutcheon' => 'Seat & Passenger Area',
            'Seat Recline & Mechanism' => 'Seat & Passenger Area',
            'Seat Cushion & Cover' => 'Seat & Passenger Area',
            'Headrest & Antimacassar' => 'Seat & Passenger Area',
            'Seat Belt & Buckle' => 'Seat & Passenger Area',
            'Seat Pocket / Fairing / Shroud / Footrest' => 'Seat & Passenger Area',
            'Passenger Seat (General)' => 'Seat & Passenger Area',
            'Lavatory & Mirror / Flush' => 'Lavatory',
            'Potable Water & Vacuum Waste System' => 'Lavatory',
            'Roller Blind / Window Shade' => 'Window',
            'Overhead Bin / Hatrack & Stowage' => 'Overhead Bin / Hatrack',
            'Carpet & Cabin Floor' => 'Floor & Carpet',
            'Galley & Cart Equipment' => 'Galley',
            'Door / Handle & Seal' => 'Door & Entry',
            'Emergency Equipment (Life Vest / O2 / PBE / Slide)' => 'Emergency & Safety Equipment',
            'Exterior Paint / Livery & PPO' => 'Exterior & Painting',
            'Cockpit / Pedestal & Flight Deck' => 'Cockpit & Flight Deck',
            'IFE / Interphone & Audio' => 'IFE / Audio & Signage',
            'Placard & Seat Numbering / Signage' => 'IFE / Audio & Signage',
        ];

        // Fine-grained disambiguation for multi-location components (Window vs Ceiling vs Sidewall vs Cargo)
        if ($component === 'Cabin / Window Lighting & PSU') {
            if (preg_match('/(WINDOW\s*LIGHT|OVERWING\s*WINDOW)/i', $d)) {
                return 'Window';
            }

            return 'Ceiling & PSU / Lighting';
        }

        if ($component === 'Sidewall / Ceiling / Cargo Panel') {
            if (preg_match('/(CEIL+I+N+G|COVE)/i', $d)) {
                return 'Ceiling & PSU / Lighting';
            }
            if (preg_match('/(WINDOW\s*PANEL|WINDOW\s*FRAME|INNER\s*PANE|OUTER\s*PANE)/i', $d)) {
                return 'Window';
            }
            if (preg_match('/(CARGO)/i', $d)) {
                return 'Cargo & Structural Hardware';
            }

            return 'Sidewall & Bulkhead';
        }

        if (isset($byComponent[$component])) {
            return $byComponent[$component];
        }

        // Fall back to ACSC area label or description hints
        $combined = $ra.' '.$d;
        if (preg_match('/(LAVATOR|\bLAV\b|TOILET)/i', $combined)) {
            return 'Lavatory';
        }
        if (preg_match('/(WINDOW|SHADE|BLIND)/i', $combined)) {
            return 'Window';
        }
        if (preg_match('/(CEIL+I+N+G|\bPSU\b)/i', $combined)) {
            return 'Ceiling & PSU / Lighting';
        }
        if (preg_match('/(SEAT|ARMREST|TRAY|CUSHION)/i', $combined)) {
            return 'Seat & Passenger Area';
        }
        if (preg_match('/(GALLEY)/i', $combined)) {
            return 'Galley';
        }
        if (preg_match('/(EXTERIOR|FUSELAGE|WING|TAIL|RADOME|PAINT)/i', $combined)) {
            return 'Exterior & Painting';
        }
        if (preg_match('/(COCKPIT|FLIGHT\s*DECK|PEDESTAL)/i', $combined)) {
            return 'Cockpit & Flight Deck';
        }
        if (preg_match('/(CARGO|BRACKET|FASTENER|SCREW|TAIL\s*PROP|GROUND\s*LOCK)/i', $combined)) {
            return 'Cargo & Structural Hardware';
        }

        return 'General Cabin';
    }

    /**
     * Classify a raw cabin / exterior finding description into a specific aircraft defect component.
     * Returns null for blank text or routine non-defect housekeeping log messages.
     */
    public static function classifyDefect(string $description): ?string
    {
        $d = strtoupper(trim($description));
        if ($d === '' || $d === '-' || $d === '–') {
            return null;
        }

        // Skip routine administrative / non-defect messages (DBI daily check, AirFi recharge, NSRDI ref notes)
        if (preg_match('/(BEAUTIFICATION\s+INSPECTION|BEAUTYFICATION\s+INSPECTION|DAILY\s+BEAUTIFICATION|DAILY\s+CHECK\s+BEAUTIFICATION|ALREADY\s+INSERT\s+TO\s+NSRDI|RECHARGING\s+AIRFI|REMOVE\s+AND\s+RECHARGING|NIL\s+FINDING|NO\s+DEFECT)/i', $d)) {
            return null;
        }

        // Check custom Master Data defect_alias rules first so admins can map new keywords without code edits
        foreach (app(MasterSettings::class)->entries('defect_alias') as $row) {
            $keywords = array_filter(array_map('trim', explode(',', (string) ($row['attrs']['keywords'] ?? ''))));
            foreach ($keywords as $kw) {
                if ($kw !== '' && stripos($d, $kw) !== false) {
                    return (string) $row['label'];
                }
            }
        }

        // Ordered from most specific component to broader system (accounts for real field spellings & typos)
        $rules = [
            'Roller Blind / Window Shade' => '/(ROLLER\s*BLIND|BLIND\s*ROLLER|WINDOW\s*SHADE|SHADE\s*WINDOW|SUN\s*SHADE|SUNSHADE|WINDOW\s*BLIND|BLIND\s*WINDOW|\bSHADES?\b|\bBLINDS?\b)/i',
            'Tray Table & Latch' => '/(TRAY\s*TABLE|FOOD\s*TABLE|SLIDING\s*TABLE|TABLE\s*LATCH|TABLE\s*HINGE|MEAL\s*TABLE|DINING\s*TABLE|\bTRAY\b)/i',
            'Armrest / Armcap & Escutcheon' => '/(ARMREST|ARM\s*REST|ARMCAP|ARM\s*CAP|ESCUTCH|ESCOUTH|ESCUCH|ASHTRAY|ASH\s*TRAY)/i',
            'Seat Recline & Mechanism' => '/(RECLINE|HYDROLOK|HYDRO\s*LOCK|SEAT\s*LOCK|SEAT\s*BACK|BACKREST|BACK\s*REST|SEAT\s*MECHANISM|SEAT\s*BEAM)/i',
            'Seat Cushion & Cover' => '/(CUSHION|SEAT\s*COVER|DRESS\s*COVER|LEATHER\s*COVER|BOTTOM\s*COVER|FOAM\s*SEAT|UPHOLSTERY)/i',
            'Headrest & Antimacassar' => '/(HEADREST|HEAD\s*REST|ANTIMACASSAR|HEAD\s*COVER)/i',
            'Seat Belt & Buckle' => '/(SEAT\s*BELT|SEATBELT|LAP\s*BELT|BUCKLE|EXTENSION\s*BELT|HARNESS)/i',
            'Seat Pocket / Fairing / Shroud / Footrest' => '/(SEAT\s*POCKET|POCKET\s*MAGAZINE|LITERATURE\s*POCKET|MAGAZINE\s*POCKET|FAIRING|BUMPER|SHROUD|FOOTREST|FOOT\s*REST|BAGGAGE\s*BAR|KICK\s*PANEL|SEAT\s*TRACK)/i',
            'Emergency Equipment (Life Vest / O2 / PBE / Slide)' => '/(LIFE\s*VEST|LIFEVEST|LIFE\s*RAFT|ESCAPE\s*SLIDE|SLIDE\s*RAFT|\bPOB\b|\bPBE\b|O2\s*GEN|OXYGEN|MEDICAL\s*KIT|EMERGENCY\s*EQUIP|FLASHLIGHT|MEGAPHONE|FIRST\s*AID|\bFAK\b|CRASH\s*AXE|FIRE\s*EXTINGUISHER|\bELT\b)/i',
            'Potable Water & Vacuum Waste System' => '/(POTABLE\s*WATER|WATER\s*FILTER|VACUUM\s*WASTE|WASTE\s*LINE|WASTE\s*SYSTEM|WASTE\s*COMPARTMENT|STERILIZATION)/i',
            'Lavatory & Mirror / Flush' => '/(LAVATOR|LAV\s+[A-Z0-9]|TOILET|FLUSH|FAUCET|SINK|MIRROR|MIROR|WASTE\s*BIN|WASTE\s*FLAP|SOAP\s*DISPENSER|TISSUE|OCCUPIED\s*SIGN)/i',
            'Overhead Bin / Hatrack & Stowage' => '/(OVERHEAD\s*BIN|\bOHB\b|HATRACK|HAT\s*RACK|HEADREACK|HEATRACK|HEAD\s*RACK|BIN\s*DOOR|BIN\s*LATCH|STOWAGE|LUGGAGE\s*BIN)/i',
            'Cabin / Window Lighting & PSU' => '/(WINDOW\s*LIGHT|READING\s*LIGHT|CABIN\s*LIGHT|CEIL+I+N+G\s*LIGHT|BIN\s*LIGHT|FLUORESCENT|\bLED\b|\bLAMP\b|\bBULB\b|\bPSU\b|GASPER|CALL\s*BUTTON|NO\s*SMOKING|FASTEN\s*BELT\s*SIGN|\bLIGHT\b)/i',
            'Carpet & Cabin Floor' => '/(CARPET|FLOOR\s*COVER|FLOOR\s*MAT|FLOOR\s*PANEL|NON\s*SLIP|THRESHOLD|AISLE\s*FLOOR)/i',
            'Exterior Paint / Livery & PPO' => '/(REPAINT|PAINT|\bPPO\b|PEEL\s*OFF|PEELING|LIVERY|LOGO\s*WINGS|LOGO\s*LION|LOGO\s*BATIK|FADED|CHEATLINE|RADOME|COWLING|ENGINE\s*INTAKE|WINGLET|TAIL\s*CONE|TOUCH\s*UP|FUSE\s*LAGE|FUSELAGE)/i',
            'Placard & Seat Numbering / Signage' => '/(PLACARD|DECAL|MARKING|SIGNAGE|EXIT\s*SIGN|NUMBERING\s*SEAT|ROW\s*NUMBER|SEAT\s*NUMBER|CAUTION\s*SIGN|INSTRUCTION\s*CARD)/i',
            'Sidewall / Ceiling / Cargo Panel' => '/(SIDEWALL|SIDE\s*WALL|WINDOW\s*PANEL|WINDOW\s*FRAME|INNER\s*PANE|OUTER\s*PANE|DADO|CEILING|BULKHEAD|CURTAIN|PARTITION|CARGO\s*AREA|CARGO\s*COMPARTMENT|\bPANEL\b)/i',
            'Galley & Cart Equipment' => '/(GALLEY|TROLLEY|CART\s*LOCK|OVEN|COFFEE\s*MAKER|WATER\s*BOILER|CHILLER|STANDARD\s*UNIT|DRAWER)/i',
            'Door / Handle & Seal' => '/(DOOR\s*SEAL|DOOR\s*HANDLE|HANDLE\s*DOOR|COCKPIT\s*DOOR|ENTRY\s*DOOR|CABIN\s*DOOR|HINGE\s*DOOR|LINING\s*DOOR|GIRT\s*BAR|SLIDE\s*BUSTLE|\bDOOR\b|\bSEAL\b)/i',
            'Cockpit / Pedestal & Flight Deck' => '/(PEDESTAL|COCKPIT|CAPTAIN|COPILOT|CAPT\s*SIDE|F\/O\s*SIDE)/i',
            'IFE / Interphone & Audio' => '/(\bIFE\b|INTERPHONE|HANDSET|PA\s*SYSTEM|SPEAKER|AUDIO|HEADSET\s*JACK|USB\s*PORT|POWER\s*OUTLET|IN-SEAT\s*POWER)/i',
            'Pest Control / Fumigation' => '/(PEST\s*CONTROL|FUMIGATION|BAIT\s*STATION|DISINSECT|COCKROACH|INSECT)/i',
            'Bracket / Fastener / Hardware' => '/(BRACKET|FASTENER|SCREW|RIVET|GROUND\s*LOCK|SAFETY\s*PIN|TAIL\s*PROP)/i',
            'Passenger Seat (General)' => '/(SEAT\s*NO|SEAT\s+[0-9]{1,2}[A-K]|PAX\s*SEAT|PASSENGER\s*SEAT|JUMPSEAT|JUMP\s*SEAT|CREW\s*SEAT|ATTENDANT\s*SEAT|\bSEAT\b)/i',
        ];

        foreach ($rules as $label => $pattern) {
            if (preg_match($pattern, $d)) {
                return $label;
            }
        }

        return 'Other Cabin Defect';
    }

    /**
     * Resolve canonical Lion Air Group AOC code (JT, ID, IU, IW, OD, SL, or OTHER).
     *
     * @param  array<string, string>  $regToAoc
     */
    public static function resolveAoc(?string $rawAoc, ?string $registration, array $regToAoc): string
    {
        $cleanAoc = strtoupper(trim((string) $rawAoc));
        if ($cleanAoc !== '') {
            if (in_array($cleanAoc, self::CANONICAL_AOCS, true)) {
                return $cleanAoc;
            }
            if (str_contains($cleanAoc, 'SUPER') || $cleanAoc === 'SAJ') {
                return 'IU';
            }
            if (str_contains($cleanAoc, 'WINGS') || $cleanAoc === 'WON') {
                return 'IW';
            }
            if (str_contains($cleanAoc, 'MALINDO') || str_contains($cleanAoc, 'MALAYSIA') || str_contains($cleanAoc, 'BATIK OD') || $cleanAoc === 'MXD') {
                return 'OD';
            }
            if (str_contains($cleanAoc, 'THAI') || $cleanAoc === 'TLM') {
                return 'SL';
            }
            if (str_contains($cleanAoc, 'BATIK') || $cleanAoc === 'BTK') {
                return 'ID';
            }
            if (str_contains($cleanAoc, 'LION') || $cleanAoc === 'LNI') {
                return 'JT';
            }
        }

        $cleanReg = strtoupper(preg_replace('/\s+/', '', trim((string) $registration)) ?? '');
        if ($cleanReg !== '' && isset($regToAoc[$cleanReg])) {
            return $regToAoc[$cleanReg];
        }

        // Registration prefix heuristics for Lion Air Group fleet
        if ($cleanReg !== '') {
            if (str_starts_with($cleanReg, '9M-')) {
                return 'OD';
            }
            if (str_starts_with($cleanReg, 'HS-')) {
                return 'SL';
            }
            if (str_starts_with($cleanReg, 'PK-W')) {
                return 'IW';
            }
            if (str_starts_with($cleanReg, 'PK-S')) {
                return 'IU';
            }
            if (str_starts_with($cleanReg, 'PK-B')) {
                return 'ID';
            }
            if (str_starts_with($cleanReg, 'PK-L')) {
                return 'JT';
            }
        }

        return 'OTHER';
    }

    /**
     * Load aircraft registration -> canonical AOC code map once per request.
     *
     * @return array<string, string>
     */
    private function loadRegistrationAocMap(): array
    {
        if (! Schema::hasTable('aircrafts')) {
            return [];
        }

        $map = [];
        if (Schema::hasTable('aocs') && Schema::hasColumn('aircrafts', 'aoc_id')) {
            $rows = DB::table('aircrafts')
                ->leftJoin('aocs', 'aocs.id', '=', 'aircrafts.aoc_id')
                ->select(['aircrafts.registration', 'aircrafts.maskapai', 'aocs.code as aoc_code'])
                ->get();

            foreach ($rows as $row) {
                $reg = strtoupper(preg_replace('/\s+/', '', trim((string) $row->registration)) ?? '');
                if ($reg === '') {
                    continue;
                }
                $code = strtoupper(trim((string) ($row->aoc_code ?? '')));
                if (in_array($code, self::CANONICAL_AOCS, true)) {
                    $map[$reg] = $code;
                } else {
                    $resolved = self::resolveAoc($row->maskapai ?? null, null, []);
                    if ($resolved !== 'OTHER') {
                        $map[$reg] = $resolved;
                    }
                }
            }
        }

        return $map;
    }

    /**
     * @param  array<int, string>|null  $stations
     * @param  array<int, string>  $columns
     */
    private function applyStationCondition($query, ?array $stations, array $columns): void
    {
        if ($stations === null) {
            return;
        }

        $placeholders = implode(', ', array_fill(0, count($stations), '?'));
        $parts = array_map(static fn (string $c): string => "NULLIF(TRIM({$c}), '')", $columns);
        $expr = 'UPPER(COALESCE('.implode(', ', $parts).", ''))";
        $query->whereRaw("{$expr} IN ({$placeholders})", $stations);
    }
}

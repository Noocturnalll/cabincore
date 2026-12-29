<?php

namespace App\Services\WhatsApp;

use App\Livewire\Modules\Painting\DailyReport;
use App\Models\AircraftCleaning;
use App\Models\CmlLog;
use App\Models\EvidenceSubmission;
use App\Models\NsrdiLog;
use App\Services\Aiec\StationCapabilityService;
use App\Services\Dja\CodReportService;
use App\Services\Reports\ProductionExecutiveService;
use Carbon\Carbon;

class UniversalWhatsAppReportService
{
    public function __construct(
        protected ProductionExecutiveService $executiveService,
        protected CodReportService $codService
    ) {}

    /**
     * Generate context-aware WhatsApp report based on module context.
     *
     * @param  string  $module  Context module: 'executive', 'cbm', 'painting', 'cleaning', 'cml'
     * @param  array<string, mixed>  $params  Filters such as start_date, end_date, station
     * @return array{
     *     module: string,
     *     title: string,
     *     report_text: string,
     *     evidence_count: int,
     *     evidence_samples: array<int, array<string, mixed>>
     * }
     */
    public function generateReport(string $module, array $params = []): array
    {
        $startDate = $params['start_date'] ?? $params['date'] ?? Carbon::today()->format('Y-m-d');
        $endDate = $params['end_date'] ?? $startDate;
        $station = ! empty($params['station']) ? strtoupper(trim($params['station'])) : null;

        return match (strtolower($module)) {
            'executive' => $this->generateExecutiveReport($startDate, $endDate, $station),
            'cbm', 'daily-report', 'cod' => $this->generateCbmReport($startDate, $endDate, $station),
            'painting' => $this->generatePaintingReport($startDate, $endDate, $station),
            'cleaning', 'aiec' => $this->generateCleaningReport($startDate, $endDate, $station),
            'cml', 'nsrdi' => $this->generateCmlReport($startDate, $endDate, $station),
            default => $this->generateExecutiveReport($startDate, $endDate, $station),
        };
    }

    /**
     * 1. Executive Production Report (3 Pilar).
     */
    protected function generateExecutiveReport(string $startDate, string $endDate, ?string $station): array
    {
        $data = $this->executiveService->getProductionReport($startDate, $endDate, $station);

        $periodStr = $startDate === $endDate
            ? Carbon::parse($startDate)->isoFormat('dddd, D MMMM Y')
            : Carbon::parse($startDate)->format('d/m/Y').' - '.Carbon::parse($endDate)->format('d/m/Y');

        $stationStr = $station ?: 'Nasional (Semua Station)';
        $nowStr = Carbon::now()->format('H:i').' WIB';

        $cbm = $data['kpis']['cbm'];
        $painting = $data['kpis']['painting'];
        $cleaning = $data['kpis']['cleaning'];
        $pareto = $data['pareto'];

        $out = [];
        $out[] = '*LION GROUP AIRCRAFT CABIN TECHNICIAN*';
        $out[] = '*EXECUTIVE PRODUCTION MEETING REPORT*';
        $out[] = "📅 Periode: {$periodStr}";
        $out[] = "📍 Cakupan: {$stationStr}";
        $out[] = "🕒 Waktu Lapor: {$nowStr}";
        $out[] = '----------------------------------------';
        $out[] = '';

        // Pilar 1: CBM
        $out[] = '🛠️ *1. CABIN MAINTENANCE (CBM)*';
        $out[] = "• Total Work   : *{$cbm['total']}* item";
        $out[] = "• Closed       : *{$cbm['closed']}* ({$cbm['rate']}%)";
        $out[] = "• Open         : *{$cbm['open']}* item";
        $out[] = "• Target Achv  : *{$cbm['target_achievement']}%* (NSRDI Closed: {$cbm['nsrdi_closed']})";
        $out[] = '';

        // Pilar 2: Painting
        $out[] = '🎨 *2. AIRCRAFT PAINTING*';
        $out[] = "• Total Job    : *{$painting['total']}* task";
        $out[] = "• Planned (DJA): *{$painting['planned']}* | Unplanned: *{$painting['unplanned']}*";
        $out[] = "• Closed       : *{$painting['closed']}* ({$painting['rate']}%)";
        $out[] = '';

        // Pilar 3: Cleaning
        $out[] = '🧼 *3. AIRCRAFT CLEANING (AIEC)*';
        $out[] = "• Total Armada : *{$cleaning['total']}* pesawat";
        $out[] = "• Deep Clean   : DCI (*{$cleaning['dci']}*) | DCE (*{$cleaning['dce']}*)";
        $out[] = "• Transit / Reg: Transit (*{$cleaning['transit']}*) | General (*{$cleaning['general']}*)";
        $out[] = '';

        // Pareto & Highlight
        $out[] = '📊 *HIGHLIGHT & ANALISIS OPERASIONAL*';
        if (! empty($pareto['top_defects'])) {
            $topDef = collect($pareto['top_defects'])->first();
            $out[] = "• Defect Terbanyak : {$topDef['name']} ({$topDef['count']} kasus - {$topDef['percentage']}%)";
        }
        if (! empty($pareto['top_reasons_open'])) {
            $topR = collect($pareto['top_reasons_open'])->first();
            $out[] = "• Kendala Utama    : {$topR['reason']} ({$topR['count']} item)";
        }
        if (! empty($pareto['top_aircraft'])) {
            $topAc = collect($pareto['top_aircraft'])->take(3)->pluck('reg')->implode(', ');
            $out[] = "• Armada Tersibuk  : {$topAc}";
        }
        $out[] = '----------------------------------------';
        $out[] = '_Laporan resmi hasil kalkulasi Bank Data Terpadu_';

        $evidences = $this->getEvidenceSamples($startDate, $endDate);

        return [
            'module' => 'executive',
            'title' => 'Laporan Eksekutif Produksi 3 Pilar',
            'report_text' => implode("\n", $out),
            'evidence_count' => count($evidences),
            'evidence_samples' => $evidences,
        ];
    }

    /**
     * 2. Cabin Maintenance (CBM / COD) Report.
     */
    protected function generateCbmReport(string $startDate, string $endDate, ?string $station): array
    {
        // The COD reports the day that just ended: asked on the 14th, the report is of the 13th. A day that is
        // already in the past (picked on screen) is reported as it is.
        $today = Carbon::today()->toDateString();
        if ($startDate >= $today) {
            $startDate = Carbon::yesterday()->toDateString();
            $endDate = $endDate >= $today ? $startDate : $endDate;
        }

        // the message the COD posts in the WhatsApp group: DJA per plan station, unplanned NSRDI per actual station
        $text = app(CodProductionReport::class)->text($startDate, $endDate, $station);
        $evidences = $this->getEvidenceSamples($startDate, $endDate);

        return [
            'module' => 'cbm',
            'title' => 'Laporan Cabin On-Duty (CBM)',
            'report_text' => $text,
            'evidence_count' => count($evidences),
            'evidence_samples' => $evidences,
        ];
    }

    /**
     * 3. Aircraft Painting Production Report.
     */
    protected function generatePaintingReport(string $startDate, string $endDate, ?string $station): array
    {
        $dateFormatted = $startDate === $endDate
            ? Carbon::parse($startDate)->format('d M Y')
            : Carbon::parse($startDate)->format('d/m/Y').' - '.Carbon::parse($endDate)->format('d/m/Y');

        $paintQuery = NsrdiLog::query()
            ->where('category', 'PAINTING')
            ->where('is_submitted', true)
            ->where(function ($q) use ($startDate, $endDate): void {
                $q->where(fn ($x) => $x->whereDate('plan_date', '>=', $startDate)->whereDate('plan_date', '<=', $endDate))
                    ->orWhere(fn ($x) => $x->whereDate('report_date', '>=', $startDate)->whereDate('report_date', '<=', $endDate));
            });

        if ($station) {
            $paintQuery->where(function ($q) use ($station): void {
                $q->where('act_station', $station)->orWhere('plan_station', $station);
            });
        }

        $records = $paintQuery->get();
        $totalJobs = $records->count();
        $closedCount = $records->filter(fn (NsrdiLog $r) => strcasecmp((string) $r->status, 'Closed') === 0)->count();
        $openCount = $totalJobs - $closedCount;
        $rate = $totalJobs > 0 ? round(($closedCount / $totalJobs) * 100, 1) : 0.0;

        $plannedCount = $records->filter(fn (NsrdiLog $r) => $r->dja_id !== null || strtoupper((string) $r->task_type) === 'SCHEDULE')->count();
        $unplannedCount = max(0, $totalJobs - $plannedCount);

        $types = [];
        $docTypes = [];
        $byKorhub = [];

        foreach ($records as $row) {
            $type = ProductionExecutiveService::categorizePaintingJob((string) ($row->description ?: $row->action_taken ?: ''));
            $types[$type] = ($types[$type] ?? 0) + 1;

            $dt = strtoupper(trim((string) ($row->doc_type ?: 'NSRDIL')));
            $docTypes[$dt] = ($docTypes[$dt] ?? 0) + 1;

            $sta = strtoupper(trim((string) ($row->act_station ?: ($row->plan_station ?: '-'))));
            $kh = DailyReport::resolveOperationalKorhub($sta, true);
            $byKorhub[$kh] = ($byKorhub[$kh] ?? 0) + 1;
        }
        arsort($types);
        arsort($docTypes);
        ksort($byKorhub);

        $aircrafts = $records->pluck('aircraft_registration')->filter()->unique()->values()->take(8)->all();

        $out = [];
        $out[] = '*LION GROUP AIRCRAFT CABIN TECHNICIAN*';
        $out[] = '*REPORT OF AIRCRAFT PAINTING*';
        $out[] = "📅 Periode  : {$dateFormatted}";
        $out[] = '📍 Station  : '.($station ?: 'All Stations (Nasional)');
        $out[] = '🕒 Waktu    : '.Carbon::now()->format('H:i').' WIB';
        $out[] = '========================================';
        $out[] = '';
        $out[] = "🎨 *TOTAL TASK : {$totalJobs}*";
        $out[] = "• Closed     : *{$closedCount}* ({$rate}%) | Open: *{$openCount}*";
        $out[] = "• Schedule   : *{$plannedCount}* | Unschedule: *{$unplannedCount}*";
        $out[] = '';

        if (! empty($byKorhub)) {
            $out[] = '🗺️ *DISTRIBUSI PER KORHUB:*';
            foreach ($byKorhub as $khName => $khCnt) {
                $out[] = "• {$khName}: *{$khCnt}* task";
            }
            $out[] = '';
        }

        if (! empty($docTypes)) {
            $out[] = '📄 *RINCIAN DOC TYPE:*';
            foreach ($docTypes as $dName => $dCnt) {
                $out[] = "• {$dName}: *{$dCnt}*";
            }
            $out[] = '';
        }

        if (! empty($types)) {
            $out[] = '📋 *RINCIAN JENIS PENGECATAN:*';
            foreach ($types as $tName => $tCnt) {
                $out[] = "• {$tName}: *{$tCnt}*";
            }
            $out[] = '';
        }

        if (! empty($aircrafts)) {
            $out[] = '✈️ *ARMADA TERKAIT:*';
            $out[] = '• '.implode(', ', $aircrafts);
            $out[] = '';
        }

        $out[] = '========================================';
        $out[] = '_Painting & Placard Division - Bank Data Terpadu_';

        $evidences = $this->getEvidenceSamples($startDate, $endDate);

        return [
            'module' => 'painting',
            'title' => 'Laporan Produksi Aircraft Painting',
            'report_text' => implode("\n", $out),
            'evidence_count' => count($evidences),
            'evidence_samples' => $evidences,
        ];
    }

    /**
     * 4. Aircraft Cleaning (AIEC) Production Report.
     */
    protected function generateCleaningReport(string $startDate, string $endDate, ?string $station): array
    {
        $dateFormatted = $startDate === $endDate
            ? Carbon::parse($startDate)->format('d M Y')
            : Carbon::parse($startDate)->format('d/m/Y').' - '.Carbon::parse($endDate)->format('d/m/Y');

        $query = AircraftCleaning::whereDate('date', '>=', $startDate)->whereDate('date', '<=', $endDate);
        if ($station) {
            $query->where('station', $station);
        }
        $records = $query->get();

        $deep = $records->filter(fn ($r) => preg_match('/DEEP/i', $r->type ?? ''))->count();
        $ron = $records->filter(fn ($r) => preg_match('/RON/i', $r->type ?? ''))->count();
        $transit = $records->filter(fn ($r) => preg_match('/TRANSIT/i', $r->type ?? ''))->count();
        $total = $records->count();

        // Check station capability warnings
        $warnings = [];
        foreach ($records->groupBy('station') as $stName => $stList) {
            if ($stName && ! StationCapabilityService::hasCapability($stName)) {
                $warnings[] = "{$stName} ({$stList->count()} ac)";
            }
        }

        $out = [];
        $out[] = '*LION GROUP AIRCRAFT CABIN TECHNICIAN*';
        $out[] = '*AIRCRAFT CLEANING (AIEC) PRODUCTION REPORT*';
        $out[] = "📅 Periode  : {$dateFormatted}";
        $out[] = '📍 Station  : '.($station ?: 'All Stations (Nasional)');
        $out[] = '🕒 Waktu    : '.Carbon::now()->format('H:i').' WIB';
        $out[] = '========================================';
        $out[] = '';
        $out[] = "🧼 *TOTAL ARMADA DIBERSIHKAN: {$total} PESAWAT*";
        $out[] = "• Deep Clean : *{$deep}* pesawat";
        $out[] = "• RON Clean  : *{$ron}* pesawat";
        $out[] = "• Transit    : *{$transit}* pesawat";
        $out[] = '';

        if (! empty($warnings)) {
            $out[] = '⚠️ *PERINGATAN STATION DI LUAR HUB CAPABILITY:*';
            $out[] = '• Terdeteksi task di: '.implode(', ', $warnings);
            $out[] = '';
        }

        // Top Stations
        $topStations = $records->groupBy('station')->sortByDesc(fn ($g) => $g->count())->take(5);
        if ($topStations->isNotEmpty()) {
            $out[] = '📍 *STATION TERBANYAK:*';
            foreach ($topStations as $sName => $sList) {
                $out[] = "• {$sName}: {$sList->count()} pesawat";
            }
            $out[] = '';
        }

        $out[] = '========================================';
        $out[] = '_AIEC Cleaning Division - Bank Data Terpadu_';

        $evidences = $this->getEvidenceSamples($startDate, $endDate);

        return [
            'module' => 'cleaning',
            'title' => 'Laporan Produksi Aircraft Cleaning (AIEC)',
            'report_text' => implode("\n", $out),
            'evidence_count' => count($evidences),
            'evidence_samples' => $evidences,
        ];
    }

    /**
     * 5. CML Log / NSRDI Defect Report.
     */
    protected function generateCmlReport(string $startDate, string $endDate, ?string $station): array
    {
        $dateFormatted = $startDate === $endDate
            ? Carbon::parse($startDate)->format('d M Y')
            : Carbon::parse($startDate)->format('d/m/Y').' - '.Carbon::parse($endDate)->format('d/m/Y');

        $query = CmlLog::query()->withoutAfml()->whereDate('date', '>=', $startDate)->whereDate('date', '<=', $endDate);
        if ($station) {
            $query->where('station', $station);
        }
        $records = $query->get();

        $totalDefects = $records->count();
        $closed = $records->filter(fn (CmlLog $r) => strcasecmp((string) $r->status, 'Closed') === 0)->count();
        $open = $totalDefects - $closed;
        $rate = $totalDefects > 0 ? round(($closed / $totalDefects) * 100, 1) : 0;

        $korhubCounts = [];
        foreach ($records as $rec) {
            $kh = DailyReport::resolveOperationalKorhub((string) $rec->station);
            $korhubCounts[$kh] = ($korhubCounts[$kh] ?? 0) + 1;
        }
        ksort($korhubCounts);

        // Operator
        $operators = $records->groupBy(fn ($r) => strtoupper(substr($r->aircraft_registration ?? '', 0, 2)))
            ->map(fn ($g) => $g->count());

        $out = [];
        $out[] = '*LION GROUP AIRCRAFT CABIN TECHNICIAN*';
        $out[] = '*REKAPITULASI DEFECT CML & NSRDI*';
        $out[] = "📅 Periode : {$dateFormatted}";
        $out[] = '📍 Station : '.($station ?: 'All Stations (Nasional)');
        $out[] = '🕒 Waktu   : '.Carbon::now()->format('H:i').' WIB';
        $out[] = '========================================';
        $out[] = '';
        $out[] = "📌 *TOTAL TEMUAN DEFECT: {$totalDefects} KASUS*";
        $out[] = "• Closed : *{$closed}* ({$rate}%)";
        $out[] = "• Open   : *{$open}* item";
        $out[] = '';

        if (! empty($korhubCounts)) {
            $out[] = '🗺️ *DISTRIBUSI PER KORHUB:*';
            foreach ($korhubCounts as $khName => $khCnt) {
                $out[] = "• {$khName}: *{$khCnt}* item";
            }
            $out[] = '';
        }

        if ($operators->isNotEmpty()) {
            $out[] = '✈️ *DISTRIBUSI OPERATOR:*';
            foreach ($operators as $op => $c) {
                $opName = match ($op) {
                    'PK' => 'Lion Air / Batik / SAJ (PK)',
                    '9M' => 'Batik Air Malaysia (9M)',
                    'HS' => 'Thai Lion Air (HS)',
                    default => "Operator {$op}",
                };
                $out[] = "• {$opName}: *{$c}* defect";
            }
            $out[] = '';
        }

        $out[] = '========================================';
        $out[] = '_Cabin Defect & CML Logs - Bank Data Terpadu_';

        $evidences = $this->getEvidenceSamples($startDate, $endDate);

        return [
            'module' => 'cml',
            'title' => 'Rekapitulasi Defect CML & NSRDI',
            'report_text' => implode("\n", $out),
            'evidence_count' => count($evidences),
            'evidence_samples' => $evidences,
        ];
    }

    /**
     * Get evidence photo samples if available for attachment/reference.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function getEvidenceSamples(string $startDate, string $endDate): array
    {
        return EvidenceSubmission::whereBetween('created_at', [
            Carbon::parse($startDate)->startOfDay(),
            Carbon::parse($endDate)->endOfDay(),
        ])
            ->whereNotNull('cloud_url')
            ->latest()
            ->take(6)
            ->get(['id', 'doc_type', 'doc_no', 'cloud_url', 'raw_caption'])
            ->toArray();
    }
}

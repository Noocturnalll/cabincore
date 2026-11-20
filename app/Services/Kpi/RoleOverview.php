<?php

namespace App\Services\Kpi;

use App\Models\User;
use App\Support\DashboardScope;
use Carbon\Carbon;

/**
 * The first screen of each role: the KPIs it answers for this month, this week's production against capacity for
 * the stations it covers, and a short list of action points written from those numbers.
 */
class RoleOverview
{
    /** sections whose roles also follow the weekly production */
    private const PRODUCTION_SECTIONS = ['onduty', 'station', 'inspection', 'pembina'];

    /** page to open for a KPI */
    private const KPI_ROUTES = [
        'wo_closure' => 'modules.wo', 'station_wo_rate' => 'modules.wo', 'dmi_closure' => 'modules.dmi',
        'nsrdi_closure' => 'modules.nsrdi', 'station_nsrdi_rate' => 'modules.nsrdi', 'ict_closure' => 'modules.inspection.ict-findings',
        'dbi_aircraft' => 'modules.dbi', 'general_cleaning' => 'modules.cleaning.hub', 'dci_dce_rate' => 'modules.cleaning.hub',
        'mandatory_training' => 'hr.training', 'document_accuracy' => 'reports.document-accuracy', 'manpower_utilization' => 'kpi.dashboard',
    ];

    public function __construct(
        private ?KpiScorecard $scorecard = null,
        private ?WeeklyProduction $weekly = null,
        private ?AttentionList $attention = null,
    ) {
        $this->scorecard ??= app(KpiScorecard::class);
        $this->weekly ??= app(WeeklyProduction::class);
        $this->attention ??= app(AttentionList::class);
    }

    /** @return array<string, mixed> */
    public function build(User $user, ?Carbon $today = null): array
    {
        $today = ($today ?? now())->copy()->startOfDay();
        $stations = DashboardScope::for($user)->stations;
        $sections = KpiScorecard::sectionsFor($user);
        $month = (int) $today->month;

        $card = $this->scorecard->build((int) $today->year, $sections, $stations, $month);
        $kpis = [];
        foreach ($card as $sectionKey => $section) {
            foreach ($section['kpis'] as $key => $kpi) {
                $kpis[] = ['key' => $key, 'section' => $section['name'], 'route' => self::KPI_ROUTES[$key] ?? null] + $kpi + ['now' => $kpi['months'][$month]];
            }
        }

        $production = null;
        if (array_intersect($sections, self::PRODUCTION_SECTIONS)) {
            $production = [];
            foreach (WeeklyProduction::DOCS as $doc) {
                $production[$doc] = $this->weekly->build($doc, $today, $stations);
            }
        }

        return [
            'roles' => $user->getRoleNames()->all(),
            'stations' => $stations,
            'month' => $today->format('F Y'),
            'kpis' => $kpis,
            'production' => $production,
            'actions' => $this->actions($kpis, $production, $user, $stations, $today),
        ];
    }

    /** @return array<int, array{text: string, route: ?string, tone: string}> at most five, most urgent first */
    private function actions(array $kpis, ?array $production, User $user, ?array $stations, Carbon $today): array
    {
        $daysLeft = max(1, $today->daysInMonth - $today->day + 1);
        $misses = array_filter($kpis, fn ($k) => ($k['now']['status'] ?? null) === 'MISSES');
        usort($misses, fn ($a, $b) => ($a['now']['achievement'] ?? 0) <=> ($b['now']['achievement'] ?? 0));

        $out = [];
        foreach (array_slice($misses, 0, 3) as $k) {
            $value = $k['now']['value'];
            if ($k['unit'] === 'count') {
                $gap = max(0, (int) ceil($k['target'] - $value));
                $perDay = (int) ceil($gap / $daysLeft);
                $text = "{$k['name']}: {$this->num($value)} dari target {$this->num($k['target'])}. Kurang {$gap} dalam {$daysLeft} hari tersisa, perlu sekitar {$perDay} per hari.";
            } else {
                $gap = round($k['target'] - $value, 1);
                $text = "{$k['name']}: {$this->num($value)}% dari target {$this->num($k['target'])}%. Kurang {$gap} poin; tinjau item Open terbesar pada halaman terkait.";
            }
            $out[] = ['text' => $text, 'route' => $k['route'], 'tone' => 'red'];
        }

        if ($production) {
            foreach (array_slice($this->weekly->notes($production['NSRDI']), 1, 2) as $note) {
                $out[] = ['text' => 'NSRDI minggu ini. '.$note, 'route' => 'reports.weekly-production', 'tone' => 'yellow'];
            }
        }

        foreach (array_slice($this->attention->build($user, $stations), 0, 5 - count($out)) as $item) {
            $out[] = ['text' => "{$item['label']}: {$item['count']}.", 'route' => $item['route'], 'tone' => $item['tone']];
        }

        return array_slice($out, 0, 5);
    }

    private function num(float|int|null $v): string
    {
        return $v === null ? '-' : rtrim(rtrim(number_format((float) $v, 1), '0'), '.');
    }
}

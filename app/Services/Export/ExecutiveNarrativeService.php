<?php

namespace App\Services\Export;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Produces concise, executive-ready Indonesian narratives for Dashboard PDF and PPTX exports.
 * Always builds a zero-hallucination deterministic local narrative first, and optionally refines wording via Gemini API.
 */
class ExecutiveNarrativeService
{
    /**
     * Check whether a Gemini API key is configured in environment/config.
     */
    public function isGeminiConfigured(): bool
    {
        return filled(config('services.gemini.api_key'));
    }

    /**
     * Generate structured executive Indonesian prose from aggregated dashboard period data.
     *
     * @param  array<string, mixed>  $data
     * @return array{
     *     source: string,
     *     headline_summary: string,
     *     wins: array<int, string>,
     *     risks: array<int, string>,
     *     trend_insight: string,
     *     division_insight: string,
     *     station_insight: string,
     *     backlog_insight: string,
     *     support_insight: string,
     *     closing_note: string
     * }
     */
    public function build(array $data, bool $useAi = false): array
    {
        $local = $this->buildLocalNarrative($data);

        if (! $useAi || ! $this->isGeminiConfigured()) {
            return $local;
        }

        $aiRefined = $this->refineWithGemini($data, $local);

        return $aiRefined ?? $local;
    }

    /**
     * Build deterministic executive Indonesian narrative strictly grounded in computed metrics.
     *
     * @param  array<string, mixed>  $data
     * @return array{
     *     source: string,
     *     headline_summary: string,
     *     wins: array<int, string>,
     *     risks: array<int, string>,
     *     trend_insight: string,
     *     division_insight: string,
     *     station_insight: string,
     *     backlog_insight: string,
     *     support_insight: string,
     *     closing_note: string
     * }
     */
    private function buildLocalNarrative(array $data): array
    {
        $period = $data['period'] ?? [];
        $headline = $data['headline'] ?? [];
        $divisions = $data['divisions'] ?? [];
        $trend = $data['trend'] ?? [];
        $topPerformers = $data['top_performers'] ?? [];
        $attentionStations = $data['attention_stations'] ?? [];
        $backlog = $data['backlog'] ?? [];
        $support = $data['support_highlights'] ?? [];

        $label = (string) ($period['label'] ?? 'Periode Ini');
        $prevLabel = (string) ($period['previous_label'] ?? 'periode sebelumnya');
        $scope = (string) ($period['scope_label'] ?? 'Semua Station');

        $totalWork = (int) ($headline['total_work'] ?? 0);
        $totalClosed = (int) ($headline['total_closed'] ?? 0);
        $totalOpen = (int) ($headline['total_open'] ?? 0);
        $rate = (float) ($headline['closure_rate'] ?? 0.0);
        $deltaWork = (float) ($headline['delta_work_pct'] ?? 0.0);
        $deltaRate = (float) ($headline['delta_rate_pts'] ?? 0.0);

        $workDir = $deltaWork >= 0 ? 'naik' : 'turun';
        $rateDir = $deltaRate >= 0 ? 'meningkat' : 'menurun';

        $headlineSummary = $totalWork > 0
            ? sprintf(
                'Pada periode %s (%s), total beban kerja utama (WO, DMI, dan NSRDI CBM) tercatat %s item dengan %s selesai (closure rate %s%%). Dibandingkan %s, volume pekerjaan %s %s%% dan tingkat penyelesaian %s %s poin persentase.',
                $label,
                $scope,
                number_format($totalWork),
                number_format($totalClosed),
                $rate,
                $prevLabel,
                $workDir,
                abs($deltaWork),
                $rateDir,
                abs($deltaRate)
            )
            : sprintf(
                'Pada periode %s (%s), belum tercatat volume WO, DMI, atau NSRDI CBM yang masuk ke sistem. Pastikan sinkronisasi Daily Report dan DJA berjalan agar ringkasan performa terisi otomatis.',
                $label,
                $scope
            );

        $activeDivs = array_values(array_filter($divisions, static fn (array $d): bool => ((int) ($d['total'] ?? 0)) > 0));
        $hitDivs = array_values(array_filter($activeDivs, static fn (array $d): bool => ($d['status'] ?? '') === 'HIT'));
        $missDivs = array_values(array_filter($activeDivs, static fn (array $d): bool => ($d['status'] ?? '') === 'MISS'));

        $wins = [];
        if ($activeDivs !== []) {
            usort($activeDivs, static fn (array $a, array $b): int => $b['rate'] <=> $a['rate'] ?: $b['total'] <=> $a['total']);
            $bestDiv = $activeDivs[0];
            $wins[] = sprintf('%s menjadi divisi terbaik dengan closure rate %s%% (%s/%s item selesai).', $bestDiv['label'], $bestDiv['rate'], number_format((int) $bestDiv['closed']), number_format((int) $bestDiv['total']));
        } else {
            $wins[] = 'Struktur pelaporan lintas divisi siap dipakai begitu transaksi harian terinput.';
        }

        if ($topPerformers !== []) {
            $bestSta = $topPerformers[0];
            $wins[] = sprintf('Station %s memimpin eksekusi dengan closure rate %s%% dari %s pekerjaan.', $bestSta['station'], $bestSta['rate'], number_format((int) $bestSta['total']));
        } else {
            $wins[] = 'Tidak ada hambatan eksekusi besar yang menonjol pada distribusi station.';
        }

        $overdueClosed = (int) ($headline['overdue_closed_period'] ?? 0);
        $aiecTotal = (int) ($headline['aiec_total'] ?? 0);
        $wins[] = $overdueClosed > 0
            ? sprintf('%s dokumen NSRDI Overdue berhasil ditutup dan tersinkronkan dengan Daily Report sepanjang periode ini.', number_format($overdueClosed))
            : sprintf('AIEC Cleaning menyelesaikan %s layanan pesawat serta mendukung kesiapan kabin operasional.', number_format($aiecTotal));

        $risks = [];
        if ($missDivs !== []) {
            usort($missDivs, static fn (array $a, array $b): int => $a['rate'] <=> $b['rate']);
            $worstDiv = $missDivs[0];
            $risks[] = sprintf('%s berada di bawah target (%s%% vs %s%%) dengan %s item masih Open.', $worstDiv['label'], $worstDiv['rate'], $worstDiv['target'], number_format((int) $worstDiv['open']));
        } elseif ($totalOpen > 0) {
            $risks[] = sprintf('Masih terdapat %s pekerjaan Open yang perlu dikawal hingga tuntas pada shift berikutnya.', number_format($totalOpen));
        } else {
            $risks[] = 'Tidak ada divisi yang berada jauh di bawah target KPI pada periode ini.';
        }

        $holdReasons = $backlog['hold_reasons'] ?? [];
        if ($holdReasons !== []) {
            $topHold = $holdReasons[0];
            $risks[] = sprintf('Kendala dominan berasal dari kode %s (%s item atau %s%% dari backlog beralasan).', $topHold['code'], number_format((int) $topHold['count']), $topHold['share_pct']);
        } else {
            $risks[] = 'Pantau kelengkapan pengisian kode & remarks pada seluruh item berstatus Open.';
        }

        $pastDue = (int) ($backlog['nsrdi_overdue']['past_due'] ?? 0);
        if ($pastDue > 0) {
            $risks[] = sprintf('Terdapat %s dokumen NSRDI Overdue melewati batas jatuh tempo dari total %s open.', number_format($pastDue), number_format((int) ($backlog['nsrdi_overdue']['open'] ?? 0)));
        } elseif ($attentionStations !== []) {
            $attSta = $attentionStations[0];
            $risks[] = sprintf('Station %s memiliki backlog Open terbesar (%s item, rate %s%%).', $attSta['station'], number_format((int) $attSta['open']), $attSta['rate']);
        } else {
            $risks[] = 'Pastikan verifikasi due date NSRDI dilakukan rutin agar tidak muncul overdue baru.';
        }

        $trendTotals = $trend['total'] ?? [];
        $trendLabels = $trend['labels'] ?? [];
        if ($trendTotals !== [] && max($trendTotals) > 0) {
            $maxVal = max($trendTotals);
            $maxIdx = array_search($maxVal, $trendTotals, true);
            $peakLabel = $maxIdx !== false ? ($trendLabels[$maxIdx] ?? '-') : '-';
            $avgVal = round(array_sum($trendTotals) / count($trendTotals), 1);
            $trendInsight = sprintf(
                'Puncak aktivitas produksi terjadi pada %s dengan %s pekerjaan, sedangkan rata-rata per bucket %s berada di angka %s item. Konsistensi penyelesaian harian sangat menentukan pencapaian target akhir periode.',
                $peakLabel,
                number_format($maxVal),
                strtolower((string) ($trend['bucket_label'] ?? 'periode')),
                number_format($avgVal, 1)
            );
        } else {
            $trendInsight = 'Belum terdapat lonjakan aktivitas produksi pada jendela tren periode ini. Grafik akan menampilkan puncak volume serta kestabilan closure rate secara otomatis saat data masuk.';
        }

        $divisionInsight = sprintf(
            'Dari %d divisi aktif, %d divisi berhasil memenuhi target dan %d divisi masih memerlukan percepatan closing. Fokuskan koordinasi harian antara tim CBM, AIEC, dan Painting KORHUB 7 untuk menjaga keseimbangan output.',
            count($activeDivs),
            count($hitDivs),
            count($missDivs)
        );

        $stationInsight = ($topPerformers !== [] && $attentionStations !== [])
            ? sprintf(
                'Performa tertinggi dicapai oleh %s (%s%%), sedangkan perhatian operasional terbesar diarahkan ke %s (%s open) untuk menyeimbangkan distribusi manpower dan ketersediaan material.',
                $topPerformers[0]['station'],
                $topPerformers[0]['rate'],
                $attentionStations[0]['station'],
                number_format((int) $attentionStations[0]['open'])
            )
            : 'Distribusi performa station relatif merata pada periode ini. Pertahankan kedisiplinan feedback plan STA agar setiap station menyelesaikan penugasan tepat waktu.';

        $aging = $backlog['aging'] ?? [];
        $over7 = (int) (($aging[2]['count'] ?? 0) + ($aging[3]['count'] ?? 0));
        $backlogInsight = sprintf(
            'Saat ini terdapat %s pekerjaan Open yang telah melewati usia 7 hari (termasuk %s item >14 hari). Status NSRDI Overdue tercatat %s open dengan %s melewati jatuh tempo dan %s berhasil ditutup selama periode ini.',
            number_format($over7),
            number_format((int) ($aging[3]['count'] ?? 0)),
            number_format((int) ($backlog['nsrdi_overdue']['open'] ?? 0)),
            number_format($pastDue),
            number_format($overdueClosed)
        );

        $aiecMix = $support['aiec_breakdown'] ?? [];
        $supportInsight = sprintf(
            'Aktivitas AIEC mencakup Transit (%s), GCI (%s), DCI (%s), dan DCE (%s), sementara Painting KORHUB 7 mencatat %s pekerjaan (%s schedule / %s unschedule). Layanan pendukung juga mencatat %s DBI, %s temuan ICT, dan %s WO Fumigasi.',
            number_format((int) ($aiecMix['Transit'] ?? 0)),
            number_format((int) ($aiecMix['General (GCI)'] ?? 0)),
            number_format((int) ($aiecMix['DCI'] ?? 0)),
            number_format((int) ($aiecMix['DCE'] ?? 0)),
            number_format((int) ($headline['painting_total'] ?? 0)),
            number_format((int) ($support['painting_schedule'] ?? 0)),
            number_format((int) ($support['painting_unschedule'] ?? 0)),
            number_format((int) ($support['dbi_count'] ?? 0)),
            number_format((int) ($support['ict_total'] ?? 0)),
            number_format((int) ($support['fumigation_total'] ?? 0))
        );

        $closingNote = 'Prioritas periode berikutnya: percepat penyelesaian backlog aging >7 hari, tuntaskan dokumen NSRDI past due melalui cross-check Daily Report, dan jaga pencapaian seluruh divisi di atas target KPI.';

        return [
            'source' => 'local',
            'headline_summary' => $headlineSummary,
            'wins' => array_slice($wins, 0, 3),
            'risks' => array_slice($risks, 0, 3),
            'trend_insight' => $trendInsight,
            'division_insight' => $divisionInsight,
            'station_insight' => $stationInsight,
            'backlog_insight' => $backlogInsight,
            'support_insight' => $supportInsight,
            'closing_note' => $closingNote,
        ];
    }

    /**
     * Refine the executive prose via Gemini REST API while preserving exact factual metrics.
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $local
     * @return array<string, mixed>|null
     */
    private function refineWithGemini(array $data, array $local): ?array
    {
        $apiKey = (string) config('services.gemini.api_key');
        $model = (string) config('services.gemini.model', 'gemini-2.5-flash');
        $timeout = max(5, min(30, (int) config('services.gemini.timeout', 15)));

        $compactFacts = [
            'period' => $data['period'] ?? [],
            'headline' => $data['headline'] ?? [],
            'divisions' => array_map(static fn (array $d): array => [
                'label' => $d['label'],
                'total' => $d['total'],
                'closed' => $d['closed'],
                'open' => $d['open'],
                'rate' => $d['rate'],
                'target' => $d['target'],
                'status' => $d['status'],
            ], $data['divisions'] ?? []),
            'top_performers' => $data['top_performers'] ?? [],
            'attention_stations' => $data['attention_stations'] ?? [],
            'backlog' => $data['backlog'] ?? [],
            'draft' => $local,
        ];

        $prompt = "Anda adalah konsultan pelaporan eksekutif penerbangan untuk manajemen Batam Aero Technic (Cluster Cabin Maintenance). "
            ."Poles draf narasi laporan berikut dalam Bahasa Indonesia profesional, tajam, ringkas, dan mudah dipahami atasan. "
            ."ATURAN WAJIB: JANGAN mengubah, mengarang, atau menghapus angka statistik dari data JSON. "
            ."Kembalikan HANYA objek JSON valid dengan key persis: headline_summary (string), wins (array 3 string), risks (array 3 string), "
            ."trend_insight (string), division_insight (string), station_insight (string), backlog_insight (string), support_insight (string), closing_note (string).\n\n"
            .'DATA: '.json_encode($compactFacts, JSON_UNESCAPED_UNICODE);

        try {
            $endpoint = sprintf(
                'https://generativelanguage.googleapis.com/v1beta/models/%s:generateContent',
                urlencode($model)
            );

            $response = Http::withHeaders([
                'x-goog-api-key' => $apiKey,
            ])
                ->timeout($timeout)
                ->connectTimeout(5)
                ->post($endpoint, [
                    'contents' => [
                        [
                            'parts' => [['text' => $prompt]],
                        ],
                    ],
                    'generationConfig' => [
                        'temperature' => 0.3,
                        'responseMimeType' => 'application/json',
                    ],
                ]);

            if (! $response->successful()) {
                Log::warning('Gemini executive narrative returned non-2xx', ['status' => $response->status()]);

                return null;
            }

            $text = (string) $response->json('candidates.0.content.parts.0.text', '');
            $parsed = json_decode($text, true);
            if (! is_array($parsed)) {
                Log::warning('Gemini executive narrative returned invalid JSON');

                return null;
            }

            $stringKeys = ['headline_summary', 'trend_insight', 'division_insight', 'station_insight', 'backlog_insight', 'support_insight', 'closing_note'];
            foreach ($stringKeys as $key) {
                if (! isset($parsed[$key]) || ! is_string($parsed[$key]) || trim($parsed[$key]) === '') {
                    return null;
                }
            }

            if (! isset($parsed['wins']) || ! is_array($parsed['wins']) || count($parsed['wins']) === 0) {
                return null;
            }
            if (! isset($parsed['risks']) || ! is_array($parsed['risks']) || count($parsed['risks']) === 0) {
                return null;
            }

            return [
                'source' => 'gemini',
                'headline_summary' => trim($parsed['headline_summary']),
                'wins' => array_slice(array_values(array_map(static fn ($s): string => trim((string) $s), $parsed['wins'])), 0, 3),
                'risks' => array_slice(array_values(array_map(static fn ($s): string => trim((string) $s), $parsed['risks'])), 0, 3),
                'trend_insight' => trim($parsed['trend_insight']),
                'division_insight' => trim($parsed['division_insight']),
                'station_insight' => trim($parsed['station_insight']),
                'backlog_insight' => trim($parsed['backlog_insight']),
                'support_insight' => trim($parsed['support_insight']),
                'closing_note' => trim($parsed['closing_note']),
            ];
        } catch (\Throwable $e) {
            Log::warning('Gemini executive narrative failed, falling back to local', ['error' => $e->getMessage()]);

            return null;
        }
    }
}

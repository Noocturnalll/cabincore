<?php

namespace App\Services\Ict;

use App\Models\CmlLog;
use App\Models\IctFinding;
use App\Models\NsrdiLog;
use App\Models\SelfAudit;
use App\Models\SelfAuditDefect;
use App\Models\WoLog;
use App\Services\Acsc\AcscDefectStatusResolver;
use App\Services\Acsc\AcscInspectionService;
use App\Services\Master\MasterSettings;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Mencocokkan temuan inspeksi (ICT PI / QAA / SELF_AUDIT) dengan dokumen CML / NSRDI dari Daily Report.
 *
 * Satu temuan dicocokkan dengan nomor pesawat yang sama dan kemiripan deskripsi (>= 85%).
 * Mendukung hierarki Peak Document (ICT -> CML -> NSRDI):
 * - Jika berhenti di CML -> tampilkan No. CML.
 * - Jika dari CML di-defer ke NSRDI (atau ada NSRDI yang cocok >= 85%) -> tampilkan No. NSRDI sebagai Peak Document.
 * - Begitu nomor dokumen keluar, status ICT menjadi Closed (inspeksi selesai) walaupun doc_status masih Open.
 * - Saat Daily Report mengupdate status CML/NSRDI dari Open ke Closed, doc_status ikut terupdate dan Score Rate pesawat dihitung ulang.
 *
 * @phpstan-type Document array{source: string, number: string, date: string|null, closed: string|null, status: string, station: string|null, defer: string|null, text: string, tokens: array<int, string>}
 */
class IctFindingMatcher
{
    private const SIMILAR_TEXT_LIMIT = 400;

    private const MIN_CONTAINED_LENGTH = 12;

    private const MIN_WO_DESCRIPTION_LENGTH = 25;

    /**
     * @param  Collection<int, IctFinding>|null  $findings  null = semua temuan
     * @return array{matched: int, refreshed: int, hinted: int}
     */
    public function run(?Collection $findings = null): array
    {
        $documents = $this->loadDocuments();
        $stats = ['matched' => 0, 'refreshed' => 0, 'hinted' => 0];
        $affectedRegistrations = [];

        $process = function (IctFinding $finding) use ($documents, &$stats, &$affectedRegistrations): void {
            $changed = $this->process($finding, $documents, $stats);
            if ($changed && $finding->aircraft_registration) {
                $affectedRegistrations[strtoupper(trim($finding->aircraft_registration))] = true;
            }
        };

        if ($findings !== null) {
            $findings->each($process);
        } else {
            IctFinding::query()->chunkById(500, fn (Collection $chunk) => $chunk->each($process));
        }

        if ($affectedRegistrations !== []) {
            $acscService = app(AcscInspectionService::class);
            foreach (array_keys($affectedRegistrations) as $reg) {
                $acscService->recalculateAircraftFromIct($reg);
            }
        }

        return $stats;
    }

    public static function normalizeRegistration(?string $registration): string
    {
        return strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', (string) $registration));
    }

    public static function normalizeText(?string $text): string
    {
        $clean = preg_replace('/[^A-Z0-9]+/', ' ', strtoupper((string) $text));

        return trim((string) $clean);
    }

    /**
     * Kemiripan dua deskripsi, 0 sampai 100.
     */
    public function similarity(string $a, string $b): int
    {
        $a = self::normalizeText($a);
        $b = self::normalizeText($b);
        if ($a === '' || $b === '') {
            return 0;
        }

        $short = strlen($a) <= strlen($b) ? $a : $b;
        $long = $short === $a ? $b : $a;
        if (strlen($short) >= self::MIN_CONTAINED_LENGTH && str_contains($long, $short)) {
            return 100;
        }

        $tokensA = array_unique(explode(' ', $a));
        $tokensB = array_unique(explode(' ', $b));
        $common = count(array_intersect($tokensA, $tokensB));

        $dice = 2 * $common / (count($tokensA) + count($tokensB)) * 100;
        $shortestSet = min(count($tokensA), count($tokensB));
        $overlap = $shortestSet >= (int) config('ict.min_tokens_for_overlap', 3) ? $common / $shortestSet * 100 : 0;

        similar_text(substr($a, 0, self::SIMILAR_TEXT_LIMIT), substr($b, 0, self::SIMILAR_TEXT_LIMIT), $percent);

        return (int) round(max($dice, $overlap, $percent));
    }

    /**
     * @param  array{byRegistration: array<string, array<int, array<string, mixed>>>, bySource: array<string, array<string, mixed>>, byCanonical: array<string, array<string, mixed>>, nsrdiByDeferCml: array<string, array<string, mixed>>}  $documents
     * @param  array{matched: int, refreshed: int, hinted: int}  $stats
     */
    private function process(IctFinding $finding, array $documents, array &$stats): bool
    {
        $regKey = self::normalizeRegistration($finding->aircraft_registration);
        if ($regKey === '') {
            return false;
        }

        $candidates = $documents['byRegistration'][$regKey] ?? [];
        $threshold = (int) app(MasterSettings::class)->operationalRule('ICT_MATCH_THRESHOLD', (int) config('ict.match_threshold', 85));

        // Jika sudah memiliki no_doc CML atau NSRDI sebelumnya
        if ($finding->hasPeakDocument()) {
            $currentDoc = $documents['bySource'][$finding->doc_source.'|'.$finding->no_doc]
                ?? $documents['byCanonical'][$finding->doc_source.'|'.AcscDefectStatusResolver::canonicalDocNo($finding->no_doc)]
                ?? null;

            // Cek apakah dari CML di-defer ke NSRDI (Peak Document Promotion: CML -> NSRDI)
            if ($finding->doc_source === 'CML') {
                $promotedNsrdi = $this->findPromotedNsrdiForCml($finding, $finding->no_doc, $candidates, $documents['nsrdiByDeferCml'], $threshold);
                if ($promotedNsrdi !== null) {
                    $previousCmlNo = $finding->no_doc;
                    $this->apply($finding, $promotedNsrdi, $promotedNsrdi['_match_score'] ?? $finding->match_score);
                    $finding->defer = $previousCmlNo;
                    if ($finding->isDirty()) {
                        $stats['refreshed']++;
                        $finding->save();
                        $this->syncSelfAuditDefect($finding);

                        return true;
                    }
                }
            }

            if ($currentDoc !== null) {
                $existingDefer = $finding->defer;
                $this->apply($finding, $currentDoc, $finding->match_score);
                if ($existingDefer && ! $finding->defer) {
                    $finding->defer = $existingDefer;
                }
                if ($finding->isDirty()) {
                    $stats['refreshed']++;
                    $finding->save();
                    $this->syncSelfAuditDefect($finding);

                    return true;
                }
            }

            return false;
        }

        // Dokumen yang menyebut nomor temuan ini, contoh "REFF FINDING CBM-JT 16785", tidak perlu kemiripan teks
        $referenced = $this->findReferencedDocument($finding, $candidates);
        if ($referenced !== null) {
            $this->apply($finding, $referenced, 100);
            $stats['matched']++;
            $finding->save();
            $this->syncSelfAuditDefect($finding);

            return true;
        }

        // Cari dokumen terbaik (prioritaskan Peak Document NSRDI bila CML di-defer ke NSRDI atau keduanya >= threshold)
        [$best, $score, $deferredFromCml] = $this->findBestPeakDocument($finding, $candidates, $documents['nsrdiByDeferCml'], $threshold);

        if ($best !== null && $score >= $threshold) {
            $this->apply($finding, $best, $score);
            if ($deferredFromCml !== null) {
                $finding->defer = $deferredFromCml;
            }
            $stats['matched']++;
            $finding->save();
            $this->syncSelfAuditDefect($finding);

            return true;
        }

        $hintThreshold = (int) app(MasterSettings::class)->operationalRule('ICT_HINT_THRESHOLD', (int) config('ict.hint_threshold', 70));
        $hint = $best !== null && $score >= $hintThreshold
            ? sprintf('%s %s (%d%%)', $best['source'], $best['number'], $score)
            : null;

        if ($hint !== null) {
            $stats['hinted']++;
        }
        if ($finding->match_hint !== $hint) {
            $finding->match_hint = $hint;
            $finding->save();
        }

        return false;
    }

    /**
     * Cari dokumen pada pesawat yang sama yang menyebut NO_REC / NOMOR temuan ini. NSRDI didahulukan dari CML.
     *
     * @param  array<int, array<string, mixed>>  $candidates
     * @return array<string, mixed>|null
     */
    private function findReferencedDocument(IctFinding $finding, array $candidates): ?array
    {
        $numbers = array_filter([$finding->no_rec, $finding->nomor], fn (?string $number) => $number !== null && $number !== '');
        if ($numbers === []) {
            return null;
        }

        $referenced = array_values(array_filter($candidates, fn (array $document) => in_array($document['reference'], $numbers, true)));
        usort($referenced, fn (array $a, array $b) => ($a['source'] === 'NSRDI' ? 0 : 1) <=> ($b['source'] === 'NSRDI' ? 0 : 1));

        return $referenced[0] ?? null;
    }

    private static function extractFindingReference(string $description): ?string
    {
        return preg_match('/\bREFF?\b[^\n]*?\bFINDINGS?\b[^0-9\n]*(\d{4,})/i', $description, $match) ? $match[1] : null;
    }

    /**
     * Cek apakah suatu CML sudah di-defer menjadi NSRDI.
     *
     * @param  array<int, array<string, mixed>>  $candidates
     * @param  array<string, array<string, mixed>>  $nsrdiByDeferCml
     * @return array<string, mixed>|null
     */
    private function findPromotedNsrdiForCml(
        IctFinding $finding,
        string $cmlNo,
        array $candidates,
        array $nsrdiByDeferCml,
        int $threshold
    ): ?array {
        $canonicalCml = AcscDefectStatusResolver::canonicalDocNo($cmlNo);

        // 1. Cek NSRDI yang kolom defer-nya langsung menunjuk ke nomor CML tersebut
        if ($canonicalCml !== '' && isset($nsrdiByDeferCml[$canonicalCml])) {
            $doc = $nsrdiByDeferCml[$canonicalCml];
            $doc['_match_score'] = 100;

            return $doc;
        }

        // 2. Cek apakah ada NSRDI pada registrasi yang sama dengan kecocokan deskripsi >= 85%
        $nsrdiCandidates = array_values(array_filter($candidates, fn (array $c) => $c['source'] === 'NSRDI'));
        [$bestNsrdi, $nsrdiScore] = $this->findBest($finding, $nsrdiCandidates);
        if ($bestNsrdi !== null && $nsrdiScore >= $threshold) {
            $bestNsrdi['_match_score'] = $nsrdiScore;

            return $bestNsrdi;
        }

        return null;
    }

    /**
     * Pilih Peak Document terbaik:
     * - Jika ada CML yang cocok >= 85% DAN CML tersebut di-defer ke NSRDI (atau ada NSRDI yang juga cocok >= 85%), maka pilih NSRDI sebagai Peak Document dan simpan nomor CML di defer.
     *
     * @param  array<int, array<string, mixed>>  $candidates
     * @param  array<string, array<string, mixed>>  $nsrdiByDeferCml
     * @return array{0: array<string, mixed>|null, 1: int, 2: string|null}
     */
    private function findBestPeakDocument(
        IctFinding $finding,
        array $candidates,
        array $nsrdiByDeferCml,
        int $threshold
    ): array {
        $cmlCandidates = array_values(array_filter($candidates, fn (array $c) => $c['source'] === 'CML'));
        $nsrdiCandidates = array_values(array_filter($candidates, fn (array $c) => $c['source'] === 'NSRDI'));

        [$bestCml, $cmlScore] = $this->findBest($finding, $cmlCandidates);
        [$bestNsrdi, $nsrdiScore] = $this->findBest($finding, $nsrdiCandidates);

        // Jika ada CML yang memenuhi threshold, cek apakah CML tersebut di-defer ke NSRDI
        if ($bestCml !== null && $cmlScore >= $threshold) {
            $canonicalCml = AcscDefectStatusResolver::canonicalDocNo($bestCml['number']);
            if ($canonicalCml !== '' && isset($nsrdiByDeferCml[$canonicalCml])) {
                return [$nsrdiByDeferCml[$canonicalCml], max($cmlScore, $nsrdiScore, 100), $bestCml['number']];
            }

            // Jika NSRDI juga memenuhi threshold (>= 85%), NSRDI adalah status puncak (Peak Document)
            if ($bestNsrdi !== null && $nsrdiScore >= $threshold) {
                return [$bestNsrdi, $nsrdiScore, $bestCml['number']];
            }

            return [$bestCml, $cmlScore, null];
        }

        // Jika langsung ke NSRDI (>= 85%)
        if ($bestNsrdi !== null && $nsrdiScore >= $threshold) {
            return [$bestNsrdi, $nsrdiScore, $bestNsrdi['defer'] ?? null];
        }

        // WO (AIEC) hanya dipakai bila tidak ada CML / NSRDI yang cocok
        $woCandidates = array_values(array_filter($candidates, fn (array $c) => $c['source'] === 'WO'));
        [$bestWo, $woScore] = $this->findBest($finding, $woCandidates);
        if ($bestWo !== null && $woScore >= $threshold) {
            return [$bestWo, $woScore, null];
        }

        // Di bawah threshold (untuk match_hint)
        if ($nsrdiScore >= $cmlScore) {
            return [$bestNsrdi, $nsrdiScore, null];
        }

        return [$bestCml, $cmlScore, null];
    }

    /**
     * @param  array<int, array<string, mixed>>  $candidates
     * @return array{0: array<string, mixed>|null, 1: int}
     */
    private function findBest(IctFinding $finding, array $candidates): array
    {
        $findingDate = $this->toDate($finding->date) ?? $this->toDate($finding->perform_date);
        $lookbackDays = (int) app(MasterSettings::class)->operationalRule('ICT_LOOKBACK_DAYS', (int) config('ict.doc_lookback_days', 3));
        $earliest = $findingDate?->copy()->subDays($lookbackDays);

        $best = null;
        $bestScore = 0;
        $bestGap = PHP_INT_MAX;

        foreach ($candidates as $document) {
            $documentDate = $this->toDate($document['date']);
            if ($earliest !== null && $documentDate !== null && $documentDate->lt($earliest)) {
                continue;
            }

            $score = $this->similarity((string) $finding->defect_description, $document['text']);
            if ($score === 0) {
                continue;
            }

            $gap = $findingDate !== null && $documentDate !== null ? (int) abs($findingDate->diffInDays($documentDate)) : PHP_INT_MAX - 1;
            if ($score > $bestScore || ($score === $bestScore && $gap < $bestGap)) {
                $best = $document;
                $bestScore = $score;
                $bestGap = $gap;
            }
        }

        return [$best, $bestScore];
    }

    /**
     * @param  array<string, mixed>  $document
     */
    private function apply(IctFinding $finding, array $document, ?int $score): void
    {
        $finding->no_doc = $document['number'];
        $finding->doc_source = $document['source'];
        $finding->doc_status = $document['status'];
        $finding->closed_date_doc = $document['closed'];
        $finding->closed_sta = $document['station'];
        if (! empty($document['defer'])) {
            $finding->defer = $document['defer'];
        }
        $finding->match_score = $score;
        $finding->match_hint = null;
        if (! $finding->matched_at) {
            $finding->matched_at = now();
        }

        // Dokumen sudah terbit: inspeksi selesai (ICT Closed), walaupun dokumennya sendiri masih Open
        $finding->status = 'Closed';
        if (! $finding->closed_date) {
            $finding->closed_date = $document['date'] ?? now()->toDateString();
        }
    }

    /**
     * Sinkronkan status ke SelfAuditDefect dan SelfAudit apabila temuan berasal dari Self Audit.
     */
    private function syncSelfAuditDefect(IctFinding $finding): void
    {
        $defect = SelfAuditDefect::where('ict_finding_id', $finding->id)->first();
        if (! $defect) {
            return;
        }

        // Begitu ICT memiliki dokumen (CML/NSRDI) atau ditutup, SelfAuditDefect status menjadi Closed
        $newStatus = $finding->status === 'Closed' ? 'Closed' : 'Open';
        if ($defect->status !== $newStatus) {
            $defect->update([
                'status' => $newStatus,
                'closed_at' => $newStatus === 'Closed' ? ($defect->closed_at ?? now()) : null,
                'closed_by' => $newStatus === 'Closed' ? ($defect->closed_by ?? ($finding->doc_source ? "Deferred to {$finding->doc_source} {$finding->no_doc}" : 'System')) : null,
            ]);

            $openCount = SelfAuditDefect::where('self_audit_id', $defect->self_audit_id)
                ->where('status', '!=', 'Closed')
                ->count();

            SelfAudit::where('id', $defect->self_audit_id)->update([
                'status' => $openCount === 0 ? 'Resolved' : 'Defect Found',
            ]);
        }
    }

    /**
     * @return array{byRegistration: array<string, array<int, array<string, mixed>>>, bySource: array<string, array<string, mixed>>, byCanonical: array<string, array<string, mixed>>, nsrdiByDeferCml: array<string, array<string, mixed>>}
     */
    private function loadDocuments(): array
    {
        $byRegistration = [];
        $bySource = [];
        $byCanonical = [];
        $nsrdiByDeferCml = [];

        $add = function (array $document, ?string $registration) use (&$byRegistration, &$bySource, &$byCanonical, &$nsrdiByDeferCml): void {
            if ($document['number'] === '' || $document['text'] === '') {
                return;
            }
            $regKey = self::normalizeRegistration($registration);
            $document['reference'] = self::extractFindingReference($document['text']);
            $byRegistration[$regKey][] = $document;

            $sourceKey = $document['source'].'|'.$document['number'];
            // Jika ada duplikat nomor dokumen di Daily Report, utamakan yang berstatus Closed
            if (! isset($bySource[$sourceKey]) || $document['status'] === 'Closed') {
                $bySource[$sourceKey] = $document;
            }

            $canonicalNo = AcscDefectStatusResolver::canonicalDocNo($document['number']);
            if ($canonicalNo !== '') {
                $canonicalKey = $document['source'].'|'.$canonicalNo;
                if (! isset($byCanonical[$canonicalKey]) || $document['status'] === 'Closed') {
                    $byCanonical[$canonicalKey] = $document;
                }
            }

            if ($document['source'] === 'NSRDI' && ! empty($document['defer'])) {
                $deferCanonical = AcscDefectStatusResolver::canonicalDocNo((string) $document['defer']);
                if ($deferCanonical !== '') {
                    if (! isset($nsrdiByDeferCml[$deferCanonical]) || $document['status'] === 'Closed') {
                        $nsrdiByDeferCml[$deferCanonical] = $document;
                    }
                }
            }
        };

        NsrdiLog::query()
            ->whereNotNull('nsrdi_number')
            ->get(['nsrdi_number', 'aircraft_registration', 'description', 'status', 'report_date', 'plan_date', 'close_date', 'act_station', 'plan_station', 'defer'])
            ->each(fn (NsrdiLog $log) => $add([
                'source' => 'NSRDI',
                'number' => trim((string) $log->nsrdi_number),
                'date' => $this->toDate($log->report_date ?? $log->plan_date)?->toDateString(),
                'closed' => $this->toDate($log->close_date)?->toDateString(),
                'status' => strcasecmp((string) $log->status, 'closed') === 0 ? 'Closed' : 'Open',
                'station' => $log->act_station ?: $log->plan_station,
                'defer' => $log->defer ?: null,
                'text' => (string) $log->description,
            ], $log->aircraft_registration));

        CmlLog::query()
            ->whereNotNull('no_doc')
            ->get(['no_doc', 'aircraft_registration', 'description', 'status', 'date', 'station'])
            ->each(function (CmlLog $log) use ($add): void {
                $isClosed = strcasecmp((string) $log->status, 'closed') === 0;
                $date = $this->toDate($log->date)?->toDateString();
                $add([
                    'source' => 'CML',
                    'number' => trim((string) $log->no_doc),
                    'date' => $date,
                    'closed' => $isClosed ? $date : null,
                    'status' => $isClosed ? 'Closed' : 'Open',
                    'station' => $log->station ?: null,
                    'defer' => null,
                    'text' => (string) $log->description,
                ], $log->aircraft_registration);
            });

        WoLog::query()
            ->whereNotNull('wo_number')
            ->get(['wo_number', 'aircraft_registration', 'description', 'status', 'date', 'close_date', 'act_station', 'plan_station'])
            ->each(function (WoLog $log) use ($add): void {
                // Deskripsi WO yang terlalu pendek, contoh "DEEP CLEANING", bisa cocok dengan temuan apa pun
                if (strlen(trim((string) $log->description)) < self::MIN_WO_DESCRIPTION_LENGTH) {
                    return;
                }

                $add([
                    'source' => 'WO',
                    'number' => trim((string) $log->wo_number),
                    'date' => $this->toDate($log->date)?->toDateString(),
                    'closed' => $this->toDate($log->close_date)?->toDateString(),
                    'status' => strcasecmp((string) $log->status, 'closed') === 0 ? 'Closed' : 'Open',
                    'station' => $log->act_station ?: $log->plan_station,
                    'defer' => null,
                    'text' => (string) $log->description,
                ], $log->aircraft_registration);
            });

        return [
            'byRegistration' => $byRegistration,
            'bySource' => $bySource,
            'byCanonical' => $byCanonical,
            'nsrdiByDeferCml' => $nsrdiByDeferCml,
        ];
    }

    private function toDate(mixed $value): ?Carbon
    {
        if ($value === null || $value === '') {
            return null;
        }

        try {
            return Carbon::parse($value)->startOfDay();
        } catch (\Throwable) {
            return null;
        }
    }
}

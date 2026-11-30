<?php

namespace App\Services\Ict;

use App\Models\IctFinding;
use App\Services\Master\MasterSettings;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Membandingkan temuan QAA (Quality corporate) dengan temuan tim sendiri (PI dan Self Audit) pada pesawat yang sama.
 *
 * File QAA tidak punya tanggal, jadi selisih hari hanya dihitung untuk temuan QAA yang memang punya tanggal.
 */
class QaaOverlapService
{
    private const OWN_CATEGORIES = ['PI', 'SELF_AUDIT'];

    public function __construct(private IctFindingMatcher $matcher) {}

    /**
     * @return array{total: int, also_found: int}
     */
    public function run(): array
    {
        $ownByRegistration = $this->ownFindingsByRegistration();
        $threshold = (int) app(MasterSettings::class)->operationalRule('ICT_MATCH_THRESHOLD', (int) config('ict.match_threshold', 85));
        $total = 0;
        $alsoFound = 0;

        IctFinding::where('category', 'QAA')->chunkById(500, function (Collection $findings) use ($ownByRegistration, $threshold, &$total, &$alsoFound): void {
            foreach ($findings as $finding) {
                $total++;
                [$best, $score] = $this->bestOwnFinding($finding, $ownByRegistration, $threshold);

                $finding->own_finding_id = $best?->id;
                $finding->own_finding_score = $best ? $score : null;
                $finding->own_finding_lead_days = $best ? $this->leadDays($finding, $best) : null;
                if ($finding->isDirty()) {
                    $finding->save();
                }

                if ($best !== null) {
                    $alsoFound++;
                }
            }
        });

        return ['total' => $total, 'also_found' => $alsoFound];
    }

    /**
     * @return array{total: int, also_found: int, percent: float, average_lead_days: float|null, not_audited: array<int, string>}
     */
    public function summary(): array
    {
        $qaa = IctFinding::where('category', 'QAA')->get(['aircraft_registration', 'own_finding_id', 'own_finding_lead_days']);
        $total = $qaa->count();
        $alsoFound = $qaa->whereNotNull('own_finding_id')->count();
        $leadDays = $qaa->whereNotNull('own_finding_lead_days')->pluck('own_finding_lead_days');

        $ownRegistrations = IctFinding::whereIn('category', self::OWN_CATEGORIES)
            ->distinct()
            ->pluck('aircraft_registration')
            ->map(fn (?string $registration) => IctFindingMatcher::normalizeRegistration($registration))
            ->flip();

        $notAudited = $qaa->pluck('aircraft_registration')
            ->filter()
            ->unique(fn (string $registration) => IctFindingMatcher::normalizeRegistration($registration))
            ->reject(fn (string $registration) => $ownRegistrations->has(IctFindingMatcher::normalizeRegistration($registration)))
            ->sort()
            ->values()
            ->all();

        return [
            'total' => $total,
            'also_found' => $alsoFound,
            'percent' => $total > 0 ? round($alsoFound / $total * 100, 1) : 0.0,
            'average_lead_days' => $leadDays->isNotEmpty() ? round($leadDays->avg(), 1) : null,
            'not_audited' => $notAudited,
        ];
    }

    /**
     * @return Collection<string, Collection<int, IctFinding>>
     */
    private function ownFindingsByRegistration(): Collection
    {
        return IctFinding::whereIn('category', self::OWN_CATEGORIES)
            ->get(['id', 'aircraft_registration', 'defect_description', 'date', 'perform_date'])
            ->groupBy(fn (IctFinding $finding) => IctFindingMatcher::normalizeRegistration($finding->aircraft_registration));
    }

    /**
     * @param  Collection<string, Collection<int, IctFinding>>  $ownByRegistration
     * @return array{0: IctFinding|null, 1: int}
     */
    private function bestOwnFinding(IctFinding $finding, Collection $ownByRegistration, int $threshold): array
    {
        $registration = IctFindingMatcher::normalizeRegistration($finding->aircraft_registration);
        if ($registration === '') {
            return [null, 0];
        }

        $best = null;
        $bestScore = 0;

        foreach ($ownByRegistration->get($registration, collect()) as $own) {
            $score = $this->matcher->similarity((string) $finding->defect_description, (string) $own->defect_description);
            if ($score < $threshold) {
                continue;
            }

            $isEarlierTie = $score === $bestScore && $best !== null && $this->foundOn($own)?->lt($this->foundOn($best) ?? $this->foundOn($own));
            if ($score > $bestScore || $isEarlierTie) {
                $best = $own;
                $bestScore = $score;
            }
        }

        return [$best, $bestScore];
    }

    private function leadDays(IctFinding $qaa, IctFinding $own): ?int
    {
        $qaaDate = $qaa->date ? Carbon::parse($qaa->date) : null;
        $ownDate = $this->foundOn($own);
        if ($qaaDate === null || $ownDate === null) {
            return null;
        }

        return (int) $ownDate->startOfDay()->diffInDays($qaaDate->startOfDay(), false);
    }

    private function foundOn(IctFinding $finding): ?Carbon
    {
        $date = $finding->date ?: $finding->perform_date;

        return $date ? Carbon::parse($date) : null;
    }
}

<?php

namespace App\Services\Rotation;

use App\Livewire\Modules\Lgt\Index as LgtIndex;
use App\Models\LgtRecord;
use App\Models\Rotation;
use App\Services\Audit\AocResolver;
use Carbon\Carbon;

/**
 * Extracts consecutive flight legs from uploaded Aircraft Rotation Excel workbooks
 * and detects Long Ground Time candidates specifically for Batik Air (ID) when ground time >= 90 minutes.
 */
class RotationLgtSyncService
{
    public const BATIK_AIR_CODE = 'ID';

    public const BATIK_AIR_MIN_GROUND_MINUTES = 90;

    /** @var array<string, string> */
    private const MONTH_MAP = [
        'JAN' => '01', 'JANUARI' => '01', 'JANUARY' => '01',
        'FEB' => '02', 'FEBRUARI' => '02', 'FEBRUARY' => '02', 'PEB' => '02',
        'MAR' => '03', 'MARET' => '03', 'MARCH' => '03',
        'APR' => '04', 'APRIL' => '04',
        'MEI' => '05', 'MAY' => '05',
        'JUN' => '06', 'JUNI' => '06', 'JUNE' => '06',
        'JUL' => '07', 'JULI' => '07', 'JULY' => '07',
        'AGU' => '08', 'AGUSTUS' => '08', 'AUG' => '08', 'AUGUST' => '08',
        'SEP' => '09', 'SEPT' => '09', 'SEPTEMBER' => '09',
        'OKT' => '10', 'OKTOBER' => '10', 'OCT' => '10', 'OCTOBER' => '10',
        'NOV' => '11', 'NOVEMBER' => '11', 'NOP' => '11',
        'DES' => '12', 'DESEMBER' => '12', 'DEC' => '12', 'DECEMBER' => '12',
    ];

    public function __construct(
        protected RotationFlightSearchService $searchService,
        protected AocResolver $aocResolver,
    ) {}

    /**
     * Resolve operation date from rotation title, falling back to created_at / today.
     */
    public function resolveOperationDate(Rotation $rotation): string
    {
        $title = strtoupper(trim((string) $rotation->title));

        if (preg_match('/\b(\d{4})[-\/](\d{1,2})[-\/](\d{1,2})\b/', $title, $m)) {
            if (checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
                return sprintf('%04d-%02d-%02d', (int) $m[1], (int) $m[2], (int) $m[3]);
            }
        }

        if (preg_match('/\b(\d{1,2})[-\/](\d{1,2})[-\/](\d{4})\b/', $title, $m)) {
            if (checkdate((int) $m[2], (int) $m[1], (int) $m[3])) {
                return sprintf('%04d-%02d-%02d', (int) $m[3], (int) $m[2], (int) $m[1]);
            }
        }

        if (preg_match('/\b(\d{1,2})\s+([A-Z]{3,9})\s+(\d{4})\b/', $title, $m)) {
            $month = self::MONTH_MAP[$m[2]] ?? null;
            if ($month !== null && checkdate((int) $month, (int) $m[1], (int) $m[3])) {
                return sprintf('%04d-%s-%02d', (int) $m[3], $month, (int) $m[1]);
            }
        }

        return $rotation->created_at instanceof Carbon
            ? $rotation->created_at->toDateString()
            : now()->toDateString();
    }

    /**
     * Extract Batik Air (ID) ground-time turnarounds >= 90 minutes from consecutive rotation legs.
     *
     * @return array<int, array{
     *     work_date: string,
     *     station: string,
     *     aircraft_registration: string,
     *     aoc: string,
     *     sta_time: string,
     *     std_time: string,
     *     ground_minutes: int,
     *     flight_in: string,
     *     flight_out: string,
     *     sheet_name: string
     * }>
     */
    public function extractBatikAirLgtCandidates(Rotation $rotation): array
    {
        $workDate = $this->resolveOperationDate($rotation);
        $legs = $this->searchService->extractLegs($rotation);
        if ($legs === []) {
            return [];
        }

        $grouped = [];
        foreach ($legs as $leg) {
            $rowKey = (string) ($leg['row_key'] ?? ($leg['sheet_name'] ?? '').'#'.($leg['registration'] ?? ''));
            $grouped[$rowKey][] = $leg;
        }

        $candidates = [];
        $seen = [];

        foreach ($grouped as $rowLegs) {
            $count = count($rowLegs);
            if ($count < 2) {
                continue;
            }

            for ($i = 0; $i < $count - 1; $i++) {
                $prev = $rowLegs[$i];
                $next = $rowLegs[$i + 1];

                if (($prev['airline_code'] ?? '') !== self::BATIK_AIR_CODE || ($next['airline_code'] ?? '') !== self::BATIK_AIR_CODE) {
                    continue;
                }

                $reg = strtoupper(trim((string) ($prev['registration'] ?? '')));
                if (! preg_match('/^PK-[A-Z]{3}$/', $reg)) {
                    continue;
                }

                $station = strtoupper(trim((string) ($prev['destination'] ?? '')));
                $nextOrigin = strtoupper(trim((string) ($next['origin'] ?? '')));
                if ($station === '' || $station !== $nextOrigin) {
                    continue;
                }

                $sta = trim((string) ($prev['eta'] ?? ''));
                $std = trim((string) ($next['etd'] ?? ''));
                if (! preg_match('/^\d{2}:\d{2}$/', $sta) || ! preg_match('/^\d{2}:\d{2}$/', $std)) {
                    continue;
                }

                $groundMinutes = LgtIndex::groundMinutes($sta, $std);
                if ($groundMinutes === null || $groundMinutes < self::BATIK_AIR_MIN_GROUND_MINUTES) {
                    continue;
                }

                $dedupKey = "{$station}|{$reg}|{$sta}|{$std}";
                if (isset($seen[$dedupKey])) {
                    continue;
                }
                $seen[$dedupKey] = true;

                $candidates[] = [
                    'work_date' => $workDate,
                    'station' => $station,
                    'aircraft_registration' => $reg,
                    'aoc' => 'Batik Air',
                    'sta_time' => $sta,
                    'std_time' => $std,
                    'ground_minutes' => $groundMinutes,
                    'flight_in' => (string) ($prev['full_flight_no'] ?? ''),
                    'flight_out' => (string) ($next['full_flight_no'] ?? ''),
                    'sheet_name' => (string) ($prev['sheet_name'] ?? ''),
                ];
            }
        }

        usort($candidates, static function (array $a, array $b): int {
            $staCmp = strcmp($a['station'], $b['station']);

            return $staCmp !== 0 ? $staCmp : strcmp($a['sta_time'], $b['sta_time']);
        });

        return $candidates;
    }

    /**
     * Create draft LGT records for all Batik Air >= 90m candidates not already recorded.
     *
     * @return array{
     *     work_date: string,
     *     rotation_title: string,
     *     total_detected: int,
     *     created: int,
     *     skipped: int,
     *     candidates: array<int, array<string, mixed>>
     * }
     */
    public function syncFromRotation(Rotation $rotation, ?int $userId = null, ?string $onlyStation = null): array
    {
        $workDate = $this->resolveOperationDate($rotation);
        $candidates = $this->extractBatikAirLgtCandidates($rotation);
        $filterStation = $onlyStation !== null && trim($onlyStation) !== ''
            ? strtoupper(trim($onlyStation))
            : null;

        $scoped = $filterStation !== null
            ? array_values(array_filter($candidates, static fn (array $c): bool => $c['station'] === $filterStation))
            : $candidates;

        $created = 0;
        $skipped = 0;

        foreach ($scoped as $item) {
            $exists = LgtRecord::query()
                ->whereDate('work_date', $item['work_date'])
                ->where('station', $item['station'])
                ->where('aircraft_registration', $item['aircraft_registration'])
                ->where('sta_time', $item['sta_time'])
                ->where('std_time', $item['std_time'])
                ->exists();

            if ($exists) {
                $skipped++;

                continue;
            }

            $resolvedAoc = $this->aocResolver->resolve($item['aircraft_registration'])?->name ?: $item['aoc'];

            LgtRecord::create([
                'work_date' => $item['work_date'],
                'station' => $item['station'],
                'aircraft_registration' => $item['aircraft_registration'],
                'aoc' => $resolvedAoc,
                'sta_time' => $item['sta_time'],
                'std_time' => $item['std_time'],
                'drafted_by' => $userId,
            ]);

            $created++;
        }

        return [
            'work_date' => $workDate,
            'rotation_title' => (string) $rotation->title,
            'total_detected' => count($scoped),
            'created' => $created,
            'skipped' => $skipped,
            'candidates' => $scoped,
        ];
    }

    public function findRotationForDate(string $date): ?Rotation
    {
        $rotations = Rotation::query()->latest()->latest('id')->take(30)->get();
        foreach ($rotations as $rotation) {
            if ($this->resolveOperationDate($rotation) === $date) {
                return $rotation;
            }
        }

        return null;
    }
}

<?php

namespace App\Services\Acsc;

use App\Models\Rotation;
use App\Services\Ict\IctFindingMatcher;
use App\Services\Rotation\RotationFlightSearchService;
use App\Services\Rotation\RotationLgtSyncService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

/**
 * Resolves live aircraft operational status from the latest uploaded AC Rotation
 * Excel workbooks, falling back cleanly to the Master Fleet status when an aircraft
 * is not listed or no Excel rotation is available.
 */
class AcscRotationStatusService
{
    public const STATUS_OPERATE = 'Operate';

    public const STATUS_STANDBY = 'Standby';

    public const STATUS_AOG = 'AOG';

    public const STATUS_MAINTENANCE = 'Maintenance';

    public const STATUS_GROUNDED = 'Grounded';

    public const STATUS_DEREG = 'Dereg';

    /**
     * Severity priority when an aircraft has multiple grounded status rows and zero flight legs.
     *
     * @var array<string, int>
     */
    private const STATUS_PRIORITY = [
        'AOG' => 5,
        'MAINTENANCE' => 4,
        'GROUNDED' => 3,
        'DEREG' => 2,
        'STBY' => 1,
    ];

    /**
     * @var array{
     *     has_rotation: bool,
     *     latest_date: ?string,
     *     rotations: array<int, array{id: int, title: string, scope: string, date: string}>,
     *     statuses: array<string, array<string, mixed>>,
     *     statuses_norm: array<string, string>,
     *     tracked_count: int
     * }|null
     */
    private ?array $cachedSnapshot = null;

    private ?string $cachedFingerprint = null;

    public function __construct(
        protected RotationFlightSearchService $searchService,
        protected RotationLgtSyncService $lgtSyncService,
    ) {}

    public function clearMemoryCache(): void
    {
        $this->cachedSnapshot = null;
        $this->cachedFingerprint = null;
    }

    /**
     * Return cached live operational status snapshot from active AC Rotation workbook(s).
     *
     * @return array{
     *     has_rotation: bool,
     *     latest_date: ?string,
     *     rotations: array<int, array{id: int, title: string, scope: string, date: string}>,
     *     statuses: array<string, array{
     *         status: string,
     *         code: string,
     *         is_grounded: bool,
     *         station: string,
     *         route: string,
     *         remarks: string,
     *         flight_count: int,
     *         rotation_id: int,
     *         rotation_date: string,
     *         rotation_title: string,
     *         source: string
     *     }>,
     *     statuses_norm: array<string, string>,
     *     tracked_count: int
     * }
     */
    public function getSnapshot(): array
    {
        if ($this->cachedSnapshot !== null) {
            return $this->cachedSnapshot;
        }

        $selected = $this->selectActiveRotations();
        if ($selected === []) {
            $empty = [
                'has_rotation' => false,
                'latest_date' => null,
                'rotations' => [],
                'statuses' => [],
                'statuses_norm' => [],
                'tracked_count' => 0,
            ];
            $this->cachedSnapshot = $empty;
            $this->cachedFingerprint = 'empty';

            return $empty;
        }

        $parts = [];
        foreach ($selected as $entry) {
            $rot = $entry['rotation'];
            $path = (string) $rot->file_path;
            $mtime = Storage::exists($path) ? (@filemtime(Storage::path($path)) ?: 0) : 0;
            $parts[] = "{$rot->id}:{$mtime}:{$entry['scope']}";
        }
        $fingerprint = md5(implode('|', $parts));

        if ($this->cachedSnapshot !== null && $this->cachedFingerprint === $fingerprint) {
            return $this->cachedSnapshot;
        }

        $cacheKey = "acsc_rotation_statuses_v1_{$fingerprint}";
        $snapshot = Cache::remember($cacheKey, 3600, fn (): array => $this->buildSnapshot($selected));

        $this->cachedSnapshot = $snapshot;
        $this->cachedFingerprint = $fingerprint;

        return $snapshot;
    }

    /**
     * Resolve operational status for a single registration with Master Fleet fallback.
     *
     * @return array{
     *     status: string,
     *     code: string,
     *     is_grounded: bool,
     *     station: string,
     *     route: string,
     *     remarks: string,
     *     flight_count: int,
     *     rotation_id: ?int,
     *     rotation_date: ?string,
     *     rotation_title: ?string,
     *     source: string
     * }
     */
    public function resolveForAircraft(string $registration, ?string $fallbackStatus = 'Aktif'): array
    {
        $snapshot = $this->getSnapshot();
        $regUpper = strtoupper(trim($registration));

        if ($regUpper !== '' && isset($snapshot['statuses'][$regUpper])) {
            return $snapshot['statuses'][$regUpper];
        }

        if ($regUpper !== '') {
            $norm = IctFindingMatcher::normalizeRegistration($regUpper);
            if ($norm !== '' && isset($snapshot['statuses_norm'][$norm])) {
                $mappedKey = $snapshot['statuses_norm'][$norm];
                if (isset($snapshot['statuses'][$mappedKey])) {
                    return $snapshot['statuses'][$mappedKey];
                }
            }
        }

        $status = trim((string) $fallbackStatus);
        if ($status === '') {
            $status = 'Aktif';
        }
        $code = strtoupper($status);

        return [
            'status' => $status,
            'code' => $code,
            'is_grounded' => AcscFleetService::isGroundedStatus($status),
            'station' => '',
            'route' => '',
            'remarks' => '',
            'flight_count' => 0,
            'rotation_id' => null,
            'rotation_date' => null,
            'rotation_title' => null,
            'source' => 'master',
        ];
    }

    /**
     * Visual badge metadata for an operational status value (no emojis).
     *
     * @return array{label: string, short: string, code: string, bg: string, color: string, border: string}
     */
    public static function badgeMeta(?string $status): array
    {
        $upper = strtoupper(trim((string) $status));

        return match ($upper) {
            'OPERATE' => [
                'label' => 'OPERATE',
                'short' => 'OPR',
                'code' => 'OPERATE',
                'bg' => 'rgba(16,185,129,0.16)',
                'color' => '#10b981',
                'border' => 'rgba(16,185,129,0.40)',
            ],
            'STANDBY', 'STBY' => [
                'label' => 'STANDBY',
                'short' => 'STBY',
                'code' => 'STBY',
                'bg' => 'rgba(14,165,233,0.16)',
                'color' => '#0ea5e9',
                'border' => 'rgba(14,165,233,0.40)',
            ],
            'AOG' => [
                'label' => 'AOG',
                'short' => 'AOG',
                'code' => 'AOG',
                'bg' => 'rgba(239,68,68,0.18)',
                'color' => '#ef4444',
                'border' => 'rgba(239,68,68,0.42)',
            ],
            'MAINTENANCE', 'MAINT' => [
                'label' => 'MAINTENANCE',
                'short' => 'MNT',
                'code' => 'MAINTENANCE',
                'bg' => 'rgba(245,158,11,0.18)',
                'color' => '#f59e0b',
                'border' => 'rgba(245,158,11,0.42)',
            ],
            'GROUNDED' => [
                'label' => 'GROUNDED',
                'short' => 'GRD',
                'code' => 'GROUNDED',
                'bg' => 'rgba(100,116,139,0.22)',
                'color' => '#94a3b8',
                'border' => 'rgba(100,116,139,0.42)',
            ],
            'DEREG' => [
                'label' => 'DEREG',
                'short' => 'DRG',
                'code' => 'DEREG',
                'bg' => 'rgba(100,116,139,0.22)',
                'color' => '#94a3b8',
                'border' => 'rgba(100,116,139,0.42)',
            ],
            'NON-AKTIF', 'PARKED', 'STORED' => [
                'label' => $upper,
                'short' => match ($upper) {
                    'PARKED' => 'PRK',
                    'STORED' => 'STR',
                    default => 'OFF',
                },
                'code' => $upper,
                'bg' => 'rgba(100,116,139,0.20)',
                'color' => '#94a3b8',
                'border' => 'rgba(100,116,139,0.38)',
            ],
            default => [
                'label' => $upper !== '' ? $upper : 'AKTIF',
                'short' => 'AKTIF',
                'code' => $upper !== '' ? $upper : 'AKTIF',
                'bg' => 'rgba(2,132,199,0.16)',
                'color' => '#38bdf8',
                'border' => 'rgba(2,132,199,0.35)',
            ],
        };
    }

    /**
     * Select active Excel rotations: latest All-AOC baseline plus optional newer Batik-LGT overlay.
     *
     * @return array<int, array{rotation: Rotation, scope: string, date: string}>
     */
    private function selectActiveRotations(): array
    {
        $candidates = Rotation::query()
            ->whereNotNull('file_path')
            ->where('file_path', '!=', '')
            ->orderByDesc('id')
            ->limit(20)
            ->get();

        $latestAllAoc = null;
        $latestBatikLgt = null;

        foreach ($candidates as $rotation) {
            $path = (string) $rotation->file_path;
            if ($path === '' || str_ends_with(strtolower($path), '.pdf')) {
                continue;
            }
            if (! Storage::exists($path)) {
                continue;
            }

            $scope = $this->lgtSyncService->detectRotationScope($rotation, true);
            if ($scope === RotationLgtSyncService::SCOPE_PDF) {
                continue;
            }

            if ($scope === RotationLgtSyncService::SCOPE_ALL_AOC && $latestAllAoc === null) {
                $latestAllAoc = [
                    'rotation' => $rotation,
                    'scope' => $scope,
                    'date' => $this->lgtSyncService->resolveOperationDate($rotation),
                ];
            } elseif ($scope === RotationLgtSyncService::SCOPE_BATIK_LGT && $latestBatikLgt === null) {
                $latestBatikLgt = [
                    'rotation' => $rotation,
                    'scope' => $scope,
                    'date' => $this->lgtSyncService->resolveOperationDate($rotation),
                ];
            }

            if ($latestAllAoc !== null && $latestBatikLgt !== null) {
                break;
            }
        }

        $selected = [];
        if ($latestAllAoc !== null) {
            $selected[] = $latestAllAoc;
        }

        if ($latestBatikLgt !== null) {
            $shouldOverlay = $latestAllAoc === null
                || (
                    $latestBatikLgt['rotation']->id > $latestAllAoc['rotation']->id
                    && $latestBatikLgt['date'] >= $latestAllAoc['date']
                );
            if ($shouldOverlay) {
                $selected[] = $latestBatikLgt;
            }
        }

        return $selected;
    }

    /**
     * Parse selected rotations into a merged registration => live status map.
     *
     * @param  array<int, array{rotation: Rotation, scope: string, date: string}>  $selected
     * @return array{
     *     has_rotation: bool,
     *     latest_date: ?string,
     *     rotations: array<int, array{id: int, title: string, scope: string, date: string}>,
     *     statuses: array<string, array<string, mixed>>,
     *     statuses_norm: array<string, string>,
     *     tracked_count: int
     * }
     */
    private function buildSnapshot(array $selected): array
    {
        $statuses = [];
        $statusesNorm = [];
        $rotationsMeta = [];
        $latestDate = null;

        foreach ($selected as $entry) {
            $rotation = $entry['rotation'];
            $opDate = $entry['date'];
            $rotTitle = trim((string) ($rotation->title ?: "Rotation #{$rotation->id}"));

            $rotationsMeta[] = [
                'id' => (int) $rotation->id,
                'title' => $rotTitle,
                'scope' => $entry['scope'],
                'date' => $opDate,
            ];

            if ($latestDate === null || $opDate > $latestDate) {
                $latestDate = $opDate;
            }

            $legs = $this->searchService->extractLegs($rotation);
            if ($legs === []) {
                continue;
            }

            $perRotation = $this->aggregateLegsByRegistration($legs, $rotation, $opDate, $rotTitle);
            foreach ($perRotation as $regKey => $info) {
                $statuses[$regKey] = $info;
                $norm = IctFindingMatcher::normalizeRegistration($regKey);
                if ($norm !== '') {
                    $statusesNorm[$norm] = $regKey;
                }
            }
        }

        return [
            'has_rotation' => $rotationsMeta !== [],
            'latest_date' => $latestDate,
            'rotations' => $rotationsMeta,
            'statuses' => $statuses,
            'statuses_norm' => $statusesNorm,
            'tracked_count' => count($statuses),
        ];
    }

    /**
     * Aggregate parsed rotation legs per aircraft registration within a single rotation workbook.
     *
     * @param  array<int, array<string, mixed>>  $legs
     * @return array<string, array{
     *     status: string,
     *     code: string,
     *     is_grounded: bool,
     *     station: string,
     *     route: string,
     *     remarks: string,
     *     flight_count: int,
     *     rotation_id: int,
     *     rotation_date: string,
     *     rotation_title: string,
     *     source: string
     * }>
     */
    private function aggregateLegsByRegistration(array $legs, Rotation $rotation, string $opDate, string $rotTitle): array
    {
        $buckets = [];

        foreach ($legs as $leg) {
            $reg = strtoupper(trim((string) ($leg['registration'] ?? '')));
            if ($reg === '') {
                continue;
            }

            if (! isset($buckets[$reg])) {
                $buckets[$reg] = [
                    'flight_count' => 0,
                    'first_station' => '',
                    'route' => '',
                    'remarks' => [],
                    'best_status_code' => null,
                    'best_status_priority' => -1,
                    'status_station' => '',
                    'status_route' => '',
                    'status_remarks' => [],
                ];
            }

            $entryType = (string) ($leg['entry_type'] ?? 'flight');
            $remark = trim((string) ($leg['remarks'] ?? ''));

            if ($entryType === 'flight') {
                $buckets[$reg]['flight_count']++;
                if ($buckets[$reg]['first_station'] === '') {
                    $buckets[$reg]['first_station'] = strtoupper(trim((string) ($leg['origin'] ?? '')));
                }
                if ($buckets[$reg]['route'] === '') {
                    $chain = trim((string) ($leg['rotation_chain'] ?? ($leg['route'] ?? '')));
                    $buckets[$reg]['route'] = $chain;
                }
                if ($remark !== '') {
                    $buckets[$reg]['remarks'][$remark] = true;
                }

                continue;
            }

            $rawCode = strtoupper(trim((string) ($leg['ground_status'] ?? '')));
            if ($rawCode === '') {
                continue;
            }

            $priority = self::STATUS_PRIORITY[$rawCode] ?? 0;
            if ($priority > $buckets[$reg]['best_status_priority']) {
                $buckets[$reg]['best_status_priority'] = $priority;
                $buckets[$reg]['best_status_code'] = $rawCode;
                $buckets[$reg]['status_station'] = strtoupper(trim((string) ($leg['origin'] ?? '')));
                $buckets[$reg]['status_route'] = trim((string) ($leg['rotation_chain'] ?? ($leg['route'] ?? '')));
            }
            if ($remark !== '') {
                $buckets[$reg]['status_remarks'][$remark] = true;
            }
        }

        $result = [];
        foreach ($buckets as $reg => $b) {
            if ($b['flight_count'] > 0) {
                $result[$reg] = [
                    'status' => self::STATUS_OPERATE,
                    'code' => 'OPERATE',
                    'is_grounded' => false,
                    'station' => $b['first_station'],
                    'route' => $b['route'],
                    'remarks' => implode(' | ', array_keys($b['remarks'])),
                    'flight_count' => $b['flight_count'],
                    'rotation_id' => (int) $rotation->id,
                    'rotation_date' => $opDate,
                    'rotation_title' => $rotTitle,
                    'source' => 'rotation',
                ];

                continue;
            }

            $code = $b['best_status_code'];
            if ($code === null) {
                continue;
            }

            $mappedStatus = $this->labelForGroundCode($code);
            $result[$reg] = [
                'status' => $mappedStatus,
                'code' => $code,
                'is_grounded' => AcscFleetService::isGroundedStatus($mappedStatus),
                'station' => $b['status_station'],
                'route' => $b['status_route'],
                'remarks' => implode(' | ', array_keys($b['status_remarks'])),
                'flight_count' => 0,
                'rotation_id' => (int) $rotation->id,
                'rotation_date' => $opDate,
                'rotation_title' => $rotTitle,
                'source' => 'rotation',
            ];
        }

        return $result;
    }

    private function labelForGroundCode(string $code): string
    {
        return match ($code) {
            'AOG' => self::STATUS_AOG,
            'MAINTENANCE' => self::STATUS_MAINTENANCE,
            'STBY' => self::STATUS_STANDBY,
            'DEREG' => self::STATUS_DEREG,
            'GROUNDED' => self::STATUS_GROUNDED,
            default => ucfirst(strtolower($code)),
        };
    }
}

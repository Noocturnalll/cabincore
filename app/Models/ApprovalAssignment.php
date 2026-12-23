<?php

namespace App\Models;

use App\Support\SchemaCache;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Cache;

class ApprovalAssignment extends Model
{
    public const CACHE_KEY = 'master.approval_assignments.v1';

    /** @var array<string, array<int, array{user_id: int, stations: array<int, string>, level: int}>>|null */
    private static ?array $memoryMatrix = null;

    private static ?int $memoryRequestId = null;

    public const CAP_APPROVE_SPD = 'approve_spd';

    public const CAP_APPROVE_TRAINING = 'approve_training';

    public const CAP_APPROVE_ASSESSMENT = 'approve_assessment';

    public const CAP_APPROVE_IMS = 'approve_ims';

    public const CAP_APPROVE_TOOLS = 'approve_tools';

    public const CAP_IMS_STOCK_STATION = 'ims_stock_station';

    public const CAP_IMS_STOCK_SPECIALIST = 'ims_stock_specialist';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'station_scopes' => 'array',
            'approval_level' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Catalog of all configurable approval & inventory-control capabilities.
     *
     * @return array<string, array{
     *   label: string,
     *   short: string,
     *   group: string,
     *   desc: string,
     *   permissions: array<int, string>
     * }>
     */
    public static function capabilityCatalog(): array
    {
        return [
            self::CAP_APPROVE_SPD => [
                'label' => 'Approval SPD',
                'short' => 'SPD',
                'group' => 'Approval',
                'desc' => 'Menyetujui atau menolak pengajuan dinas luar (Official Travel / SPD).',
                'permissions' => ['workforce.request', 'workforce.approve'],
            ],
            self::CAP_APPROVE_TRAINING => [
                'label' => 'Approval Training',
                'short' => 'Training',
                'group' => 'Approval',
                'desc' => 'Menyetujui atau menolak pengajuan jadwal Training pegawai.',
                'permissions' => ['registry.training.view', 'workforce.request', 'workforce.approve'],
            ],
            self::CAP_APPROVE_ASSESSMENT => [
                'label' => 'Approval Assessment',
                'short' => 'Assessment',
                'group' => 'Approval',
                'desc' => 'Menyetujui atau menolak pengajuan jadwal Assessment pegawai.',
                'permissions' => ['registry.assess_internal.view', 'workforce.request', 'workforce.approve'],
            ],
            self::CAP_APPROVE_IMS => [
                'label' => 'Approval IMS',
                'short' => 'IMS Appv',
                'group' => 'Approval',
                'desc' => 'Menyetujui atau menolak permintaan keluar & peminjaman barang IMS.',
                'permissions' => ['menu.inventory', 'ims.catalog.view', 'ims.approval.view', 'ims.approval.act'],
            ],
            self::CAP_APPROVE_TOOLS => [
                'label' => 'Approval Tools',
                'short' => 'Tools Appv',
                'group' => 'Approval',
                'desc' => 'Menyetujui / menolak permintaan & pengiriman Tools & Equipment.',
                'permissions' => ['menu.tools_equipment'],
            ],
            self::CAP_IMS_STOCK_STATION => [
                'label' => 'Pengatur Stok IMS Station',
                'short' => 'IMS Station',
                'group' => 'Pengatur Stok',
                'desc' => 'Input master barang & lokasi IMS Station, penerimaan, transfer, opname, dan serah-terima stok.',
                'permissions' => ['menu.inventory', 'ims.catalog.view', 'ims.master.manage', 'ims.stock.in', 'ims.stock.transfer', 'ims.stock.opname', 'ims.stock.handover'],
            ],
            self::CAP_IMS_STOCK_SPECIALIST => [
                'label' => 'Pengatur Stok IMS Specialist Project',
                'short' => 'IMS Specialist',
                'group' => 'Pengatur Stok',
                'desc' => 'Input barang & lokasi IMS Specialist Project, katalog workshop, rak penyimpanan, dan stok proyek.',
                'permissions' => ['menu.inventory', 'ims.catalog.view', 'ims.master.manage', 'ims.stock.in', 'ims.stock.transfer', 'ims.stock.opname', 'ims.stock.handover', 'menu.production'],
            ],
        ];
    }

    /** @return array<int, string> */
    public static function capabilityKeys(): array
    {
        return array_keys(self::capabilityCatalog());
    }

    public static function flushCache(): void
    {
        self::$memoryMatrix = null;
        self::$memoryRequestId = null;
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * Plain-array cached snapshot of active assignments (safe under Laravel 13 serializable_classes=false).
     *
     * @return array<string, array<int, array{user_id: int, stations: array<int, string>, level: int}>>
     */
    public static function activeMatrix(): array
    {
        if (! SchemaCache::hasTable('approval_assignments')) {
            return [];
        }

        $reqId = app()->bound('request') ? spl_object_id(request()) : 0;
        if (self::$memoryRequestId === $reqId && self::$memoryMatrix !== null) {
            return self::$memoryMatrix;
        }

        $cached = Cache::remember(self::CACHE_KEY, 300, function (): array {
            $matrix = [];
            $rows = static::query()
                ->where('is_active', true)
                ->get(['user_id', 'capability', 'station_scopes', 'approval_level']);

            foreach ($rows as $row) {
                $stations = collect(is_array($row->station_scopes) ? $row->station_scopes : [])
                    ->map(fn ($s) => strtoupper(trim((string) $s)))
                    ->filter()
                    ->unique()
                    ->values()
                    ->all();

                $matrix[(string) $row->capability][(int) $row->user_id] = [
                    'user_id' => (int) $row->user_id,
                    'stations' => $stations,
                    'level' => (int) ($row->approval_level ?: 1),
                ];
            }

            return $matrix;
        });

        self::$memoryRequestId = $reqId;
        self::$memoryMatrix = is_array($cached) ? $cached : [];

        return self::$memoryMatrix;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}

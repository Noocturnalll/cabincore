<?php

namespace App\Models;

use App\Services\Inspection\SelfAuditService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class InspectionChecklistItem extends Model
{
    public const TYPE_ACSC = 'acsc';

    public const TYPE_SELF_AUDIT = 'self_audit';

    private const CACHE_KEY_ACSC = 'master.checklist.acsc.v1';

    private const CACHE_KEY_SELF_AUDIT = 'master.checklist.self_audit.v1';

    protected $fillable = [
        'checklist_type',
        'area_code',
        'area_name',
        'area_weight',
        'group_label',
        'item_no',
        'item_label',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'area_weight' => 'integer',
            'item_no' => 'integer',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public static function flushCache(): void
    {
        Cache::forget(self::CACHE_KEY_ACSC);
        Cache::forget(self::CACHE_KEY_SELF_AUDIT);
    }

    /**
     * Build ACSC checklist structure in the exact shape expected by AcscScoreCalculator and AcSurveillance.
     *
     * @return array<int, array{name: string, weight: int, groups: array<int, array{label: ?string, items: array<int, string>}>}>
     */
    public static function acscStructure(): array
    {
        if (! Schema::hasTable('inspection_checklist_items')) {
            return (array) config('acsc.checklist', []);
        }

        return Cache::remember(self::CACHE_KEY_ACSC, 300, function (): array {
            $rows = static::query()
                ->where('checklist_type', self::TYPE_ACSC)
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get();

            if ($rows->isEmpty()) {
                return (array) config('acsc.checklist', []);
            }

            $areas = [];
            foreach ($rows as $row) {
                $areaName = trim((string) $row->area_name);
                if ($areaName === '') {
                    continue;
                }
                if (! isset($areas[$areaName])) {
                    $areas[$areaName] = [
                        'name' => $areaName,
                        'weight' => (int) ($row->area_weight ?? 0),
                        'groups_map' => [],
                    ];
                } elseif (($row->area_weight ?? 0) > 0 && $areas[$areaName]['weight'] === 0) {
                    $areas[$areaName]['weight'] = (int) $row->area_weight;
                }

                $groupKey = $row->group_label !== null && trim((string) $row->group_label) !== ''
                    ? trim((string) $row->group_label)
                    : '__NULL__';

                if (! isset($areas[$areaName]['groups_map'][$groupKey])) {
                    $areas[$areaName]['groups_map'][$groupKey] = [
                        'label' => $groupKey === '__NULL__' ? null : $groupKey,
                        'items' => [],
                    ];
                }

                $areas[$areaName]['groups_map'][$groupKey]['items'][] = (string) $row->item_label;
            }

            $structure = [];
            foreach ($areas as $area) {
                $structure[] = [
                    'name' => $area['name'],
                    'weight' => $area['weight'],
                    'groups' => array_values($area['groups_map']),
                ];
            }

            return $structure !== [] ? $structure : (array) config('acsc.checklist', []);
        });
    }

    /**
     * Build Self Audit checklist items in the exact shape expected by SelfAuditService.
     *
     * @return array<int, array{category_code: string, category_name: string, item_no: int, detail_activity: string}>
     */
    public static function selfAuditChecklist(): array
    {
        if (! Schema::hasTable('inspection_checklist_items')) {
            return SelfAuditService::defaultMasterChecklist();
        }

        return Cache::remember(self::CACHE_KEY_SELF_AUDIT, 300, function (): array {
            $rows = static::query()
                ->where('checklist_type', self::TYPE_SELF_AUDIT)
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get();

            if ($rows->isEmpty()) {
                return SelfAuditService::defaultMasterChecklist();
            }

            return $rows->map(fn (self $row): array => [
                'category_code' => (string) $row->area_code,
                'category_name' => (string) $row->area_name,
                'item_no' => (int) $row->item_no,
                'detail_activity' => (string) $row->item_label,
            ])->values()->all();
        });
    }
}

<?php

use App\Helpers\RoleHelper;
use App\Services\Inspection\SelfAuditService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('airports') && ! Schema::hasColumn('airports', 'timezone_offset')) {
            Schema::table('airports', function (Blueprint $table): void {
                $table->tinyInteger('timezone_offset')->default(7)->after('kota');
            });

            foreach ((array) config('rotation.timezones', []) as $offset => $codes) {
                if (! empty($codes)) {
                    DB::table('airports')
                        ->whereIn('kode', array_map('strtoupper', (array) $codes))
                        ->update(['timezone_offset' => (int) $offset]);
                }
            }
        }

        if (Schema::hasTable('cbm_stations') && ! Schema::hasColumn('cbm_stations', 'korhub')) {
            Schema::table('cbm_stations', function (Blueprint $table): void {
                $table->string('korhub', 60)->nullable()->index()->after('area');
            });

            foreach (RoleHelper::KORHUB_STATIONS as $korhub => $stations) {
                if ($korhub === RoleHelper::KORHUB_PAINTING) {
                    continue;
                }
                DB::table('cbm_stations')
                    ->whereIn('station_code', $stations)
                    ->whereNull('korhub')
                    ->update(['korhub' => $korhub]);
            }
        }

        if (! Schema::hasTable('inspection_checklist_items')) {
            Schema::create('inspection_checklist_items', function (Blueprint $table): void {
                $table->id();
                $table->string('checklist_type', 20)->index(); // acsc | self_audit
                $table->string('area_code', 40)->default('');
                $table->string('area_name', 120);
                $table->unsignedSmallInteger('area_weight')->nullable();
                $table->string('group_label', 120)->nullable();
                $table->unsignedSmallInteger('item_no')->default(1);
                $table->text('item_label');
                $table->unsignedInteger('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->index(['checklist_type', 'is_active', 'sort_order'], 'ici_type_active_sort_idx');
            });

            $now = now();
            $rows = [];
            $order = 0;

            foreach ((array) config('acsc.checklist', []) as $area) {
                $areaName = (string) ($area['name'] ?? '');
                $weight = (int) ($area['weight'] ?? 0);
                $itemSeq = 0;
                foreach ((array) ($area['groups'] ?? []) as $group) {
                    $groupLabel = $group['label'] ?? null;
                    foreach ((array) ($group['items'] ?? []) as $item) {
                        $rows[] = [
                            'checklist_type' => 'acsc',
                            'area_code' => $areaName,
                            'area_name' => $areaName,
                            'area_weight' => $weight,
                            'group_label' => $groupLabel,
                            'item_no' => ++$itemSeq,
                            'item_label' => (string) $item,
                            'sort_order' => ++$order,
                            'is_active' => true,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                    }
                }
            }

            $saOrder = 0;
            foreach (SelfAuditService::defaultMasterChecklist() as $item) {
                $rows[] = [
                    'checklist_type' => 'self_audit',
                    'area_code' => (string) ($item['category_code'] ?? ''),
                    'area_name' => (string) ($item['category_name'] ?? ''),
                    'area_weight' => null,
                    'group_label' => null,
                    'item_no' => (int) ($item['item_no'] ?? 1),
                    'item_label' => (string) ($item['detail_activity'] ?? ''),
                    'sort_order' => ++$saOrder,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            if ($rows !== []) {
                foreach (array_chunk($rows, 100) as $chunk) {
                    DB::table('inspection_checklist_items')->insert($chunk);
                }
            }
        }

        if (! Schema::hasTable('compliance_station_configs')) {
            Schema::create('compliance_station_configs', function (Blueprint $table): void {
                $table->id();
                $table->string('station_code', 10)->unique();
                $table->json('shifts');
                $table->date('since_date')->nullable();
                $table->boolean('is_active')->default(true);
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamps();
            });

            $now = now();
            $order = 0;
            $rows = [];
            foreach ((array) config('compliance.stations', []) as $code => $cfg) {
                $rows[] = [
                    'station_code' => strtoupper((string) $code),
                    'shifts' => json_encode(array_values((array) ($cfg['shifts'] ?? ['Pagi', 'Malam']))),
                    'since_date' => $cfg['since'] ?? null,
                    'is_active' => true,
                    'sort_order' => ++$order,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
            if ($rows !== []) {
                DB::table('compliance_station_configs')->insert($rows);
            }
        }

        if (! Schema::hasTable('kpi_definitions')) {
            Schema::create('kpi_definitions', function (Blueprint $table): void {
                $table->id();
                $table->string('kpi_key', 80)->unique();
                $table->string('category_key', 60)->index();
                $table->string('category_label', 150);
                $table->unsignedSmallInteger('category_sort')->default(0);
                $table->string('name', 255);
                $table->string('cadence', 30)->default('month');
                $table->string('source', 60)->default('manual');
                $table->string('unit', 30)->default('count');
                $table->decimal('target', 12, 2)->default(0);
                $table->decimal('annual_target', 12, 2)->nullable();
                $table->unsignedInteger('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });

            $now = now();
            $sections = (array) config('kpi_scorecard.sections', []);
            $sectionOrder = array_flip(array_keys($sections));
            $order = 0;
            $rows = [];
            foreach ((array) config('kpi_scorecard.kpis', []) as $kpiKey => $def) {
                $catKey = (string) ($def['section'] ?? 'general');
                $rows[] = [
                    'kpi_key' => (string) $kpiKey,
                    'category_key' => $catKey,
                    'category_label' => (string) ($sections[$catKey] ?? strtoupper($catKey)),
                    'category_sort' => (int) (($sectionOrder[$catKey] ?? 99) + 1),
                    'name' => (string) ($def['name'] ?? $kpiKey),
                    'cadence' => (string) ($def['cadence'] ?? 'month'),
                    'source' => (string) ($def['source'] ?? 'manual'),
                    'unit' => (string) ($def['unit'] ?? 'count'),
                    'target' => (float) ($def['target'] ?? 0),
                    'annual_target' => isset($def['annual_target']) ? (float) $def['annual_target'] : null,
                    'sort_order' => ++$order,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
            if ($rows !== []) {
                DB::table('kpi_definitions')->insert($rows);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('kpi_definitions');
        Schema::dropIfExists('compliance_station_configs');
        Schema::dropIfExists('inspection_checklist_items');

        if (Schema::hasTable('cbm_stations') && Schema::hasColumn('cbm_stations', 'korhub')) {
            Schema::table('cbm_stations', function (Blueprint $table): void {
                $table->dropColumn('korhub');
            });
        }

        if (Schema::hasTable('airports') && Schema::hasColumn('airports', 'timezone_offset')) {
            Schema::table('airports', function (Blueprint $table): void {
                $table->dropColumn('timezone_offset');
            });
        }
    }
};

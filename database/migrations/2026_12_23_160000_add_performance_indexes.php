<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add composite indexes on frequently queried foreign/filter columns to speed up
     * topbar notification counts, AC Surveillance dashboards, Self Audit summaries, and RBAC tier lookups.
     */
    public function up(): void
    {
        $this->addIndexIfMissing('notifications', ['notifiable_type', 'notifiable_id', 'read_at'], 'notifications_notifiable_read_idx');
        $this->addIndexIfMissing('acsc_defects', ['inspection_id', 'status'], 'acsc_defects_insp_status_idx');
        $this->addIndexIfMissing('acsc_inspections', ['date', 'aoc'], 'acsc_inspections_date_aoc_idx');
        $this->addIndexIfMissing('acsc_inspections', ['ac_reg', 'date'], 'acsc_inspections_reg_date_idx');
        $this->addIndexIfMissing('self_audit_defects', ['self_audit_id', 'status'], 'self_audit_defects_audit_status_idx');
        $this->addIndexIfMissing('role_tiers', ['role_id', 'is_active'], 'role_tiers_role_active_idx');
    }

    public function down(): void
    {
        $this->dropIndexIfExists('notifications', 'notifications_notifiable_read_idx');
        $this->dropIndexIfExists('acsc_defects', 'acsc_defects_insp_status_idx');
        $this->dropIndexIfExists('acsc_inspections', 'acsc_inspections_date_aoc_idx');
        $this->dropIndexIfExists('acsc_inspections', 'acsc_inspections_reg_date_idx');
        $this->dropIndexIfExists('self_audit_defects', 'self_audit_defects_audit_status_idx');
        $this->dropIndexIfExists('role_tiers', 'role_tiers_role_active_idx');
    }

    /**
     * @param  array<int, string>  $columns
     */
    private function addIndexIfMissing(string $table, array $columns, string $indexName): void
    {
        if (! Schema::hasTable($table)) {
            return;
        }

        foreach ($columns as $column) {
            if (! Schema::hasColumn($table, $column)) {
                return;
            }
        }

        $existing = collect(Schema::getIndexes($table))->pluck('name')->all();
        if (in_array($indexName, $existing, true)) {
            return;
        }

        Schema::table($table, function (Blueprint $table) use ($columns, $indexName): void {
            $table->index($columns, $indexName);
        });
    }

    private function dropIndexIfExists(string $table, string $indexName): void
    {
        if (! Schema::hasTable($table)) {
            return;
        }

        $existing = collect(Schema::getIndexes($table))->pluck('name')->all();
        if (! in_array($indexName, $existing, true)) {
            return;
        }

        Schema::table($table, function (Blueprint $table) use ($indexName): void {
            $table->dropIndex($indexName);
        });
    }
};

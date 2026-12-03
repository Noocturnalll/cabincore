<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('self_audits')) {
            Schema::table('self_audits', function (Blueprint $table): void {
                if (! Schema::hasColumn('self_audits', 'audit_type')) {
                    $table->string('audit_type', 20)->default('aircraft')->index()->after('no_rec');
                }
                if (! Schema::hasColumn('self_audits', 'room_name')) {
                    $table->string('room_name', 120)->nullable()->index()->after('ac_reg');
                }
                if (! Schema::hasColumn('self_audits', 'room_location')) {
                    $table->string('room_location', 120)->nullable()->after('room_name');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('self_audits')) {
            if (Schema::hasColumn('self_audits', 'audit_type')) {
                Schema::table('self_audits', function (Blueprint $table): void {
                    $table->dropIndex(['audit_type']);
                    $table->dropColumn('audit_type');
                });
            }

            if (Schema::hasColumn('self_audits', 'room_name')) {
                Schema::table('self_audits', function (Blueprint $table): void {
                    $table->dropIndex(['room_name']);
                    $table->dropColumn('room_name');
                });
            }

            if (Schema::hasColumn('self_audits', 'room_location')) {
                Schema::table('self_audits', function (Blueprint $table): void {
                    $table->dropColumn('room_location');
                });
            }
        }
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('approval_assignments')) {
            Schema::create('approval_assignments', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('capability', 64)->index();
                $table->json('station_scopes')->nullable();
                $table->unsignedTinyInteger('approval_level')->default(1);
                $table->boolean('is_active')->default(true)->index();
                $table->string('notes', 255)->nullable();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->unique(['user_id', 'capability'], 'approval_assignments_user_cap_unique');
            });
        }

        if (Schema::hasTable('ims_locations')) {
            Schema::table('ims_locations', function (Blueprint $table): void {
                if (! Schema::hasColumn('ims_locations', 'scope_type')) {
                    $table->string('scope_type', 32)->default('station')->after('type')->index();
                }
                if (! Schema::hasColumn('ims_locations', 'station_code')) {
                    $table->string('station_code', 10)->nullable()->after('scope_type')->index();
                }
            });
        }

        if (Schema::hasTable('ims_items')) {
            Schema::table('ims_items', function (Blueprint $table): void {
                if (! Schema::hasColumn('ims_items', 'scope_type')) {
                    $table->string('scope_type', 32)->default('station')->after('default_location_id')->index();
                }
                if (! Schema::hasColumn('ims_items', 'station_code')) {
                    $table->string('station_code', 10)->nullable()->after('scope_type')->index();
                }
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('approval_assignments');

        if (Schema::hasTable('ims_locations')) {
            Schema::table('ims_locations', function (Blueprint $table): void {
                if (Schema::hasColumn('ims_locations', 'station_code')) {
                    $table->dropColumn('station_code');
                }
                if (Schema::hasColumn('ims_locations', 'scope_type')) {
                    $table->dropColumn('scope_type');
                }
            });
        }

        if (Schema::hasTable('ims_items')) {
            Schema::table('ims_items', function (Blueprint $table): void {
                if (Schema::hasColumn('ims_items', 'station_code')) {
                    $table->dropColumn('station_code');
                }
                if (Schema::hasColumn('ims_items', 'scope_type')) {
                    $table->dropColumn('scope_type');
                }
            });
        }
    }
};

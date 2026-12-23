<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('specialist_projects')) {
            Schema::table('specialist_projects', function (Blueprint $table): void {
                if (! Schema::hasColumn('specialist_projects', 'ro_number')) {
                    $table->string('ro_number', 40)->nullable()->unique()->after('wo_number');
                }
                if (! Schema::hasColumn('specialist_projects', 'ro_stage')) {
                    $table->string('ro_stage', 30)->default('RO_ISSUED')->after('ro_number');
                }
                if (! Schema::hasColumn('specialist_projects', 'us_tag_number')) {
                    $table->string('us_tag_number', 40)->nullable()->index()->after('ro_stage');
                }
                if (! Schema::hasColumn('specialist_projects', 'has_physical_label')) {
                    $table->boolean('has_physical_label')->default(false)->after('us_tag_number');
                }
                if (! Schema::hasColumn('specialist_projects', 'storage_zone')) {
                    $table->string('storage_zone', 60)->nullable()->after('rack_location');
                }
                if (! Schema::hasColumn('specialist_projects', 'removed_date')) {
                    $table->date('removed_date')->nullable()->after('start_date');
                }
                if (! Schema::hasColumn('specialist_projects', 'removal_reason')) {
                    $table->string('removal_reason', 120)->nullable()->after('removed_date');
                }
                if (! Schema::hasColumn('specialist_projects', 'source_doc_ref')) {
                    $table->string('source_doc_ref', 60)->nullable()->after('removal_reason');
                }
                if (! Schema::hasColumn('specialist_projects', 'handed_over_by')) {
                    $table->string('handed_over_by', 100)->nullable()->after('lead');
                }
                if (! Schema::hasColumn('specialist_projects', 'received_by')) {
                    $table->string('received_by', 100)->nullable()->after('handed_over_by');
                }
                if (! Schema::hasColumn('specialist_projects', 'qc_inspector')) {
                    $table->string('qc_inspector', 100)->nullable()->after('received_by');
                }
                if (! Schema::hasColumn('specialist_projects', 'release_cert_no')) {
                    $table->string('release_cert_no', 60)->nullable()->after('qc_inspector');
                }
                if (! Schema::hasColumn('specialist_projects', 'last_daily_check_at')) {
                    $table->timestamp('last_daily_check_at')->nullable()->after('release_cert_no');
                }
                if (! Schema::hasColumn('specialist_projects', 'last_daily_check_by')) {
                    $table->string('last_daily_check_by', 100)->nullable()->after('last_daily_check_at');
                }
                if (! Schema::hasColumn('specialist_projects', 'last_daily_check_status')) {
                    $table->string('last_daily_check_status', 30)->nullable()->after('last_daily_check_by');
                }
            });
        }

        if (! Schema::hasTable('specialist_us_daily_checks')) {
            Schema::create('specialist_us_daily_checks', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('specialist_project_id')->constrained('specialist_projects')->cascadeOnDelete();
                $table->date('check_date');
                $table->string('shift', 20)->default('Pagi');
                $table->boolean('label_attached')->default(true);
                $table->boolean('location_verified')->default(true);
                $table->string('physical_status', 30)->default('OK_TAGGED');
                $table->string('actual_rack_location', 120)->nullable();
                $table->text('remarks')->nullable();
                $table->foreignId('checked_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('checked_by_name', 100);
                $table->timestamps();

                $table->unique(['specialist_project_id', 'check_date'], 'sp_us_daily_unique');
                $table->index(['check_date', 'physical_status'], 'sp_us_daily_date_status_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('specialist_us_daily_checks');

        if (Schema::hasTable('specialist_projects')) {
            Schema::table('specialist_projects', function (Blueprint $table): void {
                $cols = [
                    'ro_number',
                    'ro_stage',
                    'us_tag_number',
                    'has_physical_label',
                    'storage_zone',
                    'removed_date',
                    'removal_reason',
                    'source_doc_ref',
                    'handed_over_by',
                    'received_by',
                    'qc_inspector',
                    'release_cert_no',
                    'last_daily_check_at',
                    'last_daily_check_by',
                    'last_daily_check_status',
                ];
                $existing = array_filter($cols, fn (string $c): bool => Schema::hasColumn('specialist_projects', $c));
                if (! empty($existing)) {
                    $table->dropColumn($existing);
                }
            });
        }
    }
};

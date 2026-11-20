<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table): void {
            if (! Schema::hasColumn('employees', 'company')) {
                $table->string('company', 20)->nullable()->after('directorate')->index();
            }
        });

        Schema::table('training_courses', function (Blueprint $table): void {
            if (! Schema::hasColumn('training_courses', 'aas_validity_months')) {
                $table->unsignedSmallInteger('aas_validity_months')->nullable()->after('validity_months');
            }
        });

        Schema::table('employee_trainings', function (Blueprint $table): void {
            if (! Schema::hasColumn('employee_trainings', 'phase')) {
                $table->string('phase', 20)->default('Initial')->after('course_name')->index();
            }
            if (! Schema::hasColumn('employee_trainings', 'completion_count')) {
                $table->unsignedSmallInteger('completion_count')->default(1)->after('phase');
            }
        });

        if (! Schema::hasTable('employee_training_histories')) {
            Schema::create('employee_training_histories', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('employee_training_id')->nullable()->constrained('employee_trainings')->nullOnDelete();
                $table->foreignId('employee_id')->nullable()->constrained('employees')->nullOnDelete();
                $table->string('employee_nik', 50)->index();
                $table->foreignId('training_course_id')->nullable()->constrained('training_courses')->nullOnDelete();
                $table->foreignId('training_session_id')->nullable()->constrained('training_sessions')->nullOnDelete();
                $table->foreignId('roster_schedule_request_id')->nullable()->constrained('roster_schedule_requests')->nullOnDelete();
                $table->string('company', 20)->nullable()->index();
                $table->string('course_name');
                $table->string('phase', 20)->default('Initial')->index();
                $table->unsignedSmallInteger('sequence_no')->default(1);
                $table->date('completed_at')->nullable()->index();
                $table->date('expiry_date')->nullable()->index();
                $table->string('provider')->nullable();
                $table->string('certificate_no')->nullable();
                $table->text('notes')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['employee_nik', 'course_name'], 'eth_nik_course_idx');
            });
        }

        Schema::table('roster_schedule_requests', function (Blueprint $table): void {
            if (! Schema::hasColumn('roster_schedule_requests', 'completed_at')) {
                $table->timestamp('completed_at')->nullable()->after('roster_synced_at')->index();
            }
            if (! Schema::hasColumn('roster_schedule_requests', 'completed_by')) {
                $table->foreignId('completed_by')->nullable()->after('completed_at')->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('roster_schedule_requests', 'completion_notes')) {
                $table->text('completion_notes')->nullable()->after('completed_by');
            }
            if (! Schema::hasColumn('roster_schedule_requests', 'registry_record_id')) {
                $table->unsignedBigInteger('registry_record_id')->nullable()->after('completion_notes')->index();
            }
        });
    }

    public function down(): void
    {
        Schema::table('roster_schedule_requests', function (Blueprint $table): void {
            if (Schema::hasColumn('roster_schedule_requests', 'registry_record_id')) {
                $table->dropColumn('registry_record_id');
            }
            if (Schema::hasColumn('roster_schedule_requests', 'completion_notes')) {
                $table->dropColumn('completion_notes');
            }
            if (Schema::hasColumn('roster_schedule_requests', 'completed_by')) {
                $table->dropConstrainedForeignId('completed_by');
            }
            if (Schema::hasColumn('roster_schedule_requests', 'completed_at')) {
                $table->dropColumn('completed_at');
            }
        });

        Schema::dropIfExists('employee_training_histories');

        Schema::table('employee_trainings', function (Blueprint $table): void {
            if (Schema::hasColumn('employee_trainings', 'completion_count')) {
                $table->dropColumn('completion_count');
            }
            if (Schema::hasColumn('employee_trainings', 'phase')) {
                $table->dropColumn('phase');
            }
        });

        Schema::table('training_courses', function (Blueprint $table): void {
            if (Schema::hasColumn('training_courses', 'aas_validity_months')) {
                $table->dropColumn('aas_validity_months');
            }
        });

        Schema::table('employees', function (Blueprint $table): void {
            if (Schema::hasColumn('employees', 'company')) {
                $table->dropColumn('company');
            }
        });
    }
};

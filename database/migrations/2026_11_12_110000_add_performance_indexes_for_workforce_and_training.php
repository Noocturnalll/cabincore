<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('leader_report_rows')) {
            Schema::table('leader_report_rows', function (Blueprint $table): void {
                if (! Schema::hasIndex('leader_report_rows', 'lrr_work_date_idx')) {
                    $table->index('work_date', 'lrr_work_date_idx');
                }
                if (! Schema::hasIndex('leader_report_rows', 'lrr_work_date_station_idx')) {
                    $table->index(['work_date', 'station'], 'lrr_work_date_station_idx');
                }
            });
        }

        if (Schema::hasTable('job_crew')) {
            Schema::table('job_crew', function (Blueprint $table): void {
                if (! Schema::hasIndex('job_crew', 'jc_work_date_idx')) {
                    $table->index('work_date', 'jc_work_date_idx');
                }
                if (! Schema::hasIndex('job_crew', 'jc_work_date_station_idx')) {
                    $table->index(['work_date', 'station'], 'jc_work_date_station_idx');
                }
            });
        }

        if (Schema::hasTable('employee_trainings')) {
            Schema::table('employee_trainings', function (Blueprint $table): void {
                if (! Schema::hasIndex('employee_trainings', 'et_employee_id_idx')) {
                    $table->index('employee_id', 'et_employee_id_idx');
                }
                if (! Schema::hasIndex('employee_trainings', 'et_emp_id_expiry_idx')) {
                    $table->index(['employee_id', 'expiry_date'], 'et_emp_id_expiry_idx');
                }
            });
        }

        if (Schema::hasTable('employees')) {
            Schema::table('employees', function (Blueprint $table): void {
                if (! Schema::hasIndex('employees', 'emp_division_id_idx')) {
                    $table->index('division_id', 'emp_division_id_idx');
                }
                if (! Schema::hasIndex('employees', 'emp_resign_date_idx')) {
                    $table->index('resign_date', 'emp_resign_date_idx');
                }
                if (! Schema::hasIndex('employees', 'emp_deleted_at_idx')) {
                    $table->index('deleted_at', 'emp_deleted_at_idx');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('leader_report_rows')) {
            Schema::table('leader_report_rows', function (Blueprint $table): void {
                if (Schema::hasIndex('leader_report_rows', 'lrr_work_date_idx')) {
                    $table->dropIndex('lrr_work_date_idx');
                }
                if (Schema::hasIndex('leader_report_rows', 'lrr_work_date_station_idx')) {
                    $table->dropIndex('lrr_work_date_station_idx');
                }
            });
        }

        if (Schema::hasTable('job_crew')) {
            Schema::table('job_crew', function (Blueprint $table): void {
                if (Schema::hasIndex('job_crew', 'jc_work_date_idx')) {
                    $table->dropIndex('jc_work_date_idx');
                }
                if (Schema::hasIndex('job_crew', 'jc_work_date_station_idx')) {
                    $table->dropIndex('jc_work_date_station_idx');
                }
            });
        }

        if (Schema::hasTable('employee_trainings')) {
            Schema::table('employee_trainings', function (Blueprint $table): void {
                if (Schema::hasIndex('employee_trainings', 'et_employee_id_idx')) {
                    $table->dropIndex('et_employee_id_idx');
                }
                if (Schema::hasIndex('employee_trainings', 'et_emp_id_expiry_idx')) {
                    $table->dropIndex('et_emp_id_expiry_idx');
                }
            });
        }

        if (Schema::hasTable('employees')) {
            Schema::table('employees', function (Blueprint $table): void {
                if (Schema::hasIndex('employees', 'emp_division_id_idx')) {
                    $table->dropIndex('emp_division_id_idx');
                }
                if (Schema::hasIndex('employees', 'emp_resign_date_idx')) {
                    $table->dropIndex('emp_resign_date_idx');
                }
                if (Schema::hasIndex('employees', 'emp_deleted_at_idx')) {
                    $table->dropIndex('emp_deleted_at_idx');
                }
            });
        }
    }
};

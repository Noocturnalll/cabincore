<?php

use App\Helpers\RoleHelper;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('roster_schedule_requests')) {
            Schema::create('roster_schedule_requests', function (Blueprint $table) {
                $table->id();
                $table->string('request_no', 40)->unique();
                $table->string('module_type', 20)->index(); // training | spd | assessment
                $table->string('target_code', 12);          // TR | SPD | ASM
                $table->foreignId('employee_id')->nullable()->constrained('employees')->nullOnDelete();
                $table->string('employee_nik', 40)->index();
                $table->string('employee_name');
                $table->string('station', 10)->index();
                $table->string('team', 20)->nullable();
                $table->date('start_date')->index();
                $table->date('end_date')->index();
                $table->string('title');
                $table->string('category', 60)->nullable();
                $table->string('location', 120)->nullable();
                $table->string('reference_no', 80)->nullable();
                $table->text('notes')->nullable();
                $table->string('status', 20)->default('pending')->index(); // pending | approved | rejected | cancelled
                $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('requested_at')->nullable();
                $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('approved_at')->nullable();
                $table->foreignId('rejected_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('rejected_at')->nullable();
                $table->string('decision_notes', 255)->nullable();
                $table->json('original_roster_snapshot')->nullable();
                $table->timestamp('roster_synced_at')->nullable();
                $table->timestamps();
                $table->softDeletes();

                $table->index(['module_type', 'status', 'start_date'], 'rsr_mod_status_start_idx');
                $table->index(['employee_nik', 'start_date', 'end_date'], 'rsr_emp_dates_idx');
            });
        }

        if (! Schema::hasTable('roster_discrepancies')) {
            Schema::create('roster_discrepancies', function (Blueprint $table) {
                $table->id();
                $table->date('work_date')->index();
                $table->string('station', 10)->index();
                $table->foreignId('employee_id')->nullable()->constrained('employees')->nullOnDelete();
                $table->string('employee_nik', 40)->index();
                $table->string('employee_name');
                $table->string('team', 20)->nullable();
                $table->string('roster_shift_code', 12)->nullable();
                $table->string('roster_shift', 10)->nullable();
                $table->string('resolution_type', 30)->index(); // recording_error | cuti | sakit | alpha
                $table->string('notes', 255)->nullable();
                $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('resolved_at')->nullable();
                $table->timestamps();

                $table->unique(['work_date', 'employee_nik'], 'rd_date_nik_unique');
            });
        }

        // Seed standard non-working shift codes for Training (TR/TRN/P00), Official Travel (SPD), Assessment (ASM), Leave (C), Sick (S), Off (OFF), Alpha (A)
        $now = now();
        $defaultCodes = [
            ['code' => 'TR', 'shift' => null, 'time_range' => null, 'label' => 'TRAINING'],
            ['code' => 'TRN', 'shift' => null, 'time_range' => null, 'label' => 'TRAINING'],
            ['code' => 'P00', 'shift' => null, 'time_range' => null, 'label' => 'TRAINING'],
            ['code' => 'SPD', 'shift' => null, 'time_range' => null, 'label' => 'SPD'],
            ['code' => 'ASM', 'shift' => null, 'time_range' => null, 'label' => 'ASSESSMENT'],
            ['code' => 'OFF', 'shift' => null, 'time_range' => null, 'label' => 'OFF'],
            ['code' => 'C', 'shift' => null, 'time_range' => null, 'label' => 'CUTI'],
            ['code' => 'S', 'shift' => null, 'time_range' => null, 'label' => 'SAKIT'],
            ['code' => 'A', 'shift' => null, 'time_range' => null, 'label' => 'ALPHA'],
        ];
        foreach ($defaultCodes as $dc) {
            DB::table('shift_codes')->updateOrInsert(
                ['code' => $dc['code']],
                ['shift' => $dc['shift'], 'time_range' => $dc['time_range'], 'label' => $dc['label'], 'updated_at' => $now, 'created_at' => $now]
            );
        }

        // Register workforce schedule request & approval permissions cleanly
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
        $requestPerm = Permission::firstOrCreate(['name' => 'workforce.request', 'guard_name' => 'web']);
        $approvePerm = Permission::firstOrCreate(['name' => 'workforce.approve', 'guard_name' => 'web']);

        $requesterRoles = array_unique([
            RoleHelper::SUPER_ADMIN,
            RoleHelper::MANAGER,
            RoleHelper::DEPUTY,
            RoleHelper::ADMIN_CGK,
            RoleHelper::ADMIN_HC,
            RoleHelper::ADMIN_AIEC,
            RoleHelper::ADMIN_DOCUMENT,
            ...RoleHelper::ALL_PIC,
            ...RoleHelper::CBM_PIC_ROLES,
            ...RoleHelper::COD_DESK,
        ]);

        $approverRoles = array_unique([
            RoleHelper::SUPER_ADMIN,
            RoleHelper::MANAGER,
            RoleHelper::DEPUTY,
            RoleHelper::ADMIN_HC,
            RoleHelper::ADMIN_CGK,
            ...RoleHelper::ALL_PIC,
            ...RoleHelper::CBM_PIC_ROLES,
        ]);

        foreach (Role::whereIn('name', $requesterRoles)->get() as $role) {
            $role->givePermissionTo($requestPerm);
        }
        foreach (Role::whereIn('name', $approverRoles)->get() as $role) {
            $role->givePermissionTo($approvePerm);
        }
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }

    public function down(): void
    {
        Schema::dropIfExists('roster_discrepancies');
        Schema::dropIfExists('roster_schedule_requests');
    }
};

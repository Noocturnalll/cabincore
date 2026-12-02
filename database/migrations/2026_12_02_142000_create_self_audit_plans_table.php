<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('self_audit_plans')) {
            return;
        }

        Schema::create('self_audit_plans', function (Blueprint $table) {
            $table->id();
            $table->date('plan_date')->index();
            $table->string('division', 30)->default('PI')->index();
            $table->string('aircraft_registration', 20)->index();
            $table->string('operator', 20)->nullable();
            $table->string('station', 10)->index();
            $table->string('assigned_inspector', 100)->nullable();
            $table->string('status', 20)->default('Planned')->index(); // Planned | Done | Cancelled
            $table->foreignId('self_audit_id')->nullable()->constrained('self_audits')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['aircraft_registration', 'plan_date'], 'sap_reg_date_idx');
            $table->index(['division', 'status', 'plan_date'], 'sap_div_status_date_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('self_audit_plans');
    }
};

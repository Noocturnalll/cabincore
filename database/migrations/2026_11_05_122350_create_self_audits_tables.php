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
        Schema::create('self_audits', function (Blueprint $table) {
            $table->id();
            $table->string('no_rec')->unique()->index();
            $table->string('schedule_type')->default('CBM');
            $table->string('objectivity')->default('BEAUTIFICATION_INSP');
            $table->string('insp_svr_no')->nullable();
            $table->date('plan_date')->index();
            $table->string('shift')->nullable()->default('Shift 1 (Pagi)');
            $table->string('periode')->nullable()->index();
            $table->string('provider', 10)->nullable()->index(); // JT, ID, IU, IW
            $table->string('ac_reg', 20)->nullable()->index();
            $table->string('station', 10)->nullable()->index();
            $table->string('inspector_name')->nullable();
            $table->string('inspector_id', 30)->nullable();
            $table->string('auditee_contact')->nullable();
            $table->string('checklist_no', 30)->default('LG-CL-CBM-01');
            $table->unsignedSmallInteger('total_sat')->default(0);
            $table->unsignedSmallInteger('total_un')->default(0);
            $table->unsignedSmallInteger('total_na')->default(0);
            $table->unsignedSmallInteger('total_np')->default(0);
            $table->decimal('score', 5, 2)->default(100.00);
            $table->unsignedSmallInteger('total_published_findings')->default(0);
            $table->string('status', 30)->default('Passed')->index(); // Passed, Defect Found, Resolved
            $table->string('owner')->nullable();
            $table->text('remarks')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('self_audit_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('self_audit_id')->constrained('self_audits')->cascadeOnDelete();
            $table->string('category_code', 5); // A, B, C, D, E
            $table->string('category_name', 100);
            $table->unsignedSmallInteger('item_no');
            $table->text('detail_activity');
            $table->string('implementation', 10)->default('SAT'); // SAT, UN, N/A, NP
            $table->text('remarks')->nullable();
            $table->timestamps();

            $table->index(['self_audit_id', 'category_code']);
        });

        Schema::create('self_audit_defects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('self_audit_id')->constrained('self_audits')->cascadeOnDelete();
            $table->foreignId('self_audit_item_id')->nullable()->constrained('self_audit_items')->nullOnDelete();
            $table->foreignId('ict_finding_id')->nullable()->constrained('ict_findings')->nullOnDelete();
            $table->string('no_finding', 50)->index();
            $table->string('category_code', 5)->nullable();
            $table->unsignedSmallInteger('item_no')->nullable();
            $table->text('checkpoint_title')->nullable();
            $table->text('defect_description');
            $table->string('severity', 20)->default('Minor'); // Minor, Major, Critical
            $table->string('photo_path')->nullable();
            $table->text('corrective_action')->nullable();
            $table->string('status', 20)->default('Open')->index(); // Open, In Progress, Closed
            $table->timestamp('closed_at')->nullable();
            $table->string('closed_by')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('self_audit_defects');
        Schema::dropIfExists('self_audit_items');
        Schema::dropIfExists('self_audits');
    }
};

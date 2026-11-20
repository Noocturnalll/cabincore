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
        Schema::create('asset_maintenance_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_id')->constrained('assets')->cascadeOnDelete();
            $table->foreignId('reported_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('ticket_no', 60)->nullable()->index();
            $table->string('reporter_name', 150)->nullable();
            $table->string('maintenance_type', 40)->default('CORRECTIVE'); // CORRECTIVE, PREVENTIVE
            $table->string('condition_before', 30)->default('GOOD');
            $table->string('condition_after', 30)->default('UNDER REPAIR');
            $table->text('issue_description');
            $table->text('action_taken')->nullable();
            $table->string('technician_vendor', 150)->nullable();
            $table->decimal('cost', 12, 2)->default(0);
            $table->date('started_at')->nullable();
            $table->date('completed_at')->nullable();
            $table->string('status', 30)->default('IN_PROGRESS'); // IN_PROGRESS, COMPLETED, CANCELLED
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        if (! Schema::hasColumn('assets', 'photo_path')) {
            Schema::table('assets', function (Blueprint $table) {
                $table->string('photo_path', 255)->nullable()->after('notes');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('asset_maintenance_logs');

        if (Schema::hasColumn('assets', 'photo_path')) {
            Schema::table('assets', function (Blueprint $table) {
                $table->dropColumn('photo_path');
            });
        }
    }
};

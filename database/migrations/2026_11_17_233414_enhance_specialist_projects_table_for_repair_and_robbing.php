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
        Schema::table('specialist_projects', function (Blueprint $table) {
            if (! Schema::hasColumn('specialist_projects', 'category')) {
                $table->string('category', 35)->default('WORKSHOP_REPAIR')->after('type'); // INCOMING_REPAIR, WORKSHOP_REPAIR, ROBBING, READY_STOCK
            }
            if (! Schema::hasColumn('specialist_projects', 'part_name')) {
                $table->string('part_name', 120)->nullable()->after('title');
            }
            if (! Schema::hasColumn('specialist_projects', 'part_number')) {
                $table->string('part_number', 60)->nullable()->after('part_name');
            }
            if (! Schema::hasColumn('specialist_projects', 'serial_number')) {
                $table->string('serial_number', 60)->nullable()->after('part_number');
            }
            if (! Schema::hasColumn('specialist_projects', 'quantity')) {
                $table->unsignedInteger('quantity')->default(1)->after('serial_number');
            }
            if (! Schema::hasColumn('specialist_projects', 'donor_reg')) {
                $table->string('donor_reg', 30)->nullable()->after('reg'); // Pesawat Asal Part
            }
            if (! Schema::hasColumn('specialist_projects', 'recipient_reg')) {
                $table->string('recipient_reg', 30)->nullable()->after('donor_reg'); // Pesawat Tujuan Pasang (Robbing / Ready)
            }
            if (! Schema::hasColumn('specialist_projects', 'damage_description')) {
                $table->text('damage_description')->nullable()->after('description');
            }
            if (! Schema::hasColumn('specialist_projects', 'repair_action')) {
                $table->text('repair_action')->nullable()->after('damage_description');
            }
            if (! Schema::hasColumn('specialist_projects', 'rack_location')) {
                $table->string('rack_location', 60)->nullable()->after('station'); // Lokasi rak workshop/gudang ready
            }
            if (! Schema::hasColumn('specialist_projects', 'condition')) {
                $table->string('condition', 30)->default('UNSERVICEABLE')->after('status'); // UNSERVICEABLE, IN_REPAIR, SERVICEABLE_READY, INSTALLED
            }
            if (! Schema::hasColumn('specialist_projects', 'priority')) {
                $table->string('priority', 20)->default('NORMAL')->after('condition'); // NORMAL, URGENT, AOG
            }
            if (! Schema::hasColumn('specialist_projects', 'completed_at')) {
                $table->timestamp('completed_at')->nullable()->after('target_date');
            }
            if (! Schema::hasColumn('specialist_projects', 'created_by')) {
                $table->foreignId('created_by')->nullable()->after('lead')->constrained('users')->nullOnDelete();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('specialist_projects', function (Blueprint $table) {
            $cols = [
                'category', 'part_name', 'part_number', 'serial_number', 'quantity',
                'donor_reg', 'recipient_reg', 'damage_description', 'repair_action',
                'rack_location', 'condition', 'priority', 'completed_at', 'created_by',
            ];
            $existing = array_filter($cols, fn ($c) => Schema::hasColumn('specialist_projects', $c));
            if (! empty($existing)) {
                $table->dropColumn($existing);
            }
        });
    }
};

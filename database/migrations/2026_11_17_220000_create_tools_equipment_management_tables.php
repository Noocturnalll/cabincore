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
        // 1. Extend tools_equipment table with type, item_kind, division, min_stock, unit, useful_life_end
        Schema::table('tools_equipment', function (Blueprint $table) {
            if (! Schema::hasColumn('tools_equipment', 'type')) {
                $table->string('type', 30)->default('non_consumable')->after('serial_number'); // consumable / non_consumable
            }
            if (! Schema::hasColumn('tools_equipment', 'item_kind')) {
                $table->string('item_kind', 20)->default('tools')->after('type'); // tools / equipment
            }
            if (! Schema::hasColumn('tools_equipment', 'division')) {
                $table->string('division', 30)->default('CBM')->after('item_kind'); // CBM / AIEC / SUPPORTING
            }
            if (! Schema::hasColumn('tools_equipment', 'unit')) {
                $table->string('unit', 20)->default('EA')->after('stok'); // EA, PCS, SET, ROLL, BOX, CAN
            }
            if (! Schema::hasColumn('tools_equipment', 'min_stock')) {
                $table->integer('min_stock')->default(1)->after('unit'); // Threshold minimum stok station
            }
            if (! Schema::hasColumn('tools_equipment', 'useful_life_end')) {
                $table->date('useful_life_end')->nullable()->after('calibration_expiry'); // Batas masa pakai
            }
        });

        // 2. Table tool_pic_assignments (Korhub & PIC station assignments)
        if (! Schema::hasTable('tool_pic_assignments')) {
            Schema::create('tool_pic_assignments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('role_type', 20)->default('PIC'); // KORHUB / PIC
                $table->string('hub_name', 100)->nullable(); // e.g. Hub 1 (Jawa Barat)
                $table->string('division', 30)->nullable(); // CBM / AIEC (null for Korhub supervising both)
                $table->foreignId('airport_id')->constrained('airports')->cascadeOnDelete();
                $table->timestamps();

                $table->index(['user_id', 'role_type', 'division']);
                $table->index(['airport_id', 'division']);
            });
        }

        // 3. Table tool_requests (Request barang ke pusat)
        if (! Schema::hasTable('tool_requests')) {
            Schema::create('tool_requests', function (Blueprint $table) {
                $table->id();
                $table->string('request_no', 40)->unique();
                $table->foreignId('airport_id')->constrained('airports')->cascadeOnDelete();
                $table->string('division', 30)->default('CBM');
                $table->foreignId('requested_by')->constrained('users')->cascadeOnDelete();
                $table->string('status', 30)->default('submitted'); // submitted, korhub_approved, pusat_approved, shipped, received, partially_received, rejected
                $table->string('urgency', 20)->default('NORMAL'); // NORMAL, URGENT, AOG
                $table->text('reason')->nullable();
                $table->text('rejection_note')->nullable();
                $table->foreignId('rejected_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('rejected_at')->nullable();
                $table->foreignId('korhub_approved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('korhub_approved_at')->nullable();
                $table->foreignId('pusat_approved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('pusat_approved_at')->nullable();
                $table->boolean('is_direct_approval')->default(false); // Pusat bypass direct approve
                $table->timestamps();
                $table->softDeletes();

                $table->index(['airport_id', 'division', 'status']);
                $table->index(['status', 'created_at']);
            });
        }

        // 4. Table tool_request_items
        if (! Schema::hasTable('tool_request_items')) {
            Schema::create('tool_request_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tool_request_id')->constrained('tool_requests')->cascadeOnDelete();
                $table->foreignId('tool_equipment_id')->nullable()->constrained('tools_equipment')->nullOnDelete();
                $table->string('item_name');
                $table->string('item_kind', 20)->default('tools');
                $table->string('type', 30)->default('non_consumable');
                $table->string('category', 60)->default('Hand Tools');
                $table->string('unit', 20)->default('EA');
                $table->integer('qty_requested')->default(1);
                $table->integer('qty_approved')->nullable();
                $table->integer('qty_received')->default(0);
                $table->string('notes')->nullable();
                $table->timestamps();
            });
        }

        // 5. Table tool_shipments (Pengiriman dari pusat dengan nomor TO, Reg, Flight Number)
        if (! Schema::hasTable('tool_shipments')) {
            Schema::create('tool_shipments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tool_request_id')->constrained('tool_requests')->cascadeOnDelete();
                $table->string('to_number', 60)->unique(); // No Transfer Order dari Emro by Trax
                $table->string('reg', 30); // Registrasi pesawat (e.g. PK-LGP)
                $table->string('flight_number', 30); // Flight Call Sign / No (e.g. ID6178, JT887, IU738)
                $table->text('description')->nullable();
                $table->text('notes')->nullable();
                $table->foreignId('shipped_by')->constrained('users')->cascadeOnDelete();
                $table->timestamp('shipped_at');
                $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('received_at')->nullable();
                $table->string('receipt_status', 30)->default('PENDING'); // PENDING, RECEIVED, PARTIAL
                $table->string('receipt_condition', 30)->default('Serviceable'); // Serviceable, Unserviceable
                $table->text('receipt_notes')->nullable();
                $table->timestamps();

                $table->index(['to_number', 'receipt_status']);
            });
        }

        // 6. Table tool_request_logs (Audit trail transitions)
        if (! Schema::hasTable('tool_request_logs')) {
            Schema::create('tool_request_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tool_request_id')->constrained('tool_requests')->cascadeOnDelete();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('action', 50); // submitted, korhub_approved, pusat_approved, shipped, received, rejected
                $table->string('status_from', 30)->nullable();
                $table->string('status_to', 30);
                $table->text('note')->nullable();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tool_request_logs');
        Schema::dropIfExists('tool_shipments');
        Schema::dropIfExists('tool_request_items');
        Schema::dropIfExists('tool_requests');
        Schema::dropIfExists('tool_pic_assignments');

        Schema::table('tools_equipment', function (Blueprint $table) {
            $table->dropColumn(['type', 'item_kind', 'division', 'unit', 'min_stock', 'useful_life_end']);
        });
    }
};

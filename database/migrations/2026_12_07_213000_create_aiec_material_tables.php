<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('aiec_materials', function (Blueprint $table) {
            $table->id();
            $table->string('criteria', 80)->index();
            $table->string('name', 255);
            $table->string('part_number', 120)->nullable();
            $table->string('unit', 30)->default('EA');
            $table->decimal('min_stock', 12, 2)->default(0);
            $table->string('default_note', 255)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('aiec_station_stocks', function (Blueprint $table) {
            $table->id();
            $table->string('station', 10)->index();
            $table->foreignId('aiec_material_id')->constrained('aiec_materials')->cascadeOnDelete();
            $table->decimal('qty', 12, 2)->default(0);
            $table->string('note', 255)->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['station', 'aiec_material_id']);
        });

        Schema::create('aiec_material_usages', function (Blueprint $table) {
            $table->id();
            $table->date('usage_date')->index();
            $table->string('station', 10)->index();
            $table->foreignId('aiec_material_id')->constrained('aiec_materials')->cascadeOnDelete();
            $table->string('aircraft_registration', 20)->index();
            $table->string('cleaning_type', 30);
            $table->decimal('qty', 12, 2);
            $table->string('shift', 20)->nullable();
            $table->string('notes', 255)->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['station', 'usage_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aiec_material_usages');
        Schema::dropIfExists('aiec_station_stocks');
        Schema::dropIfExists('aiec_materials');
    }
};

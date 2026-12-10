<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('task_cards', function (Blueprint $table) {
            $table->id();
            $table->string('task_card', 120);
            $table->string('task_card_key', 120)->index();
            $table->string('aircraft_type', 64)->nullable();
            $table->string('aircraft_type_key', 64)->default('');
            $table->text('task_card_description')->nullable();
            $table->text('wo_description')->nullable();
            $table->string('wo_category', 32)->nullable()->index();
            $table->string('ata', 32)->nullable()->index();
            $table->string('operator', 32)->nullable()->index();
            $table->decimal('man_hour', 8, 2)->nullable();
            $table->string('rii', 32)->nullable();
            $table->string('etops', 32)->nullable();
            $table->string('eru', 32)->nullable();
            $table->string('iera', 32)->nullable();
            $table->text('materials')->nullable();
            $table->text('tools')->nullable();
            $table->text('notes')->nullable();
            $table->string('file_path', 255)->nullable();
            $table->string('file_extension', 16)->nullable();
            $table->string('file_size', 32)->nullable();
            $table->string('source', 24)->default('wo')->index();
            $table->string('first_wo_number', 64)->nullable();
            $table->string('first_aircraft_registration', 32)->nullable();
            $table->timestamp('captured_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['task_card_key', 'aircraft_type_key'], 'task_cards_card_type_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('task_cards');
    }
};

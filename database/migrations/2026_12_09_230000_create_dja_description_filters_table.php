<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dja_description_filters', function (Blueprint $table) {
            $table->id();
            $table->string('kind', 10)->index(); // wo | dmi
            $table->text('description');
            $table->string('normalized_key', 191);
            $table->boolean('is_active')->default(true)->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['kind', 'normalized_key']);
        });

        Schema::create('dja_filter_ignores', function (Blueprint $table) {
            $table->id();
            $table->string('row_key', 64)->unique();
            $table->string('kind', 10)->index();
            $table->string('content_hash', 64);
            $table->text('description')->nullable();
            $table->foreignId('ignored_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('ignored_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dja_filter_ignores');
        Schema::dropIfExists('dja_description_filters');
    }
};

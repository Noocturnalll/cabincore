<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('role_tiers')) {
            Schema::create('role_tiers', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('role_id')->unique();
                $table->unsignedTinyInteger('tier_level')->default(1);
                $table->string('tier_name', 120);
                $table->string('description', 255)->nullable();
                $table->boolean('is_view_only')->default(true)->index();
                $table->string('sta_scope_mode', 30)->default('assigned_sta'); // assigned_sta | custom_stas | all
                $table->json('allowed_stations')->nullable();
                $table->json('module_permissions')->nullable();
                $table->boolean('is_active')->default(true)->index();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('role_tiers');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dashboard_module_snapshots', function (Blueprint $table) {
            $table->id();
            $table->string('module_key', 64);
            $table->string('scope_hash', 64);
            $table->json('scope_meta')->nullable();
            $table->longText('payload');
            $table->timestamp('synced_at')->index();
            $table->timestamp('expires_at')->nullable()->index();
            $table->timestamp('invalidated_at')->nullable()->index();
            $table->timestamps();

            $table->unique(['module_key', 'scope_hash']);
            $table->index(['module_key', 'invalidated_at', 'expires_at'], 'dash_snap_lookup_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dashboard_module_snapshots');
    }
};

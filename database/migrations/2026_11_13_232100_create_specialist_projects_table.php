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
        Schema::create('specialist_projects', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('title', 255);
            $table->string('reg', 20);
            $table->string('type', 100);
            $table->string('station', 50);
            $table->date('start_date');
            $table->date('target_date');
            $table->unsignedInteger('progress')->default(0);
            $table->string('lead', 100);
            $table->string('status', 30)->default('On Progress');
            $table->text('description')->nullable();
            $table->timestamps();

            $table->index(['status', 'station']);
            $table->index('reg');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('specialist_projects');
    }
};

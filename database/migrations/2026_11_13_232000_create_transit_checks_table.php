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
        Schema::create('transit_checks', function (Blueprint $table) {
            $table->id();
            $table->string('category', 10)->default('cbm'); // cbm or aiec
            $table->string('flight', 20);
            $table->string('reg', 20);
            $table->string('route', 50)->nullable();
            $table->string('station', 10);
            $table->string('time', 50)->nullable();
            $table->text('items_checked')->nullable();
            $table->text('defects')->nullable();
            $table->unsignedInteger('manpower')->nullable();
            $table->string('technician', 100)->nullable();
            $table->string('status', 30)->default('Cleared');
            $table->timestamps();

            $table->index(['category', 'station']);
            $table->index('reg');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transit_checks');
    }
};

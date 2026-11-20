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
        Schema::create('standard_defect_codes', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('ata_chapter', 20)->default('25-20');
            $table->string('item_group', 60);
            $table->string('defect_title', 150);
            $table->string('severity', 20)->default('NORMAL'); // NORMAL, URGENT, NO_GO
            $table->text('suggested_action')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('standard_defect_codes');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('ppt_themes')) {
            Schema::create('ppt_themes', function (Blueprint $table) {
                $table->id();
                $table->string('name', 120);
                $table->string('description', 255)->nullable();
                $table->string('background_image_path')->nullable();
                $table->string('pptx_template_path')->nullable();
                $table->string('logo_path')->nullable();
                $table->string('primary_color', 20)->default('#0F172A');
                $table->string('accent_color', 20)->default('#DC2626');
                $table->string('text_color', 20)->default('#FFFFFF');
                $table->boolean('is_active')->default(false)->index();
                $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ppt_themes');
    }
};

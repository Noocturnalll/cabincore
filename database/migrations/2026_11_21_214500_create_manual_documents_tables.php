<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('manual_documents')) {
            Schema::create('manual_documents', function (Blueprint $table): void {
                $table->id();
                $table->string('doc_type', 20)->index(); // AMM, IPC, CMM, SB, OTHER
                $table->string('title', 255);
                $table->string('aircraft_type', 40)->default('General')->index();
                $table->string('ata_chapter', 40)->nullable()->index();
                $table->string('document_no', 100)->nullable()->index();
                $table->string('revision_no', 50)->nullable();
                $table->string('file_path', 500);
                $table->string('original_filename', 255);
                $table->unsignedBigInteger('file_size')->default(0);
                $table->unsignedInteger('page_count')->default(0);
                $table->unsignedInteger('indexed_pages')->default(0);
                $table->string('status', 30)->default('indexed')->index(); // indexed, empty_text, failed
                $table->text('index_notes')->nullable();
                $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('manual_document_pages')) {
            Schema::create('manual_document_pages', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('manual_document_id')->constrained('manual_documents')->cascadeOnDelete();
                $table->unsignedInteger('page_number');
                $table->longText('content');
                $table->longText('content_normalized');
                $table->timestamps();

                $table->unique(['manual_document_id', 'page_number'], 'mdp_doc_page_unique');
                $table->index(['manual_document_id', 'page_number'], 'mdp_doc_page_idx');
            });
        }

        // Create SQLite FTS5 virtual table for instant full-text PDF page search when available
        if (DB::getDriverName() === 'sqlite') {
            try {
                DB::statement('CREATE VIRTUAL TABLE IF NOT EXISTS manual_document_pages_fts USING fts5(content, manual_document_id UNINDEXED, page_number UNINDEXED)');
            } catch (Throwable) {
                // Gracefully fall back to normalized LIKE queries if FTS5 extension is unavailable
            }
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            try {
                DB::statement('DROP TABLE IF EXISTS manual_document_pages_fts');
            } catch (Throwable) {
                // Ignore if FTS5 table does not exist
            }
        }

        Schema::dropIfExists('manual_document_pages');
        Schema::dropIfExists('manual_documents');
    }
};

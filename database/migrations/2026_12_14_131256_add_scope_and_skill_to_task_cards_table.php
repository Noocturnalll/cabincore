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
        if (! Schema::hasTable('task_cards')) {
            return;
        }

        Schema::table('task_cards', function (Blueprint $table) {
            if (! Schema::hasColumn('task_cards', 'scope')) {
                $table->string('scope', 100)->nullable()->index()->after('task_card_description');
            }
            if (! Schema::hasColumn('task_cards', 'skill')) {
                $table->string('skill', 64)->nullable()->index()->after('man_hour');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('task_cards')) {
            return;
        }

        Schema::table('task_cards', function (Blueprint $table) {
            if (Schema::hasColumn('task_cards', 'scope')) {
                $table->dropIndex(['scope']);
                $table->dropColumn('scope');
            }
            if (Schema::hasColumn('task_cards', 'skill')) {
                $table->dropIndex(['skill']);
                $table->dropColumn('skill');
            }
        });
    }
};

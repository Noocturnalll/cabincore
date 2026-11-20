<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Company ID card of the employee and the date it stops being valid (watched like the contract and the passport). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            if (! Schema::hasColumn('employees', 'id_card_no')) {
                $table->string('id_card_no', 50)->nullable();
            }
            if (! Schema::hasColumn('employees', 'id_card_expiry')) {
                $table->date('id_card_expiry')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->dropColumn(['id_card_no', 'id_card_expiry']);
        });
    }
};

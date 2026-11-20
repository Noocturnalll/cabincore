<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Halaman ICT PI dan ICT QAA memakai tabel yang sama; kolom ini yang memisahkan datanya
        Schema::table('ict_findings', function (Blueprint $table) {
            $table->string('category')->default('PI')->index();
        });

        $this->renamePermission('menu.ict.tbd', 'menu.ict.qaa');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $this->renamePermission('menu.ict.qaa', 'menu.ict.tbd');

        Schema::table('ict_findings', function (Blueprint $table) {
            $table->dropIndex(['category']);
            $table->dropColumn('category');
        });
    }

    /** Ganti nama izin akses supaya peran yang sudah memilikinya tidak kehilangan akses. */
    private function renamePermission(string $from, string $to): void
    {
        if (! Schema::hasTable('permissions')) {
            return;
        }

        $alreadyExists = DB::table('permissions')->where('name', $to)->exists();
        if (! $alreadyExists) {
            DB::table('permissions')->where('name', $from)->update(['name' => $to]);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};

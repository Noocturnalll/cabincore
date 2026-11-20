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
        Schema::table('assets', function (Blueprint $table) {
            $table->string('barcode')->nullable()->after('code')->index();
            $table->string('type')->nullable()->after('name');
            $table->string('brand')->nullable()->after('type');
            $table->string('color')->nullable()->after('brand');
            $table->string('year')->nullable()->after('color');
            $table->string('user_type')->default('PERSONAL')->after('year'); // PERSONAL / PUBLIC
            $table->string('pic_name')->nullable()->after('user_type');
            $table->string('pic_id_number')->nullable()->after('pic_name')->index();
            $table->string('room_name')->nullable()->after('pic_id_number');
            $table->string('room_code')->nullable()->after('room_name')->index();
        });

        Schema::create('asset_requests', function (Blueprint $table) {
            $table->id();
            $table->string('request_no')->nullable()->index(); // Barcode / Kode referensi REQ...
            $table->dateTime('request_date')->nullable();
            $table->string('requester_name')->nullable();
            $table->string('requester_id_number')->nullable()->index();
            $table->text('title'); // Asset name / nama pengajuan
            $table->string('item_type')->nullable(); // TYPE (HP, Obat, Roller blind, dll.)
            $table->string('category')->default('GENERAL');
            $table->string('brand')->nullable();
            $table->string('color')->nullable();
            $table->string('year')->nullable();
            $table->string('room_name')->nullable();
            $table->string('room_code')->nullable();
            $table->string('user_type')->default('PUBLIC'); // PUBLIC / PERSONAL
            $table->string('status')->default('SUDAH DITERIMA'); // SUDAH DITERIMA, SEBAGIAN DITERIMA, MENUNGGU PENGADAAN, DITOLAK
            $table->text('remarks')->nullable();
            $table->foreignId('converted_asset_id')->nullable()->constrained('assets')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('asset_requests');

        Schema::table('assets', function (Blueprint $table) {
            $table->dropColumn([
                'barcode',
                'type',
                'brand',
                'color',
                'year',
                'user_type',
                'pic_name',
                'pic_id_number',
                'room_name',
                'room_code',
            ]);
        });
    }
};

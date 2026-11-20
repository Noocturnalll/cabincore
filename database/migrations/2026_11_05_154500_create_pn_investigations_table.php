<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pn_investigations', function (Blueprint $table) {
            $table->id();
            $table->string('ticket_no', 50)->unique();
            $table->date('request_date');

            // Relation to NSRDI / EMRO
            $table->unsignedBigInteger('nsrdi_log_id')->nullable()->index();
            $table->string('nsrdi_number', 60)->nullable()->index();
            $table->string('aircraft_registration', 20)->index();
            $table->string('aoc', 20)->nullable();
            $table->string('ac_type', 50)->nullable();
            $table->string('station', 20)->nullable();

            // Request details (from Production / Inspector)
            $table->string('issue_type', 40)->default('Missing P/N'); // Missing P/N | P/N Mismatch
            $table->string('reported_pn', 100)->nullable();
            $table->text('defect_description');
            $table->string('photo_path')->nullable();
            $table->string('requested_by', 100)->nullable();
            $table->unsignedBigInteger('requester_id')->nullable();

            // Investigation Answer (from P/N Investigate Team)
            $table->string('valid_pn', 100)->nullable();
            $table->string('part_name', 150)->nullable();
            $table->string('ipc_ref', 120)->nullable();
            $table->string('cmm_ref', 120)->nullable();
            $table->string('amm_ref', 120)->nullable();
            $table->string('alternate_pn', 150)->nullable();
            $table->text('investigation_remarks')->nullable();

            $table->string('investigated_by', 100)->nullable();
            $table->unsignedBigInteger('investigator_id')->nullable();
            $table->timestamp('answered_at')->nullable();

            // Open | In Progress | Answered | Closed
            $table->string('status', 30)->default('Open')->index();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pn_investigations');
    }
};

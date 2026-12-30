<?php

use App\Console\Commands\CleanSerializedSelfAuditDefects;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        CleanSerializedSelfAuditDefects::cleanDatabase();
    }

    public function down(): void
    {
        // Data sanitization migration is intentionally irreversible.
    }
};

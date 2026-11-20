<?php

use App\Models\Aircraft;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        $aogList = [
            // Lion Air AOG (36)
            'PK-LEH', 'PK-LEJ', 'PK-LEV', 'PK-LEW', 'PK-LGJ', 'PK-LGL',
            'PK-LFO', 'PK-LFT', 'PK-LFU', 'PK-LGY', 'PK-LGZ',
            'PK-LHH', 'PK-LHI', 'PK-LHJ', 'PK-LHL', 'PK-LHM', 'PK-LHO',
            'PK-LJR', 'PK-LJS', 'PK-LJV', 'PK-LJW', 'PK-LJZ',
            'PK-LKH', 'PK-LKJ', 'PK-LKP', 'PK-LKQ', 'PK-LKW',
            'PK-LOH', 'PK-LOI', 'PK-LOJ',
            'PK-LRH', 'PK-LSI', 'PK-LSP', 'PK-LSR', 'PK-LSY', 'PK-LSZ',

            // Batik Air AOG (13)
            'PK-BKK', 'PK-BKQ', 'PK-BKU', 'PK-BLB', 'PK-LAJ', 'PK-LAW',
            'PK-LDH', 'PK-LUO', 'PK-LZH', 'PK-LZO', 'PK-LZZ', 'PK-LAV', 'PK-LZM',

            // Super Air Jet AOG (19)
            'PK-SAC', 'PK-SAJ', 'PK-SAK', 'PK-SAM', 'PK-SAO', 'PK-SAP',
            'PK-SAT', 'PK-SAU', 'PK-SAV', 'PK-SAY', 'PK-SAZ',
            'PK-SJR', 'PK-SJT', 'PK-SJU', 'PK-STT', 'PK-SJI', 'PK-SJJ', 'PK-SJK', 'PK-SJL',

            // Wings Air AOG (4)
            'PK-WFT', 'PK-WHF', 'PK-WHY', 'PK-WJF',
        ];

        Aircraft::whereIn('registration', $aogList)->update(['status' => 'AOG']);
    }

    public function down(): void
    {
        // Revert back if rolled back
        Aircraft::where('status', 'AOG')->update(['status' => 'Aktif']);
    }
};

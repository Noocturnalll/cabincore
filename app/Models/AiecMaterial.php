<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class AiecMaterial extends Model
{
    use SoftDeletes;

    public const DEFAULT_CRITERIA = [
        'GENERAL PART',
        'CHEMICAL',
        'EQUIPMENT & TOOLS',
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'min_stock' => 'float',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function stationStocks(): HasMany
    {
        return $this->hasMany(AiecStationStock::class);
    }

    public function usages(): HasMany
    {
        return $this->hasMany(AiecMaterialUsage::class);
    }

    public function dailyLogs(): HasMany
    {
        return $this->hasMany(AiecDailyStockLog::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Standard 51-item catalog matching the field AIEC station checklist.
     *
     * @return array<int, array{criteria: string, name: string, part_number: ?string, unit: string, default_note: ?string, sort_order: int}>
     */
    public static function defaultCatalog(): array
    {
        $items = [
            // GENERAL PART (22)
            ['GENERAL PART', 'SAFETY CARD A330 REVISI THN 2024REV.07', 'SAFETY-CARD-A330-R7', 'EA', null],
            ['GENERAL PART', 'BRAILLE SAFETY INSTRUCTION A320 CARD', 'SAJ-DO-03-DCOC-17-R0', 'EA', null],
            ['GENERAL PART', 'SAFETY INSTRCTION CARD, ISSUED 02, REV.00', 'SAJ-DO-03-DCOC-24-R0', 'EA', null],
            ['GENERAL PART', 'SAFETY CARD B737-900 REVISI THN 2024REV.10', 'SAFETY-CARD-B739-R10-2024', 'EA', null],
            ['GENERAL PART', 'SAFETY CARD B737-800 REVISI THN 2024REV.10', 'SAFETY-CARD-B738-R10', 'EA', null],
            ['GENERAL PART', 'SAFETY INSTRUCTION CARD A330 BATIK AIR', 'BA-OPF-02-066-REV 02', 'EA', null],
            ['GENERAL PART', 'SAFETY INSTRUCTION CARD A320 BATIK AIR', 'BA-OPF-02-059-REV 03', 'EA', null],
            ['GENERAL PART', 'SAFETY CARD B737-900 LION AIR (7 AUG 2025)', 'LA-DO-03-DFFA-29 REV.12', 'EA', null],
            ['GENERAL PART', 'SAFETY CARD B737-800 LION AIR (7 AUG 2025)', 'LA-DO-03-DFFA-28 REV.11', 'EA', null],
            ['GENERAL PART', 'SAFETY CARD A330 ARABIC (FLYNAS)', 'LA-DO-03-DFFA-38 REV00', 'EA', null],
            ['GENERAL PART', 'SAFETY CARD WINGS ATR-72 500/600 (AGUSTUS 2025)', 'SAFETY-CARD-ATR72-500/600-R6', 'EA', null],
            ['GENERAL PART', 'SAFETY CARD A330 LION AIR (7 AUG 2025)', 'LA-DO-03-DFFA-27 REV.8', 'EA', null],
            ['GENERAL PART', 'EXIT ROW SEATING BATIK AIR', 'ID-DS-03-SSQ-05.2025', 'EA', null],
            ['GENERAL PART', 'KRITERIA EXIT ROW SEATING CARD', 'SAJ-DO-03-DCOC-20-R0', 'EA', null],
            ['GENERAL PART', 'BRIEFING GUIDE FOR FA', 'SAJ-DO-03-DCOC-18-R0', 'EA', null],
            ['GENERAL PART', 'BRIEFING CARD LION REV.4 2019', 'BRIEF-CARD-L-R4', 'EA', null],
            ['GENERAL PART', 'KARTU DOA PERJALANAN - INVOCATION CARD', 'SAJ-DO-03-DCOC-27-R0', 'EA', null],
            ['GENERAL PART', 'INVOCARDS LION GROUP PVC (ACRILIC)', 'INVO-CARDS-LG_PVC', 'EA', null],
            ['GENERAL PART', 'AIRSICKNES BAG', 'AIRSICKNES-LG', 'EA', null],
            ['GENERAL PART', 'AIR SICKNESS BAG SAJ SABLON', 'AIRSICKNES-SAJ', 'EA', null],
            ['GENERAL PART', 'CHECKLIST AIEC', 'BT-RRF-081/R0', 'EA', null],
            ['GENERAL PART', 'ATTENDANCE LIST', null, 'LEMBAR', 'PRINT SENDIRI'],

            // CHEMICAL (9)
            ['CHEMICAL', 'CALLINGTON FRESH&CLEAN (3 IN 1)', '4950', 'EA', null],
            ['CHEMICAL', 'CALLINGTON ODOUR ELIMINATOR SPRAY 100 ML', 'AR0006500', 'EA', null],
            ['CHEMICAL', 'CLEANER- HAND SOAP GALLON', 'SOAP-GLN', 'LT', null],
            ['CHEMICAL', 'ALKALINE CLEANER', 'CHEMXTRA-SIGMA+FS-150', 'LT', null],
            ['CHEMICAL', 'AERO LEATHER CARE', '9040/25', 'BOTTLE', null],
            ['CHEMICAL', 'KI-KLEEN MULTI PURPOSE CLEANER', '9151/42', 'LT', null],
            ['CHEMICAL', 'CEE BEE RUG CLEANER 20060', 'CEEBEERUG', 'LT', null],
            ['CHEMICAL', 'AIRCRAFT EXTERIOR CLEANER, MIL-PRF-87937 TY IV', 'ARDROX-6025', 'LT', null],
            ['CHEMICAL', 'FRESHENER SOAK', 'HONEYBEE50C', 'LT', null],

            // EQUIPMENT & TOOLS (20)
            ['EQUIPMENT & TOOLS', 'KAIN MICROFIBER CLEANING CLOTCH MERK NAGATA', 'MICROFIBER-NAGATA', 'EA', null],
            ['EQUIPMENT & TOOLS', 'GLOVES LATEX EXAMINATION', 'GLOVE-LTX-EXM', 'EA', null],
            ['EQUIPMENT & TOOLS', 'SARUNG TANGAN PLASTIK', 'GLOVE-PLSTK', 'EA', null],
            ['EQUIPMENT & TOOLS', 'VACKUM (HITAM)', 'SVK15', 'EA', null],
            ['EQUIPMENT & TOOLS', 'VACKUM (PORTABLE)', null, 'EA', null],
            ['EQUIPMENT & TOOLS', 'VACKUM (MERAH)', 'AFQ380', 'EA', null],
            ['EQUIPMENT & TOOLS', 'KUAS', null, 'EA', null],
            ['EQUIPMENT & TOOLS', 'KANEBO', null, 'EA', null],
            ['EQUIPMENT & TOOLS', 'LAMPU TRIPOD LED', 'LAMP-SOROT-LED-2500WATT', 'EA', null],
            ['EQUIPMENT & TOOLS', 'KABEL ROLL 50 METER (KAIZER)', 'H05W-F', 'EA', null],
            ['EQUIPMENT & TOOLS', 'COVER PAD MASTER', 'BT29-GN-26', 'EA', null],
            ['EQUIPMENT & TOOLS', 'PAD MASTER', 'PAD-MASTER', 'EA', null],
            ['EQUIPMENT & TOOLS', 'TELESCOPIC STICK', 'TELESCOPIC-STICK', 'EA', null],
            ['EQUIPMENT & TOOLS', 'GLASSES-SAFETY', 'GOGGLE1', 'EA', null],
            ['EQUIPMENT & TOOLS', 'SAFETY HARNES', 'KW100436', 'EA', null],
            ['EQUIPMENT & TOOLS', 'MAJUN', null, 'KG', null],
            ['EQUIPMENT & TOOLS', 'DISPOSAL 60x100 cm', 'DISPSL-60X100CM-KG', 'KG', null],
            ['EQUIPMENT & TOOLS', 'EMBER', 'EMBER-5L', 'EA', null],
            ['EQUIPMENT & TOOLS', 'BOTOL SPRAY', 'STD-120-OTH', 'EA', null],
            ['EQUIPMENT & TOOLS', 'SIKAT KAYU ETERNA', 'SIKAT-ETERNA', 'EA', null],
        ];

        $out = [];
        foreach ($items as $idx => [$criteria, $name, $partNumber, $unit, $defaultNote]) {
            $out[] = [
                'criteria' => $criteria,
                'name' => $name,
                'part_number' => $partNumber,
                'unit' => $unit,
                'default_note' => $defaultNote,
                'sort_order' => ($idx + 1) * 10,
            ];
        }

        return $out;
    }

    public static function ensureDefaultCatalogSeeded(?int $userId = null): void
    {
        if (self::withTrashed()->exists()) {
            return;
        }

        foreach (self::defaultCatalog() as $row) {
            self::create([
                'criteria' => $row['criteria'],
                'name' => $row['name'],
                'part_number' => $row['part_number'],
                'unit' => $row['unit'],
                'min_stock' => 0,
                'default_note' => $row['default_note'],
                'sort_order' => $row['sort_order'],
                'is_active' => true,
                'created_by' => $userId,
                'updated_by' => $userId,
            ]);
        }
    }

    public static function parseDecimal(mixed $value): float
    {
        $raw = strtoupper(trim((string) $value));
        if ($raw === '' || $raw === 'NIL' || $raw === '-') {
            return 0.0;
        }

        $normalized = str_replace(',', '.', $raw);
        $clean = preg_replace('/[^0-9.\-]/', '', $normalized) ?? '';
        if ($clean === '' || ! is_numeric($clean)) {
            return 0.0;
        }

        return max(0.0, round((float) $clean, 2));
    }

    public static function formatQty(float $qty, bool $indonesianComma = false): string
    {
        if ($qty <= 0.0) {
            return 'NIL';
        }

        $rounded = round($qty, 2);
        if (abs($rounded - round($rounded)) < 0.005) {
            return (string) (int) round($rounded);
        }

        $formatted = rtrim(rtrim(number_format($rounded, 2, '.', ''), '0'), '.');

        return $indonesianComma ? str_replace('.', ',', $formatted) : $formatted;
    }
}

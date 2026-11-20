<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PnMaster extends Model
{
    use HasFactory;

    protected $fillable = [
        'part_number',
        'description',
        'category',
        'ata_chapter',
        'effectivity_aoc',
        'effectivity_ac_type',
        'effectivity_ac_reg',
        'effectivity_summary',
        'amm_ref',
        'cmm_ref',
        'ipc_ref',
        'alternate_pn',
        'vendor_name',
        'drawing_no',
        'catalog_source',
        'remarks',
        'is_active',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /**
     * Standard AOC / Operators in Lion Group ecosystem.
     *
     * @return array<string, string>
     */
    public static function getAocOptions(): array
    {
        return [
            'JT' => 'Lion Air (JT)',
            'ID' => 'Batik Air (ID)',
            'IW' => 'Wings Air (IW)',
            'IU' => 'Super Air Jet (IU)',
            'OD' => 'Batik Air Malaysia (OD)',
            'SL' => 'Thai Lion Air (SL)',
        ];
    }

    /**
     * Standard Aircraft Types.
     *
     * @return array<string, string>
     */
    public static function getAcTypeOptions(): array
    {
        return [
            'B737-800' => 'Boeing 737-800 NG',
            'B737-900ER' => 'Boeing 737-900ER',
            'B737-MAX8' => 'Boeing 737 MAX 8',
            'B737-MAX9' => 'Boeing 737 MAX 9',
            'A320-200' => 'Airbus A320-200 Classic',
            'A320-NEO' => 'Airbus A320 Neo (SpaceFlex)',
            'A330-300' => 'Airbus A330-300 Widebody',
            'A330-900' => 'Airbus A330-900 Neo Widebody',
            'ATR72-500' => 'ATR 72-500 Turboprop',
            'ATR72-600' => 'ATR 72-600 Turboprop',
        ];
    }

    /**
     * Standard Cabin Equipment Categories.
     *
     * @return array<string, string>
     */
    public static function getCategoryOptions(): array
    {
        return [
            'PAX SEAT' => 'Passenger Seats (ATA 25)',
            'LAVATORY' => 'Lavatory System & Modules (ATA 25 / 38)',
            'GALLEY' => 'Galley & Catering Monuments (ATA 25)',
            'LIGHTING' => 'Cabin & Reading Lighting (ATA 33)',
            'CABIN LINING' => 'Cabin Linings, Sidewalls & Bins (ATA 25)',
            'DOOR & EXIT' => 'Doors & Emergency Exits (ATA 52)',
            'EMERGENCY EQUIPMENT' => 'Emergency Equipment (FAK, POB, Slide) (ATA 25)',
            'COCKPIT' => 'Flight Deck / Cockpit (ATA 25)',
            'GENERAL HARDWARE' => 'General Fasteners & Hardware',
        ];
    }

    /**
     * Search scope supporting multi-keyword search across PN, description, IPC, CMM, AMM, alternate PN.
     */
    public function scopeSearch(Builder $query, string $term): Builder
    {
        $term = trim($term);
        if ($term === '') {
            return $query;
        }

        $cleanTerm = str_replace(['%', '_'], ['\\%', '\\_'], $term);
        $words = preg_split('/\s+/', mb_strtolower($term), -1, PREG_SPLIT_NO_EMPTY) ?: [$term];

        return $query->where(function (Builder $q) use ($words, $cleanTerm) {
            // Direct exact or prefix match on part_number takes highest priority
            $q->where('part_number', 'like', '%'.$cleanTerm.'%')
                ->orWhere('description', 'like', '%'.$cleanTerm.'%')
                ->orWhere('alternate_pn', 'like', '%'.$cleanTerm.'%')
                ->orWhere('ipc_ref', 'like', '%'.$cleanTerm.'%')
                ->orWhere('cmm_ref', 'like', '%'.$cleanTerm.'%')
                ->orWhere('amm_ref', 'like', '%'.$cleanTerm.'%')
                ->orWhere('vendor_name', 'like', '%'.$cleanTerm.'%')
                ->orWhere('effectivity_aoc', 'like', '%'.$cleanTerm.'%')
                ->orWhere('effectivity_ac_type', 'like', '%'.$cleanTerm.'%')
                ->orWhere('effectivity_ac_reg', 'like', '%'.$cleanTerm.'%');

            // Also multi-word matching
            if (count($words) > 1) {
                $q->orWhere(function (Builder $sub) use ($words) {
                    foreach ($words as $word) {
                        $w = str_replace(['%', '_'], ['\\%', '\\_'], $word);
                        $sub->where(function (Builder $wSub) use ($w) {
                            $wSub->where('part_number', 'like', '%'.$w.'%')
                                ->orWhere('description', 'like', '%'.$w.'%')
                                ->orWhere('effectivity_aoc', 'like', '%'.$w.'%')
                                ->orWhere('effectivity_ac_type', 'like', '%'.$w.'%');
                        });
                    }
                });
            }
        });
    }

    /**
     * Formats alternate P/Ns into an array.
     *
     * @return array<int, string>
     */
    public function getAlternatePnsAttribute(): array
    {
        if (empty($this->alternate_pn)) {
            return [];
        }

        return array_values(array_filter(array_map('trim', preg_split('/[,;\n]+/', (string) $this->alternate_pn))));
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class TaskCard extends Model
{
    /** @var array<int, string> */
    public const SKILL_OPTIONS = ['CA', 'A/P', 'MECH', 'MECH, A/P', 'CA, A/P'];

    /** @var array<int, string> */
    private const PLACEHOLDERS = [
        '-', '--', '---', 'N/A', 'NA', 'NONE', 'NULL', 'NIL', '.',
    ];

    protected $fillable = [
        'task_card',
        'task_card_key',
        'aircraft_type',
        'aircraft_type_key',
        'task_card_description',
        'scope',
        'wo_description',
        'wo_category',
        'ata',
        'operator',
        'man_hour',
        'skill',
        'rii',
        'etops',
        'eru',
        'iera',
        'materials',
        'tools',
        'notes',
        'file_path',
        'file_extension',
        'file_size',
        'source',
        'first_wo_number',
        'first_aircraft_registration',
        'captured_at',
        'created_by',
        'updated_by',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $card): void {
            $card->task_card = self::cleanString($card->task_card) ?? '';
            $card->task_card_key = self::normalizeTaskCard($card->task_card);

            $cleanType = self::normalizeAircraftType($card->aircraft_type);
            $card->aircraft_type = $cleanType !== '' ? $cleanType : null;
            $card->aircraft_type_key = $cleanType;

            $scope = self::cleanString($card->scope);
            $card->scope = ($scope !== null && ! self::isPlaceholder($scope)) ? $scope : null;

            $card->skill = self::normalizeSkill($card->skill);

            if ($card->wo_category !== null) {
                $cat = strtoupper(trim((string) $card->wo_category));
                $card->wo_category = $cat !== '' && ! self::isPlaceholder($cat) ? $cat : null;
            }
            if ($card->ata !== null) {
                $ata = trim((string) $card->ata);
                $card->ata = $ata !== '' && ! self::isPlaceholder($ata) ? $ata : null;
            }
            if ($card->operator !== null) {
                $op = strtoupper(trim((string) $card->operator));
                $card->operator = $op !== '' && ! self::isPlaceholder($op) ? $op : null;
            }
        });
    }

    protected function casts(): array
    {
        return [
            'man_hour' => 'decimal:2',
            'captured_at' => 'datetime',
        ];
    }

    public static function normalizeTaskCard(?string $value): string
    {
        $clean = self::cleanString($value);
        if ($clean === null || self::isPlaceholder($clean)) {
            return '';
        }

        return strtoupper($clean);
    }

    public static function normalizeAircraftType(?string $value): string
    {
        $clean = self::cleanString($value);
        if ($clean === null || self::isPlaceholder($clean)) {
            return '';
        }

        $upper = strtoupper($clean);

        if (preg_match('/^(?:BOEING\s+)?(?:B?\s*737(?:\s*NG|\s*MAX(?:\s*\d+)?|\-\d+[A-Z0-9]*|\-\s*MAX\s*\d+)?|B\s*738(?:\s*MAX)?|B\s*739(?:\s*ER)?|B3[89]M)\b/', $upper) === 1) {
            return 'B737';
        }

        if (preg_match('/^(?:AIRBUS\s+)?(?:A\s*320(?:\s*NEO|\-\d+[A-Z0-9]*)?|A20N)\b/', $upper) === 1) {
            return 'A320';
        }

        if (preg_match('/^(?:AIRBUS\s+)?(?:A\s*321(?:\s*NEO|\-\d+[A-Z0-9]*)?|A21N)\b/', $upper) === 1) {
            return 'A321';
        }

        if (preg_match('/^(?:AIRBUS\s+)?(?:A\s*330(?:\s*NEO|\-\d+[A-Z0-9]*)?|A33[239])\b/', $upper) === 1) {
            return 'A330';
        }

        if (preg_match('/^(?:ATR[\s\-]*72(?:\-\d+[A-Z0-9]*)?|AT7[256])\b/', $upper) === 1) {
            return 'ATR72';
        }

        if (preg_match('/^(?:ATR[\s\-]*42(?:\-\d+[A-Z0-9]*)?|AT4[25])\b/', $upper) === 1) {
            return 'ATR42';
        }

        return $upper;
    }

    /**
     * Build a canonical description fingerprint to catch duplicate task cards with slightly different codes
     * for the same aircraft family (e.g., Aircraft Fumigation or Potable Water variants on B737).
     */
    public static function normalizeDescriptionKey(?string $description): string
    {
        $clean = self::cleanString($description);
        if ($clean === null || self::isPlaceholder($clean)) {
            return '';
        }

        $upper = strtoupper($clean);

        if (preg_match('/\bAIRCRAFT\s+FUMIGAT/i', $upper) === 1 || preg_match('/\bWO\s+FUMIGAS/i', $upper) === 1) {
            return 'AIRCRAFT FUMIGATION';
        }

        $stripped = preg_replace(
            '/(?:\b(?:FOR|ON)\s+)?(?:BOEING\s+|AIRBUS\s+)?(?:B\s*737(?:NG|MAX|\-\d+[A-Z0-9]*|\s*MAX\s*\d+)?|B\s*738(?:MAX)?|B\s*739(?:ER)?|B3[89]M|A\s*320(?:\s*NEO|\-\d+[A-Z0-9]*)?|A20N|A\s*321(?:\s*NEO|\-\d+[A-Z0-9]*)?|A21N|A\s*330(?:\s*NEO|\-\d+[A-Z0-9]*)?|A33[239]|ATR[\s\-]*72(?:\-\d+[A-Z0-9]*)?|AT7[256]|ATR[\s\-]*42(?:\-\d+[A-Z0-9]*)?|AT4[25])(?:\s+AIRCRAFT)?\b/i',
            ' ',
            $upper
        ) ?? $upper;

        $normalized = preg_replace('/[^A-Z0-9]+/', ' ', $stripped) ?? '';
        $normalized = trim((string) preg_replace('/\s+/', ' ', $normalized));

        return $normalized;
    }

    /**
     * Find an existing TaskCard that duplicates either (task_card_key, aircraft_type_key)
     * or the canonical description fingerprint within the same aircraft family.
     */
    public static function findDuplicateForAircraft(
        string $tcKey,
        string $typeKey,
        ?string $description = null,
        ?int $ignoreId = null
    ): ?self {
        $exact = self::query()
            ->where('task_card_key', $tcKey)
            ->where('aircraft_type_key', $typeKey)
            ->when($ignoreId !== null, static fn ($q) => $q->where('id', '!=', $ignoreId))
            ->first();

        if ($exact !== null) {
            return $exact;
        }

        $descKey = self::normalizeDescriptionKey($description);
        if (strlen($descKey) < 4) {
            return null;
        }

        return self::query()
            ->where('aircraft_type_key', $typeKey)
            ->when($ignoreId !== null, static fn ($q) => $q->where('id', '!=', $ignoreId))
            ->whereNotNull('task_card_description')
            ->where('task_card_description', '!=', '')
            ->get(['id', 'task_card', 'task_card_key', 'aircraft_type', 'aircraft_type_key', 'task_card_description'])
            ->first(static fn (self $row): bool => self::normalizeDescriptionKey($row->task_card_description) === $descKey);
    }

    public static function normalizeSkill(?string $value): ?string
    {
        $clean = self::cleanString($value);
        if ($clean === null || self::isPlaceholder($clean)) {
            return null;
        }

        $parts = [];
        foreach (explode(',', $clean) as $part) {
            $token = strtoupper((string) (self::cleanString($part) ?? ''));
            if ($token === '' || self::isPlaceholder($token) || in_array($token, $parts, true)) {
                continue;
            }
            $parts[] = $token;
        }

        return $parts !== [] ? implode(', ', $parts) : null;
    }

    public static function cleanString(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $normalized = preg_replace('/\s+/u', ' ', trim($value));

        return $normalized !== null && $normalized !== '' ? $normalized : null;
    }

    public static function isPlaceholder(?string $value): bool
    {
        if ($value === null) {
            return true;
        }
        $upper = strtoupper(trim($value));

        return $upper === '' || in_array($upper, self::PLACEHOLDERS, true);
    }

    public function aircraftTypeLabel(): string
    {
        return $this->aircraft_type_key !== '' ? $this->aircraft_type_key : 'UMUM / TANPA TIPE';
    }

    public function fileExists(): bool
    {
        return $this->file_path !== null
            && $this->file_path !== ''
            && Storage::disk('public')->exists($this->file_path);
    }

    public function downloadFilename(): string
    {
        $ext = $this->file_extension ?: pathinfo((string) $this->file_path, PATHINFO_EXTENSION);
        $base = $this->task_card_key.($this->aircraft_type_key !== '' ? '-'.$this->aircraft_type_key : '');

        return (Str::slug($base) ?: 'task-card').($ext ? '.'.$ext : '');
    }

    public function typeClass(): string
    {
        return match (strtolower((string) $this->file_extension)) {
            'xlsx', 'xls', 'csv' => 'xls',
            'pdf' => 'pdf',
            'docx', 'doc', 'txt' => 'doc',
            'pptx', 'ppt' => 'ppt',
            default => 'other',
        };
    }
}

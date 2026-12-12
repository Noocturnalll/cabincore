<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DjaDescriptionFilter extends Model
{
    protected $fillable = [
        'kind',
        'description',
        'normalized_key',
        'is_active',
        'created_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public static function normalizeKey(?string $text): string
    {
        $clean = trim((string) preg_replace('/\s+/', ' ', mb_strtoupper(trim((string) $text))));
        if ($clean === '' || $clean === '-') {
            return '';
        }

        return mb_substr($clean, 0, 191);
    }

    public static function register(string $kind, ?string $description, ?int $userId = null): ?self
    {
        $normKind = strtolower(trim($kind));
        if (! in_array($normKind, ['wo', 'dmi'], true)) {
            return null;
        }

        $display = trim((string) preg_replace('/\s+/', ' ', (string) $description));
        $key = self::normalizeKey($display);
        if ($key === '') {
            return null;
        }

        return self::updateOrCreate(
            [
                'kind' => $normKind,
                'normalized_key' => $key,
            ],
            [
                'description' => $display,
                'is_active' => true,
                'created_by' => $userId,
            ]
        );
    }

    /**
     * Resolve the primary filter label used by Quick Filter for a mapped/review row.
     * For WO rows, prefer the sheet's TASK CARD value first, then TASK CARD DESCRIPTION, then description.
     */
    public static function primaryDescription(string $kind, ?string $taskCardDescription, ?string $description, ?string $taskCard = null): string
    {
        $normKind = strtolower(trim($kind));
        $card = trim((string) $taskCard);
        $tc = trim((string) $taskCardDescription);
        $desc = trim((string) $description);

        if ($normKind === 'wo') {
            if ($card !== '' && $card !== '-') {
                return $card;
            }
            if ($tc !== '' && $tc !== '-') {
                return $tc;
            }
        }

        return $desc !== '-' ? $desc : '';
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DjaFilterIgnore extends Model
{
    protected $fillable = [
        'row_key',
        'kind',
        'content_hash',
        'description',
        'ignored_by',
        'ignored_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'ignored_at' => 'datetime',
        ];
    }

    public function ignorer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ignored_by');
    }

    /**
     * Compute a stable content hash so unchanged non-CBM rows stay suppressed while updated rows re-enter the queue.
     *
     * @param  array<string, mixed>  $mapped
     */
    public static function contentHashFor(array $mapped): string
    {
        $taskCard = DjaDescriptionFilter::normalizeKey($mapped['task_card'] ?? ($mapped['log']['task_card'] ?? null));
        $tcDesc = DjaDescriptionFilter::normalizeKey($mapped['task_card_description'] ?? ($mapped['log']['task_card_description'] ?? null));
        $desc = DjaDescriptionFilter::normalizeKey($mapped['description'] ?? null);
        $cat = strtoupper(trim((string) ($mapped['category'] ?? '')));
        $sta = strtoupper(trim((string) ($mapped['station'] ?? '')));

        return md5(implode('|', [$taskCard, $tcDesc, $desc, $cat, $sta]));
    }
}

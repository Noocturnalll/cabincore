<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ManualDocumentPage extends Model
{
    protected $fillable = [
        'manual_document_id',
        'page_number',
        'content',
        'content_normalized',
    ];

    protected function casts(): array
    {
        return [
            'page_number' => 'integer',
        ];
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(ManualDocument::class, 'manual_document_id');
    }
}

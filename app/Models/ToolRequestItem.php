<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ToolRequestItem extends Model
{
    use HasFactory;

    protected $table = 'tool_request_items';

    protected $fillable = [
        'tool_request_id',
        'tool_equipment_id',
        'item_name',
        'item_kind',
        'type',
        'category',
        'unit',
        'qty_requested',
        'qty_approved',
        'qty_received',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'qty_requested' => 'integer',
            'qty_approved' => 'integer',
            'qty_received' => 'integer',
        ];
    }

    public function toolRequest(): BelongsTo
    {
        return $this->belongsTo(ToolRequest::class);
    }

    public function catalogTool(): BelongsTo
    {
        return $this->belongsTo(ToolEquipment::class, 'tool_equipment_id');
    }
}

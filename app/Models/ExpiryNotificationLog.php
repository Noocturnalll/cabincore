<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExpiryNotificationLog extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'due_date' => 'date',
            'milestone_days' => 'integer',
            'sent_at' => 'datetime',
        ];
    }
}

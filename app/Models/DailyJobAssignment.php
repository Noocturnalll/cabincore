<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class DailyJobAssignment extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'source_spreadsheet_id',
        'aircraft_registration',
        'date',
        'last_dja_date',
        'task_id',
        'job_type',
        'description',
        'reappeared_note',
        'station',
    ];

    public function getDescriptionAttribute(): ?string
    {
        if (! empty($this->attributes['description'])) {
            return $this->attributes['description'];
        }

        return $this->woLogs->first()?->description
            ?? $this->dmiLogs->first()?->description
            ?? $this->nsrdiLogs->first()?->description
            ?? $this->cmlLogs->first()?->description;
    }

    public function cmlLogs()
    {
        return $this->hasMany(CmlLog::class, 'dja_id');
    }

    public function nsrdiLogs()
    {
        return $this->hasMany(NsrdiLog::class, 'dja_id');
    }

    public function dmiLogs()
    {
        return $this->hasMany(DmiLog::class, 'dja_id');
    }

    public function woLogs()
    {
        return $this->hasMany(WoLog::class, 'dja_id');
    }
}

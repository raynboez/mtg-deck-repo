<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CalendarEvent extends Model
{
    protected $table = 'calendar_events';

    protected $fillable = ['date', 'title', 'color', 'repeat_annually', 'created_by'];

    protected $casts = [
        'date' => 'date:Y-m-d',
        'repeat_annually' => 'boolean',
    ];

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by', 'user_id');
    }
}

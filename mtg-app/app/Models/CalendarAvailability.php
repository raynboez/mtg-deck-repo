<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CalendarAvailability extends Model
{
    protected $table = 'calendar_availability';

    protected $fillable = ['user_id', 'date', 'status'];

    protected $casts = ['date' => 'date:Y-m-d'];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }
}

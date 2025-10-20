<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class Details extends Model
{
    protected $table = 'details';

    protected $fillable = [
        'sender',
        'request_type',
        'user_id',
        'plate_number',
        'date',
        'status',
        'category',
        'notes',
    ];

    protected $casts = [
        'date' => 'date',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}

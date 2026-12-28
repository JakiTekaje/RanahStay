<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Policy extends Model
{
    protected $fillable = [
        'refund_percent',
        'max_reschedule_days',
    ];
}

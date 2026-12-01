<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ActivityLog extends Model
{
    protected $fillable = [
        'event_name',
        'subject_type',
        'subject_id',
        'description',
    ];
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TelemetryLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'device_id',
        'type',
        'payload',
    ];

    protected $casts = [
        'payload' => 'array',
    ];
}

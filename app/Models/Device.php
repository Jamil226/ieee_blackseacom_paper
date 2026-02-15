<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Device extends Model
{
    protected $fillable = [
        'device_id', 'reg_token_hash', 'reg_token_enc', 'registered_at', 'reg_expires_at',
    ];

    protected $casts = [
        'registered_at' => 'datetime',
        'reg_expires_at' => 'datetime',
    ];
}

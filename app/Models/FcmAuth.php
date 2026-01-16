<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FcmAuth extends Model
{
    protected $fillable = [
        'name',
        'email',
        'login_key',
        'fcm_token',
    ];

    protected $table = 'fcmauths';
}

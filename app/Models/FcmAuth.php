<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FcmAuth extends Model
{
    protected $fillable = [
        'name',
        'email',
        'login_key',
        'fcm_token',
        'failed_login_attempts',
        'locked_until',
    ];

    protected $table = 'fcmauths';

    protected $hidden = [
        'login_key',
    ];

    protected $casts = [
        'failed_login_attempts' => 'integer',
        'locked_until' => 'datetime',
    ];

    public function deviceTokens(): HasMany
    {
        return $this->hasMany(DeviceToken::class, 'user_id');
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class, 'user_id');
    }
}
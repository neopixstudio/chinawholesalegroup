<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SeoNotFoundLog extends Model
{
    protected $fillable = ['path', 'hits', 'last_referer', 'last_user_agent', 'last_seen_at'];

    protected $casts = ['last_seen_at' => 'datetime'];
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Single row (id 1): the Claude connector's on/off switch. */
class McpSetting extends Model
{
    protected $fillable = ['id', 'enabled'];

    protected $casts = ['enabled' => 'boolean'];
}

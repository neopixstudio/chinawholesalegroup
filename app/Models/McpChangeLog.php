<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One change Claude made through its connector. */
class McpChangeLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['tool', 'model', 'record_id', 'action', 'before', 'after', 'admin_id', 'ip'];

    protected $casts = ['before' => 'array', 'after' => 'array'];
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** The secret key of one admin's own Claude (MCP) link; see App\Mcp\McpKey. */
class McpAdminKey extends Model
{
    protected $fillable = ['admin_id', 'secret_key', 'key_hash', 'key_generated_at'];

    protected $hidden = ['secret_key', 'key_hash'];

    protected $casts = ['secret_key' => 'encrypted', 'key_generated_at' => 'datetime'];
}

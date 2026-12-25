<?php

use App\Http\Middleware\VerifyMcpKey;
use App\Mcp\Servers\ShopServer;
use Laravel\Mcp\Facades\Mcp;

// Secret-link MCP endpoint for Claude; the links are made in Admin → Settings → Claude.
Mcp::web('/mcp/{key}', ShopServer::class)
    ->middleware(['throttle:60,1', VerifyMcpKey::class]); // throttle first, so wrong-key guesses are limited too

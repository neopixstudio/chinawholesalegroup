<?php

namespace App\Http\Middleware;

use App\Mcp\McpKey;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Guards Claude's secret-link endpoint. Any failure is a plain 404, like an address that does not exist. */
class VerifyMcpKey
{
    public function __construct(private McpKey $mcpKey) {}

    public function handle(Request $request, Closure $next): Response
    {
        $admin = $this->mcpKey->enabled() ? $this->mcpKey->adminFor((string) $request->route('key')) : null;
        abort_unless($admin !== null, 404);

        $request->route()->forgetParameter('key');

        // Claude acts as the admin whose link this is, for this request only.
        Auth::guard('admin')->setUser($admin);

        return $next($request);
    }
}

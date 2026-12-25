<?php

namespace App\Http\Middleware;

use App\Models\SeoNotFoundLog;
use App\Models\SeoRedirect;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Storefront redirects managed in Admin → SEO → Redirects, plus logging of
 * 404s so broken links can be found and redirected.
 */
class SeoRedirects
{
    // /mcp: the address holds an admin's secret Claude key, which must not end up in the 404 log.
    private const SKIP_PREFIXES = ['/admin', '/seller', '/livewire', '/build', '/storage', '/_', '/api', '/up', '/mcp'];

    private const ASSET_EXTENSIONS = ['js', 'css', 'map', 'png', 'jpg', 'jpeg', 'gif', 'svg', 'webp', 'ico', 'woff', 'woff2', 'ttf', 'php', 'env', 'xml', 'txt'];

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethod('GET') && ! $request->isMethod('HEAD')) {
            return $next($request);
        }

        $path = SeoRedirect::normalize($request->getPathInfo());

        if (! $this->skipped($path)) {
            $map = SeoRedirect::map();
            if (isset($map[$path])) {
                [$to, $status, $id] = $map[$path];
                SeoRedirect::whereKey($id)->update(['hits' => \DB::raw('hits + 1'), 'last_hit_at' => now()]);

                $target = Str::startsWith($to, ['http://', 'https://']) ? $to : url($to);
                if ($query = (string) $request->server('QUERY_STRING')) {
                    $target .= (str_contains($target, '?') ? '&' : '?') . $query;
                }

                return redirect()->to($target, in_array((int) $status, [301, 302, 307, 308], true) ? (int) $status : 301);
            }
        }

        $response = $next($request);

        if ($response->getStatusCode() === 404 && ! $this->skipped($path) && ! $this->isBot404Noise($path)) {
            $this->log404($request, $path);
        }

        return $response;
    }

    private function skipped(string $path): bool
    {
        foreach (self::SKIP_PREFIXES as $prefix) {
            if ($path === $prefix || str_starts_with($path, $prefix . '/')) {
                return true;
            }
        }

        return false;
    }

    /** Vulnerability scanners hammer wp-login.php etc. - don't fill the log with them. */
    private function isBot404Noise(string $path): bool
    {
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        return in_array($ext, self::ASSET_EXTENSIONS, true)
            || preg_match('~(wp-|wordpress|xmlrpc|phpmyadmin|\.git|cgi-bin|vendor/)~i', $path);
    }

    private function log404(Request $request, string $path): void
    {
        try {
            $log = SeoNotFoundLog::firstOrNew(['path' => mb_substr($path, 0, 500)]);
            $log->hits = $log->exists ? $log->hits + 1 : 1;
            $log->last_referer = mb_substr((string) $request->headers->get('referer'), 0, 1000) ?: $log->last_referer;
            $log->last_user_agent = mb_substr((string) $request->userAgent(), 0, 500);
            $log->last_seen_at = now();
            $log->save();
        } catch (\Throwable) {
            // Never break a page because logging failed.
        }
    }
}

<?php

namespace App\Http\Middleware;

use App\Models\Affiliate;
use App\Models\AffiliateClick;
use App\Support\MarketplaceSettings;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * A visit through an affiliate's ?ref=CODE link remembers the affiliate for the
 * cookie period (the last link clicked wins) and is counted as a click.
 */
class TrackAffiliateReferral
{
    public function handle(Request $request, Closure $next): Response
    {
        $code = $request->isMethod('GET') ? strtoupper(trim((string) $request->query('ref'))) : '';

        if ($code !== '' && strlen($code) <= 20 && ($affiliate = Affiliate::where('code', $code)->where('status', 'approved')->first())) {
            Cookie::queue(Affiliate::COOKIE, (string) $affiliate->id, MarketplaceSettings::cookieDays() * 1440);

            $ipHash = hash('sha256', $request->ip() . '|' . config('app.key'));
            $counted = $affiliate->clicks()->where('ip_hash', $ipHash)->where('created_at', '>=', now()->subHour())->exists();
            if (! $counted) {
                $affiliate->clicks()->create([
                    'landing_url' => Str::limit($request->getRequestUri(), 497),
                    'referer' => Str::limit((string) $request->headers->get('referer'), 497) ?: null,
                    'ip_hash' => $ipHash,
                ]);
            }
        }

        return $next($request);
    }
}

<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * IndexNow: instantly notify Bing, Yandex, Seznam, Naver (and others sharing the protocol)
 * about new/changed URLs. https://www.indexnow.org
 */
class IndexNow
{
    public static function active(): bool
    {
        return Seo::enabled('seo_indexnow_enabled') && filled(Seo::get('seo_indexnow_key'))
            && ! Seo::enabled('seo_discourage_indexing');
    }

    /** @param string[] $urls */
    public static function submit(array $urls): bool
    {
        $urls = array_values(array_unique(array_filter($urls)));
        if (! $urls || ! self::active()) {
            return false;
        }

        $host = parse_url(url('/'), PHP_URL_HOST);
        $key = Seo::get('seo_indexnow_key');

        foreach (array_chunk($urls, 10000) as $chunk) {
            $response = Http::timeout(20)->acceptJson()->post('https://api.indexnow.org/indexnow', [
                'host'        => $host,
                'key'         => $key,
                'keyLocation' => url("{$key}.txt"),
                'urlList'     => $chunk,
            ]);

            if (! $response->successful() && $response->status() !== 202) {
                Log::warning('IndexNow submit failed', ['status' => $response->status(), 'body' => $response->body()]);
                throw new \RuntimeException("IndexNow rejected the request (HTTP {$response->status()}). Check the key file is reachable at " . url("{$key}.txt"));
            }
        }

        return true;
    }

    public static function submitAll(): int
    {
        if (! self::active()) {
            throw new \RuntimeException('Switch IndexNow on (with a generated key) and save first.');
        }

        $urls = Sitemap::allUrls();
        self::submit($urls);

        return count($urls);
    }
}

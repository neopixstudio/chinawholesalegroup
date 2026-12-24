<?php

namespace App\Services\Alibaba;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Small client for the 1688.com open platform (open.1688.com).
 *
 * Every call is POSTed to {base_url}/param2/1/{namespace}/{api}/{appKey} with the
 * business parameters, a millisecond timestamp, the user's access token, and an
 * HMAC-SHA1 signature:
 *   sign = UPPER(HEX(HMAC_SHA1(urlPath . sortedKeyValuePairs, appSecret)))
 * urlPath starts at "param2" and stops before the "?".
 */
class Client1688
{
    public function configured(): bool
    {
        return filled(config('services.1688.app_key'))
            && filled(config('services.1688.app_secret'))
            && filled(config('services.1688.access_token'));
    }

    /**
     * Product details for one 1688 offer ID.
     *
     * @return array<string, mixed> the productInfo object
     */
    public function product(string|int $productId): array
    {
        $info = $this->call('com.alibaba.product', 'alibaba.product.get', [
            'productID' => (string) $productId,
            'webSite' => '1688',
        ])['productInfo'] ?? null;

        if (! is_array($info) || empty($info)) {
            throw new RuntimeException("1688 returned no data for product {$productId}.");
        }

        return $info;
    }

    /**
     * Runs one API method. Returns the "result" object from the response.
     *
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    public function call(string $namespace, string $api, array $params): array
    {
        if (! $this->configured()) {
            throw new RuntimeException('1688 API keys are not set. Go to Admin → Settings → System → 1688 product sync, or fill ALIBABA_1688_APP_KEY, ALIBABA_1688_APP_SECRET and ALIBABA_1688_ACCESS_TOKEN in .env.');
        }

        $appKey = (string) config('services.1688.app_key');
        $secret = (string) config('services.1688.app_secret');

        $params = array_filter($params, fn ($value) => $value !== null && $value !== '');
        $params['_aop_timestamp'] = (string) (int) floor(microtime(true) * 1000);
        $params['access_token'] = (string) config('services.1688.access_token');

        $urlPath = "param2/1/{$namespace}/{$api}/{$appKey}";
        $params['_aop_signature'] = $this->sign($urlPath, $params, $secret);

        $url = rtrim((string) config('services.1688.base_url'), '/').'/'.$urlPath;

        try {
            $response = Http::asForm()->timeout(20)->post($url, $params);
        } catch (\Throwable $e) {
            throw new RuntimeException('Could not reach 1688: '.$e->getMessage(), 0, $e);
        }

        $body = $response->json();
        $body = is_array($body) ? $body : (json_decode((string) $response->body(), true) ?: []);

        $error = $body['errorMessage'] ?? $body['error_message'] ?? $body['errorMsg'] ?? null;
        $code = $body['errorCode'] ?? $body['error_code'] ?? null;

        if ($response->failed() || ($error && $code !== '0' && $code !== 0)) {
            throw new RuntimeException('1688 API error: '.($error ?: 'HTTP '.$response->status()));
        }

        $result = $body['result'] ?? $body;

        if (! is_array($result)) {
            throw new RuntimeException('1688 returned an unexpected response.');
        }

        return $result;
    }

    /**
     * @param  array<string, mixed>  $params
     */
    public function sign(string $urlPath, array $params, string $secret): string
    {
        unset($params['_aop_signature']);
        ksort($params);

        $factor = $urlPath;
        foreach ($params as $key => $value) {
            $factor .= $key.$value;
        }

        return strtoupper(hash_hmac('sha1', $factor, $secret));
    }
}

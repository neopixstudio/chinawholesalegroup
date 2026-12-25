<?php

namespace App\Mcp\Tools;

use App\Mcp\ChangeLogger;
use App\Mcp\McpException;
use App\Mcp\ModelRegistry;
use App\Models\Media;
use App\Support\ImageOptimizer;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('upload_image')]
#[Description('Upload an image (JPEG, PNG, GIF or WebP, up to 10 MB) to the shop\'s media library, from a public link or as base64. Returns its path: put that path into an image column, e.g. image_path of a new product_image record, or a slider\'s image, and the url to see it. Uploading alone changes nothing on the site.')]
class UploadImage extends ShopTool
{
    private const MAX_BYTES = 10 * 1024 * 1024;

    /** A small file can hold a huge picture, which would use up the server's memory when it is opened. */
    private const MAX_PIXELS = 40_000_000;

    private const TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp'];

    public function schema(JsonSchema $schema): array
    {
        return [
            'url' => $schema->string()->description('A public http(s) link to the image. Give url or base64, not both.'),
            'base64' => $schema->string()->description('The image file as base64.'),
            'name' => $schema->string()->description('Name to show in the media library, e.g. "red-kettle".'),
            'folder' => $schema->string()->description('Storage folder, usually the admin section it is for, e.g. "products", "sliders", "brands", "partners". Lowercase letters, digits, - and _.')->required(),
        ];
    }

    protected function run(Request $request, ModelRegistry $registry): array
    {
        $folder = (string) $request->get('folder', '');
        if (! preg_match('/^[a-z0-9][a-z0-9_-]{0,49}$/', $folder)) {
            throw new McpException('folder must be one simple folder name (lowercase letters, digits, - and _), e.g. "products".');
        }

        $url = $request->get('url');
        $base64 = $request->get('base64');
        if (filled($url) === filled($base64)) {
            throw new McpException('Give either url or base64 (one of them).');
        }

        $bytes = filled($url) ? $this->download((string) $url) : $this->decode((string) $base64);

        if (strlen($bytes) > self::MAX_BYTES) {
            throw new McpException('The image is larger than 10 MB.');
        }

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($bytes);
        $size = @getimagesizefromstring($bytes);
        if (! isset(self::TYPES[$mime]) || $size === false) {
            throw new McpException('That file is not an image the site accepts (JPEG, PNG, GIF or WebP).');
        }

        if ($size[0] * $size[1] > self::MAX_PIXELS) {
            throw new McpException('The image has too many pixels (at most 40 megapixels).');
        }

        // Stored like an upload in the admin: made smaller, and added to the media library.
        $media = Media::register(ImageOptimizer::storeBytes($bytes, self::TYPES[$mime], $folder), $this->fileName($request, self::TYPES[$mime]));
        $result = $media->only(['id', 'path', 'url', 'width', 'height', 'size']);
        app(ChangeLogger::class)->log('upload_image', 'media', $media->id, 'upload', null, $result);

        return $result;
    }

    private function fileName(Request $request, string $extension): string
    {
        $name = Str::slug(pathinfo((string) $request->get('name', ''), PATHINFO_FILENAME));

        return ($name !== '' ? Str::limit($name, 100, '') : 'claude-'.now()->format('Ymd-His')).'.'.$extension;
    }

    private function decode(string $base64): string
    {
        $base64 = preg_replace('/^data:[^;]+;base64,/', '', trim($base64));
        $bytes = base64_decode($base64, true);
        if ($bytes === false || $bytes === '') {
            throw new McpException('base64 is not valid base64 data.');
        }

        return $bytes;
    }

    /** Fetch a public image. Addresses inside the server's own network are refused. */
    private function download(string $url): string
    {
        $parts = parse_url($url);
        $scheme = strtolower($parts['scheme'] ?? '');
        $host = $parts['host'] ?? '';
        $notPublic = new McpException('Only public http(s) image links can be fetched.');

        if (! in_array($scheme, ['http', 'https'], true) || $host === '') {
            throw $notPublic;
        }

        $ip = filter_var(trim($host, '[]'), FILTER_VALIDATE_IP) ? trim($host, '[]') : (gethostbynamel($host)[0] ?? null);
        if ($ip === null || ! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            throw $notPublic;
        }

        $port = $parts['port'] ?? ($scheme === 'https' ? 443 : 80);

        try {
            // Pin the checked address so the name cannot point somewhere else when it is fetched; no redirects.
            $response = Http::timeout(20)->withOptions([
                'allow_redirects' => false,
                'curl' => [CURLOPT_RESOLVE => ["{$host}:{$port}:{$ip}"]],
            ])->get($url);
        } catch (ConnectionException) {
            throw new McpException('The image link could not be reached.');
        }

        if (! $response->successful()) {
            throw new McpException("The image link answered with HTTP {$response->status()}, so nothing was uploaded.");
        }

        return $response->body();
    }
}

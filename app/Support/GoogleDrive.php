<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Minimal Google Drive helper for publicly shared ("Anyone with the link") files and folders.
 *
 * Only Drive IDs are taken from user input; request URLs are always built here,
 * so a pasted link can never make the server fetch an arbitrary host.
 */
class GoogleDrive
{
    public const MAX_BYTES = 10 * 1024 * 1024;   // per image

    private const ID = '[A-Za-z0-9_-]{10,}';

    private const IMAGE_TYPES = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
        'image/gif'  => 'gif',
    ];

    /**
     * Parse a Drive link.
     *
     * @return array{type: 'file'|'folder', id: string}|null
     */
    public static function parse(?string $url): ?array
    {
        $url = trim((string) $url);
        if ($url === '') {
            return null;
        }

        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        if (! in_array($host, ['drive.google.com', 'docs.google.com', 'drive.usercontent.google.com'], true)) {
            return null;
        }

        if (preg_match('~/folders/(' . self::ID . ')~', $url, $m)) {
            return ['type' => 'folder', 'id' => $m[1]];
        }
        if (preg_match('~/file/d/(' . self::ID . ')~', $url, $m)
            || preg_match('~[?&]id=(' . self::ID . ')~', $url, $m)) {
            return ['type' => 'file', 'id' => $m[1]];
        }

        return null;
    }

    /**
     * Download an image file.
     *
     * @return array{0: string, 1: string} [binary contents, file extension]
     */
    public function downloadImage(string $fileId): array
    {
        $response = Http::timeout(30)
            ->withOptions(['allow_redirects' => ['max' => 5, 'protocols' => ['https']]])
            ->get('https://drive.usercontent.google.com/download', [
                'id'       => $fileId,
                'export'   => 'download',
                'confirm'  => 't',
            ]);

        if ($response->status() === 404) {
            throw new RuntimeException("File {$fileId} not found. Check the link.");
        }
        if (! $response->successful()) {
            throw new RuntimeException("Google Drive returned HTTP {$response->status()} for file {$fileId}.");
        }

        $body = $response->body();

        if (strlen($body) > self::MAX_BYTES) {
            throw new RuntimeException("File {$fileId} is larger than 10 MB.");
        }

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($body) ?: '';
        if (! isset(self::IMAGE_TYPES[$mime])) {
            if (str_starts_with($mime, 'text/html')) {
                throw new RuntimeException("File {$fileId} is not shared publicly. Set sharing to \"Anyone with the link\".");
            }

            throw new RuntimeException("File {$fileId} is not a supported image (got {$mime}). Use JPG, PNG, WEBP or GIF.");
        }

        return [$body, self::IMAGE_TYPES[$mime]];
    }

    /**
     * List the file IDs inside a public folder (in Drive's name order).
     *
     * Uses the Drive API when GOOGLE_DRIVE_API_KEY is set (most reliable),
     * otherwise reads Drive's public embedded folder view.
     *
     * @return string[]
     */
    public function listFolder(string $folderId, int $limit = 30): array
    {
        $apiKey = config('services.google_drive.api_key');

        return $apiKey
            ? $this->listFolderViaApi($folderId, $apiKey, $limit)
            : $this->listFolderViaEmbed($folderId, $limit);
    }

    private function listFolderViaApi(string $folderId, string $apiKey, int $limit): array
    {
        $response = Http::timeout(30)->get('https://www.googleapis.com/drive/v3/files', [
            'q'        => "'{$folderId}' in parents and trashed = false and mimeType contains 'image/'",
            'fields'   => 'files(id,name)',
            'orderBy'  => 'name',
            'pageSize' => $limit,
            'key'      => $apiKey,
        ]);

        if (! $response->successful()) {
            $reason = $response->json('error.message') ?? "HTTP {$response->status()}";
            throw new RuntimeException("Could not read gallery folder: {$reason}");
        }

        return collect($response->json('files', []))->pluck('id')->take($limit)->all();
    }

    private function listFolderViaEmbed(string $folderId, int $limit): array
    {
        $response = Http::timeout(30)->get('https://drive.google.com/embeddedfolderview', ['id' => $folderId]);

        if (! $response->successful()) {
            throw new RuntimeException("Could not open gallery folder (HTTP {$response->status()}). Make sure it is shared as \"Anyone with the link\".");
        }

        preg_match_all('~/file/d/(' . self::ID . ')~', $response->body(), $m);
        $ids = array_values(array_unique($m[1] ?? []));

        if (! $ids && str_contains($response->body(), 'accounts.google.com')) {
            throw new RuntimeException('Gallery folder is not shared publicly. Set sharing to "Anyone with the link".');
        }

        return array_slice($ids, 0, $limit);
    }
}

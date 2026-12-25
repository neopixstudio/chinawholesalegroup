<?php

namespace App\Ai\Tools;

use App\Support\Chatbot\PublicContent;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;

/** The whole text of one published page (read-only). */
class ReadPage implements Tool
{
    public function description(): string
    {
        return 'Read the complete text of one of the shop\'s pages by its address, from SearchPages or the page list. For products use ProductDetails.';
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'url' => $schema->string()->description('The page address, e.g. "'.route('refund.policy').'"')->required(),
        ];
    }

    public function handle(Request $request): string
    {
        $path = fn (string $url) => trim((string) parse_url(trim($url), PHP_URL_PATH), '/');
        $wanted = $path((string) ($request['url'] ?? ''));
        $page = PublicContent::documents()->first(fn ($doc) => $path($doc['url']) === $wanted);

        return $page ? "# {$page['title']} → {$page['url']}\n{$page['text']}" : "No page with that address. The pages:\n".PublicContent::list();
    }
}

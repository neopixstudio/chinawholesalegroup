<?php

namespace App\Admin\Resources;

use App\Admin\Column;
use App\Admin\Resource;
use App\Models\SeoNotFoundLog;
use App\Models\SeoRedirect;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class SeoNotFoundResource extends Resource
{
    public static string $uri = 'seo/404-monitor';
    public static ?string $routeName = 'seo.not-found-monitor';
    public static string $model = SeoNotFoundLog::class;
    public static string $title = '404 monitor';
    public static string $singular = 'Broken link';
    public static string $subtitle = 'Storefront addresses that returned "page not found". Fix the link where it comes from, or add a redirect in SEO → Redirects. Delete a row once it is handled.';
    public static array $search = ['path', 'last_referer'];
    public static bool $canCreate = false;
    public static bool $canEdit = false;

    public function fields(): array
    {
        return [];
    }

    public function columns(): array
    {
        return [
            Column::make('path', 'Address', 'code'),
            Column::make('hits', 'Hits', 'number'),
            Column::make('last_referer', 'Linked from'),
            Column::make('last_seen_at', 'Last seen', 'date'),
            Column::make('redirected', 'Redirect', 'badge')->value(fn ($log) => isset(SeoRedirect::map()[$log->path]) ? 'redirected' : 'none'),
        ];
    }

    public function actions(): array
    {
        return [
            'redirect_home'     => ['Redirect to home page', 'Create a 301 redirect from this address to the home page?'],
            'redirect_products' => ['Redirect to all products', 'Create a 301 redirect from this address to the products page?'],
        ];
    }

    public function actionsFor(Model $model): array
    {
        return isset(SeoRedirect::map()[$model->path]) ? [] : array_keys($this->actions());
    }

    public function runAction(string $action, Model $model): string
    {
        $to = $action === 'redirect_home' ? '/' : '/products';
        SeoRedirect::updateOrCreate(['from_path' => $model->path], ['to_url' => $to, 'status_code' => 301, 'is_active' => true, 'note' => 'From 404 monitor']);

        return "Redirect created: {$model->path} → {$to}. For another target, edit it in SEO → Redirects.";
    }

    public function query(): Builder
    {
        return SeoNotFoundLog::query()->orderByDesc('hits')->orderByDesc('last_seen_at');
    }
}

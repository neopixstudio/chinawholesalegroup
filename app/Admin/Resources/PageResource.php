<?php

namespace App\Admin\Resources;

use App\Admin\Column;
use App\Admin\Field;
use App\Admin\Resource;
use App\Models\Page;
use App\Support\HtmlSanitizer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class PageResource extends Resource
{
    public static string $uri = 'pages';
    public static string $model = Page::class;
    public static string $title = 'Pages';
    public static string $singular = 'Page';
    public static string $subtitle = 'Custom storefront pages, published at /page/your-slug. Add them to the footer from Content → Footer.';
    public static array $search = ['title', 'slug'];
    public static ?string $slugFrom = 'title';

    public function fields(): array
    {
        return [
            Field::text('title', 'Title')->required(),
            Field::text('slug', 'Slug')->rules(['alpha_dash'])->help('Leave empty to generate from the title'),
            Field::text('subtitle', 'Subtitle')->wide()->help('Short line shown under the title'),
            Field::richtext('content', 'Content'),
            Field::text('meta_title', 'SEO title')->help('Defaults to the page title'),
            Field::boolean('is_published', 'Published')->default(true),
            Field::textarea('meta_description', 'SEO description'),
        ];
    }

    public function rules(?Model $model): array
    {
        return [
            'slug' => ['nullable', 'alpha_dash', 'max:255', 'unique:pages,slug,' . $model?->id],
            'meta_description' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function fill(Model $model, array $data, Request $request): void
    {
        parent::fill($model, $data, $request);
        $model->content = HtmlSanitizer::clean($model->content);
    }

    public function columns(): array
    {
        return [
            Column::make('title', 'Title'),
            Column::make('url', 'Address', 'link')->value(fn ($page) => $page->is_published ? $page->url : null),
            Column::make('status', 'Status', 'badge')->value(fn ($page) => $page->is_published ? 'published' : 'draft'),
            Column::make('updated_at', 'Updated', 'date'),
        ];
    }

    public function filters(): array
    {
        return ['is_published' => ['All pages', [1 => 'Published', 0 => 'Drafts']]];
    }
}

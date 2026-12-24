<?php

namespace App\Admin\Resources;

use App\Admin\Column;
use App\Admin\Field;
use App\Admin\Resource;
use App\Models\SeoRedirect;
use Illuminate\Database\Eloquent\Model;

class SeoRedirectResource extends Resource
{
    public static string $uri = 'seo/redirects';
    public static string $model = SeoRedirect::class;
    public static string $title = 'Redirects';
    public static string $singular = 'Redirect';
    public static string $subtitle = 'Send visitors and search engines from old or broken addresses to the right page. Product, category, page and store URL changes are redirected automatically.';
    public static array $search = ['from_path', 'to_url', 'note'];

    public function fields(): array
    {
        return [
            Field::text('from_path', 'Old address')->required()->help('Path or full URL, e.g. /old-product or https://yoursite.com/old-product'),
            Field::text('to_url', 'New address')->required()->help('Path (/category/shoes) or full URL (https://…)'),
            Field::select('status_code', 'Type', [301 => '301 – Permanent (recommended for SEO)', 302 => '302 – Temporary', 307 => '307 – Temporary (keep method)', 308 => '308 – Permanent (keep method)'])->default(301),
            Field::boolean('is_active', 'Active')->default(true),
            Field::text('note', 'Note')->wide(),
        ];
    }

    public function rules(?Model $model): array
    {
        return [
            'from_path'   => ['required', 'string', 'max:500', function ($attr, $value, $fail) use ($model) {
                $path = SeoRedirect::normalize($value);
                if ($path === '/') {
                    $fail('The home page cannot be redirected.');
                }
                if (SeoRedirect::where('from_path', $path)->when($model, fn ($q) => $q->whereKeyNot($model->id))->exists()) {
                    $fail('A redirect from this address already exists.');
                }
            }],
            'to_url'      => ['required', 'string', 'max:1000', 'regex:~^(/|https?://)~i', function ($attr, $value, $fail) {
                $from = json_decode((string) request('data', '{}'), true)['from_path'] ?? request('from_path');
                if (SeoRedirect::normalize($from) === SeoRedirect::normalize($value) && ! preg_match('~^https?://~i', $value)) {
                    $fail('The new address must be different from the old one.');
                }
            }],
            'status_code' => ['required', 'in:301,302,307,308'],
        ];
    }

    public function columns(): array
    {
        return [
            Column::make('from_path', 'From', 'code'),
            Column::make('to_url', 'To'),
            Column::make('status_code', 'Type', 'badge'),
            Column::make('hits', 'Hits', 'number'),
            Column::make('status', 'Status', 'badge')->value(fn ($r) => $r->is_active ? 'active' : 'off'),
            Column::make('note', 'Note'),
            Column::make('last_hit_at', 'Last used', 'date'),
        ];
    }

    public function filters(): array
    {
        return ['is_active' => ['All redirects', [1 => 'Active', 0 => 'Off']]];
    }
}

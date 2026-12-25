<?php

namespace App\Mcp;

use App\Admin\Resource;
use App\Admin\ResourceRegistry;
use App\Inventory\Costing;
use App\Models\Category;
use App\Models\ContactMessage;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\SeoMeta;
use App\Models\Setting;
use App\Models\SubCategory;
use App\Rules\MediaImage;
use App\Support\HtmlSanitizer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/** Applies the rules of the admin panel to what Claude saves and deletes. */
class ShopRules
{
    public function __construct(private ModelRegistry $registry, private SettingKeys $settings) {}

    /**
     * Validates the columns being set and fills them in on the record (not saved yet).
     *
     * @param  array<string, mixed>  $attributes
     */
    public function fill(string $name, Model $record, array $attributes): void
    {
        $resource = $this->resource($name);
        if ($resource && $record->exists && ! $resource->editable($record)) {
            throw new McpException("This {$name} is locked and can no longer be edited.");
        }

        if ($record instanceof Setting) {
            $attributes = $this->settingAttributes($record, $attributes);
        } else {
            $this->validate($name, $record, $attributes, $resource);
        }

        foreach ($this->registry->option($name, 'html', []) as $column) {
            if (filled($attributes[$column] ?? null)) {
                $attributes[$column] = HtmlSanitizer::clean($attributes[$column]);
            }
        }

        $record->forceFill($attributes);

        // The admin module's own handling: slugs, cleaned HTML, upper-case codes.
        if ($resource) {
            $names = Arr::pluck(array_filter($resource->fields(), fn ($field) => $field->type !== 'file'), 'name');
            $resource->fill($record, Arr::only($attributes, $names), request());
        }

        $this->checkRecord($record);
    }

    /**
     * The fixed choices of the columns Claude can set, e.g. an order's statuses.
     *
     * @return array<string, list<int|string>>
     */
    public function choices(string $name): array
    {
        $choices = [];
        foreach ($this->registry->option($name, 'rules', []) as $column => $rules) {
            foreach ($rules as $rule) {
                if (is_string($rule) && str_starts_with($rule, 'in:')) {
                    $choices[$column] = explode(',', substr($rule, 3));
                }
            }
        }
        // Choices loaded by a closure are other records (a brand, a country): those are looked up by id.
        foreach ($this->resource($name)?->fields() ?? [] as $field) {
            if ($field->type === 'select' && is_array($field->options)) {
                $choices[$field->name] = array_keys($field->options);
            }
        }

        return Arr::only($choices, $this->registry->writableColumns($name));
    }

    /** Runs after the record is saved, in the same transaction. */
    public function saved(Model $record): void
    {
        if (($record instanceof Product || $record instanceof ProductVariant) && ($record->wasRecentlyCreated || $record->wasChanged('cost_price'))) {
            $product = $record instanceof Product ? $record : $record->product;
            if ($product instanceof Product) {
                Costing::catchUpProduct($product);
            }
        }

        if ($record instanceof ProductImage) {
            if ($record->is_primary) {
                ProductImage::where('product_id', $record->product_id)->whereKeyNot($record->getKey())->update(['is_primary' => false]);
            }
            $this->ensurePrimaryImage((int) $record->product_id);
        }

        if ($record instanceof SeoMeta) {
            $record->seoable?->touch(); // refreshes the sitemap
        }
    }

    public function assertDeletable(string $name, Model $record): void
    {
        $resource = $this->resource($name);
        if ($resource && ! $resource->deletable($record)) {
            throw new McpException("This {$name} is in use or protected and cannot be deleted.");
        }

        // Products are deleted together with their category.
        if ($record instanceof Category && ($count = Product::withTrashed()->where('category_id', $record->getKey())->count())) {
            throw new McpException("This category still has {$count} product(s), including any in the trash. Move them to another category first.");
        }
    }

    public function deleted(Model $record): void
    {
        if ($record instanceof ProductImage) {
            $this->ensurePrimaryImage((int) $record->product_id);
        }
    }

    /** The admin module of a model Claude can edit in full; the others have their own rules in config/mcp.php. */
    private function resource(string $name): ?Resource
    {
        $model = $this->registry->resolve($name);
        if (isset($model['options']['columns'])) {
            return null;
        }
        foreach (ResourceRegistry::RESOURCES as $class) {
            if ($class::$model === $model['class'] && $class::$canCreate && $class::$canEdit) {
                return new $class;
            }
        }

        return null;
    }

    /** @param array<string, mixed> $attributes */
    private function validate(string $name, Model $record, array $attributes, ?Resource $resource): void
    {
        $data = $attributes + $record->attributesToArray();
        $rules = $this->registry->option($name, 'rules', []);

        foreach ($this->registry->option($name, 'images', []) as $column) {
            // A photo hosted elsewhere, or one the record already has, is left alone.
            $isPath = filled($data[$column] ?? null) && ! Str::startsWith((string) $data[$column], ['https://', 'http://']);
            $rules[$column] = ['nullable', ...($isPath ? [new MediaImage] : ['string', 'max:255'])];
        }

        if ($resource) {
            request()->merge(['data' => json_encode($data)]); // some modules read the whole form from here
            foreach ($resource->fields() as $field) {
                if (! in_array($field->type, ['multiselect', 'file'], true)) {
                    $rules += $field->validationRules();
                }
            }
            $rules = array_merge($rules, $resource->rules($record->exists ? $record : null));
        }

        // On a change only what is being set is checked, so an old value never blocks an unrelated edit.
        $columns = $this->registry->writableColumns($name);
        $checked = $record->exists ? array_intersect($columns, array_keys($attributes)) : $columns;
        $rules = array_filter($rules, fn ($key) => in_array(Str::before($key, '.'), $checked, true), ARRAY_FILTER_USE_KEY);

        try {
            Validator::make($data, $rules)->validate();
        } finally {
            request()->offsetUnset('data');
        }
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    private function settingAttributes(Setting $record, array $attributes): array
    {
        $key = (string) ($record->exists ? $record->getAttribute('key') : ($attributes['key'] ?? ''));
        if ($record->exists && ($attributes['key'] ?? $key) !== $key) {
            throw new McpException('The key of a setting cannot be changed, only its value.');
        }
        if (! $record->exists && Setting::where('key', $key)->exists()) {
            throw new McpException("The setting \"{$key}\" already has a record. Find it with search_records and update it.");
        }

        return ['key' => $key, 'value' => $this->settings->check($key, $attributes['value'] ?? null)];
    }

    /** Checks that involve more than one column. */
    private function checkRecord(Model $record): void
    {
        if ($record instanceof Product) {
            if ($record->isDirty('is_active') && $record->is_active && in_array($record->review_status, ['pending', 'rejected'], true)) {
                throw new McpException('This seller product has to be approved in the admin (Marketplace) before it can go live.');
            }
            if (! ($record->is_retail ?? true) && ! ($record->is_wholesale ?? true)) {
                throw new McpException('A product must stay on at least one website: is_retail or is_wholesale.');
            }
            if ($record->sub_category_id && $record->isDirty(['category_id', 'sub_category_id'])
                && SubCategory::whereKey($record->sub_category_id)->where('category_id', $record->category_id)->doesntExist()) {
                throw new McpException('sub_category_id does not belong to category_id. Set both, or empty sub_category_id.');
            }
        }

        [$price, $was] = match (true) {
            $record instanceof Product => ['base_price', 'original_price'],
            $record instanceof ProductVariant => ['price', 'original_price'],
            default => [null, null],
        };
        if ($price && $record->isDirty([$price, $was]) && $record->getAttribute($was) !== null
            && (float) $record->getAttribute($was) < (float) $record->getAttribute($price)) {
            throw new McpException("{$was} (the crossed-out price) must be at least {$price}. Change both, or empty {$was}.");
        }

        if ($record instanceof SeoMeta && $record->isDirty(['seoable_type', 'seoable_id'])) {
            if (! $record->seoable_type::query()->whereKey($record->seoable_id)->exists()) {
                throw new McpException('seoable_id: no such record.');
            }
            if (SeoMeta::where($record->only(['seoable_type', 'seoable_id']))->whereKeyNot($record->getKey())->exists()) {
                throw new McpException('That record already has SEO texts. Find them with search_records and update them.');
            }
        }

        if ($record instanceof ContactMessage && $record->isDirty('reply') && filled($record->reply)) {
            $record->forceFill(['replied_at' => now(), 'is_read' => true]);
        }
    }

    /** A product with photos always has one as its thumbnail. */
    private function ensurePrimaryImage(int $productId): void
    {
        $images = ProductImage::where('product_id', $productId);
        if ((clone $images)->where('is_primary', true)->doesntExist()) {
            $images->oldest('id')->first()?->update(['is_primary' => true]);
        }
    }
}

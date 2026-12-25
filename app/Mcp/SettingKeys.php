<?php

namespace App\Mcp;

use App\Http\Controllers\Admin\RetailSettingController;
use App\Http\Controllers\Admin\SeoSettingController;
use App\Http\Controllers\Admin\ShippingSettingController;
use App\Http\Controllers\Admin\StoreSettingController;
use App\Http\Controllers\Admin\TrackingSettingController;
use App\Rules\MediaImage;
use App\Support\SystemSettings;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/**
 * Which rows of the settings table Claude may see and change. It can set what the listed admin
 * pages offer, with the same rules. System, login, company and bank settings stay admin-only.
 */
class SettingKeys
{
    private const PAGES = [
        StoreSettingController::class,
        RetailSettingController::class,
        SeoSettingController::class,
        TrackingSettingController::class,
        ShippingSettingController::class,
    ];

    /** Admin → Settings → General. */
    private const GENERAL = [
        'site_name' => ['text', ['nullable', 'string', 'max:255']],
        'site_tagline' => ['text', ['nullable', 'string', 'max:500']],
        'site_logo' => ['image', []],
        'site_favicon' => ['image', []],
        'contact_address' => ['text', ['nullable', 'string', 'max:500']],
        'contact_phone' => ['text', ['nullable', 'string', 'max:50']],
        'contact_email' => ['text', ['nullable', 'email', 'max:255']],
        'facebook_url' => ['text', ['nullable', 'url:http,https', 'max:500']],
        'youtube_url' => ['text', ['nullable', 'url:http,https', 'max:500']],
        'instagram_url' => ['text', ['nullable', 'url:http,https', 'max:500']],
        'tiktok_url' => ['text', ['nullable', 'url:http,https', 'max:500']],
        'whatsapp_number' => ['text', ['nullable', 'string', 'max:50']],
        'whatsapp_message' => ['text', ['nullable', 'string', 'max:500']],
    ];

    /** Settings that put someone's own script on every page: only a person may change these. */
    private const CODE = ['seo_head_code', 'seo_body_code', 'seo_gtm_id'];

    /** Never shown: credentials, and the company's bank and directors' ID details. */
    private const HIDDEN_WORDS = ['password', 'secret', 'api_key', 'token', 'service_account', 'company_bank', 'company_directors'];

    /** @var array<string, array{type: string, rules: array<int, mixed>}>|null */
    private ?array $fields = null;

    /** @return array<string, array{type: string, rules: array<int, mixed>}> */
    public function writable(): array
    {
        if ($this->fields === null) {
            $this->fields = array_map(fn ($field) => ['type' => $field[0], 'rules' => $field[1]], self::GENERAL);
            foreach (self::PAGES as $page) {
                $this->fields += app($page)->fieldRules();
            }
            $this->fields = array_filter(
                $this->fields,
                fn ($field, $key) => ! in_array($field['type'], ['password', 'secret', 'file'], true)
                    && ! in_array($key, self::CODE, true) && ! self::isHidden($key),
                ARRAY_FILTER_USE_BOTH,
            );
        }

        return $this->fields;
    }

    public static function isHidden(string $key): bool
    {
        return in_array($key, SystemSettings::SECRETS, true) || Str::contains($key, self::HIDDEN_WORDS, ignoreCase: true);
    }

    /**
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param  Builder<TModel>  $query
     */
    public static function hideFrom(Builder $query): void
    {
        $query->whereNotIn('key', SystemSettings::SECRETS);
        foreach (self::HIDDEN_WORDS as $word) {
            $query->where('key', 'not like', '%'.$word.'%');
        }
    }

    /** The value as the admin page would store it; throws when the key or value is not allowed. */
    public function check(string $key, mixed $value): string
    {
        $field = $this->writable()[$key]
            ?? throw new McpException("The setting \"{$key}\" cannot be changed through Claude. Call list_models to see the keys that can; the others are changed in the admin.");

        $rules = $field['type'] === 'image' ? ['nullable', new MediaImage] : $field['rules'];
        Validator::make([$key => $value], [$key => $rules])->validate();

        return $field['type'] === 'boolean' ? (filter_var($value, FILTER_VALIDATE_BOOLEAN) ? '1' : '0') : (string) $value;
    }
}

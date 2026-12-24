<?php

namespace App\Admin\Resources;

use App\Admin\Column;
use App\Admin\Field;
use App\Admin\Resource;
use App\Models\TrackingEvent;
use Illuminate\Database\Eloquent\Model;

class TrackingEventResource extends Resource
{
    public static string $uri = 'seo/custom-events';
    public static string $model = TrackingEvent::class;
    public static string $title = 'Custom events';
    public static string $singular = 'Custom event';
    public static string $subtitle = 'Your own events, pushed to the GTM dataLayer (and GA4 / Meta if enabled) when a visitor does something, with no code changes. In GTM, create a "Custom Event" trigger with the same event name.';
    public static array $search = ['label', 'event_name', 'selector', 'url_match'];

    public function fields(): array
    {
        return [
            Field::text('label', 'Label')->required()->help('For you, e.g. "WhatsApp button click"'),
            Field::text('event_name', 'Event name')->required()->help('Sent as dataLayer event. Letters, numbers, underscore, e.g. whatsapp_click'),
            Field::select('trigger', 'When', TrackingEvent::TRIGGERS)->required()->default('click'),
            Field::text('url_match', 'Only on pages')->wide()->help('Optional. Part of the address, or a pattern with *. e.g. /product/*  or  /checkout. Empty = every page. For "Page view" this is required.'),
            Field::text('selector', 'Element (CSS selector)')->wide()->help('For click / form: e.g. a[href*="wa.me"]  ·  #contact-form  ·  .btn-call  ·  button[type=submit]. Tip: right-click the element → Inspect to find its id or class.'),
            Field::number('threshold', 'Scroll % / seconds')->help('Scroll depth: 25, 50, 75 or 90. Time on page: seconds, e.g. 30.'),
            Field::repeater('params', 'Extra parameters', [
                Field::text('key', 'Name')->required(),
                Field::text('value', 'Value'),
            ])->help('Sent with the event. Values may use {page_url}, {page_title}, {click_text}, {click_url}.'),
            Field::boolean('once_per_page', 'Fire only once per page')->default(true),
            Field::boolean('send_to_meta', 'Also send to Meta Pixel')->default(false),
            Field::text('meta_event', 'Meta event name')->help('e.g. Contact, Lead, Schedule. Empty = same as event name (sent as a custom event).'),
            Field::boolean('is_active', 'Active')->default(true),
        ];
    }

    public function rules(?Model $model): array
    {
        return [
            'event_name' => ['required', 'string', 'max:40', 'regex:/^[A-Za-z][A-Za-z0-9_]*$/'],
            'trigger'    => ['required', 'in:' . implode(',', array_keys(TrackingEvent::TRIGGERS))],
            'url_match'  => ['nullable', 'string', 'max:500', 'required_if:trigger,page_view'],
            'selector'   => ['nullable', 'string', 'max:500', 'required_if:trigger,click', 'required_if:trigger,form_submit'],
            'threshold'  => ['nullable', 'integer', 'min:1', 'max:3600', 'required_if:trigger,scroll_depth', 'required_if:trigger,time_on_page'],
            'meta_event' => ['nullable', 'string', 'max:40', 'regex:/^[A-Za-z][A-Za-z0-9_]*$/'],
        ];
    }

    public function columns(): array
    {
        return [
            Column::make('label', 'Label'),
            Column::make('event_name', 'Event', 'code'),
            Column::make('trigger_label', 'When')->value(fn ($e) => TrackingEvent::TRIGGERS[$e->trigger] ?? $e->trigger),
            Column::make('target', 'Target')->value(fn ($e) => trim(($e->selector ?? '') . ' ' . ($e->url_match ? "on {$e->url_match}" : '') . ' ' . ($e->threshold ? "({$e->threshold})" : ''))),
            Column::make('status', 'Status', 'badge')->value(fn ($e) => $e->is_active ? 'active' : 'off'),
        ];
    }
}

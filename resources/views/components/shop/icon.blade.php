{{--
    Server-rendered Lucide icon. Accepts Lucide's PascalCase names (as stored
    for categories, e.g. "ShoppingBag") or kebab-case ("shopping-bag").
    Unknown names fall back to the "layers" icon.
--}}
@props(['name', 'size' => 24, 'strokeWidth' => null, 'fill' => null])

@php
    $slug = strtolower(preg_replace('/(?<=[a-z])(?=[A-Z0-9])|(?<=[0-9])(?=[A-Z])/', '-', $name));
    $svgAttributes = array_filter([
        'width' => $size,
        'height' => $size,
        'stroke-width' => $strokeWidth,
        'fill' => $fill,
        'aria-hidden' => 'true',
    ], fn ($value) => $value !== null);

    try {
        $svg = svg('lucide-'.$slug, $attributes->get('class', ''), $svgAttributes);
    } catch (\BladeUI\Icons\Exceptions\SvgNotFound) {
        $svg = svg('lucide-layers', $attributes->get('class', ''), $svgAttributes);
    }
@endphp

{{ $svg }}

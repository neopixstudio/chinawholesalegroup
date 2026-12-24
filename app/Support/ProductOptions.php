<?php

namespace App\Support;

use App\Models\Product;
use Illuminate\Validation\ValidationException;

/**
 * Extra choices on a product (gift wrap, engraving…) and what they add to the
 * unit price. Choices are stored on the cart and order line as
 * [{option_id, name, value, price, price_type}], one entry per chosen value.
 */
class ProductOptions
{
    /** @param array<int|string, string|array<string>> $input option id => chosen label(s) or typed text */
    public static function resolve(Product $product, array $input): array
    {
        $selections = [];

        foreach ($product->options as $option) {
            $chosen = $input[$option->id] ?? null;
            $chosen = is_array($chosen) ? array_values(array_filter($chosen, 'filled')) : (filled($chosen) ? trim((string) $chosen) : null);

            if (blank($chosen)) {
                if ($option->is_required) {
                    throw ValidationException::withMessages(["options.{$option->id}" => "Choose {$option->name}."]);
                }
                continue;
            }

            $values = collect($option->values ?? []);

            if (in_array($option->type, ['text', 'textarea'])) {
                // Typed options charge the first value's price, if one is set.
                $first = $values->first() ?? [];
                $selections[] = self::entry($option, mb_substr($chosen, 0, 255), $first);
                continue;
            }

            foreach ((array) $chosen as $label) {
                $value = $values->firstWhere('label', $label);
                if (! $value) {
                    throw ValidationException::withMessages(["options.{$option->id}" => "{$label} is not a choice for {$option->name}."]);
                }
                $selections[] = self::entry($option, $label, $value);
                if ($option->type !== 'checkbox') {
                    break;
                }
            }
        }

        return $selections;
    }

    /** What the choices add to one unit priced at $unitPrice. */
    public static function extra(?array $selections, float $unitPrice): float
    {
        return round(collect($selections ?? [])->sum(fn ($s) => ($s['price_type'] ?? 'fixed') === 'percent'
            ? $unitPrice * (float) $s['price'] / 100
            : (float) $s['price']), 2);
    }

    /** "Gift wrap: Yes · Engraving: Ana" */
    public static function describe(?array $selections): string
    {
        return collect($selections ?? [])->groupBy('name')
            ->map(fn ($group, $name) => $name . ': ' . $group->pluck('value')->implode(', '))
            ->implode(' · ');
    }

    private static function entry($option, string $value, array $config): array
    {
        return [
            'option_id' => $option->id,
            'name' => $option->name,
            'value' => $value,
            'price' => round((float) ($config['price'] ?? 0), 2),
            'price_type' => ($config['price_type'] ?? 'fixed') === 'percent' ? 'percent' : 'fixed',
        ];
    }
}

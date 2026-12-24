<?php

namespace App\Admin;

use Closure;
use Illuminate\Database\Eloquent\Model;

/**
 * A column in a generic admin resource list. The value is read from a model
 * attribute (dot notation reaches into relations) or computed by a closure.
 */
class Column
{
    public ?Closure $value = null;

    public function __construct(public string $name, public string $label, public string $type = 'text') {}

    public static function make(string $name, string $label, string $type = 'text'): static
    {
        return new static($name, $label, $type);
    }

    public function value(Closure $value): static
    {
        $this->value = $value;

        return $this;
    }

    public function resolve(Model $model): mixed
    {
        $value = $this->value ? ($this->value)($model) : data_get($model, $this->name);

        return match ($this->type) {
            'date' => $value?->format('d M Y'),
            'datetime' => $value?->format('d M Y, h:i A'),
            default => $value,
        };
    }

    public function toArray(): array
    {
        return ['name' => $this->name, 'label' => $this->label, 'type' => $this->type];
    }
}

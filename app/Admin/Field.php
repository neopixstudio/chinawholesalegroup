<?php

namespace App\Admin;

use App\Rules\MediaImage;
use Closure;

/**
 * A form field in a generic admin resource. Its type decides the input the
 * admin page renders and the validation rules applied on save.
 */
class Field
{
    public bool $required = false;

    public array $rules = [];

    public array|Closure $options = [];

    public ?string $relation = null;

    public array $subfields = [];

    public ?string $help = null;

    /** For uploads: the allowed file extensions. */
    public array $extensions = [];

    public bool $wide = false;

    public mixed $default = null;

    /** For datetimes that default to the moment the form is opened: the timezone to show it in. */
    public ?string $nowTimezone = null;

    public function __construct(public string $name, public string $label, public string $type) {}

    public static function text(string $name, string $label): static { return new static($name, $label, 'text'); }
    public static function email(string $name, string $label): static { return new static($name, $label, 'email'); }
    public static function url(string $name, string $label): static { return new static($name, $label, 'url'); }
    public static function textarea(string $name, string $label): static { return (new static($name, $label, 'textarea'))->wide(); }
    public static function number(string $name, string $label): static { return new static($name, $label, 'number'); }
    public static function money(string $name, string $label): static { return new static($name, $label, 'money'); }
    public static function boolean(string $name, string $label): static { return (new static($name, $label, 'boolean'))->default(false); }
    public static function date(string $name, string $label): static { return new static($name, $label, 'date'); }
    public static function datetime(string $name, string $label): static { return new static($name, $label, 'datetime'); }
    public static function color(string $name, string $label): static { return new static($name, $label, 'color'); }
    public static function image(string $name, string $label): static { return (new static($name, $label, 'image'))->wide(); }
    /** An image picked from the media library, stored as its full URL (for columns rendered straight into src). */
    public static function imageUrl(string $name, string $label): static { return (new static($name, $label, 'image_url'))->wide(); }

    /**
     * An uploaded document, kept on the private disk. The model stores its path under $name and
     * offers the address staff open it at as {$name}_url.
     */
    public static function file(string $name, string $label, array $extensions): static
    {
        $field = (new static($name, $label, 'file'))->wide();
        $field->extensions = $extensions;

        return $field;
    }

    public static function richtext(string $name, string $label): static { return (new static($name, $label, 'richtext'))->wide(); }

    /** A fixed list of choices, given as value => label. */
    public static function select(string $name, string $label, array|Closure $options): static
    {
        return (new static($name, $label, 'select'))->options($options);
    }

    /** A foreign key, with choices loaded as id => label. */
    public static function belongsTo(string $name, string $label, Closure $options): static
    {
        return (new static($name, $label, 'select'))->options($options);
    }

    /** Syncs the ids of a BelongsToMany or HasMany relation on the model. */
    public static function many(string $relation, string $label, Closure $options): static
    {
        $field = (new static($relation, $label, 'multiselect'))->options($options)->wide()->default([]);
        $field->relation = $relation;

        return $field;
    }

    /** A list of rows stored in a JSON column, each with the given subfields. */
    public static function repeater(string $name, string $label, array $subfields): static
    {
        $field = (new static($name, $label, 'repeater'))->wide()->default([]);
        $field->subfields = $subfields;

        return $field;
    }

    public function required(bool $required = true): static { $this->required = $required; return $this; }
    public function rules(array $rules): static { $this->rules = $rules; return $this; }
    public function options(array|Closure $options): static { $this->options = $options; return $this; }
    public function help(string $help): static { $this->help = $help; return $this; }
    public function wide(bool $wide = true): static { $this->wide = $wide; return $this; }
    public function default(mixed $default): static { $this->default = $default; return $this; }

    public function defaultNow(string $timezone): static { $this->nowTimezone = $timezone; return $this; }

    public function resolvedOptions(): array
    {
        return $this->options instanceof Closure ? ($this->options)() : $this->options;
    }

    public function validationRules(): array
    {
        $base = match ($this->type) {
            'text', 'color' => ['string', 'max:255'],
            'email' => ['email', 'max:255'],
            'url' => ['url', 'max:500'],
            'image_url' => ['string', 'max:500'],
            'textarea' => ['string', 'max:5000'],
            'richtext' => ['string', 'max:200000'],
            'number' => ['numeric'],
            'money' => ['numeric', 'min:0'],
            'boolean' => ['boolean'],
            'date', 'datetime' => ['date'],
            'image' => [new MediaImage(2048)],
            'file' => ['file', 'mimes:' . implode(',', $this->extensions), 'max:10240'],
            'select' => ['in:' . implode(',', array_keys($this->resolvedOptions()))],
            'multiselect', 'repeater' => ['array'],
            default => [],
        };

        $presence = $this->required && $this->type !== 'image' ? 'required' : 'nullable';

        return [$this->name => [$presence, ...$base, ...$this->rules]];
    }

    public function toArray(): array
    {
        $options = in_array($this->type, ['select', 'multiselect'])
            ? collect($this->resolvedOptions())->map(fn ($label, $value) => ['value' => $value, 'label' => $label])->values()
            : [];

        return [
            'name' => $this->name,
            'label' => $this->label,
            'type' => $this->type,
            'required' => $this->required,
            'options' => $options,
            'subfields' => collect($this->subfields)->map->toArray()->values(),
            'help' => $this->help,
            'accept' => implode(',', array_map(fn ($extension) => ".{$extension}", $this->extensions)),
            'wide' => $this->wide,
            'default' => $this->default,
            'nowTimezone' => $this->nowTimezone,
        ];
    }
}

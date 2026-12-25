<?php

namespace App\Mcp;

use Illuminate\Database\Eloquent\Model;

/**
 * Checks the columns Claude wants to write: each must be one it may set, and each value must fit its
 * column's type, so nothing is silently blanked, cut off or rolled over by the database.
 */
class AttributeChecker
{
    private const ARRAY_CASTS = ['array', 'json', 'object', 'collection'];

    public function __construct(private ModelRegistry $registry) {}

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed> attributes ready for forceFill()
     */
    public function check(string $model, Model $record, array $attributes): array
    {
        if ($attributes === []) {
            throw new McpException('attributes must contain at least one column to set.');
        }

        $columns = $this->registry->columns($model);
        $writable = $this->registry->writableColumns($model);
        $errors = [];

        foreach ($attributes as $column => $value) {
            if (! in_array($column, $writable, true)) {
                throw new McpException("The column \"{$column}\" on {$model} is unknown or cannot be changed here. Columns you can set: ".implode(', ', $writable).'.');
            }

            ['type' => $type, 'nullable' => $nullable] = $columns[$column];

            if ($value === null) {
                if (! $nullable) {
                    $errors[] = "{$column}: cannot be empty (null)";
                }

                continue;
            }

            if ($record->hasCast($column, self::ARRAY_CASTS)) {
                // Hand the cast an array, so JSON text is not stored as a JSON string literal.
                $value = is_string($value) ? json_decode($value, true) : $value;
                if (! is_array($value)) {
                    $errors[] = "{$column}: must be JSON (an object or list)";
                }
                $attributes[$column] = $value;

                continue;
            }

            if (($error = $this->typeError($type, $value)) !== null) {
                $errors[] = "{$column}: {$error}";
            }
        }

        if ($errors !== []) {
            throw new McpException('Invalid values — '.implode('; ', $errors));
        }

        return $attributes;
    }

    private function typeError(string $columnType, mixed $value): ?string
    {
        $type = strtolower($columnType);

        if (is_array($value) || is_object($value)) {
            return 'must be a single value, not a list/object';
        }

        if (str_starts_with($type, 'tinyint(1)') || str_starts_with($type, 'bool')) {
            return in_array($value, [true, false, 0, 1, '0', '1'], true) ? null : 'must be true/false or 0/1';
        }

        if (preg_match('/^(tiny|small|medium|big)?int/', $type)) {
            return filter_var($value, FILTER_VALIDATE_INT) !== false ? null : 'must be a whole number';
        }

        if (preg_match('/^(decimal|float|double|numeric)/', $type)) {
            return is_numeric($value) ? null : 'must be a number';
        }

        if (preg_match('/^(date|datetime|timestamp)/', $type)) {
            return $this->isDate($value) ? null : 'must be a real date like 2026-12-31 (or 2026-12-31 20:00:00)';
        }

        if (str_starts_with($type, 'time')) {
            return is_string($value) && preg_match('/^([01]?\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', $value) ? null : 'must be a time like 20:00 or 20:00:00';
        }

        if (preg_match('/^(enum|set)\((.*)\)$/i', $columnType, $m)) {
            $allowed = str_getcsv($m[2], ',', "'");
            $given = strtolower($m[1]) === 'set' ? explode(',', (string) $value) : [(string) $value];
            $allowedLower = array_map(fn ($item) => strtolower((string) $item), $allowed);

            foreach ($given as $item) {
                if (! in_array(strtolower($item), $allowedLower, true)) {
                    return 'must be one of: '.implode(', ', $allowed);
                }
            }

            return null;
        }

        if (preg_match('/^(var)?char\((\d+)\)/', $type, $m) && mb_strlen((string) $value) > (int) $m[2]) {
            return "is too long (max {$m[2]} characters, got ".mb_strlen((string) $value).')';
        }

        return null;
    }

    private function isDate(mixed $value): bool
    {
        if (! is_string($value) || ! preg_match('/^(\d{4})-(\d{2})-(\d{2})(?:[ T]([01]\d|2[0-3]):([0-5]\d)(?::([0-5]\d))?)?$/', $value, $m)) {
            return false;
        }

        return checkdate((int) $m[2], (int) $m[3], (int) $m[1]);
    }
}

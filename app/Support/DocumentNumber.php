<?php

namespace App\Support;

/** Sequential document numbers such as PO-000012. */
class DocumentNumber
{
    /** @param  class-string<\Illuminate\Database\Eloquent\Model>  $model */
    public static function next(string $prefix, string $model): string
    {
        return $prefix . '-' . str_pad((string) ((int) $model::max('id') + 1), 6, '0', STR_PAD_LEFT);
    }
}

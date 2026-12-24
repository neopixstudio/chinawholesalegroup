<?php

namespace App\Support;

use App\Models\Media;
use App\Rules\MediaImage;
use Illuminate\Http\Request;

/**
 * Reads an image field validated with {@see MediaImage}.
 * Files are never deleted here: the library owns them and other records may share them.
 */
class MediaInput
{
    /**
     * The path to store: a new upload is added to the library, a picked path is used as is.
     * Returns null when the field was cleared, and false when it was not sent at all.
     */
    public static function resolve(Request $request, string $key, ?string $dir = null): string|null|false
    {
        if ($request->hasFile($key)) {
            return Media::storeUpload($request->file($key), $dir)->path;
        }
        if (! $request->exists($key)) {
            return false;
        }
        $value = $request->input($key);

        return is_string($value) && $value !== '' ? $value : null;
    }
}

<?php

namespace App\Rules;

use App\Models\Media;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

/**
 * An image field value: either a freshly uploaded image, or the path of an image
 * already on the public disk (picked from the media library).
 */
class MediaImage implements ValidationRule
{
    public function __construct(private int $maxKb = 10240) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value instanceof UploadedFile) {
            $check = Validator::make(['file' => $value], ['file' => ['image', 'max:'.$this->maxKb]]);
            foreach ($check->errors()->get('file') as $message) {
                $fail(str_replace('file', 'image', $message));
            }

            return;
        }

        if (! is_string($value) || ! self::isLibraryPath($value)) {
            $fail('Please choose a valid image.');
        }
    }

    public static function isLibraryPath(string $path): bool
    {
        if ($path === '' || str_contains($path, '..') || str_starts_with($path, '/') || str_contains($path, '\\')) {
            return false;
        }

        return in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), Media::IMAGE_EXTENSIONS, true)
            && Storage::disk('public')->exists($path);
    }
}

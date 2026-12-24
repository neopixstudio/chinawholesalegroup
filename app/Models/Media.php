<?php

namespace App\Models;

use App\Support\ImageOptimizer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/** An image in the shared media library; image fields store its path on the public disk. */
class Media extends Model
{
    public const IMAGE_EXTENSIONS = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg', 'ico', 'avif', 'bmp'];

    protected $fillable = ['path', 'name', 'mime_type', 'size', 'width', 'height', 'admin_id'];

    protected $appends = ['url'];

    public function getUrlAttribute(): string
    {
        return asset('storage/'.$this->path);
    }

    /** Store an uploaded image (optimized like product photos) and add it to the library. */
    public static function storeUpload(UploadedFile $file, ?string $dir = null): self
    {
        $path = ImageOptimizer::storeUpload($file, $dir ?? 'media/'.now()->format('Y/m'));

        return self::register($path, $file->getClientOriginalName());
    }

    /** Add a file that already sits on the public disk to the library (no-op if it is there). */
    public static function register(string $path, ?string $name = null): self
    {
        return self::firstOrCreate(['path' => $path], self::describe($path, $name));
    }

    private static function describe(string $path, ?string $name): array
    {
        $disk = Storage::disk('public');
        $info = ['name' => $name ?: basename($path), 'admin_id' => auth('admin')->id()];

        if (! $disk->exists($path)) {
            return $info;
        }

        $info['size'] = $disk->size($path);
        $info['mime_type'] = $disk->mimeType($path) ?: null;
        $dims = @getimagesize($disk->path($path));
        if ($dims) {
            [$info['width'], $info['height']] = $dims;
        }

        return $info;
    }
}

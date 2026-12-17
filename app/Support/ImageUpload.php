<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class ImageUpload
{
    /** Store a new upload on the public disk, deleting the previous file if any. */
    public static function replace(?UploadedFile $file, ?string $old, string $dir): ?string
    {
        if (! $file) {
            return $old;
        }

        self::delete($old);

        return self::store($file, $dir);
    }

    /** Store an upload on the public disk together with its thumbnail. */
    public static function store(UploadedFile $file, string $dir): string
    {
        $path = $file->store($dir, 'public');
        Thumbnail::make($path);

        return $path;
    }

    public static function delete(?string $path): void
    {
        if ($path && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
        Thumbnail::delete($path);
    }
}

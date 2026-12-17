<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

/**
 * Small JPEG copies of images on the public disk, for product cards, category tiles and
 * admin lists. A thumbnail of "gifthouse/12.jpg" is stored at "thumbs/gifthouse/12.jpg".
 * Pages fall back to the full image when a thumbnail is missing, and SVGs are never resized.
 */
class Thumbnail
{
    public const MAX = 480;

    private const QUALITY = 78;

    public static function path(string $path): string
    {
        return 'thumbs/'.preg_replace('/\.[^.\/]+$/', '', $path).'.jpg';
    }

    /** URL of the thumbnail, or of the full image when there is none. */
    public static function url(?string $path): ?string
    {
        if (! $path) {
            return null;
        }
        $disk = Storage::disk('public');

        return $disk->url(self::resizable($path) && $disk->exists(self::path($path)) ? self::path($path) : $path);
    }

    /** Creates the thumbnail; returns false when the file cannot be resized (SVG, missing, not an image). */
    public static function make(string $path, bool $force = false): bool
    {
        $disk = Storage::disk('public');
        $target = self::path($path);
        if (! self::resizable($path) || ! $disk->exists($path)) {
            return false;
        }
        if (! $force && $disk->exists($target)) {
            return true;
        }

        $src = @imagecreatefromstring($disk->get($path));
        if (! $src) {
            return false;
        }
        $w = imagesx($src);
        $h = imagesy($src);
        $scale = min(1, self::MAX / max($w, $h));
        $nw = max(1, (int) round($w * $scale));
        $nh = max(1, (int) round($h * $scale));

        $dst = imagecreatetruecolor($nw, $nh);
        imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255)); // transparent PNGs get a white background
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
        imageinterlace($dst, true);

        ob_start();
        imagejpeg($dst, null, self::QUALITY);

        return $disk->put($target, ob_get_clean());
    }

    public static function delete(?string $path): void
    {
        if ($path) {
            Storage::disk('public')->delete(self::path($path));
        }
    }

    private static function resizable(string $path): bool
    {
        return (bool) preg_match('/\.(jpe?g|png|webp|gif)$/i', $path);
    }
}

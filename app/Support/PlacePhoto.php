<?php

namespace App\Support;

/**
 * The photo files of places: public/images/places/{slug}.jpg ("md", about 1280 px wide)
 * and {slug}-sm.jpg ("sm", about 640 px wide). No database column: the file name follows the slug.
 *
 * Sources and licences of all photos: docs/photo-sources.md (internal, not shown in the app).
 */
class PlacePhoto
{
    public const FOLDER = 'images/places';

    /** The photo URL, or null if there is no such file. "?v=" changes when the file is replaced. */
    public static function url(string $slug, string $size = 'md'): ?string
    {
        $file = self::file($slug, $size);

        return $file === null ? null : asset($file).'?v='.filemtime(public_path($file));
    }

    /** [width, height] in pixels, so the browser can keep the space free before the photo loads. */
    public static function dimensions(string $slug, string $size = 'md'): ?array
    {
        $file = self::file($slug, $size);
        $info = $file === null ? false : @getimagesize(public_path($file));

        return $info ? [$info[0], $info[1]] : null;
    }

    /** Path inside public/, or null. Only clean slugs are accepted, so no other file can be reached. */
    private static function file(string $slug, string $size): ?string
    {
        if (! preg_match('/^[a-z0-9]+(-[a-z0-9]+)*$/', $slug)) {
            return null;
        }

        $file = self::FOLDER.'/'.$slug.($size === 'sm' ? '-sm' : '').'.jpg';

        return is_file(public_path($file)) ? $file : null;
    }
}

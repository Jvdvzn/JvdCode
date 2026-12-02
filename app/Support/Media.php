<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

/**
 * Public URLs for uploaded media.
 *
 * Files live on the `public` disk (storage/app/public, symlinked to
 * /storage), so a stored path such as `articles/2026/11/x.jpg` becomes an
 * absolute URL. Absolute URLs saved by an administrator are returned as-is.
 */
class Media
{
    public static function url(?string $path): ?string
    {
        if (blank($path)) {
            return null;
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://') || str_starts_with($path, '/')) {
            return $path;
        }

        return asset(Storage::disk('public')->url($path));
    }
}

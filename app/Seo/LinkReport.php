<?php

namespace App\Seo;

use Illuminate\Support\Facades\Storage;

/**
 * Persisted result of the last internal-link crawl.
 *
 * Stored on the private local disk (never web-accessible). The readiness
 * dashboard reads it; `php artisan seo:check-links` refreshes it.
 */
class LinkReport
{
    public const PATH = 'seo/link-report.json';

    /** @return array<string, mixed>|null */
    public function get(): ?array
    {
        $disk = Storage::disk('local');

        if (! $disk->exists(self::PATH)) {
            return null;
        }

        $decoded = json_decode((string) $disk->get(self::PATH), true);

        return is_array($decoded) ? $decoded : null;
    }

    /** @param  array<string, mixed>  $report */
    public function store(array $report): void
    {
        Storage::disk('local')->put(
            self::PATH,
            json_encode($report, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT),
        );
    }
}

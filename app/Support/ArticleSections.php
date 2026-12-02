<?php

namespace App\Support;

/**
 * Validates and normalises the JSON block list an article can carry.
 *
 * Blocks are authored by staff or by a developer through the API/JSON column,
 * so every field is re-validated here before it reaches the database: unknown
 * types are dropped, URLs must be http(s) or root-relative, and text is length
 * limited. Rendering escapes text fields, so this is the trust boundary.
 */
class ArticleSections
{
    public const TYPES = ['text', 'image', 'gallery', 'video', 'callout', 'quote', 'table', 'cta'];

    private const MAX_BLOCKS = 40;

    private const MAX_IMAGES = 12;

    private const MAX_TABLE_ROWS = 50;

    private const MAX_TABLE_COLUMNS = 8;

    /** @return array<int, array<string, mixed>> */
    public static function normalize(mixed $sections): array
    {
        if (is_string($sections)) {
            $decoded = json_decode($sections, true);
            $sections = is_array($decoded) ? $decoded : [];
        }

        if (! is_array($sections)) {
            return [];
        }

        $normalized = [];

        foreach (array_slice($sections, 0, self::MAX_BLOCKS) as $section) {
            if (! is_array($section)) {
                continue;
            }

            $type = (string) ($section['type'] ?? '');

            $block = match ($type) {
                'text' => [
                    'type' => 'text',
                    'title' => self::text($section['title'] ?? null, 160),
                    'content' => self::text($section['content'] ?? null, 5000),
                ],
                'image' => [
                    'type' => 'image',
                    'url' => self::url($section['url'] ?? null),
                    'alt' => self::text($section['alt'] ?? null, 160),
                    'caption' => self::text($section['caption'] ?? null, 300),
                ],
                'gallery' => [
                    'type' => 'gallery',
                    'images' => self::urls($section['images'] ?? []),
                    'caption' => self::text($section['caption'] ?? null, 300),
                ],
                'video' => [
                    'type' => 'video',
                    'url' => self::videoUrl($section['url'] ?? null),
                    'title' => self::text($section['title'] ?? null, 160),
                ],
                'callout' => [
                    'type' => 'callout',
                    'title' => self::text($section['title'] ?? null, 160),
                    'text' => self::text($section['text'] ?? null, 1500),
                ],
                'quote' => [
                    'type' => 'quote',
                    'text' => self::text($section['text'] ?? null, 1000),
                    'cite' => self::text($section['cite'] ?? null, 160),
                ],
                'table' => [
                    'type' => 'table',
                    'headings' => self::row($section['headings'] ?? []),
                    'rows' => self::tableRows($section['rows'] ?? []),
                ],
                'cta' => [
                    'type' => 'cta',
                    'title' => self::text($section['title'] ?? null, 160),
                    'text' => self::text($section['text'] ?? null, 600),
                    'url' => self::url($section['url'] ?? null),
                    'button' => self::text($section['button'] ?? null, 60),
                ],
                default => [],
            };

            if ($block === []) {
                continue;
            }

            // A block that carries a URL but has no usable URL is noise.
            if (in_array($type, ['image', 'video'], true) && blank($block['url'] ?? null)) {
                continue;
            }

            if ($type === 'gallery' && ($block['images'] ?? []) === []) {
                continue;
            }

            $normalized[] = $block;
        }

        return $normalized;
    }

    private static function text(mixed $value, int $limit): string
    {
        if (! is_scalar($value)) {
            return '';
        }

        return mb_substr(trim((string) $value), 0, $limit);
    }

    private static function url(mixed $value): ?string
    {
        if (! is_scalar($value)) {
            return null;
        }

        $value = trim((string) $value);

        if ($value === '') {
            return null;
        }

        // Root-relative or absolute http(s); everything else (javascript:,
        // data:, protocol-relative) is rejected.
        if (str_starts_with($value, '/') || preg_match('~^https?://~i', $value)) {
            return mb_substr($value, 0, 500);
        }

        return null;
    }

    private static function videoUrl(mixed $value): ?string
    {
        $url = self::url($value);

        if ($url === null) {
            return null;
        }

        return Embed::videoUrl($url) !== null ? $url : null;
    }

    /** @return array<int, string> */
    private static function urls(mixed $value): array
    {
        $value = is_array($value) ? $value : [];

        $urls = [];

        foreach ($value as $item) {
            $url = self::url($item);

            if ($url !== null) {
                $urls[] = $url;
            }

            if (count($urls) >= self::MAX_IMAGES) {
                break;
            }
        }

        return $urls;
    }

    /** @return array<int, string> */
    private static function row(mixed $value): array
    {
        $value = is_array($value) ? $value : [];

        return array_slice(array_map(fn ($cell) => self::text($cell, 200), $value), 0, self::MAX_TABLE_COLUMNS);
    }

    /** @return array<int, array<int, string>> */
    private static function tableRows(mixed $value): array
    {
        $value = is_array($value) ? $value : [];

        $rows = [];

        foreach (array_slice($value, 0, self::MAX_TABLE_ROWS) as $row) {
            if (! is_array($row)) {
                continue;
            }

            $rows[] = self::row($row);
        }

        return $rows;
    }
}

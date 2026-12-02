<?php

namespace App\Support;

use Illuminate\Support\Facades\File;

/**
 * The article templates available to the editor.
 *
 * Every Blade file in resources/views/blog/templates is selectable, so a
 * developer can ship a custom article layout by dropping a file there; the
 * administrator only sees the label.
 */
class ArticleTemplates
{
    private const LABELS = [
        'standard' => 'استاندارد (متن + رسانه)',
        'feature' => 'ویژه (تصویر بزرگ)',
        'guide' => 'راهنما (ستون عریض)',
    ];

    /** @return array<string, string> */
    public static function options(): array
    {
        $templates = ['standard' => self::LABELS['standard']];
        $directory = resource_path('views/blog/templates');

        if (! File::isDirectory($directory)) {
            return $templates;
        }

        foreach (File::files($directory) as $file) {
            $name = $file->getBasename('.blade.php');

            if ($name === 'standard') {
                continue;
            }

            $templates[$name] = self::LABELS[$name] ?? $name;
        }

        return $templates;
    }

    /** @return array<int, string> */
    public static function names(): array
    {
        return array_keys(self::options());
    }
}

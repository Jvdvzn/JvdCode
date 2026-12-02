<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * An administrator override for one page's metadata.
 *
 * When no row exists the page uses its computed defaults, so the dashboard
 * never has to seed a row for every entity.
 */
class SeoEntry extends Model
{
    protected $fillable = [
        'key', 'title', 'description', 'canonical', 'robots_index', 'robots_follow',
        'og_title', 'og_description', 'og_image', 'twitter_card', 'schema_type', 'focus_keyword',
    ];

    protected function casts(): array
    {
        return [
            'robots_index' => 'boolean',
            'robots_follow' => 'boolean',
        ];
    }
}

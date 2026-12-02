<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class Tag extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'slug'];

    public function articles(): BelongsToMany
    {
        return $this->belongsToMany(Article::class);
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function path(): string
    {
        return route('blog.tag', $this);
    }

    /**
     * Resolve free-text tag names into tag ids, creating missing tags.
     *
     * @param  array<int, string>  $names
     * @return array<int, int>
     */
    public static function idsFromNames(array $names): array
    {
        $ids = [];

        foreach ($names as $name) {
            $name = trim($name);

            if ($name === '') {
                continue;
            }

            $slug = Str::slug($name) ?: 'tag-'.Str::lower(Str::random(6));

            $tag = static::firstOrCreate(['slug' => $slug], ['name' => $name]);
            $ids[] = $tag->id;
        }

        return array_values(array_unique($ids));
    }

    /** Tags used by at least one published article, busiest first. */
    public static function popular(int $limit = 20): Collection
    {
        return static::query()
            ->whereHas('articles', fn ($query) => $query->published())
            ->withCount(['articles' => fn ($query) => $query->published()])
            ->orderByDesc('articles_count')
            ->limit($limit)
            ->get();
    }
}

<?php

namespace App\Models;

use App\Support\HtmlSanitizer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * A blog article.
 *
 * Publication is time-aware: an article is public when its status is
 * `published` (or `scheduled`) and its `published_at` has passed. Scheduling
 * therefore needs no cron job — the query simply stops hiding the row.
 */
class Article extends Model
{
    use HasFactory, SoftDeletes;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_PUBLISHED = 'published';

    public const STATUS_SCHEDULED = 'scheduled';

    protected $fillable = [
        'article_category_id', 'user_id', 'title', 'slug', 'excerpt', 'body',
        'sections', 'references', 'featured_image', 'template', 'status', 'published_at',
        'is_featured', 'view_count', 'reading_minutes',
    ];

    protected function casts(): array
    {
        return [
            'sections' => 'array',
            'references' => 'array',
            'published_at' => 'datetime',
            'is_featured' => 'boolean',
            'view_count' => 'integer',
            'reading_minutes' => 'integer',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ArticleCategory::class, 'article_category_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class);
    }

    public function faqs(): \Illuminate\Database\Eloquent\Relations\MorphMany
    {
        return $this->morphMany(Faq::class, 'faqable')->orderBy('position');
    }

    /**
     * Article HTML is sanitised on write, so every path into the database —
     * the admin editor, the seeder or a developer script — stores safe markup.
     */
    public function setBodyAttribute(?string $value): void
    {
        $this->attributes['body'] = HtmlSanitizer::clean($value);
    }

    /** Articles a visitor may read right now. */
    public function scopePublished(Builder $query): Builder
    {
        return $query
            ->whereIn('status', [self::STATUS_PUBLISHED, self::STATUS_SCHEDULED])
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function path(): string
    {
        return route('blog.show', $this);
    }

    public function isPublished(): bool
    {
        return in_array($this->status, [self::STATUS_PUBLISHED, self::STATUS_SCHEDULED], true)
            && $this->published_at !== null
            && $this->published_at->lte(now());
    }

    public function isScheduled(): bool
    {
        return $this->status === self::STATUS_SCHEDULED
            && $this->published_at !== null
            && $this->published_at->isFuture();
    }

    public function statusLabel(): string
    {
        return match (true) {
            $this->status === self::STATUS_DRAFT => 'پیش‌نویس',
            $this->isScheduled() => 'زمان‌بندی‌شده',
            $this->isPublished() => 'منتشرشده',
            default => 'نامشخص',
        };
    }

    /** Minutes to read, from the body and every text block. */
    public function readingMinutes(): int
    {
        return $this->reading_minutes > 0
            ? $this->reading_minutes
            : $this->calculateReadingMinutes();
    }

    /** Minutes to read, from the body and every text block. */
    public function calculateReadingMinutes(): int
    {
        $text = strip_tags((string) $this->body);

        foreach ((array) $this->sections as $section) {
            if (! is_array($section)) {
                continue;
            }

            foreach (['title', 'text', 'content', 'quote', 'cite', 'caption'] as $field) {
                if (isset($section[$field]) && is_string($section[$field])) {
                    $text .= ' '.$section[$field];
                }
            }
        }

        $words = preg_split('/\s+/u', trim($text), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return max(1, (int) ceil(count($words) / 200));
    }

    /**
     * Educational articles that fit a product category, matched by the
     * category name and its children; falls back to the newest posts.
     *
     * @return Collection<int, Article>
     */
    public static function relatedToCategory(Category $category, int $limit = 3): Collection
    {
        $terms = collect([$category->name])
            ->merge($category->children()->pluck('name'))
            ->filter()
            ->unique()
            ->values()
            ->all();

        $articles = collect();

        if ($terms !== []) {
            $articles = static::query()
                ->published()
                ->with('category')
                ->where(function (Builder $query) use ($terms) {
                    foreach ($terms as $term) {
                        $like = '%'.$term.'%';

                        $query->orWhere('title', 'like', $like)
                            ->orWhere('excerpt', 'like', $like)
                            ->orWhereHas('tags', fn (Builder $tags) => $tags->where('name', 'like', $like));
                    }
                })
                ->orderByDesc('published_at')
                ->limit($limit)
                ->get();
        }

        if ($articles->count() < $limit) {
            $articles = $articles->merge(
                static::query()
                    ->published()
                    ->with('category')
                    ->whereNotIn('id', $articles->pluck('id')->all())
                    ->orderByDesc('published_at')
                    ->limit($limit - $articles->count())
                    ->get(),
            );
        }

        return $articles;
    }

    /**
     * Articles worth linking from a brand page.
     *
     * @return Collection<int, Article>
     */
    public static function relatedToBrand(Brand $brand, int $limit = 3): Collection
    {
        return static::query()
            ->published()
            ->with('category')
            ->where(function (Builder $query) use ($brand) {
                $like = '%'.$brand->name.'%';

                $query->where('title', 'like', $like)
                    ->orWhere('excerpt', 'like', $like)
                    ->orWhereHas('tags', fn (Builder $tags) => $tags->where('name', 'like', $like));
            })
            ->orderByDesc('published_at')
            ->limit($limit)
            ->get();
    }

    /**
     * Related reading: same category first, then shared tags, never itself.
     *
     * @return Collection<int, Article>
     */
    public function related(int $limit = 3): Collection
    {
        $tagIds = $this->tags->pluck('id')->all();

        return static::query()
            ->published()
            ->whereKeyNot($this->getKey())
            ->where(function (Builder $query) use ($tagIds) {
                if ($this->article_category_id !== null) {
                    $query->orWhere('article_category_id', $this->article_category_id);
                }

                if ($tagIds !== []) {
                    $query->orWhereHas('tags', fn (Builder $tags) => $tags->whereIn('tags.id', $tagIds));
                }
            })
            ->orderByDesc('published_at')
            ->limit($limit)
            ->get();
    }

    /**
     * Products worth linking to from this article: matched through the
     * article's own tags and category, filled with featured products so the
     * block is never empty on a young catalogue.
     *
     * @return Collection<int, Product>
     */
    public function relatedProducts(int $limit = 3): Collection
    {
        $terms = $this->tags->pluck('name')
            ->push($this->category?->name)
            ->filter()
            ->unique()
            ->values()
            ->all();

        $products = collect();

        if ($terms !== []) {
            $products = Product::query()
                ->active()
                ->with(['primaryImage', 'brand', 'category', 'activeVariants'])
                ->where(function (Builder $query) use ($terms) {
                    foreach ($terms as $term) {
                        $like = '%'.$term.'%';

                        $query->orWhere('name', 'like', $like)
                            ->orWhere('search_text', 'like', $like)
                            ->orWhereHas('category', fn (Builder $category) => $category->where('name', 'like', $like));
                    }
                })
                ->orderByDesc('is_featured')
                ->orderByDesc('sales_count')
                ->limit($limit)
                ->get();
        }

        if ($products->count() < $limit) {
            $products = $products->merge(
                Product::query()
                    ->active()
                    ->with(['primaryImage', 'brand', 'category', 'activeVariants'])
                    ->whereNotIn('id', $products->pluck('id')->all())
                    ->orderByDesc('is_featured')
                    ->orderByDesc('published_at')
                    ->limit($limit - $products->count())
                    ->get(),
            );
        }

        return $products;
    }

    /**
     * Articles that naturally link from a product page, matched by the
     * product's category, brand and shape; falls back to the newest posts.
     *
     * @return Collection<int, Article>
     */
    public static function relatedToProduct(Product $product, int $limit = 3): Collection
    {
        $terms = array_values(array_filter([
            $product->category?->name,
            $product->brand?->name,
            $product->frame_shape,
            $product->lens_type,
        ]));

        $articles = collect();

        if ($terms !== []) {
            $articles = static::query()
                ->published()
                ->with('category')
                ->where(function (Builder $query) use ($terms) {
                    foreach ($terms as $term) {
                        $like = '%'.$term.'%';

                        $query->orWhere('title', 'like', $like)
                            ->orWhere('excerpt', 'like', $like)
                            ->orWhereHas('tags', fn (Builder $tags) => $tags->where('name', 'like', $like));
                    }
                })
                ->orderByDesc('published_at')
                ->limit($limit)
                ->get();
        }

        if ($articles->count() < $limit) {
            $articles = $articles->merge(
                static::query()
                    ->published()
                    ->with('category')
                    ->whereNotIn('id', $articles->pluck('id')->all())
                    ->orderByDesc('published_at')
                    ->limit($limit - $articles->count())
                    ->get(),
            );
        }

        return $articles;
    }

    public static function makeSlug(string $title): string
    {
        $slug = Str::slug($title);

        // Persian titles can slug to an empty string; fall back to a token.
        if ($slug === '') {
            $slug = 'article-'.Str::lower(Str::random(8));
        }

        $base = $slug;
        $suffix = 1;

        while (static::withTrashed()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }
}

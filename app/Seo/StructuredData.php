<?php

namespace App\Seo;

use App\Models\Article;
use App\Models\Category;
use App\Models\Product;
use App\Models\StoreSetting;
use App\Support\Media;
use App\Support\StoreContact;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Schema.org JSON-LD for the pages the storefront actually has.
 *
 * Everything is emitted as a single `@graph` so nodes can reference each
 * other by `@id` (WebPage -> WebSite -> Organization).
 */
class StructuredData
{
    private ?string $resolvedStoreName = null;

    /** @param  array<int, array<string, mixed>>  $nodes */
    public function graph(array $nodes): array
    {
        return [
            '@context' => 'https://schema.org',
            '@graph' => array_values(array_filter($nodes)),
        ];
    }

    public function organization(): array
    {
        $address = array_filter([
            '@type' => 'PostalAddress',
            'streetAddress' => StoreContact::address(),
            'addressLocality' => StoreContact::city(),
            'addressRegion' => StoreContact::province(),
            'addressCountry' => 'IR',
        ], fn ($value) => filled($value));

        $instagram = StoreContact::instagram();
        $description = trim((string) StoreSetting::get('brand_description', '')) ?: (string) StoreContact::tagline();
        $logo = Media::url((string) StoreSetting::get('store_logo', ''));
        $phone = StoreContact::phone();
        $email = StoreContact::email();

        $contactPoint = array_filter([
            '@type' => 'ContactPoint',
            'contactType' => 'customer service',
            'telephone' => $phone,
            'email' => $email,
            'areaServed' => 'IR',
            'availableLanguage' => ['fa-IR'],
        ], fn ($value) => filled($value));

        $knowsAbout = Category::query()->active()->roots()->orderBy('position')->limit(8)->pluck('name')->all();

        return array_filter([
            '@type' => 'Organization',
            '@id' => route('home').'#organization',
            'name' => $this->storeName(),
            'url' => route('home'),
            'description' => $description !== '' ? $description : null,
            'logo' => $logo !== null ? ['@type' => 'ImageObject', 'url' => $logo] : null,
            'telephone' => $phone,
            'email' => $email,
            'contactPoint' => count($contactPoint) > 2 ? $contactPoint : null,
            'address' => count($address) > 1 ? $address : null,
            'sameAs' => filled($instagram) ? [$instagram] : null,
            'knowsAbout' => $knowsAbout !== [] ? $knowsAbout : null,
        ], fn ($value) => $value !== null);
    }

    public function website(): array
    {
        return [
            '@type' => 'WebSite',
            '@id' => route('home').'#website',
            'name' => $this->storeName(),
            'url' => route('home'),
            'inLanguage' => 'fa-IR',
            'publisher' => ['@id' => route('home').'#organization'],
            'potentialAction' => [
                '@type' => 'SearchAction',
                'target' => [
                    '@type' => 'EntryPoint',
                    'urlTemplate' => route('search').'?q={search_term_string}',
                ],
                'query-input' => 'required name=search_term_string',
            ],
        ];
    }

    /**
     * Store/LocalBusiness node for the contact page. Only fields that really
     * exist in the store settings are emitted.
     */
    public function store(): array
    {
        $address = array_filter([
            '@type' => 'PostalAddress',
            'streetAddress' => StoreContact::address(),
            'addressLocality' => StoreContact::city(),
            'addressRegion' => StoreContact::province(),
            'addressCountry' => 'IR',
        ], fn ($value) => filled($value));

        $instagram = StoreContact::instagram();

        return array_filter([
            '@type' => 'Store',
            '@id' => route('contact').'#store',
            'name' => StoreContact::name(),
            'url' => route('home'),
            'telephone' => StoreContact::phone(),
            'email' => StoreContact::email(),
            'address' => count($address) > 1 ? $address : null,
            'sameAs' => filled($instagram) ? [$instagram] : null,
        ], fn ($value) => $value !== null);
    }

    public function webPage(SeoData $seo): array
    {
        return array_filter([
            '@type' => 'WebPage',
            '@id' => $seo->canonical.'#webpage',
            'url' => $seo->canonical,
            'name' => $seo->title,
            'description' => $seo->description,
            'inLanguage' => 'fa-IR',
            'isPartOf' => ['@id' => route('home').'#website'],
        ], fn ($value) => $value !== null);
    }

    /** @param  array<int, array{name: string, url: string}>  $breadcrumbs */
    public function breadcrumbs(array $breadcrumbs): ?array
    {
        if ($breadcrumbs === []) {
            return null;
        }

        return [
            '@type' => 'BreadcrumbList',
            '@id' => ($breadcrumbs[count($breadcrumbs) - 1]['url'] ?? route('home')).'#breadcrumb',
            'itemListElement' => array_map(fn (array $crumb, int $index) => [
                '@type' => 'ListItem',
                'position' => $index + 1,
                'name' => $crumb['name'],
                'item' => $crumb['url'],
            ], $breadcrumbs, array_keys($breadcrumbs)),
        ];
    }

    public function product(Product $product): array
    {
        $stock = $product->totalStock();

        $images = $product->relationLoaded('images') && $product->images->isNotEmpty()
            ? $product->images->map(fn ($image) => Media::url($image->url()))->filter()->values()->all()
            : [Media::url($product->thumbnailUrl())];

        $properties = [];

        foreach ([
            'برند' => $product->brand?->name,
            'دسته‌بندی' => $product->category?->name,
            'شکل فریم' => $product->frame_shape,
            'جنس فریم' => $product->frame_material,
            'رنگ فریم' => $product->frame_color,
            'اندازه فریم' => $product->frame_size,
            'نوع عدسی' => $product->lens_type,
            'جنسیت' => $product->gender?->label(),
            'کد کالا' => $product->sku,
        ] as $label => $value) {
            if (filled($value)) {
                $properties[] = ['@type' => 'PropertyValue', 'name' => $label, 'value' => $value];
            }
        }

        $gender = $product->gender?->value;

        return array_filter([
            '@type' => 'Product',
            '@id' => route('product.show', $product).'#product',
            'name' => $product->name,
            'sku' => $product->sku,
            'mpn' => $product->sku,
            'url' => route('product.show', $product),
            'image' => $images,
            'description' => Str::limit(strip_tags((string) ($product->short_description ?: $product->description ?: $product->name)), 300),
            'brand' => $product->brand !== null ? [
                '@type' => 'Brand',
                'name' => $product->brand->name,
                'url' => route('brand.show', $product->brand),
            ] : null,
            'category' => $product->category?->name,
            'color' => $product->frame_color,
            'material' => $product->frame_material,
            'size' => $product->frame_size,
            'audience' => filled($gender) ? ['@type' => 'PeopleAudience', 'suggestedGender' => $gender] : null,
            'additionalProperty' => $properties !== [] ? $properties : null,
            'offers' => [
                '@type' => 'Offer',
                'url' => route('product.show', $product),
                'price' => (string) $product->price,
                'priceCurrency' => (string) StoreSetting::get('currency_code', 'IRT'),
                'availability' => $stock > 0 ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
                'itemCondition' => 'https://schema.org/NewCondition',
                'seller' => ['@id' => route('home').'#organization'],
            ],
            'aggregateRating' => $product->rating_count > 0 && (float) $product->rating_avg > 0 ? [
                '@type' => 'AggregateRating',
                'ratingValue' => (string) round((float) $product->rating_avg, 1),
                'reviewCount' => (string) $product->rating_count,
            ] : null,
        ], fn ($value) => $value !== null);
    }

    public function article(Article $article, string $type = 'BlogPosting'): array
    {
        $image = Media::url($article->featured_image);
        $author = $article->author;
        $keywords = $article->tags->pluck('name')->filter()->values()->all();

        $citations = collect((array) $article->references)
            ->pluck('url')
            ->filter(fn ($url) => filled($url))
            ->values()
            ->all();

        return array_filter([
            '@type' => $type,
            '@id' => route('blog.show', $article).'#article',
            'headline' => Str::limit($article->title, 110),
            'name' => $article->title,
            'description' => $article->excerpt ?: Str::limit(strip_tags((string) $article->body), 200),
            'image' => $image !== null ? ['@type' => 'ImageObject', 'url' => $image] : null,
            'datePublished' => $article->published_at?->toIso8601String(),
            'dateModified' => $article->updated_at?->toIso8601String(),
            'inLanguage' => 'fa-IR',
            'isAccessibleForFree' => true,
            'articleSection' => $article->category?->name,
            'keywords' => $keywords !== [] ? implode('، ', $keywords) : null,
            'wordCount' => $this->articleWordCount($article),
            'author' => $author !== null ? [
                '@type' => 'Person',
                'name' => $author->name,
            ] : null,
            'publisher' => ['@id' => route('home').'#organization'],
            'mainEntityOfPage' => ['@id' => route('blog.show', $article).'#webpage'],
            'citation' => $citations !== [] ? $citations : null,
        ], fn ($value) => $value !== null);
    }

    private function articleWordCount(Article $article): int
    {
        $text = strip_tags((string) $article->body);

        foreach ((array) $article->sections as $section) {
            if (is_array($section)) {
                $text .= ' '.implode(' ', array_filter($section, 'is_string'));
            }
        }

        return count(preg_split('/\s+/u', trim($text), -1, PREG_SPLIT_NO_EMPTY) ?: []);
    }

    /** @param  Collection<int, Article>  $articles */
    public function blog(Collection $articles): array
    {
        return [
            '@type' => 'Blog',
            '@id' => route('blog.index').'#blog',
            'name' => 'مجله '.$this->storeName(),
            'url' => route('blog.index'),
            'inLanguage' => 'fa-IR',
            'publisher' => ['@id' => route('home').'#organization'],
            'blogPost' => $articles->take(10)->map(fn (Article $article) => [
                '@type' => 'BlogPosting',
                'headline' => $article->title,
                'url' => route('blog.show', $article),
                'datePublished' => $article->published_at?->toIso8601String(),
            ])->values()->all(),
        ];
    }

    /**
     * ItemList for listing pages, so search engines understand the grid.
     *
     * @param  Collection<int, mixed>  $items
     */
    public function itemList(string $name, string $url, Collection $items, string $type, ?string $description = null): array
    {
        return array_filter([
            '@type' => 'CollectionPage',
            '@id' => $url.'#collection',
            'name' => $name,
            'url' => $url,
            'description' => filled($description) ? $description : null,
            'isPartOf' => ['@id' => route('home').'#website'],
            'mainEntity' => [
                '@type' => 'ItemList',
                'numberOfItems' => $items->count(),
                'itemListElement' => $items->values()->map(fn ($item, int $index) => [
                    '@type' => 'ListItem',
                    'position' => $index + 1,
                    'url' => $type === 'article'
                        ? route('blog.show', $item)
                        : route('product.show', $item),
                    'name' => $item->name ?? $item->title,
                ])->all(),
            ],
        ], fn ($value) => $value !== null);
    }

    /** @param  Collection<int, mixed>  $faqs */
    public function faqPage(Collection $faqs): ?array
    {
        if ($faqs->isEmpty()) {
            return null;
        }

        return [
            '@type' => 'FAQPage',
            'mainEntity' => $faqs->map(fn ($faq) => [
                '@type' => 'Question',
                'name' => $faq->question,
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => strip_tags((string) $faq->answer)],
            ])->values()->all(),
        ];
    }

    private function storeName(): string
    {
        return $this->resolvedStoreName ??= StoreContact::name();
    }
}

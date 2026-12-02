<?php

namespace App\Seo;

use App\Models\Article;
use App\Models\ArticleCategory;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Collection as ProductCollection;
use App\Models\Page;
use App\Models\Product;
use App\Models\SeoEntry;
use Illuminate\Support\Collection;

/**
 * Builds the page inventory shown in the SEO dashboard.
 *
 * Every row is the *effective* metadata (computed defaults plus any override),
 * so the administrator sees exactly what a crawler receives, and the issues
 * list flags missing, over-long or duplicated values.
 */
class SeoAudit
{
    public function __construct(private SeoManager $seo) {}

    /** @return Collection<int, array<string, mixed>> */
    public function rows(): Collection
    {
        $manager = app(SeoManager::class)->withoutStructuredData();
        $overridden = SeoEntry::query()->pluck('key')->flip();

        $rows = collect();

        $add = function (string $type, string $label, SeoData $seo) use ($rows, $overridden): void {
            $rows->push($this->makeRow($type, $label, $seo, $overridden->has($seo->key)));
        };

        $add('صفحه اصلی', 'صفحه اصلی', $manager->home());
        $add('فروشگاه', 'همه محصولات', $manager->catalog());
        $add('مجله', 'صفحه مجله', $manager->blogIndex());
        $add('تماس', 'تماس با ما', $manager->contact());
        $add('جست‌وجو', 'صفحه جست‌وجو', $manager->search());

        foreach (Category::query()->active()->orderBy('position')->orderBy('id')->get() as $category) {
            $add('دسته‌بندی محصول', $category->name, $manager->catalog($category));
        }

        foreach (Product::query()->active()->with(['category', 'brand', 'primaryImage'])->orderBy('id')->get() as $product) {
            $add('محصول', $product->name, $manager->product($product));
        }

        foreach (Brand::query()->where('is_active', true)->orderBy('position')->get() as $brand) {
            $add('برند', $brand->name, $manager->brand($brand));
        }

        foreach (ProductCollection::query()->where('is_active', true)->orderBy('position')->get() as $collection) {
            $add('کالکشن', $collection->name, $manager->collection($collection));
        }

        foreach (Page::query()->published()->orderBy('id')->get() as $page) {
            $add('برگه', $page->title, $manager->page($page, collect()));
        }

        foreach (ArticleCategory::query()->active()->orderBy('position')->get() as $category) {
            $add('دسته‌بندی مجله', $category->name, $manager->blogCategory($category));
        }

        foreach (Article::query()->with(['category', 'author', 'tags'])->orderByDesc('id')->get() as $article) {
            $add('نوشته', $article->title, $manager->article($article));
        }

        $this->flagDuplicates($rows);

        return $rows->sortBy([
            fn (array $a, array $b) => $this->statusWeight($a['status']) <=> $this->statusWeight($b['status']),
            fn (array $a, array $b) => strcmp($a['type'], $b['type']),
        ])->values();
    }

    /** @return array<string, mixed> */
    public function row(string $key): array
    {
        $row = $this->rows()->firstWhere('key', $key);

        abort_if($row === null, 404);

        return $row;
    }

    /** @return array{total: int, ok: int, warning: int, error: int, noindex: int, overrides: int} */
    public function summary(): array
    {
        $rows = $this->rows();

        return [
            'total' => $rows->count(),
            'ok' => $rows->where('status', 'ok')->count(),
            'warning' => $rows->where('status', 'warning')->count(),
            'error' => $rows->where('status', 'error')->count(),
            'noindex' => $rows->where('robots_index', false)->count(),
            'overrides' => $rows->where('overridden', true)->count(),
        ];
    }

    /** @return array<string, mixed> */
    private function makeRow(string $type, string $label, SeoData $seo, bool $overridden): array
    {
        $issues = [];

        if (trim($seo->title) === '') {
            $issues[] = ['level' => 'error', 'message' => 'عنوان سئو خالی است.'];
        } elseif (mb_strlen($seo->title) > 65) {
            $issues[] = ['level' => 'warning', 'message' => 'عنوان سئو بلندتر از ۶۵ کاراکتر است.'];
        }

        if (trim($seo->description) === '') {
            $issues[] = ['level' => 'error', 'message' => 'توضیح متا خالی است.'];
        } elseif (mb_strlen($seo->description) > 165) {
            $issues[] = ['level' => 'warning', 'message' => 'توضیح متا بلندتر از ۱۶۵ کاراکتر است.'];
        }

        if (trim($seo->canonical) === '') {
            $issues[] = ['level' => 'warning', 'message' => 'نشانی کنونیکال تعیین نشده است.'];
        }

        return [
            'key' => $seo->key,
            'type' => $type,
            'label' => $label,
            'url' => $seo->canonical,
            'title' => $seo->title,
            'description' => $seo->description,
            'canonical' => $seo->canonical,
            'robots' => $seo->robots(),
            'robots_index' => $seo->robotsIndex,
            'robots_follow' => $seo->robotsFollow,
            'overridden' => $overridden,
            'issues' => $issues,
            'status' => $this->severity($issues),
        ];
    }

    /** @param  Collection<int, array<string, mixed>>  $rows */
    private function flagDuplicates(Collection $rows): void
    {
        foreach ([['title', 'عنوان'], ['description', 'توضیح متا']] as [$field, $label]) {
            $groups = $rows
                ->filter(fn (array $row) => trim((string) $row[$field]) !== '')
                ->groupBy(fn (array $row) => mb_strtolower(trim((string) $row[$field])))
                ->filter(fn (Collection $group) => $group->count() > 1);

            if ($groups->isEmpty()) {
                continue;
            }

            foreach ($rows as $index => $row) {
                $key = mb_strtolower(trim((string) $row[$field]));

                if (! $groups->has($key)) {
                    continue;
                }

                $row['issues'][] = [
                    'level' => 'error',
                    'message' => $label.' با '.($groups[$key]->count() - 1).' صفحه دیگر یکسان است.',
                ];
                $row['status'] = $this->severity($row['issues']);
                $rows[$index] = $row;
            }
        }
    }

    /** @param  array<int, array{level: string, message: string}>  $issues */
    private function severity(array $issues): string
    {
        foreach ($issues as $issue) {
            if ($issue['level'] === 'error') {
                return 'error';
            }
        }

        return $issues !== [] ? 'warning' : 'ok';
    }

    private function statusWeight(string $status): int
    {
        return match ($status) {
            'error' => 0,
            'warning' => 1,
            default => 2,
        };
    }
}

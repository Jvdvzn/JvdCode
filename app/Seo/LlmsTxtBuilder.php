<?php

namespace App\Seo;

use App\Models\Article;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Faq;
use App\Models\Page;
use App\Models\Product;
use App\Models\StoreSetting;
use App\Support\Money;
use App\Support\StoreContact;
use Illuminate\Support\Collection;

/**
 * Machine-readable brand overview for AI agents.
 *
 * Everything is generated from public database records only — no admin data,
 * no customer data, no invented prices or policies. `llms.txt` is a concise
 * map; `llms-full.txt` adds catalogue and article details for agents that want
 * more context. Neither is a guaranteed ranking or citation factor.
 */
class LlmsTxtBuilder
{
    public function concise(): string
    {
        return $this->build(false);
    }

    public function full(): string
    {
        return $this->build(true);
    }

    private function build(bool $full): string
    {
        $store = StoreContact::name();
        $description = $this->description($store);

        $lines = [
            '# '.$store,
            '',
            '> '.$description,
            '',
            '## درباره',
            '- نام فروشگاه: '.$store,
            '- وب‌سایت: '.route('home'),
            '- زبان: فارسی (fa-IR)',
            '- حوزه فعالیت: فروش اینترنتی عینک طبی، عینک آفتابی، فریم و لنز',
        ];

        foreach ([
            'تلفن' => StoreContact::phone(),
            'ایمیل' => StoreContact::email(),
            'نشانی' => StoreContact::address(),
        ] as $label => $value) {
            if (filled($value)) {
                $lines[] = '- '.$label.': '.$value;
            }
        }

        if (StoreContact::instagram() !== null) {
            $lines[] = '- اینستاگرام: '.StoreContact::instagram();
        }

        $lines[] = '';
        $lines[] = '## صفحه‌های کلیدی';
        $lines[] = '- فروشگاه و کاتالوگ: '.route('catalog.index');
        $lines[] = '- مجله و راهنماها: '.route('blog.index');
        $lines[] = '- تماس با ما: '.route('contact');
        $lines[] = '- نقشه سایت: '.route('sitemap');

        $lines[] = '';
        $lines[] = '## دسته‌بندی محصولات';
        foreach ($this->categories() as $category) {
            $count = (int) ($category->active_products_count ?? 0);
            $line = '- '.$category->name.' — '.route('catalog.index', ['category' => $category->slug]).' ('.$count.' محصول)';

            if ($full && filled($category->description)) {
                $line .= ' — '.$this->oneLine($category->description, 220);
            }

            $lines[] = $line;
        }

        $brands = $this->brands();
        if ($brands->isNotEmpty()) {
            $lines[] = '';
            $lines[] = '## برندها';
            foreach ($brands as $brand) {
                $lines[] = '- '.$brand->name.' — '.route('brand.show', $brand);
            }
        }

        $articles = $this->articles($full ? 60 : 8);
        if ($articles->isNotEmpty()) {
            $lines[] = '';
            $lines[] = '## راهنماها و مقالات مجله';
            foreach ($articles as $article) {
                $line = '- '.$article->title.' — '.route('blog.show', $article);

                if ($article->published_at !== null) {
                    $line .= ' — '.$article->published_at->format('Y-m-d');
                }

                if ($full && filled($article->excerpt)) {
                    $line .= ' — '.$this->oneLine($article->excerpt, 180);
                }

                $lines[] = $line;
            }
        }

        if ($full) {
            $productLines = $this->productLines();
            if ($productLines !== []) {
                $lines[] = '';
                $lines[] = '## محصولات (فقط داده واقعی کاتالوگ)';
                foreach ($productLines as $line) {
                    $lines[] = $line;
                }
            }

            $faqLines = $this->faqLines();
            if ($faqLines !== []) {
                $lines[] = '';
                $lines[] = '## پرسش‌های متداول';
                foreach ($faqLines as $line) {
                    $lines[] = $line;
                }
            }
        }

        $pages = $this->pages();
        if ($pages->isNotEmpty()) {
            $lines[] = '';
            $lines[] = '## سیاست‌ها و برگه‌های اطلاعاتی';
            foreach ($pages as $page) {
                $lines[] = '- '.$page->title.' — '.route('page.show', $page);
            }
        }

        $latest = collect([
            Product::query()->active()->max('updated_at'),
            Article::query()->published()->max('updated_at'),
        ])->filter()->max();

        $lines[] = '';
        $lines[] = '## یادداشت';
        $lines[] = '- این فایل به‌صورت خودکار از رکوردهای عمومی پایگاه داده ساخته می‌شود.';
        $lines[] = '- اطلاعات admin، سفارش‌ها، حساب‌ها و داده‌های خصوصی در آن وجود ندارد.';
        $lines[] = '- نبودن یک محصول یا مقاله یعنی در حال حاضر منتشر نشده است.';
        $lines[] = $latest !== null ? '- آخرین تغییر محتوای عمومی: '.$latest : '- آخرین تغییر محتوای عمومی: در دسترس نیست';

        return implode("\n", $lines)."\n";
    }

    private function description(string $store): string
    {
        $custom = trim((string) StoreSetting::get('brand_description', ''));

        if ($custom !== '') {
            return $this->oneLine($custom, 400);
        }

        $tagline = StoreContact::tagline();

        return trim($store.' فروشگاه اینترنتی عینک طبی و آفتابی در ایران است.'
            .($tagline !== null ? ' '.$tagline : ''));
    }

    /** @return Collection<int, Category> */
    private function categories(): Collection
    {
        return Category::query()
            ->active()
            ->withCount(['products' => fn ($query) => $query->active()])
            ->orderBy('position')
            ->orderBy('id')
            ->get();
    }

    /** @return Collection<int, Brand> */
    private function brands(): Collection
    {
        return Brand::query()->where('is_active', true)->orderBy('position')->get();
    }

    /** @return Collection<int, Article> */
    private function articles(int $limit): Collection
    {
        return Article::query()
            ->published()
            ->orderByDesc('published_at')
            ->limit($limit)
            ->get(['id', 'title', 'slug', 'excerpt', 'published_at']);
    }

    /** @return Collection<int, Page> */
    private function pages(): Collection
    {
        return Page::query()->published()->orderBy('id')->get(['id', 'title', 'slug']);
    }

    /** @return array<int, string> */
    private function productLines(): array
    {
        return Product::query()
            ->active()
            ->with(['brand:id,name', 'category:id,name', 'variants'])
            ->orderBy('id')
            ->limit(250)
            ->get()
            ->map(function (Product $product): string {
                $facts = array_filter([
                    $product->brand?->name,
                    $product->category?->name,
                    $product->frame_material,
                    $product->frame_shape,
                    $product->frame_color,
                    $product->frame_size,
                    $product->lens_type,
                    $product->gender?->label(),
                ]);

                return '- '.$product->name.' — '.implode('، ', $facts)
                    .' — قیمت: '.Money::format((int) $product->price).' تومان'
                    .' — '.($product->totalStock() > 0 ? 'موجود' : 'ناموجود')
                    .' — '.route('product.show', $product);
            })
            ->all();
    }

    /** @return array<int, string> */
    private function faqLines(): array
    {
        return Faq::query()
            ->where('is_active', true)
            ->orderBy('position')
            ->limit(80)
            ->get(['question', 'answer'])
            ->map(fn (Faq $faq) => '- پرسش: '.$faq->question.' — پاسخ: '.$this->oneLine($faq->answer, 300))
            ->all();
    }

    private function oneLine(string $value, int $limit): string
    {
        $value = preg_replace('/\s+/u', ' ', trim(strip_tags($value))) ?? '';

        return mb_strlen($value) > $limit ? mb_substr($value, 0, $limit).'…' : $value;
    }
}

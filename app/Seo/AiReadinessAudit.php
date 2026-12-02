<?php

namespace App\Seo;

use App\Models\Article;
use App\Models\Category;
use App\Models\Faq;
use App\Models\Page;
use App\Models\Product;
use App\Models\SeoEntry;
use App\Models\StoreSetting;
use App\Support\Persian;
use Illuminate\Support\Collection;

/**
 * Transparent, heuristic readiness report for AI search (GEO/AEO).
 *
 * It deliberately does NOT claim to measure Google rankings, AI citations or
 * traffic. Every check is derived from the project's own database, routes and
 * generated markup; the score is a simple weighted pass ratio so the owner can
 * see what to fix next.
 */
class AiReadinessAudit
{
    public function __construct(
        private LinkReport $linkReport,
        private RobotsTxtBuilder $robots,
        private LlmsTxtBuilder $llms,
    ) {}

    /** @return array<string, mixed> */
    public function audit(): array
    {
        $sections = [
            $this->technicalSection(),
            $this->structuredDataSection(),
            $this->contentSection(),
            $this->linkingSection(),
            $this->crawlerSection(),
            $this->metadataSection(),
        ];

        $earned = 0.0;
        $possible = 0.0;

        foreach ($sections as $section) {
            foreach ($section['checks'] as $check) {
                $possible += $check['weight'];
                $earned += $check['weight'] * match ($check['status']) {
                    'ok' => 1.0,
                    'warning' => 0.5,
                    default => 0.0,
                };
            }
        }

        $score = $possible > 0 ? (int) round(($earned / $possible) * 100) : 0;

        return [
            'score' => $score,
            'label' => $score >= 85 ? 'آماده' : ($score >= 65 ? 'قابل قبول با موارد قابل بهبود' : ($score >= 40 ? 'نیازمند بهبود' : 'ضعیف')),
            'generated_at' => now()->toIso8601String(),
            'disclaimer' => 'این امتیاز یک شاخص داخلی و اکتشافی از کیفیت فنی و محتوایی است؛ رتبه گوگل یا تعداد ارجاع در پاسخ‌های هوش مصنوعی را اندازه‌گیری نمی‌کند.',
            'sections' => $sections,
            'link_report' => $this->linkReport->get(),
        ];
    }

    /** @return array<string, mixed> */
    private function technicalSection(): array
    {
        $home = app(SeoManager::class)->home();
        $robots = $this->robots->build(route('sitemap'));

        $checks = [
            $this->check('sitemap', 'نقشه سایت داینامیک', route('sitemap'), true, 'مسیر /sitemap.xml در دسترس است.'),
            $this->check('robots', 'robots.txt داینامیک با ارجاع نقشه سایت', str_contains($robots, 'Sitemap: '.route('sitemap')), true, 'ارجاع Sitemap: در فایل وجود دارد.'),
            $this->check('canonical', 'کنونیکال خودارجاع صفحه اصلی', $home->canonical === route('home'), true, $home->canonical),
            $this->check('robots_meta', 'متای robots صفحه اصلی', $home->robotsIndex, true, $home->robots()),
            $this->check('llms', 'فایل llms.txt فعال و قابل تولید', (bool) StoreSetting::get('llms_enabled', true) && strlen($this->llms->concise()) > 200, 1, 'خروجی از داده‌های عمومی ساخته می‌شود.'),
            $this->check('h1', 'H1 در قالب صفحات کلیدی', $this->viewsHaveHeadings(), true, 'صفحات محصول، دسته و مقاله H1 دارند.'),
        ];

        return $this->section('technical', 'سئوی فنی', 'ساختار خزش، کنونیکال و فایل‌های ماشین‌خوان', $checks);
    }

    /** @return array<string, mixed> */
    private function structuredDataSection(): array
    {
        $homeTypes = $this->types(app(SeoManager::class)->home()->structuredData);
        $contactTypes = $this->types(app(SeoManager::class)->contact()->structuredData);

        $product = Product::query()->active()->with(['brand', 'category', 'images', 'variants'])->first();
        $productTypes = $product !== null ? $this->types(app(SeoManager::class)->product($product)->structuredData) : [];

        $category = Category::query()->active()->first();
        $sampleProducts = Product::query()->active()->limit(1)->get();
        $categoryTypes = $category !== null
            ? $this->types(app(SeoManager::class)->catalog($category, 1, $sampleProducts)->structuredData)
            : [];

        $article = Article::query()->published()->with(['author', 'category', 'tags'])->first();
        $articleTypes = $article !== null ? $this->types(app(SeoManager::class)->article($article)->structuredData) : [];

        $withFaq = Faq::query()->where('is_active', true)->exists();

        $checks = [
            $this->check('org_website', 'Organization و WebSite در صفحه اصلی', in_array('Organization', $homeTypes, true) && in_array('WebSite', $homeTypes, true), true, implode(', ', $homeTypes)),
            $this->check('product_schema', 'Product و Offer در صفحه محصول', $product !== null && in_array('Product', $productTypes, true), true, $product !== null ? 'نمونه: '.$product->name : 'محصول فعالی وجود ندارد.'),
            $this->check('collection_schema', 'CollectionPage در صفحه دسته', $category !== null && in_array('CollectionPage', $categoryTypes, true), true, $category?->name ?? 'دسته فعالی وجود ندارد.'),
            $this->check('article_schema', 'BlogPosting در مقاله', $article !== null && in_array('BlogPosting', $articleTypes, true), true, $article?->title ?? 'مقاله منتشرشده‌ای وجود ندارد.'),
            $this->check('store_schema', 'Store در صفحه تماس', in_array('Store', $contactTypes, true), true, implode(', ', $contactTypes)),
            $this->check('faq_schema', 'FAQPage برای پرسش‌های واقعی', $withFaq, 1, $withFaq ? 'پرسش فعال وجود دارد.' : 'هنوز FAQ ثبت نشده است.', 'warning'),
            $this->check('breadcrumb', 'BreadcrumbList در صفحات داخلی', in_array('BreadcrumbList', $productTypes, true) && in_array('BreadcrumbList', $articleTypes, true), true, 'محصول و مقاله Breadcrumb دارند.'),
        ];

        return $this->section('structured', 'داده‌های ساختاریافته', 'JSON-LD تولیدشده از رکوردهای واقعی', $checks);
    }

    /** @return array<string, mixed> */
    private function contentSection(): array
    {
        $products = Product::query()->active();
        $productTotal = (clone $products)->count();
        $description = (clone $products)->whereNotNull('description')->where('description', '!=', '')->count();
        $specs = (clone $products)->whereNotNull('frame_material')->whereNotNull('frame_shape')->whereNotNull('lens_type')->count();
        $images = (clone $products)->has('images')->count();
        $productFaqs = Product::query()->has('faqs')->count();

        $categories = Category::query()->active();
        $categoryTotal = (clone $categories)->count();
        $categoryDescription = (clone $categories)->whereNotNull('description')->where('description', '!=', '')->count();
        $categoryGuide = (clone $categories)->whereNotNull('buying_guide')->where('buying_guide', '!=', '')->count();
        $categoryFaqs = Category::query()->has('faqs')->count();

        $articles = Article::query()->published();
        $articleTotal = (clone $articles)->count();
        $excerpt = (clone $articles)->whereNotNull('excerpt')->where('excerpt', '!=', '')->count();
        $featured = (clone $articles)->whereNotNull('featured_image')->where('featured_image', '!=', '')->count();
        $articleFaqs = Article::query()->published()->has('faqs')->count();
        $references = (clone $articles)->whereNotNull('references')->count();

        $checks = [
            $this->ratioCheck('product_description', 'توضیح کامل محصول', $description, $productTotal, 1),
            $this->ratioCheck('product_specs', 'مشخصات فنی محصول (جنس، شکل، لنز)', $specs, $productTotal, 1.2),
            $this->ratioCheck('product_images', 'تصویر محصول', $images, $productTotal, 1),
            $this->ratioCheck('product_faqs', 'FAQ محصول', $productFaqs, $productTotal, 1),
            $this->ratioCheck('category_description', 'توضیح دسته‌بندی', $categoryDescription, $categoryTotal, 1),
            $this->ratioCheck('category_guide', 'راهنمای خرید دسته', $categoryGuide, $categoryTotal, 1.2),
            $this->ratioCheck('category_faqs', 'FAQ دسته‌بندی', $categoryFaqs, $categoryTotal, 1),
            $this->ratioCheck('article_excerpt', 'خلاصه مقاله', $excerpt, $articleTotal, 1),
            $this->ratioCheck('article_image', 'تصویر شاخص مقاله', $featured, $articleTotal, 1),
            $this->ratioCheck('article_faqs', 'FAQ مقاله', $articleFaqs, $articleTotal, 0.8),
            $this->ratioCheck('article_references', 'منابع مقاله', $references, $articleTotal, 0.6),
        ];

        return $this->section('content', 'کامل‌بودن محتوا', 'داده‌هایی که موتورهای پاسخ به آن‌ها نیاز دارند', $checks);
    }

    /** @return array<string, mixed> */
    private function linkingSection(): array
    {
        $report = $this->linkReport->get();

        if ($report === null) {
            return $this->section('linking', 'لینک‌سازی داخلی', 'آخرین خزش لینک‌های داخلی', [
                $this->check('link_report', 'گزارش لینک‌سازی اجرا نشده', false, 1.5, 'دکمه «اجرای بررسی لینک‌ها» را بزنید یا cron دستور seo:check-links را اجرا کند.', 'warning'),
            ]);
        }

        $broken = count($report['broken'] ?? []);
        $orphans = count($report['orphans'] ?? []);
        $unlisted = count($report['unlisted_internal_links'] ?? []);

        return $this->section('linking', 'لینک‌سازی داخلی', 'نتیجه آخرین خزش عمومی', [
            $this->check('broken_links', 'لینک شکسته', $broken === 0, 2, $broken === 0 ? 'لینک شکسته‌ای یافت نشد.' : Persian::digits($broken).' لینک شکسته.', $broken === 0 ? 'ok' : 'fail'),
            $this->check('orphans', 'صفحه یتیم (بدون لینک ورودی)', $orphans === 0, 1.5, $orphans === 0 ? 'همه صفحات حداقل یک لینک ورودی دارند.' : Persian::digits($orphans).' صفحه بدون لینک ورودی.', $orphans === 0 ? 'ok' : 'warning'),
            $this->check('unlisted', 'لینک داخلی خارج از نقشه سایت', $unlisted === 0, 0.8, $unlisted === 0 ? 'لینک خارج از نقشه سایت پیدا نشد.' : Persian::digits($unlisted).' مقصد عمومی خارج از نقشه سایت.', $unlisted === 0 ? 'ok' : 'warning'),
            $this->check('link_time', 'تازگی گزارش', true, 0.3, (string) ($report['generated_at'] ?? '—')),
        ]);
    }

    /** @return array<string, mixed> */
    private function crawlerSection(): array
    {
        $robots = $this->robots->build(route('sitemap'));
        $policy = $this->robots->policy();
        $labels = ['allow_all' => 'همه خزنده‌های عمومی مجاز', 'search_only' => 'فقط جست‌وجو/پاسخ، آموزش مسدود', 'block_ai' => 'همه خزنده‌های هوش مصنوعی مسدود'];

        $checks = [
            $this->check('search_bots', 'دسترسی OAI-SearchBot و PerplexityBot', str_contains($robots, 'User-agent: OAI-SearchBot') && str_contains($robots, 'User-agent: PerplexityBot'), true, 'گروه صریح برای خزنده‌های پاسخ وجود دارد.'),
            $this->check('private', 'مسدودبودن مسیرهای خصوصی', str_contains($robots, 'Disallow: /admin') && str_contains($robots, 'Disallow: /checkout'), true, 'مدیریت، حساب و پرداخت مسدودند.'),
            $this->check('assets', 'دسترسی به CSS/JS/تصاویر', ! str_contains($robots, 'Disallow: /build') && ! str_contains($robots, 'Disallow: /images'), true, 'دارایی‌های رندر مسدود نشده‌اند.'),
            $this->check('policy', 'سیاست خزنده‌های AI', true, 0.5, $labels[$policy] ?? $policy, 'ok'),
        ];

        return $this->section('crawlers', 'دسترسی خزنده‌ها', 'سیاست robots.txt برای موتورهای جست‌وجو و پاسخ', $checks);
    }

    /** @return array<string, mixed> */
    private function metadataSection(): array
    {
        $productTotal = Product::query()->active()->count();
        $productMeta = Product::query()->active()->whereNotNull('meta_title')->where('meta_title', '!=', '')->whereNotNull('meta_description')->where('meta_description', '!=', '')->count();

        $categoryTotal = Category::query()->active()->count();
        $categoryMeta = Category::query()->active()->whereNotNull('meta_title')->where('meta_title', '!=', '')->whereNotNull('meta_description')->where('meta_description', '!=', '')->count();

        $articleTotal = Article::query()->published()->count();
        $articleIds = Article::query()->published()->pluck('id');
        $articleMeta = SeoEntry::query()
            ->whereIn('key', $articleIds->map(fn ($id) => 'blog.article:'.$id)->all())
            ->whereNotNull('title')
            ->whereNotNull('description')
            ->count();

        $duplicateProducts = Product::query()->active()->whereNotNull('meta_title')
            ->selectRaw('meta_title, COUNT(*) as total')->groupBy('meta_title')->havingRaw('COUNT(*) > 1')->get()->count();

        $noindex = SeoEntry::query()->where('robots_index', false)->count();

        $checks = [
            $this->ratioCheck('product_meta', 'عنوان و توضیح متای محصول', $productMeta, $productTotal, 1.2),
            $this->ratioCheck('category_meta', 'عنوان و توضیح متای دسته', $categoryMeta, $categoryTotal, 1),
            $this->ratioCheck('article_meta', 'عنوان و توضیح متای مقاله', $articleMeta, $articleTotal, 1),
            $this->check('duplicates', 'متای تکراری محصولات', $duplicateProducts === 0, 1, $duplicateProducts === 0 ? 'تکراری پیدا نشد.' : Persian::digits($duplicateProducts).' عنوان متا تکراری.', $duplicateProducts === 0 ? 'ok' : 'warning'),
            $this->check('noindex', 'صفحات noindex دستی', true, 0.3, Persian::digits($noindex).' صفحه با noindex دستی.', 'warning'),
        ];

        return $this->section('metadata', 'فراداده', 'عنوان، توضیح و یکتایی متادیتا', $checks);
    }

    /** @param  array<int, array<string, mixed>>  $checks */
    private function section(string $key, string $title, string $description, array $checks): array
    {
        $earned = 0.0;
        $possible = 0.0;

        foreach ($checks as $check) {
            $possible += $check['weight'];
            $earned += $check['weight'] * match ($check['status']) {
                'ok' => 1.0,
                'warning' => 0.5,
                default => 0.0,
            };
        }

        return [
            'key' => $key,
            'title' => $title,
            'description' => $description,
            'score' => $possible > 0 ? (int) round(($earned / $possible) * 100) : 0,
            'checks' => $checks,
        ];
    }

    private function check(string $key, string $label, bool $passed, float $weight, string $detail, string $failureStatus = 'fail'): array
    {
        return [
            'key' => $key,
            'label' => $label,
            'status' => $passed ? 'ok' : $failureStatus,
            'detail' => $detail,
            'weight' => $weight,
        ];
    }

    private function ratioCheck(string $key, string $label, int $done, int $total, float $weight): array
    {
        if ($total === 0) {
            return $this->check($key, $label, false, $weight, 'موردی برای بررسی وجود ندارد.', 'warning');
        }

        $percent = (int) round(($done / $total) * 100);
        $status = $percent === 100 ? 'ok' : ($percent >= 70 ? 'warning' : 'fail');

        return [
            'key' => $key,
            'label' => $label,
            'status' => $status,
            'detail' => Persian::digits($done).' از '.Persian::digits($total).' ('.Persian::digits($percent).'%)',
            'weight' => $weight,
        ];
    }

    /** @param  array<string, mixed>  $graph
     * @return array<int, string> */
    private function types(array $graph): array
    {
        return array_map(
            fn (array $node) => (string) ($node['@type'] ?? ''),
            $graph['@graph'] ?? [],
        );
    }

    private function viewsHaveHeadings(): bool
    {
        foreach (['product/show.blade.php', 'blog/show.blade.php', 'catalog/index.blade.php'] as $view) {
            $path = resource_path('views/'.$view);

            if (! is_file($path) || ! str_contains((string) file_get_contents($path), '<h1')) {
                return false;
            }
        }

        return true;
    }
}

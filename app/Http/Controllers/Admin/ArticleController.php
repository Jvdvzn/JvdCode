<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\ArticleRequest;
use App\Models\AdminActivityLog;
use App\Models\Article;
use App\Models\ArticleCategory;
use App\Models\SeoEntry;
use App\Models\Tag;
use App\Models\User;
use App\Seo\ArticleSeoAnalyzer;
use App\Seo\SeoManager;
use App\Support\ArticleSections;
use App\Support\ArticleTemplates;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Blog administration used by both the administrator and the developer.
 *
 * The form is the same for both: a rich-text body (with an HTML source mode),
 * reusable content blocks, template selection and per-article SEO. A developer
 * can additionally drop a Blade file into resources/views/blog/templates and
 * pick it from the template list.
 */
class ArticleController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Article::class);

        $status = (string) $request->string('status');
        $categoryId = $request->integer('category');
        $term = trim((string) $request->string('q'));

        $query = Article::query()->with(['category', 'author'])->withCount('tags');

        match ($status) {
            Article::STATUS_DRAFT => $query->where('status', Article::STATUS_DRAFT),
            'published' => $query->published(),
            'scheduled' => $query->where('status', Article::STATUS_SCHEDULED)->where('published_at', '>', now()),
            default => null,
        };

        if ($categoryId > 0) {
            $query->where('article_category_id', $categoryId);
        }

        if ($term !== '') {
            $query->where('title', 'like', '%'.$term.'%');
        }

        return view('admin.articles.index', [
            'articles' => $query->orderByDesc('created_at')->paginate(20)->withQueryString(),
            'categories' => ArticleCategory::query()->orderBy('position')->orderBy('name')->get(),
            'status' => $status,
            'categoryId' => $categoryId,
            'term' => $term,
            'counts' => [
                'all' => Article::query()->count(),
                'published' => Article::query()->published()->count(),
                'draft' => Article::query()->where('status', Article::STATUS_DRAFT)->count(),
                'scheduled' => Article::query()->where('status', Article::STATUS_SCHEDULED)->where('published_at', '>', now())->count(),
            ],
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Article::class);

        return view('admin.articles.form', $this->formData(new Article([
            'status' => Article::STATUS_DRAFT,
            'template' => 'standard',
            'user_id' => auth()->id(),
        ])));
    }

    public function store(ArticleRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $article = new Article;
        $this->fill($article, $validated, $request);
        $article->save();

        $this->syncTags($article, $validated['tags'] ?? null);
        $this->saveSeo($article, $request);

        AdminActivityLog::record('article.created', $article, [
            'title' => $article->title,
            'status' => $article->status,
        ]);

        return redirect()
            ->route('admin.articles.edit', $article)
            ->with('status', 'نوشته ذخیره شد.');
    }

    public function edit(Article $article): View
    {
        $this->authorize('update', $article);

        return view('admin.articles.form', $this->formData($article));
    }

    public function update(ArticleRequest $request, Article $article): RedirectResponse
    {
        $validated = $request->validated();

        $this->fill($article, $validated, $request);
        $article->save();

        $this->syncTags($article, $validated['tags'] ?? null);
        $this->saveSeo($article, $request);

        AdminActivityLog::record('article.updated', $article, [
            'title' => $article->title,
            'status' => $article->status,
        ]);

        return redirect()
            ->route('admin.articles.edit', $article)
            ->with('status', 'تغییرات ذخیره شد.');
    }

    public function destroy(Article $article): RedirectResponse
    {
        $this->authorize('delete', $article);

        SeoEntry::query()->where('key', 'blog.article:'.$article->id)->delete();
        $article->tags()->detach();
        $article->delete();

        AdminActivityLog::record('article.deleted', null, ['title' => $article->title]);

        return redirect()
            ->route('admin.articles.index')
            ->with('status', 'نوشته حذف شد.');
    }

    public function toggle(Request $request, Article $article): RedirectResponse
    {
        $this->authorize('publish', $article);

        if ($article->isPublished() || $article->status !== Article::STATUS_DRAFT) {
            $article->status = Article::STATUS_DRAFT;
            $message = 'نوشته از انتشار خارج شد.';
        } else {
            $article->status = Article::STATUS_PUBLISHED;
            $article->published_at = $article->published_at ?? now();
            $message = 'نوشته منتشر شد.';
        }

        $article->save();

        AdminActivityLog::record('article.status_changed', $article, ['status' => $article->status]);

        return back()->with('status', $message);
    }

    /** Read-only preview of any article, including drafts and future posts. */
    public function preview(Article $article, SeoManager $seo): View
    {
        $this->authorize('update', $article);

        $article->load(['category', 'author', 'tags']);

        $resolved = $seo->article($article);
        $resolved->robotsIndex = false;
        $resolved->robotsFollow = false;

        return view('blog.show', [
            'article' => $article,
            'related' => $article->related(3),
            'latest' => collect(),
            'popular' => collect(),
            'previous' => null,
            'next' => null,
            'seo' => $resolved,
            'preview' => true,
        ]);
    }

    /**
     * Generate an editorial DRAFT with the existing Smart Assistant.
     *
     * Nothing is saved and nothing is published: the JSON is used to pre-fill
     * the form, and a human must review and save it as a draft.
     */
    public function aiDraft(Request $request, \App\Services\Assistant\SmartAssistant $assistant): \Illuminate\Http\JsonResponse
    {
        $this->authorize('create', Article::class);

        $validated = $request->validate([
            'topic' => ['required', 'string', 'min:3', 'max:160'],
            'focus_keyword' => ['nullable', 'string', 'max:80'],
        ], [], ['topic' => 'موضوع', 'focus_keyword' => 'کلمه کلیدی']);

        if (! $assistant->isEnabled()) {
            return response()->json([
                'ok' => false,
                'error' => 'دستیار هوشمند فعال نیست. ابتدا در بخش تنظیمات دستیار، کلید و مدل را ثبت کنید.',
            ], 503);
        }

        $brand = \App\Support\StoreContact::name();
        $keyword = trim((string) ($validated['focus_keyword'] ?? ''));

        $system = implode("\n", [
            'تو نویسنده و ویراستار محتوای فروشگاه اینترنتی عینک «'.$brand.'» هستی.',
            'یک پیش‌نویس مقاله آموزشی فارسی، دقیق و بدون اغراق بنویس.',
            'هیچ قیمت، موجودی، تخفیف، آدرس یا سیاست فروشگاهی از خودت نساز؛ اگر لازم است به صفحه محصول یا تماس ارجاع بده.',
            'ساختار: پاسخ کوتاه در ابتدا، سپس بخش‌های H2 و در صورت لزوم H3، فهرست‌های کوتاه و جدول فقط اگر واقعاً مفید است.',
            'طول متن بین ۴۰۰ تا ۸۰۰ کلمه باشد و از تکرار کلمه کلیدی پرهیز کن.',
            'فقط JSON معتبر برگردان با کلیدهای: title, excerpt, body, faqs.',
            'body می‌تواند HTML ساده شامل p, h2, h3, ul, ol, li, strong, em, blockquote, table باشد.',
            'faqs آرایه‌ای حداکثر ۴تایی از {"question","answer"} است و فقط پرسش‌های واقعی و قابل پاسخ را بنویس.',
        ]);

        $user = 'موضوع مقاله: '.$validated['topic']
            .($keyword !== '' ? "\nکلمه کلیدی تمرکز: ".$keyword : '')
            ."\nمخاطب: خریداران ایرانی عینک طبی و آفتابی.";

        $raw = $assistant->complete($system, $user, 1800);

        if ($raw === null) {
            return response()->json(['ok' => false, 'error' => 'پاسخی از سرویس هوش مصنوعی دریافت نشد. دوباره تلاش کنید.'], 502);
        }

        $draft = $this->parseDraft($raw);

        if ($draft === null) {
            return response()->json(['ok' => false, 'error' => 'خروجی مدل قابل استفاده نبود. دوباره تلاش کنید.'], 502);
        }

        return response()->json([
            'ok' => true,
            'draft' => $draft,
            'notice' => 'این یک پیش‌نویس پیشنهادی است؛ قبل از انتشار، متن و منابع را بازبینی کنید.',
        ]);
    }

    /** @return array{title: string, excerpt: string, body: string, faqs: array<int, array{question: string, answer: string}>}|null */
    private function parseDraft(string $raw): ?array
    {
        $raw = trim($raw);
        $raw = preg_replace('/^```(?:json)?|```$/m', '', $raw) ?? $raw;

        $start = strpos($raw, '{');
        $end = strrpos($raw, '}');

        if ($start === false || $end === false || $end <= $start) {
            return null;
        }

        $decoded = json_decode(substr($raw, $start, $end - $start + 1), true);

        if (! is_array($decoded) || blank($decoded['title'] ?? null) || blank($decoded['body'] ?? null)) {
            return null;
        }

        $faqs = collect((array) ($decoded['faqs'] ?? []))
            ->filter(fn ($faq) => is_array($faq) && filled($faq['question'] ?? null) && filled($faq['answer'] ?? null))
            ->take(4)
            ->map(fn (array $faq) => [
                'question' => mb_substr(trim(strip_tags((string) $faq['question'])), 0, 255),
                'answer' => mb_substr(trim(strip_tags((string) $faq['answer'])), 0, 1000),
            ])
            ->values()
            ->all();

        return [
            'title' => mb_substr(trim(strip_tags((string) $decoded['title'])), 0, 180),
            'excerpt' => mb_substr(trim(strip_tags((string) ($decoded['excerpt'] ?? ''))), 0, 300),
            'body' => \App\Support\HtmlSanitizer::clean((string) $decoded['body']),
            'faqs' => $faqs,
        ];
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function fill(Article $article, array $validated, Request $request): void
    {
        $sections = ArticleSections::normalize($validated['sections'] ?? null);

        $article->title = $validated['title'];
        $article->slug = $this->slug($validated, $article);
        $article->article_category_id = $validated['article_category_id'] ?? null;
        $article->user_id = $validated['user_id'] ?? $article->user_id ?? auth()->id();
        $article->excerpt = $validated['excerpt'] ?? null;
        $article->body = $validated['body'] ?? '';
        $article->sections = $sections;
        $article->references = $this->references($validated['references'] ?? null);
        $article->template = $validated['template'] ?? 'standard';
        $article->status = $validated['status'];
        $article->is_featured = $request->boolean('is_featured');

        $article->published_at = $validated['published_at'] ?? $article->published_at;

        if ($validated['status'] === Article::STATUS_PUBLISHED && $article->published_at === null) {
            $article->published_at = now();
        }

        $article->reading_minutes = $article->calculateReadingMinutes();

        $article->featured_image = $this->featuredImage($request) ?? $validated['featured_image'] ?? $article->featured_image;
    }

    /** @param  array<string, mixed>  $validated */
    private function slug(array $validated, Article $article): string
    {
        $requested = trim((string) ($validated['slug'] ?? ''));

        if ($requested !== '') {
            $slug = Str::slug($requested);

            if ($slug !== '') {
                return $slug;
            }
        }

        if ($article->exists) {
            return $article->slug;
        }

        return Article::makeSlug($validated['title']);
    }

    /** @return array<int, array{title: string, url: string|null}> */
    private function references(?string $raw): array
    {
        return collect(preg_split('/\r\n|\r|\n/', (string) $raw))
            ->map(fn (string $line) => trim($line))
            ->filter()
            ->take(10)
            ->map(function (string $line): array {
                $parts = array_map('trim', explode('|', $line, 2));
                $title = $parts[0] ?? '';
                $url = $parts[1] ?? null;

                return [
                    'title' => $title,
                    'url' => $url !== null && preg_match('~^https?://~i', $url) ? $url : null,
                ];
            })
            ->filter(fn (array $reference) => $reference['title'] !== '')
            ->values()
            ->all();
    }

    private function featuredImage(Request $request): ?string
    {
        if (! $request->hasFile('featured_image_file')) {
            return null;
        }

        return $request->file('featured_image_file')->store('articles/'.now()->format('Y/m'), 'public');
    }

    private function syncTags(Article $article, ?string $raw): void
    {
        $names = collect(explode(',', (string) $raw))
            ->map(fn (string $name) => trim($name))
            ->filter()
            ->take(20)
            ->values()
            ->all();

        $article->tags()->sync(Tag::idsFromNames($names));
    }

    private function saveSeo(Article $article, Request $request): void
    {
        $key = 'blog.article:'.$article->id;

        $values = [
            'title' => trim((string) $request->input('seo_title')) ?: null,
            'description' => trim((string) $request->input('seo_description')) ?: null,
            'canonical' => trim((string) $request->input('seo_canonical')) ?: null,
            'og_image' => trim((string) $request->input('seo_og_image')) ?: null,
            'schema_type' => $request->input('seo_schema_type') ?: null,
            'focus_keyword' => trim((string) $request->input('seo_focus_keyword')) ?: null,
            'og_title' => trim((string) $request->input('seo_og_title')) ?: null,
            'og_description' => trim((string) $request->input('seo_og_description')) ?: null,
            'twitter_card' => $request->input('seo_twitter_card') ?: 'summary_large_image',
            'robots_index' => $request->boolean('seo_robots_index', true),
            'robots_follow' => $request->boolean('seo_robots_follow', true),
        ];

        $hasOverride = collect($values)->except(['robots_index', 'robots_follow'])->filter()->isNotEmpty()
            || ! $values['robots_index']
            || ! $values['robots_follow'];

        if (! $hasOverride) {
            SeoEntry::query()->where('key', $key)->delete();

            return;
        }

        SeoEntry::updateOrCreate(['key' => $key], $values);
    }

    /** @return array<string, mixed> */
    private function formData(Article $article): array
    {
        $templates = ArticleTemplates::options();
        $seoEntry = $article->exists
            ? SeoEntry::query()->where('key', 'blog.article:'.$article->id)->first()
            : null;

        return [
            'article' => $article,
            'categories' => ArticleCategory::query()->orderBy('position')->orderBy('name')->get(),
            'authors' => User::query()
                ->where('is_active', true)
                ->where('role', '!=', UserRole::Customer->value)
                ->orderBy('name')
                ->get(['id', 'name']),
            'templates' => $templates,
            'tagNames' => $article->exists ? $article->tags->pluck('name')->implode(', ') : '',
            'seoEntry' => $seoEntry,
            'seoReport' => app(ArticleSeoAnalyzer::class)->analyze($article, $seoEntry),
            'assistantReady' => app(\App\Services\Assistant\SmartAssistant::class)->isEnabled(),
        ];
    }
}

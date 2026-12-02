<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminActivityLog;
use App\Models\Article;
use App\Models\Category;
use App\Models\Faq;
use App\Models\Page;
use App\Models\Product;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Genuine FAQ management for CMS pages, products, categories and articles.
 *
 * FAQPage structured data is generated only from these rows and only while the
 * page that renders them is public, so the markup always matches visible
 * content.
 */
class FaqController extends Controller
{
    /** Supported polymorphic targets. */
    private const TARGETS = [
        'page' => Page::class,
        'product' => Product::class,
        'category' => Category::class,
        'article' => Article::class,
    ];

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Faq::class);

        $query = Faq::query()->with('faqable')->orderBy('faqable_type')->orderBy('position')->orderBy('id');

        if ($request->filled('q')) {
            $term = trim((string) $request->string('q'));
            $query->where(fn ($inner) => $inner->where('question', 'like', '%'.$term.'%')->orWhere('answer', 'like', '%'.$term.'%'));
        }

        return view('admin.faqs.index', [
            'faqs' => $query->paginate(30)->withQueryString(),
            'targets' => $this->targetOptions(),
            'term' => (string) $request->string('q'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Faq::class);

        [$model, $type] = $this->resolveTarget((string) $request->input('target'));
        $validated = $this->validated($request);

        Faq::create([
            'page_id' => $model instanceof Page ? $model->getKey() : null,
            'faqable_type' => $model?->getMorphClass(),
            'faqable_id' => $model?->getKey(),
            'question' => $validated['question'],
            'answer' => $validated['answer'],
            'position' => $validated['position'] ?? 0,
            'is_active' => $request->boolean('is_active', true),
        ]);
        $getkey= $model ? $model->getKey() : null;
        AdminActivityLog::record('faq.created', null, ['target' => $type.':'.$getkey, 'question' => $validated['question']]);

        return back()->with('status', 'سوال متداول ذخیره شد.');
    }

    public function update(Request $request, Faq $faq): RedirectResponse
    {
        $this->authorize('update', $faq);

        [$model, $type] = $this->resolveTarget((string) $request->input('target'));
        $validated = $this->validated($request);

        $faq->update([
            'page_id' => $model instanceof Page ? $model->getKey() : null,
            'faqable_type' => $model?->getMorphClass(),
            'faqable_id' => $model?->getKey(),
            'question' => $validated['question'],
            'answer' => $validated['answer'],
            'position' => $validated['position'] ?? 0,
            'is_active' => $request->boolean('is_active', true),
        ]);

        AdminActivityLog::record('faq.updated', null, ['target' => $type.':'.$model->getKey()]);

        return back()->with('status', 'سوال متداول به‌روزرسانی شد.');
    }

    public function destroy(Faq $faq): RedirectResponse
    {
        $this->authorize('delete', $faq);

        $faq->delete();

        AdminActivityLog::record('faq.deleted', null, ['question' => $faq->question]);

        return back()->with('status', 'سوال متداول حذف شد.');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        return $request->validate([
            'question' => ['required', 'string', 'max:255'],
            'answer' => ['required', 'string', 'max:2000'],
            'position' => ['nullable', 'integer', 'min:0', 'max:999'],
            'is_active' => ['nullable', 'boolean'],
        ], [], [
            'question' => 'پرسش',
            'answer' => 'پاسخ',
            'position' => 'ترتیب',
        ]);
    }

    /** @return array{0: Page|Product|Category|Article|null, 1: string} */
    private function resolveTarget(string $target): array
    {
        if ($target === 'home') {
            return [null, 'home'];
        }

        if (! preg_match('/^(page|product|category|article):(\d+)$/', $target, $matches)) {
            throw ValidationException::withMessages(['target' => 'مقصد سوال متداول را انتخاب کنید.']);
        }

        $type = $matches[1];
        $modelClass = self::TARGETS[$type];
        $model = $modelClass::query()->find((int) $matches[2]);

        if ($model === null) {
            throw ValidationException::withMessages(['target' => 'مقصد انتخاب‌شده پیدا نشد.']);
        }

        return [$model, $type];
    }

    /**
     * Every public target, grouped for the selector. Only a handful of rows
     * exist on this store; the list stays readable and needs no JavaScript.
     *
     * @return array<int, array{label: string, options: array<int, array{value: string, label: string}>}>
     */
    private function targetOptions(): array
    {
        $groups = [];

        $groups[] = [
            'label' => 'صفحه اصلی',
            'options' => [['value' => 'home', 'label' => 'سوالات عمومی صفحه اصلی']],
        ];

        $pages = Page::query()->orderBy('title')->get(['id', 'title']);
        $groups[] = [
            'label' => 'برگه‌ها',
            'options' => $pages->map(fn (Page $page) => ['value' => 'page:'.$page->id, 'label' => $page->title])->all(),
        ];

        $products = Product::query()->orderBy('name')->limit(300)->get(['id', 'name']);
        $groups[] = [
            'label' => 'محصولات',
            'options' => $products->map(fn (Product $product) => ['value' => 'product:'.$product->id, 'label' => $product->name])->all(),
        ];

        $categories = Category::query()->orderBy('name')->get(['id', 'name']);
        $groups[] = [
            'label' => 'دسته‌بندی‌ها',
            'options' => $categories->map(fn (Category $category) => ['value' => 'category:'.$category->id, 'label' => $category->name])->all(),
        ];

        $articles = Article::query()->orderByDesc('published_at')->limit(300)->get(['id', 'title']);
        $groups[] = [
            'label' => 'مقالات',
            'options' => $articles->map(fn (Article $article) => ['value' => 'article:'.$article->id, 'label' => $article->title])->all(),
        ];

        return $groups;
    }
}

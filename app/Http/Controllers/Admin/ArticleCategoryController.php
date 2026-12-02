<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminActivityLog;
use App\Models\ArticleCategory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Blog categories and subcategories. Categories are what the public
 * `/blog/category/{slug}` pages and the article filter use.
 */
class ArticleCategoryController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', ArticleCategory::class);

        return view('admin.article-categories.index', [
            'categories' => ArticleCategory::query()
                ->with(['parent', 'children'])
                ->withCount('articles')
                ->orderBy('position')
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', ArticleCategory::class);

        $category = ArticleCategory::create($this->validated($request));

        AdminActivityLog::record('article_category.created', $category, ['name' => $category->name]);

        return back()->with('status', 'دسته‌بندی مجله ایجاد شد.');
    }

    public function update(Request $request, ArticleCategory $articleCategory): RedirectResponse
    {
        $this->authorize('update', $articleCategory);

        $validated = $this->validated($request, $articleCategory);

        if ($this->createsCycle($articleCategory, $validated['parent_id'] ?? null)) {
            return back()->withErrors(['parent_id' => 'دسته‌بندی نمی‌تواند زیرمجموعه خودش باشد.']);
        }

        $articleCategory->update($validated);

        AdminActivityLog::record('article_category.updated', $articleCategory, ['name' => $articleCategory->name]);

        return back()->with('status', 'دسته‌بندی به‌روزرسانی شد.');
    }

    public function destroy(ArticleCategory $articleCategory): RedirectResponse
    {
        $this->authorize('delete', $articleCategory);

        if ($articleCategory->articles()->exists()) {
            return back()->withErrors(['category' => 'این دسته‌بندی نوشته دارد و قابل حذف نیست.']);
        }

        if ($articleCategory->children()->exists()) {
            return back()->withErrors(['category' => 'ابتدا زیردسته‌ها را حذف یا جابه‌جا کنید.']);
        }

        $articleCategory->delete();

        AdminActivityLog::record('article_category.deleted', null, ['name' => $articleCategory->name]);

        return back()->with('status', 'دسته‌بندی حذف شد.');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?ArticleCategory $category = null): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['nullable', 'string', 'max:120', Rule::unique('article_categories', 'slug')->ignore($category?->id)],
            'parent_id' => ['nullable', 'integer', 'exists:article_categories,id'],
            'description' => ['nullable', 'string', 'max:2000'],
            'position' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ], [], [
            'name' => 'نام',
            'slug' => 'نشانی',
            'parent_id' => 'دسته والد',
        ]);

        $validated['slug'] = filled($validated['slug'] ?? null)
            ? $validated['slug']
            : ($category?->slug ?? ArticleCategory::makeSlug($validated['name']));
        $validated['position'] = (int) ($validated['position'] ?? 0);
        $validated['is_active'] = (bool) ($validated['is_active'] ?? true);

        if ($category !== null && (int) ($validated['parent_id'] ?? 0) === $category->id) {
            $validated['parent_id'] = null;
        }

        return $validated;
    }

    private function createsCycle(ArticleCategory $category, mixed $parentId): bool
    {
        if ($parentId === null) {
            return false;
        }

        $parent = ArticleCategory::query()->find((int) $parentId);

        if ($parent === null) {
            return false;
        }

        foreach ($parent->ancestors() as $ancestor) {
            if ($ancestor->id === $category->id) {
                return true;
            }
        }

        return $parent->id === $category->id;
    }
}

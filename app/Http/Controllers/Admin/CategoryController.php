<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminActivityLog;
use App\Models\Category;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', Category::class);

        return view('admin.categories.index', [
            'categories' => Category::query()
                ->with(['parent', 'children'])
                ->withCount('products')
                ->orderBy('position')
                ->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Category::class);

        $validated = $this->validated($request);

        $category = Category::create($validated);

        AdminActivityLog::record('category.created', $category, ['name' => $category->name]);

        return back()->with('status', 'دسته‌بندی ایجاد شد.');
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $this->authorize('update', $category);

        $validated = $this->validated($request, $category);

        $category->update($validated);

        AdminActivityLog::record('category.updated', $category, ['name' => $category->name]);

        return back()->with('status', 'دسته‌بندی به‌روزرسانی شد.');
    }

    public function destroy(Category $category): RedirectResponse
    {
        $this->authorize('delete', $category);

        // Refuse rather than orphan products or silently delete the tree.
        if ($category->products()->exists()) {
            return back()->withErrors(['category' => 'این دسته محصول دارد و قابل حذف نیست.']);
        }

        if ($category->children()->exists()) {
            return back()->withErrors(['category' => 'این دسته زیردسته دارد و قابل حذف نیست.']);
        }

        $category->delete();

        AdminActivityLog::record('category.deleted', $category, ['name' => $category->name]);

        return back()->with('status', 'دسته‌بندی حذف شد.');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?Category $category = null): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['nullable', 'string', 'max:120', Rule::unique('categories', 'slug')->ignore($category?->id)],
            'parent_id' => ['nullable', 'integer', 'exists:categories,id', Rule::notIn([$category?->id])],
            'description' => ['nullable', 'string', 'max:2000'],
            'buying_guide' => ['nullable', 'string', 'max:5000'],
            'characteristics' => ['nullable', 'string', 'max:3000'],
            'image' => ['nullable', 'string', 'max:500'],
            'position' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
            'is_featured' => ['nullable', 'boolean'],
            'meta_title' => ['nullable', 'string', 'max:190'],
            'meta_description' => ['nullable', 'string', 'max:500'],
        ]);

        $validated['slug'] = $validated['slug'] ?? str($validated['name'])->slug()->value();
        $validated['characteristics'] = collect(preg_split('/\r\n|\r|\n/', (string) ($validated['characteristics'] ?? '')))
            ->map(fn (string $line) => trim($line))
            ->filter()
            ->take(12)
            ->values()
            ->all();
        $validated['position'] = (int) ($validated['position'] ?? 0);
        $validated['is_active'] = (bool) ($validated['is_active'] ?? true);
        $validated['is_featured'] = (bool) ($validated['is_featured'] ?? false);

        return $validated;
    }
}

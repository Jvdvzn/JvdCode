<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminActivityLog;
use App\Models\Brand;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BrandController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', Brand::class);

        return view('admin.brands.index', [
            'brands' => Brand::query()->withCount('products')->orderBy('position')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Brand::class);

        $brand = Brand::create($this->validated($request));

        AdminActivityLog::record('brand.created', $brand, ['name' => $brand->name]);

        return back()->with('status', 'برند ایجاد شد.');
    }

    public function update(Request $request, Brand $brand): RedirectResponse
    {
        $this->authorize('update', $brand);

        $brand->update($this->validated($request, $brand));

        AdminActivityLog::record('brand.updated', $brand, ['name' => $brand->name]);

        return back()->with('status', 'برند به‌روزرسانی شد.');
    }

    public function destroy(Brand $brand): RedirectResponse
    {
        $this->authorize('delete', $brand);

        if ($brand->products()->exists()) {
            return back()->withErrors(['brand' => 'این برند محصول دارد و قابل حذف نیست.']);
        }

        $brand->delete();

        AdminActivityLog::record('brand.deleted', $brand, ['name' => $brand->name]);

        return back()->with('status', 'برند حذف شد.');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?Brand $brand = null): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['nullable', 'string', 'max:120', Rule::unique('brands', 'slug')->ignore($brand?->id)],
            'description' => ['nullable', 'string', 'max:2000'],
            'website' => ['nullable', 'url', 'max:255'],
            'position' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $validated['slug'] = $validated['slug'] ?? str($validated['name'])->slug()->value();
        $validated['position'] = (int) ($validated['position'] ?? 0);
        $validated['is_active'] = (bool) ($validated['is_active'] ?? true);

        return $validated;
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminActivityLog;
use App\Models\Collection;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CollectionController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', Collection::class);

        return view('admin.collections.index', [
            'collections' => Collection::query()->withCount('products')->orderBy('position')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Collection::class);

        $collection = Collection::create($this->validated($request));

        AdminActivityLog::record('collection.created', $collection, ['name' => $collection->name]);

        return back()->with('status', 'کالکشن ایجاد شد.');
    }

    public function update(Request $request, Collection $collection): RedirectResponse
    {
        $this->authorize('update', $collection);

        $collection->update($this->validated($request, $collection));

        AdminActivityLog::record('collection.updated', $collection, ['name' => $collection->name]);

        return back()->with('status', 'کالکشن به‌روزرسانی شد.');
    }

    public function destroy(Collection $collection): RedirectResponse
    {
        $this->authorize('delete', $collection);

        $collection->delete();

        AdminActivityLog::record('collection.deleted', $collection, ['name' => $collection->name]);

        return back()->with('status', 'کالکشن حذف شد.');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?Collection $collection = null): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['nullable', 'string', 'max:120', Rule::unique('collections', 'slug')->ignore($collection?->id)],
            'description' => ['nullable', 'string', 'max:2000'],
            'position' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $validated['slug'] = $validated['slug'] ?? str($validated['name'])->slug()->value();
        $validated['position'] = (int) ($validated['position'] ?? 0);
        $validated['is_active'] = (bool) ($validated['is_active'] ?? true);

        return $validated;
    }
}

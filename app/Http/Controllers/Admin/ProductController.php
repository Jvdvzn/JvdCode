<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Gender;
use App\Http\Controllers\Controller;
use App\Models\AdminActivityLog;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Collection;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Services\ProductImportService;
use App\Support\Persian;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProductController extends Controller
{
    private const IMAGE_RULES = ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'];

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Product::class);

        $query = Product::query()->with(['category', 'brand', 'primaryImage']);

        if ($request->filled('q')) {
            $term = Persian::normalize((string) $request->string('q'));
            $query->where(fn ($inner) => $inner
                ->where('search_text', 'like', '%'.$term.'%')
                ->orWhere('sku', 'like', '%'.$term.'%'));
        }

        if ($request->filled('status')) {
            match ((string) $request->string('status')) {
                'active' => $query->where('is_active', true),
                'inactive' => $query->where('is_active', false),
                'out_of_stock' => $query->whereColumn('stock', '<=', 0),
                'low_stock' => $query->whereColumn('stock', '<=', 'low_stock_threshold'),
                default => null,
            };
        }

        if ($request->filled('category')) {
            $query->where('category_id', $request->integer('category'));
        }

        return view('admin.products.index', [
            'products' => $query->latest()->paginate(20)->withQueryString(),
            'categories' => Category::query()->orderBy('name')->get(),
            'filters' => $request->only(['q', 'status', 'category']),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Product::class);

        return view('admin.products.form', [
            'product' => new Product(['gender' => Gender::Unisex, 'is_active' => true]),
            'categories' => $this->categoryOptions(),
            'brands' => Brand::query()->orderBy('name')->get(),
            'collections' => Collection::query()->orderBy('name')->get(),
            'genders' => Gender::options(),
        ]);
    }

    /** The CSV template the import screen hands out. */
    public function importTemplate(): StreamedResponse
    {
        $this->authorize('create', Product::class);

        $rows = [
            ProductImportService::COLUMNS,
            ['عینک طبی نمونه', 'AK-IMPORT-1', '2500000', '10', 'عینک طبی', '', 'unisex', 'فریم سبک', '1'],
        ];

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');

            // BOM so Excel opens the Persian text as UTF-8.
            fwrite($out, "\xEF\xBB\xBF");

            foreach ($rows as $row) {
                fputcsv($out, $row);
            }

            fclose($out);
        }, 'products-template.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function import(Request $request, ProductImportService $importer): RedirectResponse
    {
        $this->authorize('create', Product::class);

        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:4096'],
        ], [], ['file' => 'فایل']);

        $result = $importer->import($request->file('file'), $request->user());

        $status = $result['created'].' محصول افزوده شد.';

        if ($result['failed'] > 0) {
            return back()
                ->with('status', $status)
                ->withErrors(['import' => $result['errors']]);
        }

        return back()->with('status', $status);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Product::class);

        $validated = $this->validated($request);

        $product = DB::transaction(function () use ($validated, $request) {
            $product = Product::create($validated + [
                'slug' => $this->uniqueSlug($validated['slug'] ?? $validated['name'], null),
                'sku' => $validated['sku'],
                'published_at' => $validated['is_active'] ? now() : null,
            ]);

            $this->syncImages($request, $product);
            $this->syncVariants($request, $product);

            return $product;
        });

        AdminActivityLog::record('product.created', $product, ['name' => $product->name]);

        return redirect()->route('admin.products.edit', $product)
            ->with('status', 'محصول ایجاد شد.');
    }

    public function edit(Product $product): View
    {
        $this->authorize('update', $product);

        return view('admin.products.form', [
            'product' => $product->load(['images', 'variants']),
            'categories' => $this->categoryOptions(),
            'brands' => Brand::query()->orderBy('name')->get(),
            'collections' => Collection::query()->orderBy('name')->get(),
            'genders' => Gender::options(),
        ]);
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $this->authorize('update', $product);

        $validated = $this->validated($request, $product);

        DB::transaction(function () use ($request, $product, $validated) {
            $product->update($validated + [
                'slug' => $this->uniqueSlug($validated['slug'] ?? $validated['name'], $product->id),
                'published_at' => $validated['is_active']
                    ? ($product->published_at ?? now())
                    : $product->published_at,
            ]);

            $this->syncImages($request, $product);
            $this->syncVariants($request, $product);
        });

        AdminActivityLog::record('product.updated', $product, ['name' => $product->name]);

        return back()->with('status', 'محصول به‌روزرسانی شد.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        $this->authorize('delete', $product);

        // Soft delete keeps order history's foreign keys intact.
        $product->delete();

        AdminActivityLog::record('product.deleted', $product, ['name' => $product->name]);

        return redirect()->route('admin.products.index')->with('status', 'محصول حذف شد.');
    }

    public function toggle(Product $product): RedirectResponse
    {
        $this->authorize('update', $product);

        $product->update([
            'is_active' => ! $product->is_active,
            'published_at' => $product->published_at ?? now(),
        ]);

        AdminActivityLog::record('product.toggled', $product, ['is_active' => $product->is_active]);

        return back()->with('status', $product->is_active ? 'محصول فعال شد.' : 'محصول غیرفعال شد.');
    }

    /** Copy a product and its variants as a draft. */
    public function duplicate(Product $product): RedirectResponse
    {
        $this->authorize('create', Product::class);

        $copy = DB::transaction(function () use ($product) {
            $copy = $product->replicate(['slug', 'sku', 'search_text', 'sales_count', 'view_count', 'rating_avg', 'rating_count']);
            $copy->name = $product->name.' (کپی)';
            $copy->slug = $this->uniqueSlug($product->slug.'-copy', null);
            $copy->sku = $this->uniqueSku($product->sku.'-C');
            $copy->is_active = false;
            $copy->published_at = null;
            $copy->save();

            foreach ($product->variants as $variant) {
                $clone = $variant->replicate(['sku']);
                $clone->sku = $this->uniqueSku($variant->sku.'-C');
                $clone->product_id = $copy->id;
                $clone->save();
            }

            return $copy;
        });

        AdminActivityLog::record('product.duplicated', $copy, ['source' => $product->id]);

        return redirect()->route('admin.products.edit', $copy)->with('status', 'کپی محصول ساخته شد.');
    }

    /* ------------------------------------------------------------
       Validation & persistence helpers
       ------------------------------------------------------------ */

    /** @return array<string, mixed> */
    private function validated(Request $request, ?Product $product = null): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:190'],
            'slug' => ['nullable', 'string', 'max:190'],
            'sku' => ['required', 'string', 'max:60', Rule::unique('products', 'sku')->ignore($product?->id)],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'brand_id' => ['nullable', 'integer', 'exists:brands,id'],
            'collection_id' => ['nullable', 'integer', 'exists:collections,id'],
            'short_description' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:20000'],
            'price' => ['required', 'integer', 'min:0'],
            'compare_at_price' => ['nullable', 'integer', 'min:0', 'gt:price'],
            'gender' => ['required', Rule::enum(Gender::class)],
            'frame_shape' => ['nullable', 'string', 'max:40'],
            'frame_material' => ['nullable', 'string', 'max:60'],
            'lens_type' => ['nullable', 'string', 'max:60'],
            'stock' => ['required', 'integer', 'min:0'],
            'low_stock_threshold' => ['required', 'integer', 'min:0'],
            'meta_title' => ['nullable', 'string', 'max:190'],
            'meta_description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['nullable', 'boolean'],
            'is_featured' => ['nullable', 'boolean'],
            'is_new' => ['nullable', 'boolean'],
            'is_best_seller' => ['nullable', 'boolean'],
            'images.*' => self::IMAGE_RULES,
            'variants' => ['nullable', 'array'],
            'variants.*.id' => ['nullable', 'integer'],
            'variants.*.name' => ['nullable', 'string', 'max:120'],
            'variants.*.sku' => ['nullable', 'string', 'max:60'],
            'variants.*.price' => ['nullable', 'integer', 'min:0'],
            'variants.*.stock' => ['nullable', 'integer', 'min:0'],
            'variants.*.barcode' => ['nullable', 'string', 'max:60'],
        ]);

        foreach (['is_active', 'is_featured', 'is_new', 'is_best_seller'] as $flag) {
            $validated[$flag] = (bool) ($validated[$flag] ?? false);
        }

        unset($validated['images'], $validated['variants']);

        return $validated;
    }

    private function syncImages(Request $request, Product $product): void
    {
        foreach ($request->file('images', []) as $index => $file) {
            if ($file === null) {
                continue;
            }

            // Store outside the public root; the model exposes a URL helper.
            $path = $file->store('products', 'public');

            ProductImage::create([
                'product_id' => $product->id,
                'path' => $path,
                'alt' => $product->name,
                'position' => $product->images()->count(),
                'is_primary' => ! $product->images()->exists(),
            ]);
        }
    }

    private function syncVariants(Request $request, Product $product): void
    {
        $rows = $request->input('variants', []);

        if (! is_array($rows)) {
            return;
        }

        foreach ($rows as $position => $row) {
            $sku = trim((string) ($row['sku'] ?? ''));
            $name = trim((string) ($row['name'] ?? ''));

            if ($sku === '' || $name === '') {
                continue;
            }

            $variant = isset($row['id'])
                ? $product->variants()->whereKey((int) $row['id'])->first()
                : null;

            $payload = [
                'sku' => $sku,
                'name' => $name,
                'price' => filled($row['price'] ?? null) ? (int) $row['price'] : null,
                'stock' => (int) ($row['stock'] ?? 0),
                'barcode' => $row['barcode'] ?? null,
                'position' => $position,
                'is_active' => true,
            ];

            if ($variant !== null) {
                $variant->update($payload);
            } else {
                $product->variants()->create($payload);
            }
        }
    }

    /** @return array<int, string> */
    private function categoryOptions(): array
    {
        $options = [];

        foreach (Category::query()->roots()->orderBy('position')->get() as $root) {
            $options[$root->id] = $root->name;

            foreach ($root->children()->orderBy('position')->get() as $child) {
                $options[$child->id] = '— '.$child->name;
            }
        }

        return $options;
    }

    private function uniqueSlug(string $source, ?int $ignoreId): string
    {
        $base = Str::slug($source) ?: 'product';
        $slug = $base;
        $suffix = 1;

        while (Product::withTrashed()->where('slug', $slug)->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))->exists()) {
            $slug = $base.'-'.(++$suffix);
        }

        return $slug;
    }

    private function uniqueSku(string $source): string
    {
        $sku = $source;
        $suffix = 1;

        while (Product::withTrashed()->where('sku', $sku)->exists()
            || ProductVariant::query()->where('sku', $sku)->exists()) {
            $sku = $source.'-'.(++$suffix);
        }

        return $sku;
    }
}

@extends('layouts.admin')

@section('title', 'محصولات')
@section('heading', 'محصولات')

@section('actions')
    @can('create', \App\Models\Product::class)
        <a href="{{ route('admin.products.create') }}"
           class="inline-flex items-center gap-2 bg-ink px-4 py-2 text-xs text-ivory transition-opacity hover:opacity-90">
            <i data-lucide="plus" class="h-3.5 w-3.5"></i>
            محصول جدید
        </a>
    @endcan
@endsection

@section('content')

    @if (session('status'))
        <p class="mb-4 border border-line bg-success-wash px-4 py-3 text-xs text-success">{{ session('status') }}</p>
    @endif

    @if ($errors->has('import'))
        <div class="mb-4 border border-line bg-danger-wash px-4 py-3 text-xs text-danger">
            <p class="font-semibold">برخی سطرها افزوده نشدند:</p>
            <ul class="mt-2 list-disc space-y-1 ps-5">
                @foreach ($errors->get('import') as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Bulk import --}}
    @can('create', \App\Models\Product::class)
        <details class="mb-4 border border-line bg-paper">
            <summary class="cursor-pointer px-4 py-3 text-xs text-ink">ورود گروهی محصولات از فایل CSV</summary>

            <div class="border-t border-line p-4">
                <p class="text-xs leading-6 text-muted">
                    ستون‌ها: نام، کد کالا، قیمت (تومان)، موجودی، دسته‌بندی، برند، جنسیت، توضیح کوتاه، فعال.
                    دسته‌بندی باید از قبل ساخته شده باشد. حداکثر {{ \App\Services\ProductImportService::MAX_ROWS }} محصول در هر فایل.
                    <a href="{{ route('admin.products.import.template') }}" class="text-bronze hover:underline">دریافت فایل نمونه</a>
                </p>

                <form action="{{ route('admin.products.import') }}" method="POST" enctype="multipart/form-data"
                      class="mt-3 flex flex-wrap items-center gap-3">
                    @csrf

                    <input type="file" name="file" accept=".csv,text/csv" required
                           class="text-xs text-muted file:me-3 file:border file:border-line-strong file:bg-paper file:px-3 file:py-1.5 file:text-xs">

                    <button type="submit" class="bg-ink px-4 py-2 text-xs text-ivory transition-opacity hover:opacity-90">
                        بارگذاری
                    </button>

                    @error('file') <span class="text-xs text-danger">{{ $message }}</span> @enderror
                </form>
            </div>
        </details>
    @endcan

    {{-- Filters --}}
    <form method="GET" action="{{ route('admin.products.index') }}"
          class="flex flex-wrap items-end gap-3 border border-line bg-paper p-4">
        <div class="min-w-48 flex-1">
            <label for="q" class="block text-[0.6875rem] text-muted">جست‌وجو</label>
            <input id="q" type="search" name="q" value="{{ $filters['q'] ?? '' }}"
                   placeholder="نام یا کد کالا"
                   class="mt-1 w-full border border-line-strong bg-paper px-3 py-2 text-xs focus:border-ink focus:outline-none">
        </div>

        <div>
            <label for="status" class="block text-[0.6875rem] text-muted">وضعیت</label>
            <select id="status" name="status"
                    class="mt-1 border border-line-strong bg-paper px-3 py-2 text-xs focus:border-ink focus:outline-none">
                <option value="">همه</option>
                @foreach (['active' => 'فعال', 'inactive' => 'غیرفعال', 'out_of_stock' => 'ناموجود', 'low_stock' => 'موجودی کم'] as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="category" class="block text-[0.6875rem] text-muted">دسته</label>
            <select id="category" name="category"
                    class="mt-1 border border-line-strong bg-paper px-3 py-2 text-xs focus:border-ink focus:outline-none">
                <option value="">همه</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected((string) ($filters['category'] ?? '') === (string) $category->id)>
                        {{ $category->name }}
                    </option>
                @endforeach
            </select>
        </div>

        <button type="submit" class="bg-ink px-4 py-2 text-xs text-ivory transition-opacity hover:opacity-90">
            اعمال
        </button>

        @if (array_filter($filters ?? []))
            <a href="{{ route('admin.products.index') }}" class="px-3 py-2 text-xs text-muted hover:text-ink">پاک کردن</a>
        @endif
    </form>

    {{-- Table --}}
    <div class="mt-4 overflow-x-auto border border-line bg-paper">
        <table class="w-full text-xs">
            <thead class="border-b border-line text-muted">
                <tr>
                    <th class="px-4 py-3 text-start font-normal">محصول</th>
                    <th class="px-4 py-3 text-start font-normal">دسته</th>
                    <th class="px-4 py-3 text-start font-normal">قیمت</th>
                    <th class="px-4 py-3 text-start font-normal">موجودی</th>
                    <th class="px-4 py-3 text-start font-normal">وضعیت</th>
                    <th class="px-4 py-3 text-end font-normal">عملیات</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                @forelse ($products as $product)
                    <tr class="hover:bg-surface">
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-3">
                                <img src="{{ $product->thumbnailUrl() }}" alt=""
                                     class="h-10 w-8 shrink-0 bg-surface object-cover" loading="lazy">
                                <div class="min-w-0">
                                    <a href="{{ route('admin.products.edit', $product) }}"
                                       class="block max-w-64 truncate text-ink hover:text-bronze">{{ $product->name }}</a>
                                    <p class="num mt-0.5 text-[0.625rem] text-muted">{{ $product->sku }}</p>
                                </div>
                            </div>
                        </td>
                        <td class="px-4 py-3 text-muted">{{ $product->category?->name ?? '—' }}</td>
                        <td class="num px-4 py-3 text-ink">{{ \App\Support\Money::format($product->price) }}</td>
                        <td class="num px-4 py-3 {{ $product->stock <= 0 ? 'text-danger' : ($product->isLowStock() ? 'text-warning' : 'text-ink') }}">
                            {{ \App\Support\Persian::digits($product->stock) }}
                        </td>
                        <td class="px-4 py-3">
                            <span class="px-2 py-0.5 text-[0.625rem] {{ $product->is_active ? 'bg-success-wash text-success' : 'bg-ivory-deep text-muted' }}">
                                {{ $product->is_active ? 'فعال' : 'غیرفعال' }}
                            </span>
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex items-center justify-end gap-2">
                                <form action="{{ route('admin.products.toggle', $product) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="text-muted hover:text-ink" title="تغییر وضعیت">
                                        <i data-lucide="power" class="h-3.5 w-3.5"></i>
                                    </button>
                                </form>

                                <form action="{{ route('admin.products.duplicate', $product) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="text-muted hover:text-ink" title="کپی">
                                        <i data-lucide="copy" class="h-3.5 w-3.5"></i>
                                    </button>
                                </form>

                                <a href="{{ $product->path() }}" target="_blank" rel="noopener"
                                   class="text-muted hover:text-ink" title="مشاهده">
                                    <i data-lucide="external-link" class="h-3.5 w-3.5"></i>
                                </a>

                                @can('delete', $product)
                                    <form action="{{ route('admin.products.destroy', $product) }}" method="POST"
                                          onsubmit="return confirm('این محصول حذف شود؟')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-muted hover:text-danger" title="حذف">
                                            <i data-lucide="trash-2" class="h-3.5 w-3.5"></i>
                                        </button>
                                    </form>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-12 text-center text-muted">محصولی یافت نشد.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $products->links() }}</div>
@endsection

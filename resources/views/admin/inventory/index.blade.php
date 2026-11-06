@extends('layouts.admin')

@section('title', 'موجودی')
@section('heading', 'مدیریت موجودی')

@section('actions')
    <a href="{{ route('admin.inventory.movements') }}"
       class="border border-line-strong px-4 py-2 text-xs text-ink transition-colors hover:bg-surface">
        تاریخچه حرکات
    </a>
@endsection

@section('content')
    <form method="GET" action="{{ route('admin.inventory.index') }}"
          class="flex flex-wrap items-end gap-3 border border-line bg-paper p-4">
        <div class="min-w-48 flex-1">
            <label for="q" class="block text-[0.6875rem] text-muted">جست‌وجو</label>
            <input id="q" type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="نام یا کد کالا"
                   class="mt-1 w-full border border-line-strong bg-paper px-3 py-2 text-xs focus:border-ink focus:outline-none">
        </div>

        <label class="flex items-center gap-2 pb-2 text-xs text-muted">
            <input type="checkbox" name="low_only" value="1" @checked(request()->boolean('low_only'))
                   class="h-3.5 w-3.5 rounded-none border-line-strong text-ink focus:ring-0">
            فقط موجودی کم
        </label>

        <button type="submit" class="bg-ink px-4 py-2 text-xs text-ivory transition-opacity hover:opacity-90">
            اعمال
        </button>
    </form>

    <div class="mt-4 overflow-x-auto border border-line bg-paper">
        <table class="w-full text-xs">
            <thead class="border-b border-line text-muted">
                <tr>
                    <th class="px-4 py-3 text-start font-normal">محصول</th>
                    <th class="px-4 py-3 text-start font-normal">دسته</th>
                    <th class="px-4 py-3 text-start font-normal">موجودی</th>
                    <th class="px-4 py-3 text-start font-normal">آستانه</th>
                    <th class="px-4 py-3 text-start font-normal">تنوع‌ها</th>
                    <th class="px-4 py-3 text-end font-normal">تنظیم موجودی</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                @forelse ($products as $product)
                    <tr class="hover:bg-surface">
                        <td class="px-4 py-3">
                            <a href="{{ route('admin.products.edit', $product) }}"
                               class="block max-w-64 truncate text-ink hover:text-bronze">{{ $product->name }}</a>
                            <p class="num mt-0.5 text-[0.625rem] text-muted">{{ $product->sku }}</p>
                        </td>
                        <td class="px-4 py-3 text-muted">{{ $product->category?->name ?? '—' }}</td>
                        <td class="num px-4 py-3 font-medium {{ $product->stock <= 0 ? 'text-danger' : ($product->isLowStock() ? 'text-warning' : 'text-ink') }}">
                            {{ \App\Support\Persian::digits($product->stock) }}
                        </td>
                        <td class="num px-4 py-3 text-muted">{{ \App\Support\Persian::digits($product->low_stock_threshold) }}</td>
                        <td class="px-4 py-3 text-muted">
                            @if ($product->variants->isEmpty())
                                —
                            @else
                                <ul class="space-y-0.5">
                                    @foreach ($product->variants as $variant)
                                        <li class="num text-[0.625rem]">
                                            {{ $variant->name }}:
                                            <span class="{{ $variant->stock <= 0 ? 'text-danger' : 'text-ink' }}">
                                                {{ \App\Support\Persian::digits($variant->stock) }}
                                            </span>
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            @can('adjustStock', \App\Models\Product::class)
                                <form action="{{ route('admin.inventory.adjust') }}" method="POST"
                                      class="flex items-center justify-end gap-2">
                                    @csrf
                                    <input type="hidden" name="product_id" value="{{ $product->id }}">

                                    @if ($product->variants->isNotEmpty())
                                        <select name="variant_id"
                                                class="max-w-28 border border-line-strong bg-paper px-1.5 py-1 text-[0.625rem] focus:border-ink focus:outline-none">
                                            @foreach ($product->variants as $variant)
                                                <option value="{{ $variant->id }}">{{ $variant->name }}</option>
                                            @endforeach
                                        </select>
                                    @endif

                                    <input type="number" name="new_level" min="0" required dir="ltr"
                                           value="{{ $product->stock }}"
                                           class="num w-20 border border-line-strong bg-paper px-2 py-1 text-[0.6875rem] focus:border-ink focus:outline-none">

                                    <button type="submit" class="bg-ink px-2.5 py-1 text-[0.6875rem] text-ivory">
                                        ثبت
                                    </button>
                                </form>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-12 text-center text-muted">محصولی یافت نشد.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $products->links() }}</div>
@endsection

@extends('layouts.admin')

@section('title', 'حرکات موجودی')
@section('heading', 'تاریخچه حرکات موجودی')

@section('actions')
    <a href="{{ route('admin.inventory.index') }}"
       class="border border-line-strong px-4 py-2 text-xs text-ink transition-colors hover:bg-surface">
        مدیریت موجودی
    </a>
@endsection

@section('content')
    <form method="GET" action="{{ route('admin.inventory.movements') }}"
          class="flex flex-wrap items-end gap-3 border border-line bg-paper p-4">
        <div>
            <label for="product" class="block text-[0.6875rem] text-muted">محصول</label>
            <select id="product" name="product"
                    class="mt-1 border border-line-strong bg-paper px-3 py-2 text-xs focus:border-ink focus:outline-none">
                <option value="">همه</option>
                @foreach ($products as $product)
                    <option value="{{ $product->id }}" @selected((string) ($filters['product'] ?? '') === (string) $product->id)>
                        {{ $product->name }}
                    </option>
                @endforeach
            </select>
        </div>

        <button type="submit" class="bg-ink px-4 py-2 text-xs text-ivory transition-opacity hover:opacity-90">
            اعمال
        </button>

        @if (array_filter($filters ?? []))
            <a href="{{ route('admin.inventory.movements') }}" class="px-3 py-2 text-xs text-muted hover:text-ink">پاک کردن</a>
        @endif
    </form>

    <div class="mt-4 overflow-x-auto border border-line bg-paper">
        <table class="w-full text-xs">
            <thead class="border-b border-line text-muted">
                <tr>
                    <th class="px-4 py-3 text-start font-normal">تاریخ</th>
                    <th class="px-4 py-3 text-start font-normal">محصول</th>
                    <th class="px-4 py-3 text-start font-normal">تنوع</th>
                    <th class="px-4 py-3 text-start font-normal">نوع</th>
                    <th class="px-4 py-3 text-start font-normal">تغییر</th>
                    <th class="px-4 py-3 text-start font-normal">موجودی بعد</th>
                    <th class="px-4 py-3 text-start font-normal">کاربر</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                @forelse ($movements as $movement)
                    <tr class="hover:bg-surface">
                        <td class="num px-4 py-2.5 text-muted">
                            {{ \App\Support\Persian::digits($movement->created_at->format('Y/m/d H:i')) }}
                        </td>
                        <td class="px-4 py-2.5 text-ink">{{ $movement->product?->name ?? '—' }}</td>
                        <td class="px-4 py-2.5 text-muted">{{ $movement->variant?->name ?? '—' }}</td>
                        <td class="px-4 py-2.5 text-muted">{{ $movement->type->label() }}</td>
                        <td class="num px-4 py-2.5 {{ $movement->quantity_change > 0 ? 'text-success' : 'text-danger' }}">
                            {{ $movement->quantity_change > 0 ? '+' : '' }}{{ \App\Support\Persian::digits($movement->quantity_change) }}
                        </td>
                        <td class="num px-4 py-2.5 text-ink">{{ \App\Support\Persian::digits($movement->stock_after) }}</td>
                        <td class="px-4 py-2.5 text-muted">{{ $movement->user?->name ?? 'سیستم' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-12 text-center text-muted">حرکتی ثبت نشده است.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $movements->links() }}</div>
@endsection

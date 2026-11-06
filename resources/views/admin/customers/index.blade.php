@extends('layouts.admin')

@section('title', 'مشتریان')
@section('heading', 'مشتریان')

@section('content')
    <form method="GET" action="{{ route('admin.customers.index') }}"
          class="flex flex-wrap items-end gap-3 border border-line bg-paper p-4">
        <div class="min-w-48 flex-1">
            <label for="q" class="block text-[0.6875rem] text-muted">جست‌وجو</label>
            <input id="q" type="search" name="q" value="{{ $filters['q'] ?? '' }}"
                   placeholder="نام، ایمیل یا موبایل"
                   class="mt-1 w-full border border-line-strong bg-paper px-3 py-2 text-xs focus:border-ink focus:outline-none">
        </div>

        <div>
            <label for="state" class="block text-[0.6875rem] text-muted">وضعیت</label>
            <select id="state" name="state"
                    class="mt-1 border border-line-strong bg-paper px-3 py-2 text-xs focus:border-ink focus:outline-none">
                <option value="">همه</option>
                <option value="active" @selected(($filters['state'] ?? '') === 'active')>فعال</option>
                <option value="inactive" @selected(($filters['state'] ?? '') === 'inactive')>غیرفعال</option>
            </select>
        </div>

        <button type="submit" class="bg-ink px-4 py-2 text-xs text-ivory transition-opacity hover:opacity-90">
            اعمال
        </button>
    </form>

    <div class="mt-4 overflow-x-auto border border-line bg-paper">
        <table class="w-full text-xs">
            <thead class="border-b border-line text-muted">
                <tr>
                    <th class="px-4 py-3 text-start font-normal">مشتری</th>
                    <th class="px-4 py-3 text-start font-normal">موبایل</th>
                    <th class="px-4 py-3 text-start font-normal">سفارش‌ها</th>
                    <th class="px-4 py-3 text-start font-normal">خرید کل</th>
                    <th class="px-4 py-3 text-start font-normal">عضویت</th>
                    <th class="px-4 py-3 text-start font-normal">وضعیت</th>
                    <th class="px-4 py-3 text-end font-normal"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                @forelse ($customers as $customer)
                    <tr class="hover:bg-surface">
                        <td class="px-4 py-3">
                            <a href="{{ route('admin.customers.show', $customer) }}"
                               class="text-ink hover:text-bronze">{{ $customer->name }}</a>
                            <p class="num mt-0.5 text-[0.625rem] text-muted" dir="ltr">{{ $customer->email }}</p>
                        </td>
                        <td class="num px-4 py-3 text-muted">{{ $customer->phone ?? '—' }}</td>
                        <td class="num px-4 py-3 text-ink">{{ \App\Support\Persian::digits($customer->orders_count) }}</td>
                        <td class="num px-4 py-3 text-ink">
                            {{ \App\Support\Money::format((int) ($customer->lifetime_value ?? 0)) }}
                        </td>
                        <td class="num px-4 py-3 text-muted">
                            {{ \App\Support\Persian::digits($customer->created_at->format('Y/m/d')) }}
                        </td>
                        <td class="px-4 py-3">
                            <span class="px-2 py-0.5 text-[0.625rem] {{ $customer->is_active ? 'bg-success-wash text-success' : 'bg-ivory-deep text-muted' }}">
                                {{ $customer->is_active ? 'فعال' : 'غیرفعال' }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-end">
                            <a href="{{ route('admin.customers.show', $customer) }}" class="text-muted hover:text-ink">
                                <i data-lucide="chevron-left" class="h-4 w-4"></i>
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-12 text-center text-muted">مشتری‌ای یافت نشد.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $customers->links() }}</div>
@endsection

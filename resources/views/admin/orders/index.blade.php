@extends('layouts.admin')

@section('title', 'سفارش‌ها')
@section('heading', 'سفارش‌ها')
@section('subheading', 'مجموع: '.\App\Support\Money::withUnit($totals['sum']))

@section('content')
    <form method="GET" action="{{ route('admin.orders.index') }}"
          class="flex flex-wrap items-end gap-3 border border-line bg-paper p-4">
        <div class="min-w-44 flex-1">
            <label for="q" class="block text-[0.6875rem] text-muted">جست‌وجو</label>
            <input id="q" type="search" name="q" value="{{ $filters['q'] ?? '' }}"
                   placeholder="شماره سفارش، موبایل یا ایمیل"
                   class="mt-1 w-full border border-line-strong bg-paper px-3 py-2 text-xs focus:border-ink focus:outline-none">
        </div>

        <div>
            <label for="status" class="block text-[0.6875rem] text-muted">وضعیت</label>
            <select id="status" name="status"
                    class="mt-1 border border-line-strong bg-paper px-3 py-2 text-xs focus:border-ink focus:outline-none">
                <option value="">همه</option>
                @foreach ($statuses as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="from" class="block text-[0.6875rem] text-muted">از تاریخ</label>
            <input id="from" type="date" name="from" value="{{ $filters['from'] ?? '' }}" dir="ltr"
                   class="num mt-1 border border-line-strong bg-paper px-3 py-2 text-xs focus:border-ink focus:outline-none">
        </div>

        <div>
            <label for="to" class="block text-[0.6875rem] text-muted">تا تاریخ</label>
            <input id="to" type="date" name="to" value="{{ $filters['to'] ?? '' }}" dir="ltr"
                   class="num mt-1 border border-line-strong bg-paper px-3 py-2 text-xs focus:border-ink focus:outline-none">
        </div>

        <button type="submit" class="bg-ink px-4 py-2 text-xs text-ivory transition-opacity hover:opacity-90">
            اعمال
        </button>

        @if (array_filter($filters ?? []))
            <a href="{{ route('admin.orders.index') }}" class="px-3 py-2 text-xs text-muted hover:text-ink">پاک کردن</a>
        @endif
    </form>

    <div class="mt-4 overflow-x-auto border border-line bg-paper">
        <table class="w-full text-xs">
            <thead class="border-b border-line text-muted">
                <tr>
                    <th class="px-4 py-3 text-start font-normal">شماره</th>
                    <th class="px-4 py-3 text-start font-normal">مشتری</th>
                    <th class="px-4 py-3 text-start font-normal">تاریخ</th>
                    <th class="px-4 py-3 text-start font-normal">اقلام</th>
                    <th class="px-4 py-3 text-start font-normal">مبلغ</th>
                    <th class="px-4 py-3 text-start font-normal">پرداخت</th>
                    <th class="px-4 py-3 text-start font-normal">وضعیت</th>
                    <th class="px-4 py-3 text-end font-normal"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                @forelse ($orders as $order)
                    <tr class="hover:bg-surface">
                        <td class="px-4 py-3">
                            <a href="{{ route('admin.orders.show', $order) }}"
                               class="num text-ink hover:text-bronze">{{ $order->number }}</a>
                        </td>
                        <td class="px-4 py-3">
                            <p class="text-ink">{{ $order->user?->name ?? 'مهمان' }}</p>
                            <p class="num mt-0.5 text-[0.625rem] text-muted">{{ $order->phone }}</p>
                        </td>
                        <td class="num px-4 py-3 text-muted">
                            {{ \App\Support\Persian::digits($order->created_at->format('Y/m/d')) }}
                        </td>
                        <td class="num px-4 py-3 text-ink">{{ \App\Support\Persian::digits($order->items_count) }}</td>
                        <td class="num px-4 py-3 text-ink">{{ \App\Support\Money::format($order->grand_total) }}</td>
                        <td class="px-4 py-3">
                            <span class="px-2 py-0.5 text-[0.625rem] {{ $order->payment_status === \App\Enums\PaymentStatus::Paid ? 'bg-success-wash text-success' : 'bg-ivory-deep text-muted' }}">
                                {{ $order->payment_status->label() }}
                            </span>
                        </td>
                        <td class="px-4 py-3">
                            <span class="px-2 py-0.5 text-[0.625rem]
                                @class([
                                    'bg-success-wash text-success' => in_array($order->status->value, ['paid', 'delivered'], true),
                                    'bg-danger-wash text-danger' => in_array($order->status->value, ['cancelled', 'refunded'], true),
                                    'bg-info-wash text-info' => in_array($order->status->value, ['processing', 'shipped'], true),
                                    'bg-warning-wash text-warning' => in_array($order->status->value, ['pending', 'on_hold'], true),
                                ])">
                                {{ $order->status->label() }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-end">
                            <a href="{{ route('admin.orders.show', $order) }}" class="text-muted hover:text-ink">
                                <i data-lucide="chevron-left" class="h-4 w-4"></i>
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="px-4 py-12 text-center text-muted">سفارشی یافت نشد.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $orders->links() }}</div>
@endsection

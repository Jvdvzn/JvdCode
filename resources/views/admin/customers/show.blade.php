@extends('layouts.admin')

@section('title', $customer->name)
@section('heading', $customer->name)
@section('subheading', $customer->email)

@section('content')
    <a href="{{ route('admin.customers.index') }}" class="text-xs text-muted hover:text-ink">← بازگشت به مشتریان</a>

    <div class="mt-4 grid gap-4 xl:grid-cols-[1fr_20rem]">

        <div class="space-y-4">
            {{-- Stats --}}
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                @foreach ([
                    ['label' => 'سفارش‌ها', 'value' => \App\Support\Persian::digits($stats['orders'])],
                    ['label' => 'خرید موفق', 'value' => \App\Support\Money::compact($stats['lifetime'])],
                    ['label' => 'نظرات', 'value' => \App\Support\Persian::digits($stats['reviews'])],
                    ['label' => 'آخرین سفارش', 'value' => $stats['last_order'] ? \App\Support\Persian::digits(\Illuminate\Support\Carbon::parse($stats['last_order'])->format('Y/m/d')) : '—'],
                ] as $card)
                    <div class="border border-line bg-paper p-4">
                        <p class="text-[0.6875rem] text-muted">{{ $card['label'] }}</p>
                        <p class="num mt-1.5 text-lg font-semibold text-ink">{{ $card['value'] }}</p>
                    </div>
                @endforeach
            </div>

            {{-- Orders --}}
            <section class="border border-line bg-paper">
                <h2 class="border-b border-line px-5 py-4 text-sm font-semibold text-ink">سفارش‌ها</h2>

                <div class="overflow-x-auto">
                    <table class="w-full text-xs">
                        <thead class="border-b border-line text-muted">
                            <tr>
                                <th class="px-5 py-2.5 text-start font-normal">شماره</th>
                                <th class="px-5 py-2.5 text-start font-normal">تاریخ</th>
                                <th class="px-5 py-2.5 text-start font-normal">مبلغ</th>
                                <th class="px-5 py-2.5 text-start font-normal">وضعیت</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @forelse ($orders as $order)
                                <tr class="hover:bg-surface">
                                    <td class="px-5 py-2.5">
                                        <a href="{{ route('admin.orders.show', $order) }}"
                                           class="num text-ink hover:text-bronze">{{ $order->number }}</a>
                                    </td>
                                    <td class="num px-5 py-2.5 text-muted">
                                        {{ \App\Support\Persian::digits($order->created_at->format('Y/m/d')) }}
                                    </td>
                                    <td class="num px-5 py-2.5 text-ink">{{ \App\Support\Money::format($order->grand_total) }}</td>
                                    <td class="px-5 py-2.5 text-ink">{{ $order->status->label() }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="px-5 py-10 text-center text-muted">سفارشی ثبت نشده است.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </div>

        {{-- Sidebar --}}
        <aside class="space-y-4">
            <section class="border border-line bg-paper p-5">
                <h2 class="text-sm font-semibold text-ink">وضعیت حساب</h2>

                @can('update', $customer)
                    <form action="{{ route('admin.customers.update', $customer) }}" method="POST" class="mt-3">
                        @csrf
                        @method('PATCH')

                        <label class="flex cursor-pointer items-center gap-2 text-xs text-muted">
                            <input type="checkbox" name="is_active" value="1" @checked($customer->is_active)
                                   class="h-3.5 w-3.5 rounded-none border-line-strong text-ink focus:ring-0">
                            حساب فعال باشد
                        </label>

                        <button type="submit" class="mt-3 w-full bg-ink px-4 py-2 text-xs text-ivory transition-opacity hover:opacity-90">
                            ذخیره
                        </button>
                    </form>
                @endcan
            </section>

            <section class="border border-line bg-paper p-5">
                <h2 class="text-sm font-semibold text-ink">اطلاعات تماس</h2>

                <dl class="mt-3 space-y-2 text-xs">
                    <div class="flex justify-between gap-3">
                        <dt class="text-muted">موبایل</dt>
                        <dd class="num text-ink">{{ $customer->phone ?? '—' }}</dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="text-muted">عضویت</dt>
                        <dd class="num text-ink">{{ \App\Support\Persian::digits($customer->created_at->format('Y/m/d')) }}</dd>
                    </div>
                    @if ($customer->last_login_at)
                        <div class="flex justify-between gap-3">
                            <dt class="text-muted">آخرین ورود</dt>
                            <dd class="num text-ink">{{ \App\Support\Persian::digits($customer->last_login_at->format('Y/m/d')) }}</dd>
                        </div>
                    @endif
                </dl>
            </section>

            @if ($customer->addresses->isNotEmpty())
                <section class="border border-line bg-paper p-5">
                    <h2 class="text-sm font-semibold text-ink">آدرس‌ها</h2>

                    <ul class="mt-3 space-y-3">
                        @foreach ($customer->addresses as $address)
                            <li class="border-b border-line pb-3 text-xs last:border-0 last:pb-0">
                                <p class="text-ink">
                                    {{ $address->label ?: ($address->first_name.' '.$address->last_name) }}
                                    @if ($address->is_default)
                                        <span class="ms-1 bg-ivory-deep px-1.5 py-0.5 text-[0.625rem]">پیش‌فرض</span>
                                    @endif
                                </p>
                                <p class="mt-1 leading-6 text-muted">{{ $address->formatted() }}</p>
                                <p class="num mt-1 text-muted">{{ $address->phone }}</p>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif
        </aside>
    </div>
@endsection

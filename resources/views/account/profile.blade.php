@extends('layouts.account')

@section('title', 'اطلاعات حساب | '.config('app.name'))

@section('account')
    <h1 class="text-title font-semibold text-ink">اطلاعات حساب</h1>

    {{-- Stats --}}
    <div class="mt-6 grid grid-cols-3 gap-3">
        <div class="border border-line bg-paper p-4">
            <p class="num text-2xl font-semibold text-ink">{{ \App\Support\Persian::digits($stats['orders']) }}</p>
            <p class="mt-1 text-xs text-muted">سفارش</p>
        </div>
        <div class="border border-line bg-paper p-4">
            <p class="num text-2xl font-semibold text-ink">{{ \App\Support\Persian::digits($stats['wishlist']) }}</p>
            <p class="mt-1 text-xs text-muted">علاقه‌مندی</p>
        </div>
        <div class="border border-line bg-paper p-4">
            <p class="num text-2xl font-semibold text-ink">{{ \App\Support\Persian::digits($stats['reviews']) }}</p>
            <p class="mt-1 text-xs text-muted">نظر</p>
        </div>
    </div>

    {{-- Details --}}
    <form action="{{ route('account.profile.update') }}" method="POST" class="mt-8 border border-line bg-paper p-6">
        @csrf
        @method('PATCH')

        <h2 class="text-sm font-semibold text-ink">مشخصات</h2>

        <div class="mt-4 grid gap-4 sm:grid-cols-2">
            <div>
                <label for="name" class="block text-xs text-muted">نام و نام خانوادگی</label>
                <input id="name" type="text" name="name" required value="{{ old('name', $user->name) }}"
                       class="mt-1.5 w-full border border-line-strong bg-paper px-3 py-2.5 text-sm focus:border-ink focus:outline-none">
                @error('name') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="phone" class="block text-xs text-muted">شماره موبایل</label>
                <input id="phone" type="tel" name="phone" dir="ltr" value="{{ old('phone', $user->phone) }}"
                       class="num mt-1.5 w-full border border-line-strong bg-paper px-3 py-2.5 text-sm focus:border-ink focus:outline-none">
                @error('phone') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
            </div>

            <div class="sm:col-span-2">
                <label for="email" class="block text-xs text-muted">ایمیل</label>
                <input id="email" type="email" name="email" required dir="ltr" value="{{ old('email', $user->email) }}"
                       class="mt-1.5 w-full border border-line-strong bg-paper px-3 py-2.5 text-sm focus:border-ink focus:outline-none">
                @error('email') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
            </div>
        </div>

        <button type="submit"
                class="mt-5 bg-ink px-6 py-2.5 text-sm text-ivory transition-opacity hover:opacity-90">
            ذخیره تغییرات
        </button>
    </form>

    {{-- Password --}}
    <form action="{{ route('account.password.update') }}" method="POST" class="mt-6 border border-line bg-paper p-6">
        @csrf
        @method('PATCH')

        <h2 class="text-sm font-semibold text-ink">تغییر رمز عبور</h2>

        <div class="mt-4 grid gap-4 sm:grid-cols-3">
            <div>
                <label for="current_password" class="block text-xs text-muted">رمز فعلی</label>
                <input id="current_password" type="password" name="current_password" required dir="ltr"
                       autocomplete="current-password"
                       class="mt-1.5 w-full border border-line-strong bg-paper px-3 py-2.5 text-sm focus:border-ink focus:outline-none">
                @error('current_password') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="password" class="block text-xs text-muted">رمز جدید</label>
                <input id="password" type="password" name="password" required dir="ltr"
                       autocomplete="new-password"
                       class="mt-1.5 w-full border border-line-strong bg-paper px-3 py-2.5 text-sm focus:border-ink focus:outline-none">
                @error('password') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="password_confirmation" class="block text-xs text-muted">تکرار رمز جدید</label>
                <input id="password_confirmation" type="password" name="password_confirmation" required dir="ltr"
                       autocomplete="new-password"
                       class="mt-1.5 w-full border border-line-strong bg-paper px-3 py-2.5 text-sm focus:border-ink focus:outline-none">
            </div>
        </div>

        <button type="submit"
                class="mt-5 bg-ink px-6 py-2.5 text-sm text-ivory transition-opacity hover:opacity-90">
            تغییر رمز
        </button>
    </form>

    {{-- Recent orders --}}
    @if ($recentOrders->isNotEmpty())
        <section class="mt-6 border border-line bg-paper p-6">
            <div class="flex items-center justify-between">
                <h2 class="text-sm font-semibold text-ink">سفارش‌های اخیر</h2>
                <a href="{{ route('account.orders') }}" class="text-xs text-bronze hover:underline">همه</a>
            </div>

            <ul class="mt-4 divide-y divide-line">
                @foreach ($recentOrders as $order)
                    <li class="flex items-center justify-between gap-4 py-3">
                        <div>
                            <a href="{{ route('account.orders.show', $order) }}"
                               class="num text-sm text-ink hover:text-bronze">{{ $order->number }}</a>
                            <p class="num mt-0.5 text-[0.6875rem] text-muted">
                                {{ \App\Support\Persian::digits($order->created_at->format('Y/m/d')) }}
                            </p>
                        </div>
                        <span class="num text-sm text-ink">{{ \App\Support\Money::format($order->grand_total) }}</span>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
@endsection

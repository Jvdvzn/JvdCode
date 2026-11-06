@extends('layouts.auth')

@section('title', 'ثبت‌نام | '.config('app.name'))

@section('form')
    <h1 class="text-title font-semibold text-ink">ساخت حساب</h1>
    <p class="mt-2 text-sm text-muted">
        برای پیگیری سفارش‌ها و ذخیره آدرس‌ها ثبت‌نام کنید.
    </p>

    @if ($errors->any())
        <div class="mt-6 border border-danger/30 bg-danger-wash px-4 py-3 text-sm text-danger">
            @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <form action="{{ route('register.attempt') }}" method="POST" class="mt-8 space-y-4">
        @csrf

        <div>
            <label for="name" class="block text-xs text-muted">نام و نام خانوادگی</label>
            <input id="name" type="text" name="name" value="{{ old('name') }}" required autofocus
                   autocomplete="name"
                   class="mt-1.5 w-full border border-line-strong bg-paper px-3 py-2.5 text-sm focus:border-ink focus:outline-none">
        </div>

        <div>
            <label for="email" class="block text-xs text-muted">ایمیل</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required dir="ltr"
                   autocomplete="email"
                   class="mt-1.5 w-full border border-line-strong bg-paper px-3 py-2.5 text-sm focus:border-ink focus:outline-none">
        </div>

        <div>
            <label for="phone" class="block text-xs text-muted">شماره موبایل</label>
            <input id="phone" type="tel" name="phone" value="{{ old('phone') }}" required dir="ltr"
                   inputmode="numeric" placeholder="09xxxxxxxxx" autocomplete="tel"
                   class="num mt-1.5 w-full border border-line-strong bg-paper px-3 py-2.5 text-sm focus:border-ink focus:outline-none">
        </div>

        <div>
            <label for="password" class="block text-xs text-muted">رمز عبور</label>
            <input id="password" type="password" name="password" required dir="ltr"
                   autocomplete="new-password"
                   class="mt-1.5 w-full border border-line-strong bg-paper px-3 py-2.5 text-sm focus:border-ink focus:outline-none">
            <p class="mt-1.5 text-[0.6875rem] text-muted-light">حداقل ۸ کاراکتر.</p>
        </div>

        <div>
            <label for="password_confirmation" class="block text-xs text-muted">تکرار رمز عبور</label>
            <input id="password_confirmation" type="password" name="password_confirmation" required dir="ltr"
                   autocomplete="new-password"
                   class="mt-1.5 w-full border border-line-strong bg-paper px-3 py-2.5 text-sm focus:border-ink focus:outline-none">
        </div>

        <button type="submit"
                class="w-full bg-ink px-6 py-3 text-sm font-medium text-ivory transition-opacity hover:opacity-90">
            ثبت‌نام
        </button>
    </form>

    <p class="mt-6 text-center text-xs text-muted">
        حساب دارید؟
        <a href="{{ route('login') }}" class="text-bronze hover:underline">وارد شوید</a>
    </p>
@endsection

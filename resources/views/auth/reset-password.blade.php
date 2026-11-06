@extends('layouts.auth')

@section('title', 'تنظیم رمز جدید | '.config('app.name'))

@section('form')
    <h1 class="text-title font-semibold text-ink">تنظیم رمز عبور جدید</h1>

    @if ($errors->any())
        <div class="mt-6 border border-danger/30 bg-danger-wash px-4 py-3 text-sm text-danger">
            @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <form action="{{ route('password.store') }}" method="POST" class="mt-8 space-y-4">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <div>
            <label for="email" class="block text-xs text-muted">ایمیل</label>
            <input id="email" type="email" name="email" value="{{ old('email', $email) }}" required dir="ltr"
                   autocomplete="email"
                   class="mt-1.5 w-full border border-line-strong bg-paper px-3 py-2.5 text-sm focus:border-ink focus:outline-none">
        </div>

        <div>
            <label for="password" class="block text-xs text-muted">رمز عبور جدید</label>
            <input id="password" type="password" name="password" required dir="ltr"
                   autocomplete="new-password"
                   class="mt-1.5 w-full border border-line-strong bg-paper px-3 py-2.5 text-sm focus:border-ink focus:outline-none">
        </div>

        <div>
            <label for="password_confirmation" class="block text-xs text-muted">تکرار رمز عبور</label>
            <input id="password_confirmation" type="password" name="password_confirmation" required dir="ltr"
                   autocomplete="new-password"
                   class="mt-1.5 w-full border border-line-strong bg-paper px-3 py-2.5 text-sm focus:border-ink focus:outline-none">
        </div>

        <button type="submit"
                class="w-full bg-ink px-6 py-3 text-sm font-medium text-ivory transition-opacity hover:opacity-90">
            تغییر رمز عبور
        </button>
    </form>
@endsection

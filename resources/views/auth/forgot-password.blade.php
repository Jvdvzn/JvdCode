@extends('layouts.auth')

@section('title', 'بازیابی رمز عبور | '.config('app.name'))

@section('form')
    <h1 class="text-title font-semibold text-ink">بازیابی رمز عبور</h1>
    <p class="mt-2 text-sm text-muted">
        ایمیل حساب خود را وارد کنید تا لینک بازیابی ارسال شود.
    </p>

    @if (session('status'))
        <div class="mt-6 border border-success/30 bg-success-wash px-4 py-3 text-sm text-success">
            {{ session('status') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="mt-6 border border-danger/30 bg-danger-wash px-4 py-3 text-sm text-danger">
            @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <form action="{{ route('password.email') }}" method="POST" class="mt-8 space-y-4">
        @csrf

        <div>
            <label for="email" class="block text-xs text-muted">ایمیل</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus dir="ltr"
                   autocomplete="email"
                   class="mt-1.5 w-full border border-line-strong bg-paper px-3 py-2.5 text-sm focus:border-ink focus:outline-none">
        </div>

        <button type="submit"
                class="w-full bg-ink px-6 py-3 text-sm font-medium text-ivory transition-opacity hover:opacity-90">
            ارسال لینک
        </button>
    </form>

    <p class="mt-6 text-center text-xs text-muted">
        <a href="{{ route('login') }}" class="text-bronze hover:underline">بازگشت به ورود</a>
    </p>
@endsection

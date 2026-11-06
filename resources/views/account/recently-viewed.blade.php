@extends('layouts.account')

@section('title', 'بازدیدهای اخیر | '.config('app.name'))

@section('account')
    <h1 class="text-title font-semibold text-ink">بازدیدهای اخیر</h1>

    @if ($products->isEmpty())
        <div class="mt-8 border border-line bg-paper py-16 text-center">
            <i data-lucide="history" class="mx-auto h-9 w-9 text-line-strong"></i>
            <p class="mt-4 text-sm text-muted">هنوز محصولی مشاهده نکرده‌اید.</p>
            <a href="{{ route('catalog.index') }}" class="mt-5 inline-block bg-ink px-6 py-2.5 text-sm text-ivory">
                مشاهده محصولات
            </a>
        </div>
    @else
        <div class="mt-8 grid grid-cols-2 gap-x-5 gap-y-10 md:grid-cols-3">
            @foreach ($products as $product)
                <x-product-card :product="$product" />
            @endforeach
        </div>
    @endif
@endsection

@extends('layouts.app')

@section('title', 'علاقه‌مندی‌ها | '.config('app.name'))

@section('content')
    <div class="container-shop py-12">
        <h1 class="text-headline font-semibold text-ink">علاقه‌مندی‌ها</h1>

        @if ($items->isEmpty())
            <div class="mt-16 border border-line bg-paper py-20 text-center">
                <i data-lucide="heart" class="mx-auto h-10 w-10 text-line-strong"></i>
                <p class="mt-4 text-sm text-muted">هنوز محصولی به علاقه‌مندی‌ها اضافه نکرده‌اید.</p>
                <a href="{{ route('catalog.index') }}"
                   class="mt-6 inline-block bg-ink px-7 py-3 text-sm text-ivory transition-opacity hover:opacity-90">
                    مشاهده محصولات
                </a>
            </div>
        @else
            <div class="mt-10 grid grid-cols-2 gap-x-5 gap-y-10 md:grid-cols-3 lg:grid-cols-4">
                @foreach ($items as $item)
                    @if ($item->product)
                        <div class="relative">
                            <x-product-card :product="$item->product" />

                            <form action="{{ route('wishlist.toggle', $item->product) }}" method="POST"
                                  class="absolute top-3 end-3">
                                @csrf
                                <button type="submit"
                                        class="flex h-8 w-8 items-center justify-center bg-paper/90 text-danger transition-colors hover:bg-paper"
                                        aria-label="حذف از علاقه‌مندی‌ها">
                                    <i data-lucide="x" class="h-4 w-4"></i>
                                </button>
                            </form>
                        </div>
                    @endif
                @endforeach
            </div>

            <div class="mt-12">{{ $items->links() }}</div>
        @endif
    </div>
@endsection

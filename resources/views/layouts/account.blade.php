@extends('layouts.app')

@php
    $accountNav = [
        ['route' => 'account.profile', 'label' => 'اطلاعات حساب', 'icon' => 'user'],
        ['route' => 'account.orders', 'label' => 'سفارش‌های من', 'icon' => 'package'],
        ['route' => 'account.addresses', 'label' => 'آدرس‌ها', 'icon' => 'map-pin'],
        ['route' => 'account.reviews', 'label' => 'نظرات من', 'icon' => 'message-square'],
        ['route' => 'account.recently-viewed', 'label' => 'بازدیدهای اخیر', 'icon' => 'history'],
        ['route' => 'wishlist.index', 'label' => 'علاقه‌مندی‌ها', 'icon' => 'heart'],
    ];
@endphp

@section('content')
    <div class="container-shop py-12">
        <div class="grid gap-10 lg:grid-cols-[15rem_1fr]">

            <aside>
                <div class="border border-line bg-paper p-5">
                    <div class="flex items-center gap-3">
                        <span class="flex h-11 w-11 items-center justify-center bg-ivory-deep text-sm font-semibold text-ink">
                            {{ auth()->user()->initials() }}
                        </span>
                        <div class="min-w-0">
                            <p class="truncate text-sm font-medium text-ink">{{ auth()->user()->name }}</p>
                            <p class="num truncate text-[0.6875rem] text-muted">{{ auth()->user()->email }}</p>
                        </div>
                    </div>
                </div>

                <nav class="mt-4 border border-line bg-paper" aria-label="حساب کاربری">
                    {{-- A scrollable chip row on phones: a stacked sidebar would
                         push the page content a full screen down. --}}
                    <ul class="flex gap-1 overflow-x-auto p-2 lg:block lg:divide-y lg:divide-line lg:p-0">
                        @foreach ($accountNav as $item)
                            <li class="shrink-0 lg:shrink">
                                <a href="{{ route($item['route']) }}"
                                   class="flex min-h-11 items-center gap-2 whitespace-nowrap px-3 py-2.5 text-sm transition-colors lg:gap-3 lg:px-5 lg:py-3
                                          @if (request()->routeIs($item['route']))
                                              bg-ivory-deep font-medium text-ink
                                          @else
                                              text-muted hover:bg-surface hover:text-ink
                                          @endif">
                                    <i data-lucide="{{ $item['icon'] }}" class="h-4 w-4 shrink-0"></i>
                                    {{ $item['label'] }}
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </nav>

                <form action="{{ route('logout') }}" method="POST" class="mt-4">
                    @csrf
                    <button type="submit"
                            class="flex w-full items-center gap-3 border border-line bg-paper px-5 py-3 text-sm text-muted transition-colors hover:bg-surface hover:text-danger">
                        <i data-lucide="log-out" class="h-4 w-4"></i>
                        خروج از حساب
                    </button>
                </form>
            </aside>

            <div>
                @yield('account')
            </div>
        </div>
    </div>
@endsection

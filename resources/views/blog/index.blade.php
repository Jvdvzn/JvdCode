@extends('layouts.app')

@section('content')
    <div class="border-b border-line bg-surface">
        <div class="container-shop py-10 md:py-14">
            <nav aria-label="مسیر" class="text-[0.6875rem] text-muted">
                <ol class="flex flex-wrap items-center gap-2">
                    <li><a href="{{ route('home') }}" class="hover:text-ink">خانه</a></li>
                    <li aria-hidden="true">/</li>
                    <li><a href="{{ route('blog.index') }}" class="hover:text-ink">مجله</a></li>
                    @if ($activeCategory !== null)
                        <li aria-hidden="true">/</li>
                        <li class="text-ink">{{ $activeCategory->name }}</li>
                    @endif
                    @if ($activeTag !== null)
                        <li aria-hidden="true">/</li>
                        <li class="text-ink">{{ $activeTag->name }}</li>
                    @endif
                </ol>
            </nav>

            <p class="eyebrow mt-6">مجله</p>
            <h1 class="mt-3 text-headline font-semibold text-ink">{{ $heading }}</h1>
            <p class="mt-3 max-w-2xl text-sm leading-7 text-muted">{{ $intro }}</p>

            @if ($term !== '')
                <p class="mt-4 text-sm text-muted">
                    نتیجه جست‌وجو برای «<span class="text-ink">{{ $term }}</span>»
                    · <a href="{{ route('blog.index') }}" class="text-bronze link-underline hover:link-underline-active">حذف جست‌وجو</a>
                </p>
            @endif
        </div>
    </div>

    <div class="container-shop py-10">
        <div class="grid gap-10 lg:grid-cols-[1fr_18rem]">
            <div>
                @if (($categories ?? collect())->isNotEmpty())
                    <div class="mb-8 flex flex-wrap gap-2" aria-label="دسته‌بندی‌های مجله">
                        <a href="{{ route('blog.index') }}"
                           class="border px-3 py-1.5 text-xs transition-colors {{ $activeCategory === null ? 'border-ink bg-ink text-ivory' : 'border-line-strong text-muted hover:border-ink hover:text-ink' }}">
                            همه
                        </a>
                        @foreach ($categories as $category)
                            <a href="{{ route('blog.category', $category) }}"
                               class="border px-3 py-1.5 text-xs transition-colors {{ ($activeCategory->id ?? null) === $category->id ? 'border-ink bg-ink text-ivory' : 'border-line-strong text-muted hover:border-ink hover:text-ink' }}">
                                {{ $category->name }}
                            </a>
                        @endforeach
                    </div>
                @endif

                @if ($articles->isEmpty())
                    <div class="border border-line bg-paper py-24 text-center">
                        <i data-lucide="search-x" class="mx-auto h-9 w-9 text-line-strong"></i>
                        <p class="mt-4 text-sm text-muted">مقاله‌ای با این مشخصات پیدا نشد.</p>
                        <a href="{{ route('blog.index') }}" class="mt-4 inline-block text-sm text-bronze link-underline hover:link-underline-active">
                            مشاهده همه مقالات
                        </a>
                    </div>
                @else
                    <div class="grid gap-6 sm:grid-cols-2">
                        @foreach ($articles as $article)
                            <x-blog.card :article="$article" />
                        @endforeach
                    </div>

                    <div class="mt-12">
                        {{ $articles->links() }}
                    </div>
                @endif
            </div>

            <aside class="lg:sticky lg:top-28 lg:self-start" aria-label="ستون کنار مجله">
                @include('blog.partials.sidebar')
            </aside>
        </div>
    </div>
@endsection

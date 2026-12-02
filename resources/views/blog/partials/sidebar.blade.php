@php
    $sidebarArticles = $popular ?? collect();
    $latestArticles = $latest ?? collect();
@endphp

<div class="space-y-8">
    {{-- Search --}}
    <div class="border border-line bg-paper p-5">
        <h2 class="text-sm font-semibold text-ink">جست‌وجو در مجله</h2>
        <form method="GET" action="{{ route('blog.index') }}" class="mt-3 flex">
            <label for="blog-q" class="sr-only">عبارت جست‌وجو</label>
            <input id="blog-q" type="search" name="q" value="{{ $term ?? '' }}" placeholder="مثلاً انتخاب فریم"
                   class="h-9 min-w-0 flex-1 border border-line-strong bg-paper px-3 text-xs focus:border-ink focus:outline-none">
            <button type="submit" class="h-9 shrink-0 bg-ink px-3 text-[0.6875rem] text-ivory">جست‌وجو</button>
        </form>
    </div>

    {{-- Categories --}}
    @if (($categories ?? collect())->isNotEmpty())
        <div class="border border-line bg-paper p-5">
            <h2 class="text-sm font-semibold text-ink">دسته‌بندی‌ها</h2>
            <ul class="mt-3 space-y-2">
                @foreach ($categories as $category)
                    <li>
                        <a href="{{ route('blog.category', $category) }}"
                           class="flex items-center justify-between text-sm {{ ($activeCategory->id ?? null) === $category->id ? 'font-medium text-ink' : 'text-muted hover:text-ink' }}">
                            <span>{{ $category->name }}</span>
                            <span class="num text-[0.625rem] text-muted-light">{{ \App\Support\Persian::digits($category->articles_count) }}</span>
                        </a>

                        @if ($category->children->isNotEmpty())
                            <ul class="mt-1.5 space-y-1.5 border-s border-line ps-3">
                                @foreach ($category->children as $child)
                                    <li>
                                        <a href="{{ route('blog.category', $child) }}"
                                           class="text-[0.8125rem] {{ ($activeCategory->id ?? null) === $child->id ? 'font-medium text-ink' : 'text-muted hover:text-ink' }}">
                                            {{ $child->name }}
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Popular --}}
    @if ($sidebarArticles->isNotEmpty())
        <div class="border border-line bg-paper p-5">
            <h2 class="text-sm font-semibold text-ink">پرخواننده‌ترین‌ها</h2>
            <ol class="mt-3 space-y-3">
                @foreach ($sidebarArticles as $index => $item)
                    <li class="flex gap-3">
                        <span class="num mt-0.5 text-[0.625rem] text-muted-light">{{ \App\Support\Persian::digits($index + 1) }}</span>
                        <a href="{{ route('blog.show', $item) }}" class="text-[0.8125rem] leading-6 text-ink hover:text-bronze">
                            {{ $item->title }}
                        </a>
                    </li>
                @endforeach
            </ol>
        </div>
    @endif

    {{-- Latest --}}
    @if ($latestArticles->isNotEmpty())
        <div class="border border-line bg-paper p-5">
            <h2 class="text-sm font-semibold text-ink">تازه‌ترین‌ها</h2>
            <ul class="mt-3 space-y-3">
                @foreach ($latestArticles as $item)
                    <li>
                        <a href="{{ route('blog.show', $item) }}" class="text-[0.8125rem] leading-6 text-ink hover:text-bronze">
                            {{ $item->title }}
                        </a>
                        @if ($item->published_at !== null)
                            <p class="num mt-0.5 text-[0.625rem] text-muted-light">{{ \App\Support\Persian::digits($item->published_at->format('Y/m/d')) }}</p>
                        @endif
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Tags --}}
    @if (($tags ?? collect())->isNotEmpty())
        <div class="border border-line bg-paper p-5">
            <h2 class="text-sm font-semibold text-ink">برچسب‌ها</h2>
            <div class="mt-3 flex flex-wrap gap-2">
                @foreach ($tags as $tag)
                    <a href="{{ route('blog.tag', $tag) }}"
                       class="border px-2.5 py-1 text-[0.6875rem] transition-colors {{ ($activeTag->id ?? null) === $tag->id ? 'border-ink bg-ink text-ivory' : 'border-line-strong text-muted hover:border-ink hover:text-ink' }}">
                        {{ $tag->name }}
                    </a>
                @endforeach
            </div>
        </div>
    @endif
</div>

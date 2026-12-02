@props(['article', 'compact' => false])

@php
    $image = \App\Support\Media::url($article->featured_image);
@endphp

<article class="group flex flex-col border border-line bg-paper">
    <a href="{{ route('blog.show', $article) }}" class="relative block overflow-hidden bg-surface {{ $compact ? 'aspect-[16/10]' : 'aspect-[16/9]' }}">
        @if ($image !== null)
            <img src="{{ $image }}" alt="{{ $article->title }}"
                 loading="lazy" decoding="async"
                 class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-[1.03]">
        @else
            <span class="flex h-full w-full items-center justify-center bg-ivory-deep">
                <span class="wordmark text-lg text-muted-light">{{ \App\Support\StoreContact::name() }}</span>
            </span>
        @endif
    </a>

    <div class="flex flex-1 flex-col p-5">
        @if ($article->category !== null)
            <a href="{{ route('blog.category', $article->category) }}"
               class="eyebrow text-bronze hover:underline">{{ $article->category->name }}</a>
        @endif

        <h2 class="mt-2 text-base font-semibold leading-7 text-ink">
            <a href="{{ route('blog.show', $article) }}" class="hover:text-bronze">{{ $article->title }}</a>
        </h2>

        @if (! $compact && filled($article->excerpt))
            <p class="mt-2 line-clamp-3 text-sm leading-7 text-muted">{{ $article->excerpt }}</p>
        @endif

        <div class="mt-auto flex flex-wrap items-center gap-x-3 gap-y-1 pt-4 text-[0.6875rem] text-muted-light">
            @if ($article->published_at !== null)
                <span class="num">{{ \App\Support\Persian::digits($article->published_at->format('Y/m/d')) }}</span>
            @endif
            <span aria-hidden="true">·</span>
            <span class="num">{{ \App\Support\Persian::digits($article->readingMinutes()) }} دقیقه مطالعه</span>
        </div>
    </div>
</article>

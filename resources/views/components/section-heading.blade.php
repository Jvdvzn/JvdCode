@props(['eyebrow' => null, 'title', 'subtitle' => null, 'link' => null, 'linkLabel' => 'مشاهده همه'])

<div class="flex flex-wrap items-end justify-between gap-4">
    <div>
        @if ($eyebrow)
            <p class="eyebrow">{{ $eyebrow }}</p>
        @endif

        <h2 class="mt-2 text-title font-semibold text-ink md:text-headline">{{ $title }}</h2>

        @if ($subtitle)
            <p class="mt-2 max-w-xl text-sm leading-relaxed text-muted">{{ $subtitle }}</p>
        @endif
    </div>

    @if ($link)
        <a href="{{ $link }}"
           class="inline-flex items-center gap-2 text-sm text-ink link-underline hover:text-bronze hover:link-underline-active">
            {{ $linkLabel }}
            <i data-lucide="arrow-left" class="h-4 w-4"></i>
        </a>
    @endif
</div>

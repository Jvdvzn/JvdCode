@php $image = \App\Support\Media::url($article->featured_image); @endphp

{{-- Feature layout: oversized hero image, narrow measure, lead paragraph. --}}
@if ($image !== null)
    <figure class="mt-8">
        <img src="{{ $image }}" alt="{{ $article->title }}" loading="eager" decoding="async"
             class="aspect-[21/9] w-full border border-line bg-surface object-cover">
    </figure>
@endif

<div class="mx-auto mt-10 max-w-2xl">
    @if (filled($article->body))
        <div class="text-[0.9375rem] leading-9 text-ink-mute
                    [&_a]:text-bronze [&_a]:underline
                    [&_blockquote]:my-8 [&_blockquote]:border-s-2 [&_blockquote]:border-bronze [&_blockquote]:ps-5 [&_blockquote]:text-lg
                    [&_h2]:mt-10 [&_h2]:text-title [&_h2]:font-semibold [&_h2]:text-ink
                    [&_h3]:mt-8 [&_h3]:text-base [&_h3]:font-semibold [&_h3]:text-ink
                    [&_img]:mt-6 [&_img]:w-full [&_img]:border [&_img]:border-line
                    [&_li]:mt-2 [&_ol]:mt-4 [&_ol]:list-decimal [&_ol]:ps-6
                    [&_p]:mt-5 [&_strong]:text-ink [&_ul]:mt-4 [&_ul]:list-disc [&_ul]:ps-6">
            {!! $article->body !!}
        </div>
    @endif

    <x-article-blocks :blocks="$article->sections ?? []" />
</div>

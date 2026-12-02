@php $image = \App\Support\Media::url($article->featured_image); @endphp

@if ($image !== null)
    <figure class="mt-8 max-w-3xl">
        <img src="{{ $image }}" alt="{{ $article->title }}" loading="eager" decoding="async"
             class="w-full border border-line bg-surface object-cover">
    </figure>
@endif

@if (filled($article->body))
    <div class="mt-8 max-w-3xl text-sm leading-8 text-ink-mute
                [&_a]:text-bronze [&_a]:underline
                [&_blockquote]:border-s-2 [&_blockquote]:border-ink [&_blockquote]:ps-5 [&_blockquote]:text-base [&_blockquote]:leading-8
                [&_h2]:mt-10 [&_h2]:text-title [&_h2]:font-semibold [&_h2]:text-ink
                [&_h3]:mt-8 [&_h3]:text-base [&_h3]:font-semibold [&_h3]:text-ink
                [&_img]:mt-6 [&_img]:w-full [&_img]:border [&_img]:border-line
                [&_li]:mt-2 [&_ol]:mt-4 [&_ol]:list-decimal [&_ol]:ps-6
                [&_p]:mt-4 [&_strong]:text-ink [&_ul]:mt-4 [&_ul]:list-disc [&_ul]:ps-6">
        {!! $article->body !!}
    </div>
@endif

<x-article-blocks :blocks="$article->sections ?? []" />

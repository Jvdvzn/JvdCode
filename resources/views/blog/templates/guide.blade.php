@php $image = \App\Support\Media::url($article->featured_image); @endphp

{{-- Guide layout: wide measure, ruled section headings, room for tables. --}}
@if ($image !== null)
    <figure class="mt-8 max-w-4xl">
        <img src="{{ $image }}" alt="{{ $article->title }}" loading="eager" decoding="async"
             class="aspect-[16/7] w-full border border-line bg-surface object-cover">
    </figure>
@endif

@if (filled($article->body))
    <div class="mt-10 max-w-4xl text-sm leading-8 text-ink-mute
                [&_a]:text-bronze [&_a]:underline
                [&_h2]:mt-12 [&_h2]:border-b [&_h2]:border-line [&_h2]:pb-2 [&_h2]:text-title [&_h2]:font-semibold [&_h2]:text-ink
                [&_h3]:mt-8 [&_h3]:text-base [&_h3]:font-semibold [&_h3]:text-ink
                [&_img]:mt-6 [&_img]:w-full [&_img]:border [&_img]:border-line
                [&_li]:mt-2 [&_ol]:mt-4 [&_ol]:list-decimal [&_ol]:ps-6
                [&_p]:mt-4 [&_strong]:text-ink [&_ul]:mt-4 [&_ul]:list-disc [&_ul]:ps-6
                [&_table]:mt-6 [&_table]:w-full [&_td]:border [&_td]:border-line [&_td]:px-3 [&_td]:py-2 [&_th]:border [&_th]:border-line [&_th]:px-3 [&_th]:py-2">
        {!! $article->body !!}
    </div>
@endif

<div class="max-w-4xl">
    <x-article-blocks :blocks="$article->sections ?? []" />
</div>

@props(['blocks' => []])

@php
    $blocks = is_array($blocks) ? $blocks : [];
@endphp

@foreach ($blocks as $block)
    @php
        $type = is_array($block) ? ($block['type'] ?? null) : null;
    @endphp

    @switch($type)
        @case('text')
            <section class="mt-10">
                @if (! empty($block['title']))
                    <h2 class="text-title font-semibold text-ink">{{ $block['title'] }}</h2>
                @endif
                @if (! empty($block['content']))
                    <div class="mt-3 space-y-4 text-sm leading-8 text-ink-mute">{!! nl2br(e($block['content'])) !!}</div>
                @endif
            </section>
            @break

        @case('image')
            @if (! empty($block['url']))
                <figure class="mt-10">
                    <img src="{{ $block['url'] }}" alt="{{ $block['alt'] ?? '' }}"
                         loading="lazy" decoding="async"
                         class="w-full border border-line bg-surface object-cover">
                    @if (! empty($block['caption']))
                        <figcaption class="mt-2 text-xs text-muted">{{ $block['caption'] }}</figcaption>
                    @endif
                </figure>
            @endif
            @break

        @case('gallery')
            @php $images = array_values(array_filter((array) ($block['images'] ?? []))); @endphp
            @if ($images !== [])
                <div class="mt-10 grid gap-3 sm:grid-cols-2 {{ count($images) > 2 ? 'lg:grid-cols-3' : '' }}">
                    @foreach ($images as $image)
                        <img src="{{ $image }}" alt="{{ $block['caption'] ?? '' }}"
                             loading="lazy" decoding="async"
                             class="aspect-square w-full border border-line bg-surface object-cover">
                    @endforeach
                </div>
                @if (! empty($block['caption']))
                    <p class="mt-2 text-xs text-muted">{{ $block['caption'] }}</p>
                @endif
            @endif
            @break

        @case('video')
            @php $embed = \App\Support\Embed::videoUrl($block['url'] ?? null); @endphp
            @if ($embed !== null)
                <div class="mt-10 aspect-video w-full border border-line bg-ink">
                    <iframe src="{{ $embed }}" title="{{ $block['title'] ?? 'ویدیو' }}"
                            class="h-full w-full" loading="lazy" allowfullscreen
                            allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"></iframe>
                </div>
            @endif
            @break

        @case('callout')
            <aside class="mt-10 border-s-2 border-bronze bg-surface px-5 py-4">
                @if (! empty($block['title']))
                    <p class="text-sm font-semibold text-ink">{{ $block['title'] }}</p>
                @endif
                @if (! empty($block['text']))
                    <p class="mt-1.5 text-sm leading-7 text-ink-mute">{{ $block['text'] }}</p>
                @endif
            </aside>
            @break

        @case('quote')
            <blockquote class="mt-10 border-s-2 border-ink ps-5">
                <p class="text-lg leading-9 text-ink">«{{ $block['text'] ?? '' }}»</p>
                @if (! empty($block['cite']))
                    <cite class="mt-2 block text-xs not-italic text-muted">— {{ $block['cite'] }}</cite>
                @endif
            </blockquote>
            @break

        @case('table')
            @php
                $headings = array_values(array_filter((array) ($block['headings'] ?? [])));
                $rows = array_filter((array) ($block['rows'] ?? []), fn ($row) => is_array($row) && $row !== []);
            @endphp
            @if ($headings !== [] || $rows !== [])
                <div class="mt-10 overflow-x-auto border border-line">
                    <table class="w-full text-sm">
                        @if ($headings !== [])
                            <thead class="bg-surface text-xs text-muted">
                                <tr>
                                    @foreach ($headings as $heading)
                                        <th class="px-4 py-2.5 text-start font-normal">{{ $heading }}</th>
                                    @endforeach
                                </tr>
                            </thead>
                        @endif
                        <tbody class="divide-y divide-line">
                            @foreach ($rows as $row)
                                <tr>
                                    @foreach ((array) $row as $cell)
                                        <td class="px-4 py-2.5 text-ink-mute">{{ $cell }}</td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
            @break

        @case('cta')
            <aside class="mt-10 border border-line bg-ink px-6 py-7 text-ivory">
                <p class="text-title font-semibold">{{ $block['title'] ?? 'مشاهده محصولات' }}</p>
                @if (! empty($block['text']))
                    <p class="mt-2 text-sm leading-7 text-ivory/75">{{ $block['text'] }}</p>
                @endif
                @if (! empty($block['url']))
                    <a href="{{ $block['url'] }}"
                       class="mt-4 inline-flex items-center gap-2 bg-ivory px-4 py-2 text-sm font-medium text-ink transition-opacity hover:opacity-90">
                        {{ $block['button'] ?? 'مشاهده' }}
                    </a>
                @endif
            </aside>
            @break
    @endswitch
@endforeach

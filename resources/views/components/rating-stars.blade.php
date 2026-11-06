@props(['rating' => 0, 'count' => null, 'size' => 'h-3.5 w-3.5'])

@php
    $rounded = round((float) $rating * 2) / 2;
@endphp

<div {{ $attributes->merge(['class' => 'flex items-center gap-1.5']) }}>
    <div class="flex items-center gap-0.5" role="img" aria-label="امتیاز {{ number_format((float) $rating, 1) }} از ۵">
        @for ($star = 1; $star <= 5; $star++)
            @if ($rounded >= $star)
                <i data-lucide="star" class="{{ $size }} fill-bronze text-bronze"></i>
            @elseif ($rounded >= $star - 0.5)
                <i data-lucide="star-half" class="{{ $size }} fill-bronze/50 text-bronze"></i>
            @else
                <i data-lucide="star" class="{{ $size }} text-line-strong"></i>
            @endif
        @endfor
    </div>

    @if ($count !== null)
        <span class="num text-xs text-muted">({{ $count }})</span>
    @endif
</div>

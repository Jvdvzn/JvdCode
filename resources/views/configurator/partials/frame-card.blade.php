@php
    /** @var array<string, mixed> $frame */
    $variant = $frame['variant'];
    $colorHex = $variant?->relationLoaded('attributeValues')
        ? $variant->attributeValues->first(fn ($value) => filled($value->color_hex))?->color_hex
        : null;
    $size = $variant?->relationLoaded('attributeValues')
        ? $variant->attributeValues->first(fn ($value) => (bool) preg_match('/size|اندازه|سایز/ui', (string) $value->attribute?->name))?->value
        : null;
@endphp

<div class="border-b border-line p-4">
    <div class="flex gap-4">
        <img src="{{ $frame['product']->thumbnailUrl() }}"
             alt="{{ $frame['product']->name }}"
             class="h-24 w-20 shrink-0 bg-surface object-cover" loading="lazy">

        <div class="min-w-0 flex-1">
            <a href="{{ $frame['product']->path() }}"
               class="block text-sm font-medium text-ink hover:text-bronze">
                {{ $frame['product']->name }}
            </a>

            <p class="mt-1 flex items-center gap-1.5 text-xs text-muted">
                @if ($colorHex)
                    <span class="inline-block h-3 w-3 rounded-full border border-line-strong"
                          style="background-color: {{ $colorHex }}"></span>
                @endif
                {{ $variant?->name ?? 'رنگ استاندارد' }}
            </p>

            @if ($size)
                <p class="num mt-0.5 text-[0.6875rem] text-muted-light">سایز {{ \App\Support\Persian::digits($size) }}</p>
            @endif

            <p class="num mt-2 text-xs text-ink-mute">
                {{ \App\Support\Persian::digits($frame['quantity']) }} عدد ×
                {{ \App\Support\Money::format($frame['unit_price']) }}
            </p>
        </div>
    </div>
</div>

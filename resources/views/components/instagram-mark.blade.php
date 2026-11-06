{{--
    Instagram brand mark as inline SVG.
    Lucide dropped brand icons, so the glyph lives here rather than being
    approximated with a generic icon.
--}}
@props(['size' => 'h-4 w-4'])

<svg {{ $attributes->merge(['class' => $size]) }} viewBox="0 0 24 24" fill="none"
     stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"
     aria-hidden="true" focusable="false">
    <rect x="3" y="3" width="18" height="18" rx="5" />
    <circle cx="12" cy="12" r="4" />
    <circle cx="17.2" cy="6.8" r="1" fill="currentColor" stroke="none" />
</svg>

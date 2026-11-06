@php
    $announcements = \App\Models\AnnouncementMessage::query()->active()->pluck('text');
@endphp

@if ($announcements->isNotEmpty())
    {{-- Marquee is decorative motion only; reduced-motion visitors see the first line standing still. --}}
    <div class="bg-ink text-ivory" style="height: var(--announcement-height)">
        <div class="container-shop flex h-full items-center justify-center overflow-hidden">
            <p class="text-[0.6875rem] font-medium tracking-[0.18em] text-ivory/90">
                {{ $announcements->first() }}
            </p>

            @if ($announcements->count() > 1)
                <span class="mx-3 text-ivory/30" aria-hidden="true">|</span>
                <p class="hidden text-[0.6875rem] tracking-[0.18em] text-ivory/60 sm:block">
                    {{ $announcements->slice(1)->join(' · ') }}
                </p>
            @endif
        </div>
    </div>
@endif

@php
    $faqItems = collect($faqs ?? [])->filter(fn ($faq) => filled($faq->question ?? null) && filled($faq->answer ?? null));
    $faqHeadingId = 'faqs-'.($faqContext ?? 'general');
@endphp

@if ($faqItems->isNotEmpty())
    <section class="mt-14 border-t border-line pt-10" aria-labelledby="{{ $faqHeadingId }}">
        <h2 id="{{ $faqHeadingId }}" class="text-title font-semibold text-ink">{{ $title ?? 'پرسش‌های متداول' }}</h2>

        <div class="mt-5 divide-y divide-line border-y border-line">
            @foreach ($faqItems as $faq)
                <details class="group py-4">
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-4 text-sm font-medium text-ink">
                        <span>{{ $faq->question }}</span>
                        <i data-lucide="plus" class="h-4 w-4 shrink-0 text-muted transition-transform group-open:rotate-45" aria-hidden="true"></i>
                    </summary>
                    <p class="mt-3 text-sm leading-8 text-ink-mute">{{ $faq->answer }}</p>
                </details>
            @endforeach
        </div>

        <p class="mt-3 text-[0.625rem] text-muted-light">
            پاسخ‌ها بر اساس اطلاعات واقعی محصول و فروشگاه نوشته شده‌اند.
        </p>
    </section>
@endif

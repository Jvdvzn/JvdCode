@extends('layouts.app')

@section('title', $page->meta_title ?: ($page->title.' | '.config('app.name')))
@section('meta_description', $page->meta_description ?: \Illuminate\Support\Str::limit(strip_tags($page->body), 155))

@section('content')
    <div class="container-reading py-16">
        <nav aria-label="مسیر" class="text-[0.6875rem] text-muted">
            <ol class="flex items-center gap-2">
                <li><a href="{{ route('home') }}" class="hover:text-ink">خانه</a></li>
                <li aria-hidden="true">/</li>
                <li class="text-ink">{{ $page->title }}</li>
            </ol>
        </nav>

        <h1 class="mt-6 text-headline font-semibold text-ink">{{ $page->title }}</h1>

        <div class="mt-8 space-y-4 text-sm leading-8 text-ink-mute">
            {!! nl2br(e($page->body)) !!}
        </div>

        @if ($faqs->isNotEmpty())
            <section class="mt-14 border-t border-line pt-10">
                <h2 class="text-title font-semibold text-ink">پرسش‌های متداول</h2>

                <div class="mt-6 divide-y divide-line border-y border-line">
                    @foreach ($faqs as $faq)
                        <div x-data="{ open: false }" class="py-4">
                            <button type="button" class="flex w-full items-center justify-between gap-4 text-start"
                                    @click="open = ! open" :aria-expanded="open">
                                <span class="text-sm font-medium text-ink">{{ $faq->question }}</span>
                                <i data-lucide="plus" class="h-4 w-4 shrink-0 text-muted transition-transform"
                                   :class="open && 'rotate-45'"></i>
                            </button>
                            <p x-show="open" x-transition.opacity.duration.200ms class="mt-3 text-sm leading-relaxed text-muted">
                                {{ $faq->answer }}
                            </p>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif
    </div>
@endsection

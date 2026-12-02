@extends('layouts.app')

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

        @include('partials.faqs', [
            'faqs' => $faqs,
            'faqContext' => 'page-'.$page->id,
            'title' => 'پرسش‌های متداول',
        ])
    </div>
@endsection

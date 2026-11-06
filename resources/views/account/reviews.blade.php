@extends('layouts.account')

@section('title', 'نظرات من | '.config('app.name'))

@section('account')
    <h1 class="text-title font-semibold text-ink">نظرات من</h1>

    @if ($reviews->isEmpty())
        <div class="mt-8 border border-line bg-paper py-16 text-center">
            <i data-lucide="message-square" class="mx-auto h-9 w-9 text-line-strong"></i>
            <p class="mt-4 text-sm text-muted">هنوز نظری ثبت نکرده‌اید.</p>
        </div>
    @else
        <ul class="mt-8 space-y-3">
            @foreach ($reviews as $review)
                <li class="border border-line bg-paper p-5">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="flex items-center gap-3">
                            @if ($review->product)
                                <img src="{{ $review->product->thumbnailUrl() }}" alt=""
                                     class="h-12 w-10 bg-surface object-cover" loading="lazy">
                                <a href="{{ $review->product->path() }}"
                                   class="text-sm text-ink hover:text-bronze">{{ $review->product->name }}</a>
                            @else
                                <span class="text-sm text-muted">محصول حذف‌شده</span>
                            @endif
                        </div>

                        <span class="px-2.5 py-1 text-[0.6875rem]
                            @class([
                                'bg-success-wash text-success' => $review->status === \App\Enums\ReviewStatus::Approved,
                                'bg-warning-wash text-warning' => $review->status === \App\Enums\ReviewStatus::Pending,
                                'bg-danger-wash text-danger' => $review->status === \App\Enums\ReviewStatus::Rejected,
                            ])">
                            {{ $review->status->label() }}
                        </span>
                    </div>

                    <x-rating-stars :rating="$review->rating" class="mt-3" />

                    @if ($review->title)
                        <p class="mt-2 text-sm font-medium text-ink">{{ $review->title }}</p>
                    @endif

                    @if ($review->body)
                        <p class="mt-1 text-xs leading-6 text-muted">{{ $review->body }}</p>
                    @endif

                    @if ($review->admin_reply)
                        <div class="mt-3 border-s-2 border-bronze/40 bg-surface px-4 py-3">
                            <p class="text-[0.6875rem] font-semibold text-bronze">پاسخ فروشگاه</p>
                            <p class="mt-1 text-xs leading-6 text-muted">{{ $review->admin_reply }}</p>
                        </div>
                    @endif
                </li>
            @endforeach
        </ul>

        <div class="mt-8">{{ $reviews->links() }}</div>
    @endif
@endsection

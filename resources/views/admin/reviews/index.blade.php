@extends('layouts.admin')

@section('title', 'نظرات')
@section('heading', 'نظرات محصولات')

@section('content')
    <form method="GET" action="{{ route('admin.reviews.index') }}"
          class="flex flex-wrap items-end gap-3 border border-line bg-paper p-4">
        <div>
            <label for="status" class="block text-[0.6875rem] text-muted">وضعیت</label>
            <select id="status" name="status"
                    class="mt-1 border border-line-strong bg-paper px-3 py-2 text-xs focus:border-ink focus:outline-none">
                <option value="">همه</option>
                @foreach ($statuses as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>

        <button type="submit" class="bg-ink px-4 py-2 text-xs text-ivory transition-opacity hover:opacity-90">
            اعمال
        </button>
    </form>

    <div class="mt-4 space-y-3">
        @forelse ($reviews as $review)
            <article class="border border-line bg-paper p-5">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-sm text-ink">{{ $review->user?->name ?? 'کاربر' }}</span>
                            <x-rating-stars :rating="$review->rating" size="h-3 w-3" />
                            <span class="px-2 py-0.5 text-[0.625rem]
                                @class([
                                    'bg-success-wash text-success' => $review->status === \App\Enums\ReviewStatus::Approved,
                                    'bg-warning-wash text-warning' => $review->status === \App\Enums\ReviewStatus::Pending,
                                    'bg-danger-wash text-danger' => $review->status === \App\Enums\ReviewStatus::Rejected,
                                ])">
                                {{ $review->status->label() }}
                            </span>
                        </div>

                        <a href="{{ $review->product?->path() ?? '#' }}" target="_blank" rel="noopener"
                           class="mt-2 block text-xs text-bronze hover:underline">
                            {{ $review->product?->name ?? 'محصول حذف‌شده' }}
                        </a>
                    </div>

                    <p class="num text-[0.625rem] text-muted">
                        {{ \App\Support\Persian::digits($review->created_at->format('Y/m/d H:i')) }}
                    </p>
                </div>

                @if ($review->title)
                    <p class="mt-3 text-sm font-medium text-ink">{{ $review->title }}</p>
                @endif

                @if ($review->body)
                    <p class="mt-1.5 text-xs leading-6 text-muted">{{ $review->body }}</p>
                @endif

                @can('update', $review)
                    <form action="{{ route('admin.reviews.update', $review) }}" method="POST"
                          class="mt-4 grid gap-3 border-t border-line pt-4 sm:grid-cols-[10rem_1fr_auto]">
                        @csrf
                        @method('PATCH')

                        <div>
                            <label for="status-{{ $review->id }}" class="block text-[0.6875rem] text-muted">وضعیت</label>
                            <select id="status-{{ $review->id }}" name="status"
                                    class="mt-1 w-full border border-line-strong bg-paper px-2 py-1.5 text-xs focus:border-ink focus:outline-none">
                                @foreach ($statuses as $value => $label)
                                    <option value="{{ $value }}" @selected($review->status->value === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="reply-{{ $review->id }}" class="block text-[0.6875rem] text-muted">پاسخ فروشگاه</label>
                            <input id="reply-{{ $review->id }}" type="text" name="admin_reply"
                                   value="{{ $review->admin_reply }}"
                                   class="mt-1 w-full border border-line-strong bg-paper px-2 py-1.5 text-xs focus:border-ink focus:outline-none">
                        </div>

                        <button type="submit" class="self-end bg-ink px-4 py-1.5 text-xs text-ivory">
                            ذخیره
                        </button>
                    </form>
                @endcan
            </article>
        @empty
            <div class="border border-line bg-paper px-5 py-12 text-center text-muted">نظری ثبت نشده است.</div>
        @endforelse
    </div>

    <div class="mt-4">{{ $reviews->links() }}</div>
@endsection

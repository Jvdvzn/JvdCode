@extends('layouts.admin')

@section('title', 'پیام‌های تماس')
@section('heading', 'پیام‌های تماس')

@section('content')
    <div class="flex flex-wrap items-center gap-1 border border-line bg-paper p-3">
        @foreach (['' => ['label' => 'همه', 'count' => $counts['all']], 'unread' => ['label' => 'خوانده‌نشده', 'count' => $counts['unread']]] as $value => $tab)
            <a href="{{ route('admin.messages.index', array_filter(['status' => $value])) }}"
               class="px-3 py-1.5 text-[0.6875rem] transition-colors {{ $status === $value ? 'bg-ink text-ivory' : 'text-muted hover:bg-surface hover:text-ink' }}">
                {{ $tab['label'] }}
                <span class="num ms-1 text-[0.625rem] opacity-70">{{ \App\Support\Persian::digits($tab['count']) }}</span>
            </a>
        @endforeach
    </div>

    <div class="mt-4 space-y-3">
        @forelse ($messages as $message)
            <div class="border border-line bg-paper {{ $message->isRead() ? '' : 'border-s-2 border-s-bronze' }}">
                <div class="flex flex-wrap items-start justify-between gap-3 border-b border-line px-4 py-3">
                    <div>
                        <p class="text-sm font-medium text-ink">
                            {{ $message->name }}
                            @if (! $message->isRead())
                                <span class="ms-2 bg-bronze-wash px-1.5 py-0.5 text-[0.5625rem] text-bronze">جدید</span>
                            @endif
                        </p>
                        <p class="num mt-0.5 text-[0.625rem] text-muted" dir="ltr">
                            {{ $message->phone ?? '—' }} · {{ $message->email ?? '—' }}
                        </p>
                    </div>

                    <div class="flex items-center gap-3">
                        <span class="num text-[0.625rem] text-muted">{{ \App\Support\Persian::digits($message->created_at->format('Y/m/d H:i')) }}</span>

                        @if (! $message->isRead())
                            <form action="{{ route('admin.messages.read', $message) }}" method="POST">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="text-[0.625rem] text-bronze hover:underline">خوانده شد</button>
                            </form>
                        @endif

                        @can('delete', $message)
                            <form action="{{ route('admin.messages.destroy', $message) }}" method="POST"
                                  onsubmit="return confirm('این پیام حذف شود؟')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-muted hover:text-danger" title="حذف">
                                    <i data-lucide="trash-2" class="h-3.5 w-3.5"></i>
                                </button>
                            </form>
                        @endcan
                    </div>
                </div>

                @if (filled($message->subject))
                    <p class="px-4 pt-3 text-xs font-medium text-ink">{{ $message->subject }}</p>
                @endif

                <p class="whitespace-pre-line px-4 py-3 text-[0.8125rem] leading-7 text-ink-mute">{{ $message->message }}</p>

                @if ($message->isRead())
                    <p class="num border-t border-line px-4 py-2 text-[0.5625rem] text-muted-light">
                        خوانده‌شده در {{ \App\Support\Persian::digits($message->read_at->format('Y/m/d H:i')) }}
                    </p>
                @endif
            </div>
        @empty
            <div class="border border-line bg-paper px-4 py-16 text-center text-sm text-muted">
                پیامی با این فیلتر وجود ندارد.
            </div>
        @endforelse
    </div>

    <div class="mt-6">
        {{ $messages->links() }}
    </div>
@endsection

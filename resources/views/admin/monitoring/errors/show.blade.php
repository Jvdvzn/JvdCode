@extends('layouts.admin')

@section('title', 'جزئیات خطا')
@section('heading', 'جزئیات خطا')
@section('subheading', 'شناسه '.substr((string) $event->public_id, 0, 8))

@section('actions')
    <div class="flex flex-wrap items-center gap-2">
        @if ($event->status !== \App\Enums\ErrorStatus::Resolved)
            <form method="POST" action="{{ route('admin.monitoring.errors.status', $event) }}">
                @csrf
                <input type="hidden" name="status" value="resolved">
                <button type="submit" class="flex items-center gap-1.5 bg-success px-3 py-1.5 text-xs text-ivory transition-opacity hover:opacity-90">
                    <i data-lucide="circle-check" class="h-3.5 w-3.5"></i>
                    حل شد
                </button>
            </form>
        @else
            <form method="POST" action="{{ route('admin.monitoring.errors.status', $event) }}">
                @csrf
                <input type="hidden" name="status" value="open">
                <button type="submit" class="border border-line-strong px-3 py-1.5 text-xs text-muted hover:text-ink">
                    بازگشایی
                </button>
            </form>
        @endif

        @if ($event->status !== \App\Enums\ErrorStatus::Ignored)
            <form method="POST" action="{{ route('admin.monitoring.errors.status', $event) }}">
                @csrf
                <input type="hidden" name="status" value="ignored">
                <button type="submit" class="border border-line-strong px-3 py-1.5 text-xs text-muted hover:text-ink">
                    نادیده گرفتن
                </button>
            </form>
        @endif
    </div>
@endsection

@section('content')
    @include('admin.monitoring.partials.tabs')

    <div class="grid gap-4 xl:grid-cols-[1.7fr_1fr]">
        <div class="space-y-4">
            {{-- Message --}}
            <div class="border border-line bg-paper p-5">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="border px-2 py-0.5 text-[0.6875rem] {{ $event->severity->badgeClasses() }}">
                        {{ $event->severity->label() }}
                    </span>
                    <span class="border px-2 py-0.5 text-[0.6875rem] {{ $event->status->badgeClasses() }}">
                        {{ $event->status->label() }}
                    </span>
                    <span class="border border-line bg-ivory-deep px-2 py-0.5 text-[0.6875rem] text-muted">
                        {{ $event->moduleLabel() }}
                    </span>
                    <span class="num ms-auto text-[0.6875rem] text-muted" dir="ltr">{{ $event->source }}</span>
                </div>

                <h2 class="mt-4 break-words text-sm font-semibold leading-7 text-ink" dir="auto">
                    {{ $event->message }}
                </h2>

                @if ($event->exception_class)
                    <p class="num mt-2 text-[0.6875rem] text-muted" dir="ltr">{{ $event->exception_class }}</p>
                @endif

                <p class="num mt-3 text-[0.6875rem] text-muted" dir="ltr">{{ $event->location() }}</p>
            </div>

            {{-- Request / environment --}}
            <div class="border border-line bg-paper">
                <h2 class="border-b border-line px-5 py-3.5 text-sm font-semibold text-ink">اطلاعات درخواست</h2>

                <dl class="grid grid-cols-1 gap-x-6 gap-y-3 px-5 py-4 text-xs sm:grid-cols-2">
                    @php
                        $meta = [
                            ['زمان', \App\Support\Persian::digits($event->created_at?->format('Y/m/d H:i:s'))],
                            ['آدرس', $event->url ?? '—'],
                            ['متد', $event->method ?? '—'],
                            ['مسیر (route)', $event->route ?? '—'],
                            ['کد HTTP', $event->http_status !== null ? (string) $event->http_status : '—'],
                            ['کاربر', $event->user?->name ?? ($event->user_id !== null ? '#'.$event->user_id : 'مهمان')],
                            ['IP', $event->ip ?? '—'],
                            ['مرورگر', $event->browser ?? '—'],
                            ['سیستم‌عامل', $event->platform ?? '—'],
                            ['تعداد تکرار', \App\Support\Persian::digits($similarCount)],
                        ];
                    @endphp

                    @foreach ($meta as [$label, $value])
                        <div class="flex items-start justify-between gap-3 border-b border-line/60 pb-2">
                            <dt class="shrink-0 text-muted">{{ $label }}</dt>
                            <dd class="num max-w-[70%] truncate text-end text-ink" dir="ltr" title="{{ $value }}">{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>

                @if ($event->user_agent)
                    <p class="border-t border-line px-5 py-3 text-[0.625rem] leading-5 text-muted-light" dir="ltr">
                        {{ $event->user_agent }}
                    </p>
                @endif
            </div>

            {{-- Trace --}}
            @if ($event->trace)
                <div class="border border-line bg-paper">
                    <div class="flex items-center justify-between border-b border-line px-5 py-3.5">
                        <h2 class="text-sm font-semibold text-ink">Stack trace</h2>
                        <span class="text-[0.6875rem] text-muted">مسیرها نسبت به ریشه پروژه</span>
                    </div>
                    <pre class="max-h-96 overflow-auto bg-surface px-5 py-4 text-[0.625rem] leading-5 text-ink-mute" dir="ltr">{{ str_replace(base_path().DIRECTORY_SEPARATOR, '', $event->trace) }}</pre>
                </div>
            @endif

            {{-- Context --}}
            @if (! empty($event->request_context))
                <div class="border border-line bg-paper">
                    <div class="flex items-center justify-between border-b border-line px-5 py-3.5">
                        <h2 class="text-sm font-semibold text-ink">داده درخواست (پاک‌سازی‌شده)</h2>
                        <span class="text-[0.6875rem] text-muted">رمز، توکن و کوکی حذف شده است</span>
                    </div>
                    <pre class="max-h-80 overflow-auto bg-surface px-5 py-4 text-[0.625rem] leading-5 text-ink-mute" dir="ltr">{{ json_encode($event->request_context, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
                </div>
            @endif
        </div>

        <div class="space-y-4">
            {{-- Notes --}}
            <div class="border border-line bg-paper">
                <h2 class="border-b border-line px-5 py-3.5 text-sm font-semibold text-ink">یادداشت‌های مدیران</h2>

                <ul class="divide-y divide-line">
                    @forelse ($event->notes as $note)
                        <li class="px-5 py-3">
                            <p class="whitespace-pre-line text-xs leading-6 text-ink">{{ $note->body }}</p>
                            <p class="mt-1.5 text-[0.625rem] text-muted">
                                {{ $note->user?->name ?? 'سیستم' }} —
                                <span class="num">{{ \App\Support\Persian::digits($note->created_at?->format('Y/m/d H:i')) }}</span>
                            </p>
                        </li>
                    @empty
                        <li class="px-5 py-4 text-xs text-muted">یادداشتی ثبت نشده است.</li>
                    @endforelse
                </ul>

                <form method="POST" action="{{ route('admin.monitoring.errors.note', $event) }}"
                      class="border-t border-line p-4">
                    @csrf
                    <label for="body" class="block text-[0.6875rem] text-muted">یادداشت جدید</label>
                    <textarea id="body" name="body" rows="3" required maxlength="2000"
                              class="mt-1 w-full border border-line-strong bg-paper px-3 py-2 text-xs focus:border-ink focus:outline-none"
                              placeholder="مثلاً: مربوط به تغییر آخر دیتابیس است و در نسخه بعدی رفع می‌شود."></textarea>
                    <button type="submit" class="mt-2 bg-ink px-4 py-2 text-xs text-ivory transition-opacity hover:opacity-90">
                        ثبت یادداشت
                    </button>
                </form>
            </div>

            {{-- Similar --}}
            <div class="border border-line bg-paper">
                <div class="flex items-center justify-between border-b border-line px-5 py-3.5">
                    <h2 class="text-sm font-semibold text-ink">موارد مشابه</h2>
                    <span class="num border border-line px-2 py-0.5 text-[0.6875rem] text-muted">
                        {{ \App\Support\Persian::digits(number_format($similarCount)) }}
                    </span>
                </div>

                <ul class="divide-y divide-line">
                    @forelse ($similar as $item)
                        <li class="px-5 py-3">
                            <a href="{{ route('admin.monitoring.errors.show', $item) }}"
                               class="flex items-center justify-between gap-2 text-[0.6875rem] text-muted hover:text-ink">
                                <span class="num">{{ \App\Support\Persian::digits($item->created_at?->format('Y/m/d H:i')) }}</span>
                                <span class="border px-1.5 py-0.5 {{ $item->status->badgeClasses() }}">{{ $item->status->label() }}</span>
                            </a>
                        </li>
                    @empty
                        <li class="px-5 py-4 text-xs text-muted">این خطا فقط یک بار رخ داده است.</li>
                    @endforelse
                </ul>
            </div>

            @if ($event->resolver)
                <p class="border border-line bg-paper p-4 text-[0.6875rem] text-muted">
                    رسیدگی توسط {{ $event->resolver->name }} —
                    <span class="num">{{ \App\Support\Persian::digits($event->resolved_at?->format('Y/m/d H:i')) }}</span>
                </p>
            @endif
        </div>
    </div>
@endsection

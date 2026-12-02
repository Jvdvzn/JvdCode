@extends('layouts.admin')

@section('title', 'پایش خطا')
@section('heading', 'پایش خطا و لاگ')
@section('subheading', 'همه اعداد از جدول error_events محاسبه می‌شوند — بدون داده نمونه')

@section('content')
    @include('admin.monitoring.partials.tabs')

    @if ($totals['total'] === 0)
        <div class="border border-line bg-paper p-8 text-center">
            <i data-lucide="shield-alert" class="mx-auto h-6 w-6 text-line-strong"></i>
            <h2 class="mt-3 text-sm font-semibold text-ink">هنوز هیچ خطایی ثبت نشده است</h2>
            <p class="mx-auto mt-2 max-w-xl text-xs leading-6 text-muted">
                پایش از همین لحظه فعال است: خطاهای PHP، پاسخ‌های HTTP ناموفق، ورودهای ناموفق،
                خطاهای جاوااسکریپت و خرابی درگاه پرداخت به‌طور خودکار اینجا ثبت می‌شوند.
                برای بررسی سریع، یک آدرس ناموجود را باز کنید یا یک ورود اشتباه انجام دهید.
            </p>
        </div>
    @endif

    {{-- KPI cards --}}
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @php
            $cards = [
                ['label' => 'کل خطاها', 'value' => $totals['total'], 'icon' => 'bug', 'note' => '۲۴ ساعت اخیر: '.\App\Support\Persian::digits($totals['last24h'])],
                ['label' => 'خطاهای بحرانی', 'value' => $totals['critical'], 'icon' => 'shield-alert', 'tone' => 'text-danger', 'note' => 'باز: '.\App\Support\Persian::digits($totals['openCritical'])],
                ['label' => 'هشدارها', 'value' => $totals['warning'], 'icon' => 'circle-alert', 'tone' => 'text-warning', 'note' => 'خطاهای عادی: '.\App\Support\Persian::digits($totals['error'])],
                ['label' => 'بدون رسیدگی', 'value' => $totals['open'], 'icon' => 'inbox', 'note' => 'وضعیت باز'],
            ];
        @endphp

        @foreach ($cards as $card)
            <div class="border border-line bg-paper p-5">
                <div class="flex items-start justify-between">
                    <p class="text-xs text-muted">{{ $card['label'] }}</p>
                    <i data-lucide="{{ $card['icon'] }}" class="h-4 w-4 {{ $card['tone'] ?? 'text-line-strong' }}"></i>
                </div>
                <p class="num mt-3 text-2xl font-semibold {{ $card['tone'] ?? 'text-ink' }}">
                    {{ \App\Support\Persian::digits(number_format($card['value'])) }}
                </p>
                <p class="mt-2 text-[0.6875rem] text-muted">{{ $card['note'] }}</p>
            </div>
        @endforeach
    </div>

    {{-- Chart + modules --}}
    <div class="mt-4 grid gap-4 xl:grid-cols-[1.6fr_1fr]">
        <div class="border border-line bg-paper p-5">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-sm font-semibold text-ink">فراوانی خطاها</h2>
                <span class="text-[0.6875rem] text-muted">۱۴ روز گذشته — بر اساس شدت</span>
            </div>
            <div class="mt-4 h-64">
                <canvas id="errorTrendChart" aria-label="نمودار فراوانی خطاها" role="img"></canvas>
            </div>
        </div>

        <div class="border border-line bg-paper p-5">
            <h2 class="text-sm font-semibold text-ink">خطاها به تفکیک ماژول</h2>

            @if ($modules->isEmpty())
                <p class="mt-6 text-xs text-muted">داده‌ای برای نمایش نیست.</p>
            @else
                <ul class="mt-4 space-y-2.5">
                    @foreach ($modules as $module)
                        <li>
                            <a href="{{ route('admin.monitoring.errors.index', ['module' => $module->module]) }}"
                               class="flex items-center justify-between gap-2 text-xs hover:text-ink">
                                <span class="flex items-center gap-2">
                                    <span class="h-1.5 w-1.5 bg-bronze"></span>
                                    <span class="text-ink">{{ \App\Models\ErrorEvent::moduleLabelFor($module->module) }}</span>
                                </span>
                                <span class="num text-muted">
                                    {{ \App\Support\Persian::digits(number_format($module->total)) }}
                                    @if ((int) $module->open > 0)
                                        <span class="text-danger">({{ \App\Support\Persian::digits($module->open) }} باز)</span>
                                    @endif
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>

    {{-- Top errors + recent --}}
    <div class="mt-4 grid gap-4 xl:grid-cols-2">
        <div class="border border-line bg-paper">
            <div class="flex items-center justify-between border-b border-line px-5 py-4">
                <h2 class="text-sm font-semibold text-ink">پر تکرارترین خطاها</h2>
                <span class="text-[0.6875rem] text-muted">گروه‌بندی بر اساس اثر انگشت</span>
            </div>

            <ul class="divide-y divide-line">
                @forelse ($topErrors as $row)
                    <li class="px-5 py-3">
                        <a href="{{ route('admin.monitoring.errors.show', $row->event) }}" class="block group">
                            <div class="flex items-start justify-between gap-3">
                                <p class="text-xs leading-6 text-ink group-hover:text-bronze-deep" dir="ltr">
                                    {{ \Illuminate\Support\Str::limit($row->event->message, 110) }}
                                </p>
                                <span class="num shrink-0 border border-line px-2 py-0.5 text-[0.6875rem] text-muted">
                                    ×{{ \App\Support\Persian::digits(number_format($row->total)) }}
                                </span>
                            </div>
                            <p class="mt-1 flex items-center gap-2 text-[0.6875rem] text-muted">
                                <span>{{ $row->event->moduleLabel() }}</span>
                                <span>·</span>
                                <span class="num">{{ \App\Support\Persian::digits($row->event->created_at?->format('Y/m/d H:i')) }}</span>
                            </p>
                        </a>
                    </li>
                @empty
                    <li class="px-5 py-6 text-xs text-muted">خطای تکرارشونده‌ای ثبت نشده است.</li>
                @endforelse
            </ul>
        </div>

        <div class="border border-line bg-paper">
            <div class="flex items-center justify-between border-b border-line px-5 py-4">
                <h2 class="text-sm font-semibold text-ink">آخرین خطاها</h2>
                <a href="{{ route('admin.monitoring.errors.index') }}" class="text-[0.6875rem] text-muted hover:text-ink">
                    مشاهده همه
                </a>
            </div>

            <ul class="divide-y divide-line">
                @forelse ($recent as $event)
                    <li class="px-5 py-3">
                        <a href="{{ route('admin.monitoring.errors.show', $event) }}" class="block group">
                            <div class="flex items-center gap-2">
                                <span class="border px-1.5 py-0.5 text-[0.625rem] {{ $event->severity->badgeClasses() }}">
                                    {{ $event->severity->label() }}
                                </span>
                                <span class="text-[0.6875rem] text-muted">{{ $event->moduleLabel() }}</span>
                                <span class="ms-auto num text-[0.625rem] text-muted">
                                    {{ \App\Support\Persian::digits($event->created_at?->format('m/d H:i')) }}
                                </span>
                            </div>
                            <p class="mt-1.5 text-xs leading-5 text-ink group-hover:text-bronze-deep" dir="ltr">
                                {{ $event->shortMessage(100) }}
                            </p>
                        </a>
                    </li>
                @empty
                    <li class="px-5 py-6 text-xs text-muted">خطایی ثبت نشده است.</li>
                @endforelse
            </ul>
        </div>
    </div>

    @push('scripts')
        <script>
            window.akErrorChart = @json($trend);
        </script>
        @vite('resources/js/admin-monitoring.js')
    @endpush
@endsection

@extends('layouts.admin')

@section('title', 'تنظیمات پایش خطا')
@section('heading', 'تنظیمات پایش خطا')
@section('subheading', 'کنترل حجم داده، اعلان‌ها و حریم خصوصی')

@section('content')
    @include('admin.monitoring.partials.tabs')

    <div class="grid gap-4 xl:grid-cols-[1.4fr_1fr]">
        <form method="POST" action="{{ route('admin.monitoring.settings.update') }}"
              class="border border-line bg-paper p-5">
            @csrf
            @method('PUT')

            <h2 class="text-sm font-semibold text-ink">جمع‌آوری خطا</h2>

            <div class="mt-4 space-y-4 text-xs">
                @php
                    $toggles = [
                        ['name' => 'enabled', 'label' => 'پایش فعال باشد', 'help' => 'با خاموش کردن، هیچ رویداد جدیدی ثبت نمی‌شود. داده‌های قبلی باقی می‌مانند.'],
                        ['name' => 'capture_http', 'label' => 'ثبت پاسخ‌های HTTP ناموفق', 'help' => '۴۰۱، ۴۰۳، ۴۰۴، ۴۱۹، ۴۲۲، ۴۲۹ و ۵xx؛ ۴۰۴ برای هر IP و مسیر حداکثر هر ۱۰ دقیقه یک بار.'],
                        ['name' => 'frontend', 'label' => 'دریافت خطاهای مرورگر', 'help' => 'خطاهای جاوااسکریپت، Promise ردشده و درخواست‌های ناموفق fetch/XHR.'],
                        ['name' => 'mask_ips', 'label' => 'پوشاندن بخش آخر IP', 'help' => 'برای حریم خصوصی؛ 192.168.1.45 به 192.168.1.0 تبدیل می‌شود.'],
                    ];
                @endphp

                @foreach ($toggles as $toggle)
                    <label class="flex items-start gap-3">
                        <input type="hidden" name="{{ $toggle['name'] }}" value="0">
                        <input type="checkbox" name="{{ $toggle['name'] }}" value="1"
                               @checked($settings[$toggle['name']])
                               class="mt-0.5 h-4 w-4 border-line-strong accent-bronze">
                        <span>
                            <span class="block text-ink">{{ $toggle['label'] }}</span>
                            <span class="mt-0.5 block text-[0.6875rem] leading-5 text-muted">{{ $toggle['help'] }}</span>
                        </span>
                    </label>
                @endforeach

                <hr class="border-line">

                <div>
                    <label for="retention_days" class="block text-ink">مدت نگه‌داری (روز)</label>
                    <input id="retention_days" type="number" name="retention_days" min="1" max="365"
                           value="{{ $settings['retention_days'] }}" required dir="ltr"
                           class="num mt-1 w-32 border border-line-strong bg-paper px-3 py-2 text-xs focus:border-ink focus:outline-none">
                    <p class="mt-1 text-[0.6875rem] leading-5 text-muted">
                        رویدادهای قدیمی‌تر هر روز با دستور <code class="num" dir="ltr">errors:prune</code> حذف می‌شوند.
                    </p>
                </div>

                <hr class="border-line">

                <h2 class="text-sm font-semibold text-ink">اعلان‌ها</h2>

                <label class="flex items-start gap-3">
                    <input type="hidden" name="notify_critical" value="0">
                    <input type="checkbox" name="notify_critical" value="1" @checked($settings['notify_critical'])
                           class="mt-0.5 h-4 w-4 border-line-strong accent-bronze">
                    <span>
                        <span class="block text-ink">اعلان خطاهای بحرانی</span>
                        <span class="mt-0.5 block text-[0.6875rem] leading-5 text-muted">
                            اعلان در پنل برای همه مدیران فعال + تلگرام (در صورت تنظیم). هشدارهای عادی اعلان نمی‌سازند.
                        </span>
                    </span>
                </label>

                <div>
                    <label for="throttle_minutes" class="block text-ink">فاصله اعلان برای خطای تکراری (دقیقه)</label>
                    <input id="throttle_minutes" type="number" name="throttle_minutes" min="1" max="1440"
                           value="{{ $settings['throttle_minutes'] }}" required dir="ltr"
                           class="num mt-1 w-32 border border-line-strong bg-paper px-3 py-2 text-xs focus:border-ink focus:outline-none">
                    <p class="mt-1 text-[0.6875rem] leading-5 text-muted">
                        یک خطای یکسان در این بازه فقط یک اعلان می‌سازد؛ ردیف‌های آن همچنان ثبت می‌شوند.
                    </p>
                </div>

                <label class="flex items-start gap-3">
                    <input type="hidden" name="telegram_enabled" value="0">
                    <input type="checkbox" name="telegram_enabled" value="1" @checked($settings['telegram_enabled'])
                           class="mt-0.5 h-4 w-4 border-line-strong accent-bronze">
                    <span>
                        <span class="block text-ink">ارسال به تلگرام</span>
                        <span class="mt-0.5 block text-[0.6875rem] leading-5 text-muted">
                            فقط وقتی توکن و شناسه گفتگو در فایل <code dir="ltr">.env</code> تنظیم شده باشد کار می‌کند.
                        </span>
                    </span>
                </label>
            </div>

            <button type="submit" class="mt-5 bg-ink px-4 py-2 text-xs text-ivory transition-opacity hover:opacity-90">
                ذخیره تنظیمات
            </button>
        </form>

        <div class="space-y-4">
            <div class="border border-line bg-paper p-5">
                <div class="flex items-start justify-between">
                    <h2 class="text-sm font-semibold text-ink">وضعیت تلگرام</h2>
                    <span class="border px-2 py-0.5 text-[0.625rem]
                        {{ $telegramConfigured ? 'border-success/30 bg-success-wash text-success' : 'border-line bg-ivory-deep text-muted' }}">
                        {{ $telegramConfigured ? 'تنظیم‌شده' : 'تنظیم‌نشده' }}
                    </span>
                </div>

                <p class="mt-3 text-[0.6875rem] leading-5 text-muted">
                    ارسال اعلان تلگرامی فقط زمانی انجام می‌شود که هر سه شرط برقرار باشد:
                    کلید فعال در فرم، توکن ربات و شناسه گفتگو در محیط.
                </p>

                <dl class="mt-3 space-y-2 text-[0.6875rem]">
                    <div class="flex items-center justify-between">
                        <dt class="text-muted">کلید تلگرام</dt>
                        <dd class="{{ $settings['telegram_enabled'] ? 'text-success' : 'text-muted' }}">
                            {{ $settings['telegram_enabled'] ? 'روشن' : 'خاموش' }}
                        </dd>
                    </div>
                    <div class="flex items-center justify-between">
                        <dt class="text-muted">اعتبارنامه‌ها</dt>
                        <dd class="{{ $telegramConfigured ? 'text-success' : 'text-muted' }}">
                            {{ $telegramConfigured ? 'موجود' : 'ناموجود' }}
                        </dd>
                    </div>
                    <div class="flex items-center justify-between">
                        <dt class="text-muted">آماده ارسال</dt>
                        <dd class="{{ $telegramReady ? 'text-success' : 'text-warning' }}">
                            {{ $telegramReady ? 'بله' : 'نه' }}
                        </dd>
                    </div>
                </dl>

                @if ($telegramLastTestedAt)
                    <p class="mt-3 border-t border-line pt-3 text-[0.6875rem] text-muted">
                        آخرین آزمون:
                        <span class="num">{{ \App\Support\Persian::digits($telegramLastTestedAt) }}</span>
                        —
                        {{ $telegramLastResult === 'sent' ? 'موفق' : 'ناموفق' }}
                    </p>
                @endif

                <form method="POST" action="{{ route('admin.monitoring.settings.telegram-test') }}" class="mt-3">
                    @csrf
                    <button type="submit" @disabled(! $telegramReady)
                            class="w-full border border-line-strong px-3 py-2 text-xs transition-colors
                                   enabled:text-muted enabled:hover:text-ink disabled:cursor-not-allowed disabled:opacity-50">
                        ارسال پیام آزمایشی
                    </button>
                </form>

                <div class="mt-4 border-t border-line pt-3">
                    <p class="text-[0.6875rem] font-medium text-ink">تنظیم در .env</p>
                    <pre class="mt-2 overflow-x-auto bg-surface p-3 text-[0.625rem] leading-5 text-ink-mute" dir="ltr">ERROR_TELEGRAM_ENABLED=true
ERROR_TELEGRAM_BOT_TOKEN=...
ERROR_TELEGRAM_CHAT_ID=...</pre>
                    <p class="mt-2 text-[0.6875rem] leading-5 text-muted">
                        توکن ربات را از <span dir="ltr">@BotFather</span> بگیرید و شناسه گفتگو را با
                        <span dir="ltr">getUpdates</span> پیدا کنید. پس از تغییر،
                        <code class="num" dir="ltr">php artisan config:clear</code> را اجرا کنید.
                    </p>
                </div>
            </div>

            <div class="border border-line bg-paper p-5 text-[0.6875rem] leading-6 text-muted">
                <h2 class="text-sm font-semibold text-ink">نگه‌داری داده</h2>
                <p class="mt-2">
                    در حال حاضر <span class="num text-ink">{{ \App\Support\Persian::digits(number_format($eventCount)) }}</span>
                    رویداد ذخیره شده است.
                    @if ($oldestEvent)
                        قدیمی‌ترین:
                        <span class="num">{{ \App\Support\Persian::digits(\Illuminate\Support\Carbon::parse($oldestEvent)->format('Y/m/d')) }}</span>
                    @endif
                </p>
                <p class="mt-2">
                    پاک‌سازی خودکار روزانه اجرا می‌شود. برای اجرای دستی:
                </p>
                <pre class="mt-2 overflow-x-auto bg-surface p-3 text-[0.625rem] text-ink-mute" dir="ltr">php artisan errors:prune --days=30</pre>
            </div>
        </div>
    </div>
@endsection

@extends('layouts.app')

@section('content')
    <div class="border-b border-line bg-surface">
        <div class="container-shop py-10 md:py-14">
            <nav aria-label="مسیر" class="text-[0.6875rem] text-muted">
                <ol class="flex items-center gap-2">
                    <li><a href="{{ route('home') }}" class="hover:text-ink">خانه</a></li>
                    <li aria-hidden="true">/</li>
                    <li class="text-ink">تماس با ما</li>
                </ol>
            </nav>

            <p class="eyebrow mt-6">ارتباط با ما</p>
            <h1 class="mt-3 text-headline font-semibold text-ink">تماس با {{ $storeName }}</h1>
            <p class="mt-3 max-w-2xl text-sm leading-7 text-muted">
                برای مشاوره انتخاب فریم، پیگیری سفارش یا هر پرسش دیگری از راه‌های زیر با ما در تماس باشید
                یا فرم پیام را پر کنید.
            </p>
        </div>
    </div>

    <div class="container-shop py-10 md:py-14">
        <div class="grid gap-10 lg:grid-cols-[20rem_1fr]">
            <aside class="space-y-6">
                <div class="border border-line bg-paper p-5">
                    <h2 class="text-sm font-semibold text-ink">اطلاعات تماس</h2>

                    @if ($channels === [])
                        <p class="mt-3 text-[0.8125rem] leading-7 text-muted">
                            اطلاعات تماس هنوز در تنظیمات فروشگاه ثبت نشده است. لطفاً از طریق فرم پیام درخواست خود را ارسال کنید.
                        </p>
                    @else
                        <dl class="mt-3 space-y-3 text-[0.8125rem]">
                            @foreach ($channels as $channel)
                                <div>
                                    <dt class="text-[0.6875rem] text-muted">{{ $channel['label'] }}</dt>
                                    <dd class="mt-0.5 text-ink">
                                        @switch($channel['label'])
                                            @case('تلفن')
                                                <a href="tel:{{ $channel['value'] }}" dir="ltr" class="num hover:text-bronze">{{ $channel['value'] }}</a>
                                                @break
                                            @case('ایمیل')
                                                <a href="mailto:{{ $channel['value'] }}" dir="ltr" class="hover:text-bronze">{{ $channel['value'] }}</a>
                                                @break
                                            @case('اینستاگرام')
                                                <a href="{{ $channel['value'] }}" target="_blank" rel="noopener noreferrer" dir="ltr" class="hover:text-bronze">{{ $channel['value'] }}</a>
                                                @break
                                            @case('واتساپ')
                                                <a href="https://wa.me/{{ \App\Support\Persian::latinDigits($channel['value']) }}" target="_blank" rel="noopener noreferrer" dir="ltr" class="num hover:text-bronze">{{ $channel['value'] }}</a>
                                                @break
                                            @default
                                                <span>{{ $channel['value'] }}</span>
                                        @endswitch
                                    </dd>
                                </div>
                            @endforeach
                        </dl>
                    @endif
                </div>

                <div class="border border-line bg-surface p-5">
                    <h2 class="text-sm font-semibold text-ink">پاسخگویی</h2>
                    <p class="mt-2 text-[0.8125rem] leading-7 text-muted">
                        پیام‌های ارسالی در پنل مدیریت ثبت می‌شوند و در اولین فرصت کاری پاسخ داده می‌شوند.
                        برای پیگیری سریع‌تر، شماره تماس خود را وارد کنید.
                    </p>
                </div>
            </aside>

            <div class="border border-line bg-paper p-5 md:p-7">
                <h2 class="text-title font-semibold text-ink">فرم پیام</h2>
                <p class="mt-2 text-[0.8125rem] text-muted">فیلدهای ستاره‌دار الزامی هستند.</p>

                @if (session('status'))
                    <div class="mt-4 border border-success/30 bg-success-wash px-4 py-3 text-sm text-success">
                        {{ session('status') }}
                    </div>
                @endif

                @if ($errors->any())
                    <div class="mt-4 border border-danger/30 bg-danger-wash px-4 py-3 text-sm text-danger">
                        <ul class="space-y-1">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('contact.store') }}" class="mt-6 space-y-4">
                    @csrf

                    {{-- Honeypot: hidden from people, tempting for bots. --}}
                    <div class="hidden" aria-hidden="true">
                        <label for="website">وب‌سایت</label>
                        <input id="website" type="text" name="website" tabindex="-1" autocomplete="off">
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <label class="block">
                            <span class="text-[0.6875rem] text-muted">نام و نام خانوادگی *</span>
                            <input type="text" name="name" required maxlength="80" value="{{ old('name') }}"
                                   class="mt-1 h-10 w-full border border-line-strong bg-paper px-3 text-sm text-ink focus:border-ink focus:outline-none">
                        </label>

                        <label class="block">
                            <span class="text-[0.6875rem] text-muted">شماره تماس</span>
                            <input type="tel" name="phone" dir="ltr" maxlength="30" value="{{ old('phone') }}"
                                   placeholder="09xxxxxxxxx"
                                   class="num mt-1 h-10 w-full border border-line-strong bg-paper px-3 text-sm text-ink placeholder:text-muted-light focus:border-ink focus:outline-none">
                        </label>

                        <label class="block">
                            <span class="text-[0.6875rem] text-muted">ایمیل</span>
                            <input type="email" name="email" dir="ltr" maxlength="190" value="{{ old('email') }}"
                                   class="mt-1 h-10 w-full border border-line-strong bg-paper px-3 text-sm text-ink focus:border-ink focus:outline-none">
                        </label>

                        <label class="block">
                            <span class="text-[0.6875rem] text-muted">موضوع</span>
                            <input type="text" name="subject" maxlength="120" value="{{ old('subject') }}"
                                   class="mt-1 h-10 w-full border border-line-strong bg-paper px-3 text-sm text-ink focus:border-ink focus:outline-none">
                        </label>
                    </div>

                    <label class="block">
                        <span class="text-[0.6875rem] text-muted">متن پیام *</span>
                        <textarea name="message" rows="7" required minlength="10" maxlength="2000"
                                  class="mt-1 w-full border border-line-strong bg-paper px-3 py-2 text-sm leading-7 text-ink focus:border-ink focus:outline-none">{{ old('message') }}</textarea>
                        <span class="mt-1 block text-[0.625rem] text-muted-light">حداقل ۱۰ و حداکثر ۲۰۰۰ کاراکتر.</span>
                    </label>

                    <p class="text-[0.625rem] leading-6 text-muted-light">
                        با ارسال این فرم، اطلاعات شما فقط برای پاسخ به همین پیام استفاده می‌شود.
                    </p>

                    <button type="submit" class="w-full bg-ink px-6 py-3 text-sm text-ivory transition-opacity hover:opacity-90 sm:w-auto">
                        ارسال پیام
                    </button>
                </form>
            </div>
        </div>
    </div>
@endsection

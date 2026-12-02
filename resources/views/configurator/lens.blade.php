@extends('layouts.app')

@section('title', 'انتخاب عدسی | '.$product->name.' | '.config('app.name'))

@section('content')
    <div class="container-shop py-8 lg:py-12">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-[0.6875rem] tracking-[0.2em] text-bronze">پیکربندی عینک طبی</p>
                <h1 class="mt-2 text-title font-semibold text-ink">نوع عدسی خود را انتخاب کنید</h1>
                <p class="mt-2 max-w-2xl text-sm leading-6 text-muted">
                    عدسی طبی اختیاری است و فقط در صورت انتخاب شما به فریم اضافه می‌شود.
                    برای خرید فریم بدون عدسی از دکمه «خرید فریم به‌تنهایی» در صفحه محصول استفاده کنید.
                </p>
            </div>

            <a href="{{ $product->path() }}" class="text-xs text-muted hover:text-ink">← بازگشت به فریم</a>
        </div>

        @include('configurator.partials.progress', ['step' => $step])
        @include('configurator.partials.flash')

        <div
            x-data="lensConfigurator(@js([
                'framePrice' => $frame['unit_price'],
                'quantity' => $frame['quantity'],
                'typePrices' => $types->mapWithKeys(fn ($type) => [$type->id => (int) $type->price])->all(),
                'typeNames' => $types->mapWithKeys(fn ($type) => [$type->id => $type->name])->all(),
                'selectedType' => (int) old('lens_type_id', $selectedTypeId ?? 0),
            ]))"
            class="mt-8 grid gap-8 lg:grid-cols-[1fr_21rem] lg:items-start lg:gap-10"
        >
            <form id="lens-form" action="{{ route('configurator.lens.store', $product) }}" method="POST">
                @csrf

                <fieldset>
                    <legend class="text-sm font-semibold tracking-wide text-ink">نوع عدسی</legend>

                    <div class="mt-4 space-y-3">
                        @foreach ($types as $type)
                            <label class="flex cursor-pointer gap-4 border bg-paper p-4 transition-colors"
                                   :class="selectedType === {{ $type->id }} ? 'border-ink' : 'border-line hover:border-line-strong'">
                                <input type="radio"
                                       name="lens_type_id"
                                       value="{{ $type->id }}"
                                       x-model.number="selectedType"
                                       class="mt-1 h-4 w-4 shrink-0 border-line-strong text-ink focus:ring-0"
                                       @checked((int) old('lens_type_id', $selectedTypeId) === $type->id)>

                                <span class="min-w-0 flex-1">
                                    <span class="flex flex-wrap items-center justify-between gap-x-4 gap-y-1">
                                        <span class="flex items-center gap-2 text-sm font-medium text-ink">
                                            <i data-lucide="eye" class="h-4 w-4 text-bronze"></i>
                                            {{ $type->name }}
                                        </span>

                                        <span class="num text-sm text-ink-mute">
                                            {{ $type->price > 0 ? \App\Support\Money::withUnit($type->price) : 'رایگان' }}
                                        </span>
                                    </span>

                                    @if ($type->description)
                                        <span class="mt-1.5 block text-xs leading-6 text-ink-mute">{{ $type->description }}</span>
                                    @endif

                                    <span class="mt-2 flex flex-wrap gap-2">
                                        @if ($type->requires_prescription)
                                            <span class="bg-bronze-wash px-2 py-0.5 text-[0.625rem] text-bronze-deep">نیازمند نسخه</span>
                                        @else
                                            <span class="bg-ivory-deep px-2 py-0.5 text-[0.625rem] text-muted">با نسخه یا بدون نسخه</span>
                                        @endif

                                        @if ($type->requires_add)
                                            <span class="bg-info-wash px-2 py-0.5 text-[0.625rem] text-info">نیازمند مقدار ADD</span>
                                        @endif
                                    </span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>

                @error('lens_type_id')
                    <p class="mt-3 text-xs text-danger">{{ $message }}</p>
                @enderror

                <div class="mt-8 flex flex-wrap items-center justify-between gap-3 border-t border-line pt-6">
                    <a href="{{ $product->path() }}" class="text-sm text-ink link-underline hover:link-underline-active">
                        بازگشت به انتخاب فریم
                    </a>

                    <button type="submit"
                            class="bg-ink px-8 py-3.5 text-sm font-medium text-ivory transition-opacity hover:opacity-90">
                        ادامه: انتخاب جنس و پوشش
                    </button>
                </div>
            </form>

            <aside class="lg:sticky lg:top-28">
                <div class="border border-line bg-paper">
                    @include('configurator.partials.frame-card')

                    <div class="p-4">
                        <h2 class="text-xs font-semibold tracking-wide text-ink">خلاصه پیکربندی</h2>

                        <dl class="mt-3 space-y-2 text-xs">
                            <div class="flex justify-between gap-3">
                                <dt class="text-muted">نوع عدسی</dt>
                                <dd class="text-end text-ink">
                                    <span x-text="typeName || 'انتخاب نشده'">انتخاب نشده</span>
                                </dd>
                            </div>

                            <div class="flex justify-between gap-3">
                                <dt class="text-muted">هزینه عدسی (هر جفت)</dt>
                                <dd class="num text-ink">
                                    <span x-text="money(typePrice)">۰</span>
                                    <span class="text-[0.6875rem] text-muted">تومان</span>
                                </dd>
                            </div>

                            <div class="flex justify-between gap-3 border-t border-line pt-2.5">
                                <dt class="text-muted">مبلغ هر جفت</dt>
                                <dd class="num text-ink">
                                    <span x-text="money(unitTotal)">{{ \App\Support\Money::format($frame['unit_price']) }}</span>
                                    <span class="text-[0.6875rem] text-muted">تومان</span>
                                </dd>
                            </div>

                            <div class="flex justify-between gap-3">
                                <dt class="text-muted">تعداد</dt>
                                <dd class="num text-ink">{{ \App\Support\Persian::digits($frame['quantity']) }}</dd>
                            </div>

                            <div class="flex justify-between gap-3 border-t border-line pt-2.5 text-sm">
                                <dt class="font-medium text-ink">جمع کل</dt>
                                <dd class="num font-semibold text-ink">
                                    <span x-text="money(total)">{{ \App\Support\Money::format($frame['unit_price'] * $frame['quantity']) }}</span>
                                    <span class="text-[0.6875rem] font-normal text-muted">تومان</span>
                                </dd>
                            </div>
                        </dl>

                        <button type="submit" form="lens-form"
                                class="mt-5 w-full bg-ink px-6 py-3 text-sm font-medium text-ivory transition-opacity hover:opacity-90">
                            ادامه
                        </button>

                        <p class="mt-3 text-[0.6875rem] leading-5 text-muted-light">
                            قیمت‌ها پیش از افزودن به سبد و در مرحله پرداخت دوباره به‌صورت سرور محاسبه می‌شوند.
                        </p>
                    </div>
                </div>
            </aside>
        </div>
    </div>
@endsection

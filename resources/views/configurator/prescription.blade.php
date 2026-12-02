@extends('layouts.app')

@section('title', 'اطلاعات نسخه | '.$product->name.' | '.config('app.name'))

@section('content')
    @php
        $rx = is_array($draftPrescription) ? $draftPrescription : [];

        $value = fn (string $eye, string $key) => old($eye.'_'.$key, data_get($rx, $eye.'.'.$key));
        $extra = fn (string $key) => old($key, data_get($rx, $key));

        $hasDraft = (bool) ($rx['with_prescription'] ?? false);
        $requiresRx = (bool) $type->requires_prescription;
        $hasSaved = $savedPrescriptions->isNotEmpty();
    @endphp

    <div class="container-shop py-8 lg:py-12">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-[0.6875rem] tracking-[0.2em] text-bronze">پیکربندی عینک طبی</p>
                <h1 class="mt-2 text-title font-semibold text-ink">اطلاعات نسخه چشم</h1>
                <p class="mt-2 max-w-2xl text-sm leading-6 text-muted">
                    عدسی <span class="font-medium text-ink">{{ $type->name }}</span> —
                    @if ($requiresRx)
                        این عدسی بدون نسخه ساخته نمی‌شود.
                    @else
                        می‌توانید نسخه ثبت کنید یا عدسی را بدون نسخه سفارش دهید.
                    @endif
                </p>
            </div>

            <a href="{{ route('configurator.options', $product) }}" class="text-xs text-muted hover:text-ink">
                ← بازگشت به جنس و پوشش
            </a>
        </div>

        @include('configurator.partials.progress', ['step' => $step])
        @include('configurator.partials.flash')

        <div class="mt-8 grid gap-8 lg:grid-cols-[1fr_21rem] lg:items-start lg:gap-10">
            <form id="prescription-form"
                  action="{{ route('configurator.prescription.store', $product) }}"
                  method="POST"
                  enctype="multipart/form-data"
                  x-data="{ withRx: {{ $requiresRx || $hasDraft ? 'true' : 'false' }}, savedId: 0 }">
                @csrf

                @if ($requiresRx)
                    <input type="hidden" name="with_prescription" value="1">
                @else
                    <div class="border border-line bg-paper p-4">
                        <label class="flex cursor-pointer items-start gap-3">
                            <input type="checkbox"
                                   name="with_prescription"
                                   value="1"
                                   x-model="withRx"
                                   class="mt-0.5 h-4 w-4 border-line-strong text-ink focus:ring-0"
                                   @checked(old('with_prescription', $hasDraft))>

                            <span>
                                <span class="block text-sm font-medium text-ink">نسخه چشم دارم</span>
                                <span class="mt-0.5 block text-xs text-muted">
                                    اگر نسخه ندارید، عدسی بدون نسخه (پلانو) ساخته می‌شود.
                                </span>
                            </span>
                        </label>
                    </div>
                @endif

                <div x-show="withRx" x-cloak>
                    @if ($hasSaved && $requiresRx)
                        <fieldset class="mt-6 border border-line bg-paper p-4">
                            <legend class="px-1 text-sm font-semibold text-ink">نسخه‌های ذخیره‌شده</legend>

                            <div class="mt-3 space-y-2">
                                @foreach ($savedPrescriptions as $saved)
                                    <label class="flex cursor-pointer items-center gap-3 border border-line px-3 py-2 text-sm">
                                        <input type="radio"
                                               name="prescription_id"
                                               value="{{ $saved->id }}"
                                               x-model.number="savedId"
                                               class="h-4 w-4 border-line-strong text-ink focus:ring-0">

                                        <span class="min-w-0 flex-1">
                                            <span class="num block text-ink">{{ $saved->label() }}</span>
                                            <span class="mt-0.5 block text-[0.6875rem] text-muted">
                                                ثبت‌شده در {{ \App\Support\Persian::digits($saved->created_at?->format('Y/m/d') ?? '—') }}
                                                @if ($saved->hasFile())
                                                    · دارای فایل نسخه
                                                @endif
                                            </span>
                                        </span>
                                    </label>
                                @endforeach

                                <label class="flex cursor-pointer items-center gap-3 border border-line px-3 py-2 text-sm">
                                    <input type="radio"
                                           name="prescription_id"
                                           value=""
                                           x-model.number="savedId"
                                           class="h-4 w-4 border-line-strong text-ink focus:ring-0">

                                    <span class="text-ink">ثبت نسخه جدید</span>
                                </label>
                            </div>
                        </fieldset>
                    @endif

                    <fieldset class="mt-6" x-show="savedId === 0">
                        <legend class="text-sm font-semibold tracking-wide text-ink">مقادیر نسخه</legend>

                        <div class="mt-4 grid gap-6 sm:grid-cols-2">
                            @foreach (['od' => 'چشم راست (OD)', 'os' => 'چشم چپ (OS)'] as $eye => $eyeLabel)
                                <div class="border border-line bg-paper p-4">
                                    <p class="text-xs font-semibold text-ink">{{ $eyeLabel }}</p>

                                    <div class="mt-3 grid grid-cols-3 gap-2">
                                        <div>
                                            <label for="{{ $eye }}-sph" class="block text-[0.625rem] text-muted">SPH</label>
                                            <input id="{{ $eye }}-sph"
                                                   type="text"
                                                   inputmode="decimal"
                                                   dir="ltr"
                                                   name="{{ $eye }}_sph"
                                                   value="{{ $value($eye, 'sph') }}"
                                                   placeholder="0.00"
                                                   class="num mt-1 w-full border border-line-strong bg-paper px-2 py-1.5 text-center text-sm focus:border-ink focus:outline-none">
                                        </div>

                                        <div>
                                            <label for="{{ $eye }}-cyl" class="block text-[0.625rem] text-muted">CYL</label>
                                            <input id="{{ $eye }}-cyl"
                                                   type="text"
                                                   inputmode="decimal"
                                                   dir="ltr"
                                                   name="{{ $eye }}_cyl"
                                                   value="{{ $value($eye, 'cyl') }}"
                                                   placeholder="0.00"
                                                   class="num mt-1 w-full border border-line-strong bg-paper px-2 py-1.5 text-center text-sm focus:border-ink focus:outline-none">
                                        </div>

                                        <div>
                                            <label for="{{ $eye }}-axis" class="block text-[0.625rem] text-muted">AXIS</label>
                                            <input id="{{ $eye }}-axis"
                                                   type="text"
                                                   inputmode="numeric"
                                                   dir="ltr"
                                                   name="{{ $eye }}_axis"
                                                   value="{{ $value($eye, 'axis') }}"
                                                   placeholder="0"
                                                   class="num mt-1 w-full border border-line-strong bg-paper px-2 py-1.5 text-center text-sm focus:border-ink focus:outline-none">
                                        </div>
                                    </div>

                                    @error($eye.'_sph') <p class="mt-1.5 text-[0.625rem] text-danger">{{ $message }}</p> @enderror
                                    @error($eye.'_cyl') <p class="mt-1 text-[0.625rem] text-danger">{{ $message }}</p> @enderror
                                    @error($eye.'_axis') <p class="mt-1 text-[0.625rem] text-danger">{{ $message }}</p> @enderror
                                </div>
                            @endforeach
                        </div>

                        <div class="mt-4 grid gap-4 sm:grid-cols-2">
                            @if ($type->requires_add)
                                <div>
                                    <label for="addition" class="block text-xs text-muted">ADD (افزودنی)</label>
                                    <input id="addition"
                                           type="text"
                                           inputmode="decimal"
                                           dir="ltr"
                                           name="addition"
                                           value="{{ $extra('addition') }}"
                                           placeholder="2.00"
                                           class="num mt-1.5 w-full border border-line-strong bg-paper px-3 py-2 text-sm focus:border-ink focus:outline-none">
                                    @error('addition') <p class="mt-1 text-[0.625rem] text-danger">{{ $message }}</p> @enderror
                                </div>
                            @endif

                            <div>
                                <label for="pd" class="block text-xs text-muted">PD (فاصله مردمک‌ها)</label>
                                <input id="pd"
                                       type="text"
                                       inputmode="decimal"
                                       dir="ltr"
                                       name="pd"
                                       value="{{ $extra('pd') }}"
                                       placeholder="63"
                                       class="num mt-1.5 w-full border border-line-strong bg-paper px-3 py-2 text-sm focus:border-ink focus:outline-none">
                                @error('pd') <p class="mt-1 text-[0.625rem] text-danger">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        <div class="mt-4">
                            <label for="prescription_file" class="block text-xs text-muted">
                                تصویر یا PDF نسخه (اختیاری)
                            </label>
                            <input id="prescription_file"
                                   type="file"
                                   name="prescription_file"
                                   accept="image/jpeg,image/png,image/webp,application/pdf"
                                   class="mt-1.5 block w-full border border-line-strong bg-paper px-3 py-2 text-xs file:me-3 file:border-0 file:bg-ivory-deep file:px-3 file:py-1 file:text-xs file:text-ink">
                            <p class="mt-1 text-[0.625rem] text-muted-light">
                                فرمت‌های مجاز: JPG، PNG، WebP یا PDF — حداکثر ۵ مگابایت.
                                @if (data_get($rx, 'has_file'))
                                    فایل قبلی «{{ data_get($rx, 'file_name') }}» ثبت شده است.
                                @endif
                            </p>
                            @error('prescription_file') <p class="mt-1 text-[0.625rem] text-danger">{{ $message }}</p> @enderror
                        </div>

                        <div class="mt-4">
                            <label for="prescription_notes" class="block text-xs text-muted">توضیح برای عدسی‌ساز (اختیاری)</label>
                            <textarea id="prescription_notes"
                                      name="prescription_notes"
                                      rows="2"
                                      maxlength="500"
                                      class="mt-1.5 w-full border border-line-strong bg-paper px-3 py-2 text-sm focus:border-ink focus:outline-none">{{ $extra('notes') }}</textarea>
                            @error('prescription_notes') <p class="mt-1 text-[0.625rem] text-danger">{{ $message }}</p> @enderror
                        </div>

                        @auth
                            <div class="mt-4 border border-line bg-ivory-deep/40 px-3 py-2.5">
                                <label class="flex cursor-pointer items-start gap-2.5">
                                    <input type="checkbox"
                                           name="save_prescription"
                                           value="1"
                                           class="mt-0.5 h-4 w-4 border-line-strong text-ink focus:ring-0"
                                           @checked(old('save_prescription', true))>

                                    <span class="text-xs leading-6 text-ink">
                                        این نسخه برای خریدهای بعدی ذخیره شود
                                    </span>
                                </label>

                                @if ($savedPrescriptions->count() === 0)
                                    <input type="hidden" name="make_default" value="1">
                                @else
                                    <label class="mt-1 flex cursor-pointer items-start gap-2.5 ps-7">
                                        <input type="checkbox"
                                               name="make_default"
                                               value="1"
                                               class="mt-0.5 h-4 w-4 border-line-strong text-ink focus:ring-0">

                                        <span class="text-[0.6875rem] leading-6 text-muted">به‌عنوان نسخه پیش‌فرض حساب من</span>
                                    </label>
                                @endif
                            </div>
                        @else
                            <p class="mt-4 border border-line bg-ivory-deep/40 px-3 py-2.5 text-[0.6875rem] leading-6 text-muted">
                                برای ذخیره نسخه و استفاده دوباره در خریدهای بعدی
                                <a href="{{ route('login') }}" class="text-bronze hover:underline">وارد حساب</a> شوید.
                            </p>
                        @endauth
                    </fieldset>
                </div>

                <div class="mt-8 flex flex-wrap items-center justify-between gap-3 border-t border-line pt-6">
                    <a href="{{ route('configurator.options', $product) }}"
                       class="text-sm text-ink link-underline hover:link-underline-active">
                        بازگشت
                    </a>

                    <button type="submit"
                            class="bg-ink px-8 py-3.5 text-sm font-medium text-ivory transition-opacity hover:opacity-90">
                        ادامه: بازبینی سفارش
                    </button>
                </div>
            </form>

            <aside class="lg:sticky lg:top-28">
                <div class="border border-line bg-paper">
                    @include('configurator.partials.frame-card')

                    <div class="p-4">
                        <h2 class="text-xs font-semibold tracking-wide text-ink">عدسی انتخاب‌شده</h2>

                        <dl class="mt-3 space-y-2 text-xs">
                            <div class="flex justify-between gap-3">
                                <dt class="text-muted">نوع عدسی</dt>
                                <dd class="text-ink">{{ $type->name }}</dd>
                            </div>

                            <div class="flex justify-between gap-3">
                                <dt class="text-muted">نیازمند نسخه</dt>
                                <dd class="text-ink">{{ $requiresRx ? 'بله' : 'خیر' }}</dd>
                            </div>

                            @if ($type->requires_add)
                                <div class="flex justify-between gap-3">
                                    <dt class="text-muted">مقدار ADD</dt>
                                    <dd class="text-ink">الزامی</dd>
                                </div>
                            @endif

                            <div class="flex justify-between gap-3 border-t border-line pt-2.5">
                                <dt class="text-muted">مبلغ هر جفت</dt>
                                <dd class="num text-ink">
                                    {{ \App\Support\Money::format($frame['unit_price'] + (int) $type->price) }}
                                    <span class="text-[0.6875rem] text-muted">تومان</span>
                                </dd>
                            </div>
                        </dl>

                        <p class="mt-3 text-[0.6875rem] leading-5 text-muted-light">
                            مبلغ نهایی با احتساب جنس و پوشش‌های انتخابی در مرحله بازبینی نمایش داده می‌شود.
                        </p>
                    </div>
                </div>
            </aside>
        </div>
    </div>
@endsection

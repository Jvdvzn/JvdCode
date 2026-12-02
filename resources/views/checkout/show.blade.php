@extends('layouts.app')

@section('title', 'پرداخت | '.config('app.name'))

@php
    $default = $defaultAddress;
@endphp

@section('content')
    <div class="container-shop py-12">
        <h1 class="text-headline font-semibold text-ink">تکمیل سفارش</h1>

        <form
            action="{{ route('checkout.place') }}"
            method="POST"
            class="mt-10"
            x-data='{
                method: @json(array_key_first($shippingMethods)),
                fees: @json(collect($shippingMethods)->map->applied_fee),
                base: {{ max(0, $subtotal - $discount) }}
            }'
        >
            @csrf

            <div class="grid gap-10 lg:grid-cols-[1fr_22rem]">

                {{-- Contact + address --}}
                <div class="space-y-10">
                    <section aria-labelledby="contact-heading">
                        <h2 id="contact-heading" class="text-sm font-semibold tracking-wide text-ink">اطلاعات تماس</h2>

                        <div class="mt-4 grid gap-4 sm:grid-cols-2">
                            <div>
                                <label for="email" class="block text-xs text-muted">ایمیل</label>
                                <input id="email" type="email" name="email" required dir="ltr"
                                       value="{{ old('email', auth()->user()?->email) }}"
                                       class="mt-1.5 w-full border border-line-strong bg-paper px-3 py-2.5 text-sm focus:border-ink focus:outline-none">
                                @error('email') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <label for="phone" class="block text-xs text-muted">شماره موبایل</label>
                                <input id="phone" type="tel" name="phone" required dir="ltr" inputmode="numeric"
                                       value="{{ old('phone', auth()->user()?->phone) }}" placeholder="09xxxxxxxxx"
                                       class="num mt-1.5 w-full border border-line-strong bg-paper px-3 py-2.5 text-sm focus:border-ink focus:outline-none">
                                @error('phone') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                            </div>
                        </div>
                    </section>

                    <section aria-labelledby="address-heading">
                        <h2 id="address-heading" class="text-sm font-semibold tracking-wide text-ink">آدرس تحویل</h2>

                        @if ($addresses->isNotEmpty())
                            <div class="mt-4 space-y-2">
                                @foreach ($addresses as $address)
                                    @php
                                        $addressPayload = [
                                            'first_name' => $address->first_name,
                                            'last_name' => $address->last_name,
                                            'phone' => $address->phone,
                                            'province' => $address->province,
                                            'city' => $address->city,
                                            'postal_code' => $address->postal_code,
                                            'address' => $address->address,
                                        ];
                                    @endphp

                                    <label class="flex cursor-pointer items-start gap-3 border border-line-strong bg-paper p-4 transition-colors hover:border-ink">
                                        <input type="radio" name="saved_address" value="{{ $address->id }}" class="mt-1 h-3.5 w-3.5 text-ink focus:ring-0"
                                               data-address="{{ json_encode($addressPayload, JSON_UNESCAPED_UNICODE) }}"
                                               @checked($default && $default->id === $address->id)>
                                        <span class="text-xs leading-relaxed text-ink-mute">{{ $address->formatted() }}</span>
                                    </label>
                                @endforeach
                            </div>
                        @endif

                        <div class="mt-5 grid gap-4 sm:grid-cols-2">
                            <div>
                                <label for="first_name" class="block text-xs text-muted">نام</label>
                                <input id="first_name" type="text" name="first_name" required
                                       value="{{ old('first_name', $default?->first_name ?? auth()->user()?->name) }}"
                                       class="mt-1.5 w-full border border-line-strong bg-paper px-3 py-2.5 text-sm focus:border-ink focus:outline-none">
                                @error('first_name') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <label for="last_name" class="block text-xs text-muted">نام خانوادگی</label>
                                <input id="last_name" type="text" name="last_name"
                                       value="{{ old('last_name', $default?->last_name) }}"
                                       class="mt-1.5 w-full border border-line-strong bg-paper px-3 py-2.5 text-sm focus:border-ink focus:outline-none">
                                @error('last_name') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <label for="province" class="block text-xs text-muted">استان</label>
                                <select id="province" name="province" required
                                        class="mt-1.5 w-full border border-line-strong bg-paper px-3 py-2.5 text-sm focus:border-ink focus:outline-none">
                                    <option value="">انتخاب کنید</option>
                                    @foreach ($provinces as $value => $label)
                                        <option value="{{ $value }}" @selected(old('province', $default?->province) === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                @error('province') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <label for="city" class="block text-xs text-muted">شهر</label>
                                <input id="city" type="text" name="city" required
                                       value="{{ old('city', $default?->city) }}"
                                       class="mt-1.5 w-full border border-line-strong bg-paper px-3 py-2.5 text-sm focus:border-ink focus:outline-none">
                                @error('city') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                            </div>

                            <div class="sm:col-span-2">
                                <label for="address" class="block text-xs text-muted">نشانی کامل</label>
                                <textarea id="address" name="address" rows="3" required
                                          class="mt-1.5 w-full border border-line-strong bg-paper px-3 py-2.5 text-sm focus:border-ink focus:outline-none">{{ old('address', $default?->address) }}</textarea>
                                @error('address') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <label for="postal_code" class="block text-xs text-muted">کد پستی (اختیاری)</label>
                                <input id="postal_code" type="text" name="postal_code" dir="ltr" inputmode="numeric"
                                       value="{{ old('postal_code', $default?->postal_code) }}"
                                       class="num mt-1.5 w-full border border-line-strong bg-paper px-3 py-2.5 text-sm focus:border-ink focus:outline-none">
                                @error('postal_code') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                            </div>
                        </div>
                    </section>

                    <section aria-labelledby="shipping-heading">
                        <h2 id="shipping-heading" class="text-sm font-semibold tracking-wide text-ink">روش ارسال</h2>

                        <div class="mt-4 space-y-2">
                            @foreach ($shippingMethods as $key => $method)
                                <label class="flex cursor-pointer items-center justify-between gap-3 border p-4 transition-colors"
                                       :class="method === '{{ $key }}' ? 'border-ink bg-surface' : 'border-line-strong hover:border-ink'">
                                    <span class="flex items-center gap-3">
                                        <input type="radio" name="shipping_method" value="{{ $key }}" x-model="method" required
                                               class="h-3.5 w-3.5 text-ink focus:ring-0">
                                        <span>
                                            <span class="block text-sm text-ink">{{ $method['label'] }}</span>
                                            @if (! empty($method['eta']))
                                                <span class="mt-0.5 block text-[0.6875rem] text-muted">{{ $method['eta'] }}</span>
                                            @endif
                                        </span>
                                    </span>

                                    <span class="num text-sm text-ink-mute">
                                        @if ($method['applied_fee'] === 0)
                                            رایگان
                                        @else
                                            {{ \App\Support\Money::format($method['applied_fee']) }}
                                        @endif
                                    </span>
                                </label>
                            @endforeach
                        </div>

                        @error('shipping_method') <p class="mt-2 text-xs text-danger">{{ $message }}</p> @enderror
                    </section>

                    <section aria-labelledby="note-heading">
                        <h2 id="note-heading" class="text-sm font-semibold tracking-wide text-ink">یادداشت سفارش (اختیاری)</h2>
                        <textarea name="customer_note" rows="3"
                                  class="mt-3 w-full border border-line-strong bg-paper px-3 py-2.5 text-sm focus:border-ink focus:outline-none">{{ old('customer_note') }}</textarea>
                    </section>
                </div>

                {{-- Summary --}}
                <aside class="lg:sticky lg:top-28 lg:self-start">
                    <div class="border border-line bg-paper p-6">
                        <h2 class="text-sm font-semibold tracking-wide text-ink">سفارش شما</h2>

                        <ul class="mt-4 max-h-64 space-y-3 overflow-y-auto">
                            @foreach ($items as $item)
                                <li class="flex items-center gap-3">
                                    <img src="{{ $item->product?->thumbnailUrl() ?? asset('images/placeholder-product.svg') }}"
                                         alt="" class="h-14 w-12 shrink-0 bg-surface object-cover">
                                    <div class="min-w-0 flex-1">
                                        <p class="truncate text-xs text-ink">{{ $item->product?->name }}</p>

                                        @if (\App\Support\FrameConfiguration::hasLenses($item->configuration))
                                            <p class="mt-0.5 truncate text-[0.625rem] text-bronze">
                                                {{ data_get($item->configuration, 'lens.type.name') }}
                                                @if (data_get($item->configuration, 'lens.material.name'))
                                                    · {{ data_get($item->configuration, 'lens.material.name') }}
                                                @endif
                                            </p>
                                        @endif

                                        <p class="num mt-0.5 text-[0.6875rem] text-muted">
                                            {{ \App\Support\Persian::digits($item->quantity) }} ×
                                            {{ \App\Support\Money::format((int) $item->unit_price) }}
                                        </p>
                                    </div>
                                </li>
                            @endforeach
                        </ul>

                        <dl class="mt-5 space-y-2.5 border-t border-line pt-5 text-sm">
                            <div class="flex justify-between">
                                <dt class="text-muted">جمع کالاها</dt>
                                <dd class="num text-ink">{{ \App\Support\Money::format($subtotal) }}</dd>
                            </div>

                            @if ($discount > 0)
                                <div class="flex justify-between">
                                    <dt class="text-muted">تخفیف</dt>
                                    <dd class="num text-success">− {{ \App\Support\Money::format($discount) }}</dd>
                                </div>
                            @endif

                            <div class="flex justify-between">
                                <dt class="text-muted">ارسال</dt>
                                <dd class="num text-ink"
                                    x-text="fees[method] === 0 ? 'رایگان' : new Intl.NumberFormat('fa-IR').format(fees[method])"></dd>
                            </div>

                            <div class="flex justify-between border-t border-line pt-2.5">
                                <dt class="font-medium text-ink">مبلغ قابل پرداخت</dt>
                                <dd class="num font-semibold text-ink"
                                    x-text="new Intl.NumberFormat('fa-IR').format(base + (fees[method] ?? 0))"></dd>
                            </div>
                        </dl>

                        <input type="hidden" name="coupon_code" value="{{ $coupon?->code }}">

                        @error('checkout')
                            <p class="mt-3 border border-danger/30 bg-danger-wash px-3 py-2 text-xs text-danger">{{ $message }}</p>
                        @enderror

                        <button type="submit"
                                class="mt-5 block w-full bg-ink px-6 py-3.5 text-sm font-medium text-ivory transition-opacity hover:opacity-90">
                            ثبت سفارش و پرداخت
                        </button>

                        <p class="mt-3 text-[0.6875rem] leading-relaxed text-muted-light">
                            با ثبت سفارش، مبلغ نهایی به‌صورت سرور محاسبه و به درگاه بانکی هدایت می‌شوید.
                        </p>
                    </div>
                </aside>
            </div>
        </form>
    </div>

    @push('scripts')
        <script>
            // Copy a saved address into the form fields when it is selected.
            document.querySelectorAll('input[name="saved_address"]').forEach((radio) => {
                radio.addEventListener('change', () => {
                    const data = JSON.parse(radio.dataset.address || '{}');

                    Object.entries(data).forEach(([key, value]) => {
                        const field = document.querySelector(`[name="${key}"]`);

                        if (field && value !== null) {
                            field.value = value;
                        }
                    });
                });
            });
        </script>
    @endpush
@endsection

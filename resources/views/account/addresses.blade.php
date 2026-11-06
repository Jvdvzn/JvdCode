@extends('layouts.account')

@section('title', 'آدرس‌ها | '.config('app.name'))

@section('account')
    <div class="flex flex-wrap items-center justify-between gap-4">
        <h1 class="text-title font-semibold text-ink">آدرس‌های من</h1>

        <button type="button"
                class="bg-ink px-5 py-2.5 text-sm text-ivory transition-opacity hover:opacity-90"
                x-data
                @click="$dispatch('open-address-form')">
            افزودن آدرس
        </button>
    </div>

    @if ($addresses->isEmpty())
        <div class="mt-8 border border-line bg-paper py-16 text-center">
            <i data-lucide="map-pin" class="mx-auto h-9 w-9 text-line-strong"></i>
            <p class="mt-4 text-sm text-muted">هنوز آدرسی ثبت نکرده‌اید.</p>
        </div>
    @else
        <ul class="mt-8 grid gap-4 sm:grid-cols-2">
            @foreach ($addresses as $address)
                <li class="border border-line bg-paper p-5">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            @if ($address->label)
                                <p class="text-sm font-medium text-ink">{{ $address->label }}</p>
                            @endif
                            <p class="mt-1 text-xs text-muted">{{ $address->first_name }} {{ $address->last_name }}</p>
                        </div>

                        @if ($address->is_default)
                            <span class="bg-ivory-deep px-2 py-0.5 text-[0.625rem] text-ink">پیش‌فرض</span>
                        @endif
                    </div>

                    <p class="mt-3 text-xs leading-6 text-ink-mute">{{ $address->formatted() }}</p>
                    <p class="num mt-2 text-xs text-muted">{{ $address->phone }}</p>

                    <div class="mt-4 flex items-center gap-3 border-t border-line pt-3">
                        <form action="{{ route('account.addresses.destroy', $address) }}" method="POST">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-xs text-muted transition-colors hover:text-danger">
                                حذف
                            </button>
                        </form>

                        @unless ($address->is_default)
                            <form action="{{ route('account.addresses.update', $address) }}" method="POST">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="first_name" value="{{ $address->first_name }}">
                                <input type="hidden" name="last_name" value="{{ $address->last_name }}">
                                <input type="hidden" name="phone" value="{{ $address->phone }}">
                                <input type="hidden" name="province" value="{{ $address->province }}">
                                <input type="hidden" name="city" value="{{ $address->city }}">
                                <input type="hidden" name="postal_code" value="{{ $address->postal_code }}">
                                <input type="hidden" name="address" value="{{ $address->address }}">
                                <input type="hidden" name="is_default" value="1">
                                <button type="submit" class="text-xs text-bronze hover:underline">
                                    انتخاب به‌عنوان پیش‌فرض
                                </button>
                            </form>
                        @endunless
                    </div>
                </li>
            @endforeach
        </ul>
    @endif

    {{-- New address --}}
    <div x-data="{ open: false }" @open-address-form.window="open = true" class="mt-8">
        <div x-show="open" x-cloak x-transition.opacity class="border border-line bg-paper p-6">
            <div class="flex items-center justify-between">
                <h2 class="text-sm font-semibold text-ink">آدرس جدید</h2>
                <button type="button" @click="open = false" class="text-muted hover:text-ink" aria-label="بستن">
                    <i data-lucide="x" class="h-4 w-4"></i>
                </button>
            </div>

            <form action="{{ route('account.addresses.store') }}" method="POST" class="mt-5">
                @csrf

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="label" class="block text-xs text-muted">عنوان (اختیاری)</label>
                        <input id="label" type="text" name="label" placeholder="خانه، محل کار…"
                               class="mt-1.5 w-full border border-line-strong bg-paper px-3 py-2.5 text-sm focus:border-ink focus:outline-none">
                    </div>

                    <div>
                        <label for="first_name" class="block text-xs text-muted">نام</label>
                        <input id="first_name" type="text" name="first_name" required value="{{ auth()->user()->name }}"
                               class="mt-1.5 w-full border border-line-strong bg-paper px-3 py-2.5 text-sm focus:border-ink focus:outline-none">
                    </div>

                    <div>
                        <label for="last_name" class="block text-xs text-muted">نام خانوادگی</label>
                        <input id="last_name" type="text" name="last_name"
                               class="mt-1.5 w-full border border-line-strong bg-paper px-3 py-2.5 text-sm focus:border-ink focus:outline-none">
                    </div>

                    <div>
                        <label for="phone" class="block text-xs text-muted">شماره موبایل</label>
                        <input id="phone" type="tel" name="phone" required dir="ltr" value="{{ auth()->user()->phone }}"
                               class="num mt-1.5 w-full border border-line-strong bg-paper px-3 py-2.5 text-sm focus:border-ink focus:outline-none">
                    </div>

                    <div>
                        <label for="province" class="block text-xs text-muted">استان</label>
                        <input id="province" type="text" name="province" required
                               class="mt-1.5 w-full border border-line-strong bg-paper px-3 py-2.5 text-sm focus:border-ink focus:outline-none">
                    </div>

                    <div>
                        <label for="city" class="block text-xs text-muted">شهر</label>
                        <input id="city" type="text" name="city" required
                               class="mt-1.5 w-full border border-line-strong bg-paper px-3 py-2.5 text-sm focus:border-ink focus:outline-none">
                    </div>

                    <div>
                        <label for="postal_code" class="block text-xs text-muted">کد پستی</label>
                        <input id="postal_code" type="text" name="postal_code" dir="ltr" inputmode="numeric"
                               class="num mt-1.5 w-full border border-line-strong bg-paper px-3 py-2.5 text-sm focus:border-ink focus:outline-none">
                    </div>

                    <div class="sm:col-span-2">
                        <label for="address" class="block text-xs text-muted">نشانی کامل</label>
                        <textarea id="address" name="address" rows="3" required
                                  class="mt-1.5 w-full border border-line-strong bg-paper px-3 py-2.5 text-sm focus:border-ink focus:outline-none"></textarea>
                    </div>
                </div>

                <label class="mt-4 flex cursor-pointer items-center gap-2 text-xs text-muted">
                    <input type="checkbox" name="is_default" value="1"
                           class="h-3.5 w-3.5 rounded-none border-line-strong text-ink focus:ring-0">
                    این آدرس پیش‌فرض باشد
                </label>

                <button type="submit"
                        class="mt-5 bg-ink px-6 py-2.5 text-sm text-ivory transition-opacity hover:opacity-90">
                    ذخیره آدرس
                </button>
            </form>
        </div>
    </div>
@endsection

@extends('layouts.app')

@section('title', 'بازبینی سفارش | '.$product->name.' | '.config('app.name'))

@section('content')
    @php
        $frameData = (array) data_get($configuration, 'frame', []);
        $pricing = (array) data_get($configuration, 'pricing', []);
        $prescriptionRows = \App\Support\FrameConfiguration::prescriptionRows($configuration);
        $prescriptionMeta = \App\Support\FrameConfiguration::prescriptionMeta($configuration);
        $hasPrescription = \App\Support\FrameConfiguration::hasPrescription($configuration);

        $frameUnit = (int) ($pricing['frame_unit'] ?? $frame['unit_price']);
        $lensUnit = (int) ($pricing['lens_unit'] ?? 0);
        $unitTotal = (int) ($pricing['unit_total'] ?? $frameUnit + $lensUnit);
        $quantity = (int) ($pricing['quantity'] ?? $frame['quantity']);
        $lineTotal = (int) ($pricing['line_total'] ?? $unitTotal * $quantity);
    @endphp

    <div class="container-shop py-8 lg:py-12">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-[0.6875rem] tracking-[0.2em] text-bronze">پیکربندی عینک طبی</p>
                <h1 class="mt-2 text-title font-semibold text-ink">بازبینی نهایی سفارش</h1>
                <p class="mt-2 max-w-2xl text-sm leading-6 text-muted">
                    مشخصات فریم، عدسی و نسخه را بررسی کنید. پس از افزودن به سبد، امکان ویرایش گزینه‌ها از سبد خرید وجود دارد.
                </p>
            </div>

            <a href="{{ route('configurator.prescription', $product) }}" class="text-xs text-muted hover:text-ink">
                ← بازگشت به اطلاعات نسخه
            </a>
        </div>

        @include('configurator.partials.progress', ['step' => $step])
        @include('configurator.partials.flash')

        <div class="mt-8 grid gap-8 lg:grid-cols-[1fr_21rem] lg:items-start lg:gap-10">
            <div class="space-y-4">
                {{-- Frame --}}
                <section class="border border-line bg-paper">
                    <h2 class="border-b border-line px-4 py-3 text-xs font-semibold tracking-wide text-ink">فریم</h2>

                    <div class="flex gap-4 p-4">
                        <img src="{{ $frameData['image'] ?? $product->thumbnailUrl() }}"
                             alt="{{ $frameData['name'] ?? $product->name }}"
                             class="h-24 w-20 shrink-0 bg-surface object-cover">

                        <div class="min-w-0 flex-1 text-xs">
                            <p class="text-sm font-medium text-ink">{{ $frameData['name'] ?? $product->name }}</p>

                            <dl class="mt-2 space-y-1">
                                @if (! empty($frameData['color']))
                                    <div class="flex gap-1.5">
                                        <dt class="text-muted-light">رنگ:</dt>
                                        <dd class="flex items-center gap-1.5 text-ink-mute">
                                            @if (! empty($frameData['color_hex']))
                                                <span class="inline-block h-3 w-3 rounded-full border border-line-strong"
                                                      style="background-color: {{ $frameData['color_hex'] }}"></span>
                                            @endif
                                            {{ $frameData['color'] }}
                                        </dd>
                                    </div>
                                @endif

                                @if (! empty($frameData['size']))
                                    <div class="flex gap-1.5">
                                        <dt class="text-muted-light">سایز:</dt>
                                        <dd class="num text-ink-mute">{{ \App\Support\Persian::digits($frameData['size']) }}</dd>
                                    </div>
                                @endif

                                @if (! empty($frameData['sku']))
                                    <div class="flex gap-1.5">
                                        <dt class="text-muted-light">کد کالا:</dt>
                                        <dd class="num text-ink-mute">{{ $frameData['sku'] }}</dd>
                                    </div>
                                @endif

                                <div class="flex gap-1.5">
                                    <dt class="text-muted-light">تعداد:</dt>
                                    <dd class="num text-ink-mute">{{ \App\Support\Persian::digits($quantity) }}</dd>
                                </div>
                            </dl>
                        </div>
                    </div>
                </section>

                {{-- Lenses --}}
                <section class="border border-line bg-paper">
                    <h2 class="border-b border-line px-4 py-3 text-xs font-semibold tracking-wide text-ink">عدسی</h2>

                    <dl class="divide-y divide-line px-4 text-xs">
                        <div class="flex justify-between gap-4 py-2.5">
                            <dt class="text-muted">نوع عدسی</dt>
                            <dd class="text-ink">{{ $type->name }}</dd>
                        </div>

                        <div class="flex justify-between gap-4 py-2.5">
                            <dt class="text-muted">جنس عدسی</dt>
                            <dd class="text-ink">{{ $material?->name ?? '—' }}</dd>
                        </div>

                        <div class="flex justify-between gap-4 py-2.5">
                            <dt class="shrink-0 text-muted">پوشش‌ها</dt>
                            <dd class="text-end text-ink">
                                @if ($coatings->isEmpty())
                                    بدون پوشش اضافی
                                @else
                                    {{ $coatings->pluck('name')->implode('، ') }}
                                @endif
                            </dd>
                        </div>
                    </dl>
                </section>

                {{-- Prescription --}}
                <section class="border border-line bg-paper">
                    <h2 class="border-b border-line px-4 py-3 text-xs font-semibold tracking-wide text-ink">نسخه چشم</h2>

                    @if (! $hasPrescription)
                        <p class="px-4 py-4 text-xs leading-6 text-muted">
                            عدسی بدون نسخه (پلانو) سفارش داده می‌شود.
                        </p>
                    @else
                        <div class="px-4 py-4">
                            <table class="num w-full text-xs">
                                <thead class="text-muted-light">
                                    <tr>
                                        <th class="py-1 text-start font-normal">چشم</th>
                                        <th class="py-1 text-start font-normal">SPH</th>
                                        <th class="py-1 text-start font-normal">CYL</th>
                                        <th class="py-1 text-start font-normal">AXIS</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($prescriptionRows as $row)
                                        <tr>
                                            <td class="py-1 text-ink">{{ $row['eye'] }}</td>
                                            <td class="py-1 text-ink-mute">{{ $row['sph'] }}</td>
                                            <td class="py-1 text-ink-mute">{{ $row['cyl'] }}</td>
                                            <td class="py-1 text-ink-mute">{{ $row['axis'] }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>

                            @if ($prescriptionMeta['addition'] || $prescriptionMeta['pd'] || $prescriptionMeta['file_name'] || $prescriptionMeta['notes'])
                                <dl class="mt-3 space-y-1 text-xs">
                                    @if ($prescriptionMeta['addition'])
                                        <div class="flex gap-1.5">
                                            <dt class="text-muted-light">ADD:</dt>
                                            <dd class="num text-ink-mute">{{ $prescriptionMeta['addition'] }}</dd>
                                        </div>
                                    @endif

                                    @if ($prescriptionMeta['pd'])
                                        <div class="flex gap-1.5">
                                            <dt class="text-muted-light">PD:</dt>
                                            <dd class="num text-ink-mute">{{ $prescriptionMeta['pd'] }}</dd>
                                        </div>
                                    @endif

                                    @if ($prescriptionMeta['file_name'])
                                        <div class="flex gap-1.5">
                                            <dt class="text-muted-light">فایل نسخه:</dt>
                                            <dd class="text-ink-mute">{{ $prescriptionMeta['file_name'] }}</dd>
                                        </div>
                                    @endif

                                    @if ($prescriptionMeta['notes'])
                                        <div class="flex gap-1.5">
                                            <dt class="text-muted-light">توضیح:</dt>
                                            <dd class="text-ink-mute">{{ $prescriptionMeta['notes'] }}</dd>
                                        </div>
                                    @endif
                                </dl>
                            @endif
                        </div>
                    @endif
                </section>
            </div>

            {{-- Price breakdown --}}
            <aside class="lg:sticky lg:top-28">
                <div class="border border-line bg-paper p-4">
                    <h2 class="text-xs font-semibold tracking-wide text-ink">تفکیک قیمت</h2>

                    <dl class="mt-3 space-y-2 text-xs">
                        <div class="flex justify-between gap-3">
                            <dt class="text-muted">قیمت فریم</dt>
                            <dd class="num text-ink">
                                <span>{{ \App\Support\Money::format($frameUnit) }}</span>
                                <span class="text-[0.6875rem] text-muted">تومان</span>
                            </dd>
                        </div>

                        <div class="flex justify-between gap-3">
                            <dt class="text-muted">هزینه عدسی</dt>
                            <dd class="num text-ink">
                                <span>{{ \App\Support\Money::format($lensUnit) }}</span>
                                <span class="text-[0.6875rem] text-muted">تومان</span>
                            </dd>
                        </div>

                        <div class="flex justify-between gap-3 border-t border-line pt-2.5">
                            <dt class="text-muted">مبلغ هر جفت</dt>
                            <dd class="num text-ink">
                                <span>{{ \App\Support\Money::format($unitTotal) }}</span>
                                <span class="text-[0.6875rem] text-muted">تومان</span>
                            </dd>
                        </div>

                        <div class="flex justify-between gap-3">
                            <dt class="text-muted">تعداد</dt>
                            <dd class="num text-ink">{{ \App\Support\Persian::digits($quantity) }}</dd>
                        </div>

                        <div class="flex justify-between gap-3 border-t border-line pt-2.5 text-sm">
                            <dt class="font-medium text-ink">جمع این قلم</dt>
                            <dd class="num font-semibold text-ink">
                                <span>{{ \App\Support\Money::format($lineTotal) }}</span>
                                <span class="text-[0.6875rem] font-normal text-muted">تومان</span>
                            </dd>
                        </div>
                    </dl>

                    <form action="{{ route('configurator.add', $product) }}" method="POST" class="mt-5">
                        @csrf

                        <button type="submit"
                                class="w-full bg-ink px-6 py-3.5 text-sm font-medium text-ivory transition-opacity hover:opacity-90">
                            {{ $editingCartItemId ? 'ذخیره تغییرات سبد خرید' : 'افزودن به سبد خرید' }}
                        </button>
                    </form>

                    <form action="{{ route('configurator.reset', $product) }}" method="POST" class="mt-2">
                        @csrf
                        <button type="submit"
                                class="w-full border border-line-strong px-6 py-2.5 text-xs text-muted transition-colors hover:text-ink">
                            انصراف و بازگشت به فریم
                        </button>
                    </form>

                    <p class="mt-3 text-[0.6875rem] leading-5 text-muted-light">
                        هزینه ارسال در مرحله پرداخت محاسبه می‌شود.
                    </p>
                </div>
            </aside>
        </div>
    </div>
@endsection

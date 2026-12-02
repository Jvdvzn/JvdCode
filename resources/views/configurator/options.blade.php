@extends('layouts.app')

@section('title', 'جنس و پوشش عدسی | '.$product->name.' | '.config('app.name'))

@section('content')
    <div class="container-shop py-8 lg:py-12">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-[0.6875rem] tracking-[0.2em] text-bronze">پیکربندی عینک طبی</p>
                <h1 class="mt-2 text-title font-semibold text-ink">جنس و پوشش عدسی</h1>
                <p class="mt-2 max-w-2xl text-sm leading-6 text-muted">
                    عدسی انتخاب‌شده: <span class="font-medium text-ink">{{ $type->name }}</span>.
                    یک جنس و هر تعداد پوشش دلخواه انتخاب کنید.
                </p>
            </div>

            <a href="{{ route('configurator.lens', $product) }}" class="text-xs text-muted hover:text-ink">
                ← بازگشت به نوع عدسی
            </a>
        </div>

        @include('configurator.partials.progress', ['step' => $step])
        @include('configurator.partials.flash')

        <div
            x-data="lensConfigurator(@js([
                'framePrice' => $frame['unit_price'],
                'quantity' => $frame['quantity'],
                'typePrice' => (int) $type->price,
                'selectedType' => (int) $type->id,
                'typePrices' => [(int) $type->id => (int) $type->price],
                'typeNames' => [(int) $type->id => $type->name],
                'materialPrices' => $materials->mapWithKeys(fn ($material) => [$material->id => (int) $material->price])->all(),
                'selectedMaterial' => (int) old('lens_material_id', $selectedMaterialId ?? 0),
                'coatingPrices' => $coatings->mapWithKeys(fn ($coating) => [$coating->id => (int) $coating->price])->all(),
                'selectedCoatings' => array_map('intval', (array) old('coating_ids', $selectedCoatingIds ?? [])),
            ]))"
            class="mt-8 grid gap-8 lg:grid-cols-[1fr_21rem] lg:items-start lg:gap-10"
        >
            <form id="options-form" action="{{ route('configurator.options.store', $product) }}" method="POST">
                @csrf

                <fieldset>
                    <legend class="text-sm font-semibold tracking-wide text-ink">جنس عدسی</legend>

                    <div class="mt-4 grid gap-3 sm:grid-cols-2">
                        @foreach ($materials as $material)
                            <label class="flex cursor-pointer gap-3 border bg-paper p-4 transition-colors"
                                   :class="selectedMaterial === {{ $material->id }} ? 'border-ink' : 'border-line hover:border-line-strong'">
                                <input type="radio"
                                       name="lens_material_id"
                                       value="{{ $material->id }}"
                                       x-model.number="selectedMaterial"
                                       class="mt-1 h-4 w-4 shrink-0 border-line-strong text-ink focus:ring-0"
                                       @checked((int) old('lens_material_id', $selectedMaterialId) === $material->id)
                                       required>

                                <span class="min-w-0 flex-1">
                                    <span class="flex items-start justify-between gap-2">
                                        <span class="text-sm font-medium text-ink">{{ $material->name }}</span>
                                        <span class="num shrink-0 text-xs text-ink-mute">
                                            {{ $material->price > 0 ? \App\Support\Money::format($material->price) : 'رایگان' }}
                                        </span>
                                    </span>

                                    @if ($material->description)
                                        <span class="mt-1 block text-[0.6875rem] leading-5 text-muted">{{ $material->description }}</span>
                                    @endif
                                </span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>

                @error('lens_material_id')
                    <p class="mt-3 text-xs text-danger">{{ $message }}</p>
                @enderror

                <fieldset class="mt-8 border-t border-line pt-6">
                    <legend class="text-sm font-semibold tracking-wide text-ink">
                        پوشش‌های اضافی
                        <span class="font-normal text-muted">(اختیاری)</span>
                    </legend>

                    <div class="mt-4 space-y-3">
                        @foreach ($coatings as $coating)
                            <label class="flex cursor-pointer gap-3 border bg-paper p-4 transition-colors"
                                   :class="selectedCoatings.includes({{ $coating->id }}) ? 'border-ink' : 'border-line hover:border-line-strong'">
                                <input type="checkbox"
                                       name="coating_ids[]"
                                       value="{{ $coating->id }}"
                                       x-model.number="selectedCoatings"
                                       class="mt-1 h-4 w-4 shrink-0 border-line-strong text-ink focus:ring-0"
                                       @checked(in_array($coating->id, (array) old('coating_ids', $selectedCoatingIds ?? []), true))>

                                <span class="min-w-0 flex-1">
                                    <span class="flex flex-wrap items-start justify-between gap-2">
                                        <span class="text-sm font-medium text-ink">{{ $coating->name }}</span>
                                        <span class="num shrink-0 text-xs text-ink-mute">
                                            {{ $coating->price > 0 ? \App\Support\Money::format($coating->price) : 'رایگان' }}
                                        </span>
                                    </span>

                                    @if ($coating->description)
                                        <span class="mt-1 block text-[0.6875rem] leading-5 text-muted">{{ $coating->description }}</span>
                                    @endif
                                </span>
                            </label>
                        @endforeach
                    </div>

                    @error('coating_ids.*')
                        <p class="mt-3 text-xs text-danger">{{ $message }}</p>
                    @enderror
                </fieldset>

                <div class="mt-8 flex flex-wrap items-center justify-between gap-3 border-t border-line pt-6">
                    <a href="{{ route('configurator.lens', $product) }}"
                       class="text-sm text-ink link-underline hover:link-underline-active">
                        بازگشت
                    </a>

                    <button type="submit"
                            class="bg-ink px-8 py-3.5 text-sm font-medium text-ivory transition-opacity hover:opacity-90">
                        ادامه: اطلاعات نسخه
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
                                <dd class="text-ink">{{ $type->name }}</dd>
                            </div>

                            <div class="flex justify-between gap-3">
                                <dt class="text-muted">جنس عدسی</dt>
                                <dd class="num text-ink">
                                    <span x-text="money(materialPrice)">۰</span>
                                    <span class="text-[0.6875rem] text-muted">تومان</span>
                                </dd>
                            </div>

                            <div class="flex justify-between gap-3">
                                <dt class="text-muted">
                                    پوشش‌ها
                                    (<span class="num" x-text="selectedCoatings.length">۰</span>)
                                </dt>
                                <dd class="num text-ink">
                                    <span x-text="money(coatingsPrice)">۰</span>
                                    <span class="text-[0.6875rem] text-muted">تومان</span>
                                </dd>
                            </div>

                            <div class="flex justify-between gap-3 border-t border-line pt-2.5">
                                <dt class="text-muted">هزینه عدسی (هر جفت)</dt>
                                <dd class="num text-ink">
                                    <span x-text="money(lensUnit)">{{ \App\Support\Money::format($type->price + collect($materials->firstWhere('id', $selectedMaterialId))->sum('price')) }}</span>
                                    <span class="text-[0.6875rem] text-muted">تومان</span>
                                </dd>
                            </div>

                            <div class="flex justify-between gap-3">
                                <dt class="text-muted">مبلغ هر جفت</dt>
                                <dd class="num text-ink">
                                    <span x-text="money(unitTotal)">{{ \App\Support\Money::format($frame['unit_price'] + $type->price) }}</span>
                                    <span class="text-[0.6875rem] text-muted">تومان</span>
                                </dd>
                            </div>

                            <div class="flex justify-between gap-3 border-t border-line pt-2.5 text-sm">
                                <dt class="font-medium text-ink">جمع کل</dt>
                                <dd class="num font-semibold text-ink">
                                    <span x-text="money(total)">{{ \App\Support\Money::format(($frame['unit_price'] + $type->price) * $frame['quantity']) }}</span>
                                    <span class="text-[0.6875rem] font-normal text-muted">تومان</span>
                                </dd>
                            </div>
                        </dl>

                        <button type="submit" form="options-form"
                                class="mt-5 w-full bg-ink px-6 py-3 text-sm font-medium text-ivory transition-opacity hover:opacity-90">
                            ادامه
                        </button>
                    </div>
                </div>
            </aside>
        </div>
    </div>
@endsection

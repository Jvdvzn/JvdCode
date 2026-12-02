@extends('layouts.admin')

@php
    $isEdit = $product->exists;
@endphp

@section('title', $isEdit ? 'ویرایش محصول' : 'محصول جدید')
@section('heading', $isEdit ? $product->name : 'محصول جدید')
@section('subheading', $isEdit ? 'کد کالا: '.$product->sku : '')

@section('actions')
    @if ($isEdit)
        <a href="{{ $product->path() }}" target="_blank" rel="noopener"
           class="border border-line-strong px-4 py-2 text-xs text-ink transition-colors hover:bg-surface">
            مشاهده در سایت
        </a>
    @endif
@endsection

@section('content')
    <form
        action="{{ $isEdit ? route('admin.products.update', $product) : route('admin.products.store') }}"
        method="POST"
        enctype="multipart/form-data"
        class="grid gap-4 pb-24 xl:grid-cols-[1fr_20rem] xl:pb-0"
    >
        @csrf
        @if ($isEdit)
            @method('PATCH')
        @endif

        {{-- Main --}}
        <div class="space-y-4">
            <section class="border border-line bg-paper p-5">
                <h2 class="text-sm font-semibold text-ink">اطلاعات پایه</h2>

                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label for="name" class="block text-xs text-muted">نام محصول</label>
                        <input id="name" type="text" name="name" required value="{{ old('name', $product->name) }}"
                               class="mt-1.5 w-full border border-line-strong bg-paper px-3 py-2 text-sm focus:border-ink focus:outline-none">
                        @error('name') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="slug" class="block text-xs text-muted">نشانی (slug)</label>
                        <input id="slug" type="text" name="slug" dir="ltr" value="{{ old('slug', $product->slug) }}"
                               class="mt-1.5 w-full border border-line-strong bg-paper px-3 py-2 text-sm focus:border-ink focus:outline-none">
                        <p class="mt-1 text-[0.625rem] text-muted-light">خالی بگذارید تا خودکار ساخته شود.</p>
                    </div>

                    <div>
                        <label for="sku" class="block text-xs text-muted">کد کالا (SKU)</label>
                        <input id="sku" type="text" name="sku" required dir="ltr" value="{{ old('sku', $product->sku) }}"
                               class="num mt-1.5 w-full border border-line-strong bg-paper px-3 py-2 text-sm focus:border-ink focus:outline-none">
                        @error('sku') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="category_id" class="block text-xs text-muted">دسته‌بندی</label>
                        <select id="category_id" name="category_id" required
                                class="mt-1.5 w-full border border-line-strong bg-paper px-3 py-2 text-sm focus:border-ink focus:outline-none">
                            <option value="">انتخاب کنید</option>
                            @foreach ($categories as $id => $label)
                                <option value="{{ $id }}" @selected((string) old('category_id', $product->category_id) === (string) $id)>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>
                        @error('category_id') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="brand_id" class="block text-xs text-muted">برند</label>
                        <select id="brand_id" name="brand_id"
                                class="mt-1.5 w-full border border-line-strong bg-paper px-3 py-2 text-sm focus:border-ink focus:outline-none">
                            <option value="">بدون برند</option>
                            @foreach ($brands as $brand)
                                <option value="{{ $brand->id }}" @selected((string) old('brand_id', $product->brand_id) === (string) $brand->id)>
                                    {{ $brand->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="collection_id" class="block text-xs text-muted">کالکشن</label>
                        <select id="collection_id" name="collection_id"
                                class="mt-1.5 w-full border border-line-strong bg-paper px-3 py-2 text-sm focus:border-ink focus:outline-none">
                            <option value="">بدون کالکشن</option>
                            @foreach ($collections as $collection)
                                <option value="{{ $collection->id }}" @selected((string) old('collection_id', $product->collection_id) === (string) $collection->id)>
                                    {{ $collection->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="sm:col-span-2">
                        <label for="short_description" class="block text-xs text-muted">توضیح کوتاه</label>
                        <input id="short_description" type="text" name="short_description"
                               value="{{ old('short_description', $product->short_description) }}"
                               class="mt-1.5 w-full border border-line-strong bg-paper px-3 py-2 text-sm focus:border-ink focus:outline-none">
                    </div>

                    <div class="sm:col-span-2">
                        <label for="description" class="block text-xs text-muted">توضیحات کامل</label>
                        <textarea id="description" name="description" rows="8"
                                  class="mt-1.5 w-full border border-line-strong bg-paper px-3 py-2 text-sm leading-7 focus:border-ink focus:outline-none">{{ old('description', $product->description) }}</textarea>
                    </div>
                </div>
            </section>

            {{-- Pricing --}}
            <section class="border border-line bg-paper p-5">
                <h2 class="text-sm font-semibold text-ink">قیمت و موجودی</h2>
                <p class="mt-1 text-[0.625rem] text-muted-light">مبالغ به تومان و بدون جداکننده وارد شوند.</p>

                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="price" class="block text-xs text-muted">قیمت (تومان)</label>
                        <input id="price" type="number" name="price" required min="0" dir="ltr"
                               value="{{ old('price', $product->price) }}"
                               class="num mt-1.5 w-full border border-line-strong bg-paper px-3 py-2 text-sm focus:border-ink focus:outline-none">
                        @error('price') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="compare_at_price" class="block text-xs text-muted">قیمت پیش از تخفیف</label>
                        <input id="compare_at_price" type="number" name="compare_at_price" min="0" dir="ltr"
                               value="{{ old('compare_at_price', $product->compare_at_price) }}"
                               class="num mt-1.5 w-full border border-line-strong bg-paper px-3 py-2 text-sm focus:border-ink focus:outline-none">
                        @error('compare_at_price') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="stock" class="block text-xs text-muted">موجودی (بدون تنوع)</label>
                        <input id="stock" type="number" name="stock" required min="0" dir="ltr"
                               value="{{ old('stock', $product->stock ?? 0) }}"
                               class="num mt-1.5 w-full border border-line-strong bg-paper px-3 py-2 text-sm focus:border-ink focus:outline-none">
                        <p class="mt-1 text-[0.625rem] text-muted-light">اگر تنوع دارید، موجودی هر تنوع جداگانه مدیریت می‌شود.</p>
                    </div>

                    <div>
                        <label for="low_stock_threshold" class="block text-xs text-muted">آستانه هشدار موجودی</label>
                        <input id="low_stock_threshold" type="number" name="low_stock_threshold" required min="0" dir="ltr"
                               value="{{ old('low_stock_threshold', $product->low_stock_threshold ?? 5) }}"
                               class="num mt-1.5 w-full border border-line-strong bg-paper px-3 py-2 text-sm focus:border-ink focus:outline-none">
                    </div>
                </div>
            </section>

            {{-- Specs --}}
            <section class="border border-line bg-paper p-5">
                <h2 class="text-sm font-semibold text-ink">مشخصات</h2>

                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="gender" class="block text-xs text-muted">جنسیت</label>
                        <select id="gender" name="gender" required
                                class="mt-1.5 w-full border border-line-strong bg-paper px-3 py-2 text-sm focus:border-ink focus:outline-none">
                            @foreach ($genders as $value => $label)
                                <option value="{{ $value }}" @selected(old('gender', $product->gender?->value) === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="frame_shape" class="block text-xs text-muted">شکل فریم</label>
                        <input id="frame_shape" type="text" name="frame_shape"
                               value="{{ old('frame_shape', $product->frame_shape) }}"
                               class="mt-1.5 w-full border border-line-strong bg-paper px-3 py-2 text-sm focus:border-ink focus:outline-none">
                    </div>

                    <div>
                        <label for="frame_material" class="block text-xs text-muted">جنس فریم</label>
                        <input id="frame_material" type="text" name="frame_material"
                               value="{{ old('frame_material', $product->frame_material) }}"
                               class="mt-1.5 w-full border border-line-strong bg-paper px-3 py-2 text-sm focus:border-ink focus:outline-none">
                    </div>

                    <div>
                        <label for="lens_type" class="block text-xs text-muted">نوع عدسی</label>
                        <input id="lens_type" type="text" name="lens_type"
                               value="{{ old('lens_type', $product->lens_type) }}"
                               class="mt-1.5 w-full border border-line-strong bg-paper px-3 py-2 text-sm focus:border-ink focus:outline-none">
                    </div>
                </div>
            </section>

            {{-- Variants --}}
            <section class="border border-line bg-paper p-5" x-data="{ rows: {{ $product->variants->count() ?: 1 }} }">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="text-sm font-semibold text-ink">تنوع‌ها</h2>
                        <p class="mt-1 text-[0.625rem] text-muted-light">هر تنوع موجودی و قیمت مستقل خود را دارد.</p>
                    </div>

                    <button type="button" @click="rows++"
                            class="inline-flex items-center gap-1.5 border border-line-strong px-3 py-1.5 text-[0.6875rem] text-ink">
                        <i data-lucide="plus" class="h-3 w-3"></i>
                        افزودن
                    </button>
                </div>

                <div class="mt-4 space-y-3">
                    <template x-for="index in rows" :key="index">
                        <div class="grid gap-2 border border-line p-3 sm:grid-cols-5">
                            <input type="text" :name="`variants[${index}][name]`" placeholder="نام (مشکی)"
                                   class="border border-line-strong bg-paper px-2 py-1.5 text-xs focus:border-ink focus:outline-none">
                            <input type="text" :name="`variants[${index}][sku]`" placeholder="SKU" dir="ltr"
                                   class="num border border-line-strong bg-paper px-2 py-1.5 text-xs focus:border-ink focus:outline-none">
                            <input type="number" :name="`variants[${index}][price]`" placeholder="قیمت" dir="ltr" min="0"
                                   class="num border border-line-strong bg-paper px-2 py-1.5 text-xs focus:border-ink focus:outline-none">
                            <input type="number" :name="`variants[${index}][stock]`" placeholder="موجودی" dir="ltr" min="0"
                                   class="num border border-line-strong bg-paper px-2 py-1.5 text-xs focus:border-ink focus:outline-none">
                            <input type="text" :name="`variants[${index}][barcode]`" placeholder="بارکد" dir="ltr"
                                   class="num border border-line-strong bg-paper px-2 py-1.5 text-xs focus:border-ink focus:outline-none">
                        </div>
                    </template>
                </div>

                @if ($product->variants->isNotEmpty())
                    <div class="mt-5 border-t border-line pt-4">
                        <p class="text-[0.6875rem] font-semibold text-muted">تنوع‌های موجود</p>
                        <ul class="mt-2 space-y-1.5">
                            @foreach ($product->variants as $variant)
                                <li class="flex items-center justify-between gap-3 text-xs">
                                    <span class="text-ink">{{ $variant->name }}</span>
                                    <span class="num text-muted">{{ $variant->sku }}</span>
                                    <span class="num text-ink">{{ \App\Support\Persian::digits($variant->stock) }} عدد</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </section>

            {{-- Images --}}
            <section class="border border-line bg-paper p-5"
                     x-data="{
                         maxKb: {{ \App\Http\Controllers\Admin\ProductController::IMAGE_MAX_KB }},
                         tooBig: [],
                         check(event) {
                             this.tooBig = [...event.target.files]
                                 .filter((file) => file.size > this.maxKb * 1024)
                                 .map((file) => file.name);
                         },
                     }">
                <h2 class="text-sm font-semibold text-ink">تصاویر</h2>
                <p class="mt-1 text-[0.6875rem] text-muted-light">
                    JPG، PNG یا WebP — حداکثر {{ intdiv(\App\Http\Controllers\Admin\ProductController::IMAGE_MAX_KB, 1024) }} مگابایت برای هر تصویر.
                    عکس‌های HEIC آیفون باید به JPG تبدیل شوند.
                </p>

                <input type="file" name="images[]" multiple accept="image/jpeg,image/png,image/webp"
                       @change="check($event)"
                       class="mt-4 block w-full text-xs file:me-3 file:min-h-11 file:border-0 file:bg-ink file:px-3 file:py-2 file:text-xs file:text-ivory">

                <template x-if="tooBig.length">
                    <p class="mt-2 text-xs text-danger">
                        این فایل‌ها از سقف مجاز بزرگ‌ترند و ذخیره نمی‌شوند:
                        <span x-text="tooBig.join('، ')"></span>
                    </p>
                </template>

                @error('images') <p class="mt-2 text-xs text-danger">{{ $message }}</p> @enderror
                @error('images.*') <p class="mt-2 text-xs text-danger">{{ $message }}</p> @enderror

                @if ($product->images->isNotEmpty())
                    <div class="mt-4 grid grid-cols-4 gap-2 sm:grid-cols-6">
                        @foreach ($product->images as $image)
                            <img src="{{ $image->url() }}" alt=""
                                 class="aspect-square bg-surface object-cover" loading="lazy">
                        @endforeach
                    </div>
                @endif
            </section>
        </div>

        {{-- Sidebar --}}
        <aside class="space-y-4">
            <section class="border border-line bg-paper p-5">
                <h2 class="text-sm font-semibold text-ink">انتشار</h2>

                <div class="mt-4 space-y-2.5">
                    @foreach ([
                        'is_active' => ['label' => 'فعال', 'value' => $product->is_active],
                        'is_featured' => ['label' => 'ویژه', 'value' => $product->is_featured],
                        'is_new' => ['label' => 'جدید', 'value' => $product->is_new],
                        'is_best_seller' => ['label' => 'پرفروش', 'value' => $product->is_best_seller],
                    ] as $field => $meta)
                        <label class="flex cursor-pointer items-center gap-2 text-xs text-muted">
                            <input type="checkbox" name="{{ $field }}" value="1"
                                   @checked(old($field, $meta['value']))
                                   class="h-3.5 w-3.5 rounded-none border-line-strong text-ink focus:ring-0">
                            {{ $meta['label'] }}
                        </label>
                    @endforeach
                </div>

                <button type="submit"
                        class="mt-5 w-full bg-ink px-4 py-2.5 text-sm text-ivory transition-opacity hover:opacity-90">
                    {{ $isEdit ? 'ذخیره تغییرات' : 'ایجاد محصول' }}
                </button>
            </section>

            <section class="border border-line bg-paper p-5">
                <h2 class="text-sm font-semibold text-ink">سئو</h2>

                <div class="mt-4 space-y-3">
                    <div>
                        <label for="meta_title" class="block text-xs text-muted">عنوان متا</label>
                        <input id="meta_title" type="text" name="meta_title"
                               value="{{ old('meta_title', $product->meta_title) }}"
                               class="mt-1.5 w-full border border-line-strong bg-paper px-3 py-2 text-xs focus:border-ink focus:outline-none">
                    </div>

                    <div>
                        <label for="meta_description" class="block text-xs text-muted">توضیح متا</label>
                        <textarea id="meta_description" name="meta_description" rows="3"
                                  class="mt-1.5 w-full border border-line-strong bg-paper px-3 py-2 text-xs focus:border-ink focus:outline-none">{{ old('meta_description', $product->meta_description) }}</textarea>
                    </div>
                </div>
            </section>

            @if ($isEdit)
                <section class="border border-line bg-paper p-5">
                    <h2 class="text-sm font-semibold text-ink">آمار</h2>
                    <dl class="mt-3 space-y-2 text-xs">
                        <div class="flex justify-between">
                            <dt class="text-muted">بازدید</dt>
                            <dd class="num text-ink">{{ \App\Support\Persian::digits($product->view_count) }}</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-muted">فروش</dt>
                            <dd class="num text-ink">{{ \App\Support\Persian::digits($product->sales_count) }}</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-muted">امتیاز</dt>
                            <dd class="num text-ink">{{ number_format((float) $product->rating_avg, 1) }}</dd>
                        </div>
                    </dl>
                </section>
            @endif
        </aside>

        {{-- Phones: the save button follows the thumb instead of sitting at the
             end of a very long form. --}}
        <div class="fixed inset-x-0 bottom-0 z-30 border-t border-line bg-paper/95 p-3 pb-[calc(0.75rem+env(safe-area-inset-bottom))] backdrop-blur-sm xl:hidden">
            <button type="submit"
                    class="w-full bg-ink px-4 py-3 text-sm text-ivory transition-opacity hover:opacity-90">
                {{ $isEdit ? 'ذخیره تغییرات' : 'ایجاد محصول' }}
            </button>
        </div>
    </form>
@endsection

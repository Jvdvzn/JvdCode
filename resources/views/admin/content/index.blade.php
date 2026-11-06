@extends('layouts.admin')

@section('title', 'محتوای صفحه اصلی')
@section('heading', 'محتوای صفحه اصلی')

@section('content')
    <div class="space-y-4">

        {{-- Announcement bar --}}
        <section class="border border-line bg-paper p-5">
            <h2 class="text-sm font-semibold text-ink">نوار اعلان</h2>
            <p class="mt-1 text-[0.625rem] text-muted-light">اولین مورد فعال در بالای همه صفحات نمایش داده می‌شود.</p>

            <form action="{{ route('admin.content.announcements') }}" method="POST" class="mt-4">
                @csrf
                @method('PUT')

                <div class="space-y-2">
                    @foreach ($announcements as $message)
                        <div class="grid items-center gap-2 sm:grid-cols-[1fr_6rem_auto]">
                            <input type="hidden" name="messages[{{ $loop->index }}][id]" value="{{ $message->id }}">
                            <input type="text" name="messages[{{ $loop->index }}][text]" value="{{ $message->text }}" required
                                   class="border border-line-strong bg-paper px-3 py-2 text-xs focus:border-ink focus:outline-none">
                            <input type="number" name="messages[{{ $loop->index }}][position]" value="{{ $message->position }}"
                                   min="0" dir="ltr"
                                   class="num border border-line-strong bg-paper px-2 py-2 text-xs focus:border-ink focus:outline-none">
                            <label class="flex items-center gap-1.5 text-[0.6875rem] text-muted">
                                <input type="checkbox" name="messages[{{ $loop->index }}][is_active]" value="1"
                                       @checked($message->is_active)
                                       class="h-3.5 w-3.5 rounded-none border-line-strong text-ink focus:ring-0">
                                فعال
                            </label>
                        </div>
                    @endforeach
                </div>

                <button type="submit" class="mt-4 bg-ink px-4 py-2 text-xs text-ivory transition-opacity hover:opacity-90">
                    ذخیره
                </button>
            </form>
        </section>

        {{-- Banners --}}
        <section class="border border-line bg-paper p-5">
            <h2 class="text-sm font-semibold text-ink">بنرها</h2>

            <form action="{{ route('admin.content.banners') }}" method="POST" class="mt-4">
                @csrf
                @method('PUT')

                <div class="space-y-3">
                    @foreach ($banners as $banner)
                        <div class="border border-line p-3">
                            <input type="hidden" name="banners[{{ $loop->index }}][id]" value="{{ $banner->id }}">

                            <div class="grid gap-2 sm:grid-cols-4">
                                <div>
                                    <label class="block text-[0.625rem] text-muted">کلید</label>
                                    <p class="num mt-1 text-[0.6875rem] text-ink" dir="ltr">{{ $banner->key }}</p>
                                </div>

                                <div>
                                    <label for="banner-title-{{ $banner->id }}" class="block text-[0.625rem] text-muted">عنوان</label>
                                    <input id="banner-title-{{ $banner->id }}" type="text"
                                           name="banners[{{ $loop->index }}][title]" value="{{ $banner->title }}"
                                           class="mt-1 w-full border border-line-strong bg-paper px-2 py-1.5 text-xs focus:border-ink focus:outline-none">
                                </div>

                                <div>
                                    <label for="banner-sub-{{ $banner->id }}" class="block text-[0.625rem] text-muted">زیرعنوان</label>
                                    <input id="banner-sub-{{ $banner->id }}" type="text"
                                           name="banners[{{ $loop->index }}][subtitle]" value="{{ $banner->subtitle }}"
                                           class="mt-1 w-full border border-line-strong bg-paper px-2 py-1.5 text-xs focus:border-ink focus:outline-none">
                                </div>

                                <div>
                                    <label for="banner-cta-{{ $banner->id }}" class="block text-[0.625rem] text-muted">متن دکمه</label>
                                    <input id="banner-cta-{{ $banner->id }}" type="text"
                                           name="banners[{{ $loop->index }}][cta_label]" value="{{ $banner->cta_label }}"
                                           class="mt-1 w-full border border-line-strong bg-paper px-2 py-1.5 text-xs focus:border-ink focus:outline-none">
                                </div>

                                <div class="sm:col-span-3">
                                    <label for="banner-link-{{ $banner->id }}" class="block text-[0.625rem] text-muted">لینک</label>
                                    <input id="banner-link-{{ $banner->id }}" type="text" dir="ltr"
                                           name="banners[{{ $loop->index }}][link]" value="{{ $banner->link }}"
                                           class="mt-1 w-full border border-line-strong bg-paper px-2 py-1.5 text-xs focus:border-ink focus:outline-none">
                                </div>

                                <label class="flex items-end gap-1.5 pb-1.5 text-[0.6875rem] text-muted">
                                    <input type="checkbox" name="banners[{{ $loop->index }}][is_active]" value="1"
                                           @checked($banner->is_active)
                                           class="h-3.5 w-3.5 rounded-none border-line-strong text-ink focus:ring-0">
                                    فعال
                                </label>
                            </div>
                        </div>
                    @endforeach
                </div>

                <button type="submit" class="mt-4 bg-ink px-4 py-2 text-xs text-ivory transition-opacity hover:opacity-90">
                    ذخیره بنرها
                </button>
            </form>
        </section>

        {{-- Sections --}}
        <section class="border border-line bg-paper p-5">
            <h2 class="text-sm font-semibold text-ink">بخش‌های صفحه اصلی</h2>
            <p class="mt-1 text-[0.625rem] text-muted-light">ترتیب نمایش با عدد کنترل می‌شود؛ بخش غیرفعال حذف نمی‌شود.</p>

            <form action="{{ route('admin.content.sections') }}" method="POST" class="mt-4">
                @csrf
                @method('PUT')

                <div class="overflow-x-auto">
                    <table class="w-full text-xs">
                        <thead class="border-b border-line text-muted">
                            <tr>
                                <th class="py-2 text-start font-normal">کلید</th>
                                <th class="py-2 text-start font-normal">عنوان</th>
                                <th class="py-2 text-start font-normal">زیرعنوان</th>
                                <th class="py-2 text-start font-normal">ترتیب</th>
                                <th class="py-2 text-start font-normal">فعال</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($sections as $section)
                                <tr>
                                    <td class="py-2">
                                        <input type="hidden" name="sections[{{ $loop->index }}][id]" value="{{ $section->id }}">
                                        <span class="num text-[0.625rem] text-muted" dir="ltr">{{ $section->key }}</span>
                                    </td>
                                    <td class="py-2 pe-2">
                                        <input type="text" name="sections[{{ $loop->index }}][title]" value="{{ $section->title }}"
                                               class="w-full border border-line-strong bg-paper px-2 py-1.5 text-xs focus:border-ink focus:outline-none">
                                    </td>
                                    <td class="py-2 pe-2">
                                        <input type="text" name="sections[{{ $loop->index }}][subtitle]" value="{{ $section->subtitle }}"
                                               class="w-full border border-line-strong bg-paper px-2 py-1.5 text-xs focus:border-ink focus:outline-none">
                                    </td>
                                    <td class="py-2 pe-2">
                                        <input type="number" name="sections[{{ $loop->index }}][position]"
                                               value="{{ $section->position }}" min="0" dir="ltr"
                                               class="num w-16 border border-line-strong bg-paper px-2 py-1.5 text-xs focus:border-ink focus:outline-none">
                                    </td>
                                    <td class="py-2">
                                        <input type="checkbox" name="sections[{{ $loop->index }}][is_active]" value="1"
                                               @checked($section->is_active)
                                               class="h-3.5 w-3.5 rounded-none border-line-strong text-ink focus:ring-0">
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <button type="submit" class="mt-4 bg-ink px-4 py-2 text-xs text-ivory transition-opacity hover:opacity-90">
                    ذخیره بخش‌ها
                </button>
            </form>
        </section>
    </div>
@endsection

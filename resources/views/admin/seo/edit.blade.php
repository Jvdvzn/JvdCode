@extends('layouts.admin')

@section('title', 'ویرایش سئو')
@section('heading', 'ویرایش سئوی صفحه')
@section('subheading', $row['label'])

@section('content')
    <div class="grid gap-4 xl:grid-cols-[1.4fr_1fr]">
        <div class="border border-line bg-paper p-5">
            @can('update', \App\Models\SeoEntry::class)
                <form method="POST" action="{{ route('admin.seo.update', $key) }}" class="space-y-4">
                    @csrf
                    @method('PUT')

                    <label class="block">
                        <span class="text-[0.6875rem] text-muted">کلمه کلیدی تمرکز</span>
                        <input type="text" name="focus_keyword" maxlength="80" value="{{ old('focus_keyword', $entry?->focus_keyword) }}"
                               class="mt-1 h-9 w-full border border-line bg-paper px-3 text-xs text-ink focus:border-bronze focus:outline-none">
                    </label>

                    <label class="block">
                        <span class="text-[0.6875rem] text-muted">عنوان سئو (title)</span>
                        <input type="text" name="title" value="{{ old('title', $entry?->title) }}"
                               maxlength="120" placeholder="{{ $row['title'] }}"
                               class="mt-1 h-9 w-full border border-line bg-paper px-3 text-xs text-ink placeholder:text-muted-light focus:border-bronze focus:outline-none">
                        <span class="mt-1 block text-[0.625rem] text-muted-light">خالی بگذارید تا مقدار خودکار ({{ $row['title'] }}) استفاده شود. پیشنهاد: تا ۶۰ کاراکتر.</span>
                    </label>

                    <label class="block">
                        <span class="text-[0.6875rem] text-muted">توضیح متا (meta description)</span>
                        <textarea name="description" rows="3" maxlength="320" placeholder="{{ $row['description'] }}"
                                  class="mt-1 w-full border border-line bg-paper px-3 py-2 text-xs leading-6 text-ink placeholder:text-muted-light focus:border-bronze focus:outline-none">{{ old('description', $entry?->description) }}</textarea>
                        <span class="mt-1 block text-[0.625rem] text-muted-light">خالی بگذارید تا مقدار خودکار استفاده شود. پیشنهاد: ۱۲۰ تا ۱۶۰ کاراکتر.</span>
                    </label>

                    <label class="block">
                        <span class="text-[0.6875rem] text-muted">نشانی کنونیکال</span>
                        <input type="url" name="canonical" dir="ltr" value="{{ old('canonical', $entry?->canonical) }}"
                               placeholder="{{ $row['canonical'] }}"
                               class="num mt-1 h-9 w-full border border-line bg-paper px-3 text-xs text-ink placeholder:text-muted-light focus:border-bronze focus:outline-none">
                        <span class="mt-1 block text-[0.625rem] text-muted-light">فقط برای ادغام صفحات تکراری. خالی یعنی همین نشانی صفحه.</span>
                    </label>

                    <div class="grid gap-3 sm:grid-cols-2">
                        <label class="flex items-start gap-2 border border-line bg-surface p-3">
                            <input type="hidden" name="robots_index" value="0">
                            <input type="checkbox" name="robots_index" value="1"
                                   @checked((bool) old('robots_index', $entry?->robots_index ?? $row['robots_index']))
                                   class="mt-0.5 h-3.5 w-3.5 accent-bronze">
                            <span>
                                <span class="block text-xs text-ink">index</span>
                                <span class="block text-[0.625rem] text-muted">اجازه ورود به نتایج جست‌وجو</span>
                            </span>
                        </label>

                        <label class="flex items-start gap-2 border border-line bg-surface p-3">
                            <input type="hidden" name="robots_follow" value="0">
                            <input type="checkbox" name="robots_follow" value="1"
                                   @checked((bool) old('robots_follow', $entry?->robots_follow ?? $row['robots_follow']))
                                   class="mt-0.5 h-3.5 w-3.5 accent-bronze">
                            <span>
                                <span class="block text-xs text-ink">follow</span>
                                <span class="block text-[0.625rem] text-muted">دنبال کردن لینک‌های صفحه</span>
                            </span>
                        </label>
                    </div>

                    <div class="grid gap-3 sm:grid-cols-2">
                        <label class="block">
                            <span class="text-[0.6875rem] text-muted">عنوان Open Graph</span>
                            <input type="text" name="og_title" value="{{ old('og_title', $entry?->og_title) }}" maxlength="120"
                                   class="mt-1 h-9 w-full border border-line bg-paper px-3 text-xs text-ink focus:border-bronze focus:outline-none">
                        </label>

                        <label class="block">
                            <span class="text-[0.6875rem] text-muted">تصویر Open Graph</span>
                            <input type="text" name="og_image" dir="ltr" value="{{ old('og_image', $entry?->og_image) }}"
                                   placeholder="{{ $row['url'] }}"
                                   class="num mt-1 h-9 w-full border border-line bg-paper px-3 text-xs text-ink placeholder:text-muted-light focus:border-bronze focus:outline-none">
                            <span class="mt-1 block text-[0.625rem] text-muted-light">نشانی کامل تصویر یا مسیر فایل در storage.</span>
                        </label>
                    </div>

                    <label class="block">
                        <span class="text-[0.6875rem] text-muted">توضیح Open Graph</span>
                        <textarea name="og_description" rows="2" maxlength="320"
                                  class="mt-1 w-full border border-line bg-paper px-3 py-2 text-xs leading-6 text-ink focus:border-bronze focus:outline-none">{{ old('og_description', $entry?->og_description) }}</textarea>
                    </label>

                    <div class="grid gap-3 sm:grid-cols-2">
                        <label class="block">
                            <span class="text-[0.6875rem] text-muted">نوع کارت توییتر</span>
                            <select name="twitter_card" class="mt-1 h-9 w-full border border-line bg-paper px-2 text-xs focus:border-bronze focus:outline-none">
                                <option value="summary_large_image" @selected(old('twitter_card', $entry?->twitter_card) === 'summary_large_image')>summary_large_image</option>
                                <option value="summary" @selected(old('twitter_card', $entry?->twitter_card) === 'summary')>summary</option>
                            </select>
                        </label>

                        <label class="block">
                            <span class="text-[0.6875rem] text-muted">نوع داده ساختاریافته</span>
                            <select name="schema_type" class="mt-1 h-9 w-full border border-line bg-paper px-2 text-xs focus:border-bronze focus:outline-none">
                                <option value="">خودکار</option>
                                @foreach (['Article', 'BlogPosting', 'NewsArticle', 'WebPage', 'Product'] as $type)
                                    <option value="{{ $type }}" @selected(old('schema_type', $entry?->schema_type) === $type)>{{ $type }}</option>
                                @endforeach
                            </select>
                        </label>
                    </div>

                    <button type="submit" class="w-full bg-ink px-4 py-2.5 text-[0.6875rem] text-paper hover:bg-ink-soft">
                        ذخیره تنظیمات سئو
                    </button>
                </form>
            @else
                <p class="text-xs text-muted">ویرایش تنظیمات سئو برای نقش شما مجاز نیست.</p>
            @endcan
        </div>

        <div class="space-y-4">
            <div class="border border-line bg-paper p-5">
                <h2 class="text-sm font-semibold text-ink">وضعیت فعلی صفحه</h2>

                <dl class="mt-3 space-y-3 text-[0.6875rem]">
                    <div>
                        <dt class="text-muted">نشانی</dt>
                        <dd class="num mt-0.5 break-all text-ink" dir="ltr">{{ $row['url'] }}</dd>
                    </div>
                    <div>
                        <dt class="text-muted">عنوان فعلی</dt>
                        <dd class="mt-0.5 text-ink">{{ $row['title'] }}</dd>
                    </div>
                    <div>
                        <dt class="text-muted">توضیح فعلی</dt>
                        <dd class="mt-0.5 leading-6 text-ink">{{ $row['description'] !== '' ? $row['description'] : '—' }}</dd>
                    </div>
                    <div class="flex items-center justify-between border-t border-line pt-2">
                        <dt class="text-muted">robots</dt>
                        <dd class="num text-ink">{{ $row['robots'] }}</dd>
                    </div>
                    <div class="flex items-center justify-between">
                        <dt class="text-muted">بازنویسی دستی</dt>
                        <dd class="text-ink">{{ $row['overridden'] ? 'فعال' : 'غیرفعال' }}</dd>
                    </div>
                </dl>

                @if ($row['issues'] !== [])
                    <ul class="mt-3 space-y-1 border-t border-line pt-3">
                        @foreach ($row['issues'] as $issue)
                            <li class="text-[0.625rem] {{ $issue['level'] === 'error' ? 'text-danger' : 'text-bronze' }}">
                                {{ $issue['message'] }}
                            </li>
                        @endforeach
                    </ul>
                @endif

                <a href="{{ $row['url'] }}" target="_blank" rel="noopener"
                   class="mt-4 inline-flex items-center gap-1 text-[0.625rem] text-bronze hover:underline">
                    <i data-lucide="external-link" class="h-3 w-3"></i>
                    مشاهده صفحه
                </a>
            </div>

            @if ($entry !== null)
                <div class="border border-line bg-paper p-5">
                    <h2 class="text-sm font-semibold text-ink">حذف بازنویسی دستی</h2>
                    <p class="mt-1 text-[0.625rem] leading-6 text-muted">
                        با حذف این تنظیمات، صفحه دوباره از عنوان و توضیح خودکار خودش استفاده می‌کند.
                    </p>

                    @can('delete', \App\Models\SeoEntry::class)
                        <form method="POST" action="{{ route('admin.seo.destroy', $key) }}" class="mt-3"
                              onsubmit="return confirm('تنظیمات دستی این صفحه حذف شود؟')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="w-full border border-danger/40 px-3 py-2 text-[0.6875rem] text-danger hover:bg-danger-wash">
                                بازگردانی به مقدار خودکار
                            </button>
                        </form>
                    @endcan
                </div>
            @endif
        </div>
    </div>
@endsection

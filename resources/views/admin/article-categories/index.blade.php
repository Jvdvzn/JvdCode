@extends('layouts.admin')

@section('title', 'دسته‌بندی مجله')
@section('heading', 'دسته‌بندی‌های مجله')

@section('actions')
    <a href="{{ route('admin.articles.index') }}" class="text-[0.6875rem] text-muted hover:text-ink">بازگشت به نوشته‌ها</a>
@endsection

@section('content')
    <div class="grid gap-4 xl:grid-cols-[1fr_20rem]">
        <div class="overflow-x-auto border border-line bg-paper">
            <table class="w-full text-xs">
                <thead class="border-b border-line text-muted">
                    <tr>
                        <th class="px-4 py-3 text-start font-normal">نام</th>
                        <th class="px-4 py-3 text-start font-normal">والد</th>
                        <th class="px-4 py-3 text-start font-normal">نوشته‌ها</th>
                        <th class="px-4 py-3 text-start font-normal">وضعیت</th>
                        <th class="px-4 py-3 text-end font-normal">عملیات</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($categories as $category)
                        <tr class="align-top hover:bg-surface">
                            <td class="px-4 py-3">
                                <p class="text-ink">{{ $category->name }}</p>
                                <p class="num mt-0.5 text-[0.625rem] text-muted" dir="ltr">/blog/category/{{ $category->slug }}</p>
                            </td>
                            <td class="px-4 py-3 text-muted">{{ $category->parent?->name ?? '—' }}</td>
                            <td class="num px-4 py-3 text-muted">{{ \App\Support\Persian::digits($category->articles_count) }}</td>
                            <td class="px-4 py-3">
                                <span class="px-2 py-0.5 text-[0.625rem] {{ $category->is_active ? 'bg-success-wash text-success' : 'bg-ivory-deep text-muted' }}">
                                    {{ $category->is_active ? 'فعال' : 'غیرفعال' }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center justify-end gap-3">
                                    @can('update', $category)
                                        <a href="#category-{{ $category->id }}" class="text-muted hover:text-ink" title="ویرایش">
                                            <i data-lucide="pencil" class="h-3.5 w-3.5"></i>
                                        </a>
                                    @endcan

                                    @can('delete', $category)
                                        <form action="{{ route('admin.article-categories.destroy', $category) }}" method="POST"
                                              onsubmit="return confirm('این دسته‌بندی حذف شود؟')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-muted hover:text-danger" title="حذف">
                                                <i data-lucide="trash-2" class="h-3.5 w-3.5"></i>
                                            </button>
                                        </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>

                        <tr id="category-{{ $category->id }}" class="hidden bg-surface">
                            <td colspan="5" class="px-4 py-4">
                                <form action="{{ route('admin.article-categories.update', $category) }}" method="POST" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                                    @csrf
                                    @method('PATCH')

                                    <label class="block text-[0.6875rem] text-muted">
                                        نام
                                        <input type="text" name="name" value="{{ $category->name }}" required
                                               class="mt-1 h-9 w-full border border-line-strong bg-paper px-2 text-xs text-ink focus:border-ink focus:outline-none">
                                    </label>

                                    <label class="block text-[0.6875rem] text-muted">
                                        نشانی
                                        <input type="text" name="slug" dir="ltr" value="{{ $category->slug }}"
                                               class="num mt-1 h-9 w-full border border-line-strong bg-paper px-2 text-xs text-ink focus:border-ink focus:outline-none">
                                    </label>

                                    <label class="block text-[0.6875rem] text-muted">
                                        والد
                                        <select name="parent_id" class="mt-1 h-9 w-full border border-line-strong bg-paper px-2 text-xs focus:border-ink focus:outline-none">
                                            <option value="">بدون والد</option>
                                            @foreach ($categories as $option)
                                                @continue($option->id === $category->id)
                                                <option value="{{ $option->id }}" @selected($category->parent_id === $option->id)>{{ $option->name }}</option>
                                            @endforeach
                                        </select>
                                    </label>

                                    <label class="block text-[0.6875rem] text-muted">
                                        ترتیب
                                        <input type="number" name="position" min="0" dir="ltr" value="{{ $category->position }}"
                                               class="num mt-1 h-9 w-full border border-line-strong bg-paper px-2 text-xs text-ink focus:border-ink focus:outline-none">
                                    </label>

                                    <label class="flex items-center gap-2 text-[0.6875rem] text-muted">
                                        <input type="checkbox" name="is_active" value="1" @checked($category->is_active)
                                               class="h-3.5 w-3.5 rounded-none border-line-strong text-ink focus:ring-0">
                                        فعال
                                    </label>

                                    <label class="block text-[0.6875rem] text-muted sm:col-span-2 lg:col-span-3">
                                        توضیح (برای معرفی دسته و توضیح متا)
                                        <textarea name="description" rows="2"
                                                  class="mt-1 w-full border border-line-strong bg-paper px-2 py-1.5 text-xs leading-6 text-ink focus:border-ink focus:outline-none">{{ $category->description }}</textarea>
                                    </label>

                                    <button type="submit" class="bg-ink px-3 py-1.5 text-xs text-ivory sm:col-span-2 lg:col-span-3 lg:justify-self-start">
                                        ذخیره
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-12 text-center text-muted">دسته‌بندی‌ای ثبت نشده است.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @can('create', \App\Models\ArticleCategory::class)
            <aside class="border border-line bg-paper p-5">
                <h2 class="text-sm font-semibold text-ink">دسته‌بندی جدید</h2>

                <form action="{{ route('admin.article-categories.store') }}" method="POST" class="mt-4 space-y-3">
                    @csrf

                    <label class="block">
                        <span class="text-xs text-muted">نام</span>
                        <input type="text" name="name" required
                               class="mt-1.5 h-9 w-full border border-line-strong bg-paper px-3 text-sm focus:border-ink focus:outline-none">
                    </label>

                    <label class="block">
                        <span class="text-xs text-muted">والد (اختیاری)</span>
                        <select name="parent_id" class="mt-1.5 h-9 w-full border border-line-strong bg-paper px-2 text-sm focus:border-ink focus:outline-none">
                            <option value="">بدون والد</option>
                            @foreach ($categories as $option)
                                <option value="{{ $option->id }}">{{ $option->name }}</option>
                            @endforeach
                        </select>
                    </label>

                    <label class="block">
                        <span class="text-xs text-muted">توضیح</span>
                        <textarea name="description" rows="3"
                                  class="mt-1.5 w-full border border-line-strong bg-paper px-3 py-2 text-xs leading-6 focus:border-ink focus:outline-none"></textarea>
                    </label>

                    <label class="block">
                        <span class="text-xs text-muted">ترتیب</span>
                        <input type="number" name="position" value="0" min="0" dir="ltr"
                               class="num mt-1.5 h-9 w-full border border-line-strong bg-paper px-3 text-sm focus:border-ink focus:outline-none">
                    </label>

                    <label class="flex items-center gap-2 text-xs text-muted">
                        <input type="checkbox" name="is_active" value="1" checked
                               class="h-3.5 w-3.5 rounded-none border-line-strong text-ink focus:ring-0">
                        فعال
                    </label>

                    <button type="submit" class="w-full bg-ink px-4 py-2.5 text-sm text-ivory transition-opacity hover:opacity-90">
                        ایجاد
                    </button>
                </form>
            </aside>
        @endcan
    </div>
@endsection

@extends('layouts.admin')

@section('title', 'دسته‌بندی‌ها')
@section('heading', 'دسته‌بندی‌ها')

@section('content')
    <div class="grid gap-4 xl:grid-cols-[1fr_20rem]">

        {{-- List --}}
        <div class="overflow-x-auto border border-line bg-paper">
            <table class="w-full text-xs">
                <thead class="border-b border-line text-muted">
                    <tr>
                        <th class="px-4 py-3 text-start font-normal">نام</th>
                        <th class="px-4 py-3 text-start font-normal">والد</th>
                        <th class="px-4 py-3 text-start font-normal">محصولات</th>
                        <th class="px-4 py-3 text-start font-normal">ترتیب</th>
                        <th class="px-4 py-3 text-start font-normal">وضعیت</th>
                        <th class="px-4 py-3 text-end font-normal">عملیات</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($categories as $category)
                        <tr class="hover:bg-surface">
                            <td class="px-4 py-3">
                                <p class="text-ink">{{ $category->name }}</p>
                                <p class="num mt-0.5 text-[0.625rem] text-muted" dir="ltr">{{ $category->slug }}</p>
                            </td>
                            <td class="px-4 py-3 text-muted">{{ $category->parent?->name ?? '—' }}</td>
                            <td class="num px-4 py-3 text-ink">{{ \App\Support\Persian::digits($category->products_count) }}</td>
                            <td class="num px-4 py-3 text-muted">{{ \App\Support\Persian::digits($category->position) }}</td>
                            <td class="px-4 py-3">
                                <div class="flex flex-wrap gap-1">
                                    <span class="px-2 py-0.5 text-[0.625rem] {{ $category->is_active ? 'bg-success-wash text-success' : 'bg-ivory-deep text-muted' }}">
                                        {{ $category->is_active ? 'فعال' : 'غیرفعال' }}
                                    </span>
                                    @if ($category->is_featured)
                                        <span class="bg-bronze-wash px-2 py-0.5 text-[0.625rem] text-bronze">ویژه</span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center justify-end gap-2">
                                    @can('update', $category)
                                        <a href="#cat-{{ $category->id }}" class="text-muted hover:text-ink" title="ویرایش">
                                            <i data-lucide="pencil" class="h-3.5 w-3.5"></i>
                                        </a>

                                        <form action="{{ route('admin.categories.destroy', $category) }}" method="POST"
                                              onsubmit="return confirm('این دسته حذف شود؟')">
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

                        {{-- Inline edit row --}}
                        <tr id="cat-{{ $category->id }}" class="hidden bg-surface">
                            <td colspan="6" class="px-4 py-4">
                                <form action="{{ route('admin.categories.update', $category) }}" method="POST" class="grid gap-3 sm:grid-cols-4">
                                    @csrf
                                    @method('PATCH')

                                    <input type="text" name="name" value="{{ $category->name }}" required
                                           class="border border-line-strong bg-paper px-2 py-1.5 text-xs focus:border-ink focus:outline-none">

                                    <select name="parent_id"
                                            class="border border-line-strong bg-paper px-2 py-1.5 text-xs focus:border-ink focus:outline-none">
                                        <option value="">بدون والد</option>
                                        @foreach ($categories->where('id', '!=', $category->id) as $option)
                                            <option value="{{ $option->id }}" @selected($category->parent_id === $option->id)>
                                                {{ $option->name }}
                                            </option>
                                        @endforeach
                                    </select>

                                    <input type="number" name="position" value="{{ $category->position }}" min="0" dir="ltr"
                                           class="num border border-line-strong bg-paper px-2 py-1.5 text-xs focus:border-ink focus:outline-none">

                                    <div class="flex items-center gap-3">
                                        <label class="flex items-center gap-1.5 text-[0.6875rem] text-muted">
                                            <input type="checkbox" name="is_active" value="1" @checked($category->is_active)
                                                   class="h-3.5 w-3.5 rounded-none border-line-strong text-ink focus:ring-0">
                                            فعال
                                        </label>
                                        <label class="flex items-center gap-1.5 text-[0.6875rem] text-muted">
                                            <input type="checkbox" name="is_featured" value="1" @checked($category->is_featured)
                                                   class="h-3.5 w-3.5 rounded-none border-line-strong text-ink focus:ring-0">
                                            ویژه
                                        </label>
                                    </div>

                                    <div class="grid gap-3 sm:col-span-4 sm:grid-cols-2">
                                        <label class="block text-[0.6875rem] text-muted">
                                            توضیح دسته (متن معرفی در صفحه دسته)
                                            <textarea name="description" rows="3"
                                                      class="mt-1 w-full border border-line-strong bg-paper px-2 py-1.5 text-xs leading-6 focus:border-ink focus:outline-none">{{ $category->description }}</textarea>
                                            <span class="mt-2 block text-[0.625rem] text-muted">راهنمای خرید (نمایش به‌صورت H2 در صفحه دسته)</span>
                                            <textarea name="buying_guide" rows="4"
                                                      class="mt-1 w-full border border-line-strong bg-paper px-2 py-1.5 text-xs leading-6 focus:border-ink focus:outline-none">{{ $category->buying_guide }}</textarea>
                                            <span class="mt-2 block text-[0.625rem] text-muted">ویژگی‌های اصلی (هر خط یک مورد)</span>
                                            <textarea name="characteristics" rows="3"
                                                      class="mt-1 w-full border border-line-strong bg-paper px-2 py-1.5 text-xs leading-6 focus:border-ink focus:outline-none">{{ implode("\n", (array) $category->characteristics) }}</textarea>
                                        </label>

                                        <div class="space-y-3">
                                            <label class="block text-[0.6875rem] text-muted">
                                                نشانی تصویر دسته
                                                <input type="text" name="image" dir="ltr" value="{{ $category->image }}"
                                                       class="num mt-1 w-full border border-line-strong bg-paper px-2 py-1.5 text-xs focus:border-ink focus:outline-none">
                                            </label>

                                            <label class="block text-[0.6875rem] text-muted">
                                                عنوان سئو
                                                <input type="text" name="meta_title" value="{{ $category->meta_title }}" maxlength="190"
                                                       class="mt-1 w-full border border-line-strong bg-paper px-2 py-1.5 text-xs focus:border-ink focus:outline-none">
                                            </label>

                                            <label class="block text-[0.6875rem] text-muted">
                                                توضیح متا
                                                <textarea name="meta_description" rows="2" maxlength="500"
                                                          class="mt-1 w-full border border-line-strong bg-paper px-2 py-1.5 text-xs leading-6 focus:border-ink focus:outline-none">{{ $category->meta_description }}</textarea>
                                            </label>
                                        </div>
                                    </div>

                                    @can('update', \App\Models\SeoEntry::class)
                                        <a href="{{ route('admin.seo.edit', 'catalog.category:'.$category->slug) }}"
                                           class="text-[0.625rem] text-bronze hover:underline sm:col-span-4">
                                            تنظیمات پیشرفته سئو (کنونیکال، robots، Open Graph)
                                        </a>
                                    @endcan

                                    <button type="submit" class="bg-ink px-3 py-1.5 text-xs text-ivory sm:col-span-4 sm:justify-self-start">
                                        ذخیره
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-12 text-center text-muted">دسته‌بندی‌ای ثبت نشده است.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Create --}}
        @can('create', \App\Models\Category::class)
            <aside class="border border-line bg-paper p-5">
                <h2 class="text-sm font-semibold text-ink">دسته جدید</h2>

                <form action="{{ route('admin.categories.store') }}" method="POST" class="mt-4 space-y-3">
                    @csrf

                    <div>
                        <label for="name" class="block text-xs text-muted">نام</label>
                        <input id="name" type="text" name="name" required
                               class="mt-1.5 w-full border border-line-strong bg-paper px-3 py-2 text-sm focus:border-ink focus:outline-none">
                    </div>

                    <div>
                        <label for="parent_id" class="block text-xs text-muted">والد</label>
                        <select id="parent_id" name="parent_id"
                                class="mt-1.5 w-full border border-line-strong bg-paper px-3 py-2 text-sm focus:border-ink focus:outline-none">
                            <option value="">بدون والد</option>
                            @foreach ($categories as $option)
                                <option value="{{ $option->id }}">{{ $option->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="position" class="block text-xs text-muted">ترتیب</label>
                        <input id="position" type="number" name="position" value="0" min="0" dir="ltr"
                               class="num mt-1.5 w-full border border-line-strong bg-paper px-3 py-2 text-sm focus:border-ink focus:outline-none">
                    </div>

                    <label class="flex items-center gap-2 text-xs text-muted">
                        <input type="checkbox" name="is_active" value="1" checked
                               class="h-3.5 w-3.5 rounded-none border-line-strong text-ink focus:ring-0">
                        فعال
                    </label>

                    <label class="flex items-center gap-2 text-xs text-muted">
                        <input type="checkbox" name="is_featured" value="1"
                               class="h-3.5 w-3.5 rounded-none border-line-strong text-ink focus:ring-0">
                        نمایش در صفحه اصلی
                    </label>

                    <div>
                        <label for="description" class="block text-xs text-muted">توضیح دسته</label>
                        <textarea id="description" name="description" rows="3"
                                  class="mt-1.5 w-full border border-line-strong bg-paper px-3 py-2 text-xs leading-6 focus:border-ink focus:outline-none"></textarea>
                    </div>

                    <div>
                        <label for="image" class="block text-xs text-muted">نشانی تصویر دسته</label>
                        <input id="image" type="text" name="image" dir="ltr" placeholder="/storage/categories/…"
                               class="num mt-1.5 w-full border border-line-strong bg-paper px-3 py-2 text-xs focus:border-ink focus:outline-none">
                    </div>

                    <div>
                        <label for="buying_guide" class="block text-xs text-muted">راهنمای خرید دسته</label>
                        <textarea id="buying_guide" name="buying_guide" rows="4"
                                  class="mt-1.5 w-full border border-line-strong bg-paper px-3 py-2 text-xs leading-6 focus:border-ink focus:outline-none"></textarea>
                    </div>

                    <div>
                        <label for="characteristics" class="block text-xs text-muted">ویژگی‌های اصلی (هر خط یک مورد)</label>
                        <textarea id="characteristics" name="characteristics" rows="3"
                                  class="mt-1.5 w-full border border-line-strong bg-paper px-3 py-2 text-xs leading-6 focus:border-ink focus:outline-none"></textarea>
                    </div>

                    <div>
                        <label for="meta_title" class="block text-xs text-muted">عنوان سئو</label>
                        <input id="meta_title" type="text" name="meta_title" maxlength="190"
                               class="mt-1.5 w-full border border-line-strong bg-paper px-3 py-2 text-xs focus:border-ink focus:outline-none">
                    </div>

                    <div>
                        <label for="meta_description" class="block text-xs text-muted">توضیح متا</label>
                        <textarea id="meta_description" name="meta_description" rows="2" maxlength="500"
                                  class="mt-1.5 w-full border border-line-strong bg-paper px-3 py-2 text-xs leading-6 focus:border-ink focus:outline-none"></textarea>
                    </div>

                    <button type="submit" class="w-full bg-ink px-4 py-2.5 text-sm text-ivory transition-opacity hover:opacity-90">
                        ایجاد
                    </button>
                </form>
            </aside>
        @endcan
    </div>
@endsection

@extends('layouts.admin')

@section('title', 'برندها')
@section('heading', 'برندها')

@section('content')
    <div class="grid gap-4 xl:grid-cols-[1fr_20rem]">
        <div class="overflow-x-auto border border-line bg-paper">
            <table class="w-full text-xs">
                <thead class="border-b border-line text-muted">
                    <tr>
                        <th class="px-4 py-3 text-start font-normal">نام</th>
                        <th class="px-4 py-3 text-start font-normal">محصولات</th>
                        <th class="px-4 py-3 text-start font-normal">ترتیب</th>
                        <th class="px-4 py-3 text-start font-normal">وضعیت</th>
                        <th class="px-4 py-3 text-end font-normal">عملیات</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($brands as $brand)
                        <tr class="hover:bg-surface">
                            <td class="px-4 py-3">
                                <p class="text-ink">{{ $brand->name }}</p>
                                <p class="num mt-0.5 text-[0.625rem] text-muted" dir="ltr">{{ $brand->slug }}</p>
                            </td>
                            <td class="num px-4 py-3 text-ink">{{ \App\Support\Persian::digits($brand->products_count) }}</td>
                            <td class="num px-4 py-3 text-muted">{{ \App\Support\Persian::digits($brand->position) }}</td>
                            <td class="px-4 py-3">
                                <span class="px-2 py-0.5 text-[0.625rem] {{ $brand->is_active ? 'bg-success-wash text-success' : 'bg-ivory-deep text-muted' }}">
                                    {{ $brand->is_active ? 'فعال' : 'غیرفعال' }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center justify-end gap-2">
                                    @can('update', $brand)
                                        <a href="#brand-{{ $brand->id }}" class="text-muted hover:text-ink" title="ویرایش">
                                            <i data-lucide="pencil" class="h-3.5 w-3.5"></i>
                                        </a>

                                        <form action="{{ route('admin.brands.destroy', $brand) }}" method="POST"
                                              onsubmit="return confirm('این برند حذف شود؟')">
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

                        <tr id="brand-{{ $brand->id }}" class="hidden bg-surface">
                            <td colspan="5" class="px-4 py-4">
                                <form action="{{ route('admin.brands.update', $brand) }}" method="POST" class="grid gap-3 sm:grid-cols-4">
                                    @csrf
                                    @method('PATCH')

                                    <input type="text" name="name" value="{{ $brand->name }}" required
                                           class="border border-line-strong bg-paper px-2 py-1.5 text-xs focus:border-ink focus:outline-none">
                                    <input type="number" name="position" value="{{ $brand->position }}" min="0" dir="ltr"
                                           class="num border border-line-strong bg-paper px-2 py-1.5 text-xs focus:border-ink focus:outline-none">
                                    <input type="url" name="website" value="{{ $brand->website }}" dir="ltr" placeholder="https://"
                                           class="border border-line-strong bg-paper px-2 py-1.5 text-xs focus:border-ink focus:outline-none">
                                    <label class="flex items-center gap-1.5 text-[0.6875rem] text-muted">
                                        <input type="checkbox" name="is_active" value="1" @checked($brand->is_active)
                                               class="h-3.5 w-3.5 rounded-none border-line-strong text-ink focus:ring-0">
                                        فعال
                                    </label>

                                    <button type="submit" class="bg-ink px-3 py-1.5 text-xs text-ivory sm:col-span-4 sm:justify-self-start">
                                        ذخیره
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-12 text-center text-muted">برندی ثبت نشده است.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @can('create', \App\Models\Brand::class)
            <aside class="border border-line bg-paper p-5">
                <h2 class="text-sm font-semibold text-ink">برند جدید</h2>

                <form action="{{ route('admin.brands.store') }}" method="POST" class="mt-4 space-y-3">
                    @csrf

                    <div>
                        <label for="name" class="block text-xs text-muted">نام</label>
                        <input id="name" type="text" name="name" required
                               class="mt-1.5 w-full border border-line-strong bg-paper px-3 py-2 text-sm focus:border-ink focus:outline-none">
                    </div>

                    <div>
                        <label for="website" class="block text-xs text-muted">وب‌سایت</label>
                        <input id="website" type="url" name="website" dir="ltr" placeholder="https://"
                               class="mt-1.5 w-full border border-line-strong bg-paper px-3 py-2 text-sm focus:border-ink focus:outline-none">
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

                    <button type="submit" class="w-full bg-ink px-4 py-2.5 text-sm text-ivory transition-opacity hover:opacity-90">
                        ایجاد
                    </button>
                </form>
            </aside>
        @endcan
    </div>
@endsection

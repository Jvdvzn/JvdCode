@extends('layouts.admin')

@section('title', 'نوشته‌ها')
@section('heading', 'نوشته‌های مجله')

@section('actions')
    @can('create', \App\Models\Article::class)
        <a href="{{ route('admin.articles.create') }}"
           class="bg-ink px-3 py-2 text-[0.6875rem] text-ivory hover:bg-ink-soft">
            نوشته جدید
        </a>
    @endcan
    <a href="{{ route('admin.article-categories.index') }}"
       class="border border-line-strong px-3 py-2 text-[0.6875rem] text-muted hover:border-ink hover:text-ink">
        دسته‌بندی‌ها
    </a>
@endsection

@section('content')
    <div class="flex flex-col gap-3 border border-line bg-paper p-3 lg:flex-row lg:items-center lg:justify-between">
        <div class="flex flex-wrap items-center gap-1">
            @php
                $tabs = [
                    '' => ['label' => 'همه', 'count' => $counts['all']],
                    'published' => ['label' => 'منتشرشده', 'count' => $counts['published']],
                    'scheduled' => ['label' => 'زمان‌بندی‌شده', 'count' => $counts['scheduled']],
                    'draft' => ['label' => 'پیش‌نویس', 'count' => $counts['draft']],
                ];
            @endphp

            @foreach ($tabs as $value => $tab)
                <a href="{{ route('admin.articles.index', array_filter(['status' => $value, 'category' => $categoryId ?: null, 'q' => $term ?: null])) }}"
                   class="px-3 py-1.5 text-[0.6875rem] transition-colors {{ $status === $value ? 'bg-ink text-ivory' : 'text-muted hover:bg-surface hover:text-ink' }}">
                    {{ $tab['label'] }}
                    <span class="num ms-1 text-[0.625rem] opacity-70">{{ \App\Support\Persian::digits($tab['count']) }}</span>
                </a>
            @endforeach
        </div>

        <form method="GET" action="{{ route('admin.articles.index') }}" class="flex flex-wrap items-center gap-2">
            @if ($status !== '')
                <input type="hidden" name="status" value="{{ $status }}">
            @endif

            <select name="category" class="h-8 border border-line-strong bg-paper px-2 text-xs focus:border-ink focus:outline-none">
                <option value="">همه دسته‌ها</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected($categoryId === $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>

            <input type="search" name="q" value="{{ $term }}" placeholder="عنوان…"
                   class="h-8 w-40 border border-line-strong bg-paper px-2 text-xs focus:border-ink focus:outline-none">
            <button type="submit" class="h-8 bg-ink px-3 text-[0.6875rem] text-ivory">فیلتر</button>
        </form>
    </div>

    <div class="mt-4 overflow-x-auto border border-line bg-paper">
        <table class="w-full text-xs">
            <thead class="border-b border-line text-muted">
                <tr>
                    <th class="px-4 py-3 text-start font-normal">عنوان</th>
                    <th class="px-4 py-3 text-start font-normal">دسته</th>
                    <th class="px-4 py-3 text-start font-normal">نویسنده</th>
                    <th class="px-4 py-3 text-start font-normal">وضعیت</th>
                    <th class="px-4 py-3 text-start font-normal">بازدید</th>
                    <th class="px-4 py-3 text-start font-normal">تاریخ</th>
                    <th class="px-4 py-3 text-end font-normal">عملیات</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                @forelse ($articles as $article)
                    <tr class="align-top hover:bg-surface">
                        <td class="max-w-96 px-4 py-3">
                            <p class="text-ink">{{ $article->title }}</p>
                            <p class="num mt-0.5 truncate text-[0.625rem] text-muted" dir="ltr">/blog/{{ $article->slug }}</p>
                        </td>
                        <td class="px-4 py-3 text-muted">{{ $article->category?->name ?? '—' }}</td>
                        <td class="px-4 py-3 text-muted">{{ $article->author?->name ?? '—' }}</td>
                        <td class="px-4 py-3">
                            @php
                                $chip = match (true) {
                                    $article->isScheduled() => 'bg-bronze-wash text-bronze',
                                    $article->isPublished() => 'bg-success-wash text-success',
                                    default => 'bg-ivory-deep text-muted',
                                };
                            @endphp
                            <span class="px-2 py-0.5 text-[0.625rem] {{ $chip }}">{{ $article->statusLabel() }}</span>
                        </td>
                        <td class="num px-4 py-3 text-muted">{{ \App\Support\Persian::digits($article->view_count) }}</td>
                        <td class="num px-4 py-3 text-muted">
                            {{ $article->published_at !== null ? \App\Support\Persian::digits($article->published_at->format('Y/m/d')) : '—' }}
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex items-center justify-end gap-3">
                                @can('update', $article)
                                    <a href="{{ route('admin.articles.edit', $article) }}" class="text-muted hover:text-ink" title="ویرایش">
                                        <i data-lucide="pencil" class="h-3.5 w-3.5"></i>
                                    </a>
                                    <a href="{{ route('admin.articles.preview', $article) }}" target="_blank" rel="noopener"
                                       class="text-muted hover:text-ink" title="پیش‌نمایش">
                                        <i data-lucide="external-link" class="h-3.5 w-3.5"></i>
                                    </a>

                                    <form action="{{ route('admin.articles.toggle', $article) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="text-muted hover:text-ink" title="{{ $article->isPublished() ? 'خروج از انتشار' : 'انتشار' }}">
                                            <i data-lucide="power" class="h-3.5 w-3.5"></i>
                                        </button>
                                    </form>
                                @endcan

                                @can('delete', $article)
                                    <form action="{{ route('admin.articles.destroy', $article) }}" method="POST"
                                          onsubmit="return confirm('این نوشته حذف شود؟')">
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
                @empty
                    <tr><td colspan="7" class="px-4 py-12 text-center text-muted">نوشته‌ای با این فیلتر پیدا نشد.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-6">
        {{ $articles->links() }}
    </div>
@endsection

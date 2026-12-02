@extends('layouts.admin')

@section('title', 'همه خطاها')
@section('heading', 'پایش خطا — همه خطاها')
@section('subheading', 'جست‌وجو، فیلتر و خروجی CSV از رویدادهای واقعی')

@section('content')
    @include('admin.monitoring.partials.tabs')

    <form method="GET" action="{{ route('admin.monitoring.errors.index') }}"
          class="grid gap-3 border border-line bg-paper p-4 md:grid-cols-2 xl:grid-cols-7">
        <div class="xl:col-span-2">
            <label for="q" class="block text-[0.6875rem] text-muted">جست‌وجو</label>
            <input id="q" type="text" name="q" value="{{ $filters['q'] ?? '' }}"
                   placeholder="پیام، فایل، مسیر، IP یا شناسه"
                   class="mt-1 w-full border border-line-strong bg-paper px-3 py-2 text-xs focus:border-ink focus:outline-none">
        </div>

        <div>
            <label for="severity" class="block text-[0.6875rem] text-muted">شدت</label>
            <select id="severity" name="severity"
                    class="mt-1 w-full border border-line-strong bg-paper px-2 py-2 text-xs focus:border-ink focus:outline-none">
                <option value="">همه</option>
                @foreach ($severities as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['severity'] ?? '') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="status" class="block text-[0.6875rem] text-muted">وضعیت</label>
            <select id="status" name="status"
                    class="mt-1 w-full border border-line-strong bg-paper px-2 py-2 text-xs focus:border-ink focus:outline-none">
                <option value="">همه</option>
                @foreach ($statuses as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="module" class="block text-[0.6875rem] text-muted">ماژول</label>
            <select id="module" name="module"
                    class="mt-1 w-full border border-line-strong bg-paper px-2 py-2 text-xs focus:border-ink focus:outline-none">
                <option value="">همه</option>
                @foreach ($modules as $module)
                    <option value="{{ $module->module }}" @selected(($filters['module'] ?? '') === $module->module)>
                        {{ \App\Models\ErrorEvent::moduleLabelFor($module->module) }} ({{ \App\Support\Persian::digits($module->total) }})
                    </option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="source" class="block text-[0.6875rem] text-muted">منبع</label>
            <select id="source" name="source"
                    class="mt-1 w-full border border-line-strong bg-paper px-2 py-2 text-xs focus:border-ink focus:outline-none">
                <option value="">همه</option>
                @foreach ($sources as $source)
                    <option value="{{ $source }}" @selected(($filters['source'] ?? '') === $source)>{{ $source }}</option>
                @endforeach
            </select>
        </div>

        <div class="flex gap-2">
            <div class="flex-1">
                <label for="from" class="block text-[0.6875rem] text-muted">از تاریخ</label>
                <input id="from" type="date" name="from" value="{{ $filters['from'] ?? '' }}" dir="ltr"
                       class="mt-1 w-full border border-line-strong bg-paper px-2 py-2 text-xs focus:border-ink focus:outline-none">
            </div>
            <div class="flex-1">
                <label for="to" class="block text-[0.6875rem] text-muted">تا تاریخ</label>
                <input id="to" type="date" name="to" value="{{ $filters['to'] ?? '' }}" dir="ltr"
                       class="mt-1 w-full border border-line-strong bg-paper px-2 py-2 text-xs focus:border-ink focus:outline-none">
            </div>
        </div>

        <div class="flex flex-wrap items-end gap-2 md:col-span-2 xl:col-span-7">
            <button type="submit" class="bg-ink px-4 py-2 text-xs text-ivory transition-opacity hover:opacity-90">
                اعمال فیلتر
            </button>

            @if (array_filter($filters ?? []))
                <a href="{{ route('admin.monitoring.errors.index') }}" class="px-3 py-2 text-xs text-muted hover:text-ink">
                    پاک کردن
                </a>
            @endif

            <a href="{{ route('admin.monitoring.errors.export', array_filter($filters ?? [])) }}"
               class="ms-auto flex items-center gap-1.5 border border-line-strong px-3 py-2 text-xs text-muted transition-colors hover:text-ink">
                <i data-lucide="download" class="h-3.5 w-3.5"></i>
                خروجی CSV
            </a>
        </div>
    </form>

    <div class="mt-4 overflow-x-auto border border-line bg-paper">
        <table class="w-full text-xs">
            <thead class="border-b border-line text-muted">
                <tr>
                    <th class="px-4 py-3 text-start font-normal">شدت</th>
                    <th class="px-4 py-3 text-start font-normal">پیام</th>
                    <th class="px-4 py-3 text-start font-normal">ماژول</th>
                    <th class="px-4 py-3 text-start font-normal">منبع</th>
                    <th class="px-4 py-3 text-start font-normal">وضعیت</th>
                    <th class="px-4 py-3 text-start font-normal">زمان</th>
                    <th class="px-4 py-3 text-start font-normal"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                @forelse ($events as $event)
                    <tr class="hover:bg-surface">
                        <td class="px-4 py-2.5">
                            <span class="border px-1.5 py-0.5 text-[0.625rem] {{ $event->severity->badgeClasses() }}">
                                {{ $event->severity->label() }}
                            </span>
                        </td>
                        <td class="max-w-md px-4 py-2.5">
                            <a href="{{ route('admin.monitoring.errors.show', $event) }}"
                               class="block text-ink hover:text-bronze-deep" dir="ltr">
                                {{ $event->shortMessage(120) }}
                            </a>
                            @if ($event->location() !== '—')
                                <p class="num mt-0.5 text-[0.625rem] text-muted-light" dir="ltr">{{ $event->location() }}</p>
                            @endif
                        </td>
                        <td class="px-4 py-2.5 text-muted">{{ $event->moduleLabel() }}</td>
                        <td class="num px-4 py-2.5 text-muted" dir="ltr">{{ $event->source }}</td>
                        <td class="px-4 py-2.5">
                            <span class="border px-1.5 py-0.5 text-[0.625rem] {{ $event->status->badgeClasses() }}">
                                {{ $event->status->label() }}
                            </span>
                        </td>
                        <td class="num px-4 py-2.5 text-muted">
                            {{ \App\Support\Persian::digits($event->created_at?->format('Y/m/d H:i')) }}
                        </td>
                        <td class="px-4 py-2.5 text-end">
                            <a href="{{ route('admin.monitoring.errors.show', $event) }}"
                               class="text-muted transition-colors hover:text-ink" aria-label="جزئیات خطا">
                                <i data-lucide="chevron-left" class="h-4 w-4"></i>
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-4 py-12 text-center text-muted">
                            با این فیلترها خطایی پیدا نشد.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $events->links() }}</div>
@endsection

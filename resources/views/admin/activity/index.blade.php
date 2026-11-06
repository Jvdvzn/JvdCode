@extends('layouts.admin')

@section('title', 'گزارش فعالیت')
@section('heading', 'گزارش فعالیت')

@section('content')
    <form method="GET" action="{{ route('admin.activity.index') }}"
          class="flex flex-wrap items-end gap-3 border border-line bg-paper p-4">
        <div>
            <label for="user" class="block text-[0.6875rem] text-muted">کاربر</label>
            <select id="user" name="user"
                    class="mt-1 border border-line-strong bg-paper px-3 py-2 text-xs focus:border-ink focus:outline-none">
                <option value="">همه</option>
                @foreach ($staff as $member)
                    <option value="{{ $member->id }}" @selected((string) ($filters['user'] ?? '') === (string) $member->id)>
                        {{ $member->name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="min-w-40 flex-1">
            <label for="action" class="block text-[0.6875rem] text-muted">نوع فعالیت</label>
            <input id="action" type="text" name="action" value="{{ $filters['action'] ?? '' }}"
                   placeholder="مثلاً order.status" dir="ltr"
                   class="mt-1 w-full border border-line-strong bg-paper px-3 py-2 text-xs focus:border-ink focus:outline-none">
        </div>

        <button type="submit" class="bg-ink px-4 py-2 text-xs text-ivory transition-opacity hover:opacity-90">
            اعمال
        </button>

        @if (array_filter($filters ?? []))
            <a href="{{ route('admin.activity.index') }}" class="px-3 py-2 text-xs text-muted hover:text-ink">پاک کردن</a>
        @endif
    </form>

    <div class="mt-4 overflow-x-auto border border-line bg-paper">
        <table class="w-full text-xs">
            <thead class="border-b border-line text-muted">
                <tr>
                    <th class="px-4 py-3 text-start font-normal">زمان</th>
                    <th class="px-4 py-3 text-start font-normal">کاربر</th>
                    <th class="px-4 py-3 text-start font-normal">فعالیت</th>
                    <th class="px-4 py-3 text-start font-normal">موضوع</th>
                    <th class="px-4 py-3 text-start font-normal">IP</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                @forelse ($logs as $log)
                    <tr class="hover:bg-surface">
                        <td class="num px-4 py-2.5 text-muted">
                            {{ \App\Support\Persian::digits($log->created_at->format('Y/m/d H:i')) }}
                        </td>
                        <td class="px-4 py-2.5 text-ink">{{ $log->user?->name ?? 'سیستم' }}</td>
                        <td class="num px-4 py-2.5 text-ink" dir="ltr">{{ $log->action }}</td>
                        <td class="num px-4 py-2.5 text-muted" dir="ltr">
                            @if ($log->subject_type)
                                {{ class_basename($log->subject_type) }}#{{ $log->subject_id }}
                            @else
                                —
                            @endif
                        </td>
                        <td class="num px-4 py-2.5 text-muted">{{ $log->ip_address ?? '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-12 text-center text-muted">فعالیتی ثبت نشده است.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $logs->links() }}</div>
@endsection

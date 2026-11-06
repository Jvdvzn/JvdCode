@extends('layouts.admin')

@section('title', 'کارکنان')
@section('heading', 'کارکنان و نقش‌ها')

@section('content')
    <div class="grid gap-4 xl:grid-cols-[1fr_20rem]">
        <div class="overflow-x-auto border border-line bg-paper">
            <table class="w-full text-xs">
                <thead class="border-b border-line text-muted">
                    <tr>
                        <th class="px-4 py-3 text-start font-normal">کاربر</th>
                        <th class="px-4 py-3 text-start font-normal">نقش</th>
                        <th class="px-4 py-3 text-start font-normal">وضعیت</th>
                        <th class="px-4 py-3 text-start font-normal">آخرین ورود</th>
                        <th class="px-4 py-3 text-end font-normal">عملیات</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($users as $user)
                        <tr class="hover:bg-surface">
                            <td class="px-4 py-3">
                                <p class="text-ink">{{ $user->name }}</p>
                                <p class="num mt-0.5 text-[0.625rem] text-muted" dir="ltr">{{ $user->email }}</p>
                            </td>
                            <td class="px-4 py-3">
                                <span class="px-2 py-0.5 text-[0.625rem] {{ $user->isAdmin() ? 'bg-bronze-wash text-bronze' : 'bg-ivory-deep text-muted' }}">
                                    {{ $user->role?->label() ?? '—' }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <span class="px-2 py-0.5 text-[0.625rem] {{ $user->is_active ? 'bg-success-wash text-success' : 'bg-danger-wash text-danger' }}">
                                    {{ $user->is_active ? 'فعال' : 'غیرفعال' }}
                                </span>
                            </td>
                            <td class="num px-4 py-3 text-muted">
                                {{ $user->last_login_at ? \App\Support\Persian::digits($user->last_login_at->format('Y/m/d')) : '—' }}
                            </td>
                            <td class="px-4 py-3">
                                @can('update', $user)
                                    <form action="{{ route('admin.users.update', $user) }}" method="POST"
                                          class="flex items-center justify-end gap-1.5">
                                        @csrf
                                        @method('PATCH')

                                        <select name="role"
                                                class="border border-line-strong bg-paper px-1.5 py-1 text-[0.625rem] focus:border-ink focus:outline-none">
                                            @foreach ($roles as $value => $label)
                                                <option value="{{ $value }}" @selected($user->role?->value === $value)>
                                                    {{ $label }}
                                                </option>
                                            @endforeach
                                        </select>

                                        <select name="is_active"
                                                class="border border-line-strong bg-paper px-1.5 py-1 text-[0.625rem] focus:border-ink focus:outline-none">
                                            <option value="1" @selected($user->is_active)>فعال</option>
                                            <option value="0" @selected(! $user->is_active)>غیرفعال</option>
                                        </select>

                                        <button type="submit" class="bg-ink px-2 py-1 text-[0.625rem] text-ivory">ذخیره</button>
                                    </form>
                                @endcan
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @can('create', \App\Models\User::class)
            <aside class="border border-line bg-paper p-5">
                <h2 class="text-sm font-semibold text-ink">کاربر جدید</h2>

                @if (empty($roles))
                    <p class="mt-3 text-xs text-muted">شما اجازه تخصیص نقشی را ندارید.</p>
                @else
                    <form action="{{ route('admin.users.store') }}" method="POST" class="mt-4 space-y-3">
                        @csrf

                        <div>
                            <label for="name" class="block text-xs text-muted">نام</label>
                            <input id="name" type="text" name="name" required
                                   class="mt-1.5 w-full border border-line-strong bg-paper px-3 py-2 text-sm focus:border-ink focus:outline-none">
                        </div>

                        <div>
                            <label for="email" class="block text-xs text-muted">ایمیل</label>
                            <input id="email" type="email" name="email" required dir="ltr"
                                   class="mt-1.5 w-full border border-line-strong bg-paper px-3 py-2 text-sm focus:border-ink focus:outline-none">
                        </div>

                        <div>
                            <label for="password" class="block text-xs text-muted">رمز عبور</label>
                            <input id="password" type="password" name="password" required minlength="8" dir="ltr"
                                   class="mt-1.5 w-full border border-line-strong bg-paper px-3 py-2 text-sm focus:border-ink focus:outline-none">
                        </div>

                        <div>
                            <label for="role" class="block text-xs text-muted">نقش</label>
                            <select id="role" name="role" required
                                    class="mt-1.5 w-full border border-line-strong bg-paper px-3 py-2 text-sm focus:border-ink focus:outline-none">
                                @foreach ($roles as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>

                        <button type="submit" class="w-full bg-ink px-4 py-2.5 text-sm text-ivory transition-opacity hover:opacity-90">
                            ایجاد
                        </button>
                    </form>
                @endif
            </aside>
        @endcan
    </div>

    <div class="mt-4">{{ $users->links() }}</div>
@endsection

<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\AdminActivityLog;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Staff accounts. Creating and changing them is restricted to a super
 * administrator by UserPolicy, and a super administrator cannot remove their
 * own access.
 */
class UserController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', User::class);

        return view('admin.users.index', [
            'users' => User::query()->orderByDesc('role')->orderBy('name')->paginate(25),
            'roles' => $this->assignableRoles(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', User::class);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'role' => ['required', 'string', Rule::enum(UserRole::class)],
        ]);

        $role = UserRole::from($validated['role']);

        if (! $request->user()->canAssignRole($role)) {
            return back()->withErrors(['role' => 'شما اجازه تخصیص این نقش را ندارید.']);
        }

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'role' => $role,
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        AdminActivityLog::record('user.created', $user, ['role' => $role->value]);

        return back()->with('status', 'کاربر ایجاد شد.');
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $this->authorize('update', $user);

        $validated = $request->validate([
            'role' => ['sometimes', 'string', Rule::enum(UserRole::class)],
            'is_active' => ['sometimes', 'boolean'],
            'password' => ['sometimes', 'nullable', 'string', 'min:8'],
        ]);

        if (isset($validated['role'])) {
            $role = UserRole::from($validated['role']);

            if (! $request->user()->canAssignRole($role)) {
                return back()->withErrors(['role' => 'شما اجازه تخصیص این نقش را ندارید.']);
            }

            $user->role = $role;
        }

        if (array_key_exists('is_active', $validated)) {
            $user->is_active = (bool) $validated['is_active'];
        }

        if (! empty($validated['password'])) {
            $user->password = $validated['password'];
        }

        $user->save();

        AdminActivityLog::record('user.updated', $user, ['role' => $user->role?->value, 'is_active' => $user->is_active]);

        return back()->with('status', 'کاربر به‌روزرسانی شد.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        $this->authorize('delete', $user);

        if ($user->id === $request->user()->id) {
            return back()->withErrors(['user' => 'حساب خودتان را نمی‌توانید حذف کنید.']);
        }

        // Staff accounts are deactivated rather than deleted so the audit log
        // keeps resolving a real name.
        $user->forceFill(['is_active' => false])->save();
        $user->delete();

        AdminActivityLog::record('user.deactivated', $user);

        return back()->with('status', 'حساب کاربر غیرفعال شد.');
    }

    /** @return array<string, string> */
    private function assignableRoles(): array
    {
        return collect(UserRole::cases())
            ->filter(fn (UserRole $role) => auth()->user()->canAssignRole($role))
            ->mapWithKeys(fn (UserRole $role) => [$role->value => $role->label()])
            ->all();
    }
}

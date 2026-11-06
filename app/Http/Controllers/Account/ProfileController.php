<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Support\Persian;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;

class ProfileController extends Controller
{
    public function show(Request $request): View
    {
        $user = $request->user();

        return view('account.profile', [
            'user' => $user,
            'stats' => [
                'orders' => $user->orders()->count(),
                'wishlist' => $user->wishlist()->first()?->items()->count() ?? 0,
                'reviews' => $user->reviews()->count(),
            ],
            'recentOrders' => $user->orders()->latest()->limit(3)->get(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:190', 'unique:users,email,'.$user->id],
            'phone' => ['nullable', 'string', 'max:20', function (string $attribute, mixed $value, \Closure $fail): void {
                if (filled($value) && ! Persian::isValidMobile((string) $value)) {
                    $fail('شماره موبایل باید با ۰۹ شروع شود و ۱۱ رقم باشد.');
                }
            }, 'unique:users,phone,'.$user->id],
        ]);

        $user->fill([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => filled($validated['phone'] ?? null)
                ? Persian::normalizePhone($validated['phone'])
                : null,
        ]);

        // Changing the email invalidates the previous verification.
        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        return back()->with('status', 'اطلاعات حساب به‌روزرسانی شد.');
    }

    public function password(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'string', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $request->user()->update(['password' => $validated['password']]);

        return back()->with('status', 'رمز عبور تغییر کرد.');
    }
}

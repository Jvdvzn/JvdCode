<?php

namespace App\Http\Controllers\Auth;

use App\Enums\ErrorSeverity;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\ErrorEvent;
use App\Models\User;
use App\Services\Monitoring\ErrorMonitor;
use App\Support\Persian;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Throwable;

class RegisterController extends Controller
{
    public function show(): View
    {
        return view('auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        try {
            $validated = $request->validate([
                'name' => ['required', 'string', 'max:120'],
                'email' => ['required', 'string', 'email', 'max:190', 'unique:users,email'],
                'phone' => ['required', 'string', 'max:20', function (string $attribute, mixed $value, \Closure $fail): void {
                    if (! Persian::isValidMobile((string) $value)) {
                        $fail('شماره موبایل باید با ۰۹ شروع شود و ۱۱ رقم باشد.');
                    }
                }, 'unique:users,phone'],
                'password' => ['required', 'confirmed', Password::min(8)],
            ]);
        } catch (ValidationException $exception) {
            // A failed sign-up is a security signal, but the submitted values
            // (especially the password) must never reach the monitoring store.
            try {
                app(ErrorMonitor::class)->recordMessage(
                    message: 'Failed registration attempt: '.implode(', ', array_keys($exception->errors())),
                    severity: ErrorSeverity::Warning,
                    module: 'auth',
                    context: ['fields' => array_keys($exception->errors())],
                    request: $request,
                    source: ErrorEvent::SOURCE_AUTH,
                    exceptionClass: ValidationException::class,
                );
            } catch (Throwable) {
                // Registration must behave exactly the same without monitoring.
            }

            throw $exception;
        }

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => Persian::normalizePhone($validated['phone']),
            'password' => $validated['password'],
            'role' => UserRole::Customer,
            'is_active' => true,
        ]);

        Auth::login($user);

        $request->session()->regenerate();

        // CartService merges the guest cart on the next cart() call, which the
        // cart page triggers immediately.
        return redirect()->route('account.profile')
            ->with('status', 'حساب کاربری شما ساخته شد.');
    }
}

<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Support\Persian;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    private const MAX_ATTEMPTS = 5;

    public function show(): View
    {
        return view('auth.login');
    }

    /**
     * Accepts either an email address or an Iranian mobile number, so a
     * customer who registered with a phone can sign in with it.
     */
    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'identifier' => ['required', 'string', 'max:190'],
            'password' => ['required', 'string'],
        ]);

        $identifier = Persian::normalize($credentials['identifier']);
        $field = filter_var($identifier, FILTER_VALIDATE_EMAIL) ? 'email' : 'phone';

        if ($field === 'phone') {
            $identifier = Persian::normalizePhone($identifier);
        }

        $this->ensureIsNotRateLimited($request, $identifier);

        $authenticated = Auth::attempt(
            [$field => $identifier, 'password' => $credentials['password']],
            $request->boolean('remember'),
        );

        if (! $authenticated) {
            RateLimiter::hit($this->throttleKey($request, $identifier));

            throw ValidationException::withMessages([
                'identifier' => 'اطلاعات ورود نامصحح است.',
            ]);
        }

        // A soft-deleted or disabled account must not hold a session.
        if (! Auth::user()->is_active) {
            Auth::logout();

            throw ValidationException::withMessages([
                'identifier' => 'این حساب کاربری غیرفعال شده است.',
            ]);
        }

        RateLimiter::clear($this->throttleKey($request, $identifier));

        $request->session()->regenerate();

        Auth::user()->forceFill(['last_login_at' => now()])->save();

        return redirect()->intended(
            Auth::user()->isAdmin() ? route('admin.dashboard') : route('account.profile'),
        );
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    private function ensureIsNotRateLimited(Request $request, string $identifier): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey($request, $identifier), self::MAX_ATTEMPTS)) {
            return;
        }

        $seconds = RateLimiter::availableIn($this->throttleKey($request, $identifier));

        throw ValidationException::withMessages([
            'identifier' => 'تلاش‌های ناموفق زیاد بوده است. لطفاً '.$seconds.' ثانیه دیگر تلاش کنید.',
        ]);
    }

    private function throttleKey(Request $request, string $identifier): string
    {
        return Str::transliterate(Str::lower($identifier).'|'.$request->ip());
    }
}

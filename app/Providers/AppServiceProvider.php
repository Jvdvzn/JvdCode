<?php

namespace App\Providers;

use App\Enums\ErrorSeverity;
use App\Models\Category;
use App\Models\ErrorEvent;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StoreSetting;
use App\Models\User;
use App\Observers\ProductObserver;
use App\Observers\ProductVariantObserver;
use App\Services\CartService;
use App\Services\Monitoring\ErrorMonitor;
use App\Services\Payment\PaymentManager;
use App\Support\StoreContact;
use ErrorException;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Throwable;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // One gateway registry per request: it holds configuration state and
        // must be shared so initiate() and callback() resolve identically.
        $this->app->singleton(PaymentManager::class, fn () => new PaymentManager);

        // The monitor holds a re-entrancy guard and the schema probe, so a
        // single instance per request (or job) is both safer and cheaper.
        $this->app->singleton(ErrorMonitor::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Laravel does not auto-discover observers; the search haystack must
        // be refreshed on every product and variant write.
        Product::observe(ProductObserver::class);
        ProductVariant::observe(ProductVariantObserver::class);

        $this->shareStorefrontChrome();
        $this->registerErrorMonitoring();
        $this->registerAssistantRateLimiter();
    }

    /**
     * The public assistant costs money per request, so it gets a tighter
     * limiter than the storefront: per-minute and per-day caps per IP.
     */
    private function registerAssistantRateLimiter(): void
    {
        RateLimiter::for('assistant-chat', fn (Request $request) => [
            Limit::perMinute((int) config('assistant.public.rate_per_minute', 8))->by($request->ip() ?: 'unknown'),
            Limit::perDay((int) config('assistant.public.rate_per_day', 120))->by($request->ip() ?: 'unknown'),
        ]);
    }

    /**
     * Wires the capture paths that are not middleware or exception rendering:
     * log records, failed logins, lockouts, the frontend rate limit and a
     * last-resort handler for true PHP fatals.
     */
    private function registerErrorMonitoring(): void
    {
        // Failed logins and log records are captured by the listeners in
        // app/Listeners — Laravel discovers them automatically, so only the
        // closure below needs explicit registration.
        Event::listen(Lockout::class, function (Lockout $event): void {
            try {
                app(ErrorMonitor::class)->recordMessage(
                    message: 'Login attempts throttled',
                    severity: ErrorSeverity::Warning,
                    module: 'auth',
                    context: ['identifier' => $event->request?->input('identifier')],
                    source: ErrorEvent::SOURCE_AUTH,
                    exceptionClass: Lockout::class,
                );
            } catch (Throwable) {
                // Never interfere with the authentication flow.
            }
        });

        RateLimiter::for('frontend-errors', fn (Request $request) => Limit::perMinute(
            (int) config('error-monitor.frontend.max_per_minute', 30),
        )->by($request->ip() ?: 'unknown'));

        View::composer('layouts.admin', function ($view): void {
            $user = auth()->user();
            $alerts = collect();
            $unread = 0;

            if ($user instanceof User && $user->role?->isPrivileged()) {
                try {
                    $unread = $user->unreadNotifications()->count();
                    $alerts = $user->notifications()->latest()->limit(6)->get();
                } catch (Throwable) {
                    // Before the monitoring migration has run there is no
                    // notifications table; the panel must still render.
                }
            }

            $view->with([
                'monitorUnread' => $unread,
                'monitorAlerts' => $alerts,
            ]);
        });

        $this->registerFatalErrorHandler();
    }

    /**
     * Laravel handles most fatals, but a parse error in a view compiled at
     * runtime or a true E_ERROR can bypass it. error_get_last() is the only
     * reliable source at shutdown.
     */
    private function registerFatalErrorHandler(): void
    {
        static $registered = false;

        if ($registered) {
            return;
        }

        $registered = true;

        register_shutdown_function(function (): void {
            $error = error_get_last();

            $fatalTypes = [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR];

            if ($error === null || ! in_array($error['type'], $fatalTypes, true)) {
                return;
            }

            try {
                app(ErrorMonitor::class)->recordException(
                    new ErrorException($error['message'], 0, $error['type'], $error['file'], $error['line']),
                    module: 'application',
                    severity: ErrorSeverity::Critical,
                );
            } catch (Throwable) {
                // Nothing left to do at shutdown.
            }
        });
    }

    /**
     * Data every storefront page needs in its chrome: the navigation tree,
     * the cart badge and the owner-editable store identity.
     *
     * Shared on the layout only — resolving the cart on admin or error pages
     * would create a session cart nobody asked for.
     */
    private function shareStorefrontChrome(): void
    {
        View::composer('layouts.app', function ($view): void {
            $view->with([
                'navCategories' => Category::query()
                    ->active()
                    ->roots()
                    ->with(['children' => fn ($query) => $query->where('is_active', true)->orderBy('position')])
                    ->orderBy('position')
                    ->get(),

                'cartCount' => app(CartService::class)->count(),
                'cartSubtotal' => app(CartService::class)->subtotal(),

                'storeName' => StoreContact::name(),
                'storeTagline' => StoreContact::tagline(),
                'storeInstagram' => StoreContact::instagram(),
                'storeAddress' => StoreContact::address(),
                'storePhone' => StoreContact::phone(),
                'storeEmail' => StoreContact::email(),
                'footerNote' => StoreSetting::get('footer_note'),
            ]);
        });
    }
}

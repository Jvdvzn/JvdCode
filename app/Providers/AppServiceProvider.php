<?php

namespace App\Providers;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StoreSetting;
use App\Observers\ProductObserver;
use App\Observers\ProductVariantObserver;
use App\Services\CartService;
use App\Services\Payment\PaymentManager;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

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

                'storeName' => StoreSetting::get('store_name', config('app.name')),
                'storeTagline' => StoreSetting::get('store_tagline'),
                'storeInstagram' => StoreSetting::get('store_instagram'),
                'storeAddress' => StoreSetting::get('store_address'),
                'storePhone' => StoreSetting::get('store_phone'),
                'storeEmail' => StoreSetting::get('store_email'),
                'footerNote' => StoreSetting::get('footer_note'),
            ]);
        });
    }
}

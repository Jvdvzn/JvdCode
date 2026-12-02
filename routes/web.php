<?php

use App\Http\Controllers\Account;
use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth;
use App\Http\Controllers\Monitoring;
use App\Http\Controllers\Storefront;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

/*
|--------------------------------------------------------------------------
| Storefront
|--------------------------------------------------------------------------
*/

Route::get('/', Storefront\HomeController::class)->name('home');

Route::get('/catalog', [Storefront\CatalogController::class, 'index'])->name('catalog.index');
Route::get('/search', [Storefront\CatalogController::class, 'search'])->name('search');
Route::get('/suggest', [Storefront\CatalogController::class, 'suggest'])
    ->middleware('throttle:60,1')
    ->name('suggest');
Route::get('/brand/{brand:slug}', [Storefront\CatalogController::class, 'brand'])->name('brand.show');
Route::get('/collection/{collection:slug}', [Storefront\CatalogController::class, 'collection'])->name('collection.show');
Route::get('/page/{page:slug}', [Storefront\PageController::class, 'show'])->name('page.show');

Route::get('/product/{product:slug}', [Storefront\ProductController::class, 'show'])->name('product.show');

/*
| Fallback delivery for uploaded product images. The normal path is the
| `public/storage` symlink served by the web server; this route only answers
| when that link is missing (a common local-install slip), so a stored image
| is never replaced by a placeholder.
*/
Route::get('/media/products/{path}', function (string $path) {
    // Only hash-named files directly inside the products folder; a traversal
    // attempt is a plain 404.
    abort_if(str_contains($path, '..'), 404);

    $file = 'products/'.$path;

    abort_unless(Storage::disk('public')->exists($file), 404);

    return Storage::disk('public')->response($file, null, [
        'Cache-Control' => 'public, max-age=604800, immutable',
    ]);
})->where('path', '[A-Za-z0-9._-]+')->name('media.product');

Route::post('/product/{product:slug}/reviews', [Storefront\ProductController::class, 'storeReview'])
    ->middleware(['auth', 'active', 'throttle:5,1'])
    ->name('product.reviews.store');

/*
|--------------------------------------------------------------------------
| Editorial, contact & prescriptions
|--------------------------------------------------------------------------
*/

Route::get('/blog', [Storefront\BlogController::class, 'index'])->name('blog.index');
Route::get('/blog/category/{category:slug}', [Storefront\BlogController::class, 'category'])->name('blog.category');
Route::get('/blog/tag/{tag:slug}', [Storefront\BlogController::class, 'tag'])->name('blog.tag');
Route::get('/blog/{article:slug}', [Storefront\BlogController::class, 'show'])->name('blog.show');

Route::get('/contact', [Storefront\ContactController::class, 'show'])->name('contact');
Route::post('/contact', [Storefront\ContactController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('contact.store');

// Prescription attachments are private: only the owner or staff may read them,
// which the controller re-checks before streaming the file.
Route::get('/prescription/{prescription}/file', Storefront\PrescriptionFileController::class)
    ->middleware(['auth', 'active'])
    ->name('prescription.file');

/*
|--------------------------------------------------------------------------
| Lens configurator
|--------------------------------------------------------------------------
*/

Route::prefix('configurator/{product:slug}')->name('configurator.')->group(function () {
    Route::post('start', [Storefront\ConfiguratorController::class, 'start'])->name('start');

    Route::get('lens', [Storefront\ConfiguratorController::class, 'lens'])->name('lens');
    Route::post('lens', [Storefront\ConfiguratorController::class, 'storeLens'])->name('lens.store');

    Route::get('options', [Storefront\ConfiguratorController::class, 'options'])->name('options');
    Route::post('options', [Storefront\ConfiguratorController::class, 'storeOptions'])->name('options.store');

    Route::get('prescription', [Storefront\ConfiguratorController::class, 'prescription'])->name('prescription');
    Route::post('prescription', [Storefront\ConfiguratorController::class, 'storePrescription'])->name('prescription.store');

    Route::get('review', [Storefront\ConfiguratorController::class, 'review'])->name('review');
    Route::post('add', [Storefront\ConfiguratorController::class, 'addToCart'])->name('add');
    Route::get('edit/{item}', [Storefront\ConfiguratorController::class, 'edit'])->name('edit');
    Route::delete('/', [Storefront\ConfiguratorController::class, 'reset'])->name('reset');
});

/*
|--------------------------------------------------------------------------
| Shopping assistant
|--------------------------------------------------------------------------
*/

Route::prefix('assistant')->name('assistant.')->group(function () {
    Route::get('chat', [Storefront\AssistantChatController::class, 'show'])->name('chat.show');
    Route::post('chat', [Storefront\AssistantChatController::class, 'store'])
        ->middleware('throttle:20,1')
        ->name('chat.store');
    Route::delete('chat', [Storefront\AssistantChatController::class, 'destroy'])->name('chat.destroy');
});

/*
|--------------------------------------------------------------------------
| Machine-readable endpoints & error ingestion
|--------------------------------------------------------------------------
*/

Route::get('/robots.txt', Storefront\RobotsController::class)->name('robots');
Route::get('/sitemap.xml', Storefront\SitemapController::class)->name('sitemap');
Route::get('/llms.txt', [Storefront\LlmsController::class, 'index'])->name('llms.index');
Route::get('/llms-full.txt', [Storefront\LlmsController::class, 'full'])->name('llms.full');

// Every visitor's browser may report here, so the payload is re-validated and
// sanitised server-side and the endpoint is rate limited per IP.
Route::post('/monitoring/frontend', Monitoring\FrontendErrorController::class)
    ->middleware('throttle:60,1')
    ->name('monitoring.frontend.report');

/*
|--------------------------------------------------------------------------
| Cart
|--------------------------------------------------------------------------
*/

Route::prefix('cart')->name('cart.')->group(function () {
    Route::get('/', [Storefront\CartController::class, 'index'])->name('index');
    Route::get('/drawer', [Storefront\CartController::class, 'drawer'])->name('drawer');
    Route::post('/', [Storefront\CartController::class, 'add'])->middleware('throttle:40,1')->name('add');
    Route::patch('/{item}', [Storefront\CartController::class, 'update'])->name('update');
    Route::delete('/{item}', [Storefront\CartController::class, 'remove'])->name('remove');
    Route::delete('/', [Storefront\CartController::class, 'clear'])->name('clear');
    Route::post('/coupon', [Storefront\CartController::class, 'applyCoupon'])->middleware('throttle:20,1')->name('coupon');
    Route::delete('/coupon', [Storefront\CartController::class, 'removeCoupon'])->name('coupon.remove');
});

Route::post('/buy-now', [Storefront\CartController::class, 'buyNow'])
    ->middleware('throttle:20,1')
    ->name('cart.buy-now');

Route::middleware('auth')->group(function () {
    Route::get('/wishlist', [Storefront\WishlistController::class, 'index'])->name('wishlist.index');
    Route::post('/wishlist/{product:id}', [Storefront\WishlistController::class, 'toggle'])->name('wishlist.toggle');
});

/*
|--------------------------------------------------------------------------
| Checkout & payment
|--------------------------------------------------------------------------
*/

Route::get('/checkout', [Storefront\CheckoutController::class, 'show'])->name('checkout.show');
Route::post('/checkout', [Storefront\CheckoutController::class, 'place'])
    ->middleware('throttle:10,1')
    ->name('checkout.place');

Route::post('/payment/{order}', [Storefront\PaymentController::class, 'initiate'])
    ->middleware('throttle:10,1')
    ->name('payment.initiate');

// Reached by the provider's browser redirect: query parameters only, verified
// server-side before anything is marked paid.
Route::get('/payment/callback/{gateway}', [Storefront\PaymentController::class, 'callback'])
    ->name('payment.callback');

Route::get('/payment/result/{order}', [Storefront\PaymentController::class, 'result'])->name('payment.result');

if (app()->environment(['local', 'testing'])) {
    Route::get('/dev/bank/{authority}', [Storefront\PaymentController::class, 'simulate'])->name('payment.fake.show');
    Route::get('/dev/bank/{authority}/approve', fn (string $authority) => app(Storefront\PaymentController::class)->simulateOutcome($authority, 'OK'))->name('payment.fake.approve');
    Route::get('/dev/bank/{authority}/cancel', fn (string $authority) => app(Storefront\PaymentController::class)->simulateOutcome($authority, 'NOK'))->name('payment.fake.cancel');
}

/*
|--------------------------------------------------------------------------
| Authentication
|--------------------------------------------------------------------------
*/

Route::middleware('guest')->group(function () {
    Route::get('/login', [Auth\LoginController::class, 'show'])->name('login');
    Route::post('/login', [Auth\LoginController::class, 'login'])->middleware('throttle:10,1')->name('login.attempt');

    Route::get('/register', [Auth\RegisterController::class, 'show'])->name('register');
    Route::post('/register', [Auth\RegisterController::class, 'register'])->middleware('throttle:10,1')->name('register.attempt');

    Route::get('/forgot-password', [Auth\PasswordResetController::class, 'request'])->name('password.request');
    Route::post('/forgot-password', [Auth\PasswordResetController::class, 'email'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [Auth\PasswordResetController::class, 'reset'])->name('password.reset');
    Route::post('/reset-password', [Auth\PasswordResetController::class, 'update'])->name('password.store');
});

Route::post('/logout', [Auth\LoginController::class, 'logout'])->middleware('auth')->name('logout');

/*
|--------------------------------------------------------------------------
| Customer account
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'active'])->prefix('account')->name('account.')->group(function () {
    Route::get('/', [Account\ProfileController::class, 'show'])->name('profile');
    Route::patch('/', [Account\ProfileController::class, 'update'])->name('profile.update');
    Route::patch('/password', [Account\ProfileController::class, 'password'])->name('password.update');

    Route::get('/addresses', [Account\AddressController::class, 'index'])->name('addresses');
    Route::post('/addresses', [Account\AddressController::class, 'store'])->name('addresses.store');
    Route::patch('/addresses/{address}', [Account\AddressController::class, 'update'])->name('addresses.update');
    Route::delete('/addresses/{address}', [Account\AddressController::class, 'destroy'])->name('addresses.destroy');

    Route::get('/orders', [Account\OrderController::class, 'index'])->name('orders');
    Route::get('/orders/{order:number}', [Account\OrderController::class, 'show'])->name('orders.show');

    Route::get('/reviews', [Account\ReviewController::class, 'index'])->name('reviews');

    Route::get('/recently-viewed', [Account\RecentlyViewController::class, 'index'])->name('recently-viewed');
});

/*
|--------------------------------------------------------------------------
| Newsletter
|--------------------------------------------------------------------------
*/

Route::post('/newsletter', [Storefront\NewsletterController::class, 'subscribe'])
    ->middleware('throttle:5,1')
    ->name('newsletter.subscribe');

/*
|--------------------------------------------------------------------------
| Admin
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'active', 'staff'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', Admin\DashboardController::class)->name('dashboard');

    Route::get('products', [Admin\ProductController::class, 'index'])->name('products.index');
    Route::get('products/create', [Admin\ProductController::class, 'create'])->name('products.create');
    Route::post('products', [Admin\ProductController::class, 'store'])->name('products.store');
    Route::get('products/{product:id}/edit', [Admin\ProductController::class, 'edit'])->name('products.edit');
    Route::patch('products/{product:id}', [Admin\ProductController::class, 'update'])->name('products.update');
    Route::delete('products/{product:id}', [Admin\ProductController::class, 'destroy'])->name('products.destroy');
    Route::post('products/{product:id}/toggle', [Admin\ProductController::class, 'toggle'])->name('products.toggle');
    Route::post('products/{product:id}/duplicate', [Admin\ProductController::class, 'duplicate'])->name('products.duplicate');

    Route::get('products/import/template', [Admin\ProductController::class, 'importTemplate'])->name('products.import.template');
    Route::post('products/import', [Admin\ProductController::class, 'import'])->name('products.import');

    Route::get('categories', [Admin\CategoryController::class, 'index'])->name('categories.index');
    Route::post('categories', [Admin\CategoryController::class, 'store'])->name('categories.store');
    Route::patch('categories/{category}', [Admin\CategoryController::class, 'update'])->name('categories.update');
    Route::delete('categories/{category}', [Admin\CategoryController::class, 'destroy'])->name('categories.destroy');

    Route::get('brands', [Admin\BrandController::class, 'index'])->name('brands.index');
    Route::post('brands', [Admin\BrandController::class, 'store'])->name('brands.store');
    Route::patch('brands/{brand}', [Admin\BrandController::class, 'update'])->name('brands.update');
    Route::delete('brands/{brand}', [Admin\BrandController::class, 'destroy'])->name('brands.destroy');

    Route::get('collections', [Admin\CollectionController::class, 'index'])->name('collections.index');
    Route::post('collections', [Admin\CollectionController::class, 'store'])->name('collections.store');
    Route::patch('collections/{collection}', [Admin\CollectionController::class, 'update'])->name('collections.update');
    Route::delete('collections/{collection}', [Admin\CollectionController::class, 'destroy'])->name('collections.destroy');

    Route::get('orders', [Admin\OrderController::class, 'index'])->name('orders.index');
    Route::get('orders/{order:number}', [Admin\OrderController::class, 'show'])->name('orders.show');
    Route::patch('orders/{order:number}/status', [Admin\OrderController::class, 'status'])->name('orders.status');
    Route::patch('orders/{order:number}/notes', [Admin\OrderController::class, 'notes'])->name('orders.notes');
    Route::get('orders/{order:number}/invoice', [Admin\OrderController::class, 'invoice'])->name('orders.invoice');

    Route::get('customers', [Admin\CustomerController::class, 'index'])->name('customers.index');
    Route::get('customers/{user}', [Admin\CustomerController::class, 'show'])->name('customers.show');
    Route::patch('customers/{user}', [Admin\CustomerController::class, 'update'])->name('customers.update');

    Route::get('inventory', [Admin\InventoryController::class, 'index'])->name('inventory.index');
    Route::post('inventory/adjust', [Admin\InventoryController::class, 'adjust'])->name('inventory.adjust');
    Route::get('inventory/movements', [Admin\InventoryController::class, 'movements'])->name('inventory.movements');

    Route::get('coupons', [Admin\CouponController::class, 'index'])->name('coupons.index');
    Route::post('coupons', [Admin\CouponController::class, 'store'])->name('coupons.store');
    Route::patch('coupons/{coupon}', [Admin\CouponController::class, 'update'])->name('coupons.update');
    Route::delete('coupons/{coupon}', [Admin\CouponController::class, 'destroy'])->name('coupons.destroy');

    Route::get('reviews', [Admin\ReviewController::class, 'index'])->name('reviews.index');
    Route::patch('reviews/{review}', [Admin\ReviewController::class, 'update'])->name('reviews.update');

    Route::get('content', [Admin\ContentController::class, 'index'])->name('content.index');
    Route::put('content/banners', [Admin\ContentController::class, 'saveBanners'])->name('content.banners');
    Route::put('content/sections', [Admin\ContentController::class, 'saveSections'])->name('content.sections');
    Route::put('content/announcements', [Admin\ContentController::class, 'saveAnnouncements'])->name('content.announcements');

    Route::get('settings', [Admin\SettingController::class, 'index'])->name('settings.index');
    Route::put('settings', [Admin\SettingController::class, 'update'])->name('settings.update');

    Route::get('users', [Admin\UserController::class, 'index'])->name('users.index');
    Route::post('users', [Admin\UserController::class, 'store'])->name('users.store');
    Route::patch('users/{user}', [Admin\UserController::class, 'update'])->name('users.update');
    Route::delete('users/{user}', [Admin\UserController::class, 'destroy'])->name('users.destroy');

    Route::get('activity', [Admin\ActivityLogController::class, 'index'])->name('activity.index');

    /*
    | Editorial: articles, their categories and the SEO entries.
    */

    Route::get('articles', [Admin\ArticleController::class, 'index'])->name('articles.index');
    Route::get('articles/create', [Admin\ArticleController::class, 'create'])->name('articles.create');
    Route::post('articles', [Admin\ArticleController::class, 'store'])->name('articles.store');
    Route::post('articles/ai-draft', [Admin\ArticleController::class, 'aiDraft'])->name('articles.ai-draft');
    Route::get('articles/{article}/preview', [Admin\ArticleController::class, 'preview'])->name('articles.preview');
    Route::get('articles/{article}/edit', [Admin\ArticleController::class, 'edit'])->name('articles.edit');
    Route::patch('articles/{article}', [Admin\ArticleController::class, 'update'])->name('articles.update');
    Route::delete('articles/{article}', [Admin\ArticleController::class, 'destroy'])->name('articles.destroy');
    Route::post('articles/{article}/toggle', [Admin\ArticleController::class, 'toggle'])->name('articles.toggle');

    Route::get('article-categories', [Admin\ArticleCategoryController::class, 'index'])->name('article-categories.index');
    Route::post('article-categories', [Admin\ArticleCategoryController::class, 'store'])->name('article-categories.store');
    Route::patch('article-categories/{category}', [Admin\ArticleCategoryController::class, 'update'])->name('article-categories.update');
    Route::delete('article-categories/{category}', [Admin\ArticleCategoryController::class, 'destroy'])->name('article-categories.destroy');

    Route::get('seo', [Admin\SeoController::class, 'index'])->name('seo.index');
    Route::get('seo/readiness', [Admin\SeoController::class, 'readiness'])->name('seo.readiness');
    Route::get('seo/readiness/export', [Admin\SeoController::class, 'exportReadiness'])->name('seo.readiness.export');
    Route::post('seo/check-links', [Admin\SeoController::class, 'checkLinks'])->name('seo.check-links');
    Route::put('seo/settings', [Admin\SeoController::class, 'updateSettings'])->name('seo.settings.update');
    Route::get('seo/{key}/edit', [Admin\SeoController::class, 'edit'])->name('seo.edit');
    Route::patch('seo/{key}', [Admin\SeoController::class, 'update'])->name('seo.update');
    Route::delete('seo/{key}', [Admin\SeoController::class, 'destroy'])->name('seo.destroy');

    /*
    | Inbox: contact messages and the FAQ list.
    */

    Route::get('messages', [Admin\ContactMessageController::class, 'index'])->name('messages.index');
    Route::patch('messages/{message}/read', [Admin\ContactMessageController::class, 'read'])->name('messages.read');
    Route::delete('messages/{message}', [Admin\ContactMessageController::class, 'destroy'])->name('messages.destroy');

    Route::get('faqs', [Admin\FaqController::class, 'index'])->name('faqs.index');
    Route::post('faqs', [Admin\FaqController::class, 'store'])->name('faqs.store');
    Route::patch('faqs/{faq}', [Admin\FaqController::class, 'update'])->name('faqs.update');
    Route::delete('faqs/{faq}', [Admin\FaqController::class, 'destroy'])->name('faqs.destroy');

    // Inline image/file uploads from the editors (JSON response).
    Route::post('media', [Admin\MediaController::class, 'store'])->name('media.store');

    /*
    | Shopping assistant.
    */

    Route::get('assistant', [Admin\AssistantController::class, 'index'])->name('assistant.index');
    Route::put('assistant', [Admin\AssistantController::class, 'update'])->name('assistant.update');
    Route::post('assistant/test', [Admin\AssistantController::class, 'test'])->name('assistant.test');

    /*
    | Frontend error monitoring.
    */

    Route::get('monitoring', Admin\Monitoring\ErrorDashboardController::class)->name('monitoring.index');
    Route::get('monitoring/errors', [Admin\Monitoring\ErrorEventController::class, 'index'])->name('monitoring.errors.index');
    Route::get('monitoring/errors/export', [Admin\Monitoring\ErrorEventController::class, 'export'])->name('monitoring.errors.export');
    Route::get('monitoring/errors/{event}', [Admin\Monitoring\ErrorEventController::class, 'show'])->name('monitoring.errors.show');
    Route::patch('monitoring/errors/{event}/status', [Admin\Monitoring\ErrorEventController::class, 'status'])->name('monitoring.errors.status');
    Route::post('monitoring/errors/{event}/note', [Admin\Monitoring\ErrorEventController::class, 'note'])->name('monitoring.errors.note');
    Route::post('monitoring/notifications/read', [Admin\Monitoring\ErrorEventController::class, 'readNotifications'])->name('monitoring.notifications.read');
    Route::get('monitoring/settings', [Admin\Monitoring\MonitorSettingController::class, 'index'])->name('monitoring.settings.index');
    Route::put('monitoring/settings', [Admin\Monitoring\MonitorSettingController::class, 'update'])->name('monitoring.settings.update');
    Route::post('monitoring/settings/telegram-test', [Admin\Monitoring\MonitorSettingController::class, 'testTelegram'])->name('monitoring.settings.telegram-test');
});

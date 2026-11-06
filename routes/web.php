<?php

use App\Http\Controllers\Account;
use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth;
use App\Http\Controllers\Storefront;
use Illuminate\Support\Facades\Route;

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

Route::post('/product/{product:slug}/reviews', [Storefront\ProductController::class, 'storeReview'])
    ->middleware(['auth', 'active', 'throttle:5,1'])
    ->name('product.reviews.store');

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
});

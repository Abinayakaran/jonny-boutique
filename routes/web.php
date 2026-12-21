<?php

use App\Http\Controllers\Storefront\AccountAuthController;
use App\Http\Controllers\Storefront\AccountController;
use App\Http\Controllers\Storefront\CartController;
use App\Http\Controllers\Storefront\CategoryController;
use App\Http\Controllers\Storefront\CheckoutController;
use App\Http\Controllers\Storefront\ContactController;
use App\Http\Controllers\Storefront\HomeController;
use App\Http\Controllers\Storefront\MarketplaceRedirectController;
use App\Http\Controllers\Storefront\OrderController;
use App\Http\Controllers\Storefront\RazorpayWebhookController;
use App\Http\Controllers\Storefront\ReviewController;
use App\Http\Controllers\Storefront\PageController;
use App\Http\Controllers\Storefront\ProductController;
use App\Http\Controllers\Storefront\RobotsController;
use App\Http\Controllers\Storefront\SearchController;
use App\Http\Controllers\Storefront\SitemapController;
use App\Http\Controllers\Storefront\WishlistController;
use Illuminate\Support\Facades\Route;

/*
| Storefront — clean, lowercase, hyphenated URLs:
|   /                       home
|   /category/{slug}        category listing (paginated with ?page=N)
|   /product/{slug}         product detail + marketplace price comparison
|   /page/{slug}            CMS pages (about, privacy, terms…)
|   /search?q=              internal search (noindex)
|   /go/{listing}           tracked marketplace redirect (noindex, disallowed in robots.txt)
*/

$slug = '[a-z0-9]+(?:-[a-z0-9]+)*';

Route::get('/', HomeController::class)->name('home');
Route::get('/category/{slug}', [CategoryController::class, 'show'])->where('slug', $slug)->name('category.show');
Route::get('/product/{slug}', [ProductController::class, 'show'])->where('slug', $slug)->name('product.show');
// Reviews: only signed-in shoppers who bought the product (checked in the controller).
Route::post('/product/{slug}/reviews', [ReviewController::class, 'store'])->where('slug', $slug)->middleware(['auth:customer', 'throttle:10,1'])->name('reviews.store');
Route::delete('/product/{slug}/reviews', [ReviewController::class, 'destroy'])->where('slug', $slug)->middleware(['auth:customer', 'throttle:10,1'])->name('reviews.destroy');
Route::get('/page/{slug}', [PageController::class, 'show'])->where('slug', $slug)->name('page.show');
Route::get('/search', [SearchController::class, 'index'])->name('search');
Route::get('/wishlist', WishlistController::class)->name('wishlist');
Route::get('/api/search-suggest', [SearchController::class, 'suggest'])->middleware('throttle:60,1')->name('search.suggest');

Route::get('/go/{listing}', MarketplaceRedirectController::class)
    ->whereNumber('listing')
    ->middleware('throttle:marketplace-redirect')
    ->name('go');

// Own-site shopping: bag → checkout → Razorpay payment → order page. All noindex.
// Anyone can browse; the cart and checkout need a verified shopper account.
Route::middleware(['auth:customer', 'throttle:60,1'])->group(function () {
    Route::get('/bag', [CartController::class, 'index'])->name('cart.index');
    Route::post('/bag', [CartController::class, 'store'])->name('cart.store');
    Route::patch('/bag/{variant}', [CartController::class, 'update'])->whereNumber('variant')->name('cart.update');
    Route::delete('/bag/{variant}', [CartController::class, 'destroy'])->whereNumber('variant')->name('cart.destroy');
    Route::get('/checkout', [CheckoutController::class, 'show'])->name('checkout.show');
    Route::get('/checkout/pay/{number}', [CheckoutController::class, 'pay'])->where('number', 'JB-[0-9]{4}-[A-Z0-9]{6}')->name('checkout.pay');
});
Route::post('/checkout', [CheckoutController::class, 'store'])->middleware(['auth:customer', 'throttle:10,1'])->name('checkout.store');
Route::post('/checkout/upi/{number}', [CheckoutController::class, 'upi'])->where('number', 'JB-[0-9]{4}-[A-Z0-9]{6}')->middleware(['auth:customer', 'throttle:10,1'])->name('checkout.upi');
Route::post('/checkout/verify', [CheckoutController::class, 'verify'])->middleware(['auth:customer', 'throttle:20,1'])->name('checkout.verify');

// Shopper accounts: sign up with an emailed 6-digit code, log in, reset password, profile and orders.
Route::prefix('account')->name('account.')->group(function () {
    Route::middleware('guest:customer')->group(function () {
        Route::get('/login', [AccountAuthController::class, 'showLogin'])->name('login');
        Route::post('/login', [AccountAuthController::class, 'login'])->middleware('throttle:10,1');
        Route::get('/register', [AccountAuthController::class, 'showRegister'])->name('register');
        Route::post('/register', [AccountAuthController::class, 'register'])->middleware('throttle:5,1');
        Route::get('/verify', [AccountAuthController::class, 'showVerify'])->name('verify.show');
        Route::post('/verify', [AccountAuthController::class, 'verify'])->middleware('throttle:10,1')->name('verify');
        Route::post('/verify/resend', [AccountAuthController::class, 'resendVerify'])->middleware('throttle:3,1')->name('verify.resend');
        Route::get('/forgot-password', [AccountAuthController::class, 'showForgot'])->name('forgot');
        Route::post('/forgot-password', [AccountAuthController::class, 'forgot'])->middleware('throttle:3,1');
        Route::get('/reset-password', [AccountAuthController::class, 'showReset'])->name('reset');
        Route::post('/reset-password', [AccountAuthController::class, 'reset'])->middleware('throttle:10,1');
    });
    Route::middleware('auth:customer')->group(function () {
        Route::get('/', [AccountController::class, 'show'])->name('show');
        Route::put('/', [AccountController::class, 'update'])->name('update');
        Route::put('/password', [AccountController::class, 'password'])->middleware('throttle:10,1')->name('password');
        Route::get('/orders', [AccountController::class, 'orders'])->name('orders');
        Route::post('/logout', [AccountAuthController::class, 'logout'])->name('logout');
    });
});
Route::get('/order/{number}', [OrderController::class, 'show'])->where('number', 'JB-[0-9]{4}-[A-Z0-9]{6}')->middleware(['signed', 'throttle:60,1'])->name('order.show');
// Server-to-server from Razorpay (signature-checked, exempt from CSRF in bootstrap/app.php).
Route::post('/webhooks/razorpay', RazorpayWebhookController::class)->middleware('throttle:120,1')->name('webhooks.razorpay');

// Contact Us page enquiry form (emails the shop's contact address).
Route::post('/contact', [ContactController::class, 'send'])->middleware('throttle:5,1')->name('contact.send');

Route::get('/robots.txt', RobotsController::class)->name('robots');
Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap.index');
Route::get('/sitemaps/pages.xml', [SitemapController::class, 'pages'])->name('sitemap.pages');
Route::get('/sitemaps/categories.xml', [SitemapController::class, 'categories'])->name('sitemap.categories');
Route::get('/sitemaps/products-{page}.xml', [SitemapController::class, 'products'])->whereNumber('page')->name('sitemap.products');

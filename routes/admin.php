<?php

use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\AnalyticsController;
use App\Http\Controllers\Admin\BannerController;
use App\Http\Controllers\Admin\CatalogImportController;
use App\Http\Controllers\Admin\HomePageController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\IntegrationController;
use App\Http\Controllers\Admin\MarketplaceController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\StockController;
use App\Http\Controllers\Admin\PageController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\ProductImageController;
use App\Http\Controllers\Admin\ReviewController;
use App\Http\Controllers\Admin\SecurityController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\SizeChartController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Middleware\EnsureAdminAccess;
use Illuminate\Support\Facades\Route;

/*
| Admin portal (/admin). Login, 2FA challenge and password reset routes are registered by Fortify
| under the same prefix. Every route here requires an active, signed-in staff member, and each
| section is protected by a role ability (see App\Enums\Role).
*/

Route::middleware(['web', 'auth:web', EnsureAdminAccess::class])
    ->prefix('admin')->name('admin.')
    ->group(function () {
        Route::get('/', DashboardController::class)->name('dashboard');

        // My security: change password.
        Route::get('/security', [SecurityController::class, 'show'])->name('security');

        Route::middleware('can:analytics.view')->group(function () {
            Route::get('/analytics', [AnalyticsController::class, 'index'])->name('analytics');
            Route::get('/analytics/export', [AnalyticsController::class, 'export'])->name('analytics.export');
            Route::get('/analytics/product/{product}', [AnalyticsController::class, 'product'])->name('analytics.product');
        });

        Route::middleware('can:catalog.manage')->group(function () {
            Route::post('/products/bulk', [ProductController::class, 'bulk'])->name('products.bulk');
            Route::get('/imports', [CatalogImportController::class, 'index'])->name('imports.index');
            Route::post('/imports', [CatalogImportController::class, 'store'])->middleware('throttle:20,1')->name('imports.store');
            Route::get('/imports/template', [CatalogImportController::class, 'template'])->name('imports.template');
            Route::get('/imports/export', [CatalogImportController::class, 'export'])->name('imports.export');
            Route::get('/imports/{import}', [CatalogImportController::class, 'show'])->name('imports.show');
            Route::post('/imports/{import}/apply', [CatalogImportController::class, 'apply'])->name('imports.apply');
            Route::delete('/imports/{import}', [CatalogImportController::class, 'destroy'])->name('imports.destroy');
            Route::resource('products', ProductController::class)->except('show');
            Route::post('/products/{product}/images', [ProductImageController::class, 'store'])->name('products.images.store');
            Route::patch('/products/{product}/images', [ProductImageController::class, 'update'])->name('products.images.update');
            Route::delete('/products/{product}/images/{image}', [ProductImageController::class, 'destroy'])->scopeBindings()->name('products.images.destroy');

            Route::get('/products/{product}/smart-fit', [SizeChartController::class, 'edit'])->name('products.smart-fit');
            Route::put('/products/{product}/smart-fit', [SizeChartController::class, 'update'])->name('products.smart-fit.update');
            Route::post('/products/{product}/smart-fit/import', [SizeChartController::class, 'import'])->name('products.smart-fit.import');
            Route::post('/products/{product}/smart-fit/copy', [SizeChartController::class, 'copy'])->name('products.smart-fit.copy');

            Route::resource('categories', CategoryController::class)->except('show');
            Route::get('/marketplaces', [MarketplaceController::class, 'index'])->name('marketplaces');

            Route::get('/reviews', [ReviewController::class, 'index'])->name('reviews.index');
            Route::patch('/reviews/{review}', [ReviewController::class, 'update'])->name('reviews.update');
            Route::delete('/reviews/{review}', [ReviewController::class, 'destroy'])->name('reviews.destroy');

            Route::get('/stock', [StockController::class, 'index'])->name('stock.index');
            Route::put('/stock', [StockController::class, 'update'])->name('stock.update');
            Route::get('/stock/history', [StockController::class, 'history'])->name('stock.history');
        });

        Route::middleware('can:orders.manage')->group(function () {
            Route::get('/customers', [CustomerController::class, 'index'])->name('customers.index');
            Route::get('/customers/activity', [CustomerController::class, 'activity'])->name('customers.activity');
            Route::get('/customers/{customer}', [CustomerController::class, 'show'])->name('customers.show');

            Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
            Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
            Route::patch('/orders/{order}', [OrderController::class, 'update'])->name('orders.update');
            Route::post('/orders/{order}/confirm-upi', [OrderController::class, 'confirmUpi'])->name('orders.confirm-upi');
            Route::put('/orders/{order}/note', [OrderController::class, 'note'])->name('orders.note');
        });

        Route::middleware('can:content.manage')->group(function () {
            Route::resource('pages', PageController::class)->except('show');
            Route::resource('banners', BannerController::class)->except('show');
            Route::get('/home-page', [HomePageController::class, 'edit'])->name('home.edit');
            Route::put('/home-page', [HomePageController::class, 'update'])->middleware('throttle:20,1')->name('home.update');
        });

        Route::middleware('can:settings.manage')->prefix('integrations')->name('integrations.')->group(function () {
            Route::get('/', [IntegrationController::class, 'index'])->name('index');
            Route::put('/{marketplace}', [IntegrationController::class, 'save'])->whereIn('marketplace', ['amazon', 'flipkart'])->name('save');
            Route::post('/{marketplace}/test', [IntegrationController::class, 'test'])->whereIn('marketplace', ['amazon', 'flipkart', 'meesho'])->middleware('throttle:10,1')->name('test');
            Route::post('/{marketplace}/sync', [IntegrationController::class, 'sync'])->whereIn('marketplace', ['amazon', 'flipkart'])->middleware('throttle:6,1')->name('sync');
            Route::post('/{marketplace}/fetch', [IntegrationController::class, 'fetch'])->whereIn('marketplace', ['amazon'])->middleware('throttle:4,1')->name('fetch');
            Route::post('/{marketplace}/manual', [IntegrationController::class, 'manual'])->whereIn('marketplace', ['amazon', 'flipkart', 'meesho'])->name('manual');
            Route::delete('/{marketplace}', [IntegrationController::class, 'disconnect'])->whereIn('marketplace', ['amazon', 'flipkart', 'meesho'])->name('disconnect');
        });

        Route::middleware('can:settings.manage')->group(function () {
            Route::get('/settings', [SettingController::class, 'edit'])->name('settings');
            Route::put('/settings', [SettingController::class, 'update'])->name('settings.update');
        });

        Route::middleware('can:users.manage')->group(function () {
            Route::resource('users', UserController::class)->except('show');
        });

        Route::get('/activity', [ActivityLogController::class, 'index'])->middleware('can:audit.view')->name('activity');
    });

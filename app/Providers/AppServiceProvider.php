<?php

namespace App\Providers;

use App\Enums\Role;
use App\Models\Banner;
use App\Models\Category;
use App\Models\MarketplaceListing;
use App\Models\Page;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\Setting;
use App\Models\User;
use App\Observers\CatalogCacheObserver;
use App\Services\Audit\ActivityLogger;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Catch N+1 queries, silently discarded attributes and missing attributes during development.
        Model::shouldBeStrict(! $this->app->isProduction());

        if ($this->app->isProduction()) {
            URL::forceHttps();
        }

        Paginator::defaultView('components.pagination');

        // `auth:customer` makes the shopper guard the request's default. Keep $request->user() and the Gate
        // on the staff guard regardless, so a shopper is never mistaken for a staff member.
        Auth::resolveUsersUsing(fn ($guard = null) => Auth::guard($guard ?? 'web')->user());

        // Role-based access control: owners can do everything; others get their role's abilities.
        Gate::before(fn (User $user) => $user->is_active && $user->isOwner() ? true : null);
        foreach (array_keys(Role::ABILITIES) as $ability) {
            Gate::define($ability, fn (User $user) => $user->is_active && $user->role->can($ability));
        }

        // Staff security events in the activity log. Shopper logins (customer guard) are not staff activity.
        Event::listen(function (Login $event) {
            if ($event->guard !== 'web') {
                return;
            }
            $event->user->forceFill(['last_login_at' => now()])->saveQuietly();
            ActivityLogger::log('login', $event->user, user: $event->user);
        });
        Event::listen(function (Logout $event) {
            if ($event->guard === 'web' && $event->user) {
                ActivityLogger::log('logout', $event->user, user: $event->user);
            }
        });
        Event::listen(function (PasswordReset $event) {
            if ($event->user instanceof User) {
                ActivityLogger::log('password_reset', $event->user, user: $event->user);
            }
        });
        Event::listen(function (Failed $event) {
            if ($event->guard === 'web') {
                ActivityLogger::log(
                    'login_failed',
                    $event->user,
                    ['email' => mb_substr((string) ($event->credentials['email'] ?? ''), 0, 120)],
                    label: 'Failed sign-in',
                );
            }
        });

        foreach ([Product::class, Category::class, Page::class, Banner::class, MarketplaceListing::class, ProductImage::class, ProductVariant::class, Setting::class] as $model) {
            $model::observe(CatalogCacheObserver::class);
        }

        // Limits click-spam inflating redirect counts while never blocking a real shopper.
        RateLimiter::for('marketplace-redirect', fn (Request $request) => Limit::perMinute(30)->by($request->ip()));

        View::composer(['storefront.*', 'errors.*'], fn ($view) => $view->with('settings', Setting::storefrontValues()));

        View::composer('components.layouts.storefront', function ($view) {
            $view->with([
                // Read from the session only (no queries), so the header stays cheap.
                'bagCount' => app(\App\Services\Shop\Cart::class)->count(),
                'navCategories' => Cache::remember('nav.categories', now()->addHour(), fn () => Category::active()
                    ->whereNull('parent_id')->where('show_in_menu', true)
                    ->with(['children' => fn ($q) => $q->active()->where('show_in_menu', true)])
                    ->orderBy('sort_order')->get()),
                // Mega-menu extras: one photo per menu category and the best discount for the menu's offer card.
                'navExtras' => Cache::remember('nav.extras', now()->addHour(), function () {
                    $thumbs = [];
                    foreach (Category::active()->where('show_in_menu', true)->with('media')->get() as $category) {
                        $thumbs[$category->id] = $category->media ?? Product::visible()
                            ->whereIn('category_id', $category->descendantIds())
                            ->whereHas('images')->with('primaryImage')
                            ->orderByDesc('is_featured')->orderByDesc('clicks_count')
                            ->first(['id'])?->primaryImage;
                    }
                    $deal = Product::visible()->whereNotNull('mrp')->whereColumn('min_price', '<', 'mrp')
                        ->max(\Illuminate\Support\Facades\DB::raw('(mrp - min_price) / mrp * 100'));

                    return ['thumbs' => array_filter($thumbs), 'deal' => (int) round((float) $deal)];
                }),
                'footerPages' => Cache::remember('footer.pages', now()->addHour(), fn () => Page::where('is_published', true)
                    ->where('show_in_footer', true)->orderBy('title')->get(['id', 'title', 'slug'])),
                'settings' => Setting::storefrontValues(),
            ]);
        });
    }
}

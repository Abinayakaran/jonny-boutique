<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\CustomerActivity;
use App\Models\Order;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Shopper accounts: the list, one shopper's details and history, and everyone's recent activity. */
class CustomerController extends Controller
{
    private const SORTS = [
        'newest' => 'Newest first',
        'active' => 'Recently active',
        'spent' => 'Most spent',
        'orders' => 'Most orders',
        'name' => 'Name A–Z',
    ];

    private const FILTERS = [
        '' => 'All customers',
        'buyers' => 'Have bought',
        'no_orders' => 'Not bought yet',
        'unverified' => 'Email not verified',
    ];

    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $filter = array_key_exists((string) $request->query('show'), self::FILTERS) ? (string) $request->query('show') : '';
        $sort = array_key_exists((string) $request->query('sort'), self::SORTS) ? (string) $request->query('sort') : 'newest';

        $like = '%'.addcslashes($q, '%_\\').'%';
        $digits = preg_replace('/\D/', '', $q);
        $customers = $this->withStats(Customer::query())
            ->when($q !== '', fn (Builder $b) => $b->where(fn (Builder $w) => $w
                ->where('name', 'like', $like)
                ->orWhere('email', 'like', $like)
                ->when(strlen($digits) >= 3, fn (Builder $p) => $p->orWhere('phone', 'like', '%'.$digits.'%'))))
            ->when($filter === 'buyers', fn (Builder $b) => $b->whereHas('orders', fn ($o) => $this->paid($o)))
            ->when($filter === 'no_orders', fn (Builder $b) => $b->whereDoesntHave('orders', fn ($o) => $this->paid($o)))
            ->when($filter === 'unverified', fn (Builder $b) => $b->whereNull('email_verified_at'))
            ->when($sort === 'newest', fn (Builder $b) => $b->latest('id'))
            ->when($sort === 'active', fn (Builder $b) => $b->orderByDesc('last_active_at')->latest('id'))
            ->when($sort === 'spent', fn (Builder $b) => $b->orderByDesc('spent')->latest('id'))
            ->when($sort === 'orders', fn (Builder $b) => $b->orderByDesc('paid_orders_count')->latest('id'))
            ->when($sort === 'name', fn (Builder $b) => $b->orderBy('name'))
            ->paginate(25)->withQueryString();

        return view('admin.customers.index', [
            'customers' => $customers,
            'q' => $q,
            'filter' => $filter,
            'sort' => $sort,
            'filters' => self::FILTERS,
            'sorts' => self::SORTS,
            'stats' => [
                'total' => Customer::count(),
                'new' => Customer::where('created_at', '>=', now()->startOfMonth())->count(),
                'buyers' => Customer::whereHas('orders', fn ($o) => $this->paid($o))->count(),
                'active' => CustomerActivity::where('created_at', '>=', now()->subDays(7))->distinct()->count('customer_id'),
            ],
            'recent' => CustomerActivity::with('customer:id,name')->latest('id')->take(8)->get(),
        ]);
    }

    public function show(Request $request, Customer $customer): View
    {
        $event = array_key_exists((string) $request->query('event'), CustomerActivity::EVENTS) ? (string) $request->query('event') : null;
        $customer = $this->withStats(Customer::query())->findOrFail($customer->id);

        return view('admin.customers.show', [
            'customer' => $customer,
            'orders' => $customer->orders()->withCount('items')->latest('id')->take(20)->get(),
            'reviews' => $customer->reviews()->with('product:id,name,slug,deleted_at')->latest('id')->take(10)->get(),
            'activities' => $customer->activities()->when($event, fn ($b) => $b->where('event', $event))
                ->latest('created_at')->latest('id')->paginate(30)->withQueryString(),
            'event' => $event,
            'events' => $customer->activities()->distinct()->orderBy('event')->pluck('event'),
            'lastSeen' => $customer->activities()->whereNotNull('ip')->latest('id')->first(),
        ]);
    }

    /** Every shopper's activity, newest first. */
    public function activity(Request $request): View
    {
        $event = array_key_exists((string) $request->query('event'), CustomerActivity::EVENTS) ? (string) $request->query('event') : null;

        return view('admin.customers.activity', [
            'activities' => CustomerActivity::with('customer:id,name,email')
                ->when($event, fn ($b) => $b->where('event', $event))
                ->latest('created_at')->latest('id')->paginate(40)->withQueryString(),
            'event' => $event,
            'events' => CustomerActivity::distinct()->orderBy('event')->pluck('event'),
        ]);
    }

    private function withStats(Builder $query): Builder
    {
        return $query
            ->withCount(['orders as paid_orders_count' => fn ($o) => $this->paid($o)])
            ->withSum(['orders as spent' => fn ($o) => $this->paid($o)], 'total')
            ->withCount('reviews')
            ->withMax('activities as last_active_at', 'created_at');
    }

    /** Orders that count as a purchase: paid and not cancelled. */
    private function paid($orders)
    {
        return $orders->whereNotNull('paid_at')->where('status', '!=', Order::CANCELLED);
    }
}

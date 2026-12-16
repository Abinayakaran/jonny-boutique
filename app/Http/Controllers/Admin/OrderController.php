<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\Audit\ActivityLogger;
use App\Services\Shop\OrderService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use InvalidArgumentException;

class OrderController extends Controller
{
    public function index(Request $request, OrderService $orders): View
    {
        // Free stock held by abandoned payments, so the list and stock are current even without the scheduler.
        $orders->expireStale();

        $status = array_key_exists((string) $request->query('status'), Order::STATUSES) ? $request->query('status') : null;
        $toDo = $request->query('status') === 'todo';
        $search = trim((string) $request->query('q', ''));

        $list = Order::query()
            ->withCount('items')->withSum('items as pieces', 'quantity')
            ->when($toDo, fn (Builder $q) => $q->needsAction())
            ->when($status, fn (Builder $q) => $q->where('status', $status))
            ->when(! $status && ! $toDo, fn (Builder $q) => $q->where('status', '!=', Order::EXPIRED))
            ->when($search !== '', fn (Builder $q) => $q->where(fn (Builder $w) => $w
                ->where('number', 'like', '%'.addcslashes(strtoupper($search), '%_\\').'%')
                ->orWhere('customer_name', 'like', '%'.addcslashes($search, '%_\\').'%')
                ->orWhere('phone', 'like', '%'.addcslashes(preg_replace('/\D/', '', $search) ?: $search, '%_\\').'%')
                ->orWhere('email', 'like', '%'.addcslashes($search, '%_\\').'%')))
            ->latest('id')->paginate(20)->withQueryString();

        $counts = Order::query()->selectRaw('status, COUNT(*) as n')->groupBy('status')->pluck('n', 'status');
        $paidToday = Order::whereNotNull('paid_at')->where('paid_at', '>=', now()->startOfDay());

        return view('admin.orders.index', [
            'orders' => $list,
            'counts' => $counts,
            'status' => $toDo ? 'todo' : $status,
            'search' => $search,
            'today' => ['orders' => (clone $paidToday)->count(), 'revenue' => (float) (clone $paidToday)->whereNotIn('status', [Order::CANCELLED])->sum('total')],
            'month' => (float) Order::whereNotNull('paid_at')->where('paid_at', '>=', now()->startOfMonth())->whereNotIn('status', [Order::CANCELLED])->sum('total'),
        ]);
    }

    public function show(Order $order): View
    {
        return view('admin.orders.show', [
            'order' => $order->load(['items.product:id,slug,name,status,published_at,deleted_at', 'stockMovements.variant:id,size']),
        ]);
    }

    public function update(Request $request, Order $order, OrderService $orders): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(Order::STATUSES))],
            'courier' => ['nullable', 'string', 'max:60'],
            'tracking_number' => ['nullable', 'string', 'max:60', 'regex:/^[A-Za-z0-9\-]+$/'],
        ]);

        try {
            $orders->changeStatus($order, $data['status'], $data);
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['status' => $e->getMessage()]);
        }

        ActivityLogger::log('updated', $order, ['status' => ['to' => $data['status']]]);

        $message = $data['status'] === Order::CANCELLED
            ? 'Order cancelled and its stock put back.'.($order->isDirectUpi() ? '' : ' Refund the payment from the Razorpay dashboard.')
            : 'Order marked '.strtolower($order->fresh()->statusLabel()).'.';

        return back()->with('status', $message);
    }

    /** The owner saw the UPI money arrive (matching the customer's transaction id): the order becomes paid. */
    public function confirmUpi(Order $order, OrderService $orders): RedirectResponse
    {
        if (! $order->awaitingUpiCheck()) {
            return back()->withErrors(['status' => 'This order has no UPI payment waiting to be confirmed.']);
        }

        $orders->markPaid($order, null, 'upi');
        ActivityLogger::log('updated', $order, ['status' => ['to' => Order::PAID], 'upi_reference' => $order->upi_reference]);

        return back()->with('status', 'UPI payment confirmed. The order is now paid and the customer has been emailed.');
    }

    public function note(Request $request, Order $order): RedirectResponse
    {
        $data = $request->validate([
            'admin_note' => ['nullable', 'string', 'max:2000'],
            'clear_attention' => ['nullable', 'boolean'],
        ]);

        $order->forceFill(['admin_note' => $data['admin_note'] ?? null]);
        if ($request->boolean('clear_attention')) {
            $order->attention = null;
        }
        $order->save();

        return back()->with('status', 'Note saved.');
    }
}

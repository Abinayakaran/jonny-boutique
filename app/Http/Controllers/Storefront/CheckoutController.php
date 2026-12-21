<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Setting;
use App\Services\Shop\Cart;
use App\Services\Shop\CustomerActivityLog;
use App\Services\Shop\OrderService;
use App\Services\Shop\OutOfStock;
use App\Services\Shop\Razorpay;
use App\Support\IndianStates;
use App\Support\Seo\SeoData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;

/**
 * Checkout without an account: address → Razorpay payment → confirmation.
 * The browser never sends prices; totals are worked out from the database on the server.
 */
class CheckoutController extends Controller
{
    private const SESSION_ORDERS = 'my_orders';

    public function show(Cart $cart, Razorpay $razorpay): View|RedirectResponse
    {
        $lines = $cart->lines();
        if ($lines->isEmpty()) {
            return redirect()->route('cart.index');
        }

        return view('storefront.checkout', [
            'lines' => $lines,
            'totals' => $cart->totals($lines),
            'states' => IndianStates::ALL,
            'saved' => $this->savedDetails(request()),
            'paymentsReady' => $this->paymentsReady($razorpay),
            'seo' => SeoData::make('Checkout', 'Secure checkout.')->noindex(),
        ]);
    }

    public function store(Request $request, Cart $cart, OrderService $orders, Razorpay $razorpay): RedirectResponse
    {
        $customer = $request->validate([
            'customer_name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'string', 'email:rfc', 'max:160'],
            'phone' => ['required', 'regex:/^[6-9][0-9]{9}$/'],
            'address_line1' => ['required', 'string', 'min:5', 'max:200'],
            'address_line2' => ['nullable', 'string', 'max:200'],
            'city' => ['required', 'string', 'max:80'],
            'state' => ['required', Rule::in(IndianStates::ALL)],
            'pincode' => ['required', 'regex:/^[1-9][0-9]{5}$/'],
        ], [
            'phone.regex' => 'Enter a 10-digit Indian mobile number.',
            'pincode.regex' => 'Enter a 6-digit PIN code.',
        ], [
            'customer_name' => 'full name', 'address_line1' => 'address',
        ]);

        if (! $this->paymentsReady($razorpay)) {
            return back()->withInput()->withErrors(['payment' => 'Online payment is not set up yet. Please try again later.']);
        }

        // Free up stock held by abandoned payments before checking availability.
        $orders->expireStale();

        $lines = $cart->lines();
        $totals = $cart->totals($lines);
        if ($totals['count'] === 0) {
            return redirect()->route('cart.index')->with('bag_status', 'The items in your cart have sold out.');
        }

        try {
            $order = $orders->place($customer, $lines, $totals);
        } catch (OutOfStock $e) {
            return redirect()->route('cart.index')->withErrors(['bag' => $e->message().' Your bag has been updated.']);
        } catch (RuntimeException $e) {
            return back()->withInput()->withErrors(['payment' => $e->getMessage()]);
        }

        $request->session()->push(self::SESSION_ORDERS, $order->id);
        // Keep the address for the next order in this visit, so a retry doesn't mean retyping it.
        $request->session()->put('checkout_details', $customer);

        return redirect()->route('checkout.pay', $order->number);
    }

    /** The payment step: opens Razorpay Checkout for an order placed in this browser session. */
    public function pay(Request $request, string $number, Razorpay $razorpay): View|RedirectResponse|Response
    {
        $order = $this->ownOrder($request, $number);

        if ($order->isPaid()) {
            return redirect()->to($order->customerUrl());
        }
        if ($order->status !== Order::PENDING || (! $order->razorpay_order_id && ! $order->isDirectUpi())) {
            return redirect()->route('cart.index')->withErrors(['bag' => 'That payment has expired. Please check out again.']);
        }
        if ($order->isDirectUpi()) {
            return $this->upiPage($order);
        }

        $response = response()->view('storefront.pay', [
            'order' => $order->load('items'),
            'checkout' => [
                'key' => $razorpay->keyId(),
                'amount' => $order->amountInPaise(),
                'currency' => $order->currency,
                'name' => Setting::get('site_name'),
                'description' => 'Order '.$order->number,
                'order_id' => $order->razorpay_order_id,
                'prefill' => ['name' => $order->customer_name, 'email' => $order->email, 'contact' => '+91'.$order->phone],
                'notes' => ['order_number' => $order->number],
                'theme' => ['color' => '#931c45'],
            ],
            'testMode' => $razorpay->isTestMode(),
            'holdMinutes' => (int) config('shop.hold_minutes'),
            'seo' => SeoData::make('Payment', 'Secure payment.')->noindex(),
        ]);

        // Razorpay Checkout runs in an iframe and may open a bank or UPI window, so this page alone
        // allows Razorpay's frames and popups. Everything else keeps the strict site-wide policy.
        return $response->withHeaders([
            'Cross-Origin-Opener-Policy' => 'same-origin-allow-popups',
            'Permissions-Policy' => 'camera=(), microphone=(), geolocation=(), usb=(), payment=(self "https://api.razorpay.com" "https://checkout.razorpay.com")',
            'Cache-Control' => 'no-store, private',
        ]);
    }

    /** Razorpay Checkout's success handler posts here. */
    public function verify(Request $request, Razorpay $razorpay, OrderService $orders, Cart $cart): RedirectResponse
    {
        $data = $request->validate([
            'razorpay_order_id' => ['required', 'string', 'regex:/^order_[A-Za-z0-9]{6,32}$/'],
            'razorpay_payment_id' => ['required', 'string', 'regex:/^pay_[A-Za-z0-9]{6,32}$/'],
            'razorpay_signature' => ['required', 'string', 'regex:/^[a-f0-9]{64}$/'],
        ]);

        $order = Order::where('razorpay_order_id', $data['razorpay_order_id'])->first();
        abort_unless($order && in_array($order->id, (array) $request->session()->get(self::SESSION_ORDERS, []), true), 404);

        if (! $razorpay->validPaymentSignature($data['razorpay_order_id'], $data['razorpay_payment_id'], $data['razorpay_signature'])) {
            return redirect()->route('checkout.pay', $order->number)
                ->withErrors(['payment' => 'We could not confirm that payment. If money was taken, it will be confirmed automatically within a few minutes, or refunded.']);
        }

        $orders->markPaid($order, $data['razorpay_payment_id']);
        $cart->clear();

        return redirect()->to($order->customerUrl())->with('just_paid', true);
    }

    /** The customer paid by scanning the UPI QR and gives the transaction id, so the owner can match it. */
    public function upi(Request $request, string $number, Cart $cart): RedirectResponse
    {
        $order = $this->ownOrder($request, $number);
        if ($order->isPaid() || $order->awaitingUpiCheck()) {
            return redirect()->to($order->customerUrl());
        }
        // An expired hold still accepts the transaction id: the customer may have paid late. The owner checks stock on confirming.
        if (! in_array($order->status, [Order::PENDING, Order::EXPIRED], true) || ! $order->isDirectUpi()) {
            return redirect()->route('cart.index')->withErrors(['bag' => 'That payment has expired. Please check out again.']);
        }

        $request->merge(['upi_reference' => strtoupper(preg_replace('/\s+/', '', (string) $request->input('upi_reference')))]);
        $data = $request->validate([
            'upi_reference' => ['required', 'regex:/^[A-Z0-9]{10,30}$/', Rule::unique('orders', 'upi_reference')],
        ], [
            'upi_reference.required' => 'Enter the UPI transaction ID from your payment app.',
            'upi_reference.regex' => 'Enter the UPI transaction ID (UTR) exactly as your payment app shows it: usually 12 digits.',
            'upi_reference.unique' => 'That transaction ID is already used on another order. Please check it.',
        ]);

        $order->forceFill(['upi_reference' => $data['upi_reference'], 'status' => Order::PENDING, 'cancelled_at' => null])->save();
        CustomerActivityLog::order($order, 'upi_submitted', "Sent UPI transaction ID {$order->upi_reference} for order {$order->number}");
        $cart->clear();

        return redirect()->to($order->customerUrl())->with('upi_submitted', true);
    }

    private function upiPage(Order $order): Response
    {
        $upi = config('shop.upi');
        $amount = number_format((float) $order->total, 2, '.', '');
        // The UPI ID keeps its "@" as is: some UPI apps don't decode "%40" in pa.
        $link = 'upi://pay?pa='.$upi['id'].'&'.http_build_query([
            'pn' => $upi['name'], 'am' => $amount, 'cu' => 'INR', 'tn' => 'Order '.$order->number,
        ], '', '&', PHP_QUERY_RFC3986);

        return response()->view('storefront.pay-upi', [
            'order' => $order->load('items'),
            'upi' => $upi,
            'upiLink' => $link,
            'holdMinutes' => (int) config('shop.hold_minutes'),
            'seo' => SeoData::make('Payment', 'Pay by UPI.')->noindex(),
        ])->withHeaders(['Cache-Control' => 'no-store, private']);
    }

    /** Fill the form from this visit's last checkout, else the account and its last delivery address. */
    private function savedDetails(Request $request): array
    {
        if ($details = $request->session()->get('checkout_details')) {
            return $details;
        }
        $account = $request->user('customer');
        if (! $account) {
            return [];
        }
        $last = $account->orders()->latest('id')->first(['address_line1', 'address_line2', 'city', 'state', 'pincode']);

        return ['customer_name' => $account->name, 'email' => $account->email, 'phone' => $account->phone] + ($last?->only(['address_line1', 'address_line2', 'city', 'state', 'pincode']) ?? []);
    }

    /** Razorpay when its keys are set; until then, a direct UPI QR if a UPI ID is configured. */
    private function paymentsReady(Razorpay $razorpay): bool
    {
        return $razorpay->isConfigured() || filled(config('shop.upi.id'));
    }

    private function ownOrder(Request $request, string $number): Order
    {
        $order = Order::where('number', $number)->first();
        abort_unless($order && in_array($order->id, (array) $request->session()->get(self::SESSION_ORDERS, []), true), 404);

        return $order;
    }
}

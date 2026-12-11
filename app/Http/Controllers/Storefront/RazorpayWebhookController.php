<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\PaymentEvent;
use App\Services\Shop\OrderService;
use App\Services\Shop\Razorpay;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Razorpay → us, server to server. Confirms payments even when the shopper closes the tab
 * before returning. Signed with the webhook secret; each event id is applied only once.
 *
 * Razorpay Dashboard → Webhooks: URL https://<your-domain>/webhooks/razorpay,
 * events "payment.captured" and "order.paid".
 */
class RazorpayWebhookController extends Controller
{
    public function __invoke(Request $request, Razorpay $razorpay, OrderService $orders): JsonResponse
    {
        $body = $request->getContent();
        if (! $razorpay->validWebhookSignature($body, (string) $request->header('X-Razorpay-Signature'))) {
            return response()->json(['error' => 'invalid signature'], 400);
        }

        $event = json_decode($body, true);
        $type = is_array($event) ? (string) ($event['event'] ?? '') : '';
        $eventId = (string) ($request->header('X-Razorpay-Event-Id') ?: hash('sha256', $body));

        if (! in_array($type, ['payment.captured', 'order.paid'], true)) {
            return response()->json(['status' => 'ignored']);
        }

        $payment = $event['payload']['payment']['entity'] ?? [];
        $order = Order::where('razorpay_order_id', (string) ($payment['order_id'] ?? ''))->first();

        try {
            PaymentEvent::create(['event_id' => mb_substr($eventId, 0, 64), 'type' => $type, 'order_id' => $order?->id]);
        } catch (UniqueConstraintViolationException) {
            return response()->json(['status' => 'duplicate']);
        }

        if (! $order) {
            return response()->json(['status' => 'unknown order']);
        }

        // The amount must be exactly what we asked for; anything else is left for the owner to review.
        if ((int) ($payment['amount'] ?? 0) !== $order->amountInPaise() || ($payment['currency'] ?? 'INR') !== $order->currency) {
            $order->forceFill(['attention' => 'Razorpay reported a payment of a different amount. Check it in the Razorpay dashboard.'])->save();

            return response()->json(['status' => 'amount mismatch']);
        }

        $paymentId = (string) ($payment['id'] ?? '');
        if (preg_match('/^pay_[A-Za-z0-9]{6,32}$/', $paymentId)) {
            $orders->markPaid($order, $paymentId, isset($payment['method']) ? (string) $payment['method'] : null);
        }

        return response()->json(['status' => 'ok']);
    }
}

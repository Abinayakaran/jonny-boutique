<?php

namespace App\Services\Shop;

use App\Models\Order;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

/**
 * Minimal Razorpay client: creates the Razorpay order a payment belongs to and checks
 * the signatures Razorpay sends back. Keys come from .env (config/shop.php), never the database.
 */
class Razorpay
{
    public function isConfigured(): bool
    {
        return filled(config('shop.razorpay.key_id')) && filled(config('shop.razorpay.key_secret'));
    }

    public function keyId(): string
    {
        return (string) config('shop.razorpay.key_id');
    }

    public function isTestMode(): bool
    {
        return str_starts_with($this->keyId(), 'rzp_test_');
    }

    /**
     * Create the Razorpay order for one of our orders and return its id (order_xxx).
     *
     * @throws RuntimeException when Razorpay can't be reached or refuses the request
     */
    public function createOrder(Order $order): string
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('Online payment is not set up yet.');
        }

        try {
            $response = Http::withBasicAuth($this->keyId(), (string) config('shop.razorpay.key_secret'))
                ->acceptJson()->timeout(15)->connectTimeout(5)
                ->post(config('shop.razorpay.api').'/orders', [
                    'amount' => $order->amountInPaise(),
                    'currency' => $order->currency,
                    'receipt' => $order->number,
                    'notes' => ['order_number' => $order->number],
                ]);
        } catch (Throwable $e) {
            report($e);
            throw new RuntimeException('We could not reach the payment service. Please try again in a minute.');
        }

        $id = $response->json('id');
        if (! $response->successful() || ! is_string($id) || ! str_starts_with($id, 'order_')) {
            // Log Razorpay's reason for the owner; the shopper gets a plain message.
            report(new RuntimeException('Razorpay order failed: HTTP '.$response->status().' '.$response->json('error.description', '')));
            throw new RuntimeException('The payment service is not accepting payments right now. Please try again shortly.');
        }

        if ((int) $response->json('amount') !== $order->amountInPaise()) {
            throw new RuntimeException('The payment amount did not match. Please try again.');
        }

        return $id;
    }

    /** Signature from Checkout's success handler: HMAC-SHA256 of "order_id|payment_id" with the key secret. */
    public function validPaymentSignature(string $razorpayOrderId, string $paymentId, string $signature): bool
    {
        $secret = (string) config('shop.razorpay.key_secret');
        if ($secret === '' || $signature === '') {
            return false;
        }

        return hash_equals(hash_hmac('sha256', $razorpayOrderId.'|'.$paymentId, $secret), $signature);
    }

    /** Webhook signature: HMAC-SHA256 of the raw request body with the webhook secret. */
    public function validWebhookSignature(string $body, string $signature): bool
    {
        $secret = (string) config('shop.razorpay.webhook_secret');
        if ($secret === '' || $signature === '') {
            return false;
        }

        return hash_equals(hash_hmac('sha256', $body, $secret), $signature);
    }
}

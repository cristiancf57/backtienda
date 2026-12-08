<?php

namespace App\Http\Controllers\Api;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\PaymentWebhookRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use Illuminate\Http\JsonResponse;

class PaymentWebhookController extends Controller
{
    /**
     * Handle the payment gateway notification.
     */
    public function __invoke(PaymentWebhookRequest $request): JsonResponse
    {
        $this->ensureValidSignature($request);

        $order = Order::query()
            ->where('payment_reference', $request->validated('reference'))
            ->firstOrFail();

        abort_if($order->status === OrderStatus::Cancelled, 409, 'El pedido fue cancelado.');

        if ($request->validated('status') === PaymentStatus::Paid->value) {
            $order->update([
                'status' => OrderStatus::Paid,
                'payment_status' => PaymentStatus::Paid,
            ]);
        } else {
            $order->update(['payment_status' => PaymentStatus::Unpaid]);
        }

        return response()->json([
            'data' => OrderResource::make($order->load('items.product')),
        ]);
    }

    /**
     * Verify the shared secret sent by the payment gateway.
     */
    private function ensureValidSignature(PaymentWebhookRequest $request): void
    {
        $secret = config('services.payment.webhook_secret');

        if (! is_string($secret) || $secret === '') {
            return;
        }

        abort_unless(
            hash_equals($secret, (string) $request->header('X-Webhook-Secret')),
            403,
            'Firma de webhook inválida.',
        );
    }
}

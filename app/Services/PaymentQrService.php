<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Support\Str;

class PaymentQrService
{
    /**
     * Build an unique payment reference for the order.
     */
    public function reference(Order $order): string
    {
        return sprintf('QR-%06d-%s', $order->id, Str::upper(Str::random(10)));
    }

    /**
     * Build the QR payload the frontend uses to render the payment code.
     *
     * @return array{reference: string, qr_string: string, qr_image_url: string, amount: float}
     */
    public function payload(Order $order): array
    {
        $reference = $order->payment_reference ?? $this->reference($order);
        $amount = number_format((float) $order->total_amount, 2, '.', '');

        $qrString = implode('|', [
            'TIENDA',
            $reference,
            $amount,
            $order->created_at?->toIso8601String() ?? now()->toIso8601String(),
        ]);

        return [
            'reference' => $reference,
            'qr_string' => $qrString,
            'qr_image_url' => config('services.payment.qr_endpoint').'?size=300x300&data='.urlencode($qrString),
            'amount' => (float) $order->total_amount,
        ];
    }
}

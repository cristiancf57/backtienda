<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CheckoutRequest;
use App\Http\Resources\OrderResource;
use App\Services\CheckoutService;
use App\Services\PaymentQrService;
use Illuminate\Http\JsonResponse;

class CheckoutController extends Controller
{
    /**
     * Create an order for the authenticated customer.
     */
    public function store(
        CheckoutRequest $request,
        CheckoutService $checkout,
        PaymentQrService $qr,
    ): JsonResponse {
        $order = $checkout->checkout($request->user(), $request->validated('items'));

        return response()->json([
            'data' => OrderResource::make($order),
            'payment' => $qr->payload($order),
        ], 201);
    }
}

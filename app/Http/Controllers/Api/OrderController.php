<?php

namespace App\Http\Controllers\Api;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Services\PaymentQrService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class OrderController extends Controller
{
    /**
     * List the orders of the authenticated customer.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $orders = $request->user()
            ->orders()
            ->with('items.product')
            ->latest('id')
            ->paginate(15);

        return OrderResource::collection($orders);
    }

    /**
     * Show a single order of the authenticated customer.
     */
    public function show(Request $request, Order $order): OrderResource
    {
        $this->ensureOwnership($request, $order);

        return OrderResource::make($order->load('items.product'));
    }

    /**
     * Get the QR payment payload of a pending order.
     */
    public function payment(Request $request, Order $order, PaymentQrService $qr): JsonResponse
    {
        $this->ensureOwnership($request, $order);

        abort_if($order->status === OrderStatus::Cancelled, 409, 'El pedido fue cancelado.');
        abort_if($order->payment_status === PaymentStatus::Paid, 409, 'El pedido ya fue pagado.');

        return response()->json([
            'payment' => $qr->payload($order),
        ]);
    }

    /**
     * Ensure the order belongs to the authenticated customer.
     */
    private function ensureOwnership(Request $request, Order $order): void
    {
        abort_unless($order->user_id === $request->user()->id, 404);
    }
}

<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CheckoutService
{
    public function __construct(private readonly PaymentQrService $qr) {}

    /**
     * Create an order for the given cart lines and hold the stock of every product.
     *
     * @param  array<int, array{product_id: int, quantity: int}>  $items
     *
     * @throws ValidationException When a product is unavailable, below its MOQ or without stock.
     */
    public function checkout(User $user, array $items): Order
    {
        return DB::transaction(function () use ($user, $items): Order {
            $products = $this->lockProducts($items);

            $order = Order::query()->create([
                'user_id' => $user->id,
                'status' => OrderStatus::Pending,
                'payment_method' => 'qr',
                'payment_status' => PaymentStatus::Unpaid,
                'total_amount' => 0,
            ]);

            $total = 0.0;

            foreach ($items as $line) {
                $product = $products->get($line['product_id']);

                $this->ensureCanBePurchased($product, (int) $line['quantity']);

                $subtotal = round((float) $product->price * $line['quantity'], 2);

                $order->items()->create([
                    'product_id' => $product->id,
                    'quantity' => $line['quantity'],
                    'unit_price' => $product->price,
                    'subtotal' => $subtotal,
                ]);

                $total += $subtotal;
            }

            $order->update([
                'total_amount' => round($total, 2),
                'payment_reference' => $this->qr->reference($order),
            ]);

            return $order->load('items.product');
        });
    }

    /**
     * Lock the products of the cart to keep stock consistent during the checkout.
     *
     * @param  array<int, array{product_id: int, quantity: int}>  $items
     * @return Collection<int, Product>
     */
    private function lockProducts(array $items): Collection
    {
        return Product::query()
            ->whereIn('id', array_column($items, 'product_id'))
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');
    }

    /**
     * Ensure the product is available for the requested quantity.
     *
     * @throws ValidationException
     */
    private function ensureCanBePurchased(?Product $product, int $quantity): void
    {
        if (! $product instanceof Product || ! $product->is_active) {
            throw ValidationException::withMessages([
                'items' => 'Uno de los productos del carrito no está disponible.',
            ]);
        }

        if ($quantity < $product->moq) {
            throw ValidationException::withMessages([
                'items' => "La cantidad mínima de [{$product->name}] es {$product->moq}.",
            ]);
        }

        if ($product->stock < $quantity) {
            throw ValidationException::withMessages([
                'items' => "No hay stock suficiente de [{$product->name}].",
            ]);
        }
    }
}

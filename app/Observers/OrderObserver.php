<?php

namespace App\Observers;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Services\StockService;

class OrderObserver
{
    public function __construct(private readonly StockService $stock) {}

    /**
     * Return or hold the stock of every item when the order status changes.
     */
    public function updated(Order $order): void
    {
        if (! $order->wasChanged('status')) {
            return;
        }

        $previous = OrderStatus::tryFrom((string) $order->getRawOriginal('status'));
        $current = $order->status;

        if (! $current instanceof OrderStatus || $previous === $current) {
            return;
        }

        $releasesStock = $current->releasesStock();
        $releasedStock = $previous?->releasesStock() ?? false;

        if ($releasesStock && ! $releasedStock) {
            $this->releaseStock($order);

            return;
        }

        if (! $releasesStock && $releasedStock) {
            $this->reserveStock($order);
        }
    }

    /**
     * Return the stock of every order item.
     */
    private function releaseStock(Order $order): void
    {
        foreach ($order->items()->get() as $item) {
            $this->stock->release($item->product_id, $item->quantity);
        }
    }

    /**
     * Hold the stock of every order item again.
     */
    private function reserveStock(Order $order): void
    {
        foreach ($order->items()->get() as $item) {
            $this->stock->reserve($item->product_id, $item->quantity);
        }
    }
}

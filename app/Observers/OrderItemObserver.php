<?php

namespace App\Observers;

use App\Models\OrderItem;
use App\Services\StockService;

class OrderItemObserver
{
    public function __construct(private readonly StockService $stock) {}

    /**
     * Hold the stock of the product when an order item is created.
     */
    public function created(OrderItem $orderItem): void
    {
        $this->stock->reserve($orderItem->product_id, $orderItem->quantity);
    }
}

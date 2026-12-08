<?php

namespace App\Services;

use App\Models\Product;
use RuntimeException;

class StockService
{
    /**
     * Deduct the given quantity from the product stock.
     *
     * @throws RuntimeException When the requested quantity exceeds the available stock.
     */
    public function reserve(int $productId, int $quantity): Product
    {
        $product = Product::query()
            ->whereKey($productId)
            ->lockForUpdate()
            ->firstOrFail();

        if ($product->stock < $quantity) {
            throw new RuntimeException("Stock insuficiente para el producto [{$product->name}].");
        }

        $product->decrement('stock', $quantity);

        return $product;
    }

    /**
     * Return the given quantity to the product stock.
     */
    public function release(int $productId, int $quantity): void
    {
        Product::query()
            ->whereKey($productId)
            ->lockForUpdate()
            ->first()
            ?->increment('stock', $quantity);
    }
}

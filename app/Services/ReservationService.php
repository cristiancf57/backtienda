<?php

namespace App\Services;

use App\Enums\ReservationStatus;
use App\Models\Product;
use App\Models\Reservation;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReservationService
{
    /**
     * Create a reservation and hold the stock of the product.
     *
     * @throws ValidationException When the product is unavailable, below its MOQ or without stock.
     */
    public function reserve(User $user, int $productId, int $quantity, ?CarbonInterface $expiresAt = null): Reservation
    {
        return DB::transaction(function () use ($user, $productId, $quantity, $expiresAt): Reservation {
            $product = Product::query()
                ->whereKey($productId)
                ->lockForUpdate()
                ->first();

            if (! $product instanceof Product || ! $product->is_active) {
                throw ValidationException::withMessages([
                    'product_id' => 'El producto no está disponible.',
                ]);
            }

            if ($quantity < $product->moq) {
                throw ValidationException::withMessages([
                    'quantity' => "La cantidad mínima de [{$product->name}] es {$product->moq}.",
                ]);
            }

            if ($product->stock < $quantity) {
                throw ValidationException::withMessages([
                    'quantity' => "No hay stock suficiente de [{$product->name}].",
                ]);
            }

            $reservation = Reservation::query()->create([
                'user_id' => $user->id,
                'product_id' => $product->id,
                'quantity' => $quantity,
                'status' => ReservationStatus::Active,
                'expires_at' => $expiresAt ?? now()->addDay(),
            ]);

            return $reservation->load('product');
        });
    }
}

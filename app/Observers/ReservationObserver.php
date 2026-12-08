<?php

namespace App\Observers;

use App\Enums\ReservationStatus;
use App\Models\Reservation;
use App\Services\StockService;

class ReservationObserver
{
    public function __construct(private readonly StockService $stock) {}

    /**
     * Hold the stock of the product when the reservation is created.
     */
    public function created(Reservation $reservation): void
    {
        $this->stock->reserve($reservation->product_id, $reservation->quantity);
    }

    /**
     * Return or hold the stock when the reservation status changes.
     */
    public function updated(Reservation $reservation): void
    {
        if (! $reservation->wasChanged('status')) {
            return;
        }

        $previous = ReservationStatus::tryFrom((string) $reservation->getRawOriginal('status'));
        $current = $reservation->status;

        if (! $current instanceof ReservationStatus || $previous === $current) {
            return;
        }

        if ($previous?->holdsStock() && ! $current->holdsStock()) {
            $this->stock->release($reservation->product_id, $reservation->quantity);
        }

        if (! $previous?->holdsStock() && $current->holdsStock()) {
            $this->stock->reserve($reservation->product_id, $reservation->quantity);
        }
    }
}

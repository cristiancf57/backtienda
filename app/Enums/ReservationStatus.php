<?php

namespace App\Enums;

enum ReservationStatus: string
{
    case Active = 'active';
    case Completed = 'completed';
    case Expired = 'expired';

    /**
     * Determine if the reservation still holds stock.
     */
    public function holdsStock(): bool
    {
        return in_array($this, [self::Active, self::Completed], true);
    }
}

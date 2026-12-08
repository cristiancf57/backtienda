<?php

namespace App\Enums;

enum OrderStatus: string
{
    case Pending = 'pending';
    case Paid = 'paid';
    case Shipped = 'shipped';
    case Cancelled = 'cancelled';

    /**
     * Determine if the order is still open for payment or shipping.
     */
    public function isOpen(): bool
    {
        return in_array($this, [self::Pending, self::Paid], true);
    }

    /**
     * Determine if the order releases its reserved stock.
     */
    public function releasesStock(): bool
    {
        return $this === self::Cancelled;
    }
}

<?php

namespace App\Console\Commands;

use App\Enums\ReservationStatus;
use App\Models\Reservation;
use Illuminate\Console\Command;

class ExpireReservations extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'reservations:expire';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Expire the active reservations that passed their deadline and return their stock';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $expired = 0;

        Reservation::query()
            ->where('status', ReservationStatus::Active)
            ->where('expires_at', '<=', now())
            ->chunkById(100, function ($reservations) use (&$expired): void {
                foreach ($reservations as $reservation) {
                    $reservation->update(['status' => ReservationStatus::Expired]);

                    $expired++;
                }
            });

        $this->info("Reservas expiradas: {$expired}.");

        return self::SUCCESS;
    }
}

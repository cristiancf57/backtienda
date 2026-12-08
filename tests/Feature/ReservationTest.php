<?php

namespace Tests\Feature;

use App\Enums\ReservationStatus;
use App\Models\Product;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReservationTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_reservation_holds_the_stock_of_the_product(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['stock' => 15, 'moq' => 2]);

        $this->actingAs($user, 'sanctum')->postJson('/api/reservations', [
            'product_id' => $product->id,
            'quantity' => 5,
        ])
            ->assertCreated()
            ->assertJsonPath('data.status', 'active')
            ->assertJsonPath('data.quantity', 5);

        $this->assertSame(10, $product->fresh()->stock);

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/reservations')
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_a_reservation_requires_enough_stock(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['stock' => 2, 'moq' => 1]);

        $this->actingAs($user, 'sanctum')->postJson('/api/reservations', [
            'product_id' => $product->id,
            'quantity' => 3,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('quantity');

        $this->assertSame(2, $product->fresh()->stock);
        $this->assertDatabaseCount('reservations', 0);
    }

    public function test_expired_reservations_return_their_stock(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['stock' => 10, 'moq' => 1]);

        $this->actingAs($user, 'sanctum')->postJson('/api/reservations', [
            'product_id' => $product->id,
            'quantity' => 4,
        ])->assertCreated();

        $this->assertSame(6, $product->fresh()->stock);

        $this->travel(2)->days();

        $this->artisan('reservations:expire')->assertSuccessful();

        $reservation = Reservation::query()->firstOrFail();

        $this->assertSame(ReservationStatus::Expired, $reservation->status);
        $this->assertSame(10, $product->fresh()->stock);
    }
}

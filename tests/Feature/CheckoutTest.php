<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_checkout_creates_the_order_and_holds_the_stock(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create([
            'price' => 10.50,
            'stock' => 20,
            'moq' => 2,
        ]);

        $response = $this->actingAs($user, 'sanctum')->postJson('/api/cart/checkout', [
            'items' => [
                ['product_id' => $product->id, 'quantity' => 4],
            ],
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.total_amount', 42)
            ->assertJsonStructure(['data', 'payment' => ['reference', 'qr_string', 'qr_image_url', 'amount']]);

        $this->assertDatabaseHas('orders', [
            'user_id' => $user->id,
            'total_amount' => 42,
            'payment_status' => 'unpaid',
        ]);

        $this->assertSame(16, $product->fresh()->stock);
    }

    public function test_checkout_rejects_a_quantity_below_the_moq(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['stock' => 20, 'moq' => 5]);

        $this->actingAs($user, 'sanctum')->postJson('/api/cart/checkout', [
            'items' => [
                ['product_id' => $product->id, 'quantity' => 2],
            ],
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('items');

        $this->assertSame(20, $product->fresh()->stock);
    }

    public function test_checkout_rejects_a_quantity_above_the_stock(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['stock' => 3, 'moq' => 1]);

        $this->actingAs($user, 'sanctum')->postJson('/api/cart/checkout', [
            'items' => [
                ['product_id' => $product->id, 'quantity' => 4],
            ],
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('items');

        $this->assertSame(3, $product->fresh()->stock);
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_cancelling_an_order_returns_the_stock(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->create();
        $product = Product::factory()->create(['price' => 5, 'stock' => 10, 'moq' => 1]);

        $this->actingAs($user, 'sanctum')->postJson('/api/cart/checkout', [
            'items' => [
                ['product_id' => $product->id, 'quantity' => 3],
            ],
        ])->assertCreated();

        $order = Order::query()->firstOrFail();

        $this->assertSame(7, $product->fresh()->stock);

        $this->actingAs($admin, 'sanctum')
            ->putJson("/api/admin/orders/{$order->id}/status", ['status' => 'cancelled'])
            ->assertOk()
            ->assertJsonPath('data.status', 'cancelled');

        $this->assertSame(10, $product->fresh()->stock);
    }

    public function test_a_customer_only_sees_their_own_orders(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $order = Order::factory()->for($user)->create();
        Order::factory()->for($otherUser)->create();

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/my-orders')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $order->id);

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/my-orders/'.$order->id)
            ->assertOk();

        $otherOrder = Order::query()->where('user_id', $otherUser->id)->firstOrFail();

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/my-orders/'.$otherOrder->id)
            ->assertNotFound();
    }

    public function test_a_customer_can_retrieve_the_qr_of_a_pending_order(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['stock' => 10, 'moq' => 1]);

        $this->actingAs($user, 'sanctum')->postJson('/api/cart/checkout', [
            'items' => [
                ['product_id' => $product->id, 'quantity' => 2],
            ],
        ])->assertCreated();

        $order = Order::query()->firstOrFail();

        $this->actingAs($user, 'sanctum')
            ->getJson("/api/my-orders/{$order->id}/payment")
            ->assertOk()
            ->assertJsonPath('payment.reference', $order->payment_reference)
            ->assertJsonStructure(['payment' => ['qr_string', 'qr_image_url', 'amount']]);
    }

    public function test_a_paid_order_does_not_expose_the_qr(): void
    {
        $user = User::factory()->create();
        $order = Order::factory()->paid()->for($user)->create();

        $this->actingAs($user, 'sanctum')
            ->getJson("/api/my-orders/{$order->id}/payment")
            ->assertConflict();
    }
}

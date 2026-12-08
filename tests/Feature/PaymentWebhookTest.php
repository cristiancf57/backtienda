<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentWebhookTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_webhook_marks_the_order_as_paid(): void
    {
        $order = Order::factory()->create(['payment_reference' => 'QR-TEST-001']);

        $this->postJson('/api/webhooks/payment', [
            'reference' => 'QR-TEST-001',
            'status' => 'paid',
        ])
            ->assertOk()
            ->assertJsonPath('data.status', OrderStatus::Paid->value)
            ->assertJsonPath('data.payment_status', PaymentStatus::Paid->value);

        $this->assertSame(PaymentStatus::Paid, $order->fresh()->payment_status);
    }

    public function test_the_webhook_rejects_an_unknown_reference(): void
    {
        $this->postJson('/api/webhooks/payment', [
            'reference' => 'QR-UNKNOWN',
            'status' => 'paid',
        ])->assertNotFound();
    }

    public function test_the_webhook_rejects_a_cancelled_order(): void
    {
        Order::factory()->cancelled()->create(['payment_reference' => 'QR-TEST-002']);

        $this->postJson('/api/webhooks/payment', [
            'reference' => 'QR-TEST-002',
            'status' => 'paid',
        ])->assertConflict();
    }

    public function test_the_webhook_requires_the_configured_secret(): void
    {
        config(['services.payment.webhook_secret' => 'super-secret']);

        Order::factory()->create(['payment_reference' => 'QR-TEST-003']);

        $this->postJson('/api/webhooks/payment', [
            'reference' => 'QR-TEST-003',
            'status' => 'paid',
        ])->assertForbidden();

        $this->postJson('/api/webhooks/payment', [
            'reference' => 'QR-TEST-003',
            'status' => 'paid',
        ], ['X-Webhook-Secret' => 'super-secret'])->assertOk();
    }
}

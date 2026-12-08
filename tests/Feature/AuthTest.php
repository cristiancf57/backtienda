<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_client_can_register(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertCreated()
            ->assertJsonPath('user.email', 'jane@example.com')
            ->assertJsonPath('user.role', 'client')
            ->assertJsonStructure(['user', 'token', 'token_type']);

        $this->assertDatabaseHas('users', [
            'email' => 'jane@example.com',
            'role' => 'client',
        ]);
    }

    public function test_a_user_can_login_with_valid_credentials(): void
    {
        User::factory()->create(['email' => 'login@example.com']);

        $this->postJson('/api/auth/login', [
            'email' => 'login@example.com',
            'password' => 'password',
        ])
            ->assertOk()
            ->assertJsonStructure(['user', 'token']);
    }

    public function test_login_fails_with_invalid_password(): void
    {
        User::factory()->create(['email' => 'login@example.com']);

        $this->postJson('/api/auth/login', [
            'email' => 'login@example.com',
            'password' => 'wrong-password',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');
    }

    public function test_a_client_cannot_access_admin_routes(): void
    {
        $client = User::factory()->create();

        $this->actingAs($client, 'sanctum')
            ->getJson('/api/admin/orders')
            ->assertForbidden();
    }

    public function test_an_admin_can_access_admin_routes(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/admin/orders')
            ->assertOk();
    }
}

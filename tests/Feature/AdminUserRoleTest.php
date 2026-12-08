<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminUserRoleTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_admin_can_list_users_with_their_roles(): void
    {
        $admin = User::factory()->admin()->create();
        $client = User::factory()->create();

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/admin/users')
            ->assertOk()
            ->assertJsonStructure([
                'data' => [
                    ['id', 'name', 'email', 'role', 'orders_count', 'created_at'],
                ],
                'meta',
            ])
            ->assertJsonFragment(['email' => $admin->email, 'role' => 'admin'])
            ->assertJsonFragment(['email' => $client->email, 'role' => 'client']);
    }

    public function test_an_admin_can_assign_the_admin_role_to_a_client(): void
    {
        $admin = User::factory()->admin()->create();
        $client = User::factory()->create();

        $this->actingAs($admin, 'sanctum')
            ->putJson("/api/admin/users/{$client->id}/role", [
                'role' => 'admin',
            ])
            ->assertOk()
            ->assertJsonPath('data.role', 'admin');

        $this->assertSame(UserRole::Admin, $client->fresh()->role);
    }

    public function test_an_admin_can_assign_the_client_role_to_another_admin(): void
    {
        $admin = User::factory()->admin()->create();
        $otherAdmin = User::factory()->admin()->create();

        $this->actingAs($admin, 'sanctum')
            ->putJson("/api/admin/users/{$otherAdmin->id}/role", [
                'role' => 'client',
            ])
            ->assertOk()
            ->assertJsonPath('data.role', 'client');

        $this->assertSame(UserRole::Client, $otherAdmin->fresh()->role);
    }

    public function test_an_admin_cannot_remove_their_own_admin_role(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin, 'sanctum')
            ->putJson("/api/admin/users/{$admin->id}/role", [
                'role' => 'client',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('role');

        $this->assertSame(UserRole::Admin, $admin->fresh()->role);
    }

    public function test_the_role_must_be_valid(): void
    {
        $admin = User::factory()->admin()->create();
        $client = User::factory()->create();

        $this->actingAs($admin, 'sanctum')
            ->putJson("/api/admin/users/{$client->id}/role", [
                'role' => 'superadmin',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('role');

        $this->assertSame(UserRole::Client, $client->fresh()->role);
    }

    public function test_users_can_be_filtered_by_search_and_role(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Ana Admin']);
        $client = User::factory()->create([
            'name' => 'Beto Cliente',
            'email' => 'beto@example.test',
        ]);
        User::factory()->admin()->create(['name' => 'Otra Administradora']);

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/admin/users?search=beto&role=client')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.email', $client->email);
    }

    public function test_a_client_cannot_manage_user_roles(): void
    {
        $client = User::factory()->create();
        $otherUser = User::factory()->create();

        $this->actingAs($client, 'sanctum')
            ->getJson('/api/admin/users')
            ->assertForbidden();

        $this->actingAs($client, 'sanctum')
            ->putJson("/api/admin/users/{$otherUser->id}/role", [
                'role' => 'admin',
            ])
            ->assertForbidden();

        $this->assertSame(UserRole::Client, $otherUser->fresh()->role);
    }
}

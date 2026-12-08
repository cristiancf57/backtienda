<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminProductTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_admin_can_create_a_product_with_a_generated_slug(): void
    {
        $admin = User::factory()->admin()->create();
        $category = Category::factory()->create();

        $this->actingAs($admin, 'sanctum')->postJson('/api/admin/products', [
            'category_id' => $category->id,
            'name' => 'Monitor 4K',
            'description' => 'Monitor de 27 pulgadas.',
            'price' => 199.99,
            'stock' => 10,
            'moq' => 2,
        ])
            ->assertCreated()
            ->assertJsonPath('data.slug', 'monitor-4k')
            ->assertJsonPath('data.category.id', $category->id);

        $this->assertDatabaseHas('products', ['slug' => 'monitor-4k']);
    }

    public function test_an_admin_can_update_the_stock_and_price(): void
    {
        $admin = User::factory()->admin()->create();
        $product = Product::factory()->create(['stock' => 5, 'price' => 10]);

        $this->actingAs($admin, 'sanctum')->putJson("/api/admin/products/{$product->slug}", [
            'stock' => 50,
            'price' => 12.50,
        ])
            ->assertOk()
            ->assertJsonPath('data.stock', 50)
            ->assertJsonPath('data.price', 12.5);

        $this->assertSame(50, $product->fresh()->stock);
    }

    public function test_an_admin_can_list_products_including_inactive_ones(): void
    {
        $admin = User::factory()->admin()->create();
        $active = Product::factory()->create(['name' => 'Producto activo']);
        $inactive = Product::factory()->inactive()->create(['name' => 'Producto pausado']);

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/admin/products')
            ->assertOk()
            ->assertJsonPath('meta.total', 2)
            ->assertJsonFragment(['name' => $active->name])
            ->assertJsonFragment(['name' => $inactive->name]);

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/admin/products?is_active=0')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.name', 'Producto pausado');
    }

    public function test_an_admin_can_show_an_inactive_product(): void
    {
        $admin = User::factory()->admin()->create();
        $inactive = Product::factory()->inactive()->create();

        $this->actingAs($admin, 'sanctum')
            ->getJson("/api/admin/products/{$inactive->slug}")
            ->assertOk()
            ->assertJsonPath('data.slug', $inactive->slug)
            ->assertJsonPath('data.is_active', false);
    }

    public function test_a_client_cannot_manage_products(): void
    {
        $client = User::factory()->create();
        $category = Category::factory()->create();

        $this->actingAs($client, 'sanctum')->postJson('/api/admin/products', [
            'category_id' => $category->id,
            'name' => 'Producto no permitido',
            'price' => 10,
            'stock' => 1,
            'moq' => 1,
        ])->assertForbidden();
    }
}

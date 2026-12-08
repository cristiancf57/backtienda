<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductCatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_catalog_only_lists_active_products(): void
    {
        $product = Product::factory()->create();
        Product::factory()->inactive()->create();

        $this->getJson('/api/products')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.slug', $product->slug);
    }

    public function test_the_catalog_can_be_filtered_by_category_and_search(): void
    {
        $category = Category::factory()->create();

        $matching = Product::factory()->for($category)->create(['name' => 'Laptop Gamer']);
        Product::factory()->create(['name' => 'Silla de Oficina']);

        $this->getJson("/api/products?category={$category->slug}&search=laptop")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.slug', $matching->slug);
    }

    public function test_a_product_can_be_shown_by_slug(): void
    {
        $product = Product::factory()->create();

        $this->getJson("/api/products/{$product->slug}")
            ->assertOk()
            ->assertJsonPath('data.id', $product->id)
            ->assertJsonPath('data.category.id', $product->category_id);
    }

    public function test_an_inactive_product_cannot_be_shown(): void
    {
        $product = Product::factory()->inactive()->create();

        $this->getJson("/api/products/{$product->slug}")->assertNotFound();
    }

    public function test_the_categories_are_listed_with_their_children(): void
    {
        $parent = Category::factory()->create();
        Category::factory()->childOf($parent)->create();

        $this->getJson('/api/categories')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonCount(1, 'data.0.children');
    }
}

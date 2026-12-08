<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductImageTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_admin_can_upload_a_product_image(): void
    {
        Storage::fake('public');

        $admin = User::factory()->admin()->create();
        $product = Product::factory()->create(['image_url' => null]);

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/admin/products/{$product->slug}/image", [
                'image' => UploadedFile::fake()->image('producto.jpg', 800, 800),
            ])
            ->assertOk();

        $path = $product->fresh()->image_url;

        $this->assertNotNull($path);
        $this->assertStringStartsWith('products/', $path);
        Storage::disk('public')->assertExists($path);

        $this->getJson("/api/products/{$product->slug}")
            ->assertOk()
            ->assertJsonPath('data.image_url', Storage::disk('public')->url($path));
    }

    public function test_product_images_can_use_a_configured_disk(): void
    {
        Storage::fake('public');
        Storage::fake('product-images');
        config(['filesystems.product_images_disk' => 'product-images']);

        $admin = User::factory()->admin()->create();
        $product = Product::factory()->create(['image_url' => null]);

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/admin/products/{$product->slug}/image", [
                'image' => UploadedFile::fake()->image('producto.png'),
            ])
            ->assertOk();

        $path = $product->fresh()->image_url;

        $this->assertNotNull($path);
        Storage::disk('product-images')->assertExists($path);
        Storage::disk('public')->assertMissing($path);

        $this->getJson("/api/products/{$product->slug}")
            ->assertOk()
            ->assertJsonPath(
                'data.image_url',
                Storage::disk('product-images')->url($path),
            );
    }

    public function test_uploading_a_new_image_replaces_the_previous_one(): void
    {
        Storage::fake('public');

        $admin = User::factory()->admin()->create();
        $oldPath = UploadedFile::fake()->image('anterior.jpg')->store('products', 'public');
        $product = Product::factory()->create(['image_url' => $oldPath]);

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/admin/products/{$product->slug}/image", [
                'image' => UploadedFile::fake()->image('nueva.png'),
            ])
            ->assertOk();

        $newPath = $product->fresh()->image_url;

        Storage::disk('public')->assertMissing($oldPath);
        Storage::disk('public')->assertExists($newPath);
        $this->assertNotSame($oldPath, $newPath);
    }

    public function test_an_admin_can_remove_a_product_image(): void
    {
        Storage::fake('public');

        $admin = User::factory()->admin()->create();
        $path = UploadedFile::fake()->image('foto.jpg')->store('products', 'public');
        $product = Product::factory()->create(['image_url' => $path]);

        $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/admin/products/{$product->slug}/image")
            ->assertOk()
            ->assertJsonPath('data.image_url', null);

        Storage::disk('public')->assertMissing($path);
        $this->assertNull($product->fresh()->image_url);
    }

    public function test_an_external_image_url_is_not_deleted_from_storage(): void
    {
        Storage::fake('public');

        $admin = User::factory()->admin()->create();
        $product = Product::factory()->create([
            'image_url' => 'https://cdn.example.com/productos/foto.jpg',
        ]);

        $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/admin/products/{$product->slug}/image")
            ->assertOk()
            ->assertJsonPath('data.image_url', null);
    }

    public function test_the_image_must_be_a_valid_image_file(): void
    {
        Storage::fake('public');

        $admin = User::factory()->admin()->create();
        $product = Product::factory()->create(['image_url' => null]);

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/admin/products/{$product->slug}/image", [
                'image' => UploadedFile::fake()->create('documento.pdf', 100, 'application/pdf'),
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('image');

        $this->assertNull($product->fresh()->image_url);
    }

    public function test_a_client_cannot_upload_a_product_image(): void
    {
        Storage::fake('public');

        $client = User::factory()->create();
        $product = Product::factory()->create();

        $this->actingAs($client, 'sanctum')
            ->postJson("/api/admin/products/{$product->slug}/image", [
                'image' => UploadedFile::fake()->image('producto.jpg'),
            ])
            ->assertForbidden();
    }
}

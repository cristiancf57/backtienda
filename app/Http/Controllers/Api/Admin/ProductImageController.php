<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreProductImageRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProductImageController extends Controller
{
    /**
     * Upload the image of a product, replacing the previous one.
     */
    public function store(StoreProductImageRequest $request, Product $product): ProductResource
    {
        $disk = config('filesystems.product_images_disk', 'public');

        $path = $request->file('image')->store('products', $disk);

        abort_if($path === false, 500, 'No se pudo guardar la imagen.');

        $this->deleteStoredImage($product->image_url, $disk);

        $product->update(['image_url' => $path]);

        return ProductResource::make($product->load('category'));
    }

    /**
     * Remove the image of a product.
     */
    public function destroy(Product $product): ProductResource
    {
        $this->deleteStoredImage(
            $product->image_url,
            config('filesystems.product_images_disk', 'public'),
        );

        $product->update(['image_url' => null]);

        return ProductResource::make($product->load('category'));
    }

    /**
     * Delete the image when it lives in the configured disk.
     */
    private function deleteStoredImage(?string $imageUrl, string $disk): void
    {
        if (! $imageUrl || Str::startsWith($imageUrl, ['http://', 'https://'])) {
            return;
        }

        Storage::disk($disk)->delete($imageUrl);
    }
}

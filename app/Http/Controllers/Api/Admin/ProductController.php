<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ProductController extends Controller
{
    /**
     * List every product of the marketplace, including inactive ones.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $products = Product::query()
            ->with('category')
            ->when(
                $request->filled('search'),
                fn (Builder $query) => $query->search(
                    $request->string('search')->toString(),
                ),
            )
            ->when(
                $request->filled('category'),
                fn (Builder $query) => $query->whereHas(
                    'category',
                    fn (Builder $query) => $query->where(
                        'slug',
                        $request->string('category')->toString(),
                    ),
                ),
            )
            ->when(
                $request->has('is_active'),
                fn (Builder $query) => $query->where(
                    'is_active',
                    $request->boolean('is_active'),
                ),
            )
            ->latest('id')
            ->paginate($request->integer('per_page', 15));

        return ProductResource::collection($products);
    }

    /**
     * Show a single product, even when it is inactive.
     */
    public function show(Product $product): ProductResource
    {
        return ProductResource::make($product->load('category'));
    }

    /**
     * Create a new product.
     */
    public function store(StoreProductRequest $request): JsonResponse
    {
        $product = Product::query()->create($request->validated());

        return response()->json([
            'data' => ProductResource::make($product->load('category')),
        ], 201);
    }

    /**
     * Update the price, stock or any other product attribute.
     */
    public function update(UpdateProductRequest $request, Product $product): ProductResource
    {
        $product->update($request->validated());

        return ProductResource::make($product->load('category'));
    }
}

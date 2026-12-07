<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class ProductController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): JsonResponse
    {
        $page = max(1, (int) $request->query('page', 1));
        $key = 'api.products.v'.Cache::get('api.products.version', 1).".page.{$page}";

        $payload = Cache::remember(
            $key,
            300,
            fn (): array => ProductResource::collection(
                Product::with(['category', 'variants', 'images', 'unit', 'discounts'])
                    ->latest()
                    ->paginate(10, ['*'], 'page', $page)
            )->response()->getData(true)
        );

        return response()->json($payload);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreProductRequest $request)
    {
        $data = $request->validated();
        $variants = $data['variants'] ?? [];
        $images = collect($request->file('images', []));

        $imageRecords = $images->map(fn (array $image, int $index): array => [
            'image_path' => $image['file']->store('product-images', 'public'),
            'sort_order' => $data['images'][$index]['sort_order'] ?? $index,
        ]);

        $product = DB::transaction(function () use ($data, $variants, $imageRecords): Product {
            $product = Product::create(Arr::except($data, ['variants', 'images']));
            $product->variants()->createMany($variants);
            $product->images()->createMany($imageRecords);

            return $product;
        });

        return response()->json([
            'message' => 'Product created successfully.',
            'data' => new ProductResource(
                $product->load(['category', 'variants', 'images', 'unit', 'discounts'])
            ),
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id): JsonResponse
    {
        $key = 'api.products.v'.Cache::get('api.products.version', 1).".show.{$id}";

        $payload = Cache::remember(
            $key,
            300,
            fn (): array => (new ProductResource(
                Product::with(['category', 'variants', 'images', 'unit', 'discounts'])->findOrFail($id)
            ))->response()->getData(true)
        );

        return response()->json($payload);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateProductRequest $request, Product $product)
    {
        $data = $request->validated();
        $variants = $data['variants'] ?? [];
        $images = $request->file('images', []);

        $imagePaths = collect($images)->map(
            fn ($image) => $image->store('product-images', 'public')
        );

        $product = DB::transaction(function () use ($data, $variants, $imagePaths, $product): Product {
            $product->update(Arr::except($data, ['variants', 'images']));
            $product->variants()->createMany($variants);

            $product->images()->createMany(
                $imagePaths->map(fn ($path, $i) => ['image_path' => $path, 'sort_order' => $i])
            );

            return $product;
        });

        return response()->json([
            'message' => 'Product updated successfully.',
            'data' => new ProductResource(
                $product->load(['category', 'variants', 'images', 'unit', 'discounts'])
            ),
        ], 200);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }

    public function destroyVariant(Product $product, ProductVariant $variant)
    {
        $variant->update(['is_active' => false]);

        return response()->json([
            'message' => 'Product variant deactivated successfully.',
        ]);
    }
}

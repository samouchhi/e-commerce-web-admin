<?php

use App\Http\Resources\ProductResource;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

test('replacing a variant photo affects only that variant and preserves legacy gallery photos', function () {
    expect(DB::connection()->getDriverName())->toBe('sqlite')
        ->and(DB::connection()->getDatabaseName())->toBe(':memory:');

    (require database_path('migrations/2026_08_20_034201_create_products_table.php'))->up();
    (require database_path('migrations/2026_08_21_040808_create_product_variants_table.php'))->up();
    (require database_path('migrations/2026_08_24_073625_create_product_images_table.php'))->up();
    $product = Product::withoutEvents(fn () => Product::create(['name' => 'Shirt']));
    foreach (['Blue', 'Red'] as $name) {
        DB::table('product_variants')->insert(['product_id' => $product->id, 'name' => $name, 'sku' => $name, 'price' => 5, 'cost' => 2]);
    }
    $migration = require database_path('migrations/2026_12_05_012518_add_image_path_to_product_variants_table.php');
    $migration->up();
    [$blue, $red] = $product->variants()->orderBy('id')->get();
    expect($blue->image_path)->toBeNull();
    ProductVariant::withoutEvents(function () use ($blue, $red) {
        $blue->update(['image_path' => 'product-variants/blue.jpg']);
        $red->update(['image_path' => 'product-variants/red.jpg']);
        $blue->update(['image_path' => 'product-variants/new-blue.jpg']);
    });
    $catalog = fn () => (new ProductResource($product->load(['variants', 'images'])))->resolve();
    $result = $catalog();
    expect(array_column($result['variants'], 'image_path', 'id'))->toBe([
        $blue->id => 'product-variants/new-blue.jpg',
        $red->id => 'product-variants/red.jpg',
    ])->and($result['variants'][0]['image_url'])->toBe(Storage::disk('public')->url('product-variants/new-blue.jpg'))
        ->and(array_column($result['images'], 'image_path'))->toHaveCount(2);

    ProductImage::withoutEvents(fn () => $product->images()->create(['image_path' => 'product-images/legacy.jpg', 'sort_order' => 1]));
    expect(array_column($catalog()['images'], 'image_path'))->toBe(['product-images/legacy.jpg']);
    $migration->down();
    expect($product->variants()->count())->toBe(2);
});

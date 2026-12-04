<?php

use App\Http\Resources\ProductResource;
use App\Models\Product;
use Illuminate\Support\Facades\DB;

test('existing products can acquire and clear a Khmer name', function () {
    expect(DB::connection()->getDriverName())->toBe('sqlite')
        ->and(DB::connection()->getDatabaseName())->toBe(':memory:');

    (require database_path('migrations/2026_08_20_034201_create_products_table.php'))->up();
    $product = Product::withoutEvents(fn () => Product::create(['name' => 'Books']));
    $migration = require database_path('migrations/2026_12_05_012127_add_kh_name_to_products_table.php');
    $migration->up();

    expect($product->refresh()->kh_name)->toBeNull();
    $product->fill(['kh_name' => 'សៀវភៅ'])->saveQuietly();
    expect((new ProductResource($product->refresh()))->resolve())
        ->toMatchArray(['name' => 'Books', 'kh_name' => 'សៀវភៅ']);

    $product->fill(['kh_name' => null])->saveQuietly();
    expect($product->refresh()->kh_name)->toBeNull();
    $migration->down();
    expect($product->refresh()->name)->toBe('Books');
});

<?php

use App\Http\Resources\CategoryResource;
use App\Http\Resources\ProductResource;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Support\Facades\DB;

test('existing categories retain their names and expose both languages in the catalog', function () {
    expect(DB::connection()->getDriverName())->toBe('sqlite')
        ->and(DB::connection()->getDatabaseName())->toBe(':memory:');

    $original = require database_path('migrations/2026_08_20_073355_create_categories_table.php');
    $original->up();
    $id = DB::table('categories')->insertGetId(['name' => 'Books']);

    $migration = require database_path('migrations/2026_12_05_011630_add_localized_names_to_categories_table.php');
    $migration->up();
    $category = Category::findOrFail($id);
    expect($category->en_name)->toBe('Books')->and($category->kh_name)->toBeNull();

    $category->fill(['kh_name' => 'សៀវភៅ'])->saveQuietly();
    $category->refresh();
    $product = (new Product)->setRelation('category', $category);
    $names = ['name' => 'Books', 'en_name' => 'Books', 'kh_name' => 'សៀវភៅ'];

    expect((new CategoryResource($category))->resolve())->toMatchArray($names)
        ->and((new ProductResource($product))->resolve()['category'])->toMatchArray($names);

    $migration->down();
    expect(DB::table('categories')->where('id', $id)->value('name'))->toBe('Books');
});

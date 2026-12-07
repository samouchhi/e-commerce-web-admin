<?php

namespace App\Models;

use App\Enums\ProductStatusEnum;
use Asignua\FilamentActivityLogPlus\Concerns\LogsActivityPlus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;

class Product extends Model
{
    use LogsActivityPlus;

    protected $table = 'products';

    protected $fillable = [
        'name',
        'kh_name',
        'description',
        'product_code',
        'product_images_id',
        'category_id',
        'unit_id',
        'is_active',
        'is_best_seller',
        'status',
    ];

    protected $casts = [
        'status' => ProductStatusEnum::class,
        'price' => 'decimal:2',
    ];

    protected static function booted(): void
    {
        $flush = fn () => [Cache::deleteMultiple(['api.categories', 'filament.nav_badge.products']), Cache::put('api.products.version', ((int) Cache::get('api.products.version', 1)) + 1)];
        static::saved($flush);
        static::deleted($flush);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function attributes(): BelongsToMany
    {
        return $this->belongsToMany(Attribute::class, 'product_attributes', 'product_id', 'attribute_id');
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class);
    }

    public function discounts(): BelongsToMany
    {
        return $this->belongsToMany(Discount::class, 'discount_product');
    }

    public function discountedPriceFor(float|string $price): float
    {
        $price = (float) $price;

        $discount = $this->discounts
            ->filter(fn (Discount $discount): bool => $discount->isCurrentlyActive())
            ->sortBy(fn (Discount $discount): float => $discount->priceAfterDiscount($price))
            ->first();

        return $discount?->priceAfterDiscount($price) ?? $price;
    }
}

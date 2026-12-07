<?php

namespace App\Models;

use Asignua\FilamentActivityLogPlus\Concerns\LogsActivityPlus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Support\Facades\Cache;

class Category extends Model
{
    use LogsActivityPlus;

    protected $fillable = [
        'en_name',
        'kh_name',
        'image_path',
    ];

    protected static function booted(): void
    {
        $flush = fn () => [Cache::forget('api.categories'), Cache::put('api.products.version', ((int) Cache::get('api.products.version', 1)) + 1)];
        static::saved($flush);
        static::deleted($flush);
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function variants(): HasManyThrough
    {
        return $this->hasManyThrough(ProductVariant::class, Product::class);
    }
}

<?php

namespace App\Models;

use Asignua\FilamentActivityLogPlus\Concerns\LogsActivityPlus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Banner extends Model
{
    use LogsActivityPlus;

    protected $fillable = [
        'title',
        'image',
        'sort_order',
    ];

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget('api.banners'));
        static::deleted(fn () => Cache::forget('api.banners'));
    }
}

<?php

namespace App\Models;

use Asignua\FilamentActivityLogPlus\Concerns\LogsActivityPlus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Logistic extends Model
{
    use LogsActivityPlus;

    protected $table = 'logistics';

    protected $fillable = [
        'name',
        'description',
        'contact_number',
        'image',
        'price',
    ];

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget('api.logistics'));
        static::deleted(fn () => Cache::forget('api.logistics'));
    }
}

<?php

namespace App\Models;

use Asignua\FilamentActivityLogPlus\Concerns\LogsActivityPlus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class GeneralSetting extends Model
{
    use LogsActivityPlus;

    protected $fillable = [
        'alert_stock',
        'site_name',
        'site_logo',
        'site_favicon',
        'site_email',
        'site_phone',
        'site_address',
        'site_description',
        'site_facebook_url',
        'site_twitter_url',
        'site_instagram_url',
        'site_linkedin_url',
        'site_youtube_url',
        'site_telegram_url',
    ];

    protected static function booted(): void
    {
        $flush = fn () => Cache::deleteMultiple(['api.settings', 'filament.panel.branding']);
        static::saved($flush);
        static::deleted($flush);
    }
}

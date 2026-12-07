<?php

namespace App\Observers;

use App\Models\GeneralSetting;
use App\Models\ProductVariant;
use App\Models\User;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Cache;

class ProductVariantObserver
{
    /**
     * Handle the ProductVariant "created" event.
     */
    public function created(ProductVariant $productVariant): void
    {
        $this->bumpProductsCache();
    }

    /**
     * Handle the ProductVariant "updated" event.
     */
    public function updated(ProductVariant $productVariant): void
    {
        $this->bumpProductsCache();

        if (! $productVariant->wasChanged('stock_qty')) {
            return;
        }

        $alertStock = GeneralSetting::query()->value('alert_stock');

        if ($alertStock === null || $productVariant->stock_qty > $alertStock) {
            return;
        }

        $user = User::whereHas('roles.permissions', function ($query) {
            $query->where('name', 'ViewAny:Order');
        })->first();

        if (! $user) {
            return;
        }

        $productVariant->loadMissing('product:id,name');

        Notification::make()
            ->title('Low Stock Alert!')
            ->category('low-stock')
            ->body("{$productVariant->product->name} | ({$productVariant->name}) has only {$productVariant->stock_qty} items left.")
            ->warning()
            ->sendToDatabase($user);
    }

    /**
     * Handle the ProductVariant "deleted" event.
     */
    public function deleted(ProductVariant $productVariant): void
    {
        $this->bumpProductsCache();
    }

    private function bumpProductsCache(): void
    {
        Cache::put('api.products.version', ((int) Cache::get('api.products.version', 1)) + 1);
    }

    /**
     * Handle the ProductVariant "restored" event.
     */
    public function restored(ProductVariant $productVariant): void
    {
        //
    }

    /**
     * Handle the ProductVariant "force deleted" event.
     */
    public function forceDeleted(ProductVariant $productVariant): void
    {
        //
    }
}

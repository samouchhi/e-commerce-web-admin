<?php

namespace App\Filament\Resources\Purchases\Widgets;

use App\Filament\Resources\Purchases\PurchaseResource;
use App\Models\PurchaseItem;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class PurchaseStats extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        return [
            Stat::make('Total Purchases', PurchaseResource::getModel()::count()),
            Stat::make('Total Items', (int) PurchaseItem::sum('quantity')),
            Stat::make('Total Cost', '$'.number_format((float) PurchaseItem::sum('sub_total'), 2)),
        ];
    }
}

<?php

namespace App\Filament\Resources\Products\Widgets;

use App\Filament\Resources\Products\ProductResource;
use App\Models\ProductVariant;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class ProductStats extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        return [
            Stat::make('Total Products', ProductResource::getModel()::count()),
            Stat::make('Product Inventory', (int) ProductVariant::sum('stock_qty')),
            Stat::make('Average Cost', '$'.number_format((float) ProductVariant::avg('cost'), 2)),
        ];
    }
}

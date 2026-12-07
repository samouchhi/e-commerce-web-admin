<?php

namespace App\Filament\Resources\Products\Tables;

use App\Models\OrderItems;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\PurchaseItem;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\LazyCollection;

class ProductsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['variants:id,product_id,image_path', 'images:id,product_id,image_path']))
            ->columns([
                ToggleColumn::make('is_active')
                    ->label(__('Status'))
                    ->onIcon(Heroicon::Check)
                    ->offIcon(Heroicon::XMark)
                    ->onColor('success')
                    ->offColor('danger'),
                ImageColumn::make('images.image_path')
                    ->label(__('Image'))
                    ->disk('public')
                    ->getStateUsing(fn (Product $record) => $record->variants->firstWhere('image_path')?->image_path ?? $record->images->first()?->image_path),
                TextColumn::make('name')
                    ->label(__('Name'))
                    ->sortable()
                    ->searchable(),
                TextColumn::make('kh_name')
                    ->label(__('Khmer name'))
                    ->searchable(),
                TextColumn::make('category.en_name')
                    ->label(__('Category'))
                    ->sortable()
                    ->searchable(),
                TextColumn::make('unit.short_name')
                    ->label(__('Unit'))
                    ->sortable()
                    ->searchable()
                    ->badge(),

                TextColumn::make('variants_min_price')
                    ->min('variants', 'price')
                    ->label(__('Price'))
                    ->money('USD')
                    ->sortable(),
                TextColumn::make('variants_min_cost')
                    ->min('variants', 'cost')
                    ->label(__('Cost'))
                    ->money('USD')
                    ->sortable(),
                // SelectColumn::make('status')->label(__('Status'))->options(ProductStatusEnum::class)->searchableOptions(),
                TextColumn::make('variants_sum_stock_qty')
                    ->sum('variants', 'stock_qty')
                    ->label(__('Quantity'))
                    ->default(0)
                    ->sortable()
                    ->badge()
                    ->color(fn ($state) => $state < 10 ? 'danger' : 'success'),
                TextColumn::make('created_at')
                    ->label(__('Created At'))
                    ->since()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->label(__('Updated At'))
                    ->since()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])->defaultSort('created_at', 'desc')
            ->filters(
                [
                    SelectFilter::make('category_id')
                        ->label(__('Category'))
                        ->relationship('category', 'en_name'),
                    SelectFilter::make('is_active')
                        ->label(__('Status'))
                        ->options([
                            1 => __('Active'),
                            0 => __('Inactive'),
                        ]),
                    SelectFilter::make('unit_id')
                        ->label(__('Unit'))
                        ->relationship('unit', 'short_name'),
                    // Filter::make('created_at')
                    //     ->schema([
                    //         DatePicker::make('created_from')->label(__('Created From')),
                    //     ])
                    //     ->query(function ($query, $data) {
                    //         if ($data['created_from']) {
                    //             $query->whereDate('created_at', '>=', $data['created_from']);
                    //         }
                    //     }),
                    // Filter::make('created_until')
                    //     ->schema([
                    //         DatePicker::make('created_until')->label(__('Created Until')),
                    //     ])
                    //     ->query(function ($query, $data) {
                    //         if ($data['created_until']) {
                    //             $query->whereDate('created_at', '<=', $data['created_until']);
                    //         }
                    //     }),

                ],

            )

            ->recordActions([
                ActionGroup::make([
                    ViewAction::make(),
                    EditAction::make(),
                    DeleteAction::make()
                        ->before(function (DeleteAction $action, Product $record): void {
                            $variantIds = ProductVariant::query()->where('product_id', $record->id)->select('id');

                            if (
                                OrderItems::query()->whereIn('product_variant_id', $variantIds)->exists()
                                || PurchaseItem::query()->whereIn('product_variant_id', $variantIds)->exists()
                            ) {
                                Notification::make()
                                    ->danger()
                                    ->title(__('Cannot delete product'))
                                    ->body(__('This product is still referenced by orders or purchases.'))
                                    ->send();

                                $action->cancel();
                            }
                        }),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->before(function (DeleteBulkAction $action, EloquentCollection|Collection|LazyCollection $records): void {
                            $variantIds = ProductVariant::query()->whereIn('product_id', $records->pluck('id'))->select('id');

                            if (
                                OrderItems::query()->whereIn('product_variant_id', $variantIds)->exists()
                                || PurchaseItem::query()->whereIn('product_variant_id', $variantIds)->exists()
                            ) {
                                Notification::make()
                                    ->danger()
                                    ->title(__('Cannot delete selected products'))
                                    ->body(__('One or more selected products are still referenced by orders or purchases.'))
                                    ->send();

                                $action->cancel();
                            }
                        }),
                ]),
            ]);
    }
}

<?php

namespace App\Filament\Resources\Units;

use App\Filament\Resources\Units\Pages\ManageUnits;
use App\Models\Product;
use App\Models\PurchaseItem;
use App\Models\Unit;
use BackedEnum;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\LazyCollection;
use UnitEnum;

class UnitResource extends Resource
{
    public static function getModelLabel(): string
    {
        return __('Unit');
    }

    public static function getPluralModelLabel(): string
    {
        return static::getNavigationLabel();
    }

    public static function getNavigationLabel(): string
    {
        return __('Units');
    }

    protected static ?string $model = Unit::class;

    protected static string|UnitEnum|null $navigationGroup = 'Products';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-s-cube';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')->label(__('Name'))
                    ->required(),
                TextInput::make('short_name')->label(__('Short name'))
                    ->required(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label(__('Name'))
                    ->searchable(),
                TextColumn::make('short_name')->label(__('Short name'))
                    ->badge()
                    ->searchable(),
                TextColumn::make('created_at')->label(__('Created at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')->label(__('Updated at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                ActionGroup::make([
                    EditAction::make(),
                    DeleteAction::make()
                        ->before(function (DeleteAction $action, Unit $record): void {
                            if (
                                Product::query()->where('unit_id', $record->id)->exists()
                                || PurchaseItem::query()->where('unit_id', $record->id)->exists()
                            ) {
                                Notification::make()
                                    ->danger()
                                    ->title(__('Cannot delete unit'))
                                    ->body(__('This unit is still used by products or purchase items.'))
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
                            $unitIds = $records->pluck('id');

                            if (
                                Product::query()->whereIn('unit_id', $unitIds)->exists()
                                || PurchaseItem::query()->whereIn('unit_id', $unitIds)->exists()
                            ) {
                                Notification::make()
                                    ->danger()
                                    ->title(__('Cannot delete selected units'))
                                    ->body(__('One or more selected units are still used by products or purchase items.'))
                                    ->send();

                                $action->cancel();
                            }
                        }),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageUnits::route('/'),
        ];
    }
}

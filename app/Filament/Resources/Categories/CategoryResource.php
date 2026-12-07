<?php

namespace App\Filament\Resources\Categories;

use App\Filament\Resources\Categories\Pages\ManageCategories;
use App\Models\Category;
use App\Models\Product;
use BackedEnum;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\LazyCollection;
use UnitEnum;

class CategoryResource extends Resource
{
    public static function getModelLabel(): string
    {
        return __('Category');
    }

    public static function getPluralModelLabel(): string
    {
        return static::getNavigationLabel();
    }

    public static function getNavigationLabel(): string
    {
        return __('Categories');
    }

    protected static string|UnitEnum|null $navigationGroup = 'Products';

    protected static ?string $model = Category::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    // public static function getNavigationBadge(): ?string
    // {
    //     return static::getModel()::count();
    // }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('en_name')->label(__('English name'))
                    ->required()->maxLength(255),
                TextInput::make('kh_name')->label(__('Khmer name'))
                    ->maxLength(255),
                FileUpload::make('image_path')
                    ->label(__('Category image'))
                    ->image()
                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                    ->maxSize(5120)
                    ->disk('public')
                    ->directory('categories')
                    ->preventFilePathTampering(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('image_path')
                    ->label(__('Image'))
                    ->disk('public'),
                TextColumn::make('en_name')->label(__('English name'))
                    ->searchable(),
                TextColumn::make('kh_name')->label(__('Khmer name'))
                    ->searchable(),
                TextColumn::make('products_count')
                    ->counts('products')
                    ->badge()
                    ->label(__('Number of Products'))
                    ->sortable(),

                TextColumn::make('variants_count')
                    ->counts('variants')
                    ->badge()
                    ->label(__('Stock Quantity'))
                    ->sortable(),
                TextColumn::make('stock_value')
                    ->getStateUsing(function (Category $record) {
                        return $record->variants()->sum('cost');
                    })
                    ->label(__('Stock Value'))
                    ->money('usd', true)
                    ->badge()
                    ->sortable(),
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
                        ->before(function (DeleteAction $action, Category $record): void {
                            if ($record->products()->exists()) {
                                Notification::make()
                                    ->danger()
                                    ->title(__('Cannot delete category'))
                                    ->body(__('Category still has products assigned to it.'))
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
                            if (Product::query()->whereIn('category_id', $records->pluck('id'))->exists()) {
                                Notification::make()
                                    ->danger()
                                    ->title(__('Cannot delete selected categories'))
                                    ->body(__('One or more selected categories still have products assigned.'))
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
            'index' => ManageCategories::route('/'),
        ];
    }
}

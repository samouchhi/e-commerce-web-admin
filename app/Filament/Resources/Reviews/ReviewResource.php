<?php

namespace App\Filament\Resources\Reviews;

use App\Filament\Resources\Reviews\Pages\ManageReviews;
use App\Models\Order;
use App\Models\Review;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\Textarea;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class ReviewResource extends Resource
{
    protected static ?string $model = Review::class;

    protected static string|UnitEnum|null $navigationGroup = 'Orders';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedStar;

    public static function canViewAny(): bool
    {
        return Filament::auth()->user()?->can('viewAny', Order::class) ?? false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('product.name')->searchable(),
                TextColumn::make('customer.name')->searchable(),
                TextColumn::make('rating')->suffix(' / 5')->sortable(),
                TextColumn::make('description')->wrap(),
                ImageColumn::make('image_path')->label('Image')->disk('public')->visibility('public'),
                TextColumn::make('reply')->wrap(),
                TextColumn::make('created_at')->dateTime()->sortable(),
            ])
            ->recordActions([
                Action::make('reply')
                    ->button()
                    ->authorize(fn (): bool => Filament::auth()->user()?->can('Update:Order') ?? false)
                    ->modalHeading('Reply to review')
                    ->modalSubmitActionLabel('Save reply')
                    ->fillForm(fn (Review $record): array => ['reply' => $record->reply])
                    ->schema([Textarea::make('reply')->required()->maxLength(3000)])
                    ->action(fn (Review $record, array $data): bool => $record->update(['reply' => $data['reply']])),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageReviews::route('/')];
    }
}

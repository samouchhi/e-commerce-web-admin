<?php

namespace App\Filament\Resources\Products\Pages;

use App\Filament\Resources\Products\ProductResource;
use App\Models\OrderItems;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\PurchaseItem;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Components\Component;

class EditProduct extends EditRecord
{
    protected static string $resource = ProductResource::class;

    public function getWizardSubmitAction(): Action
    {
        return $this->getSaveFormAction();
    }

    public function getFormContentComponent(): Component
    {
        return parent::getFormContentComponent()->footer([]);
    }

    protected function getHeaderActions(): array
    {
        return [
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
        ];
    }
}

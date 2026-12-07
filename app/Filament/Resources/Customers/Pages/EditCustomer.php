<?php

namespace App\Filament\Resources\Customers\Pages;

use App\Filament\Resources\Customers\CustomerResource;
use App\Models\Customer;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditCustomer extends EditRecord
{
    protected static string $resource = CustomerResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make()
                ->before(function (DeleteAction $action, Customer $record): void {
                    if ($record->orders()->exists()) {
                        Notification::make()
                            ->danger()
                            ->title(__('Cannot delete customer'))
                            ->body(__('This customer still has orders assigned to them.'))
                            ->send();

                        $action->cancel();
                    }
                }),
        ];
    }
}

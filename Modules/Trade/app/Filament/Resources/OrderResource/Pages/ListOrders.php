<?php

namespace Modules\Trade\Filament\Resources\OrderResource\Pages;

use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Modules\Trade\Enums\OrderStatusesEnum;
use Modules\Trade\Filament\Resources\OrderResource\OrderResource;
use Modules\Trade\Models\Order;

class ListOrders extends ListRecords
{
    protected static string $resource = OrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('barcode_create')
                ->label('Создать с штрих кодами')
                ->icon('heroicon-o-qr-code')
                ->color('info')
                ->url(OrderResource::getUrl('barcode-create')),
            CreateAction::make(),
        ];
    }

    public function getTabs(): array
    {
        return [

            OrderStatusesEnum::NEW->label() => Tab::make()
                ->query(fn ($query) => $query->whereStatus(OrderStatusesEnum::NEW->value)),

            OrderStatusesEnum::PROCESSING->label() => Tab::make()
                ->badge(fn () => Order::whereStatus(OrderStatusesEnum::PROCESSING->value)->count())
                ->badgeColor('warning')
                ->query(fn ($query) => $query->whereStatus(OrderStatusesEnum::PROCESSING->value)),

            OrderStatusesEnum::COMPLETED->label() => Tab::make()->query(fn ($query) => $query->whereStatus(OrderStatusesEnum::COMPLETED->value)),
        ];
    }
}

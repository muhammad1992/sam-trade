<?php

namespace Modules\Trade\Filament\Resources\OrderResource\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\TextSize;
use Modules\Trade\Enums\OrderStatusesEnum;
use Modules\Trade\Filament\Resources\CustomerResource\CustomerResource;
use Modules\Trade\Models\Order;
use Modules\Trade\Services\OrderService;

class OrderInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make('Информация о заказе')
                    ->schema([

                        TextEntry::make('customer.name')
                            ->label('Клиент')
                            ->url(fn (Order $record) => $record->customer_id ? CustomerResource::getUrl('view', ['record' => $record->customer_id]) : null)
                            ->color('primary')
                            ->columnSpan(2),

                        TextEntry::make('date')
                            ->label('Дата')
                            ->date(),

                        TextEntry::make('note')
                            ->label('Примечание')
                            ->columnSpan(2),

                        TextEntry::make('status')
                            ->formatStateUsing(fn ($state) => $state->label())
                            ->label('Статус')
                            ->badge()
                            ->color(fn ($state) => match ($state) {
                                OrderStatusesEnum::NEW => 'primary',
                                OrderStatusesEnum::PROCESSING => 'warning',
                                OrderStatusesEnum::COMPLETED => 'success',
                                default => 'gray',
                            }),
                    ])
                    ->columns(3),

                Section::make('Финансовая информация')
                    ->schema([

                        TextEntry::make('total_amount')
                            ->label('Сумма')
                            ->badge()
                            ->color('info')
                            ->size(TextSize::Large)
                            ->suffix(fn (Order $record) => $record->currency_id ? " {$record->currency->name}" : '')
                            ->numeric(),

                        TextEntry::make('paid_amount')
                            ->label('Оплачено')
                            ->badge()
                            ->color('success')
                            ->size(TextSize::Large)
                            ->suffix(fn (Order $record) => $record->currency_id ? " {$record->currency->name}" : '')
                            ->numeric(),

                        TextEntry::make('remaining_amount')
                            ->label('Долг')
                            ->badge()
                            ->color(fn ($state) => $state > 0 ? 'danger' : null)
                            ->size(TextSize::Large)
                            ->suffix(fn (Order $record) => $record->currency_id ? " {$record->currency->name}" : '')
                            ->numeric(),

                        TextEntry::make('paid_from_customer_account')
                            ->label('Из оплат клиента')
                            ->state(fn (Order $record) => app(OrderService::class)->calculatePaidFromCustomerAccount($record))
                            ->visible(fn ($state) => $state > 0)
                            ->badge()
                            ->color('success')
                            ->size(TextSize::Large)
                            ->suffix(fn (Order $record) => $record->currency_id ? " {$record->currency->name}" : '')
                            ->numeric(),
                    ])
                    ->columns(3),
            ]);
    }
}

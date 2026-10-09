<?php

namespace Modules\Trade\Filament\Resources\Payments\Pages;

use Filament\Actions\EditAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Modules\Trade\Filament\Resources\CustomerResource\CustomerResource;
use Modules\Trade\Filament\Resources\OrderResource\OrderResource;
use Modules\Trade\Filament\Resources\Payments\PaymentResource;
use Modules\Trade\Models\OrderPayment;

class ViewPayment extends ViewRecord
{
    protected static string $resource = PaymentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }

    public function infolist(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make('Информация о платеже')
                    ->schema([
                        Grid::make(3)
                            ->schema([
                                TextEntry::make('id')
                                    ->label('ID'),

                                TextEntry::make('date')
                                    ->label('Дата')
                                    ->date('d.m.Y'),

                                TextEntry::make('created_at')
                                    ->label('Создано')
                                    ->dateTime('d.m.Y H:i'),
                            ]),

                        Grid::make(2)
                            ->schema([
                                TextEntry::make('customer.name')
                                    ->getStateUsing(fn (OrderPayment $record) => $record->customer ? $record->customer->name : $record->order?->customer?->name)
                                    ->label('Клиент')
                                    ->url(function ($record) {
                                        $customerId = $record->customer_id ?: $record->order?->customer_id;

                                        return $customerId ? CustomerResource::getUrl('view', ['record' => $customerId]) : null;
                                    })
                                    ->color('primary'),

                                TextEntry::make('order_id')
                                    ->label('Заказ')
                                    ->formatStateUsing(fn ($state) => $state ? "Заказ #{$state}" : 'Общий платеж')
                                    ->url(fn ($record) => $record->order_id ? OrderResource::getUrl('view', ['record' => $record->order_id]) : null)
                                    ->color(fn ($state) => $state ? 'info' : 'gray'),
                            ]),
                    ]),

                Section::make('Финансовая информация')
                    ->schema([
                        Grid::make(4)
                            ->schema([
                                TextEntry::make('amount')
                                    ->label('Сумма')
                                    ->numeric(),

                                TextEntry::make('currency.name')
                                    ->label('Валюта')
                                    ->badge(),

                                TextEntry::make('exchange_rate')
                                    ->label('Курс')
                                    ->numeric()
                                    ->placeholder('—'),

                                TextEntry::make('cashbox.name')
                                    ->label('Касса')
                                    ->badge()
                                    ->color('success'),
                            ]),
                    ]),

                Section::make('Дополнительная информация')
                    ->schema([
                        TextEntry::make('note')
                            ->label('Описание')
                            ->placeholder('—')
                            ->columnSpanFull(),
                    ])
                    ->collapsible()
                    ->collapsed(fn ($record) => empty($record->note)),
            ]);
    }
}

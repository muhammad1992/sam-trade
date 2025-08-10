<?php

namespace Modules\Trade\Filament\Resources\OrderResource\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\TextSize;
use Modules\Trade\Enums\OrderStatusesEnum;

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
                            ->columnSpan(2),

                        TextEntry::make('date')
                            ->label('Дата')
                            ->date(),

                        TextEntry::make('note')
                            ->label('Примечание')
                            ->columnSpan(2),

                        TextEntry::make('status')
                            ->formatStateUsing(fn($state) => $state->label())
                            ->label('Статус')
                            ->badge()
                            ->color(fn($state) => match ($state) {
                                OrderStatusesEnum::NEW => 'primary',
                                OrderStatusesEnum::PROCESSING => 'warning',
                                OrderStatusesEnum::COMPLETED => 'success',
                                default => 'gray',
                            }),
                    ])
                    ->columns(3),

                Section::make('Финансовая информация')
                    ->schema([

                        TextEntry::make('summa')
                            ->label('Сумма')
                            ->badge()
                            ->color('info')
                            ->size(TextSize::Large)
                            ->numeric(),

                        TextEntry::make('paid')
                            ->label('Оплачено')
                            ->badge()
                            ->color('success')
                            ->size(TextSize::Large)
                            ->numeric(),

                        TextEntry::make('debt')
                            ->label('Долг')
                            ->badge()
                            ->color(fn($state) => $state > 0 ? 'danger' : null)
                            ->size(TextSize::Large)
                            ->numeric(),
                    ])
                    ->columns(3),
            ]);
    }
}

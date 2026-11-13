<?php

namespace Modules\Trade\Filament\Resources\CustomerResource\Schemas;

use Filament\Actions\Action;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ViewEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Livewire;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;
use Modules\Trade\Livewire\CustomerSoldDevicesTable;
use Modules\Trade\Models\Customer;
use Modules\Trade\Services\CustomerSoldDevicesService;

class CustomerInfoList
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->schema([
                // Customer Info Section
                Section::make('Информация о клиенте')
                    ->description('Общая информация')
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                TextEntry::make('name')
                                    ->label('Имя'),

                                TextEntry::make('status')
                                    ->label('Статус')
                                    ->badge()
                                    ->color(fn ($state) => $state ? 'success' : 'danger')
                                    ->formatStateUsing(fn ($state) => $state ? 'Активен' : 'Неактивен'),

                                TextEntry::make('phone')
                                    ->label('Телефон')
                                    ->default('—'),
                                TextEntry::make('email')
                                    ->label('Email')
                                    ->default('—'),

                                TextEntry::make('inn')
                                    ->label('ИНН')
                                    ->badge()
                                    ->placeholder('—'),

                                TextEntry::make('address')
                                    ->label('Адрес')
//                                    ->columnSpan(2)
                                    ->visible(fn ($record) => ! empty($record->address)),
                                TextEntry::make('note')
                                    ->label('Примечание')
//                                    ->columnSpan(2)
                                    ->visible(fn ($record) => ! empty($record->note)),
                            ]),
                    ]),

                // Statistics Section
                Section::make('Статистика')
                    ->schema([
                        Grid::make(4)
                            ->schema([
                                TextEntry::make('orders_total')
                                    ->label('Всего заказов')
                                    ->state(fn ($record) => $record->orders()->count())
                                    ->badge()
                                    ->color('info')
                                    ->icon('heroicon-o-shopping-bag')
                                    ->size('lg'),

                                TextEntry::make('orders_paid')
                                    ->label('Оплаченные заказы')
                                    ->state(fn ($record) => $record->orders()->where('payment_status', 'paid')->count())
                                    ->badge()
                                    ->color('success')
                                    ->icon('heroicon-o-check-circle')
                                    ->size('lg'),

                                TextEntry::make('orders_unpaid')
                                    ->label('Неоплаченные заказы')
                                    ->state(fn ($record) => $record->orders()->whereIn('payment_status', ['unpaid', 'partial'])->count())
                                    ->badge()
                                    ->color('warning')
                                    ->icon('heroicon-o-exclamation-circle')
                                    ->size('lg'),

                                TextEntry::make('sold_devices')
                                    ->label('Продано устройств')
                                    ->state(fn (Customer $record): float => app(CustomerSoldDevicesService::class)->total($record->id))
                                    ->numeric(
                                        decimalPlaces: fn (float $state): int => $state == (int) $state ? 0 : 2,
                                        decimalSeparator: '.',
                                        thousandsSeparator: ' ',
                                    )
                                    ->badge()
                                    ->color('primary')
                                    ->icon('heroicon-o-cpu-chip')
                                    ->size('lg')
                                    ->action(Action::make('sold_devices')
                                        ->modalHeading('Проданные устройства')
                                        ->modalWidth(Width::SevenExtraLarge)
                                        ->modalSubmitAction(false)
                                        ->formWrapper(false)
                                        ->modalCancelActionLabel('Закрыть')
                                        ->schema([
                                            Livewire::make(CustomerSoldDevicesTable::class, fn (Customer $record): array => ['customerId' => $record->id])
                                                ->key(fn (Customer $record): string => 'customer-sold-devices-'.$record->id),
                                        ])),
                            ]),
                    ]),

                // Current Balance Section
                Section::make('Текущий баланс')
                    ->schema([
                        ViewEntry::make('current_balances')
                            ->hiddenLabel()
                            ->view('trade::filament.infolists.current-balances'),
                    ]),

                // Opening Balance Section
                Section::make('Начальный баланс')
                    ->collapsed()
                    ->schema([
                        ViewEntry::make('opening_balances')
                            ->hiddenLabel()
                            ->view('trade::filament.infolists.opening-balances'),
                    ]),
            ])->columns(1);

    }
}

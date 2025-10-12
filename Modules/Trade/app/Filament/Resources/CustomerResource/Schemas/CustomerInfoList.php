<?php

namespace Modules\Trade\Filament\Resources\CustomerResource\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ViewEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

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
                                    ->color(fn($state) => $state ? 'success' : 'danger')
                                    ->formatStateUsing(fn($state) => $state ? 'Активен' : 'Неактивен'),

                                TextEntry::make('phone')
                                    ->label('Телефон')
                                    ->default('—'),
                                TextEntry::make('email')
                                    ->label('Email')
                                    ->default('—'),

                                TextEntry::make('address')
                                    ->label('Адрес')
//                                    ->columnSpan(2)
                                    ->visible(fn($record) => !empty($record->address)),
                                TextEntry::make('note')
                                    ->label('Примечание')
//                                    ->columnSpan(2)
                                    ->visible(fn($record) => !empty($record->note)),
                            ]),
                    ]),

                // Statistics Section
                Section::make('Статистика')
                    ->schema([
                        Grid::make(3)
                            ->schema([
                                TextEntry::make('orders_total')
                                    ->label('Всего заказов')
                                    ->state(fn($record) => $record->orders()->count())
                                    ->badge()
                                    ->color('info')
                                    ->icon('heroicon-o-shopping-bag')
                                    ->size('lg'),

                                TextEntry::make('orders_paid')
                                    ->label('Оплаченные заказы')
                                    ->state(fn($record) => $record->orders()->where('payment_status', 'paid')->count())
                                    ->badge()
                                    ->color('success')
                                    ->icon('heroicon-o-check-circle')
                                    ->size('lg'),

                                TextEntry::make('orders_unpaid')
                                    ->label('Неоплаченные заказы')
                                    ->state(fn($record) => $record->orders()->whereIn('payment_status', ['unpaid', 'partial'])->count())
                                    ->badge()
                                    ->color('warning')
                                    ->icon('heroicon-o-exclamation-circle')
                                    ->size('lg'),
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

                // Debt Ledger History Section
                Section::make('История задолженности (последние 50)')
                    ->schema([
                        ViewEntry::make('debt_ledgers')
                            ->hiddenLabel()
                            ->view('trade::filament.infolists.debt-ledgers'),
                    ]),
            ])->columns(1);

    }
}

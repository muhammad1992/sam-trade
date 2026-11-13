<?php

namespace Modules\Trade\Filament\Resources\CustomerResource\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Modules\Trade\Filament\Actions\AddCustomerPaymentAction;
use Modules\Trade\Filament\Resources\CustomerResource\CustomerResource;
use Modules\Trade\Models\Customer;

class CustomersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Имя')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('phone')
                    ->label('Телефон')
                    ->searchable(),

                TextColumn::make('email')
                    ->label('Email')
                    ->searchable()
                    ->toggleable()
                    ->toggledHiddenByDefault(),

                TextColumn::make('inn')
                    ->label('ИНН')
                    ->badge()
                    ->toggleable(),

                TextColumn::make('address')
                    ->label('Адрес')
                    ->limit(30),

                TextColumn::make('note')
                    ->label('Заметка')
                    ->limit(30),

                ToggleColumn::make('status')
                    ->label('Актив')
                    ->sortable(),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                AddCustomerPaymentAction::make()
                    ->label('Оплата')
                    ->visible(fn (Customer $record): bool => CustomerResource::canView($record)),
                ViewAction::make(),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('name', 'asc');
    }
}

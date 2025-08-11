<?php

namespace Modules\Trade\Filament\Resources\OrderResource\RelationManagers;

use Filament\Forms;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Modules\Cash\Models\Cashbox;
use Modules\Cash\Models\Currency;

class PaymentsRelationManager extends RelationManager
{
    protected static string $relationship = 'payments';

    protected static ?string $recordTitleAttribute = 'date';

    protected static ?string $title = 'Платежи';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Forms\Components\DatePicker::make('date')
                    ->label('Дата')
                    ->default(now())
                    ->required(),

                Forms\Components\TextInput::make('amount')
                    ->label('Сумма')
                    ->numeric()
                    ->required()
                    ->minValue(0),

                Forms\Components\Select::make('currency_id')
                    ->label('Валюта')
                    ->default(Currency::UZS_ID)
                    ->relationship('currency', 'name')
                    ->required()
                    ->searchable()
                    ->preload(),

                Forms\Components\Select::make('cashbox_id')
                    ->label('Касса')
                    ->default(Cashbox::DEFAULT_ID)
                    ->relationship('cashbox', 'name')
                    ->required()
                    ->searchable()
                    ->preload(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('date')
                    ->label('Дата')
                    ->date(),

                Tables\Columns\TextColumn::make('amount')
                    ->label('Сумма')
                    ->alignRight()
                    ->suffix(fn ($record) => $record->currency_id ? " {$record->currency->name}" : '')
                    ->numeric(),

                Tables\Columns\TextColumn::make('cashbox.name')
                    ->label('Касса'),
            ]);
    }
}

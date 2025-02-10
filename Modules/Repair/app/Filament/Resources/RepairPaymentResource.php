<?php

namespace Modules\Repair\Filament\Resources;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Tables\Columns\TextColumn;
use Modules\Repair\Filament\Resources\RepairPaymentResource\Pages;

//use Modules\Repair\Filament\Resources\RepairPaymentResource\RelationManagers;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Modules\Repair\Models\Contract;
use Modules\Repair\Models\Repair;
use Modules\Repair\Models\RepairPayment;

/**
 * @deprecated
 */
class RepairPaymentResource extends Resource
{
    protected static ?string $model = RepairPayment::class;

    protected static ?string $slug = 'repair-payments';

    protected static ?string $label = 'Платежи за ремонт';
    protected static ?string $pluralLabel = 'Платежи за ремонт';

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static bool $shouldRegisterNavigation = false;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                DatePicker::make('date')
                    ->native(false)
                    ->label('Дата')
                    ->default(date('Y-m-d'))
                    ->required(),

                Select::make('currency_id')
                    ->relationship('currency', 'name')
                    ->label('Валюта')
                    ->required(),

                Select::make('repair_id')
                    ->label('Договор')
                    ->relationship('repair.contract', 'number')
                    ->afterStateUpdated(function ($state, $set, $get) {
                        if ($state) {
                            $repair = Repair::find($state);
                            if ($repair && $repair->contract) {
                                $set('repair_id', $repair->id);
                            }
                        }
                    })
                    ->default(fn ($record) => $record && $record->repair && $record->repair->contract
                        ? $record->repair->contract->id
                        : null)
                    ->required(),

                Select::make('cashbox_id')
                    ->relationship('cashbox', 'name')
                    ->label('Касса')
                    ->required(),

                Forms\Components\TextInput::make('amount')
                    ->required()
                    ->label('Количество')
                    ->numeric(),

                Forms\Components\TextInput::make('amount_uzs')
                    ->required()
                    ->label('Сумма уз')
                    ->numeric(),

                Forms\Components\Toggle::make('for_diagnostics')
                    ->label('Для диагностики')
                    ->required()
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('currency.code')
                    ->label('Код валюты'),

                TextColumn::make('cashbox.name')
                    ->label('Касса'),

                TextColumn::make('date')
                    ->label('Дата')
                    ->date(),

                Tables\Columns\IconColumn::make('for_diagnostics')
                    ->label('Для диагностики')
                    ->boolean(),

                Tables\Columns\TextColumn::make('amount')
                    ->label('Количество'),

                Tables\Columns\TextColumn::make('amount_uzs')
                    ->label('Сумма уз'),
            ])
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListRepairPayments::route('/'),
            'create' => Pages\CreateRepairPayment::route('/create'),
            'edit' => Pages\EditRepairPayment::route('/{record}/edit'),
        ];
    }
}

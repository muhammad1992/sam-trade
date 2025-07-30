<?php

namespace Modules\Repair\Filament\Resources;

use Filament\Schemas\Schema;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Tables\Columns\IconColumn;
use Filament\Actions\EditAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Modules\Repair\Filament\Resources\RepairPaymentResource\Pages\ListRepairPayments;
use Modules\Repair\Filament\Resources\RepairPaymentResource\Pages\CreateRepairPayment;
use Modules\Repair\Filament\Resources\RepairPaymentResource\Pages\EditRepairPayment;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Tables\Columns\TextColumn;
use Modules\Repair\Filament\Resources\RepairPaymentResource\Pages;

//use Modules\Repair\Filament\Resources\RepairPaymentResource\RelationManagers;
use Filament\Forms;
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

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static bool $shouldRegisterNavigation = false;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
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

                TextInput::make('amount')
                    ->required()
                    ->label('Количество')
                    ->numeric(),

                TextInput::make('amount_uzs')
                    ->required()
                    ->label('Сумма уз')
                    ->numeric(),

                Toggle::make('for_diagnostics')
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

                IconColumn::make('for_diagnostics')
                    ->label('Для диагностики')
                    ->boolean(),

                TextColumn::make('amount')
                    ->label('Количество'),

                TextColumn::make('amount_uzs')
                    ->label('Сумма уз'),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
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
            'index' => ListRepairPayments::route('/'),
            'create' => CreateRepairPayment::route('/create'),
            'edit' => EditRepairPayment::route('/{record}/edit'),
        ];
    }
}

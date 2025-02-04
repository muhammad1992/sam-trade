<?php

namespace Modules\Cash\Filament\Resources;

use App\Filament\Resources\CashboxTransferResource\Pages;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables\Actions\BulkActionGroup;
use Filament\Tables\Actions\DeleteAction;
use Filament\Tables\Actions\DeleteBulkAction;
use Filament\Tables\Actions\EditAction;
use Filament\Tables\Actions\ForceDeleteAction;
use Filament\Tables\Actions\ForceDeleteBulkAction;
use Filament\Tables\Actions\RestoreAction;
use Filament\Tables\Actions\RestoreBulkAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Modules\Cash\Models\CashboxTransfer;

class CashboxTransferResource extends Resource
{
    protected static ?string $model = CashboxTransfer::class;

    protected static ?string $slug = 'cashbox-transfers';

    protected static ?string $label = 'Перевод между кассами';
    protected static ?string $pluralLabel = 'Переводы между кассами';

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static ?string $navigationGroup = 'Касса';
    protected static ?int $navigationSort = 3;
    protected static ?string $navigationLabel = 'Переводы между кассами';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                DatePicker::make('date')
                    ->label('Дата'),

                Select::make('from_cashbox_id')
                    ->relationship('fromCashbox', 'name')
                    ->label('От касса')
                    ->searchable()
                    ->required(),

                Select::make('to_cashbox_id')
                    ->relationship('toCashbox', 'name')
                    ->label('До касса')
                    ->searchable()
                    ->required(),

                TextInput::make('amount')
                    ->label('Количество')
                    ->required()
                    ->numeric(),

                Select::make('currency_id')
                    ->relationship('currency', 'name')
                    ->label('Валюта')
                    ->searchable()
                    ->required(),

                TextInput::make('note')
                    ->label('Примечание'),

//                Placeholder::make('created_at')
//                    ->label('Created Date')
//                    ->content(fn(?CashboxTransfer $record): string => $record?->created_at?->diffForHumans() ?? '-'),
//
//                Placeholder::make('updated_at')
//                    ->label('Last Modified Date')
//                    ->content(fn(?CashboxTransfer $record): string => $record?->updated_at?->diffForHumans() ?? '-'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('date')
                    ->label('Дата')
                    ->date()
                    ->sortable(),

                TextColumn::make('fromCashbox.name')
                    ->label('От касса')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('toCashbox.name')
                    ->label('До касса')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('amount')
                    ->label('Количество'),

                TextColumn::make('currency.name')
                    ->label('Валюта')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('note')
                    ->label('Примечание'),
            ])
            ->filters([
                TrashedFilter::make(),
            ])
            ->actions([
                EditAction::make(),
                DeleteAction::make(),
                RestoreAction::make(),
                ForceDeleteAction::make(),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('date', 'desc');
    }

    public static function getPages(): array
    {
        return [
//            'index' => \Modules\Cash\Filament\Resources\CashboxTransferResource\Pages\ListCashboxTransfers::route('/'),
            'index' => \Modules\Cash\Filament\Resources\CashboxTransferResource\Pages\ManageCashboxTransfer::route('/'),
//            'create' => \Modules\Cash\Filament\Resources\CashboxTransferResource\Pages\CreateCashboxTransfer::route('/create'),
//            'edit' => \Modules\Cash\Filament\Resources\CashboxTransferResource\Pages\EditCashboxTransfer::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }

    public static function getGlobalSearchEloquentQuery(): Builder
    {
        return parent::getGlobalSearchEloquentQuery()->with(['fromCashbox', 'toCashbox', 'currency']);
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['fromCashbox.name', 'toCashbox.name', 'currency.name'];
    }

    public static function getGlobalSearchResultDetails(Model $record): array
    {
        $details = [];

        if ($record->fromCashbox) {
            $details['FromCashbox'] = $record->fromCashbox->name;
        }

        if ($record->toCashbox) {
            $details['ToCashbox'] = $record->toCashbox->name;
        }

        if ($record->currency) {
            $details['Currency'] = $record->currency->name;
        }

        return $details;
    }
}

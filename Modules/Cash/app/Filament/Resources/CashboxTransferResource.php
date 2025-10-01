<?php

namespace Modules\Cash\Filament\Resources;

use Filament\Schemas\Schema;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ForceDeleteBulkAction;
use Modules\Cash\Filament\Resources\CashboxTransferResource\Pages\ManageCashboxTransfer;
use Modules\Cash\Filament\Resources\CashboxTransferResource\Pages\CreateCashboxTransfer;
use Modules\Cash\Filament\Resources\CashboxTransferResource\Pages\EditCashboxTransfer;
use App\Filament\Resources\CashboxTransferResource\Pages;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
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

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static string | \UnitEnum | null $navigationGroup = 'Касса';
    protected static ?int $navigationSort = 3;
    protected static ?string $navigationLabel = 'Переводы между кассами';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                DatePicker::make('date')
                    ->label('Дата')
                    ->default(date('Y-m-d'))
                    ->required(),

                Select::make('from_cashbox_id')
                    ->relationship('fromCashbox', 'name')
                    ->label('От касса')
                    ->required(),

                Select::make('to_cashbox_id')
                    ->relationship('toCashbox', 'name')
                    ->label('До касса')
                    ->required(),

                TextInput::make('amount')
                    ->label('Количество')
                    ->required()
                    ->numeric(),

                Select::make('currency_id')
                    ->relationship('currency', 'name')
                    ->label('Валюта')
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
                    ->label('Количество')
                    ->numeric()
                    ->alignRight(),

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
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
                RestoreAction::make(),
                ForceDeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort(fn($query) => $query->orderBy('date', 'desc')->orderBy('created_at', 'desc'))
            ->defaultKeySort(false);
    }

    public static function getPages(): array
    {
        return [
//            'index' => \Modules\Cash\Filament\Resources\CashboxTransferResource\Pages\ListCashboxTransfers::route('/'),
            'index' => ManageCashboxTransfer::route('/'),
            'create' => CreateCashboxTransfer::route('/create'),
            'edit' => EditCashboxTransfer::route('/{record}/edit'),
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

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
use Modules\Cash\Filament\Resources\IncomeResource\Pages\ListIncomes;
use Modules\Cash\Filament\Resources\IncomeResource\Pages\CreateIncome;
use Modules\Cash\Filament\Resources\IncomeResource\Pages\EditIncome;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Modules\Cash\Filament\Resources\IncomeResource\Pages;
use Modules\Cash\Models\Cashbox;
use Modules\Cash\Models\Income;

class IncomeResource extends Resource
{
    protected static ?string $model = Income::class;

    protected static ?string $slug = 'incomes';

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static ?string $label = 'Приход';
    protected static ?string $pluralLabel = 'Приход';

    protected static string | \UnitEnum | null $navigationGroup = 'Касса';
    protected static ?int $navigationSort = 7;
    protected static ?string $navigationLabel = 'Приход';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([

                TextInput::make('amount')
                    ->label('Количество')
                    ->required()
                    ->numeric(),

                Select::make('currency_id')
                    ->label('Валюта')
                    ->relationship('currency', 'name')
                    ->required(),

                DatePicker::make('date')
                    ->label('Дата')
                    ->default(date('Y-m-d'))
                    ->required(),

                Textarea::make('note')
                    ->label('Примечание'),

                Select::make('cashbox_id')
                    ->relationship('cashbox', 'name')
                    ->label('Касса')
                    ->default(Cashbox::min('id'))
                    ->required(),

//                Placeholder::make('created_at')
//                    ->label('Дата создания')
//                    ->content(fn(?Income $record): string => $record?->created_at?->diffForHumans() ?? '-'),
//
//                Placeholder::make('updated_at')
//                    ->label('Дата последнего изменения')
//                    ->content(fn(?Income $record): string => $record?->updated_at?->diffForHumans() ?? '-'),
            ])->columns(3);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([

                TextColumn::make('date')
                    ->label('Дата')
                    ->date(),

                TextColumn::make('amount')
                    ->label('Сумма'),

                TextColumn::make('currency.name')
                    ->label('Валюта')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('note')
                    ->toggleable()
                    ->label('Примечание'),

                TextColumn::make('cashbox.name')
                    ->label('Касса')
                    ->searchable()
                    ->sortable(),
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
            'index' => ListIncomes::route('/'),
            'create' => CreateIncome::route('/create'),
            'edit' => EditIncome::route('/{record}/edit'),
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
        return parent::getGlobalSearchEloquentQuery()->with(['cashbox']);
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['cashbox.name'];
    }

    public static function getGlobalSearchResultDetails(Model $record): array
    {
        $details = [];

        if ($record->cashbox) {
            $details['Cashbox'] = $record->cashbox->name;
        }

        return $details;
    }
}

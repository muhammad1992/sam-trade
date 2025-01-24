<?php

namespace Modules\Cash\Filament\Resources;

use Modules\Cash\Filament\Resources\IncomeResource\Pages;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Placeholder;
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
use Modules\Cash\Models\Income;

class IncomeResource extends Resource
{
    protected static ?string $model = Income::class;

    protected static ?string $slug = 'incomes';

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static ?string $label = 'Приход';
    protected static ?string $pluralLabel = 'Приход';

    protected static ?string $navigationGroup = 'Касса';
    protected static ?int $navigationSort = 7;
    protected static ?string $navigationLabel = 'Приход';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Select::make('cashbox_id')
                    ->relationship('cashbox', 'name')
                    ->label('Касса')
                    ->searchable()
                    ->required(),

                TextInput::make('currency_id')
                    ->label('Валюта')
                    ->required()
                    ->integer(),

                TextInput::make('amount')
                    ->label('Количество')
                    ->required()
                    ->numeric(),

                TextInput::make('note')
                    ->label('Примечание'),

                DatePicker::make('date')
                    ->label('Дата'),

                Placeholder::make('created_at')
                    ->label('Дата создания')
                    ->content(fn(?Income $record): string => $record?->created_at?->diffForHumans() ?? '-'),

                Placeholder::make('updated_at')
                    ->label('Дата последнего изменения')
                    ->content(fn(?Income $record): string => $record?->updated_at?->diffForHumans() ?? '-'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('cashbox.name')
                    ->label('Касса')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('currency_id')
                    ->label('Валюта'),

                TextColumn::make('amount')
                    ->label('Количество'),

                TextColumn::make('note')
                    ->label('Примечание'),

                TextColumn::make('date')
                    ->label('Дата')
                    ->date(),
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
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListIncomes::route('/'),
            'create' => Pages\CreateIncome::route('/create'),
            'edit' => Pages\EditIncome::route('/{record}/edit'),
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

<?php

namespace Modules\Repair\Filament\Resources;

use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables\Actions\BulkActionGroup;
use Filament\Tables\Actions\DeleteAction;
use Filament\Tables\Actions\DeleteBulkAction;
use Filament\Tables\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Modules\Repair\Filament\Resources\AccountNumberResource\Pages;
use Modules\Repair\Models\AccountNumber;

class AccountNumberResource extends Resource
{
    protected static ?string $model = AccountNumber::class;

    protected static ?string $slug = 'account-numbers';

    protected static ?string $label = 'Номер счета';
    protected static ?string $pluralLabel = 'Номера счетов';

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static ?string $navigationGroup = 'Карточка';
    protected static ?int $navigationSort = 4;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Select::make('company_id')
                    ->relationship('company', 'name')
                    ->searchable()
                    ->required(),

                TextInput::make('account_number')
                    ->required(),

                TextInput::make('bank_name')
                    ->required(),

                TextInput::make('mfo')
                    ->required(),

                TextInput::make('oked')
                    ->required(),

                TextInput::make('phone')
                    ->required(),

                TextInput::make('director_tin')
                    ->required(),

                TextInput::make('director_name')
                    ->required(),

                Placeholder::make('created_at')
                    ->label('Created Date')
                    ->content(fn(?AccountNumber $record): string => $record?->created_at?->diffForHumans() ?? '-'),

                Placeholder::make('updated_at')
                    ->label('Last Modified Date')
                    ->content(fn(?AccountNumber $record): string => $record?->updated_at?->diffForHumans() ?? '-'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('company.name')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('account_number'),

                TextColumn::make('bank_name'),

                TextColumn::make('mfo'),

                TextColumn::make('oked'),

                TextColumn::make('phone'),

                TextColumn::make('director_tin'),

                TextColumn::make('director_name'),
            ])
            ->filters([
                //
            ])
            ->actions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAccountNumbers::route('/'),
            'create' => Pages\CreateAccountNumber::route('/create'),
            'edit' => Pages\EditAccountNumber::route('/{record}/edit'),
        ];
    }

    public static function getGlobalSearchEloquentQuery(): Builder
    {
        return parent::getGlobalSearchEloquentQuery()->with(['company']);
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['company.name'];
    }

    public static function getGlobalSearchResultDetails(Model $record): array
    {
        $details = [];

        if ($record->company) {
            $details['Company'] = $record->company->name;
        }

        return $details;
    }
}

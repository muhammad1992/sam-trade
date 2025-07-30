<?php

namespace Modules\Repair\Filament\Resources;

use Filament\Schemas\Schema;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Modules\Repair\Filament\Resources\AccountNumberResource\Pages\ListAccountNumbers;
use Modules\Repair\Filament\Resources\AccountNumberResource\Pages\CreateAccountNumber;
use Modules\Repair\Filament\Resources\AccountNumberResource\Pages\EditAccountNumber;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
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

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static string | \UnitEnum | null $navigationGroup = 'Данные';
    protected static ?int $navigationSort = 12;
    protected static ?string $navigationLabel = 'Типы счетов';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('company_id')
                    ->label('Компания')
                    ->relationship('company', 'name')
                    ->searchable()
                    ->required(),

                TextInput::make('account_number')
                    ->label('Номер счета')
                    ->required(),

                TextInput::make('bank_name')
                    ->label('Название банка')
                    ->required(),

                TextInput::make('mfo')
                    ->label('МФО')
                    ->required(),

                TextInput::make('oked')
                    ->label('ОКЕД')
                    ->required(),

                TextInput::make('phone')
                    ->label('Телефон')
                    ->required(),

                TextInput::make('director_tin')
                    ->label('Директор жесть')
                    ->required(),

                TextInput::make('director_name')
                    ->label('Директор')
                    ->required(),

                Placeholder::make('created_at')
                    ->label('Дата создания')
                    ->content(fn(?AccountNumber $record): string => $record?->created_at?->diffForHumans() ?? '-'),

                Placeholder::make('updated_at')
                    ->label('Дата последнего изменения')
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
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAccountNumbers::route('/'),
            'create' => CreateAccountNumber::route('/create'),
            'edit' => EditAccountNumber::route('/{record}/edit'),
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

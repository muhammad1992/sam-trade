<?php

namespace Modules\Repair\Filament\Resources;

use Filament\Schemas\Schema;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Modules\Repair\Filament\Resources\CompanyResource\Pages\ListCompanies;
use Modules\Repair\Filament\Resources\CompanyResource\Pages\CreateCompany;
use Modules\Repair\Filament\Resources\CompanyResource\Pages\EditCompany;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Modules\Repair\Models\Company;
use Modules\Repair\Filament\Resources\CompanyResource\Pages;

class CompanyResource extends Resource
{
    protected static ?string $model = Company::class;

    protected static ?string $slug = 'companies';

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static ?string $label = 'Компания';
    protected static ?string $pluralLabel = 'Компании';

    protected static string | \UnitEnum | null $navigationGroup = 'Данные';
    protected static ?int $navigationSort = 11;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('tin')
                    ->label('ИНН')
                    ->required(),

                TextInput::make('name')
                    ->label('Имя')
                    ->required(),

                TextInput::make('address')
                    ->label('Адрес')
                    ->required(),

                TextInput::make('status')
                    ->label('Статус')
                    ->required()
                    ->integer(),

                Placeholder::make('created_at')
                    ->label('Дата создания')
                    ->content(fn(?Company $record): string => $record?->created_at?->diffForHumans() ?? '-'),

                Placeholder::make('updated_at')
                    ->label('Дата последнего изменения')
                    ->content(fn(?Company $record): string => $record?->updated_at?->diffForHumans() ?? '-'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('tin')
                    ->label('ИНН'),

                TextColumn::make('name')
                    ->label('Имя')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('address')
                    ->label('Адрес'),

                TextColumn::make('status')
                    ->label('Статус'),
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
            'index' => ListCompanies::route('/'),
            'create' => CreateCompany::route('/create'),
            'edit' => EditCompany::route('/{record}/edit'),
        ];
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['name'];
    }
}

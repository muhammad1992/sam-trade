<?php

namespace Modules\Repair\Filament\Resources;

use Filament\Schemas\Schema;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Modules\Repair\Filament\Resources\ResultOptionResource\Pages\ListResultOptions;
use Modules\Repair\Filament\Resources\ResultOptionResource\Pages\CreateResultOption;
use Modules\Repair\Filament\Resources\ResultOptionResource\Pages\EditResultOption;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Modules\Repair\Filament\Resources\ResultOptionResource\Pages;
use Modules\Repair\Models\ResultOption;

class ResultOptionResource extends Resource
{
    protected static ?string $model = ResultOption::class;

    protected static ?string $label = 'Варианты результатов';
    protected static ?string $pluralLabel = 'Варианты результатов';

    protected static ?string $slug = 'result-options';

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-rectangle-stack';
    protected static string | \UnitEnum | null $navigationGroup = 'Данные';
    protected static ?int $navigationSort = 2;
    protected static ?string $navigationLabel = 'Варианты результатов';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                //name
                TextInput::make('name')
                    ->label('Вариант')
                    ->required()
                    ->autofocus(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                //name
                TextColumn::make('name')
                    ->label('Вариант')
                    ->searchable()
                    ->sortable(),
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
            'index' => ListResultOptions::route('/'),
            'create' => CreateResultOption::route('/create'),
            'edit' => EditResultOption::route('/{record}/edit'),
        ];
    }

    public static function getGloballySearchableAttributes(): array
    {
        return [];
    }
}

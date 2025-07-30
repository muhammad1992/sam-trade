<?php

namespace Modules\Trade\Filament\Resources;

use Filament\Schemas\Schema;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Tables\Columns\TextInputColumn;
use Modules\Trade\Filament\Resources\GoodResource\Pages\ListGoods;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Modules\Trade\Models\Good;
use Modules\Trade\Filament\Resources\GoodResource\Pages;

class GoodResource extends Resource
{
    protected static ?string $model = Good::class;

    protected static ?string $label = 'Товар';
    protected static ?string $pluralLabel = 'Товары';

    protected static ?string $slug = 'goods';

    protected static string | \UnitEnum | null $navigationGroup = 'Данные';

    protected static ?int $navigationSort = 1;
    protected static ?string $navigationLabel = 'Товары';

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-cube';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Название')
                    ->required(),

                TextInput::make('sort_order')
                    ->default(1000)
                    ->label('Порядок сортировки')
                    ->numeric(),

                TextInput::make('cost')
                    ->label('Себестоимость')
                    ->numeric()
                    ->suffix('сум'),

                TextInput::make('price')
                    ->label('Цена')
                    ->numeric()
                    ->suffix('сум'),

                Toggle::make('status')
                    ->label('Актив')
                    ->default(true)
                    ->required(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Название')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('cost')
                    ->label('Себестоимость')
                    ->formatStateUsing(fn ($state) => number_format($state, 0, '.', ' '))
                    ->sortable(),

                TextColumn::make('price')
                    ->label('Цена')
                    ->formatStateUsing(fn ($state) => number_format($state, 0, '.', ' '))
                    ->sortable(),

                ToggleColumn::make('status')
                    ->label('Актив')
                    ->sortable(),

                 TextInputColumn::make('sort_order')
                     ->label('Порядок')
                     ->toggleable()
                     ->toggledHiddenByDefault()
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
            ])
            ->defaultSort('sort_order');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListGoods::route('/'),
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        return static::getModel()::count();
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return static::getModel()::count() > 0 ? 'success' : 'gray';
    }
}

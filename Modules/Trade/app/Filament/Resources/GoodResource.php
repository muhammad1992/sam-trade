<?php

namespace Modules\Trade\Filament\Resources;

use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Tables\Columns\TextInputColumn;
use Filament\Tables\Enums\FiltersLayout;
use Modules\Trade\Filament\Resources\GoodResource\Pages\ListGoods;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\Select;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Modules\Trade\Models\Good;
use Modules\Cash\Models\Currency;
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

                Select::make('currency_id')
                    ->label('Валюта')
                    ->default(Currency::UZS_ID)
                    ->relationship('currency', 'name')
                    ->reactive()
                    ->required(),

                TextInput::make('cost')
                    ->label('Себестоимость')
                    ->numeric()
                    ->suffix(fn (Get $get)  => $get('currency_id') ? Currency::find($get('currency_id'))->name : ''),

                TextInput::make('price')
                    ->label('Цена')
                    ->numeric()
                    ->suffix(fn (Get $get)  => $get('currency_id') ? Currency::find($get('currency_id'))->name : ''),

                TextInput::make('sort_order')
                    ->default(1000)
                    ->label('Порядок сортировки')
                    ->numeric(),

                Toggle::make('status')
                    ->label('Актив')
                    ->default(true)
                    ->inline(false)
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

                TextColumn::make('currency.name')
                    ->label('Валюта')
                    ->sortable(),

                TextColumn::make('cost')
                    ->label('Себестоимость')
                    ->formatStateUsing(fn ($state) => number_format($state, 0, '.', ' '))
                    ->suffix(fn ($record) => $record->currency_id ? " {$record->currency->name}" : '')
                    ->alignRight()
                    ->sortable(),

                TextColumn::make('price')
                    ->label('Цена')
                    ->formatStateUsing(fn ($state) => number_format($state, 0, '.', ' '))
                    ->suffix(fn ($record) => $record->currency_id ? " {$record->currency->name}" : '')
                    ->alignRight()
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
                SelectFilter::make('currency_id')
                    ->label('Валюта')
                    ->relationship('currency', 'name')
                    ->preload()
            ], FiltersLayout::AboveContentCollapsible)
            ->deferFilters(false)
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

<?php

namespace Modules\Trade\Filament\Resources;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables\Actions\BulkActionGroup;
use Filament\Tables\Actions\DeleteAction;
use Filament\Tables\Actions\DeleteBulkAction;
use Filament\Tables\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use IbrahimBougaoua\FilamentSortOrder\Actions\DownStepAction;
use IbrahimBougaoua\FilamentSortOrder\Actions\UpStepAction;
use Modules\Trade\Models\Good;
use Modules\Trade\Filament\Resources\GoodResource\Pages;

class GoodResource extends Resource
{
    protected static ?string $model = Good::class;

    protected static ?string $label = 'Товар';
    protected static ?string $pluralLabel = 'Товары';

    protected static ?string $slug = 'goods';

    protected static ?string $navigationGroup = 'Данные';

    protected static ?int $navigationSort = 1;
    protected static ?string $navigationLabel = 'Товары';

    protected static ?string $navigationIcon = 'heroicon-o-cube';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                TextInput::make('name')
                    ->label('Название')
                    ->required(),

                TextInput::make('sort_order')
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

                // TextColumn::make('sort_order')
                //     ->label('Порядок')
                //     ->sortable(),
            ])
            ->filters([
                //
            ])
            ->actions([
                EditAction::make(),
                DeleteAction::make(),
                DownStepAction::make()->label('Вниз'),
                UpStepAction::make()->label('Вверх'),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('sort_order');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListGoods::route('/'),
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        return static::getModel()::count();
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return static::getModel()::count() > 0 ? 'info' : 'gray';
    }
}

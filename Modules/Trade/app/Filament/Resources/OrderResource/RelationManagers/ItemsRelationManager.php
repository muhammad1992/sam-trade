<?php

namespace Modules\Trade\Filament\Resources\OrderResource\RelationManagers;

use App\Filament\GoodCategoryFields;
use Filament\Forms;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Modules\Trade\Models\Good;
use Modules\Trade\Models\OrderItem;

class ItemsRelationManager extends RelationManager
{
    protected static string $relationship = 'items';

    protected static ?string $recordTitleAttribute = 'item.name';

    protected static ?string $title = 'Товары';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                GoodCategoryFields::select(),

                Forms\Components\Select::make('item_id')
                    ->label('Товар')
                    ->relationship('item', 'name', modifyQueryUsing: fn (Builder $query, Get $get): Builder => GoodCategoryFields::constrainGoods($query, $get))
                    ->required()
                    ->searchable()
                    ->afterStateUpdated(function ($state, callable $set) {
                        if ($state) {
                            $item = Good::find($state);
                            if ($item) {
                                $set('price', $item->price);
                            }
                        } else {
                            $set('price', null);
                        }
                    })
                    ->preload(),

                Forms\Components\TextInput::make('amount')
                    ->label('Количество')
                    ->numeric()
                    ->required()
                    ->minValue(0.01),

                Forms\Components\TextInput::make('price')
                    ->label('Цена')
                    ->numeric()
                    ->required()
                    ->suffix(fn (OrderItem $record) => $record->order->currency_id ? " {$record->order->currency->name}" : '')
                    ->minValue(0),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->filters([GoodCategoryFields::filter()])
            ->columns([
                Tables\Columns\TextColumn::make('item.category.name')
                    ->label('Категория')
                    ->placeholder('—')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('item.name')
                    ->label('Товар')
                    ->searchable(),

                Tables\Columns\TextColumn::make('amount')
                    ->label('Количество')
                    ->alignCenter()
                    ->numeric(),

                Tables\Columns\TextColumn::make('package_breakdown')
                    ->label('В коробках')
                    ->alignCenter()
                    ->state(fn (OrderItem $record): string => $record->item?->units_per_package
                        ? Good::formatPackageBreakdown($record->amount, $record->item->units_per_package)
                        : '—'),

                Tables\Columns\TextColumn::make('price')
                    ->label('Цена')
                    ->alignRight()
                    ->suffix(fn (OrderItem $record) => $record->order->currency_id ? " {$record->order->currency->name}" : '')
                    ->numeric(),

                Tables\Columns\TextColumn::make('total')
                    ->label('Итого')
                    ->alignRight()
                    ->state(fn ($record) => $record->amount * $record->price)
                    ->suffix(fn (OrderItem $record) => $record->order->currency_id ? " {$record->order->currency->name}" : '')
                    ->numeric(),
            ]);
    }
}

<?php

namespace Modules\Repair\Filament\Widgets;

use Filament\Tables\Columns\TextColumn;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Modules\Inventory\Filament\Resources\RepairUsedPartResource;

class Items extends BaseWidget
{
    protected int | string | array $columnSpan = 'full';

    protected static ?int $sort = 2;

    public static function canView(): bool
    {
        return auth()->user()->hasRole('director');
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(RepairUsedPartResource::getEloquentQuery())
            ->defaultPaginationPageOption(5)
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('repair.contract.number')
                    ->label('Ремонт')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('part.name')
                    ->label('Часть')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('amount')
                    ->label('Сумма')
                    ->sortable()
                    ->numeric(),
                TextColumn::make('price')
                    ->label('Цена')
                    ->sortable()
                    ->numeric()
                    ->prefix('$'),
            ]);
    }
}

<?php

namespace Modules\Repair\Filament\Widgets;

use Filament\Tables;
use Filament\Forms;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Modules\Inventory\Filament\Resources\RepairUsedPartResource;
use Modules\Inventory\Models\RepairUsedPart;

class Items extends BaseWidget
{
    protected int | string | array $columnSpan = 'full';

    protected static ?int $sort = 2;

    public function table(Table $table): Table
    {
        return $table
            ->query(RepairUsedPartResource::getEloquentQuery())
            ->defaultPaginationPageOption(5)
            ->defaultSort('created_at', 'desc')
            ->columns([
                Forms\Components\Select::make('repair_id')
                    ->label('Ремонт')
                    ->relationship('repair', 'id')
                    ->required(),
                Forms\Components\Select::make('part_id')
                    ->label('Часть')
                    ->relationship('part', 'name')
                    ->required(),
                Forms\Components\TextInput::make('amount')
                    ->label('Сумма')
                    ->required()
                    ->numeric()
                    ->default(1),
                Forms\Components\TextInput::make('price')
                    ->label('Цена')
                    ->required()
                    ->numeric()
                    ->prefix('$'),
            ])
            ->actions([
                Tables\Actions\Action::make('open')
                    ->url(fn (RepairUsedPart $record): string => RepairUsedPartResource::getUrl('edit', ['record' => $record])),
            ]);
    }
}

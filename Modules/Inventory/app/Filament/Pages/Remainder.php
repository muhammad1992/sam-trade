<?php

namespace Modules\Inventory\Filament\Pages;

use Carbon\Carbon;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Pages\Page;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Filament\Tables;
use Modules\Inventory\Models\OutFlow;
use Filament\Forms;
use Modules\Repair\Models\DevicePart;
use Modules\Repair\Models\DeviceType;

class Remainder extends Page implements HasTable
{
    use InteractsWithTable;
    use InteractsWithTable {
        table as traitTable;
    }
    protected static ?string $navigationIcon = 'heroicon-o-document-text';

    protected static string $view = 'inventory::filament.pages.remainder';

    protected static ?string $title = 'Ostatok';

    protected function getTableQuery(): \Illuminate\Database\Eloquent\Builder
    {
        $query = OutFlow::query();
        return $query;
    }

    protected function getTableColumns(): array
    {
        return [
            TextColumn::make('date')->label('date')->date('d.m.Y'),

            TextColumn::make('warehouse.name')
                ->label('warehouse')
                ->wrap()
                ->searchable()
                ->sortable(),
            TextColumn::make('item.type.name')
                ->label('type')
                ->wrap()
                ->searchable()
                ->sortable(),

            TextColumn::make('item.name')
                ->label('zapchast')
                ->wrap()
                ->searchable()
                ->sortable(),

            TextColumn::make('amount')
                ->label('amount')
                ->wrap()
//                    ->summarize(Sum::make()->label('Jami')->numeric())
                ->sortable(),

            TextColumn::make('note')
                ->label('note')
                ->wrap()
                ->sortable(),

            TextColumn::make('cost')
                ->label('price')
                ->wrap()
                ->sortable(),
        ];
    }
    public function getTableFilters(): array
    {
        return [
            Filter::make('type_item')
                ->form([
                    Select::make('type_id')
                        ->label('type')
                        ->searchable()
                        ->options(DeviceType::all()->pluck('name', 'id'))
                        ->reactive()
                        ->afterStateUpdated(fn($state, callable $set) => $set('item_id', null)),

                    Select::make('item_id')
                        ->label('zapchast')
                        ->searchable()
                        ->optionsLimit(200)
                        ->options(function (Forms\Get $get) {
                            $typeId = $get('type_id');
                            if ($typeId) {
                                return DevicePart::where('type_id', $typeId)->pluck('name', 'id');
                            }
                            return [];
                        })
                ])->columns(2)
                ->query(function ($query, $data) {
                    if ($data['type_id']) {
                        $query->whereHas('item', function ($q) use ($data) {
                            $q->where('type_id', $data['type_id']);
                        });
                    }
                    if ($data['type_id'] && $data['item_id']) {
                        $query->where('item_id', $data['item_id']);
                    }
                }),
//                Filter::make('date')
//                    ->form([
//                        DatePicker::make('date')
//                            ->default(Carbon::today())
//                            ->locale('uz'),
//                    ])->query(function ($query, array $data) {
//                        return $query->where('date', $data);
//                    })->columns(2)
        ];
    }
    public function table(Table $table): Table
    {
        return $this->traitTable($table)->filters($this->getTableFilters(), Tables\Enums\FiltersLayout::AboveContent)->filtersFormColumns(2);
    }
}

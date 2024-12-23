<?php

namespace Modules\Cash\Filament\Pages\Kassa;

use Filament\Pages\Page;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Modules\Inventory\Models\Warehouse;

class Rasxod extends Page implements HasTable
{
    use InteractsWithTable;
    use InteractsWithTable {
        table as traitTable;
    }

    protected static ?string $navigationIcon = 'heroicon-o-document-text';

    protected static string $view = 'cash::filament.pages.rasxod';

    protected static ?string $navigationLabel = 'Rasxod';

    protected static ?string $navigationGroup = 'Kassa';
    protected static bool $shouldRegisterNavigation = false;
    protected function getTableQuery(): Builder
    {
        return Warehouse::query();
    }

    protected function getTableColumns(): array
    {
        return [
            TextColumn::make('name')
                ->searchable()
                ->sortable()
        ];
    }

    public function getTableFilters(): array
    {
        return [
            //
        ];
    }

    public function table(Table $table): Table
    {
        return $this->traitTable($table)->filters($this->getTableFilters(), FiltersLayout::AboveContent);
    }
}

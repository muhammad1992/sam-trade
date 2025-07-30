<?php

namespace Modules\Repair\Filament\Pages;

use Filament\Schemas\Schema;
use Filament\Schemas\Components\Section;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Pages\Dashboard as BaseDashboard;

class Dashboard extends BaseDashboard
{
    use BaseDashboard\Concerns\HasFiltersForm;

    public function filtersForm(Schema $schema): Schema
    {
        return $schema
            ->components($this->schema());
    }

    public function schema(): array
    {
        if (auth()->user()->hasRole('director')) {
            return [
                Section::make()
                    ->schema([
                        Select::make('month')
                            ->label('Месяц')
                            ->searchable()
                            ->options([
                                1 => 'январь',
                                2 => 'февраль',
                                3 => 'Март',
                                4 => 'апрель',
                                5 => 'май',
                                6 => 'июнь',
                                7 => 'Июль',
                                8 => 'Август',
                                9 => 'Сентябрь',
                                10 => 'Октябрь',
                                11 => 'ноябрь',
                                12 => 'декабрь',
                            ]),
                        DatePicker::make('date')
                            ->native(false)
                            ->label('Дата')
                            ->maxDate(now()),
                    ])
                    ->columns(2),
            ];
        } else {
            return [];
        }
    }
}

<?php

namespace Modules\Cash\Filament\Pages;

use Filament\Actions;
use Filament\Pages\Page;
use Filament\Support\Enums\ActionSize;

class Cash extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-document-text';

    protected static string $view = 'cash::filament.pages.cash';

//    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $slug = 'cash-vue';

    protected static ?string $title = 'Касса';

    protected static ?string $navigationGroup = 'Касса';

//    protected ?string $heading = '';

    protected function getHeaderActions(): array
    {
        return [
            Actions\SelectAction::make('cashbox_id')
                ->options([
                    '1' => 'Barcha kassa bo\'yicha',
                    '2' => 'Naqd',
                    '3' => 'Karta',
                    '4' => 'Bank',
                ])
                ->size(ActionSize::ExtraLarge)
                ->label('Выберите кассу')
            // Action::make('create'),
        ];
    }
}

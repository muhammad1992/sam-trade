<?php

namespace Modules\Cash\Filament\Pages;

use Filament\Actions;
use Filament\Pages\Page;
use Filament\Support\Enums\ActionSize;
use Modules\Cash\Models\Cashbox;

class Cash extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-document-text';

    protected static string $view = 'cash::filament.pages.cash';

//    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $slug = 'cash-vue';

    protected static ?string $title = 'Касса';

    protected static ?string $navigationGroup = 'Касса';
    protected static ?int $navigationSort = 1;

    public $cashbox_id = -1;

    public static function shouldRegisterNavigation(): bool
    {
        return auth()->user()->hasRole('director');
    }

//    protected ?string $heading = '';

    protected function getHeaderActions(): array
    {
        return [
            Actions\SelectAction::make('cashbox_id')
                ->options(function () {
                    $options =  Cashbox::all()->pluck('name', 'id');

                    $options->prepend('Barcha kassa bo\'yicha', -1);

                    return $options->toArray();
                })
                ->size(ActionSize::ExtraLarge)
                ->label('Выберите кассу'),
        ];
    }
}

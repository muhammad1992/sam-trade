<?php

namespace Modules\Cash\Filament\Pages;

use Filament\Actions\SelectAction;
use Filament\Support\Enums\Size;
use Filament\Actions;
use Filament\Pages\Page;
use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use Illuminate\Support\Facades\Blade;
use Modules\Cash\Models\Cashbox;

class Cash extends Page
{
    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-document-text';

    protected string $view = 'cash::filament.pages.cash';

//    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $slug = 'cash-vue';

    protected static ?string $title = 'Касса';

    protected static string | \UnitEnum | null $navigationGroup = 'Касса';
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
            SelectAction::make('cashbox_id')
                ->options(function () {
                    $options =  Cashbox::all()->pluck('name', 'id');

                    $options->prepend('Выбрать: Всех', -1);

                    return $options->toArray();
                })
                ->size(Size::ExtraLarge)
                ->label('Выберите кассу'),
        ];
    }

    public function mount()
    {
        FilamentView::registerRenderHook(
            name: PanelsRenderHook::HEAD_START,
            hook: fn() => Blade::render('@mingles'),
        );
    }
}

<?php

namespace Modules\Cash\Filament\Pages;

use Filament\Pages\Page;
use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use Illuminate\Support\Facades\Blade;
use Modules\Cash\Models\Cashbox;

class Cash extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-document-text';

    protected string $view = 'cash::filament.pages.cash';

    //    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $slug = 'cash-vue';

    protected static ?string $title = 'Касса';

    protected static string|\UnitEnum|null $navigationGroup = 'Касса';

    protected static ?int $navigationSort = 1;

    public $cashbox_id = -1;

    public int $cashbox_category_id = -1;

    public static function shouldRegisterNavigation(): bool
    {
        return auth()->user()->hasRole('director');
    }

    protected ?string $heading = '';

    public function updatedCashboxCategoryId(): void
    {
        if ($this->cashbox_category_id > 0 && ! Cashbox::query()
            ->active()
            ->whereKey($this->cashbox_id)
            ->where('category_id', $this->cashbox_category_id)
            ->exists()) {
            $this->cashbox_id = -1;
        }
    }

    public function mount(): void
    {
        FilamentView::registerRenderHook(
            name: PanelsRenderHook::HEAD_START,
            hook: fn () => Blade::render('@mingles'),
        );
    }
}

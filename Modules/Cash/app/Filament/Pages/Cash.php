<?php

namespace Modules\Cash\Filament\Pages;

use Filament\Actions\SelectAction;
use Filament\Pages\Page;
use Filament\Support\Enums\Size;
use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Blade;
use Modules\Cash\Models\Cashbox;
use Modules\Cash\Models\CashboxCategory;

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

    //    protected ?string $heading = '';

    protected function getHeaderActions(): array
    {
        return [
            SelectAction::make('cashbox_category_id')
                ->options(fn (): array => CashboxCategory::query()
                    ->orderBy('name')
                    ->pluck('name', 'id')
                    ->prepend('Все категории', -1)
                    ->toArray())
                ->size(Size::ExtraLarge)
                ->label('Выберите категорию касс'),
            SelectAction::make('cashbox_id')
                ->options(function (): array {
                    $options = Cashbox::query()
                        ->active()
                        ->when($this->cashbox_category_id > 0, fn (Builder $query): Builder => $query->where('category_id', $this->cashbox_category_id))
                        ->pluck('name', 'id');

                    $options->prepend('Выбрать: Всех', -1);

                    return $options->toArray();
                })
                ->size(Size::ExtraLarge)
                ->label('Выберите кассу'),
        ];
    }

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

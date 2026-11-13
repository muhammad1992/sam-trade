<?php

namespace Modules\Trade\Filament\Pages;

use Filament\Pages\Page;
use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Modules\Trade\Models\DebtLedger;

class Reconciliation extends Page
{
    protected static ?string $title = 'Акт сверки';

    protected static ?string $slug = 'reconciliation';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-document-text';

    protected static string|\UnitEnum|null $navigationGroup = 'Финансы';

    protected static ?int $navigationSort = 4;

    protected ?string $heading = '';

    protected string $view = 'trade::filament.pages.reconciliation';

    public static function canAccess(): bool
    {
        return Gate::allows('viewAny', DebtLedger::class);
    }

    public function mount(): void
    {
        Gate::authorize('viewAny', DebtLedger::class);

        FilamentView::registerRenderHook(
            name: PanelsRenderHook::HEAD_START,
            hook: fn (): string => Blade::render('@mingles'),
        );
    }
}

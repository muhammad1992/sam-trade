<?php

namespace Modules\Inventory\Filament\Resources\WarehouseBalanceResource\Pages;

use App\Filament\Concerns\RendersMingleApp;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Modules\Inventory\Actions\CalculateWarehouseBalanceFromDate;
use Modules\Inventory\Filament\Resources\WarehouseBalanceResource;

class ListWarehouseBalances extends Page
{
    use RendersMingleApp;

    protected static string $resource = WarehouseBalanceResource::class;

    protected static ?string $title = 'Остаток';

    protected ?string $heading = '';

    protected string $view = 'inventory::filament.pages.warehouse-balances';

    public function mount(): void
    {
        $this->bootMingleApp();
    }

    public function recalculateAction(): Action
    {
        return Action::make('recalculate')
            ->label('Пересчитать остатки')
            ->icon(Heroicon::ArrowPath)
            ->color('primary')
            ->requiresConfirmation()
            ->modalHeading('Пересчитать остатки')
            ->modalDescription('Остатки всех складов будут заново рассчитаны по приходам, расходам и перевозкам.')
            ->modalSubmitActionLabel('Пересчитать')
            ->action(function (): void {
                CalculateWarehouseBalanceFromDate::run();

                Notification::make()->success()->title('Остатки пересчитаны')->send();
                $this->notifyRecordsChanged();
            });
    }
}

<?php

namespace Modules\Trade\Filament\Resources\OrderResource\Pages;

use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Modules\Inventory\Filament\Concerns\RendersInventoryApp;
use Modules\Trade\Enums\OrderStatusesEnum;
use Modules\Trade\Filament\Resources\OrderResource\OrderResource;
use Modules\Trade\Models\Order;

class ListOrders extends Page
{
    use RendersInventoryApp;

    protected static string $resource = OrderResource::class;

    protected static ?string $title = 'Продажи';

    protected ?string $heading = '';

    protected string $view = 'trade::filament.pages.orders';

    public ?int $initialStatus = null;

    public function mount(): void
    {
        $this->bootInventoryApp();

        $this->initialStatus = static::statusForTabKey(request()->query('tab'))?->value;
    }

    /**
     * @return array<int, string>
     */
    public function getBreadcrumbs(): array
    {
        return ['Торговля', $this->getTitle()];
    }

    public static function getTabKeyForStatus(?OrderStatusesEnum $status): ?string
    {
        return match ($status) {
            OrderStatusesEnum::NEW => 'new',
            OrderStatusesEnum::PROCESSING => 'processing',
            OrderStatusesEnum::COMPLETED => 'completed',
            default => null,
        };
    }

    public static function statusForTabKey(mixed $tab): ?OrderStatusesEnum
    {
        return match ($tab) {
            'new' => OrderStatusesEnum::NEW,
            'processing' => OrderStatusesEnum::PROCESSING,
            'completed' => OrderStatusesEnum::COMPLETED,
            default => null,
        };
    }

    public function deleteAction(): DeleteAction
    {
        return DeleteAction::make()
            ->record(fn (array $arguments): ?Order => Order::query()->find($arguments['record'] ?? null))
            ->hidden(fn (?Order $record): bool => $record === null)
            ->after(fn () => $this->notifyInventoryChanged());
    }

    public function deleteSelectedAction(): Action
    {
        return Action::make('deleteSelected')
            ->label('Удалить выбранные')
            ->icon(Heroicon::OutlinedTrash)
            ->color('danger')
            ->authorize(fn (): bool => auth()->user()->can('Delete:Order'))
            ->requiresConfirmation()
            ->modalHeading('Удалить выбранные продажи')
            ->modalDescription('Выбранные продажи будут удалены вместе с их платежами, долги клиентов пересчитаны.')
            ->modalSubmitActionLabel('Удалить')
            ->action(function (array $arguments): void {
                $orders = Order::query()->whereKey(static::argumentIds($arguments))->orderBy('id')->get();

                foreach ($orders as $order) {
                    Gate::authorize('delete', $order);
                }

                DB::transaction(fn () => $orders->each->delete());

                Notification::make()->success()->title('Удалено продаж: '.$orders->count())->send();
                $this->notifyInventoryChanged();
            });
    }

    public function receiptAction(): Action
    {
        return Action::make('receipt')
            ->record(fn (array $arguments): ?Order => Order::query()->with(['customer', 'items.item'])->find($arguments['record'] ?? null))
            ->hidden(fn (?Order $record): bool => $record === null)
            ->modalHeading('Квитанция (QZ Tray)')
            ->modalContent(fn (Order $record) => view('filament.pages.actions.print-order-receipt', ['order' => $record]))
            ->modalSubmitAction(false)
            ->modalCancelAction(false)
            ->closeModalByClickingAway()
            ->closeModalByEscaping();
    }
}

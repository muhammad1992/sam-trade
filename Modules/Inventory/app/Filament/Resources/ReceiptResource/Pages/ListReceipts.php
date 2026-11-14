<?php

namespace Modules\Inventory\Filament\Resources\ReceiptResource\Pages;

use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Modules\Inventory\Actions\MergeReceipts;
use Modules\Inventory\Filament\Concerns\RendersInventoryApp;
use Modules\Inventory\Filament\Resources\ReceiptResource;
use Modules\Inventory\Models\Receipt;

class ListReceipts extends Page
{
    use RendersInventoryApp;

    protected static string $resource = ReceiptResource::class;

    protected static ?string $title = 'Приход';

    protected ?string $heading = '';

    protected string $view = 'inventory::filament.pages.receipts';

    public ?int $itemId = null;

    public ?int $warehouseId = null;

    public function mount(): void
    {
        $this->bootInventoryApp();

        $this->itemId = static::queryInteger('item');
        $this->warehouseId = static::queryInteger('warehouse');
    }

    public function createAction(): CreateAction
    {
        return CreateAction::make()
            ->label('Создать приход')
            ->schema(fn (Schema $schema): Schema => ReceiptResource::form($schema))
            ->after(fn () => $this->notifyInventoryChanged());
    }

    public function deleteAction(): DeleteAction
    {
        return DeleteAction::make()
            ->record(fn (array $arguments): ?Receipt => Receipt::query()->find($arguments['record'] ?? null))
            ->hidden(fn (?Receipt $record): bool => $record === null)
            ->after(fn () => $this->notifyInventoryChanged());
    }

    public function mergeAction(): Action
    {
        return Action::make('merge')
            ->label('Объединить')
            ->icon('heroicon-o-squares-plus')
            ->color('warning')
            ->authorize(fn (): bool => auth()->user()->can('Update:Receipt') && auth()->user()->can('Delete:Receipt'))
            ->requiresConfirmation()
            ->modalHeading('Объединить приходы')
            ->modalDescription('Выберите минимум два прихода одного товара с одинаковыми складом, датой и ценой. Количество, примечания и заводские номера будут объединены в первый приход.')
            ->modalSubmitActionLabel('Объединить')
            ->action(function (array $arguments, Action $action): void {
                try {
                    MergeReceipts::run(Receipt::query()->whereKey(static::argumentIds($arguments))->get());
                } catch (ValidationException $exception) {
                    Notification::make()->danger()->title($exception->getMessage())->send();
                    $action->halt();
                }

                Notification::make()->success()->title('Приходы объединены')->send();
                $this->notifyInventoryChanged();
            });
    }

    public function deleteSelectedAction(): Action
    {
        return Action::make('deleteSelected')
            ->label('Удалить выбранные')
            ->icon(Heroicon::OutlinedTrash)
            ->color('danger')
            ->authorize(fn (): bool => auth()->user()->can('Delete:Receipt'))
            ->requiresConfirmation()
            ->modalHeading('Удалить выбранные приходы')
            ->modalDescription('Выбранные приходы будут удалены, остатки пересчитаны.')
            ->modalSubmitActionLabel('Удалить')
            ->action(function (array $arguments, Action $action): void {
                $receipts = Receipt::query()->whereKey(static::argumentIds($arguments))->orderBy('id')->get();

                foreach ($receipts as $receipt) {
                    Gate::authorize('delete', $receipt);
                }

                try {
                    (new Receipt)->getConnection()->transaction(fn () => $receipts->each->delete());
                } catch (ValidationException $exception) {
                    Notification::make()->danger()->title($exception->getMessage())->send();
                    $action->halt();
                }

                Notification::make()->success()->title('Удалено приходов: '.$receipts->count())->send();
                $this->notifyInventoryChanged();
            });
    }
}

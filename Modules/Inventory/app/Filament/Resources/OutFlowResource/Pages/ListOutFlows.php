<?php

namespace Modules\Inventory\Filament\Resources\OutFlowResource\Pages;

use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;
use Modules\Inventory\Filament\Concerns\RendersInventoryApp;
use Modules\Inventory\Filament\Resources\OutFlowResource;
use Modules\Inventory\Models\OutFlow;

class ListOutFlows extends Page
{
    use RendersInventoryApp;

    protected static string $resource = OutFlowResource::class;

    protected static ?string $title = 'Расход';

    protected ?string $heading = '';

    protected string $view = 'inventory::filament.pages.outflows';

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
            ->label('Создать расход')
            ->modelLabel('Списание')
            ->schema(fn (Schema $schema): Schema => OutFlowResource::form($schema))
            ->after(fn () => $this->notifyInventoryChanged());
    }

    public function editAction(): EditAction
    {
        return EditAction::make()
            ->modelLabel('Списание')
            ->record(fn (array $arguments): ?OutFlow => OutFlow::query()->find($arguments['record'] ?? null))
            ->hidden(fn (?OutFlow $record): bool => $record === null)
            ->schema(fn (Schema $schema): Schema => OutFlowResource::form($schema))
            ->after(fn () => $this->notifyInventoryChanged());
    }

    public function deleteAction(): DeleteAction
    {
        return DeleteAction::make()
            ->modelLabel('Списание')
            ->record(fn (array $arguments): ?OutFlow => OutFlow::query()->find($arguments['record'] ?? null))
            ->hidden(fn (?OutFlow $record): bool => $record === null)
            ->after(fn () => $this->notifyInventoryChanged());
    }

    public function deleteSelectedAction(): Action
    {
        return Action::make('deleteSelected')
            ->label('Удалить выбранные')
            ->icon(Heroicon::OutlinedTrash)
            ->color('danger')
            ->authorize(fn (): bool => auth()->user()->can('Delete:OutFlow'))
            ->requiresConfirmation()
            ->modalHeading('Удалить выбранные списания')
            ->modalDescription('Выбранные списания будут удалены, остатки пересчитаны. Продажи удаляются только из заказа.')
            ->modalSubmitActionLabel('Удалить')
            ->action(function (array $arguments): void {
                $outflows = OutFlow::query()->whereKey(static::argumentIds($arguments))->orderBy('id')->get();

                foreach ($outflows as $outflow) {
                    Gate::authorize('delete', $outflow);
                }

                (new OutFlow)->getConnection()->transaction(fn () => $outflows->each->delete());

                Notification::make()->success()->title('Удалено списаний: '.$outflows->count())->send();
                $this->notifyInventoryChanged();
            });
    }
}

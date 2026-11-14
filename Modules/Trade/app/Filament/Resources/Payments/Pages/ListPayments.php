<?php

namespace Modules\Trade\Filament\Resources\Payments\Pages;

use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Modules\Inventory\Filament\Concerns\RendersInventoryApp;
use Modules\Trade\Filament\Resources\Payments\PaymentResource;
use Modules\Trade\Models\OrderPayment;

class ListPayments extends Page
{
    use RendersInventoryApp;

    protected static string $resource = PaymentResource::class;

    protected static ?string $title = 'Платежи';

    protected ?string $heading = '';

    protected string $view = 'trade::filament.pages.payments';

    public function mount(): void
    {
        $this->bootInventoryApp();
    }

    /**
     * @return array<int, string>
     */
    public function getBreadcrumbs(): array
    {
        return ['Финансы', $this->getTitle()];
    }

    public function deleteAction(): DeleteAction
    {
        return DeleteAction::make()
            ->record(fn (array $arguments): ?OrderPayment => OrderPayment::query()->find($arguments['record'] ?? null))
            ->hidden(fn (?OrderPayment $record): bool => $record === null)
            ->after(fn () => $this->notifyInventoryChanged());
    }

    public function deleteSelectedAction(): Action
    {
        return Action::make('deleteSelected')
            ->label('Удалить выбранные')
            ->icon(Heroicon::OutlinedTrash)
            ->color('danger')
            ->authorize(fn (): bool => auth()->user()->can('Delete:OrderPayment'))
            ->requiresConfirmation()
            ->modalHeading('Удалить выбранные платежи')
            ->modalDescription('Выбранные платежи будут удалены, долги клиентов и кассы пересчитаны.')
            ->modalSubmitActionLabel('Удалить')
            ->action(function (array $arguments): void {
                $payments = OrderPayment::query()->whereKey(static::argumentIds($arguments))->orderBy('id')->get();

                foreach ($payments as $payment) {
                    Gate::authorize('delete', $payment);
                }

                DB::transaction(fn () => $payments->each->delete());

                Notification::make()->success()->title('Удалено платежей: '.$payments->count())->send();
                $this->notifyInventoryChanged();
            });
    }
}

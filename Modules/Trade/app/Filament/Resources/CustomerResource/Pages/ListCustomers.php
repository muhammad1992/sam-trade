<?php

namespace Modules\Trade\Filament\Resources\CustomerResource\Pages;

use App\Filament\Concerns\RendersMingleApp;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Gate;
use Modules\Trade\Filament\Resources\CustomerResource\CustomerResource;
use Modules\Trade\Models\Customer;

class ListCustomers extends Page
{
    use RendersMingleApp;

    protected static string $resource = CustomerResource::class;

    protected static ?string $title = 'Клиенты';

    protected ?string $heading = '';

    protected string $view = 'trade::filament.pages.customers';

    public function mount(): void
    {
        $this->bootMingleApp();
    }

    public function deleteAction(): DeleteAction
    {
        return DeleteAction::make()
            ->record(fn (array $arguments): ?Customer => Customer::query()->find($arguments['record'] ?? null))
            ->hidden(fn (?Customer $record): bool => $record === null)
            ->modalHeading(fn (Customer $record): string => 'Удалить клиента «'.$record->name.'»')
            ->using(fn (Customer $record): bool => static::deleteCustomer($record))
            ->failureNotificationTitle('У клиента есть продажи, поэтому его нельзя удалить')
            ->after(fn () => $this->notifyRecordsChanged());
    }

    public function deleteSelectedAction(): Action
    {
        return Action::make('deleteSelected')
            ->label('Удалить выбранные')
            ->icon(Heroicon::OutlinedTrash)
            ->color('danger')
            ->authorize(fn (): bool => auth()->user()->can('Delete:Customer'))
            ->requiresConfirmation()
            ->modalHeading('Удалить выбранных клиентов')
            ->modalDescription('Клиенты, у которых есть продажи, удалены не будут.')
            ->modalSubmitActionLabel('Удалить')
            ->action(function (array $arguments): void {
                $customers = Customer::query()->whereKey(static::argumentIds($arguments))->orderBy('id')->get();

                foreach ($customers as $customer) {
                    Gate::authorize('delete', $customer);
                }

                $deleted = $customers->filter(fn (Customer $customer): bool => static::deleteCustomer($customer))->count();
                $kept = $customers->count() - $deleted;

                Notification::make()
                    ->title('Удалено клиентов: '.$deleted)
                    ->body($kept > 0 ? "Не удалено (есть продажи): {$kept}" : null)
                    ->status($kept > 0 ? 'warning' : 'success')
                    ->send();

                $this->notifyRecordsChanged();
            });
    }

    /**
     * Orders keep their customer (the foreign key restricts deleting), so such a customer stays.
     */
    private static function deleteCustomer(Customer $customer): bool
    {
        try {
            return $customer->getConnection()->transaction(fn (): bool => (bool) $customer->delete());
        } catch (QueryException) {
            return false;
        }
    }
}

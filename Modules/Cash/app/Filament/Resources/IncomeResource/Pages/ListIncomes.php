<?php

namespace Modules\Cash\Filament\Resources\IncomeResource\Pages;

use App\Filament\Concerns\RendersMingleApp;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;
use Modules\Cash\Filament\Resources\IncomeResource;
use Modules\Cash\Models\Income;

class ListIncomes extends Page
{
    use RendersMingleApp;

    protected static string $resource = IncomeResource::class;

    protected static ?string $title = 'Приход';

    protected ?string $heading = '';

    protected string $view = 'cash::filament.pages.incomes';

    public function mount(): void
    {
        $this->bootMingleApp();
    }

    public function createAction(): CreateAction
    {
        return CreateAction::make()
            ->modal()
            ->label('Создать приход')
            ->schema(fn (Schema $schema): Schema => IncomeResource::form($schema))
            ->after(fn () => $this->notifyRecordsChanged());
    }

    public function editAction(): EditAction
    {
        return EditAction::make()
            ->modal()
            ->record(fn (array $arguments): ?Income => Income::query()->find($arguments['record'] ?? null))
            ->hidden(fn (?Income $record): bool => $record === null)
            ->schema(fn (Schema $schema): Schema => IncomeResource::form($schema))
            ->after(fn () => $this->notifyRecordsChanged());
    }

    public function deleteAction(): DeleteAction
    {
        return DeleteAction::make()
            ->record(fn (array $arguments): ?Income => Income::query()->find($arguments['record'] ?? null))
            ->hidden(fn (?Income $record): bool => $record === null)
            ->after(fn () => $this->notifyRecordsChanged());
    }

    public function restoreAction(): RestoreAction
    {
        return RestoreAction::make()
            ->record(fn (array $arguments): ?Income => Income::onlyTrashed()->find($arguments['record'] ?? null))
            ->hidden(fn (?Income $record): bool => $record === null)
            ->after(fn () => $this->notifyRecordsChanged());
    }

    public function forceDeleteAction(): ForceDeleteAction
    {
        return ForceDeleteAction::make()
            ->record(fn (array $arguments): ?Income => Income::onlyTrashed()->find($arguments['record'] ?? null))
            ->hidden(fn (?Income $record): bool => $record === null)
            ->after(fn () => $this->notifyRecordsChanged());
    }

    public function deleteSelectedAction(): Action
    {
        return Action::make('deleteSelected')
            ->label('Удалить выбранные')
            ->icon(Heroicon::OutlinedTrash)
            ->color('danger')
            ->authorize(fn (): bool => auth()->user()->can('Delete:Income'))
            ->requiresConfirmation()
            ->modalHeading('Удалить выбранные приходы')
            ->modalDescription('Выбранные приходы попадут в корзину, остатки касс будут пересчитаны. Оплаты, переводы и обмены удаляются в своих разделах.')
            ->modalSubmitActionLabel('Удалить')
            ->action(function (array $arguments): void {
                $incomes = Income::query()->whereKey(static::argumentIds($arguments))->orderBy('id')->get();

                foreach ($incomes as $income) {
                    Gate::authorize('delete', $income);
                }

                (new Income)->getConnection()->transaction(fn () => $incomes->each->delete());

                Notification::make()->success()->title('Удалено приходов: '.$incomes->count())->send();
                $this->notifyRecordsChanged();
            });
    }
}

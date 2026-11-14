<?php

namespace Modules\Trade\Filament\Resources\GoodResource\Pages;

use App\Filament\Concerns\RendersMingleApp;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Gate;
use Modules\Trade\Filament\Resources\GoodResource\GoodResource;
use Modules\Trade\Models\Good;

class ListGoods extends Page
{
    use RendersMingleApp;

    protected static string $resource = GoodResource::class;

    protected static ?string $title = 'Товары';

    protected ?string $heading = '';

    protected string $view = 'trade::filament.pages.goods';

    public function mount(): void
    {
        $this->bootMingleApp();
    }

    public function createAction(): CreateAction
    {
        return CreateAction::make()
            ->label('Создать товар')
            ->modalHeading('Создать товар')
            ->modalSubmitActionLabel('Создать')
            ->createAnother(false)
            ->schema(fn (Schema $schema): Schema => GoodResource::form($schema))
            ->after(fn () => $this->notifyRecordsChanged());
    }

    public function editAction(): EditAction
    {
        return EditAction::make()
            ->modalHeading('Редактировать товар')
            ->modalSubmitActionLabel('Сохранить')
            ->record(fn (array $arguments): ?Good => Good::query()->find($arguments['record'] ?? null))
            ->hidden(fn (?Good $record): bool => $record === null)
            ->schema(fn (Schema $schema): Schema => GoodResource::form($schema))
            ->after(fn () => $this->notifyRecordsChanged());
    }

    public function deleteAction(): DeleteAction
    {
        return DeleteAction::make()
            ->record(fn (array $arguments): ?Good => Good::query()->find($arguments['record'] ?? null))
            ->hidden(fn (?Good $record): bool => $record === null)
            ->using(fn (Good $record): bool => static::deleteGood($record))
            ->failureNotificationTitle('Товар используется в документах или устройствах и не может быть удалён')
            ->after(fn () => $this->notifyRecordsChanged());
    }

    public function deleteSelectedAction(): Action
    {
        return Action::make('deleteSelected')
            ->label('Удалить выбранные')
            ->icon(Heroicon::OutlinedTrash)
            ->color('danger')
            ->authorize(fn (): bool => auth()->user()->can('Delete:Good'))
            ->requiresConfirmation()
            ->modalHeading('Удалить выбранные товары')
            ->modalDescription('Товары, которые уже используются в документах или устройствах, удалены не будут.')
            ->modalSubmitActionLabel('Удалить')
            ->action(function (array $arguments): void {
                $goods = Good::query()->whereKey(static::argumentIds($arguments))->orderBy('id')->get();

                foreach ($goods as $good) {
                    Gate::authorize('delete', $good);
                }

                $deleted = $goods->filter(fn (Good $good): bool => static::deleteGood($good))->count();
                $kept = $goods->count() - $deleted;

                Notification::make()
                    ->title('Удалено товаров: '.$deleted)
                    ->body($kept > 0 ? "Не удалено (используются): {$kept}" : null)
                    ->status($kept > 0 ? 'warning' : 'success')
                    ->send();

                $this->notifyRecordsChanged();
            });
    }

    private static function deleteGood(Good $good): bool
    {
        try {
            return $good->getConnection()->transaction(fn (): bool => (bool) $good->delete());
        } catch (QueryException) {
            return false;
        }
    }
}

<?php

namespace Modules\Trade\Filament\Resources\ModuleReplacementResource\Pages;

use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Modules\Trade\Exceptions\ModuleReplacementConflictException;
use Modules\Trade\Filament\Resources\ModuleReplacementResource\ModuleReplacementResource;
use Modules\Trade\Models\ModuleReplacement;

class ViewModuleReplacement extends ViewRecord
{
    protected static string $resource = ModuleReplacementResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->action(function (DeleteAction $action, ModuleReplacement $record): void {
                    try {
                        if (! $record->delete()) {
                            $action->failure();

                            return;
                        }

                        $action->success();
                    } catch (ModuleReplacementConflictException $exception) {
                        Notification::make()
                            ->title($exception->getMessage())
                            ->danger()
                            ->send();

                        $action->halt();
                    }
                }),
        ];
    }
}

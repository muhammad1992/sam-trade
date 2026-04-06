<?php

namespace Modules\Trade\Filament\Resources\DeviceResource\Pages;

use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Maatwebsite\Excel\Facades\Excel;
use Modules\Trade\Export\DeviceExport;
use Modules\Trade\Filament\Resources\DeviceResource\DeviceResource;

class ListDevices extends ListRecords
{
    protected static string $resource = DeviceResource::class;

    protected static ?string $title = 'Устройства';

    protected function getHeaderActions(): array
    {
        return [
            Action::make('export')
                ->label('Экспорт в Excel')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('success')
                ->action(function () {
                    try {
                        return Excel::download(new DeviceExport, 'devices_'.now()->format('Y-m-d_H-i').'.xlsx');
                    } catch (\Exception $e) {
                        Notification::make()
                            ->title('Ошибка при экспорте')
                            ->body($e->getMessage())
                            ->danger()
                            ->send();
                    }
                }),
        ];
    }
}

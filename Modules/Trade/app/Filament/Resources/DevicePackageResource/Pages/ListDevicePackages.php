<?php

namespace Modules\Trade\Filament\Resources\DevicePackageResource\Pages;

use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Maatwebsite\Excel\Facades\Excel;
use Modules\Trade\Export\DevicePackageExport;
use Modules\Trade\Filament\Resources\DevicePackageResource\DevicePackageResource;
use Modules\Trade\Filament\Resources\DeviceResource\DeviceResource;

class ListDevicePackages extends ListRecords
{
    protected static string $resource = DevicePackageResource::class;

    protected static ?string $title = 'Коробки';

    public function getBreadcrumbs(): array
    {
        return [
            DeviceResource::getUrl('index') => 'Устройства',
            DevicePackageResource::getUrl('index') => 'Коробки',
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('export')
                ->label('Экспорт в Excel')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('success')
                ->action(function () {
                    try {
                        return Excel::download(new DevicePackageExport, 'device_packages_'.now()->format('Y-m-d_H-i').'.xlsx');
                    } catch (\Exception $e) {
                        Notification::make()
                            ->title('Ошибка при экспорте')
                            ->body($e->getMessage())
                            ->danger()
                            ->send();
                    }
                }),
            CreateAction::make(),
        ];
    }
}

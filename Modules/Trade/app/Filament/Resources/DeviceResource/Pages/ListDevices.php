<?php

namespace Modules\Trade\Filament\Resources\DeviceResource\Pages;

use Exception;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Enums\Size;
use Maatwebsite\Excel\Facades\Excel;
use Modules\Trade\Export\DeviceExport;
use Modules\Trade\Filament\Resources\DevicePackageResource\DevicePackageResource;
use Modules\Trade\Filament\Resources\DeviceResource\DeviceResource;
use Modules\Trade\Import\DevicePackageImport;

class ListDevices extends ListRecords
{
    protected static string $resource = DeviceResource::class;

    protected static ?string $title = 'Устройства';

    protected function getHeaderActions(): array
    {
        return [
            Action::make('packages')
                ->label('Коробки')
                ->icon('heroicon-o-archive-box')
                ->color('info')
                ->url(DevicePackageResource::getUrl('index')),

            ActionGroup::make([
                $this->getImportAction(),
                Action::make('download_sample')
                    ->label('Скачать пример файла')
                    ->action(function () {
                        $filePath = public_path('assets/excel/образец_импорта.csv');

                        if (! file_exists($filePath)) {
                            abort(404, 'Файл не найден');
                        }

                        return response()->download($filePath, 'образец_импорта.csv');
                    })
                    ->icon('heroicon-o-arrow-down-on-square')
                    ->color('success')
                    ->outlined(),
            ])->label('Импорт')
                ->icon('heroicon-m-ellipsis-vertical')
                ->size(Size::Small)
                ->color('success')
                ->button(),

            Action::make('export')
                ->label('Экспорт в Excel')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('success')
                ->action(function () {
                    try {
                        return Excel::download(new DeviceExport, 'devices_'.now()->format('Y-m-d_H-i').'.xlsx');
                    } catch (Exception $e) {
                        Notification::make()
                            ->title('Ошибка при экспорте')
                            ->body($e->getMessage())
                            ->danger()
                            ->send();
                    }
                }),
        ];
    }

    private function getImportAction(): Action
    {
        return Action::make('import')
            ->label('Импортировать Excel/CSV')
            ->action(function (array $data) {
                try {
                    $filePath = storage_path('app/public/'.$data['file']);

                    if (! file_exists($filePath)) {
                        return Notification::make()
                            ->title('Ошибка при импорте')
                            ->body('Файл не найден.')
                            ->danger()
                            ->send();
                    }

                    Excel::import(app(DevicePackageImport::class), $filePath);

                    Notification::make()
                        ->title('Импорт успешно завершен')
                        ->success()
                        ->send();
                } catch (Exception $e) {
                    Notification::make()
                        ->title('Ошибка при импорте')
                        ->body($e->getMessage())
                        ->danger()
                        ->send();
                }
            })
            ->color('success')
            ->icon('heroicon-o-arrow-up-tray')
            ->schema([
                FileUpload::make('file')
                    ->label('Выберите файл для импорта')
                    ->required()
                    ->directory('imports')
                    ->disk('public')
                    ->acceptedFileTypes([
                        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                        'application/vnd.ms-excel',
                        'text/csv',
                        'text/plain',
                        'application/csv',
                    ]),
            ]);
    }
}

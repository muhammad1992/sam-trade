<?php

namespace Modules\Trade\Filament\Resources\DevicePackageResource\Pages;

use Exception;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Enums\Size;
use Maatwebsite\Excel\Facades\Excel;
use Modules\Trade\Filament\Resources\DevicePackageResource\DevicePackageResource;
use Modules\Trade\Import\DevicePackageImport;
use Modules\Trade\Models\Good;

class ListDevicePackages extends ListRecords
{
    protected static string $resource = DevicePackageResource::class;

    protected static ?string $title = 'Коробки';

    protected function getHeaderActions(): array
    {
        return [
            ActionGroup::make([
                $this->getImportAction(),
                Action::make('download_sample')
                    ->label('Скачать пример файла')
                    ->action(function () {
                        $filePath = public_path('assets/excel/barcode_sample.xlsx');

                        if (! file_exists($filePath)) {
                            abort(404, 'Файл не найден');
                        }

                        return response()->download($filePath, 'barcode_sample.xlsx');
                    })
                    ->icon('heroicon-o-arrow-down-on-square')
                    ->color('success')
                    ->outlined(),
            ])->label('Импорт')
                ->icon('heroicon-m-ellipsis-vertical')
                ->size(Size::Small)
                ->color('success')
                ->button(),
            CreateAction::make(),
        ];
    }

    private function getImportAction(): Action
    {
        return Action::make('import')
            ->label('Импортировать Excel')
            ->action(function (array $data) {
                try {
                    $filePath = storage_path('app/public/' . $data['file']);

                    if (! file_exists($filePath)) {
                        return Notification::make()
                            ->title('Ошибка при импорте')
                            ->body('Файл не найден.')
                            ->danger()
                            ->send();
                    }

                    Excel::import(new DevicePackageImport($data['model_id']), $filePath);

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
                Select::make('model_id')
                    ->label('Товар')
                    ->options(Good::query()->orderBy('name')->pluck('name', 'id'))
                    ->required()
                    ->searchable()
                    ->preload(),
                FileUpload::make('file')
                    ->label('Выберите файл для импорта')
                    ->required()
                    ->directory('imports')
                    ->disk('public')
                    ->acceptedFileTypes(['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/vnd.ms-excel']),
            ]);
    }
}

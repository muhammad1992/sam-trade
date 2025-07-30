<?php

namespace Modules\Repair\Filament\Resources\MustBeRemontResource\Pages;

use Filament\Support\Enums\Size;
use Exception;
use App\Export\RepairsExport;
use App\Imports\RepairImport;
use Filament\Actions\ActionGroup;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ManageRecords;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Facades\Excel;
use Filament\Actions\Action;
use Modules\Repair\Filament\Resources\MustBeRemontResource;
use Modules\Repair\Models\DeviceType;

class ManageMustBeRemont extends ManageRecords
{
    protected static string $resource = MustBeRemontResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ActionGroup::make([
                $this->getImportAction(),
                Action::make('examplefilament')
                    ->label('Скачать пример файла')
                    ->action(function () {
                        $filePath = public_path('assets/excel/example.xlsx');

                        if (!file_exists($filePath)) {
                            abort(404, 'Fayl topilmadi');
                        }

                        return response()->download($filePath, 'example.xlsx');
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

    public function getBreadcrumbs(): array
    {
        return [
            'Ремонт',
            'Ремонтируемые устройства'
        ];
    }

//    public function getTabs(): array
//    {
//        return [
//            'Новый' => Tab::make()->query(fn($query) => $query->whereNull('repaired_at')),
//            'Отремонтировано' => Tab::make()
//                ->modifyQueryUsing(fn(Builder $query): Builder => $query->whereNotNull('repaired_at')
//                    ->whereNull('certified_at')),
//            'Сертифицированный' => Tab::make()
//                ->modifyQueryUsing(fn(Builder $query): Builder => $query->whereNotNull('certified_at')
//                    ->whereNull('issued_at')),
//            'Закрыто' => Tab::make()
//                ->modifyQueryUsing(fn(Builder $query): Builder => $query->whereNotNull('issued_at')),
//        ];
//    }

    private function getImportAction(): Action
    {
        return Action::make('import')
            ->label('Импортировать Excel')
            ->action(function ($data) {
                try {
                    $filePath = storage_path('app/public/' . $data['file']);

                    if (!file_exists($filePath)) {
                        return Notification::make()
                            ->title('Ошибка при импорте')
                            ->body('Файл не найден.')
                            ->danger()
                            ->send();
                    }

                    Excel::import(new RepairImport, $filePath);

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
//                Select::make('type_id')
//                    ->label('Тип устройства')
//                    ->required()
//                    ->options(DeviceType::query()->orderBy('name')->pluck('name', 'id')),
                FileUpload::make('file')
                    ->label('Выберите файл для импорта')
                    ->required()
                    ->directory('imports')
                    ->disk('public'),
            ]);
    }
}

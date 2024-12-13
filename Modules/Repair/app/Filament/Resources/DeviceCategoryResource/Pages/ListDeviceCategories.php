<?php

namespace Modules\Repair\Filament\Resources\DeviceCategoryResource\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Modules\Repair\Filament\Resources\DeviceCategoryResource;

class ListDeviceCategories extends ListRecords
{
    protected static string $resource = DeviceCategoryResource::class;

    protected static ?string $title = 'Категории устройств';

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}

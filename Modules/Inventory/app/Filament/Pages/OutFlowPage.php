<?php

namespace Modules\Inventory\Filament\Pages;

use Filament\Resources\Pages\Page;
use Modules\Inventory\Filament\Resources\OutFlowResource;
use Modules\Inventory\Filament\Resources\RepairUsedPartResource;

class OutFlowPage extends Page
{
    protected static string $view = 'inventory::filament.resources.out-flow-resource.pages.out-flow-page';

    public function mount()
    {
        // Ikkita resursdan ma'lumotlarni olish
        $this->outFlowResources = OutFlowResource::table();
        $this->RepairUsedPartResources = RepairUsedPartResource::table();
    }
}

<?php

namespace Modules\Inventory\Filament\Resources\ReceiptResource\Pages;

use Modules\Inventory\Filament\Resources\ReceiptResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;

class CreateReceipt extends CreateRecord
{
    protected static string $resource = ReceiptResource::class;
}

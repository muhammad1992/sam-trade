<?php

namespace Modules\Inventory\Filament\Resources\ReceiptResource\Pages;

use App\Filament\Concerns\RedirectsToIndex;
use Filament\Resources\Pages\CreateRecord;
use Modules\Inventory\Filament\Resources\ReceiptResource;

class CreateReceipt extends CreateRecord
{
    use RedirectsToIndex;

    protected static string $resource = ReceiptResource::class;
}

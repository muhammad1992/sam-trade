<?php

namespace Modules\Cash\Filament\Resources\CashboxCategories\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Tables\Table;
use Livewire\Attributes\Locked;
use Modules\Cash\Filament\Resources\CashboxCategories\CashboxCategoryResource;

class ManageCashboxCategories extends ManageRecords
{
    protected static string $resource = CashboxCategoryResource::class;

    #[Locked]
    public bool $inModal = false;

    public function getView(): string
    {
        return $this->inModal
            ? 'cash::filament.resources.cashbox-categories.modal'
            : parent::getView();
    }

    public function table(Table $table): Table
    {
        return parent::table($table)->queryStringIdentifier('cashboxCategories');
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Создать категорию')
                ->modalHeading('Создать категорию')
                ->createAnother(false),
        ];
    }
}

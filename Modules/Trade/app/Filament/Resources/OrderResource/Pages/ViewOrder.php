<?php

namespace Modules\Trade\Filament\Resources\OrderResource\Pages;

use App\Filament\Concerns\RendersMingleApp;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\ViewRecord;
use Modules\Trade\Filament\Resources\OrderResource\OrderResource;
use Modules\Trade\Models\Order;

class ViewOrder extends ViewRecord
{
    use RendersMingleApp;

    protected static string $resource = OrderResource::class;

    protected static ?string $title = 'Просмотр продажи';

    protected ?string $heading = '';

    protected string $view = 'trade::filament.pages.order-view';

    public function mount(int|string $record): void
    {
        parent::mount($record);

        $this->bootMingleApp();
    }

    /**
     * @return array<string, string>
     */
    public function getBreadcrumbs(): array
    {
        return [
            OrderResource::getUrl('index') => OrderResource::getBreadcrumb(),
            'Просмотр продажи',
        ];
    }

    public function deleteAction(): DeleteAction
    {
        return DeleteAction::make()
            ->record($this->getRecord())
            ->successRedirectUrl(OrderResource::getUrl('index'));
    }

    public function receiptAction(): Action
    {
        return Action::make('receipt')
            ->record(fn (): Order => $this->getRecord()->load(['customer', 'items.item']))
            ->modalHeading('Квитанция (QZ Tray)')
            ->modalContent(fn (Order $record) => view('filament.pages.actions.print-order-receipt', ['order' => $record]))
            ->modalSubmitAction(false)
            ->modalCancelAction(false)
            ->closeModalByClickingAway()
            ->closeModalByEscaping();
    }
}

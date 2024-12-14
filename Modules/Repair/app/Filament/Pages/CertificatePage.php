<?php

namespace Modules\Repair\Filament\Pages;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Pages\Page;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Illuminate\Database\Eloquent\Builder;
use Modules\Repair\Models\Repair;

class CertificatePage extends Page implements HasForms, HasTable
{
    use InteractsWithForms, InteractsWithTable;

    protected static ?string $navigationIcon = 'heroicon-o-document-text';

    protected static string $view = 'repair::livewire.certificate.certificate-component';

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $title = 'Hisob faktura yaratish';

    public $repair_id;
    public Repair|null $repair;
    public $repairItems = [];
    public $summary = [];

    public function mount()
    {
        $this->repair_id = request()->get('repair_id');

        $this->repair = Repair::with([
//            'items',
//            'services',
        ])->find($this->repair_id);

        if (!$this->repair) {
            abort(404, 'Repair not found.');
        }

//        $this->prepareRepairItems();
//        $this->prepareSummary();
    }

//    protected function prepareRepairItems()
//    {
//        $this->repairItems = $this->contract->items->map(function ($item) {
//            return [
//                'name' => $item->name,
//                'quantity' => $item->quantity,
//                'price' => $item->price,
//                'selected' => $item->selected,
//            ];
//        })->toArray();
//    }

//    protected function prepareSummary()
//    {
//        $totalDollars = $this->repairItems
//            ? collect($this->repairItems)->sum(function ($item) {
//                return $item['quantity'] * $item['price'];
//            })
//            : 0;
//
//        $diagnosticFee = 5000;
//        $localCurrencyRate = 11000;
//
//        $this->summary = [
//            'total_dollars' => $totalDollars,
//            'diagnostic_fee' => $diagnosticFee,
//            'total_sum' => $totalDollars * $localCurrencyRate + $diagnosticFee,
//        ];
//    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                TextInput::make('tin')
                    ->label('Пломбы')
                    ->required(),
            ]);
    }

    protected function getTableQuery(): Builder
    {
        $query = Repair::query()
            ->with('appeal.contract');

        $query->select([
            'appeal_devices.*',
        ]);

        return $query;
    }
}

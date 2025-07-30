<?php

namespace Modules\Repair\Filament\Pages;

use App\Models\CurrencyInnerRate;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Carbon;
use Modules\Repair\Enums\WarehousesEnum;
use Modules\Repair\Filament\Resources\CertificateMustBeRemontResource;
use Modules\Repair\Models\DevicePart;
use Modules\Repair\Models\DeviceType;
use Modules\Repair\Models\GostPayment;
use Modules\Repair\Models\Repair;
use Modules\Repair\Models\RepairUsedPart;
use Modules\Repair\Models\RepairUsedService;
use Modules\Repair\Models\Service;

class CertificatePage extends Page
{
    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-document-text';
    protected string $view = 'repair::livewire.certificate.certificate-component';
    protected static bool $shouldRegisterNavigation = false;
    protected static ?string $title = 'Sertifikat';

    public $repair_id;
    public ?Repair $repair = null;
    public $type_id;

    public $diagnostic_payment = 0;

    public $used_items = [];
    public $items = [];

    public string|null $seal_number;
    public $gost_payment = 0;
    public $gost_selected = false;

    public $repair_total = 0;
    public $final_sum = 0;

    public $services_total = 0;
    public $parts_total = 0;
    public $items_total = 0;

    public $currency_rate = null;

    public DeviceType|null $type = null;

    public ?string $previousUrl = null;

    public function mount()
    {
        $this->previousUrl = url()->previous();

        $this->repair_id = request()->get('repair_id');
        $this->repair = Repair::find($this->repair_id);

        if (!$this->repair) {
            abort(404, 'Repair not found.');
        }

        $this->type_id = $this->repair->device->model->type_id;

        $this->type = $this->repair->device->model->type;

        $this->seal_number = $this->repair->seal_number;

        if ($this->repair->gost_payment > 0) {
            // if gost payment is set, use it
            $this->gost_payment = $this->repair->gost_payment;
            $this->gost_selected = true;
        } else {
            // if not, use default value
            $this->gost_payment = GostPayment::where('device_type_id', $this->type_id)->first()->amount ?? 0;
            if ($this->repair->id == null) {
                $this->gost_selected = true;
            }
        }

        $this->diagnostic_payment = $this->repair->diagnosticsPayment();

        $this->currency_rate = (int)CurrencyInnerRate::getRate(Carbon::make($this->repair->repaired_at)->format('Y-m-d'));

        $this->makeUsedItems();
        $this->makeItems();

        $this->calculateSummary();

    }

    public function makeUsedItems()
    {
        $items = [
            'services' => [],
            'parts' => [],
        ];

        $this->repair->usedServices->each(function (RepairUsedService $service) use (&$items) {
            $type = $service->service->type_id ? 'services' : 'top_services';

            $items[$type][$service->service_id] = [
                'amount' => $service->amount,
                'price' => $service->price,
            ];
        });

        $this->repair->usedParts->each(function (RepairUsedPart $part) use (&$items) {
            $items['parts'][$part->part_id] = [
                'amount' => $part->amount,
                'price' => $part->price,
            ];
        });

        $this->used_items = $items;
    }

    public function makeItems(): void
    {
        $items = collect();

        // Top services
        Service::whereNull('type_id')->each(function (Service $service) use (&$items) {
            $amount = $this->used_items['top_services'][$service->id]['amount'] ?? 1;
            $price = $this->used_items['top_services'][$service->id]['price'] ?? $service->price;

            $items->add((object)[
                'type' => 'top_service',
                'id' => $service->id,
                'name' => $service->name,
                'amount' => $amount,
                'price' => $price,
            ]);
        });

        // Services
        $this->type->services->each(function (Service $service) use (&$items) {

            $amount = $this->used_items['services'][$service->id]['amount'] ?? '';
            $price = $this->used_items['services'][$service->id]['price'] ?? $service->price;

            $items->add((object)[
                'type' => 'service',
                'id' => $service->id,
                'name' => $service->name,
                'amount' => $amount,
                'price' => $price,
            ]);
        });

        // Parts
        $this->type->parts->each(function (DevicePart $part) use (&$items) {

            $amount = $this->used_items['parts'][$part->id]['amount'] ?? '';
            $price = $this->used_items['parts'][$part->id]['price'] ?? $part->price;

            $items->add((object)[
                'type' => 'part',
                'id' => $part->id,
                'name' => $part->name,
                'amount' => $amount,
                'price' => $price,
            ]);
        });

        $this->items = $items;

        $this->calculateItemsTotal();
    }

    private function calculateItemsTotal()
    {
        $top_services = 0;
        $services = 0;
        $parts = 0;

        foreach ($this->items as $item) {
            if ($item->amount) {
                if ($item->type === 'service') {
                    $services += $item->price * $item->amount;
                } elseif ($item->type === 'part') {
                    $parts += $item->price * $item->amount;
                } elseif ($item->type === 'top_service') {
                    $top_services += $item->price * $item->amount;
                }
            }
        }

        $this->services_total = $services;
        $this->parts_total = $parts;
        $this->items_total = $services + $parts + $top_services;

        $this->calculateSummary();
    }

    public function calculateSummary()
    {
        $items_total_in_sum = $this->items_total * $this->currency_rate;

        $gost_payment = $this->gost_selected ? $this->gost_payment : 0;

        $this->repair_total = $items_total_in_sum + $gost_payment;

        $this->final_sum = $this->repair_total - $this->diagnostic_payment;
    }

    public function toggleItem($type, $item_id, $checked)
    {
        if ($type === 'top_service') {
            $this->used_items['top_services'][$item_id] = [
                'amount' => $checked ? 1 : '',
            ];
        } elseif ($type === 'service') {
            $this->used_items['services'][$item_id] = [
                'amount' => $checked ? 1 : '',
            ];
        } elseif ($type === 'part') {
            $this->used_items['parts'][$item_id] = [
                'amount' => $checked ? 1 : '',
            ];
        }

        $this->makeItems();
    }

    public function updateItemAmount($type, $item_id, $amount)
    {
        if ($amount == 0) {
            $amount = '';
        } else {
            $amount = (int)$amount;
        }

        if ($type === 'top_service') {
            $this->used_items['top_services'][$item_id] = [
                'amount' => $amount
            ];
        } elseif ($type === 'service') {
            $this->used_items['services'][$item_id] = [
                'amount' => $amount,
            ];
        } elseif ($type === 'part') {
            $this->used_items['parts'][$item_id] = [
                'amount' => $amount,
            ];
        }

        $this->makeItems();
    }

    public function toggleGostStandart($checked)
    {
        $this->gost_selected = $checked;
        $this->calculateSummary();
    }

    public function save()
    {
        $this->repair->update([
            'gost_payment' => $this->gost_selected ? $this->gost_payment : 0,
            'seal_number' => $this->seal_number,
        ]);

        foreach ($this->items as $item) {
            if (!$item->amount) {
                continue;
            }

            if ($item->type === 'top_service' || $item->type === 'service') {
                $this->repair->usedServices()->updateOrCreate([
                    'service_id' => $item->id,
                ], [
                    'amount' => $item->amount,
                    'price' => $item->price,

                    //warehouse_id
                    'warehouse_id' => WarehousesEnum::OFFICE,
                ]);
            } elseif ($item->type === 'part') {
                $this->repair->usedParts()->updateOrCreate([
                    'part_id' => $item->id,
                ], [
                    'amount' => $item->amount,
                    'price' => $item->price,

                    //warehouse_id
                    'warehouse_id' => WarehousesEnum::OFFICE,
                ]);
            }
        }

        Notification::make('created')
            ->title('Успешно сохранено!')
            ->success()->send();

        if ($this->previousUrl) {
            $this->redirect(url($this->previousUrl));
        } else {
            $this->redirect(url(CertificateMustBeRemontResource::getUrl('index')));
        }
    }
}

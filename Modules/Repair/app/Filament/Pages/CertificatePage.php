<?php

namespace Modules\Repair\Filament\Pages;

use App\Models\CurrencyInnerRate;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Modules\Inventory\Models\RepairUsedPart;
use Modules\Inventory\Models\RepairUsedService;
use Modules\Repair\Models\DevicePart;
use Modules\Repair\Models\DeviceType;
use Modules\Repair\Models\Repair;
use Modules\Repair\Models\Service;
use Modules\Repair\Models\Settings;

class CertificatePage extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-document-text';
    protected static string $view = 'repair::livewire.certificate.certificate-component';
    protected static bool $shouldRegisterNavigation = false;
    protected static ?string $title = 'Sertifikat';

    public $repair_id;
    public ?Repair $repair = null;
    public $type_id;

    public $diagnostic_cost = 0;

    public $used_items = [];
    public $items = [];

    public $gost_payment = 0;
    public $gost_selected = false;

    public $repair_total = 0;
    public $final_sum = 0;

    public $items_total = 0;

    public $currency_rate = null;

    public DeviceType|null $type = null;

    public function mount()
    {
        $this->repair_id = request()->get('repair_id');
        $this->repair = Repair::find($this->repair_id);

        if (!$this->repair) {
            abort(404, 'Repair not found.');
        }

        $this->type_id = $this->repair->device->model->type_id;

        $this->type = $this->repair->device->model->type;

        $this->gost_payment = Settings::where('key', 'gost_standart')->first()->value('value');

        $this->gost_payment = (int) preg_replace('/^[\s"\'\n\r\t]+|[\s"\'\n\r\t]+$/u', '', $this->gost_payment);

        if ($this->repair->gost_payment > 0) {
            $this->gost_selected = true;
        }

        $this->currency_rate = (int)CurrencyInnerRate::getRate($this->repair->verification_date);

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
            $amount = $this->used_items['top_services'][$service->id]['amount'] ?? 0;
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

            $amount = $this->used_items['services'][$service->id]['amount'] ?? 0;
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

            $amount = $this->used_items['parts'][$part->id]['amount'] ?? 0;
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

    public function toggleItem($type, $item_id, $checked)
    {
        if ($type === 'top_service') {
            $this->used_items['top_services'][$item_id] = [
                'amount' => $checked ? 1 : 0,
            ];
        } elseif ($type === 'service') {
            $this->used_items['services'][$item_id] = [
                'amount' => $checked ? 1 : 0,
            ];
        } elseif ($type === 'part') {
            $this->used_items['parts'][$item_id] = [
                'amount' => $checked ? 1 : 0,
            ];
        }

        $this->makeItems();
    }

    public function updateItemAmount($type, $item_id, $amount)
    {
        if ($type === 'top_service') {
            $this->used_items['top_services'][$item_id] = [
                'amount' => $amount,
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

    private function calculateItemsTotal()
    {
        $total = 0;

        foreach ($this->items as $item) {
            $total += $item->price * $item->amount;
        }

        $this->items_total = $total;

        $this->calculateSummary();
    }

    public function toggleGostStandart($checked)
    {
        $this->gost_selected = $checked;
        $this->calculateSummary();
    }

    public function calculateSummary()
    {
        $items_total_in_sum = $this->items_total * $this->currency_rate;

        $gost_payment = $this->gost_selected ? $this->gost_payment : 0;

        $this->repair_total = $items_total_in_sum + $gost_payment;

        $this->final_sum = $this->repair_total - $this->diagnostic_cost;
    }

    public function saveSelectedItems()
    {
        $this->repair->update([
            'gost_payment' => $this->gost_selected ? $this->gost_payment : 0,
        ]);

        foreach ($this->items as $item) {
            if ($item->amount === 0) {
                continue;
            }

            if ($item->type === 'top_service' || $item->type === 'service') {
                $this->repair->usedServices()->updateOrCreate([
                    'service_id' => $item->id,
                ], [
                    'amount' => $item->amount,
                    'price' => $item->price,
                ]);
            } elseif ($item->type === 'part') {
                $this->repair->usedParts()->updateOrCreate([
                    'part_id' => $item->id,
                ], [
                    'amount' => $item->amount,
                    'price' => $item->price,
                ]);
            }
        }

        Notification::make('created')
            ->title('Muvaffaqiyatli yaratildi!')
            ->success()->send();
    }
}

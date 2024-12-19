<?php

namespace Modules\Repair\Filament\Pages;

use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Modules\Inventory\Models\RepairUsedPart;
use Modules\Inventory\Models\RepairUsedService;
use Modules\Repair\Models\DevicePart;
use Modules\Repair\Models\Repair;
use Modules\Repair\Models\Service;
use Modules\Repair\Models\DeviceModel;
use Modules\Repair\Models\Settings;

class CertificatePage extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-document-text';
    protected static string $view = 'repair::livewire.certificate.certificate-component';
    protected static bool $shouldRegisterNavigation = false;
    protected static ?string $title = 'Hisob faktura yaratish';

    public $repair_id;
    public ?Repair $repair = null;
    public $type_id;
    public $services;
    public $main_services;
    public $device_parts;
    public $device_models;

    public $total_cost = 0;
    public $diagnostic_cost = 0;
    public $gost_standart = 0;
    public $gost_selected = false;
    public $final_sum = 0;

    public $selected_items = [];

    public $selected_services = [];
    public $selected_parts = [];

    public function mount()
    {
        $this->repair_id = request()->get('repair_id');
        $this->repair = Repair::find($this->repair_id);

        if (!$this->repair) {
            abort(404, 'Repair not found.');
        }

        $this->type_id = $this->repair->device->model->type_id;

        $this->gost_standart = (int)preg_replace('/\D/', '', Settings::where('key', 'gost_standart')->value('value'));
        $this->diagnostic_cost = (int)preg_replace('/\D/', '', Settings::where('key', 'diagnostika')->value('value'));

        $this->device_parts = DevicePart::where('type_id', $this->type_id)->get();
        $this->main_services = Service::whereNull('type_id')->get();
        $this->services = Service::where('type_id', $this->type_id)->get();
        $this->device_models = DeviceModel::where('type_id', $this->type_id)->get();

        $this->calculateSummary();
    }

    public function toggleMainServiceSelection($id, $checked)
    {
        $service = $this->main_services->firstWhere('id', $id);

        if ($checked) {
            if ($service && !isset($this->selected_items["main-$id"])) {
                $this->selected_items["main-$id"] = [
                    'type' => 'main',
                    'quantity' => 1,
                    'price' => $service->price,
                ];
            }
        } else {
            unset($this->selected_items["main-$id"]);
        }

        $this->calculateSummary();
    }

    public function updateMainServiceQuantity($id, $quantity)
    {
        $key = "main-$id";
        if (!isset($this->selected_items[$key])) {
            return;
        }

        $quantity = (int)$quantity;
        $quantity = $quantity > 0 ? $quantity : 1;

        $this->selected_items[$key]['quantity'] = $quantity;
        $this->calculateSummary();
    }

    public function toggleServiceSelection($id, $checked)
    {
        $service = $this->services->firstWhere('id', $id);

        if ($checked) {
            if ($service && !isset($this->selected_items["service-$id"])) {
                $this->selected_items["service-$id"] = [
                    'type' => 'service',
                    'quantity' => 1,
                    'price' => $service->price,
                ];
            }
        } else {
            unset($this->selected_items["service-$id"]);
        }

        $this->calculateSummary();
    }

    public function updateServiceQuantity($id, $quantity)
    {
        $key = "service-$id";
        if (!isset($this->selected_items[$key])) {
            return;
        }

        $quantity = (int)$quantity;
        $quantity = $quantity > 0 ? $quantity : 1;

        $this->selected_items[$key]['quantity'] = $quantity;
        $this->calculateSummary();
    }

    public function toggleDevicePartSelection($id, $checked)
    {
        $part = $this->device_parts->firstWhere('id', $id);

        if ($checked) {
            if ($part && !isset($this->selected_items["part-$id"])) {
                $this->selected_items["part-$id"] = [
                    'type' => 'part',
                    'quantity' => 1,
                    'price' => $part->price,
                ];
            }
        } else {
            unset($this->selected_items["part-$id"]);
        }

        $this->calculateSummary();
    }

    public function updateDevicePartQuantity($id, $quantity)
    {
        $key = "part-$id";
        if (!isset($this->selected_items[$key])) {
            return;
        }

        $quantity = (int)$quantity;
        $quantity = $quantity > 0 ? $quantity : 1;

        $this->selected_items[$key]['quantity'] = $quantity;
        $this->calculateSummary();
    }

    public function ToggleGostStandart($checked)
    {
        $this->gost_selected = $checked;
        $this->calculateSummary();
    }

    public function calculateSummary()
    {
        $normal_services_sum = 0;
        $main_services_sum = 0;

        foreach ($this->selected_items as $key => $item) {
            if ($item['type'] === 'main') {
                $main_services_sum += $item['price'] * $item['quantity'];
            } else if ($item['type'] === 'service') {
                $normal_services_sum += $item['price'] * $item['quantity'];
            } else if ($item['type'] === 'part') {
                // parts summasi normal services umumiy summasiga ketaveradi
                $normal_services_sum += $item['price'] * $item['quantity'];
            }
        }

        $this->total_cost = $normal_services_sum;
        $this->final_sum = $this->total_cost + $this->diagnostic_cost + $main_services_sum;

        if ($this->gost_selected) {
            $this->final_sum += $this->gost_standart;
        }

        $this->selected_services = [];
        $this->selected_parts = [];

        foreach ($this->selected_items as $key => $item) {
            $itemId = explode('-', $key)[1];
            if ($item['type'] === 'main' || $item['type'] === 'service') {
                $this->selected_services[] = [
                    'id' => $itemId,
                    'type' => $item['type'],
                    'quantity' => $item['quantity'],
                    'price' => $item['price'],
                ];
            } elseif ($item['type'] === 'part') {
                $this->selected_parts[] = [
                    'id' => $itemId,
                    'type' => $item['type'],
                    'quantity' => $item['quantity'],
                    'price' => $item['price'],
                ];
            }
        }
    }

    public function saveSelectedItems()
    {
        $this->repair->update([
            'gost_payment' => $this->gost_selected ? $this->gost_standart : 0,
        ]);

//        RepairUsedPart::where('repair_id', $this->repair_id)->delete();
//        RepairUsedService::where('repair_id', $this->repair_id)->delete();

        foreach ($this->selected_parts as $part) {
            RepairUsedPart::create([
                'repair_id' => $this->repair_id,
                'part_id' => $part['id'],
                'amount' => $part['quantity'],
                'price' => $part['price'],
            ]);
        }

        foreach ($this->selected_services as $service) {
            RepairUsedService::create([
                'repair_id' => $this->repair_id,
                'service_id' => $service['id'],
                'amount' => $service['quantity'],
                'price' => $service['price'],
            ]);
        }

        Notification::make('created')
            ->title('Muvaffaqiyatli yaratildi!')
            ->success()->send();
    }
}

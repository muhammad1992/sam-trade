<?php

namespace Modules\Repair\Filament\Pages;

use Filament\Pages\Page;
use Modules\Repair\Models\DeviceModel;
use Modules\Repair\Models\DevicePart;
use Modules\Repair\Models\Repair;
use Modules\Repair\Models\Service;

class CertificatePage extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-document-text';
    protected static string $view = 'repair::livewire.certificate.certificate-component';
    protected static bool $shouldRegisterNavigation = false;
    protected static ?string $title = 'Hisob faktura yaratish';

    public $repair_id;
    public Repair|null $repair;
    public $type_id;
    public $services;
    public $device_parts;
    public $device_models;

    public $total_cost = 0;
    public $diagnostic_cost = 5000; // Fixed diagnostic cost in sums
    public $final_sum = 0;

    public $selected_items = []; // Array to track selected items and their quantities

    public function mount()
    {
        $this->repair_id = request()->get('repair_id');
        $this->repair = Repair::find($this->repair_id);

        if (!$this->repair) {
            abort(404, 'Repair not found.');
        }

        $this->type_id = $this->repair->device->model->type_id;

        $this->device_parts = DevicePart::where('type_id', $this->type_id)->get();
        $this->services = Service::where('type_id', $this->type_id)->get();
        $this->device_models = DeviceModel::where('type_id', $this->type_id)->get();

        $this->calculateSummary();
    }

    public function toggleItem($id, $type, $quantity)
    {
        $item = $this->findItem($id, $type);

        if ($item) {
            $this->selected_items[$id] = [
                'type' => $type,
                'quantity' => $quantity,
                'price' => $item->price,
            ];
        } else {
            unset($this->selected_items[$id]);
        }

        $this->calculateSummary();
    }

    public function calculateSummary()
    {
        $this->total_cost = collect($this->selected_items)->sum(function ($item) {
            return $item['price'] * $item['quantity'];
        });

        $this->final_sum = $this->total_cost + $this->diagnostic_cost;
    }

    private function findItem($id, $type)
    {
        switch ($type) {
            case 'model':
                return $this->device_models->firstWhere('id', $id);
            case 'part':
                return $this->device_parts->firstWhere('id', $id);
            case 'service':
                return $this->services->firstWhere('id', $id);
            default:
                return null;
        }
    }
}

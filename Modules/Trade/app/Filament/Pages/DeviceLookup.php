<?php

namespace Modules\Trade\Filament\Pages;

use Filament\Pages\Page;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Modules\Inventory\Filament\Resources\ReceiptResource;
use Modules\Inventory\Models\Receipt;
use Modules\Trade\Filament\Resources\DevicePackageResource\DevicePackageResource;
use Modules\Trade\Filament\Resources\DeviceReturnResource\DeviceReturnResource;
use Modules\Trade\Filament\Resources\ModuleReplacementResource\ModuleReplacementResource;
use Modules\Trade\Filament\Resources\OrderResource\OrderResource;
use Modules\Trade\Models\Device;
use Modules\Trade\Models\DevicePackage;
use Modules\Trade\Models\DeviceReturn;
use Modules\Trade\Models\ModuleReplacement;
use Modules\Trade\Models\Order;
use Modules\Trade\Services\DeviceHistoryService;
use Modules\Trade\Services\DeviceLookupService;

class DeviceLookup extends Page
{
    protected string $view = 'trade::filament.pages.device-lookup';

    protected static ?string $slug = 'device-lookup';

    protected static ?string $title = 'Поиск устройства';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-magnifying-glass';

    protected static ?int $navigationSort = 1;

    public string $query = '';

    #[Url(as: 'q')]
    public string $searched = '';

    #[Url(as: 'kind')]
    public string $selectedType = '';

    public function mount(): void
    {
        $this->query = $this->searched = trim($this->searched);
        $this->validateQuery();
    }

    public function search(): void
    {
        $this->validateQuery();
        $this->searched = trim($this->query);
        $this->selectedType = '';
        unset($this->result, $this->history, $this->receipt, $this->sale);
    }

    public function open(string $term, string $type = ''): void
    {
        $this->query = $term;
        $this->search();
        $this->selectedType = in_array($type, ['device', 'package'], true) ? $type : '';
    }

    #[Computed]
    public function result(): ?array
    {
        if (trim($this->searched) === '') {
            return null;
        }
        $lookup = app(DeviceLookupService::class);
        $result = $lookup->search($this->searched);
        if ($result['type'] === 'candidates') {
            if ($this->selectedType === 'device' && $result['devices']->count() === 1) {
                return ['type' => 'device', 'device' => $result['devices']->first()];
            }
            if ($this->selectedType === 'package' && $result['packages']->count() === 1) {
                return ['type' => 'package', 'package' => $lookup->loadPackage($result['packages']->first())];
            }
        }

        return $result;
    }

    #[Computed]
    public function history(): Collection
    {
        $device = $this->result['device'] ?? null;

        return $device instanceof Device ? app(DeviceHistoryService::class)->timeline($device) : collect();
    }

    #[Computed]
    public function receipt(): ?array
    {
        $device = $this->result['device'] ?? null;

        return $device instanceof Device ? app(DeviceHistoryService::class)->latestReceipt($device) : null;
    }

    #[Computed]
    public function sale(): ?array
    {
        $device = $this->result['device'] ?? null;

        return $device instanceof Device ? app(DeviceHistoryService::class)->currentSale($device) : null;
    }

    public function documentUrl(?Model $source): ?string
    {
        if ($source === null || $source->getAttribute('deleted_at') !== null) {
            return null;
        }
        $resource = match (true) {
            $source instanceof Receipt => ReceiptResource::class,
            $source instanceof Order => OrderResource::class,
            $source instanceof DeviceReturn => DeviceReturnResource::class,
            $source instanceof ModuleReplacement => ModuleReplacementResource::class,
            $source instanceof DevicePackage => DevicePackageResource::class,
            default => null,
        };
        if ($resource === null || ! $resource::canViewAny() || ! $resource::canView($source)) {
            return null;
        }
        if ($source instanceof Receipt && ! $resource::canEdit($source)) {
            return null;
        }

        return $resource::getUrl($source instanceof Receipt ? 'batch-edit' : 'view', ['record' => $source], panel: 'trade');
    }

    private function validateQuery(): void
    {
        $this->validate(['query' => ['string', 'max:255']], ['query.max' => 'Введите не более 255 символов.']);
    }
}

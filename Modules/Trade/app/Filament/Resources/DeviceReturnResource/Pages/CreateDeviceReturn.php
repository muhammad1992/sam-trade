<?php

namespace Modules\Trade\Filament\Resources\DeviceReturnResource\Pages;

use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Modules\Trade\Filament\Resources\DeviceReturnResource\DeviceReturnResource;
use Modules\Trade\Models\Device;
use Modules\Trade\Services\DeviceReturnService;

class CreateDeviceReturn extends CreateRecord
{
    protected ?bool $hasDatabaseTransactions = true;

    protected static string $resource = DeviceReturnResource::class;

    /** @var list<int> */
    protected array $deviceIds = [];

    /**
     * Skanlangan barcode'larni formadan ajratib, mavjud qurilmalarga aylantiramiz.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        /** @var Collection<int, string> $barcodes */
        $barcodes = collect($data['barcodes'] ?? [])
            ->map(fn ($barcode): string => trim((string) $barcode))
            ->filter()
            ->unique()
            ->values();

        unset($data['barcodes']);

        $devices = Device::query()->whereIn('barcode', $barcodes)->get()->keyBy('barcode');

        $this->deviceIds = $barcodes
            ->map(fn (string $barcode): ?int => $devices->get($barcode)?->id)
            ->filter()
            ->values()
            ->all();

        $unknown = $barcodes
            ->reject(fn (string $barcode): bool => $devices->has($barcode))
            ->values()
            ->all();

        // Noma'lum barcode bo'lsa — yozuvni saqlamaymiz (edit sahifasi yo'q,
        // qisman возврат yozib qo'ymaslik uchun). Foydalanuvchi qayta skanlaydi.
        if ($unknown !== []) {
            throw ValidationException::withMessages([
                'data.barcodes' => 'Штрих-коды не найдены: '.implode(', ', $unknown).'. Исправьте и повторите.',
            ]);
        }

        return $data;
    }

    protected function afterCreate(): void
    {
        if ($this->deviceIds !== []) {
            $this->record->devices()->sync($this->deviceIds);
        }

        app(DeviceReturnService::class)->applyDeviceStatuses($this->record);
    }
}

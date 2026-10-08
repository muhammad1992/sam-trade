<?php

namespace Modules\Trade\Services;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Modules\Inventory\Models\Receipt;
use Modules\Trade\Models\Device;
use Modules\Trade\Models\DevicePackage;
use Modules\Trade\Models\DeviceStatusOperation;
use Modules\Trade\Models\Good;

class DeviceLookupService
{
    private const int RESULT_LIMIT = 20;

    public function __construct(private DeviceModelResolver $modelResolver) {}

    /**
     * @return array{type: 'device'|'package'|'candidates'|'not_found', device?: Device, package?: DevicePackage, devices?: Collection<int, Device>, packages?: Collection<int, DevicePackage>, limit_reached?: bool, detected_good?: ?Good}
     */
    public function search(string $term): array
    {
        $term = trim($term);
        if ($term === '') {
            return ['type' => 'not_found', 'detected_good' => null];
        }
        $terms = array_unique([$term, Str::upper($term)]);
        $devices = Device::query()->with(['model', 'package'])->where(fn (Builder $query): Builder => $query
            ->whereIn('barcode', $terms)->orWhereIn('factory_number', $terms))
            ->orderBy('id')->limit(self::RESULT_LIMIT)->get();
        $packages = DevicePackage::query()->with('good')->withCount('devices')->whereIn('barcode', $terms)
            ->orderBy('id')->limit(self::RESULT_LIMIT)->get();

        if ($devices->isEmpty() && $packages->isEmpty() && Str::length($term) >= 5) {
            $pattern = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term).'%';
            $devices = Device::query()->with(['model', 'package'])->where(fn (Builder $query): Builder => $query
                ->where('barcode', 'ilike', $pattern)->orWhere('factory_number', 'ilike', $pattern))
                ->orderBy('id')->limit(self::RESULT_LIMIT)->get();
            $packages = DevicePackage::query()->with('good')->withCount('devices')->where('barcode', 'ilike', $pattern)
                ->orderBy('id')->limit(self::RESULT_LIMIT)->get();
        }
        if ($devices->count() + $packages->count() === 1) {
            if ($devices->isNotEmpty()) {
                return ['type' => 'device', 'device' => $devices->first()];
            }

            return ['type' => 'package', 'package' => $this->loadPackage($packages->first())];
        }
        if ($devices->isNotEmpty() || $packages->isNotEmpty()) {
            return [
                'type' => 'candidates', 'devices' => $devices, 'packages' => $packages,
                'limit_reached' => $devices->count() >= self::RESULT_LIMIT || $packages->count() >= self::RESULT_LIMIT,
            ];
        }
        $modelId = $this->modelResolver->detectModelId($term);

        return ['type' => 'not_found', 'detected_good' => $modelId === null ? null : Good::query()->find($modelId)];
    }

    public function loadPackage(DevicePackage $package): DevicePackage
    {
        $package->loadMissing([
            'good',
            'devices' => fn (Builder|Relation $query): Builder|Relation => $query->orderBy('factory_number')->orderBy('id')->with([
                'model',
                'activeOrder' => fn (Builder|Relation $query): Builder|Relation => $query->withTrashed()->with('customer'),
                'receipts' => fn (Builder|Relation $query): Builder|Relation => $query->latest('date'),
            ]),
        ]);

        $receiptOperations = DeviceStatusOperation::query()
            ->whereIn('device_id', $package->devices->modelKeys())
            ->where('source_type', (new Receipt)->getMorphClass())
            ->where('operation_type', 'receipt')
            ->get(['device_id', 'source_id', 'cancelled_at'])
            ->groupBy('device_id');

        foreach ($package->devices as $device) {
            $operations = $receiptOperations->get($device->id, collect())->groupBy('source_id');
            $device->setRelation('receipts', $device->receipts->filter(function (Receipt $receipt) use ($operations): bool {
                $known = $operations->get($receipt->id, collect());

                return $known->isEmpty() || $known->whereNull('cancelled_at')->isNotEmpty();
            })->values());
        }

        return $package;
    }
}

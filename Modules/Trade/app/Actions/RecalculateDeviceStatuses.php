<?php

namespace Modules\Trade\Actions;

use Illuminate\Console\Command;
use Lorisleiva\Actions\Concerns\AsAction;
use Modules\Trade\Models\Device;
use Modules\Trade\Services\DeviceStatusService;

class RecalculateDeviceStatuses
{
    use AsAction;

    public string $commandSignature = 'trade:recalculate-device-statuses';

    public string $commandDescription = 'Restore current device states from their operation history';

    public function __construct(private DeviceStatusService $statuses) {}

    /** @param list<int>|null $deviceIds @return array{sold:int,reserved:int,in_stock:int,pending:int,unknown:int} */
    public function handle(?array $deviceIds = null): array
    {
        $counts = ['sold' => 0, 'reserved' => 0, 'in_stock' => 0, 'pending' => 0, 'unknown' => 0];
        Device::query()->when($deviceIds !== null, fn ($query) => $query->whereKey($deviceIds))
            ->chunkById(200, function ($devices) use (&$counts): void {
                foreach ($devices as $device) {
                    $old = $device->status;
                    $updated = $this->statuses->rebuild($device);
                    $key = match ($updated->status->value) {
                        0 => 'pending', 1 => 'in_stock', 2 => 'reserved', 3 => 'sold', 6 => 'unknown', default => null,
                    };
                    if ($key !== null && $old !== $updated->status) {
                        $counts[$key]++;
                    }
                }
            });

        return $counts;
    }

    public function asCommand(Command $command): void
    {
        $command->info(json_encode($this->handle(), JSON_THROW_ON_ERROR));
    }
}

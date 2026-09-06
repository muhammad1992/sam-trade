<?php

namespace Modules\Trade\Services;

use App\Enums\RolesEnum;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Trade\Models\Device;
use Modules\Trade\Models\DevicePackage;
use Modules\Trade\Models\Good;
use Modules\Trade\Models\StockConfirmation;

class StockConfirmationService
{
    public function __construct(
        private readonly DeviceStatusService $statuses,
        private readonly DeviceModelResolver $models,
    ) {}

    /**
     * @param  array{request_key: string, package_barcode?: ?string, barcodes: list<string>, note?: ?string}  $data
     * @return array{id: int, package_id: ?int, accepted: list<array{device_id: int, barcode: string, status: int}>, errors: list<array{barcode: string, reason: string}>}
     */
    public function save(array $data, User $actor): array
    {
        $payload = [
            'package_barcode' => trim($data['package_barcode'] ?? '') ?: null,
            'barcodes' => array_values(array_unique(array_map(trim(...), $data['barcodes']))),
            'note' => $data['note'] ?? null,
        ];
        $payloadHash = hash('sha256', json_encode($payload, JSON_THROW_ON_ERROR));

        try {
            return DB::transaction(function () use ($data, $payload, $payloadHash, $actor): array {
                $existing = StockConfirmation::query()
                    ->where('request_key', $data['request_key'])
                    ->lockForUpdate()
                    ->first();

                if ($existing !== null) {
                    return $this->replay($existing, $payloadHash, $actor);
                }

                $confirmation = StockConfirmation::query()->create([
                    'request_key' => $data['request_key'],
                    'payload_hash' => $payloadHash,
                    'created_by' => $actor->id,
                    'confirmed_at' => now(),
                    'note' => $payload['note'],
                    'result' => [],
                ]);
                $devices = Device::query()
                    ->whereIn('barcode', $payload['barcodes'])
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('barcode');
                $package = $payload['package_barcode'] === null ? null : DevicePackage::query()
                    ->where('barcode', $payload['package_barcode'])
                    ->lockForUpdate()
                    ->first();
                $acceptedModels = [];
                $errors = [];

                foreach ($payload['barcodes'] as $barcode) {
                    $device = $devices->get($barcode);
                    $modelId = $device?->model_id ?? $this->models->detectModelId($barcode);
                    $reason = match (true) {
                        $device !== null && $device->factory_number !== $barcode => 'identity_conflict',
                        $modelId === null || ! Good::query()->whereKey($modelId)->exists() => 'unknown_model',
                        $package !== null && (int) $package->model_id !== (int) $modelId => 'package_model_mismatch',
                        $payload['package_barcode'] !== null && $device?->device_package_id !== null
                            && $device->device_package_id !== $package?->id => 'already_packaged',
                        default => null,
                    };

                    if ($reason !== null) {
                        $errors[] = ['barcode' => $barcode, 'reason' => $reason];

                        continue;
                    }

                    $acceptedModels[$barcode] = (int) $modelId;
                }

                if ($payload['package_barcode'] !== null && $package === null && $acceptedModels !== []) {
                    if (count(array_unique($acceptedModels)) !== 1) {
                        throw ValidationException::withMessages([
                            'package_barcode' => 'Новая коробка может содержать только один тип товара.',
                        ]);
                    }

                    $package = DevicePackage::query()->create([
                        'barcode' => $payload['package_barcode'],
                        'model_id' => reset($acceptedModels),
                    ]);
                }

                $accepted = [];

                foreach ($acceptedModels as $barcode => $modelId) {
                    $device = $devices->get($barcode) ?? $this->statuses->register((string) $barcode, $modelId);
                    $operation = $this->statuses->confirm(
                        $device,
                        $confirmation,
                        'confirm:'.$device->id,
                        $package?->id,
                        $package !== null,
                    );
                    $device->refresh();
                    $snapshot = [
                        'device_id' => $device->id,
                        'barcode' => $device->barcode,
                        'factory_number' => $device->factory_number,
                        'model_id' => $device->model_id,
                        'device_package_id' => $device->device_package_id,
                        'status' => $device->status->value,
                    ];
                    $confirmation->devices()->create([
                        'device_id' => $device->id,
                        'device_status_operation_id' => $operation->id,
                        'snapshot' => $snapshot,
                    ]);
                    $accepted[] = [
                        'device_id' => $device->id,
                        'barcode' => $device->barcode,
                        'status' => $device->status->value,
                    ];
                }

                $result = [
                    'id' => $confirmation->id,
                    'package_id' => $package?->id,
                    'accepted' => $accepted,
                    'errors' => $errors,
                ];
                $confirmation->update(['device_package_id' => $package?->id, 'result' => $result]);

                return $result;
            }, 3);
        } catch (UniqueConstraintViolationException $exception) {
            $confirmation = StockConfirmation::query()->where('request_key', $data['request_key'])->first();

            if ($confirmation === null) {
                throw $exception;
            }

            return $this->replay($confirmation, $payloadHash, $actor);
        }
    }

    public function authorizeAccess(StockConfirmation $confirmation, User $actor): void
    {
        if ((int) $confirmation->created_by !== (int) $actor->id && ! $actor->hasRole(RolesEnum::DIRECTOR->value)) {
            throw new AuthorizationException('Нет доступа к этому подтверждению.');
        }
    }

    public function cancel(StockConfirmation $confirmation, User $actor, ?string $reason = null): StockConfirmation
    {
        $this->authorizeAccess($confirmation, $actor);

        return DB::transaction(function () use ($confirmation, $actor, $reason): StockConfirmation {
            $confirmation = StockConfirmation::query()->lockForUpdate()->findOrFail($confirmation->id);

            if ($confirmation->cancelled_at !== null) {
                return $confirmation;
            }

            $this->statuses->cancelSource($confirmation, null, $reason ?? 'Подтверждение наличия отменено');
            $confirmation->update([
                'cancelled_at' => now(),
                'cancelled_by' => $actor->id,
                'cancellation_reason' => $reason,
            ]);

            return $confirmation;
        }, 3);
    }

    /** @return array<string, mixed> */
    private function replay(StockConfirmation $confirmation, string $payloadHash, User $actor): array
    {
        if ((int) $confirmation->created_by !== (int) $actor->id) {
            throw new AuthorizationException('Ключ запроса принадлежит другому пользователю.');
        }

        if (! hash_equals($confirmation->payload_hash, $payloadHash)) {
            throw ValidationException::withMessages(['request_key' => 'Ключ запроса уже использован с другими данными.']);
        }

        return $confirmation->result;
    }
}

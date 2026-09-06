<?php

namespace Modules\Mobile\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Trade\Models\StockConfirmation;

/** @mixin StockConfirmation */
class StockConfirmationResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'request_key' => $this->request_key,
            'package_id' => $this->device_package_id,
            'created_by' => $this->created_by,
            'confirmed_at' => $this->confirmed_at?->toIso8601String(),
            'note' => $this->note,
            'cancelled_at' => $this->cancelled_at?->toIso8601String(),
            'cancelled_by' => $this->cancelled_by,
            'cancellation_reason' => $this->cancellation_reason,
            'accepted' => $this->result['accepted'] ?? [],
            'errors' => $this->result['errors'] ?? [],
            'devices' => $this->whenLoaded('devices', fn () => $this->devices->pluck('snapshot')->values()->all()),
        ];
    }
}

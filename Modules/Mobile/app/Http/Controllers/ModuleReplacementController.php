<?php

namespace Modules\Mobile\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Modules\Mobile\Http\Concerns\ApiResponses;
use Modules\Mobile\Http\Requests\ScanModuleReplacementRequest;
use Modules\Mobile\Http\Requests\StoreModuleReplacementRequest;
use Modules\Trade\Enums\ModuleTypeEnum;
use Modules\Trade\Exceptions\ModuleReplacementConflictException;
use Modules\Trade\Services\ModuleReplacementService;

class ModuleReplacementController extends Controller
{
    use ApiResponses;

    public function __construct(private readonly ModuleReplacementService $replacementService) {}

    public function scan(ScanModuleReplacementRequest $request): JsonResponse
    {
        $validated = $request->validated();

        return $this->success($this->replacementService->preview(
            $validated['barcode'],
            ModuleTypeEnum::fromName($validated['new_module']),
        ));
    }

    /**
     * @throws ModuleReplacementConflictException
     * @throws \Throwable
     */
    public function store(StoreModuleReplacementRequest $request): JsonResponse
    {
        $data = $request->validated();
        $data['new_module'] = ModuleTypeEnum::fromName($data['new_module']);
        $replacement = $this->replacementService->create($data);
        $items = $replacement->devices
            ->groupBy(fn ($row): string => $row->from_model_id.':'.$row->to_model_id)
            ->map(fn ($rows): array => [
                'from_item_id' => $rows->first()->from_model_id,
                'to_item_id' => $rows->first()->to_model_id,
                'amount' => $rows->count(),
            ])
            ->values()
            ->all();

        return $this->success([
            'replacement_id' => $replacement->id,
            'device_count' => $replacement->devices->count(),
            'package_count' => $replacement->devices->pluck('device_package_id')->filter()->unique()->count(),
            'items' => $items,
        ], 201);
    }
}

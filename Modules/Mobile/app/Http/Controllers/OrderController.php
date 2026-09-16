<?php

namespace Modules\Mobile\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Modules\Mobile\Http\Concerns\ApiResponses;
use Modules\Mobile\Http\Requests\StoreOrderRequest;
use Modules\Mobile\Services\OrderDraftService;
use Modules\Mobile\Services\SaveRequestService;

class OrderController extends Controller
{
    use ApiResponses;

    public function __construct(
        private readonly OrderDraftService $orderDraftService,
        private readonly SaveRequestService $saveRequests,
    ) {}

    public function store(StoreOrderRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = $this->saveRequests->execute('order', $data, $request->user(), fn (): array => $this->orderDraftService->save($data));

        return $this->success($result, 201);
    }
}

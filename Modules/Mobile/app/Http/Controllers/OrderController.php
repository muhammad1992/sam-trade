<?php

namespace Modules\Mobile\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Modules\Mobile\Http\Concerns\ApiResponses;
use Modules\Mobile\Http\Requests\StoreOrderRequest;
use Modules\Mobile\Services\OrderDraftService;

class OrderController extends Controller
{
    use ApiResponses;

    public function __construct(private readonly OrderDraftService $orderDraftService) {}

    public function store(StoreOrderRequest $request): JsonResponse
    {
        $result = $this->orderDraftService->save($request->validated());

        return $this->success($result, 201);
    }
}

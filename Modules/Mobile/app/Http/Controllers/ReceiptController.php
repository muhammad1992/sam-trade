<?php

namespace Modules\Mobile\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Modules\Mobile\Http\Concerns\ApiResponses;
use Modules\Mobile\Http\Requests\StoreReceiptRequest;
use Modules\Mobile\Services\ReceiptService;

class ReceiptController extends Controller
{
    use ApiResponses;

    public function __construct(private readonly ReceiptService $receiptService) {}

    public function store(StoreReceiptRequest $request): JsonResponse
    {
        $result = $this->receiptService->save($request->validated());

        return $this->success($result, 201);
    }
}

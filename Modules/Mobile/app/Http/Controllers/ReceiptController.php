<?php

namespace Modules\Mobile\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Modules\Mobile\Http\Concerns\ApiResponses;
use Modules\Mobile\Http\Requests\StoreReceiptRequest;
use Modules\Mobile\Services\ReceiptService;
use Modules\Mobile\Services\SaveRequestService;

class ReceiptController extends Controller
{
    use ApiResponses;

    public function __construct(
        private readonly ReceiptService $receiptService,
        private readonly SaveRequestService $saveRequests,
    ) {}

    public function store(StoreReceiptRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = $this->saveRequests->execute('receipt', $data, $request->user(), fn (): array => $this->receiptService->save($data));

        return $this->success($result, 201);
    }
}

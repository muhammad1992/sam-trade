<?php

namespace Modules\Mobile\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Modules\Mobile\Http\Concerns\ApiResponses;
use Modules\Mobile\Http\Requests\BatchScanRequest;
use Modules\Mobile\Http\Requests\ScanRequest;
use Modules\Mobile\Services\ScanService;

class ScanController extends Controller
{
    use ApiResponses;

    public function __construct(private readonly ScanService $scanService) {}

    public function scan(ScanRequest $request): JsonResponse
    {
        return $this->success(
            $this->scanService->scan($request->validated()['barcode'])
        );
    }

    public function batch(BatchScanRequest $request): JsonResponse
    {
        return $this->success([
            'results' => $this->scanService->scanMany($request->validated()['barcodes']),
        ]);
    }
}

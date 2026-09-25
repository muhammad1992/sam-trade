<?php

namespace Modules\Mobile\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Modules\Mobile\Http\Concerns\ApiResponses;
use Modules\Mobile\Http\Requests\CatalogRequest;
use Modules\Mobile\Services\CatalogService;

class CatalogController extends Controller
{
    use ApiResponses;

    public function __construct(private readonly CatalogService $catalog) {}

    public function packages(CatalogRequest $request): JsonResponse
    {
        return $this->success($this->catalog->packages($request->validated()));
    }

    public function devices(CatalogRequest $request): JsonResponse
    {
        return $this->success($this->catalog->devices($request->validated()));
    }
}

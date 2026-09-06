<?php

namespace Modules\Mobile\Http\Controllers;

use App\Enums\RolesEnum;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Mobile\Http\Concerns\ApiResponses;
use Modules\Mobile\Http\Requests\CancelStockConfirmationRequest;
use Modules\Mobile\Http\Requests\ListStockConfirmationsRequest;
use Modules\Mobile\Http\Requests\StoreStockConfirmationRequest;
use Modules\Mobile\Http\Resources\StockConfirmationResource;
use Modules\Trade\Models\StockConfirmation;
use Modules\Trade\Services\StockConfirmationService;

class StockConfirmationController extends Controller
{
    use ApiResponses;

    public function __construct(private readonly StockConfirmationService $confirmations) {}

    public function store(StoreStockConfirmationRequest $request): JsonResponse
    {
        return $this->success($this->confirmations->save($request->validated(), $request->user()), 201);
    }

    public function index(ListStockConfirmationsRequest $request): JsonResponse
    {
        $confirmations = StockConfirmation::query()
            ->when(! $request->user()->hasRole(RolesEnum::DIRECTOR->value), fn ($query) => $query->where('created_by', $request->user()->id))
            ->latest('id')->paginate(25);

        return $this->success([
            'items' => StockConfirmationResource::collection($confirmations->getCollection()),
            'next_page' => $confirmations->hasMorePages() ? $confirmations->currentPage() + 1 : null,
        ]);
    }

    public function show(Request $request, StockConfirmation $stockConfirmation): JsonResponse
    {
        $this->confirmations->authorizeAccess($stockConfirmation, $request->user());

        return $this->success(new StockConfirmationResource($stockConfirmation->load('devices')));
    }

    public function cancel(CancelStockConfirmationRequest $request, StockConfirmation $stockConfirmation): JsonResponse
    {
        $confirmation = $this->confirmations->cancel($stockConfirmation, $request->user(), $request->validated('reason'));

        return $this->success(new StockConfirmationResource($confirmation->load('devices')));
    }
}

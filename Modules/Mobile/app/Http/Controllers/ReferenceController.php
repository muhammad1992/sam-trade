<?php

namespace Modules\Mobile\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Inventory\Models\Warehouse;
use Modules\Mobile\Http\Concerns\ApiResponses;
use Modules\Mobile\Http\Requests\StoreCustomerRequest;
use Modules\Mobile\Http\Resources\CustomerResource;
use Modules\Mobile\Http\Resources\GoodResource;
use Modules\Mobile\Http\Resources\WarehouseResource;
use Modules\Trade\Models\Customer;
use Modules\Trade\Models\Good;

class ReferenceController extends Controller
{
    use ApiResponses;

    public function warehouses(): JsonResponse
    {
        $warehouses = Warehouse::query()->orderBy('id')->get(['id', 'name']);

        return $this->success(WarehouseResource::collection($warehouses));
    }

    public function goods(): JsonResponse
    {
        $goods = Good::query()->orderBy('sort_order')->get(['id', 'name', 'sort_order', 'units_per_package']);

        return $this->success(GoodResource::collection($goods));
    }

    public function customers(Request $request): JsonResponse
    {
        $search = trim((string) $request->query('q', ''));

        $customers = Customer::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'ilike', "%{$search}%")
                        ->orWhere('phone', 'ilike', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->limit(50)
            ->get(['id', 'name', 'phone']);

        return $this->success(CustomerResource::collection($customers));
    }

    public function storeCustomer(StoreCustomerRequest $request): JsonResponse
    {
        $customer = Customer::create($request->validated());

        return $this->success(new CustomerResource($customer), 201);
    }
}

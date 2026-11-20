<?php

namespace Modules\Trade\Livewire;

use Filament\Notifications\Notification;
use Ijpatricio\Mingle\Concerns\InteractsWithMingles;
use Ijpatricio\Mingle\Contracts\HasMingles;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Modules\Cash\Models\Cashbox;
use Modules\Cash\Models\CashboxCategory;
use Modules\Cash\Models\Currency;
use Modules\Cash\Services\CurrencyRateService;
use Modules\Inventory\Models\Warehouse;
use Modules\Trade\Enums\DeviceStatusEnum;
use Modules\Trade\Enums\OrderStatusesEnum;
use Modules\Trade\Filament\Resources\OrderResource\OrderResource;
use Modules\Trade\Filament\Resources\OrderResource\Pages\ListOrders;
use Modules\Trade\Livewire\Concerns\InteractsWithBarcodes;
use Modules\Trade\Models\Customer;
use Modules\Trade\Models\Device;
use Modules\Trade\Models\DevicePackage;
use Modules\Trade\Models\Good;
use Modules\Trade\Models\GoodCategory;
use Modules\Trade\Models\Item;
use Modules\Trade\Models\Order;
use Modules\Trade\Models\OrderItem;
use Modules\Trade\Services\DeviceModelResolver;
use Modules\Trade\Services\DeviceStatusService;

class OrderBarcodeApp extends Component implements HasMingles
{
    use InteractsWithBarcodes;
    use InteractsWithMingles;

    public ?int $orderId = null;

    /**
     * Order whose customer, goods and prices prefill a new sale ("Копировать" in the sales list).
     */
    public ?int $copyFromOrderId = null;

    public function component(): string
    {
        return 'Modules/Trade/resources/js/OrderBarcodeApp/index.js';
    }

    public function mingleData(): array
    {
        $orderData = null;
        if ($this->orderId) {
            $orderData = $this->loadOrder($this->orderId);
        } elseif ($this->copyFromOrderId) {
            $orderData = $this->copyOrder($this->copyFromOrderId);
        }

        $warehouses = Warehouse::query()->orderBy('id')->get(['id', 'name']);

        return [
            'canCreateGood' => auth()->user()?->can('create', Good::class) ?? false,
            'categories' => GoodCategory::query()->orderBy('sort_order')->orderBy('name')->get(['id', 'name'])->toArray(),
            'goods' => Item::query()->with(['currency', 'category'])->orderBy('sort_order')->get()->map(fn (Item $g) => [
                'id' => $g->id,
                'name' => $g->name,
                'category_id' => $g->category_id,
                'category_name' => $g->category?->name,
                'price' => $g->price,
                'cost' => $g->cost,
                'currency_id' => $g->currency_id,
                'currency' => $g->currency?->name ?? '',
                'units_per_package' => $g->units_per_package,
            ])->toArray(),
            'warehouses' => $warehouses->toArray(),
            'currencies' => Currency::query()->get(['id', 'name'])->toArray(),
            'customers' => Customer::query()->orderBy('name')->get(['id', 'name'])->toArray(),
            'cashboxes' => Cashbox::query()->get(['id', 'name', 'category_id'])->toArray(),
            'cashboxCategories' => CashboxCategory::query()->orderBy('name')->get(['id', 'name'])->toArray(),
            'statuses' => OrderStatusesEnum::getAllAsOptions(),
            'defaultWarehouseId' => $warehouses->firstWhere('name', 'Склад Офис Паст')?->id ?? $warehouses->first()?->id,
            'defaultCurrencyId' => Currency::UZS_ID,
            'defaultCashboxId' => Cashbox::DEFAULT_ID,
            'defaultDate' => now()->format('Y-m-d'),
            'orderId' => $this->orderId,
            'orderData' => $orderData,
            'copiedFromOrderId' => $this->orderId ? null : ($orderData['copied_from'] ?? null),
            'urls' => [
                'index' => OrderResource::getUrl('index'),
                'receipt' => $this->orderId ? route('orders.receipt', $this->orderId) : null,
            ],
        ];
    }

    protected function barcodeExportFilePrefix(): string
    {
        return 'order-barcodes';
    }

    public function scanBarcode(DeviceModelResolver $deviceModelResolver, string $barcode): array
    {
        // Katta "C" bilan boshlansa — DevicePackage (korobka)
        if (str_starts_with($barcode, 'C')) {
            return $this->scanPackageBarcode($barcode);
        }

        $device = Device::where('barcode', $barcode)->first();

        if ($device) {
            $item = Item::with('currency')->find($device->model_id);

            return [
                'found' => true,
                'device_id' => $device->id,
                'barcode' => $device->barcode,
                'item_id' => $device->model_id,
                'item_name' => $item?->name ?? '',
                'price' => $item?->price ?? 0,
                'currency_id' => $item?->currency_id,
                'currency' => $item?->currency?->name ?? '',
            ];
        }

        $modelId = $deviceModelResolver->detectModelId($barcode);

        if ($modelId) {
            $item = Item::with('currency')->find($modelId);

            return [
                'found' => false,
                'barcode' => $barcode,
                'item_id' => $modelId,
                'item_name' => $item?->name ?? '',
                'price' => $item?->price ?? 0,
                'currency_id' => $item?->currency_id,
                'currency' => $item?->currency?->name ?? '',
            ];
        }

        return ['found' => false, 'barcode' => $barcode];
    }

    private function scanPackageBarcode(string $barcode): array
    {
        $package = DevicePackage::with('devices')->where('barcode', $barcode)->first();

        if (! $package) {
            return ['found' => false, 'barcode' => $barcode];
        }

        $item = Item::with('currency')->find($package->model_id);
        $deviceBarcodes = $package->devices->pluck('barcode')->implode(', ');
        $deviceCount = $package->devices->count();

        return [
            'found' => true,
            'isPackage' => true,
            'item_id' => $package->model_id,
            'item_name' => $item?->name ?? '',
            'price' => $item?->price ?? 0,
            'currency_id' => $item?->currency_id,
            'currency' => $item?->currency?->name ?? '',
            'barcodes' => $deviceBarcodes,
            'amount' => $deviceCount ?: 1,
        ];
    }

    public function convertPrice(float $price, int $fromCurrencyId, int $toCurrencyId, string $date, ?float $rate = null): float
    {
        return app(CurrencyRateService::class)->convert($price, $fromCurrencyId, $toCurrencyId, $date, $rate);
    }

    /**
     * To'lov yoki qaytim qatoridagi kurs maydonining boshlang'ich qiymati
     */
    public function usdRate(string $date): ?float
    {
        return app(CurrencyRateService::class)->usdRate($date);
    }

    /**
     * Order formni tark etmasdan yangi mijoz yaratish (Filament createOptionForm bilan parity).
     *
     * @param  array<string, mixed>  $data
     * @return array{success: bool, message?: string, customer?: array{id: int, name: string}}
     */
    public function createCustomer(array $data): array
    {
        $validator = Validator::make($data, [
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string'],
            'note' => ['nullable', 'string'],
            'status' => ['boolean'],
        ]);

        if ($validator->fails()) {
            return ['success' => false, 'message' => $validator->errors()->first()];
        }

        $customer = Customer::create([
            'name' => $data['name'],
            'phone' => $data['phone'] ?? null,
            'email' => $data['email'] ?? null,
            'address' => $data['address'] ?? null,
            'note' => $data['note'] ?? null,
            'status' => $data['status'] ?? true,
        ]);

        return [
            'success' => true,
            'customer' => ['id' => $customer->id, 'name' => $customer->name],
        ];
    }

    /**
     * Order formni tark etmasdan yangi tovar (Item) yaratish (Filament createOptionForm bilan parity).
     *
     * @param  array<string, mixed>  $data
     * @return array{success: bool, message?: string, good?: array<string, mixed>}
     */
    public function createItem(array $data): array
    {
        $this->authorize('create', Good::class);

        $validator = Validator::make($data, [
            'name' => ['required', 'string', 'max:255'],
            'category_id' => ['nullable', 'integer', 'exists:good_categories,id'],
            'currency_id' => ['required', 'integer', 'exists:currencies,id'],
            'cost' => ['nullable', 'numeric', 'min:0'],
            'price' => ['nullable', 'numeric', 'min:0'],
            'sort_order' => ['nullable', 'integer'],
            'units_per_package' => ['nullable', 'integer', 'min:1'],
            'status' => ['boolean'],
        ]);

        if ($validator->fails()) {
            return ['success' => false, 'message' => $validator->errors()->first()];
        }

        $item = Item::create([
            'name' => $data['name'],
            'category_id' => $data['category_id'] ?? null,
            'currency_id' => (int) $data['currency_id'],
            'cost' => (float) ($data['cost'] ?? 0),
            'price' => (float) ($data['price'] ?? 0),
            'sort_order' => (int) ($data['sort_order'] ?? 1000),
            'units_per_package' => filled($data['units_per_package'] ?? null) ? (int) $data['units_per_package'] : null,
            'status' => $data['status'] ?? true,
        ]);

        $item->load(['currency', 'category']);

        return [
            'success' => true,
            'good' => [
                'id' => $item->id,
                'name' => $item->name,
                'category_id' => $item->category_id,
                'category_name' => $item->category?->name,
                'price' => $item->price,
                'cost' => $item->cost,
                'currency_id' => $item->currency_id,
                'currency' => $item->currency?->name ?? '',
                'units_per_package' => $item->units_per_package,
            ],
        ];
    }

    public function save(array $data): array
    {
        try {
            $result = DB::transaction(function () use ($data) {
                $orderData = [
                    'date' => $data['date'],
                    'customer_id' => $data['customer_id'] ?: null,
                    'warehouse_id' => $data['warehouse_id'],
                    'currency_id' => $data['currency_id'],
                    'status' => $data['status'] ?? OrderStatusesEnum::NEW->value,
                    'discount' => (float) ($data['discount'] ?? 0),
                    'note' => $data['note'] ?? null,
                    'delivery_information' => filled($data['delivery_information'] ?? null) ? $data['delivery_information'] : null,
                ];

                $submittedBarcodes = collect();
                foreach ($data['items'] ?? [] as $itemData) {
                    $barcodes = $this->parseBarcodes($itemData['barcodes'] ?? '');
                    if (count($barcodes) > (float) ($itemData['amount'] ?? 1)) {
                        throw ValidationException::withMessages([
                            'items' => 'Количество заводских номеров не может превышать количество товара.',
                        ]);
                    }
                    $submittedBarcodes = $submittedBarcodes->merge($barcodes);
                }
                if ($submittedBarcodes->count() !== $submittedBarcodes->unique()->count()) {
                    throw ValidationException::withMessages(['items' => 'Один заводской номер нельзя добавить в несколько строк.']);
                }

                $order = ! empty($data['order_id'])
                    ? Order::query()->lockForUpdate()->findOrFail($data['order_id'])
                    : null;
                $previousDeviceIds = $order === null ? [] : Device::query()
                    ->whereHas('orderItems', fn ($query) => $query->where('order_id', $order->id))
                    ->pluck('id')->all();
                $devicesByBarcode = Device::query()->whereIn('barcode', $submittedBarcodes)
                    ->orderBy('id')->lockForUpdate()->get()->keyBy('barcode');
                $historicalDeviceIds = [];
                foreach ($submittedBarcodes as $barcode) {
                    $device = $devicesByBarcode->get($barcode);
                    if ($device === null) {
                        throw ValidationException::withMessages(['devices' => "Устройство {$barcode} не найдено. Сначала подтвердите наличие."]);
                    }
                    if ($order !== null && in_array($device->id, $previousDeviceIds, true)
                        && $device->active_order_id !== $order->id) {
                        $historicalDeviceIds[] = $device->id;

                        continue;
                    }
                    $ownedByThisOrder = $order !== null && $device->active_order_id === $order->id;
                    if ($device->status !== DeviceStatusEnum::InStock
                        && ! ($ownedByThisOrder && in_array($device->status, [DeviceStatusEnum::Reserved, DeviceStatusEnum::Sold], true))) {
                        throw ValidationException::withMessages(['devices' => "Устройство {$barcode} недоступно для продажи."]);
                    }
                }

                $statusService = app(DeviceStatusService::class);
                if ($order !== null) {
                    $removedDeviceIds = array_values(array_diff($previousDeviceIds, $devicesByBarcode->modelKeys()));
                    if ($removedDeviceIds !== []) {
                        $statusService->detachFromOrder($order, $removedDeviceIds, 'order-selection-removed');
                    }
                    $order->update($orderData);
                    $order->items()->delete();
                    $order->payments()->delete();
                    $order->changes()->delete();
                } else {
                    $order = Order::create($orderData);
                }

                /** @var array<int, OrderItem> $orderItemsByModel */
                $orderItemsByModel = [];
                /** @var list<array{order_item: OrderItem, item_data: array<string, mixed>}> $orderItemRows */
                $orderItemRows = [];

                // Avval barcha yuborilgan qatorlarni yaratamiz. Shunda ko'chiriladigan
                // qurilma uchun mos Товар qatori mavjud bo'lsa, o'sha qator ishlatiladi.
                foreach ($data['items'] ?? [] as $itemData) {
                    if (empty($itemData['item_id'])) {
                        continue;
                    }

                    $itemId = (int) $itemData['item_id'];
                    $orderItem = $order->items()->create([
                        'item_id' => $itemId,
                        'amount' => (float) ($itemData['amount'] ?? 1),
                        'price' => (float) ($itemData['price'] ?? 0),
                        'warehouse_id' => $itemData['warehouse_id'] ?? $data['warehouse_id'],
                    ]);

                    $orderItemsByModel[$itemId] ??= $orderItem;
                    $orderItemRows[] = [
                        'order_item' => $orderItem,
                        'item_data' => $itemData,
                    ];
                }

                $catalogItemIds = collect($orderItemRows)
                    ->pluck('item_data.item_id')
                    ->merge($devicesByBarcode->pluck('model_id'))
                    ->map(static fn ($itemId): int => (int) $itemId)
                    ->unique()
                    ->values();
                $catalogItems = Item::query()
                    ->with('currency')
                    ->whereIn('id', $catalogItemIds)
                    ->get()
                    ->keyBy('id');
                $regrouped = [];

                foreach ($orderItemRows as $row) {
                    $sourceOrderItem = $row['order_item'];
                    $itemData = $row['item_data'];
                    $requestedItemId = (int) $itemData['item_id'];
                    $barcodeList = $this->parseBarcodes($itemData['barcodes'] ?? '');

                    foreach ($barcodeList as $barcode) {
                        $device = $devicesByBarcode->get($barcode);

                        $actualItemId = (int) $device->model_id;

                        if ($actualItemId === $requestedItemId) {
                            $sourceOrderItem->devices()->syncWithoutDetaching([$device->id]);

                            continue;
                        }

                        $sourceOrderItem->update([
                            'amount' => max(0, (float) $sourceOrderItem->amount - 1),
                        ]);

                        $targetGood = $catalogItems->get($actualItemId);

                        if ($targetGood === null) {
                            throw new \RuntimeException("Товар $actualItemId не найден");
                        }

                        $targetOrderItem = $orderItemsByModel[$actualItemId] ?? null;

                        if ($targetOrderItem === null) {
                            $targetOrderItem = $order->items()->create([
                                'item_id' => $actualItemId,
                                'amount' => 1,
                                'price' => $this->convertPrice(
                                    (float) $targetGood->price,
                                    (int) ($targetGood->currency_id ?? $data['currency_id']),
                                    (int) $data['currency_id'],
                                    (string) $data['date'],
                                ),
                                'warehouse_id' => $itemData['warehouse_id'] ?? $data['warehouse_id'],
                            ]);
                            $orderItemsByModel[$actualItemId] = $targetOrderItem;
                        } else {
                            $targetOrderItem->update([
                                'amount' => (float) $targetOrderItem->amount + 1,
                            ]);
                        }

                        $targetOrderItem->devices()->syncWithoutDetaching([$device->id]);
                        $sourceGood = $catalogItems->get($requestedItemId);
                        $regrouped[] = sprintf(
                            '%s (%s → %s)',
                            $barcode,
                            $sourceGood?->name ?? (string) $requestedItemId,
                            $targetGood->name,
                        );
                    }
                }

                $operationKey = 'web-order:'.Str::uuid();
                foreach ($devicesByBarcode->sortBy('id') as $device) {
                    if (in_array($device->id, $historicalDeviceIds, true)) {
                        continue;
                    }
                    $device->refresh();
                    if ($device->active_order_id !== $order->id) {
                        $statusService->reserve($device, $order, $operationKey.':reserve');
                    }
                    if ($order->status === OrderStatusesEnum::COMPLETED && $device->refresh()->status === DeviceStatusEnum::Reserved) {
                        $statusService->sell($device, $order, $operationKey.':sell');
                    }
                }

                // Payments
                foreach ($data['payments'] ?? [] as $paymentData) {
                    if (empty($paymentData['amount'])) {
                        continue;
                    }
                    $order->payments()->create([
                        'date' => $paymentData['date'] ?? $data['date'],
                        'amount' => (float) $paymentData['amount'],
                        'currency_id' => $paymentData['currency_id'] ?? $data['currency_id'],
                        'cashbox_id' => $paymentData['cashbox_id'] ?? Cashbox::DEFAULT_ID,
                        'exchange_rate' => $this->enteredRate($paymentData),
                    ]);
                }

                // Changes (sdacha)
                foreach ($data['changes'] ?? [] as $changeData) {
                    if (empty($changeData['amount'])) {
                        continue;
                    }
                    $changeDate = $changeData['date'] ?? $data['date'];
                    $changeCurrencyId = (int) ($changeData['currency_id'] ?? $data['currency_id']);
                    $changeRate = $this->enteredRate($changeData);
                    $order->changes()->create([
                        'date' => $changeDate,
                        'amount' => (float) $changeData['amount'],
                        'amount_uzs' => $this->convertPrice((float) $changeData['amount'], $changeCurrencyId, Currency::UZS_ID, (string) $changeDate, $changeRate),
                        'currency_id' => $changeCurrencyId,
                        'cashbox_id' => $changeData['cashbox_id'] ?? Cashbox::DEFAULT_ID,
                        'exchange_rate' => $changeRate,
                    ]);
                }

                return [
                    'order' => $order,
                    'regrouped' => $regrouped,
                ];
            });

            Notification::make()
                ->title('Заказ сохранен!')
                ->success()
                ->send();

            if ($result['regrouped'] !== []) {
                Notification::make()
                    ->title('Устройства перенесены: '.implode(', ', $result['regrouped']))
                    ->warning()
                    ->send();
            }

            $order = $result['order'];
            $tabKey = ListOrders::getTabKeyForStatus($order->status);

            $this->redirect(
                OrderResource::getUrl('index', filled($tabKey) ? ['tab' => $tabKey] : []),
            );

            return ['success' => true, 'message' => 'Заказ сохранен!', 'order_id' => $order->id, 'redirect' => true];
        } catch (\Exception $e) {
            return ['success' => false, 'message' => 'Ошибка: '.$e->getMessage()];
        }
    }

    /**
     * @return list<string>
     */
    private function parseBarcodes(mixed $barcodes): array
    {
        $barcodeString = is_array($barcodes)
            ? implode(',', array_map('strval', $barcodes))
            : (string) $barcodes;

        return array_values(array_unique(array_filter(
            array_map('trim', explode(',', $barcodeString)),
            static fn (string $barcode): bool => $barcode !== '',
        )));
    }

    /**
     * Qatorda qo'lda kiritilgan kurs; bo'sh bo'lsa null (saqlashda jadval kursi yoziladi)
     *
     * @param  array<string, mixed>  $row
     */
    private function enteredRate(array $row): ?float
    {
        $rate = (float) ($row['exchange_rate'] ?? 0);

        return $rate > 0 ? $rate : null;
    }

    /**
     * A new sale prefilled from an existing one. Payments, change and device barcodes are not copied:
     * the money belongs to the original sale and a device can be sold only once.
     *
     * @return array<string, mixed>|null
     */
    private function copyOrder(int $orderId): ?array
    {
        $order = Order::query()->find($orderId);

        if ($order === null || ! auth()->user()?->can('view', $order)) {
            return null;
        }

        $orderData = $this->loadOrder($orderId);

        return [
            ...$orderData,
            'id' => null,
            'copied_from' => $order->id,
            'date' => now()->format('Y-m-d'),
            'status' => OrderStatusesEnum::NEW->value,
            'items' => array_map(fn (array $item): array => [...$item, 'barcodes' => ''], $orderData['items']),
            'payments' => [],
            'changes' => [],
        ];
    }

    private function loadOrder(int $orderId): ?array
    {
        $order = Order::with(['items.devices', 'items.item', 'items.warehouse', 'payments', 'changes'])->find($orderId);

        if (! $order) {
            return null;
        }

        return [
            'id' => $order->id,
            'date' => $order->date->format('Y-m-d'),
            'customer_id' => $order->customer_id,
            'warehouse_id' => $order->warehouse_id,
            'currency_id' => $order->currency_id,
            'status' => $order->status->value,
            'discount' => $order->discount,
            'note' => $order->note,
            'delivery_information' => $order->delivery_information,
            'items' => $order->items->map(fn ($item) => [
                'item_id' => $item->item_id,
                'item_name' => $item->item?->name ?? '',
                'amount' => $item->amount,
                'price' => $item->price,
                'warehouse_id' => $item->warehouse_id,
                'barcodes' => $item->devices->pluck('barcode')->implode(', '),
            ])->toArray(),
            'payments' => $order->payments->map(fn ($p) => [
                'date' => $p->date->format('Y-m-d'),
                'amount' => $p->amount,
                'currency_id' => $p->currency_id,
                'cashbox_id' => $p->cashbox_id,
                'exchange_rate' => $p->exchange_rate,
            ])->toArray(),
            'changes' => $order->changes->map(fn ($c) => [
                'date' => $c->date->format('Y-m-d'),
                'amount' => $c->amount,
                'currency_id' => $c->currency_id,
                'cashbox_id' => $c->cashbox_id,
                'exchange_rate' => $c->exchange_rate,
            ])->toArray(),
        ];
    }
}

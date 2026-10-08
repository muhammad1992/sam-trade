<?php

namespace Modules\Trade\Livewire;

use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Enums\PaginationMode;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Modules\Trade\Enums\DeviceStatusEnum;
use Modules\Trade\Filament\Resources\OrderResource\OrderResource;
use Modules\Trade\Models\Customer;
use Modules\Trade\Models\Device;
use Modules\Trade\Models\Good;
use Modules\Trade\Models\Order;
use Modules\Trade\Models\OrderItem;
use Modules\Trade\Models\OrderItemDevice;
use Modules\Trade\Services\CustomerSoldDevicesService;

class CustomerSoldDevicesTable extends Component implements HasActions, HasSchemas, HasTable
{
    use InteractsWithActions;
    use InteractsWithSchemas;
    use InteractsWithTable;

    #[Locked]
    public int $customerId;

    protected CustomerSoldDevicesService $soldDevices;

    public function boot(CustomerSoldDevicesService $soldDevices): void
    {
        $this->soldDevices = $soldDevices;
    }

    public function mount(int $customerId): void
    {
        $this->customerId = $customerId;
        $this->authorizeCustomer();
    }

    public function hydrate(): void
    {
        $this->authorizeCustomer();
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => $this->soldDevices->query($this->customerId))
            ->queryStringIdentifier('customerSoldDevices')
            ->paginationMode(PaginationMode::Default)
            ->columns([
                TextColumn::make('device.factory_number')
                    ->label('Заводской номер')
                    ->copyable()
                    ->searchable()
                    ->forceSearchCaseInsensitive(),
                TextColumn::make('orderItem.item.name')
                    ->label('Товар')
                    ->wrap()
                    ->searchable()
                    ->forceSearchCaseInsensitive(),
                TextColumn::make('orderItem.order.date')
                    ->label('Дата продажи')
                    ->date('d.m.Y')
                    ->sortable(),
                TextColumn::make('orderItem.order_id')
                    ->label('Продажа')
                    ->formatStateUsing(fn (int $state): string => '№ '.$state)
                    ->url(fn (OrderItemDevice $record): string => OrderResource::getUrl('view', ['record' => $record->orderItem->order_id]))
                    ->openUrlInNewTab(),
                TextColumn::make('device.status')
                    ->label('Текущий статус')
                    ->badge()
                    ->formatStateUsing(fn (DeviceStatusEnum $state): string => $state->label())
                    ->color(fn (DeviceStatusEnum $state): string => $state->color())
                    ->description(function (OrderItemDevice $record): ?string {
                        $names = $this->soldDevices->otherCustomerNames($record, $this->customerId);

                        return $names === [] ? null : 'Есть продажа другому клиенту: '.implode(', ', $names);
                    })
                    ->wrap(),
            ])
            ->filters([
                SelectFilter::make('item_id')
                    ->label('Товар')
                    ->options(fn (): array => Good::query()
                        ->whereIn('id', OrderItem::query()
                            ->select('item_id')
                            ->whereIn('id', $this->soldDevices->query($this->customerId)->select('order_item_id')))
                        ->orderBy('name')->pluck('name', 'id')->all())
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when(filled($data['value'] ?? null), fn (Builder $query): Builder => $query
                            ->whereHas('orderItem', fn (Builder $query): Builder => $query->where('item_id', $data['value'])))),
                Filter::make('sale_date')
                    ->label('Дата продажи')
                    ->schema([
                        DatePicker::make('from')->label('Дата продажи: с'),
                        DatePicker::make('until')->label('Дата продажи: по'),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->whereHas('orderItem.order', fn (Builder $query): Builder => $query
                            ->when(filled($data['from'] ?? null), fn (Builder $query): Builder => $query->whereDate('date', '>=', $data['from']))
                            ->when(filled($data['until'] ?? null), fn (Builder $query): Builder => $query->whereDate('date', '<=', $data['until'])))),
                Filter::make('factory_numbers')
                    ->label('Заводские номера')
                    ->schema([
                        Textarea::make('numbers')
                            ->label('Заводские номера')
                            ->rows(4)
                            ->helperText('Разделяйте номера пробелами, строками, запятыми или точками с запятой.'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        $numbers = $this->soldDevices->parseFactoryNumbers($data['numbers'] ?? '');

                        return $query->when($numbers !== [], fn (Builder $query): Builder => $query
                            ->whereHas('device', fn (Builder $query): Builder => $query->whereIn('factory_number', $numbers)));
                    }),
            ])
            ->deferFilters(false)
            ->splitSearchTerms(false)
            ->defaultSort(function (Builder $query): Builder {
                $orderId = OrderItem::query()->select('order_id')
                    ->whereColumn('order_items.id', 'order_item_devices.order_item_id');

                return $query
                    ->orderBy(Order::query()->select('date')->where('id', clone $orderId), 'desc')
                    ->orderBy($orderId, 'desc')
                    ->orderBy('order_item_devices.id', 'desc');
            });
    }

    /** @return array{total: float, with_number: int, without_number: float} */
    #[Computed]
    public function summary(): array
    {
        return $this->soldDevices->summary($this->customerId);
    }

    /** @return array{total: int, found: int, missing: list<string>} */
    #[Computed]
    public function factoryNumberResults(): array
    {
        $numbers = $this->soldDevices->parseFactoryNumbers($this->getTableFilterState('factory_numbers')['numbers'] ?? '');

        if ($numbers === []) {
            return ['total' => 0, 'found' => 0, 'missing' => []];
        }

        $found = Device::query()
            ->whereIn('id', $this->getFilteredTableQuery()->select('device_id'))
            ->pluck('factory_number')->all();
        $missing = array_values(array_diff($numbers, $found));

        return ['total' => count($numbers), 'found' => count($numbers) - count($missing), 'missing' => $missing];
    }

    public function render(): View
    {
        return view('trade::livewire.customer-sold-devices-table');
    }

    private function authorizeCustomer(): void
    {
        Gate::authorize('view', Customer::query()->findOrFail($this->customerId));
    }
}

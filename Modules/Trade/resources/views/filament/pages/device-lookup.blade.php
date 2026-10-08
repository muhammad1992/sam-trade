<x-filament-panels::page>
    <div class="flex flex-col gap-6 text-sm text-gray-950 dark:text-white">
        <x-filament::section>
            <form wire:submit="search" class="flex flex-col gap-3 sm:flex-row sm:items-start">
                <div class="flex-1">
                    <label for="device-lookup-query" class="sr-only">Заводской номер или штрих-код коробки</label>
                    <x-filament::input.wrapper>
                        <x-filament::input
                            id="device-lookup-query"
                            wire:model="query"
                            wire:keydown.enter.prevent="search"
                            placeholder="Заводской номер или штрих-код коробки"
                            data-barcode-scan-target="true"
                            maxlength="255"
                            autocomplete="off"
                            autofocus
                        />
                        <x-slot name="suffix">
                            <x-filament::icon-button
                                type="button"
                                icon="heroicon-o-qr-code"
                                label="Сканировать камерой"
                                onclick="window.SamBarcodeScanner && window.SamBarcodeScanner.open(function (code) { window.SamScan && window.SamScan.deliver(code); })"
                            />
                        </x-slot>
                    </x-filament::input.wrapper>
                    @error('query')
                        <p class="text-danger-600 dark:text-danger-400">{{ $message }}</p>
                    @enderror
                </div>
                <x-filament::button type="submit" wire:loading.attr="disabled" wire:target="search,open">
                    Поиск
                </x-filament::button>
            </form>
        </x-filament::section>

        @php
            $result = $this->result;
        @endphp

        @if ($result === null)
            <p class="text-gray-500 dark:text-gray-400">Введите заводской номер или отсканируйте штрих-код устройства / коробки.</p>
        @elseif ($result['type'] === 'not_found')
            <x-filament::section heading="Ничего не найдено">
                @if ($result['detected_good'] !== null)
                    <p>По штрихкоду это {{ $result['detected_good']->name }}, но устройство не зарегистрировано.</p>
                @else
                    <p class="text-gray-500 dark:text-gray-400">Проверьте заводской номер или штрих-код коробки.</p>
                @endif
            </x-filament::section>
        @elseif ($result['type'] === 'candidates')
            @if ($result['limit_reached'])
                <p class="text-gray-500 dark:text-gray-400">Показано не более 20 устройств и 20 коробок — уточните запрос.</p>
            @endif
            @if ($result['devices']->isNotEmpty())
                <x-filament::section heading="Устройства">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left">
                            <thead class="text-gray-500 dark:text-gray-400"><tr>
                                <th class="p-3">Заводской номер</th><th class="p-3">Товар</th><th class="p-3">Статус</th><th class="p-3">Коробка</th>
                            </tr></thead>
                            <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                                @foreach ($result['devices'] as $device)
                                    <tr wire:key="candidate-device-{{ $device->id }}" wire:click="open(@js($device->barcode), 'device')" class="cursor-pointer hover:bg-gray-50 dark:hover:bg-white/5">
                                        <td class="p-3"><x-filament::link tag="button" type="button" :wire:click.stop="'open(' . \Illuminate\Support\Js::from($device->barcode) . ', ' . \Illuminate\Support\Js::from('device') . ')'">{{ $device->factory_number ?: $device->barcode }}</x-filament::link></td>
                                        <td class="p-3">{{ $device->model?->name ?? '—' }}</td>
                                        <td class="p-3"><x-filament::badge :color="$device->status->color()">{{ $device->status->label() }}</x-filament::badge></td>
                                        <td class="p-3">{{ $device->package?->barcode ?? 'Без коробки' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </x-filament::section>
            @endif
            @if ($result['packages']->isNotEmpty())
                <x-filament::section heading="Коробки">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left">
                            <thead class="text-gray-500 dark:text-gray-400"><tr>
                                <th class="p-3">Штрих-код</th><th class="p-3">Товар</th><th class="p-3">Устройств</th>
                            </tr></thead>
                            <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                                @foreach ($result['packages'] as $package)
                                    <tr wire:key="candidate-package-{{ $package->id }}" wire:click="open(@js($package->barcode), 'package')" class="cursor-pointer hover:bg-gray-50 dark:hover:bg-white/5">
                                        <td class="p-3"><x-filament::link tag="button" type="button" :wire:click.stop="'open(' . \Illuminate\Support\Js::from($package->barcode) . ', ' . \Illuminate\Support\Js::from('package') . ')'">{{ $package->barcode }}</x-filament::link></td>
                                        <td class="p-3">{{ $package->good?->name ?? '—' }}</td>
                                        <td class="p-3">{{ $package->devices_count }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </x-filament::section>
            @endif
        @elseif ($result['type'] === 'device')
            @php
                $device = $result['device'];
                $receipt = $this->receipt;
                $sale = $this->sale;
            @endphp
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <x-filament::section heading="Устройство">
                    <dl class="grid grid-cols-1 gap-3">
                        <div><dt class="text-gray-500 dark:text-gray-400">Заводской номер</dt><dd class="break-all font-medium">{{ $device->factory_number ?? '—' }}</dd></div>
                        @if ($device->barcode !== $device->factory_number)
                            <div><dt class="text-gray-500 dark:text-gray-400">Штрих-код</dt><dd class="break-all">{{ $device->barcode }}</dd></div>
                        @endif
                        <div><dt class="text-gray-500 dark:text-gray-400">Товар</dt><dd>{{ $device->model?->name ?? '—' }}</dd></div>
                        <div><dt class="text-gray-500 dark:text-gray-400">Статус устройства</dt><dd><x-filament::badge :color="$device->status->color()">{{ $device->status->label() }}</x-filament::badge></dd></div>
                        <div><dt class="text-gray-500 dark:text-gray-400">Коробка</dt><dd>
                            @if ($device->package !== null)
                                <x-filament::link tag="button" type="button" :wire:click="'open(' . \Illuminate\Support\Js::from($device->package->barcode) . ', ' . \Illuminate\Support\Js::from('package') . ')'">{{ $device->package->barcode }}</x-filament::link>
                            @else
                                Без коробки
                            @endif
                        </dd></div>
                        <div><dt class="text-gray-500 dark:text-gray-400">Контейнер</dt><dd>{{ $device->package?->container_number ?: '—' }}</dd></div>
                    </dl>
                </x-filament::section>
                @if ($receipt !== null)
                    <x-filament::section heading="Приход">
                        <dl class="grid grid-cols-1 gap-3">
                            <div><dt class="text-gray-500 dark:text-gray-400">Дата прихода</dt><dd>{{ $receipt['source']->date?->format('d.m.Y') ?? '—' }}</dd></div>
                            <div><dt class="text-gray-500 dark:text-gray-400">Склад</dt><dd>{{ $receipt['source']->warehouse?->name ?? '—' }}</dd></div>
                            <div><dt class="text-gray-500 dark:text-gray-400">Принял</dt><dd>{{ $receipt['actor_name'] ?? '—' }}</dd></div>
                            <div><dt class="text-gray-500 dark:text-gray-400">Время операции</dt><dd>{{ $receipt['at']?->format('d.m.Y H:i:s') ?? '—' }}</dd></div>
                        </dl>
                        @if ($url = $this->documentUrl($receipt['source']))
                            <x-slot name="footer"><x-filament::link :href="$url">Открыть приход</x-filament::link></x-slot>
                        @endif
                    </x-filament::section>
                @endif
                @if ($sale !== null)
                    <x-filament::section heading="Продажа">
                        <dl class="grid grid-cols-1 gap-3">
                            <div><dt class="text-gray-500 dark:text-gray-400">Клиент</dt><dd>{{ $sale['source']->customer?->name ?? '—' }}</dd></div>
                            <div><dt class="text-gray-500 dark:text-gray-400">Дата продажи</dt><dd>{{ $sale['source']->date?->format('d.m.Y') ?? '—' }}</dd></div>
                            <div><dt class="text-gray-500 dark:text-gray-400">Статус</dt><dd><x-filament::badge :color="$device->status->color()">{{ $device->status->label() }}</x-filament::badge></dd></div>
                            <div><dt class="text-gray-500 dark:text-gray-400">Продал</dt><dd>{{ $sale['actor_name'] ?? '—' }}</dd></div>
                            <div><dt class="text-gray-500 dark:text-gray-400">Время операции</dt><dd>{{ $sale['at']?->format('d.m.Y H:i:s') ?? '—' }}</dd></div>
                        </dl>
                        @if ($url = $this->documentUrl($sale['source']))
                            <x-slot name="footer"><x-filament::link :href="$url">Открыть заказ</x-filament::link></x-slot>
                        @endif
                    </x-filament::section>
                @endif
            </div>
            <x-filament::section heading="История устройства">
                <div class="overflow-x-auto">
                    <table class="w-full text-left">
                        <thead class="text-gray-500 dark:text-gray-400"><tr>
                            <th class="p-3">Дата и время</th><th class="p-3">Действие</th><th class="p-3">Документ / детали</th><th class="p-3">Статус</th><th class="p-3">Пользователь</th>
                        </tr></thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            @forelse ($this->history as $index => $row)
                                <tr wire:key="history-{{ $device->id }}-{{ $index }}" @class(['opacity-60' => $row['cancelled_at'] !== null])>
                                    <td class="p-3 whitespace-nowrap">{{ $row['at']->format('d.m.Y H:i:s') }}</td>
                                    <td class="p-3"><div class="flex flex-col items-start gap-2">
                                        <span>{{ $row['label'] }}</span>
                                        @if ($row['is_legacy'])<x-filament::badge color="gray">до ввода истории</x-filament::badge>@endif
                                        @if ($row['cancelled_at'] !== null)
                                            <x-filament::badge color="gray">Отменено</x-filament::badge>
                                            <span class="text-xs">{{ $row['cancelled_at']->format('d.m.Y H:i:s') }} · {{ $row['cancelled_by_name'] ?? '—' }}</span>
                                            @if ($row['cancellation_reason'])<span class="text-xs">{{ $row['cancellation_reason'] }}</span>@endif
                                        @endif
                                    </div></td>
                                    <td class="p-3"><div class="flex flex-col items-start gap-2">
                                        @if ($row['source'] !== null && in_array($row['type'], ['receipt', 'reservation', 'sale', 'release', 'return', 'placement'], true))
                                            @if ($url = $this->documentUrl($row['source']))
                                                <x-filament::link :href="$url">{{ $row['label'] }} #{{ $row['source']->getKey() }}</x-filament::link>
                                            @else
                                                <span>{{ $row['label'] }} #{{ $row['source']->getKey() }}</span>
                                            @endif
                                            @if ($row['document_date'])<span>{{ $row['document_date']->format('d.m.Y') }}</span>@endif
                                        @endif
                                        <span>{{ $row['details'] ?? '—' }}</span>
                                        @if ($row['source_deleted'])<x-filament::badge color="gray">документ удалён</x-filament::badge>@endif
                                    </div></td>
                                    <td class="p-3">{{ $row['status_from']?->label() ?? '—' }} → {{ $row['status_to']?->label() ?? '—' }}</td>
                                    <td class="p-3">{{ $row['actor_name'] ?? '—' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="p-3 text-gray-500 dark:text-gray-400">История отсутствует.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-filament::section>
        @elseif ($result['type'] === 'package')
            @php
                $package = $result['package'];
            @endphp
            <x-filament::section heading="Коробка">
                <dl class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    <div><dt class="text-gray-500 dark:text-gray-400">Штрих-код</dt><dd class="break-all font-medium">{{ $package->barcode }}</dd></div>
                    <div><dt class="text-gray-500 dark:text-gray-400">Товар</dt><dd>{{ $package->good?->name ?? '—' }}</dd></div>
                    <div><dt class="text-gray-500 dark:text-gray-400">Контейнер</dt><dd>{{ $package->container_number ?: '—' }}</dd></div>
                    <div><dt class="text-gray-500 dark:text-gray-400">Устройств</dt><dd>{{ $package->devices->count() }}@if ($package->good?->units_per_package) / {{ $package->good->units_per_package }}@endif</dd></div>
                    <div class="sm:col-span-2"><dt class="text-gray-500 dark:text-gray-400">Примечание</dt><dd class="whitespace-pre-wrap">{{ $package->note ?: '—' }}</dd></div>
                </dl>
                <div class="flex flex-wrap gap-2 pt-4">
                    @foreach ($package->devices->groupBy(fn (\Modules\Trade\Models\Device $device): int => $device->status->value) as $devices)
                        <x-filament::badge :color="$devices->first()->status->color()">{{ $devices->first()->status->label() }} {{ $devices->count() }}</x-filament::badge>
                    @endforeach
                </div>
                @if ($url = $this->documentUrl($package))
                    <x-slot name="footer"><x-filament::link :href="$url">Открыть коробку</x-filament::link></x-slot>
                @endif
            </x-filament::section>
            <x-filament::section heading="Устройства">
                <div class="overflow-x-auto">
                    <table class="w-full text-left">
                        <thead class="text-gray-500 dark:text-gray-400"><tr>
                            <th class="p-3">Заводской номер</th><th class="p-3">Товар</th><th class="p-3">Статус</th><th class="p-3">Дата прихода</th><th class="p-3">Клиент</th><th class="p-3">Дата продажи</th>
                        </tr></thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            @forelse ($package->devices as $device)
                                <tr wire:key="package-device-{{ $device->id }}" wire:click="open(@js($device->barcode), 'device')" class="cursor-pointer hover:bg-gray-50 dark:hover:bg-white/5">
                                    <td class="p-3"><x-filament::link tag="button" type="button" :wire:click.stop="'open(' . \Illuminate\Support\Js::from($device->barcode) . ', ' . \Illuminate\Support\Js::from('device') . ')'">{{ $device->factory_number ?: $device->barcode }}</x-filament::link></td>
                                    <td class="p-3">{{ $device->model?->name ?? '—' }}</td>
                                    <td class="p-3"><x-filament::badge :color="$device->status->color()">{{ $device->status->label() }}</x-filament::badge></td>
                                    <td class="p-3 whitespace-nowrap">{{ $device->receipts->first()?->date?->format('d.m.Y') ?? '—' }}</td>
                                    <td class="p-3">{{ $device->activeOrder?->customer?->name ?? '—' }}</td>
                                    <td class="p-3 whitespace-nowrap">{{ $device->activeOrder?->date?->format('d.m.Y') ?? '—' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="p-3 text-gray-500 dark:text-gray-400">В коробке нет устройств.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-filament::section>
        @endif
    </div>
</x-filament-panels::page>

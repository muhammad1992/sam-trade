@php
    $ledgers = $this->debtLedgers;
@endphp

@if($ledgers->count() > 0)
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="border-b dark:border-gray-700">
                    <th class="px-3 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Дата</th>
                    <th class="px-3 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Тип</th>
                    <th class="px-3 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Описание</th>
                    <th class="px-3 py-2 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Сумма</th>
                    <th class="px-3 py-2 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Долг</th>
                    <th class="px-3 py-2 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Предоплата</th>
                    <th class="px-3 py-2 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Валюта</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                @foreach($ledgers as $ledger)
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-800 @if($ledger->order_id || $ledger->payment_id) cursor-pointer @endif"
                        @if($ledger->order_id)
                            onclick="window.location.href='{{ \Modules\Trade\Filament\Resources\OrderResource\OrderResource::getUrl('view', ['record' => $ledger->order_id]) }}'"
                        @elseif($ledger->payment_id)
                            onclick="window.location.href='{{ \Modules\Trade\Filament\Resources\Payments\PaymentResource::getUrl('view', ['record' => $ledger->payment_id]) }}'"
                        @endif
                    >
                        <td class="px-3 py-2 whitespace-nowrap text-sm">
                            {{ $ledger->date->format('d.m.Y') }}
                        </td>
                        <td class="px-3 py-2 whitespace-nowrap text-sm">
                            @switch($ledger->type)
                                @case('debit')
                                    <x-filament::badge color="info">
                                        Дебит
                                    </x-filament::badge>
                                    @break
                                @case('credit')
                                    <x-filament::badge color="success">
                                        Кредит
                                    </x-filament::badge>
                                    @break
                            @endswitch
                        </td>
                        <td class="px-3 py-2 text-sm">
                            {{ $ledger->description }}
                            @if($ledger->order_id || $ledger->payment_id)
                                <x-filament::icon
                                    icon="heroicon-m-arrow-top-right-on-square"
                                    class="inline-block w-4 h-4 ml-1 text-gray-400"
                                />
                            @endif
                        </td>
                        <td class="px-3 py-2 whitespace-nowrap text-sm text-right">
                            {{ number_format($ledger->amount, 0, ',', ' ') }}
                        </td>
                        <td class="px-3 py-2 whitespace-nowrap text-sm text-right font-medium">
                            @if($ledger->balance > 0)
                                <span class="text-red-600">{{ number_format($ledger->balance, 0, ',', ' ') }}</span>
                            @else
                                <span class="text-gray-400">—</span>
                            @endif
                        </td>
                        <td class="px-3 py-2 whitespace-nowrap text-sm text-right font-medium">
                            @if($ledger->balance < 0)
                                <span class="text-green-600">{{ number_format(abs($ledger->balance), 0, ',', ' ') }}</span>
                            @else
                                <span class="text-gray-400">—</span>
                            @endif
                        </td>
                        <td class="px-3 py-2 whitespace-nowrap text-sm text-center">
                            <x-filament::badge>
                                {{ $ledger->currency?->name ?? '-' }}
                            </x-filament::badge>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@else
    <div class="text-center py-12">
        <div class="flex justify-center mb-4">
            <div class="w-20 h-20 bg-gray-100 dark:bg-gray-800 rounded-full flex items-center justify-center">
                <x-filament::icon
                    icon="heroicon-o-calendar"
                    class="h-10 w-10 text-gray-400"
                />
            </div>
        </div>
        <h3 class="text-lg font-medium text-gray-900 dark:text-white mb-1">История задолженности отсутствует</h3>
        <p class="text-sm text-gray-500 dark:text-gray-400">Пока не было совершено никаких операций с задолженностью</p>
    </div>
@endif

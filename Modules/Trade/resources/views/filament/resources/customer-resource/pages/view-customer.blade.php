<x-filament-panels::page>
    {{-- Customer Info Section --}}
    <div class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
        <div class="fi-section-content p-6">
            <h2 class="text-lg font-semibold mb-4">Mijoz ma'lumotlari</h2>

            <dl class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Nomi</dt>
                    <dd class="mt-1 text-sm text-gray-900 dark:text-white">{{ $record->name }}</dd>
                </div>

                <div>
                    <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Telefon</dt>
                    <dd class="mt-1 text-sm text-gray-900 dark:text-white">{{ $record->phone ?? '-' }}</dd>
                </div>

                <div>
                    <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Email</dt>
                    <dd class="mt-1 text-sm text-gray-900 dark:text-white">{{ $record->email ?? '-' }}</dd>
                </div>

                <div>
                    <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Status</dt>
                    <dd class="mt-1">
                        @if($record->status)
                            <span class="inline-flex items-center rounded-md bg-green-50 px-2 py-1 text-xs font-medium text-green-700 ring-1 ring-inset ring-green-600/20 dark:bg-green-500/10 dark:text-green-400 dark:ring-green-500/20">
                                Faol
                            </span>
                        @else
                            <span class="inline-flex items-center rounded-md bg-red-50 px-2 py-1 text-xs font-medium text-red-700 ring-1 ring-inset ring-red-600/20 dark:bg-red-500/10 dark:text-red-400 dark:ring-red-500/20">
                                Nofaol
                            </span>
                        @endif
                    </dd>
                </div>

                @if($record->address)
                <div class="md:col-span-2">
                    <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Manzil</dt>
                    <dd class="mt-1 text-sm text-gray-900 dark:text-white">{{ $record->address }}</dd>
                </div>
                @endif

                @if($record->note)
                <div class="md:col-span-2">
                    <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Izoh</dt>
                    <dd class="mt-1 text-sm text-gray-900 dark:text-white">{{ $record->note }}</dd>
                </div>
                @endif
            </dl>
        </div>
    </div>

    {{-- Current Balance Section --}}
    <div class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10 mt-6">
        <div class="fi-section-content p-6">
            <h2 class="text-lg font-semibold mb-4">Joriy balans</h2>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="p-4 bg-gray-50 dark:bg-gray-800 rounded-lg">
                    <div class="text-sm font-medium text-gray-500 dark:text-gray-400">UZS balans</div>
                    <div class="mt-2 text-2xl font-bold {{ $this->currentBalances['uzs'] > 0 ? 'text-red-600' : ($this->currentBalances['uzs'] < 0 ? 'text-green-600' : 'text-gray-900') }}">
                        {{ number_format($this->currentBalances['uzs'], 2) }} UZS
                    </div>
                    <div class="text-xs text-gray-500 mt-1">
                        {{ $this->currentBalances['uzs'] > 0 ? 'Mijoz qarzdor' : ($this->currentBalances['uzs'] < 0 ? 'Mijozdan oldindan to\'lov' : 'Qarz yo\'q') }}
                    </div>
                </div>

                <div class="p-4 bg-gray-50 dark:bg-gray-800 rounded-lg">
                    <div class="text-sm font-medium text-gray-500 dark:text-gray-400">USD balans</div>
                    <div class="mt-2 text-2xl font-bold {{ $this->currentBalances['usd'] > 0 ? 'text-red-600' : ($this->currentBalances['usd'] < 0 ? 'text-green-600' : 'text-gray-900') }}">
                        {{ number_format($this->currentBalances['usd'], 2) }} USD
                    </div>
                    <div class="text-xs text-gray-500 mt-1">
                        {{ $this->currentBalances['usd'] > 0 ? 'Mijoz qarzdor' : ($this->currentBalances['usd'] < 0 ? 'Mijozdan oldindan to\'lov' : 'Qarz yo\'q') }}
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Opening Balance Form --}}
    <div class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10 mt-6">
        <div class="fi-section-content p-6">
            <h2 class="text-lg font-semibold mb-4">Boshlang'ich balans</h2>
            <p class="text-sm text-gray-600 dark:text-gray-400 mb-4">Mijozning oldingi qarzlari (musbat qiymat = qarz, manfiy qiymat = oldindan to'lov)</p>

            <form wire:submit="saveOpeningBalances">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
                    <div>
                        <label for="uzs_amount" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                            UZS summa
                        </label>
                        <div class="relative">
                            <input type="number"
                                   wire:model="uzs_amount"
                                   id="uzs_amount"
                                   step="0.01"
                                   class="block w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-white shadow-sm focus:border-primary-500 focus:ring-primary-500 sm:text-sm"
                                   placeholder="0.00">
                            <div class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none">
                                <span class="text-gray-500 sm:text-sm">UZS</span>
                            </div>
                        </div>
                    </div>

                    <div>
                        <label for="usd_amount" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                            USD summa
                        </label>
                        <div class="relative">
                            <input type="number"
                                   wire:model="usd_amount"
                                   id="usd_amount"
                                   step="0.01"
                                   class="block w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-white shadow-sm focus:border-primary-500 focus:ring-primary-500 sm:text-sm"
                                   placeholder="0.00">
                            <div class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none">
                                <span class="text-gray-500 sm:text-sm">USD</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="flex justify-end">
                    <x-filament::button type="submit">
                        Saqlash
                    </x-filament::button>
                </div>
            </form>
        </div>
    </div>

    {{-- Debt Ledger History --}}
    <div class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10 mt-6">
        <div class="fi-section-content p-6">
            <h2 class="text-lg font-semibold mb-4">Qarz tarixi (oxirgi 50 ta)</h2>

            @if($this->debtLedgers->count() > 0)
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-b dark:border-gray-700">
                                <th class="px-3 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Sana</th>
                                <th class="px-3 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Turi</th>
                                <th class="px-3 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tavsif</th>
                                <th class="px-3 py-2 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Summa</th>
                                <th class="px-3 py-2 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Balans</th>
                                <th class="px-3 py-2 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Valyuta</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            @foreach($this->debtLedgers as $ledger)
                                <tr class="hover:bg-gray-50 dark:hover:bg-gray-800">
                                    <td class="px-3 py-2 whitespace-nowrap text-sm">
                                        {{ $ledger->date->format('d.m.Y') }}
                                    </td>
                                    <td class="px-3 py-2 whitespace-nowrap text-sm">
                                        @if($ledger->type === 'debit')
                                            <span class="text-red-600 dark:text-red-400">Qarz</span>
                                        @else
                                            <span class="text-green-600 dark:text-green-400">To'lov</span>
                                        @endif
                                    </td>
                                    <td class="px-3 py-2 text-sm">
                                        {{ $ledger->description }}
                                        @if($ledger->is_opening_balance)
                                            <span class="ml-2 inline-flex items-center rounded-md bg-blue-50 px-2 py-1 text-xs font-medium text-blue-700 ring-1 ring-inset ring-blue-700/10">
                                                Boshlang'ich
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-3 py-2 whitespace-nowrap text-sm text-right {{ $ledger->type === 'debit' ? 'text-red-600' : 'text-green-600' }}">
                                        {{ $ledger->type === 'debit' ? '+' : '-' }}{{ number_format($ledger->amount, 2) }}
                                    </td>
                                    <td class="px-3 py-2 whitespace-nowrap text-sm text-right font-medium">
                                        {{ number_format($ledger->balance, 2) }}
                                    </td>
                                    <td class="px-3 py-2 whitespace-nowrap text-sm text-center">
                                        {{ $ledger->currency?->code ?? '-' }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="text-center py-8 text-gray-500 dark:text-gray-400">
                    Qarz tarixi mavjud emas
                </div>
            @endif
        </div>
    </div>

    {{-- Statistics Section --}}
    <div class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10 mt-6">
        <div class="fi-section-content p-6">
            <h2 class="text-lg font-semibold mb-4">Statistika</h2>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="text-center p-4 bg-gray-50 dark:bg-gray-800 rounded-lg">
                    <div class="text-2xl font-bold text-gray-900 dark:text-white">
                        {{ $record->orders()->count() }}
                    </div>
                    <div class="text-sm text-gray-500 dark:text-gray-400">Jami buyurtmalar</div>
                </div>

                <div class="text-center p-4 bg-gray-50 dark:bg-gray-800 rounded-lg">
                    <div class="text-2xl font-bold text-gray-900 dark:text-white">
                        {{ $record->orders()->where('payment_status', 'paid')->count() }}
                    </div>
                    <div class="text-sm text-gray-500 dark:text-gray-400">To'langan buyurtmalar</div>
                </div>

                <div class="text-center p-4 bg-gray-50 dark:bg-gray-800 rounded-lg">
                    <div class="text-2xl font-bold text-gray-900 dark:text-white">
                        {{ $record->orders()->whereIn('payment_status', ['unpaid', 'partial'])->count() }}
                    </div>
                    <div class="text-sm text-gray-500 dark:text-gray-400">To'lanmagan buyurtmalar</div>
                </div>
            </div>
        </div>
    </div>
</x-filament-panels::page>
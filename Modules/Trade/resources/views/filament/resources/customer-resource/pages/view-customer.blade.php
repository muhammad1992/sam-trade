<x-filament-panels::page>
    {{-- Customer Info Section --}}
    <div class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
        <div class="fi-section-content p-6">
            <h2 class="text-lg font-semibold mb-4">Mijoz ma'lumotlari</h2>
            <div class="text-sm text-gray-600 dark:text-gray-400 mb-4">Umumiy ma'lumotlar va balans hisoboti</div>

            <dl class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Nomi</dt>
                    <dd class="mt-1 text-sm text-gray-900 dark:text-white">{{ $record->name }}</dd>
                </div>

                <div>
                    <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Telefon</dt>
                    <dd class="mt-1 text-sm text-gray-900 dark:text-white">{{ $record->phone ?? '—' }}</dd>
                </div>

                <div>
                    <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Email</dt>
                    <dd class="mt-1 text-sm text-gray-900 dark:text-white">{{ $record->email ?? '—' }}</dd>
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

    {{-- Opening Balance Section --}}
    <div class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10 mt-6">
        <div class="fi-section-content p-6">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h2 class="text-lg font-semibold flex items-center gap-2">
                        <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
                        </svg>
                        Boshlang'ich balans
                    </h2>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                {{-- UZS Opening Balance --}}
                <div class="space-y-3">
                    <div class="p-5 bg-red-50 dark:bg-red-900/10 rounded-xl border border-red-200 dark:border-red-800">
                        <div class="flex items-center gap-2 mb-2">
                            <svg class="w-5 h-5 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 17h8m0 0V9m0 8l-8-8-4 4-6-6" />
                            </svg>
                            <span class="text-sm font-medium text-red-600 dark:text-red-400">Qarz</span>
                        </div>
                        <div class="text-sm text-gray-600 dark:text-gray-400 mb-1">UZS</div>
                        <div class="text-3xl font-bold text-red-600 dark:text-red-400">
                            {{ number_format($this->openingBalances['uzs']['debit'], 0, '.', ' ') }} <span class="text-sm">so'm</span>
                        </div>
                    </div>

                    <div class="p-5 bg-green-50 dark:bg-green-900/10 rounded-xl border border-green-200 dark:border-green-800">
                        <div class="flex items-center gap-2 mb-2">
                            <svg class="w-5 h-5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6" />
                            </svg>
                            <span class="text-sm font-medium text-green-600 dark:text-green-400">Avans</span>
                        </div>
                        <div class="text-sm text-gray-600 dark:text-gray-400 mb-1">UZS</div>
                        <div class="text-3xl font-bold text-green-600 dark:text-green-400">
                            {{ number_format($this->openingBalances['uzs']['credit'], 0, '.', ' ') }} <span class="text-sm">so'm</span>
                        </div>
                    </div>
                </div>

                {{-- USD Opening Balance --}}
                <div class="space-y-3">
                    <div class="p-5 bg-red-50 dark:bg-red-900/10 rounded-xl border border-red-200 dark:border-red-800">
                        <div class="flex items-center gap-2 mb-2">
                            <svg class="w-5 h-5 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 17h8m0 0V9m0 8l-8-8-4 4-6-6" />
                            </svg>
                            <span class="text-sm font-medium text-red-600 dark:text-red-400">Qarz</span>
                        </div>
                        <div class="text-sm text-gray-600 dark:text-gray-400 mb-1">USD</div>
                        <div class="text-3xl font-bold text-red-600 dark:text-red-400">
                            ${{ number_format($this->openingBalances['usd']['debit'], 2) }}
                        </div>
                    </div>

                    <div class="p-5 bg-green-50 dark:bg-green-900/10 rounded-xl border border-green-200 dark:border-green-800">
                        <div class="flex items-center gap-2 mb-2">
                            <svg class="w-5 h-5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6" />
                            </svg>
                            <span class="text-sm font-medium text-green-600 dark:text-green-400">Avans</span>
                        </div>
                        <div class="text-sm text-gray-600 dark:text-gray-400 mb-1">USD</div>
                        <div class="text-3xl font-bold text-green-600 dark:text-green-400">
                            ${{ number_format($this->openingBalances['usd']['credit'], 2) }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Current Balance Section --}}
    <div class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10 mt-6">
        <div class="fi-section-content p-6">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h2 class="text-lg font-semibold flex items-center gap-2">
                        <svg class="w-5 h-5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                        </svg>
                        Joriy balans
                    </h2>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                {{-- UZS Current Balance --}}
                <div class="space-y-3">
                    <div class="p-5 bg-red-50 dark:bg-red-900/10 rounded-xl border border-red-200 dark:border-red-800">
                        <div class="flex items-center gap-2 mb-2">
                            <svg class="w-5 h-5 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 17h8m0 0V9m0 8l-8-8-4 4-6-6" />
                            </svg>
                            <span class="text-sm font-medium text-red-600 dark:text-red-400">Qarz</span>
                        </div>
                        <div class="text-sm text-gray-600 dark:text-gray-400 mb-1">UZS</div>
                        <div class="text-3xl font-bold text-red-600 dark:text-red-400">
                            {{ number_format($this->currentBalances['uzs']['debit'], 0, '.', ' ') }} <span class="text-sm">so'm</span>
                        </div>
                        @if($this->currentBalances['uzs']['debit'] > 0)
                        <div class="text-xs text-red-500 mt-2">Mijoz qarzdor</div>
                        @endif
                    </div>

                    <div class="p-5 bg-green-50 dark:bg-green-900/10 rounded-xl border border-green-200 dark:border-green-800">
                        <div class="flex items-center gap-2 mb-2">
                            <svg class="w-5 h-5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6" />
                            </svg>
                            <span class="text-sm font-medium text-green-600 dark:text-green-400">Avans</span>
                        </div>
                        <div class="text-sm text-gray-600 dark:text-gray-400 mb-1">UZS</div>
                        <div class="text-3xl font-bold text-green-600 dark:text-green-400">
                            {{ number_format($this->currentBalances['uzs']['credit'], 0, '.', ' ') }} <span class="text-sm">so'm</span>
                        </div>
                        @if($this->currentBalances['uzs']['credit'] > 0)
                        <div class="text-xs text-green-500 mt-2">Mijozdan oldindan to'lov</div>
                        @endif
                    </div>
                </div>

                {{-- USD Current Balance --}}
                <div class="space-y-3">
                    <div class="p-5 bg-red-50 dark:bg-red-900/10 rounded-xl border border-red-200 dark:border-red-800">
                        <div class="flex items-center gap-2 mb-2">
                            <svg class="w-5 h-5 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 17h8m0 0V9m0 8l-8-8-4 4-6-6" />
                            </svg>
                            <span class="text-sm font-medium text-red-600 dark:text-red-400">Qarz</span>
                        </div>
                        <div class="text-sm text-gray-600 dark:text-gray-400 mb-1">USD</div>
                        <div class="text-3xl font-bold text-red-600 dark:text-red-400">
                            ${{ number_format($this->currentBalances['usd']['debit'], 2) }}
                        </div>
                        @if($this->currentBalances['usd']['debit'] > 0)
                        <div class="text-xs text-red-500 mt-2">Mijoz qarzdor</div>
                        @endif
                    </div>

                    <div class="p-5 bg-green-50 dark:bg-green-900/10 rounded-xl border border-green-200 dark:border-green-800">
                        <div class="flex items-center gap-2 mb-2">
                            <svg class="w-5 h-5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6" />
                            </svg>
                            <span class="text-sm font-medium text-green-600 dark:text-green-400">Avans</span>
                        </div>
                        <div class="text-sm text-gray-600 dark:text-gray-400 mb-1">USD</div>
                        <div class="text-3xl font-bold text-green-600 dark:text-green-400">
                            ${{ number_format($this->currentBalances['usd']['credit'], 2) }}
                        </div>
                        @if($this->currentBalances['usd']['credit'] > 0)
                        <div class="text-xs text-green-500 mt-2">Mijozdan oldindan to'lov</div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Statistics Section --}}
    <div class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10 mt-6">
        <div class="fi-section-content p-6">
            <h2 class="text-lg font-semibold mb-4">Statistika</h2>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="p-6 bg-blue-50 dark:bg-blue-900/10 rounded-xl border border-blue-200 dark:border-blue-800">
                    <div class="text-sm text-blue-600 dark:text-blue-400 mb-2">Jami buyurtmalar</div>
                    <div class="text-4xl font-bold text-blue-900 dark:text-blue-100">
                        {{ $this->statistics['total'] }}
                    </div>
                </div>

                <div class="p-6 bg-green-50 dark:bg-green-900/10 rounded-xl border border-green-200 dark:border-green-800">
                    <div class="text-sm text-green-600 dark:text-green-400 mb-2">To'langan buyurtmalar</div>
                    <div class="text-4xl font-bold text-green-900 dark:text-green-100">
                        {{ $this->statistics['paid'] }}
                    </div>
                </div>

                <div class="p-6 bg-orange-50 dark:bg-orange-900/10 rounded-xl border border-orange-200 dark:border-orange-800">
                    <div class="text-sm text-orange-600 dark:text-orange-400 mb-2">To'lanmagan buyurtmalar</div>
                    <div class="text-4xl font-bold text-orange-900 dark:text-orange-100">
                        {{ $this->statistics['unpaid'] }}
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Debt Ledger History --}}
    <div class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10 mt-6">
        <div class="fi-section-content p-6">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-lg font-semibold">Qarz tarixi (oxirgi 50 ta)</h2>
                @if($this->debtLedgers->count() > 0)
                <a href="#" class="text-sm text-primary-600 hover:text-primary-700 font-medium flex items-center gap-1">
                    Barchasini ko'rish
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                    </svg>
                </a>
                @endif
            </div>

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
                <div class="text-center py-12">
                    <div class="flex justify-center mb-4">
                        <div class="w-20 h-20 bg-gray-100 dark:bg-gray-800 rounded-full flex items-center justify-center">
                            <svg class="w-10 h-10 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                            </svg>
                        </div>
                    </div>
                    <h3 class="text-lg font-medium text-gray-900 dark:text-white mb-1">Qarz tarixi mavjud emas</h3>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Hozircha hech qanday qarz operatsiyasi amalga oshirilmagan</p>
                </div>
            @endif
        </div>
    </div>
</x-filament-panels::page>

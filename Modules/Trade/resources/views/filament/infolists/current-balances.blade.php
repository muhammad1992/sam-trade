@php
    $balances = $this->currentBalances;
@endphp

<div class="grid grid-cols-1 md:grid-cols-2 gap-4">
    {{-- Qarz (Debt) Card --}}
    <div class="p-6 bg-red-50 dark:bg-red-900/10 rounded-xl border border-red-200 dark:border-red-800">
        <div class="flex items-center gap-2 mb-4">
            <x-filament::icon
                icon="heroicon-o-arrow-trending-down"
                class="h-5 w-5 text-red-600"
            />
            <span class="text-base font-semibold text-red-600 dark:text-red-400">Долг</span>
        </div>

        <div class="flex">

            {{-- UZS Amount --}}
            <div class="flex-1">
                <div class="text-sm text-gray-600 dark:text-gray-400 mb-1">UZS</div>
                <div class="text-3xl font-bold text-red-600 dark:text-red-400">
                    {{ number_format($balances['uzs']['debit'], 0, '.', ' ') }} <span class="text-sm">сум</span>
                </div>
            </div>

            {{-- USD Amount --}}
            <div class="flex-1">
                <div class="text-sm text-gray-600 dark:text-gray-400 mb-1">USD</div>
                <div class="text-3xl font-bold text-red-600 dark:text-red-400">
                    {{ number_format($balances['usd']['debit'], 0) }} $
                </div>
            </div>
        </div>

    </div>

    {{-- Predoplata (Prepayment) Card --}}
    <div class="p-6 bg-green-50 dark:bg-green-900/10 rounded-xl border border-green-200 dark:border-green-800">
        <div class="flex items-center gap-2 mb-4">
            <x-filament::icon
                icon="heroicon-o-arrow-trending-up"
                class="h-5 w-5 text-green-600"
            />
            <span class="text-base font-semibold text-green-600 dark:text-green-400">Предоплата</span>
        </div>

        <div class="flex">

            {{-- UZS Amount --}}
            <div class="flex-1">
            <div class="text-sm text-gray-600 dark:text-gray-400 mb-1">UZS</div>
            <div class="text-3xl font-bold text-green-600 dark:text-green-400">
                {{ number_format($balances['uzs']['credit'], 0, '.', ' ') }} <span class="text-sm">сум</span>
            </div>
        </div>

        {{-- USD Amount --}}
        <div class="flex-1">
            <div class="text-sm text-gray-600 dark:text-gray-400 mb-1">USD</div>
            <div class="text-3xl font-bold text-green-600 dark:text-green-400">
                {{ number_format($balances['usd']['credit'], 0) }} $
            </div>
        </div>
        </div>
    </div>
</div>

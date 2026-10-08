<div class="flex flex-col gap-4">
    @php
        $summary = $this->summary;
        $results = $this->factoryNumberResults;
        $formatQuantity = fn (int|float $value): string => number_format($value, $value == (int) $value ? 0 : 2, '.', ' ');
    @endphp

    <p class="text-sm text-gray-700 dark:text-gray-200">
        Всего продано: {{ $formatQuantity($summary['total']) }} · с заводским номером: {{ $formatQuantity($summary['with_number']) }} · без номера: {{ $formatQuantity($summary['without_number']) }}
    </p>

    @if ($results['total'] > 0)
        <div class="flex flex-col gap-1 text-sm text-gray-700 dark:text-gray-200" role="status" aria-live="polite">
            <p>Найдено {{ $results['found'] }} из {{ $results['total'] }}</p>
            @if ($results['missing'] !== [])
                <p class="break-words">Не найдено: {{ implode(', ', $results['missing']) }}</p>
            @endif
        </div>
    @endif

    {{ $this->table }}
</div>

@php
    $items = $getRecord()->items;
    $expanded = $getLivewire()->expandedProductOrders[$getRecord()->getKey()] ?? false;
@endphp

<div class="flex flex-col gap-1 py-4 pr-3 pl-1 text-left text-sm leading-6 whitespace-nowrap text-gray-950 tabular-nums dark:text-white">
    @forelse ($expanded ? $items : $items->take(1) as $item)
        <span>{{ (int) $item->amount }} шт</span>
    @empty
        —
    @endforelse
</div>

@php
    $items = $getRecord()->items;
    $expanded = $getLivewire()->expandedProductOrders[$getRecord()->getKey()] ?? false;
@endphp

<div class="flex flex-col gap-1 px-3 py-4 text-center text-sm leading-6 whitespace-nowrap text-gray-950 dark:text-white">
    @forelse ($expanded ? $items : $items->take(1) as $item)
        <span>
            {{ $item->item?->name ?? '—' }}
            @if (! $expanded && $items->count() > 1)
                ...
            @endif
        </span>
    @empty
        —
    @endforelse
</div>

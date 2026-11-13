@php
    $items = $getRecord()->items;
    $hasMultipleItems = $items->count() > 1;
@endphp

<div
    wire:key="order-products-{{ $getRecord()->getKey() }}"
    x-data="{ expanded: false }"
    class="px-3 py-4 text-sm text-gray-950 dark:text-white"
>
    @if ($items->isEmpty())
        —
    @else
        <button
            type="button"
            @disabled(! $hasMultipleItems)
            @if ($hasMultipleItems)
                x-on:click.prevent.stop="expanded = ! expanded"
                x-bind:aria-expanded="expanded"
            @endif
            class="grid w-full grid-cols-[minmax(0,1fr)_auto] items-start gap-x-4 gap-y-1 text-left enabled:cursor-pointer"
        >
            @foreach ($items as $item)
                <span
                    @if (! $loop->first)
                        x-show="expanded"
                        x-cloak
                    @endif
                >
                    {{ $item->item?->name ?? '—' }}
                    @if ($loop->first && $hasMultipleItems)
                        <span x-show="! expanded">...</span>
                    @endif
                </span>
                <span
                    class="text-right whitespace-nowrap tabular-nums"
                    @if (! $loop->first)
                        x-show="expanded"
                        x-cloak
                    @endif
                >{{ (int) $item->amount }} шт</span>
            @endforeach
        </button>
    @endif
</div>

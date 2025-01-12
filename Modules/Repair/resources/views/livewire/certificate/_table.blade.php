<x-filament::section>
    <x-slot name="heading">
        Услуги
        <span style="font-weight: bold; margin-left: 10px;">
            {{ $services_total }} $
        </span>
    </x-slot>

    <table class="table">
        <thead>
        <tr>
            @foreach ($items->filter(fn($item) => $item->type === 'service') as $item)
                <th>
                    <div class1="vertical-text" style1="width: 30px !important;">{{$item->name}}</div>
                </th>
            @endforeach
        </tr>
        </thead>

        <tbody>
        <tr>
            @foreach ($items->filter(fn($item) => $item->type === 'service') as $item)
                <td style="text-align: center">
                <span>
                    {{ $item->price }} $
                </span>
                </td>
            @endforeach
        </tr>
        <tr>
            @foreach ($items->filter(fn($item) => $item->type === 'service') as $item)
                <td>
                    <x-filament::input.wrapper>
                        <x-filament::input
                            value="{{ $item->amount }}"
                            style="text-align: center; border: none"
                            type="number" min="0"
                            wire:input="updateItemAmount('{{ $item->type }}', {{ $item->id }}, $event.target.value)"
                        />
                    </x-filament::input.wrapper>
                </td>
            @endforeach
        </tr>
        </tbody>
    </table>

</x-filament::section>

<x-filament::section style="margin-top:20px">
    <x-slot name="heading">
        Запчасти
        <span style="font-weight: bold; margin-left: 10px;">
            {{ $parts_total }} $
        </span>
    </x-slot>

    <table class="table">
        <thead>
        <tr>
            @foreach ($items->filter(fn($item) => $item->type === 'part') as $item)
                <th>
                    <div class1="vertical-text">{{$item->name}}</div>
                </th>
            @endforeach
        </tr>
        </thead>

        <tbody>
        <tr>
            @foreach ($items->filter(fn($item) => $item->type === 'part') as $item)
                <td style="text-align: center">
                <span>
                    {{ $item->price }} $
                </span>
                </td>
            @endforeach
        </tr>
        <tr>
            @foreach ($items->filter(fn($item) => $item->type === 'part') as $item)
                <td>
                    <x-filament::input.wrapper>
                        <x-filament::input
                            value="{{ $item->amount }}"
                            style="text-align: center; border: none"
                            type="number" min="0"
                            wire:input="updateItemAmount('{{ $item->type }}', {{ $item->id }}, $event.target.value)"
                        />
                    </x-filament::input.wrapper>
                </td>
            @endforeach
        </tr>
        </tbody>
    </table>

</x-filament::section>

<style>
    .vertical-text {
        writing-mode: vertical-lr; /* Or 'vertical-lr' */
        text-orientation: sideways; /* Keeps characters upright */
    }

    .rotated-text {
        transform: rotate(-90deg); /* Rotate 90 degrees clockwise */
        transform-origin: top right; /* Adjust origin point as needed */
        display: inline-block; /* Ensure rotation applies correctly */
    }

    .table, .table th, .table td {
        border: 1px solid rgb(228, 228, 231);
        border-collapse: collapse;
        color: #555;
    }

    .table th {
        padding: 5px;
    }
    .table td input {
        color: black;
        font-weight: bold;
    }
</style>

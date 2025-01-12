<x-filament::section>
    <x-slot name="heading">
        Расходы
    </x-slot>


    <p style="font-size: 26px; font-weight: bold; margin-bottom: 20px">{{$type->name}}</p>


    <!-- Main Services -->
    {{--    <h4 style="color: #3744db; margin-bottom: 10px;">Failure Analysis</h4>--}}
    @foreach ($items->filter(fn($item) => $item->type === 'top_service') as $item)
        <div style="display: flex; justify-content: space-between; align-items: center;" wire:key="ts_{{ $item->id }}">
            <label>
                <x-filament::input.checkbox
                    wire:change="toggleItem('{{ $item->type }}', {{ $item->id }}, $event.target.checked)"
                    checked="{{$item->amount ? 1 : 0}}"
                />

                <span>
                    {{ $item->name }}
                </span>
                <span style="font-weight: bold; margin-left: 10px;">
                    {{ $item->price }} $
                </span>
            </label>
        </div>
    @endforeach

    <hr>
    <br/>

    <p style="font-size: 20px; font-weight: bold;">
        Услуги
        <span style="font-weight: bold; margin-left: 10px;">
            {{ $services_total }} $
        </span>
    </p>
    <table class="table">
        <thead>
        <tr>
            @foreach ($items->filter(fn($item) => $item->type === 'service') as $item)
                <th>
                    <div class="vertical-text" style="width: 30px !important;">{{$item->name}}</div>
                </th>
            @endforeach
        </tr>
        </thead>

        <tbody>
        <tr>
            @foreach ($items->filter(fn($item) => $item->type === 'service') as $item)
                <td>
                <span style="font-weight: bold; margin-left: 10px;">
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

    <br/>

    <p style="font-size: 20px; font-weight: bold;">
        Запчасти
        <span style="font-weight: bold; margin-left: 10px;">
            {{ $parts_total }} $
        </span>
    </p>
    <table class="table">
        <thead>
        <tr>
            @foreach ($items->filter(fn($item) => $item->type === 'part') as $item)
                <th>
                    <div class="vertical-text" style="width: 30px !important;">{{$item->name}}</div>
                </th>
            @endforeach
        </tr>
        </thead>

        <tbody>
        <tr>
            @foreach ($items->filter(fn($item) => $item->type === 'part') as $item)
                <td>
                <span style="font-weight: bold; margin-left: 10px;">
                    {{ $item->price }} $
                </span>
                </td>
            @endforeach
        </tr>
        <tr>
            @foreach ($items->filter(fn($item) => $item->type === 'part') as $item)
                <td>
                    <input type="number" min="1" style="width: 60px; padding: 5px; border:none; text-align: center"
                           value="{{ $item->amount }}"
                           {{--                       @if(!$item->amount) disabled @endif--}}
                           wire:input="updateItemAmount('{{ $item->type }}', {{ $item->id }}, $event.target.value)"
                    />
                </td>
            @endforeach
        </tr>
        </tbody>
    </table>


    <br />

    {{--  Gost Standart  --}}
    <div style="display: flex; justify-content: space-between; align-items: center;">
        <label>
            <x-filament::input.checkbox
                wire:change="toggleGostStandart($event.target.checked)"
                checked="{{$gost_selected ? 1 : 0}}"
            />

            <span>
                    GOST Standart
                </span>
            <span style="font-weight: bold; margin-left: 10px;">
                    {{ $gost_payment }}  сўм
                </span>
        </label>
    </div>

    <hr>

    <!-- Summary -->
    <div style="margin-top: 20px; font-size: 16px; color: #555;">
        <div>Общий Сумма:
            <strong style="color: #000;">{{ $repair_total }} сўм</strong>
        </div>
        <div>Диагностика:
            <strong style="color: #000;">{{ $diagnostic_cost }} сўм</strong>
        </div>
        <div style="margin-top: 10px; font-size: 18px; font-weight: bold; color: #3744db;">
            Итого: {{ $final_sum }} сўм
        </div>
    </div>

    <div style="margin-top: 20px; font-style: italic">
        Kurs: {{$currency_rate}}
    </div>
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
        border: 1px solid #000;
        border-collapse: collapse;
    }
</style>

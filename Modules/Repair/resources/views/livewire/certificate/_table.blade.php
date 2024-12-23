<x-filament::section>
    <x-slot name="heading">
        Расходы
    </x-slot>

    <!-- Main Services -->
    {{--    <h4 style="color: #3744db; margin-bottom: 10px;">Failure Analysis</h4>--}}
    @foreach ($items->filter(fn($item) => $item->type === 'top_service') as $item)
        <div style="display: flex; justify-content: space-between; align-items: center;" wire:key="ts_{{ $item->id }}">
            <label style="display: flex; align-items: center; gap: 10px;">
                <input type="checkbox"
                       wire:change="toggleItem('{{ $item->type }}', {{ $item->id }}, $event.target.checked)"
                       @if($item->amount) checked @endif
                />
                {{ $item->name }}
            </label>
            <div>
                <input type="number" min="1" style="width: 60px; padding: 5px; border-radius: 5px; text-align: center"
                       value="{{ $item->amount }}"
{{--                       @if(!$item->amount) disabled @endif--}} disabled
                       wire:input="updateItemAmount('{{ $item->type }}', {{ $item->id }}, $event.target.value)"
                />
                <span style="font-weight: bold; margin-left: 10px;">
                    {{ $item->price }} $
                </span>
            </div>
        </div>
    @endforeach

    <hr>

    {{$type->name}}

    @foreach ($items->filter(fn($item) => $item->type !== 'top_service') as $item)
        <div style="display: flex; justify-content: space-between; align-items: center;" wire:key="i_{{ $item->id }}">
            <label style="display: flex; align-items: center; gap: 10px;">
                <input type="checkbox"
                       wire:change="toggleItem('{{ $item->type }}', {{ $item->id }}, $event.target.checked)"
                       @if($item->amount) checked @endif
                />
                {{ $item->name }}
            </label>
            <div>
                <input type="number" min="1" style="width: 60px; padding: 5px; border-radius: 5px; text-align: center"
                       value="{{ $item->amount }}"
{{--                       @if(!$item->amount) disabled @endif--}} disabled
                       wire:input="updateItemAmount('{{ $item->type }}', {{ $item->id }}, $event.target.value)"
                />
                <span style="font-weight: bold; margin-left: 10px;">
                    {{ $item->price }} $
                </span>
            </div>
        </div>
    @endforeach

    <hr>

    <div style="display: flex; justify-content: space-between; align-items: center;" wire:key="i_{{ $item->id }}">
        <label style="display: flex; align-items: center; gap: 10px;">

        </label>
        <div>

            <span style="font-weight: bold; margin-left: 10px;">
                    {{ $items_total }} $
            </span>
        </div>
    </div>

    <hr>

    {{--  Gost Standart  --}}
    <div style="display: flex; justify-content: space-between; align-items: center;">
        <label style="display: flex; align-items: center; gap: 10px;">
            <input type="checkbox"
                   @if($gost_selected) checked @endif
                   wire:change="toggleGostStandart($event.target.checked)">
            GOST Standart
        </label>
        <div>
            <span style="font-weight: bold; margin-left: 10px;">{{ $gost_payment }}  сўм</span>
        </div>
    </div>

    <!-- Summary -->
    <div style="margin-top: 20px; font-size: 16px; color: #555;">
        <div>Общий Сумма:
            <strong style="color: #000;">{{ $repair_total }}  сўм</strong>
        </div>
        <div>Диагностика:
            <strong style="color: #000;">{{ $diagnostic_cost }}  сўм</strong>
        </div>
        <div style="margin-top: 10px; font-size: 18px; font-weight: bold; color: #3744db;">
            Итого: {{ $final_sum }}  сўм
        </div>
    </div>

    <div style="margin-top: 20px; font-style: italic">
        Kurs: {{$currency_rate}}
    </div>
</x-filament::section>
